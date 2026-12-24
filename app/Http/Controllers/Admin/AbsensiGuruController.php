<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AbsensiMengajarGuru;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Rekap & verifikasi absensi mengajar guru.
 *
 * - Superadmin, Pengurus & Pembina dapat melihat rekap sesuai cakupan jenjang.
 * - Superadmin & Admin Jenjang menyetujui / menolak absensi.
 * - Admin Jenjang hanya melihat dan memverifikasi guru pada jenjangnya.
 */
class AbsensiGuruController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', AbsensiMengajarGuru::class);

        $user = $request->user();
        $siap = AbsensiMengajarGuru::siap();
        $siapBukti = AbsensiMengajarGuru::siapBukti();

        if (! $siap) {
            return view('dashboard.absensi-guru.belum-siap');
        }

        $query = AbsensiMengajarGuru::query()
            ->with(['guru', 'jadwalPelajaran.mataPelajaran', 'verifikator']);

        // Batasi cakupan jenjang untuk Admin Jenjang (fail-closed bila kosong).
        if (Akses::dibatasiJenjang($user)) {
            $slug = Akses::jenjangSlug($user);
            $nilaiGuru = $slug && Guru::siapJenjang()
                ? Akses::nilaiJenjangDb($user, Guru::class, 'jenjang')
                : [];
            $nilaiJadwal = $slug
                ? Akses::nilaiJenjangDb($user, JadwalPelajaran::class, 'jenjang')
                : [];

            if ($nilaiGuru === [] && $nilaiJadwal === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where(function ($q) use ($nilaiGuru, $nilaiJadwal) {
                    if ($nilaiGuru !== []) {
                        $q->whereHas('guru', fn ($g) => $g->whereIn('jenjang', $nilaiGuru));
                    }

                    if ($nilaiJadwal !== []) {
                        $method = $nilaiGuru !== [] ? 'orWhereHas' : 'whereHas';
                        $q->{$method}('jadwalPelajaran', fn ($j) => $j->whereIn('jenjang', $nilaiJadwal));
                    }
                });
            }
        }

        $dasar = clone $query;

        $q = mb_substr(trim((string) $request->input('q', '')), 0, 100);

        $statusVerifikasi = (string) $request->input('status_verifikasi', '');
        if (! array_key_exists($statusVerifikasi, AbsensiMengajarGuru::VERIFIKASI)) {
            $statusVerifikasi = '';
        }

        $status = (string) $request->input('status', '');
        if (! in_array($status, AbsensiMengajarGuru::STATUS, true)) {
            $status = '';
        }

        $jenjangFilter = '';
        if (! Akses::dibatasiJenjang($user)) {
            $slug = Jenjang::normalisasi((string) $request->input('jenjang'));
            if ($slug) {
                $jenjangFilter = $slug;
            }
        }

        $dari = $this->tanggalValid($request->input('dari'));
        $sampai = $this->tanggalValid($request->input('sampai'));

        if ($q !== '') {
            $query->where(function ($w) use ($q, $siapBukti) {
                $w->whereHas('guru', fn ($g) => $g->where('nama', 'like', "%{$q}%"))
                    ->orWhereHas('jadwalPelajaran.mataPelajaran', fn ($m) => $m->where('nama', 'like', "%{$q}%"))
                    ->orWhere('catatan', 'like', "%{$q}%");

                if ($siapBukti) {
                    $w->orWhere('materi', 'like', "%{$q}%");
                }
            });
        }

        if ($statusVerifikasi !== '') {
            $query->where('status_verifikasi', $statusVerifikasi);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($jenjangFilter !== '') {
            $nilaiGuru = Guru::siapJenjang()
                ? \App\Support\RekapJenjang::nilaiDb(Guru::class, 'jenjang', $jenjangFilter)
                : [];
            $nilaiJadwal = \App\Support\RekapJenjang::nilaiDb(JadwalPelajaran::class, 'jenjang', $jenjangFilter);

            if ($nilaiGuru === [] && $nilaiJadwal === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where(function ($w) use ($nilaiGuru, $nilaiJadwal) {
                    if ($nilaiGuru !== []) {
                        $w->whereHas('guru', fn ($g) => $g->whereIn('jenjang', $nilaiGuru));
                    }

                    if ($nilaiJadwal !== []) {
                        $method = $nilaiGuru !== [] ? 'orWhereHas' : 'whereHas';
                        $w->{$method}('jadwalPelajaran', fn ($j) => $j->whereIn('jenjang', $nilaiJadwal));
                    }
                });
            }
        }

        if ($dari) {
            $query->whereDate('tanggal', '>=', $dari);
        }

        if ($sampai) {
            $query->whereDate('tanggal', '<=', $sampai);
        }

        $belumLengkap = 0;
        if ($siapBukti) {
            $belumLengkap = (clone $dasar)
                ->whereIn('status', ['hadir', 'terlambat'])
                ->where(function ($w) {
                    $w->whereNull('jam_selesai')
                        ->orWhereNull('bukti_foto')
                        ->orWhereNull('materi')
                        ->orWhereNull('jumlah_santri_hadir');
                })
                ->count();
        }

        $stats = [
            'total' => (clone $dasar)->count(),
            'hari_ini' => (clone $dasar)->whereDate('tanggal', today()->toDateString())->count(),
            'menunggu' => (clone $dasar)->where('status_verifikasi', 'menunggu')->count(),
            'disetujui' => (clone $dasar)->where('status_verifikasi', 'disetujui')->count(),
            'ditolak' => (clone $dasar)->where('status_verifikasi', 'ditolak')->count(),
            'belum_lengkap' => $belumLengkap,
        ];

        $absensis = $query
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('dashboard.absensi-guru.index', [
            'absensis' => $absensis,
            'stats' => $stats,
            'filter' => [
                'q' => $q,
                'status_verifikasi' => $statusVerifikasi,
                'status' => $status,
                'jenjang' => $jenjangFilter,
                'dari' => $dari ?? '',
                'sampai' => $sampai ?? '',
            ],
            'daftarJenjang' => Akses::dibatasiJenjang($user) ? [] : Jenjang::semua(),
            'bisaVerifikasi' => $user->bisa('absensi-guru.verifikasi'),
            'siapBukti' => $siapBukti,
            'statusVerifikasiList' => AbsensiMengajarGuru::VERIFIKASI,
            'statusList' => AbsensiMengajarGuru::STATUS_LABEL,
            'jenjangAdmin' => Akses::dibatasiJenjang($user) ? Akses::jenjangSlug($user) : null,
        ]);
    }

    public function setujui(Request $request, AbsensiMengajarGuru $absensi)
    {
        Gate::authorize('verifikasi', $absensi);

        if ($absensi->status_verifikasi !== 'menunggu') {
            return back()->with('error', 'Absensi ini sudah diverifikasi sebelumnya.');
        }

        $data = $request->validate([
            'catatan_verifikasi' => ['nullable', 'string', 'max:500'],
        ]);

        // Absensi mengajar hanya boleh disetujui bila bukti sudah lengkap.
        $kurang = $absensi->alasanBelumLengkap();
        if ($kurang !== []) {
            return back()->with('error', 'Absensi belum dapat disetujui: '.implode(' ', $kurang));
        }

        $catatan = filled($data['catatan_verifikasi'] ?? null)
            ? trim((string) $data['catatan_verifikasi'])
            : null;

        $absensi->update([
            'status_verifikasi' => 'disetujui',
            'catatan_verifikasi' => $catatan,
            'diverifikasi_oleh' => $request->user()->id,
            'diverifikasi_pada' => now(),
        ]);

        CatatanAktivitas::catat('absensi_guru_disetujui', $absensi, [
            'guru_id' => $absensi->guru_id,
            'jadwal_pelajaran_id' => $absensi->jadwal_pelajaran_id,
            'tanggal' => $absensi->tanggal?->toDateString(),
            'status' => $absensi->status,
            'catatan' => $catatan,
        ]);

        return back()->with('success', 'Absensi mengajar berhasil disetujui.');
    }

    public function tolak(Request $request, AbsensiMengajarGuru $absensi)
    {
        Gate::authorize('verifikasi', $absensi);

        if ($absensi->status_verifikasi !== 'menunggu') {
            return back()->with('error', 'Absensi ini sudah diverifikasi sebelumnya.');
        }

        $data = $request->validate([
            'catatan_verifikasi' => ['required', 'string', 'max:500'],
        ], [
            'catatan_verifikasi.required' => 'Tuliskan alasan penolakan absensi.',
        ]);

        $catatan = trim((string) $data['catatan_verifikasi']);

        $absensi->update([
            'status_verifikasi' => 'ditolak',
            'catatan_verifikasi' => $catatan,
            'diverifikasi_oleh' => $request->user()->id,
            'diverifikasi_pada' => now(),
        ]);

        CatatanAktivitas::catat('absensi_guru_ditolak', $absensi, [
            'guru_id' => $absensi->guru_id,
            'jadwal_pelajaran_id' => $absensi->jadwal_pelajaran_id,
            'tanggal' => $absensi->tanggal?->toDateString(),
            'status' => $absensi->status,
            'catatan' => $catatan,
        ]);

        return back()->with('success', 'Absensi mengajar berhasil ditolak.');
    }

    private function tanggalValid(mixed $nilai): ?string
    {
        $teks = trim((string) $nilai);

        if ($teks === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $teks)) {
            return null;
        }

        try {
            $tanggal = Carbon::createFromFormat('Y-m-d', $teks);

            return $tanggal && $tanggal->format('Y-m-d') === $teks ? $teks : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
