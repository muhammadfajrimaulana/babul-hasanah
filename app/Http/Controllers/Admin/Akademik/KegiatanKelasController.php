<?php

namespace App\Http\Controllers\Admin\Akademik;

use App\Http\Controllers\Controller;
use App\Models\AbsensiGuruKegiatan;
use App\Models\Guru;
use App\Models\KegiatanKelas;
use App\Models\KegiatanKelasTarget;
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\MataPelajaran;
use App\Support\Akses;
use App\Support\Akademik;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KegiatanKelasController extends Controller
{
    use AuthorizesRequests;
    public function index(Request $request): View
    {
        $this->authorize('viewAny', KegiatanKelas::class);

        $user = auth()->user();
        $jenjangAdmin = Akses::jenjangSlug($user);
        $tahunAktif = Akademik::tahunAjaranAktif();
        $today = Carbon::today();

        $daftarJenjang = $this->daftarJenjangUntukUser($user, $jenjangAdmin);
        $slugJenjang = array_values(array_map(static fn (array $j) => (string) $j['slug'], $daftarJenjang));

        $kelasOptions = $this->kelasOptions($slugJenjang, $tahunAktif);
        $guruOptions = $this->guruOptions($jenjangAdmin);
        $mapelOptions = $this->mapelOptions($user, $jenjangAdmin);

        $galatMuat = null;
        $kegiatanData = [];
        $absensiData = [];
        $rekapBulanan = [];

        if (! KegiatanKelas::siap()) {
            $galatMuat = 'Tabel kegiatan kelas belum tersedia. Jalankan migrasi database terlebih dahulu.';
        } else {
            try {
                $kegiatanData = $this->muatKegiatan($user, $jenjangAdmin, $tahunAktif);
                $absensiData = $this->muatAbsensi($user, $jenjangAdmin, $tahunAktif);
                $rekapBulanan = $this->rekapBulanan($absensiData, $guruOptions, $today);
            } catch (\Throwable $e) {
                report($e);
                $galatMuat = 'Terjadi kesalahan saat memuat data kegiatan kelas. Periksa koneksi database lalu muat ulang halaman.';
            }
        }

        return view('dashboard.akademik.kegiatan-kelas.index', [
            'daftarJenjang' => $daftarJenjang,
            'jenjangAdmin' => $jenjangAdmin,
            'tahunAjaran' => $tahunAktif,
            'tahunPilihan' => Akademik::tahunAjaranPilihan(),
            'kelasOptions' => $kelasOptions,
            'guruOptions' => $guruOptions,
            'mapelOptions' => $mapelOptions,
            'kegiatanData' => $kegiatanData,
            'absensiData' => $absensiData,
            'rekapBulanan' => $rekapBulanan,
            'jenisKegiatan' => KegiatanKelas::JENIS,
            'statusAbsensi' => AbsensiGuruKegiatan::STATUS_LABEL,
            'today' => $today->toDateString(),
            'galatMuat' => $galatMuat,
            'bolehUbah' => $user->can('create', KegiatanKelas::class),
            'peranLabel' => Akses::label($user->role),
            'namaInstansi' => Akses::namaJenjang($user),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', KegiatanKelas::class);

        $user = auth()->user();
        $jenjangAdmin = Akses::jenjangSlug($user);
        $tahunAktif = Akademik::tahunAjaranAktif();
        $daftarJenjang = $this->daftarJenjangUntukUser($user, $jenjangAdmin);
        $slugJenjang = array_values(array_map(static fn (array $j) => (string) $j['slug'], $daftarJenjang));

        return view('dashboard.akademik.kegiatan-kelas.form', [
            'mode' => 'tambah',
            'kegiatan' => null,
            'daftarJenjang' => $daftarJenjang,
            'jenjangAdmin' => $jenjangAdmin,
            'tahunAjaran' => $tahunAktif,
            'tahunPilihan' => Akademik::tahunAjaranPilihan(),
            'kelasOptions' => $this->kelasOptions($slugJenjang, $tahunAktif),
            'guruOptions' => $this->guruOptions($jenjangAdmin),
            'mapelOptions' => $this->mapelOptions($user, $jenjangAdmin),
            'jenisKegiatan' => KegiatanKelas::JENIS,
            'peranLabel' => Akses::label($user->role),
            'namaInstansi' => Akses::namaJenjang($user),
        ]);
    }

    public function edit(KegiatanKelas $kegiatan): View
    {
        $this->authorize('update', $kegiatan);
        $this->pastikanKegiatanBolehDikelola($kegiatan);
        $kegiatan->loadMissing('targets');

        $user = auth()->user();
        $jenjangAdmin = Akses::jenjangSlug($user);
        $tahunAktif = Akademik::tahunAjaranAktif();
        $daftarJenjang = $this->daftarJenjangUntukUser($user, $jenjangAdmin);
        $slugJenjang = array_values(array_map(static fn (array $j) => (string) $j['slug'], $daftarJenjang));

        return view('dashboard.akademik.kegiatan-kelas.form', [
            'mode' => 'edit',
            'kegiatan' => $kegiatan,
            'daftarJenjang' => $daftarJenjang,
            'jenjangAdmin' => $jenjangAdmin,
            'tahunAjaran' => $tahunAktif,
            'tahunPilihan' => Akademik::tahunAjaranPilihan(),
            'kelasOptions' => $this->kelasOptions($slugJenjang, $tahunAktif),
            'guruOptions' => $this->guruOptions($jenjangAdmin),
            'mapelOptions' => $this->mapelOptions($user, $jenjangAdmin),
            'jenisKegiatan' => KegiatanKelas::JENIS,
            'peranLabel' => Akses::label($user->role),
            'namaInstansi' => Akses::namaJenjang($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', KegiatanKelas::class);
        $data = $this->validasiKegiatan($request);
        $this->pastikanCakupanBoleh($data['target_jenjang']);

        $kegiatan = DB::transaction(function () use ($data, $request) {
            $kegiatan = KegiatanKelas::create([
                'judul' => $data['judul'],
                'jenis' => $data['jenis'],
                'tahun_ajaran' => $data['tahun_ajaran'],
                'semua_kelas' => $data['semua_kelas'],
                'mata_pelajaran_id' => $data['mata_pelajaran_id'] ?? null,
                'kategori_label' => $data['kategori_label'] ?? null,
                'penanggung_jawab_guru_id' => $data['penanggung_jawab_guru_id'] ?? null,
                'penanggung_jawab_nama' => $data['penanggung_jawab_nama'] ?? null,
                'tanggal' => $data['tanggal'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'lokasi' => $data['lokasi'] ?? null,
                'deskripsi' => $data['deskripsi'] ?? null,
                'wajib_absensi_guru' => $request->boolean('wajib_absensi_guru', true),
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);
            $this->sinkronTarget($kegiatan, $data);
            CatatanAktivitas::catat('buat_kegiatan_kelas', $kegiatan, [
                'judul' => $kegiatan->judul,
                'tanggal' => (string) $kegiatan->tanggal,
                'jenis' => $kegiatan->jenis,
            ]);
            return $kegiatan;
        });

        return redirect()->route('admin.akademik.kegiatan-kelas.index')->with('success', 'Kegiatan "' . $kegiatan->judul . '" berhasil ditambahkan.');
    }

    public function update(Request $request, KegiatanKelas $kegiatan): RedirectResponse
    {
        $this->authorize('update', $kegiatan);
        $data = $this->validasiKegiatan($request);
        $this->pastikanCakupanBoleh($data['target_jenjang']);
        $this->pastikanKegiatanBolehDikelola($kegiatan);

        DB::transaction(function () use ($kegiatan, $data, $request) {
            $sebelum = $kegiatan->only(['judul', 'jenis', 'tanggal', 'jam_mulai', 'jam_selesai', 'lokasi', 'dibatalkan_pada']);
            $kegiatan->update([
                'judul' => $data['judul'],
                'jenis' => $data['jenis'],
                'tahun_ajaran' => $data['tahun_ajaran'],
                'semua_kelas' => $data['semua_kelas'],
                'mata_pelajaran_id' => $data['mata_pelajaran_id'] ?? null,
                'kategori_label' => $data['kategori_label'] ?? null,
                'penanggung_jawab_guru_id' => $data['penanggung_jawab_guru_id'] ?? null,
                'penanggung_jawab_nama' => $data['penanggung_jawab_nama'] ?? null,
                'tanggal' => $data['tanggal'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'lokasi' => $data['lokasi'] ?? null,
                'deskripsi' => $data['deskripsi'] ?? null,
                'wajib_absensi_guru' => $request->boolean('wajib_absensi_guru', true),
                'updated_by' => auth()->id(),
            ]);
            $this->sinkronTarget($kegiatan, $data);
            CatatanAktivitas::catat('ubah_kegiatan_kelas', $kegiatan, [
                'sebelum' => $sebelum,
                'sesudah' => $kegiatan->only(['judul', 'jenis', 'tanggal', 'jam_mulai', 'jam_selesai', 'lokasi', 'dibatalkan_pada']),
            ]);
        });

        return redirect()->route('admin.akademik.kegiatan-kelas.index')->with('success', 'Kegiatan "' . $kegiatan->judul . '" berhasil diperbarui.');
    }

    public function destroy(KegiatanKelas $kegiatan): RedirectResponse
    {
        $this->authorize('delete', $kegiatan);
        $this->pastikanKegiatanBolehDikelola($kegiatan);

        if ($kegiatan->absensiGuru()->exists()) {
            return back()->with('error', 'Kegiatan yang sudah memiliki absensi tidak bisa dihapus. Batalkan kegiatan jika tidak jadi dilaksanakan.');
        }

        $judul = $kegiatan->judul;
        DB::transaction(function () use ($kegiatan, $judul) {
            CatatanAktivitas::catat('hapus_kegiatan_kelas', null, [
                'kegiatan_id' => $kegiatan->id,
                'judul' => $judul,
            ]);
            $kegiatan->targets()->delete();
            $kegiatan->delete();
        });

        return back()->with('success', 'Kegiatan "' . $judul . '" berhasil dihapus.');
    }

    public function duplicate(KegiatanKelas $kegiatan): RedirectResponse
    {
        $this->authorize('create', KegiatanKelas::class);
        $this->pastikanKegiatanBolehDikelola($kegiatan);

        $baru = DB::transaction(function () use ($kegiatan) {
            $baru = $kegiatan->replicate(['dibatalkan_pada', 'dibatalkan_oleh', 'created_by', 'updated_by']);
            $baru->judul = trim($kegiatan->judul . ' (Salinan)');
            $baru->dibatalkan_pada = null;
            $baru->dibatalkan_oleh = null;
            $baru->created_by = auth()->id();
            $baru->updated_by = auth()->id();
            $baru->push();
            foreach ($kegiatan->targets as $target) {
                $baru->targets()->create($target->only(['jenjang', 'kelas_id', 'kelas_nama']));
            }
            CatatanAktivitas::catat('duplikat_kegiatan_kelas', $baru, [
                'sumber_id' => $kegiatan->id,
                'judul' => $baru->judul,
            ]);
            return $baru;
        });

        return back()->with('success', 'Kegiatan berhasil diduplikasi menjadi "' . $baru->judul . '".');
    }

    public function cancel(KegiatanKelas $kegiatan): RedirectResponse
    {
        $this->authorize('cancel', $kegiatan);
        $this->pastikanKegiatanBolehDikelola($kegiatan);

        if ($kegiatan->dibatalkan_pada) {
            return back()->with('error', 'Kegiatan ini sudah dibatalkan.');
        }

        $kegiatan->update([
            'dibatalkan_pada' => now(),
            'dibatalkan_oleh' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);
        CatatanAktivitas::catat('batalkan_kegiatan_kelas', $kegiatan, ['judul' => $kegiatan->judul]);

        return back()->with('success', 'Kegiatan "' . $kegiatan->judul . '" berhasil dibatalkan.');
    }

    public function simpanAbsensi(Request $request, KegiatanKelas $kegiatan): RedirectResponse
    {
        $this->authorize('absen', $kegiatan);
        $this->pastikanKegiatanBolehDikelola($kegiatan);

        if ($kegiatan->dibatalkan_pada) {
            return back()->with('error', 'Absensi tidak bisa diisi untuk kegiatan yang sudah dibatalkan.');
        }
        if (! $kegiatan->wajib_absensi_guru) {
            return back()->with('error', 'Kegiatan ini tidak mewajibkan absensi guru.');
        }

        $data = $request->validate([
            'guru_id' => ['required', 'integer', Rule::exists('guru', 'id')],
            'status' => ['required', 'string', Rule::in(AbsensiGuruKegiatan::STATUS)],
            'jam_masuk' => ['nullable', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i', 'after_or_equal:jam_masuk'],
            'guru_pengganti_id' => ['nullable', 'integer', 'different:guru_id', Rule::exists('guru', 'id')],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'guru_id.required' => 'Guru wajib dipilih.',
            'status.required' => 'Status kehadiran wajib dipilih.',
            'jam_selesai.after_or_equal' => 'Jam selesai harus sama atau setelah jam masuk.',
            'guru_pengganti_id.different' => 'Guru pengganti harus berbeda dari guru yang diabsen.',
            'bukti.mimes' => 'Bukti harus berupa JPG, PNG, atau PDF.',
            'bukti.max' => 'Ukuran bukti maksimal 2 MB.',
        ]);

        if ($data['status'] === 'digantikan' && empty($data['guru_pengganti_id'])) {
            throw ValidationException::withMessages(['guru_pengganti_id' => 'Guru pengganti wajib dipilih saat status Digantikan.']);
        }

        $jamMasuk = $data['jam_masuk'] ?? null;
        if ($data['status'] === 'hadir' && ! $jamMasuk) {
            $jamMasuk = now()->format('H:i');
        }

        $menitTerlambat = null;
        if ($data['status'] === 'terlambat' && $jamMasuk) {
            $jadwal = Carbon::parse($kegiatan->tanggal->format('Y-m-d') . ' ' . substr((string) $kegiatan->jam_mulai, 0, 5));
            $masuk = Carbon::parse($kegiatan->tanggal->format('Y-m-d') . ' ' . $jamMasuk);
            $menitTerlambat = max(0, (int) $jadwal->diffInMinutes($masuk, false));
        }

        $buktiPath = $request->hasFile('bukti')
            ? $request->file('bukti')->store('absensi-guru-kegiatan', 'public')
            : null;

        $peringatan = $this->cekBentrokGuru((int) $data['guru_id'], $kegiatan);

        DB::transaction(function () use ($kegiatan, $data, $jamMasuk, $menitTerlambat, $buktiPath) {
            $absensi = AbsensiGuruKegiatan::query()
                ->where('kegiatan_kelas_id', $kegiatan->id)
                ->where('guru_id', $data['guru_id'])
                ->first();

            $payload = [
                'status' => $data['status'],
                'jam_masuk' => $jamMasuk,
                'jam_selesai' => $data['jam_selesai'] ?? null,
                'menit_terlambat' => $menitTerlambat,
                'guru_pengganti_id' => $data['status'] === 'digantikan' ? ($data['guru_pengganti_id'] ?? null) : null,
                'catatan' => $data['catatan'] ?? null,
                'sumber_input' => 'admin',
                'diinput_oleh' => auth()->id(),
            ];
            if ($buktiPath) {
                $payload['bukti_path'] = $buktiPath;
            }

            if ($absensi) {
                $this->authorize('ubahAbsensi', $absensi);
                $sebelum = $absensi->only(['status', 'jam_masuk', 'jam_selesai', 'menit_terlambat', 'guru_pengganti_id', 'bukti_path', 'catatan', 'sumber_input', 'diinput_oleh']);
                $absensi->update($payload);
                if ($buktiPath && ! empty($sebelum['bukti_path']) && $sebelum['bukti_path'] !== $buktiPath) {
                    Storage::disk('public')->delete($sebelum['bukti_path']);
                }
                CatatanAktivitas::catat('ubah_absensi_guru_kegiatan', $absensi, [
                    'kegiatan_id' => $kegiatan->id,
                    'guru_id' => $absensi->guru_id,
                    'sebelum' => $sebelum,
                    'sesudah' => $absensi->only(array_keys($sebelum)),
                ]);
            } else {
                $payload['kegiatan_kelas_id'] = $kegiatan->id;
                $payload['guru_id'] = $data['guru_id'];
                $absensi = AbsensiGuruKegiatan::create($payload);
                CatatanAktivitas::catat('buat_absensi_guru_kegiatan', $absensi, [
                    'kegiatan_id' => $kegiatan->id,
                    'guru_id' => $absensi->guru_id,
                    'status' => $absensi->status,
                ]);
            }
        });

        $redirect = back()->with('success', 'Absensi guru berhasil disimpan.');
        if ($peringatan) {
            $redirect->with('warning', $peringatan);
        }

        return $redirect;
    }

    public function riwayatAbsensi(KegiatanKelas $kegiatan, Guru $guru): JsonResponse
    {
        $this->authorize('view', $kegiatan);

        $absensi = AbsensiGuruKegiatan::query()
            ->where('kegiatan_kelas_id', $kegiatan->id)
            ->where('guru_id', $guru->id)
            ->first();

        if (! $absensi) {
            return response()->json(['data' => []]);
        }

        $logs = LogAktivitas::query()
            ->with('user:id,name')
            ->where('model_type', AbsensiGuruKegiatan::class)
            ->where('model_id', $absensi->id)
            ->latest()
            ->limit(30)
            ->get();

        $data = $logs->map(function (LogAktivitas $log) {
            $payload = is_array($log->data) ? $log->data : [];
            return [
                'waktu' => optional($log->created_at)->format('d M Y H:i'),
                'aksi' => $log->aksi,
                'user' => $log->user?->name ?? 'Sistem',
                'sebelum' => $payload['sebelum'] ?? null,
                'sesudah' => $payload['sesudah'] ?? null,
                'status' => $payload['status'] ?? ($payload['sesudah']['status'] ?? null),
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    public function eksporRekap(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', KegiatanKelas::class);

        $user = auth()->user();
        $jenjangAdmin = Akses::jenjangSlug($user);
        $tahunAktif = Akademik::tahunAjaranAktif();
        $absensiData = $this->muatAbsensi($user, $jenjangAdmin, $tahunAktif);

        $dari = trim((string) $request->query('dari', ''));
        $sampai = trim((string) $request->query('sampai', ''));
        $status = trim((string) $request->query('status', ''));
        $guruId = trim((string) $request->query('guru_id', ''));
        $jenjang = trim((string) $request->query('jenjang', ''));

        $rows = array_values(array_filter($absensiData, function (array $r) use ($dari, $sampai, $status, $guruId, $jenjang) {
            if ($dari !== '' && strcmp((string) $r['tanggal'], $dari) < 0) return false;
            if ($sampai !== '' && strcmp((string) $r['tanggal'], $sampai) > 0) return false;
            if ($status !== '' && (string) $r['status'] !== $status) return false;
            if ($guruId !== '' && (string) $r['guru_id'] !== $guruId) return false;
            if ($jenjang !== '' && ! in_array($jenjang, $r['jenjang_slugs'], true) && ! $r['semua_kelas']) return false;
            return true;
        }));

        $namaFile = 'rekap-absensi-guru-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Guru', 'Kegiatan', 'Mata Pelajaran/Kategori', 'Kelas', 'Tanggal', 'Jam Jadwal', 'Jam Masuk', 'Jam Selesai', 'Status', 'Menit Terlambat', 'Guru Pengganti', 'Catatan', 'Sumber Input']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['guru_nama'], $r['kegiatan_judul'], $r['kategori'], $r['kelas_label'],
                    $r['tanggal_label'], $r['jam_jadwal'], $r['jam_masuk'] ?: '-', $r['jam_selesai'] ?: '-',
                    $r['status_label'], $r['menit_terlambat'] ?? '-', $r['guru_pengganti_nama'] ?: '-',
                    $r['catatan'] ?: '-', $r['sumber_input'],
                ]);
            }
            fclose($out);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* ===================== Helpers ===================== */

    private function daftarJenjangUntukUser($user, ?string $jenjangAdmin): array
    {
        $daftar = Jenjang::semua();
        if (Akses::dibatasiJenjang($user)) {
            $daftar = array_values(array_filter($daftar, static fn (array $j) => $j['slug'] === $jenjangAdmin));
        }

        return array_values(array_map(static fn (array $j) => [
            'slug' => (string) $j['slug'],
            'kode' => (string) ($j['kode'] ?? $j['slug']),
            'nama' => (string) $j['nama'],
            'ikon' => (string) ($j['ikon'] ?? 'fa-graduation-cap'),
            'warna' => (string) ($j['warna'] ?? '#059669'),
        ], $daftar));
    }

    private function kelasOptions(array $slugJenjang, string $tahun): array
    {
        $opsi = [];
        if (! Kelas::siap() || $slugJenjang === []) {
            return $opsi;
        }
        $rows = Kelas::query()
            ->whereIn('jenjang', $slugJenjang)
            ->where('tahun_ajaran', $tahun)
            ->orderBy('nama')
            ->get(['id', 'jenjang', 'nama']);
        foreach ($rows as $row) {
            $opsi[] = [
                'id' => (int) $row->id,
                'jenjang' => (string) $row->jenjang,
                'nama' => (string) $row->nama,
            ];
        }
        return $opsi;
    }

    private function guruOptions(?string $jenjangAdmin): array
    {
        try {
            $q = Guru::query()->where('aktif', true)->orderBy('nama');
            // Tampilkan semua guru aktif; admin jenjang tetap boleh memilih guru lintas (mis. pengganti).
            return $q->get(['id', 'nama'])->map(static fn (Guru $g) => [
                'id' => (int) $g->id,
                'nama' => (string) $g->nama,
            ])->values()->all();
        } catch (\Throwable $e) {
            report($e);
            return [];
        }
    }

    private function mapelOptions($user, ?string $jenjangAdmin): array
    {
        try {
            $q = MataPelajaran::query()->where('aktif', true)->orderBy('nama');
            if ($jenjangAdmin) {
                $q->where('jenjang', $jenjangAdmin);
            }
            return $q->get(['id', 'nama', 'jenjang'])->map(static fn (MataPelajaran $m) => [
                'id' => (int) $m->id,
                'nama' => (string) $m->nama,
                'jenjang' => (string) $m->jenjang,
            ])->values()->all();
        } catch (\Throwable $e) {
            report($e);
            return [];
        }
    }

    private function muatKegiatan($user, ?string $jenjangAdmin, string $tahunAktif): array
    {
        $query = KegiatanKelas::query()
            ->with([
                'targets',
                'mataPelajaran:id,nama',
                'penanggungJawab:id,nama',
                'absensiGuru:id,kegiatan_kelas_id,guru_id,status,jam_masuk,jam_selesai,menit_terlambat,guru_pengganti_id,catatan,sumber_input',
                'absensiGuru.guruPengganti:id,nama',
            ])
            ->where('tahun_ajaran', $tahunAktif)
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai');

        if (Akses::dibatasiJenjang($user) && $jenjangAdmin) {
            $query->where(function ($q) use ($jenjangAdmin) {
                $q->where('semua_kelas', true)
                    ->orWhereHas('targets', fn ($t) => $t->where('jenjang', $jenjangAdmin));
            });
        }

        $items = $query->get();
        $now = now();

        return $items->map(function (KegiatanKelas $k) use ($now) {
            $status = $k->statusOtomatis($now);
            $targets = $k->targets;
            $semua = (bool) $k->semua_kelas;
            $jenjangSlugs = $semua ? [] : $targets->pluck('jenjang')->filter()->unique()->values()->all();
            $kelasNames = $semua ? [] : $targets->pluck('kelas_nama')->filter()->unique()->values()->all();
            $kelasIds = $semua ? [] : $targets->pluck('kelas_id')->filter()->unique()->values()->all();

            $jenjangLabel = 'Semua Jenjang';
            $kelasLabel = 'Semua Kelas';
            if (! $semua) {
                $uniqJenjang = array_values(array_unique($jenjangSlugs));
                if (count($uniqJenjang) === 1) {
                    $info = Jenjang::cari($uniqJenjang[0]);
                    $jenjangLabel = (string) ($info['kode'] ?? $info['nama'] ?? $uniqJenjang[0]);
                } elseif (count($uniqJenjang) > 1) {
                    $jenjangLabel = count($uniqJenjang) . ' Jenjang';
                }
                $namaKelasSpesifik = $targets->filter(fn ($t) => ! empty($t->kelas_nama))->pluck('kelas_nama')->unique()->values()->all();
                $adaSemuaKelasDiJenjang = $targets->contains(fn ($t) => empty($t->kelas_nama) && empty($t->kelas_id));
                if ($adaSemuaKelasDiJenjang || $namaKelasSpesifik === []) {
                    $kelasLabel = 'Semua Kelas';
                } elseif (count($namaKelasSpesifik) === 1) {
                    $kelasLabel = (string) $namaKelasSpesifik[0];
                } else {
                    $kelasLabel = count($namaKelasSpesifik) . ' Kelas';
                }
            }

            $absenPj = null;
            if ($k->penanggung_jawab_guru_id) {
                $absenPj = $k->absensiGuru->firstWhere('guru_id', $k->penanggung_jawab_guru_id);
            }
            if (! $absenPj) {
                $absenPj = $k->absensiGuru->first();
            }

            return [
                'id' => (int) $k->id,
                'judul' => (string) $k->judul,
                'jenis' => (string) $k->jenis,
                'kategori' => $k->labelKategori(),
                'mata_pelajaran_id' => $k->mata_pelajaran_id ? (int) $k->mata_pelajaran_id : null,
                'kategori_label' => (string) ($k->kategori_label ?? ''),
                'penanggung_jawab_guru_id' => $k->penanggung_jawab_guru_id ? (int) $k->penanggung_jawab_guru_id : null,
                'penanggung_jawab_nama' => $k->namaPenanggungJawab(),
                'penanggung_jawab_is_guru' => (bool) $k->penanggung_jawab_guru_id,
                'tanggal' => $k->tanggal?->format('Y-m-d'),
                'tanggal_label' => $k->tanggal?->translatedFormat('d M Y'),
                'jam_mulai' => substr((string) $k->jam_mulai, 0, 5),
                'jam_selesai' => substr((string) $k->jam_selesai, 0, 5),
                'jam_label' => $k->labelWaktu(),
                'lokasi' => (string) ($k->lokasi ?? '-'),
                'deskripsi' => (string) ($k->deskripsi ?? ''),
                'wajib_absensi_guru' => (bool) $k->wajib_absensi_guru,
                'semua_kelas' => $semua,
                'jenjang_slugs' => $semua ? $this->semuaSlugJenjang() : $jenjangSlugs,
                'jenjang_label' => $jenjangLabel,
                'kelas_label' => $kelasLabel,
                'kelas_ids' => array_values($kelasIds),
                'kelas_namas' => array_values($kelasNames),
                'targets' => $targets->map(fn ($t) => [
                    'jenjang' => (string) $t->jenjang,
                    'kelas_id' => $t->kelas_id ? (int) $t->kelas_id : null,
                    'kelas_nama' => (string) ($t->kelas_nama ?? ''),
                ])->values()->all(),
                'status' => $status,
                'status_label' => $k->labelStatus($now),
                'is_dibatalkan' => (bool) $k->dibatalkan_pada,
                'absensi_status' => $absenPj?->status,
                'absensi_status_label' => $absenPj ? $absenPj->labelStatus() : null,
                'absensi_id' => $absenPj?->id,
                'absensi_catatan' => $absenPj?->catatan,
                'absensi_jam_masuk' => $absenPj?->jamMasukLabel(),
                'absensi_jam_selesai' => $absenPj?->jamSelesaiLabel(),
                'absensi_menit_terlambat' => $absenPj?->menit_terlambat,
                'absensi_guru_pengganti_id' => $absenPj?->guru_pengganti_id,
                'absensi_guru_pengganti_nama' => $absenPj?->guruPengganti?->nama,
                'ada_absensi' => $k->absensiGuru->isNotEmpty(),
                'jumlah_absensi' => $k->absensiGuru->count(),
            ];
        })->values()->all();
    }

    private function muatAbsensi($user, ?string $jenjangAdmin, string $tahunAktif): array
    {
        if (! AbsensiGuruKegiatan::siap()) {
            return [];
        }

        $query = AbsensiGuruKegiatan::query()
            ->with([
                'guru:id,nama',
                'guruPengganti:id,nama',
                'kegiatan:id,judul,jenis,tanggal,jam_mulai,jam_selesai,penanggung_jawab_guru_id,mata_pelajaran_id,kategori_label,semua_kelas,tahun_ajaran,wajib_absensi_guru,dibatalkan_pada',
                'kegiatan.mataPelajaran:id,nama',
                'kegiatan.targets',
            ])
            ->whereHas('kegiatan', function ($q) use ($tahunAktif, $user, $jenjangAdmin) {
                $q->where('tahun_ajaran', $tahunAktif);
                if (Akses::dibatasiJenjang($user) && $jenjangAdmin) {
                    $q->where(function ($qq) use ($jenjangAdmin) {
                        $qq->where('semua_kelas', true)
                            ->orWhereHas('targets', fn ($t) => $t->where('jenjang', $jenjangAdmin));
                    });
                }
            })
            ->latest('updated_at');

        return $query->get()->map(function (AbsensiGuruKegiatan $a) {
            $k = $a->kegiatan;
            $targets = $k?->targets ?? collect();
            $semua = (bool) ($k?->semua_kelas);
            $jenjangSlugs = $semua ? $this->semuaSlugJenjang() : $targets->pluck('jenjang')->filter()->unique()->values()->all();
            $namaKelasSpesifik = $targets->filter(fn ($t) => ! empty($t->kelas_nama))->pluck('kelas_nama')->unique()->values()->all();
            $adaSemuaKelasDiJenjang = $targets->contains(fn ($t) => empty($t->kelas_nama) && empty($t->kelas_id));
            if ($semua || $adaSemuaKelasDiJenjang || $namaKelasSpesifik === []) {
                $kelasLabel = 'Semua Kelas';
            } elseif (count($namaKelasSpesifik) === 1) {
                $kelasLabel = (string) $namaKelasSpesifik[0];
            } else {
                $kelasLabel = count($namaKelasSpesifik) . ' Kelas';
            }

            $jenjangLabel = 'Semua Jenjang';
            if (! $semua) {
                $uniq = array_values(array_unique($jenjangSlugs));
                if (count($uniq) === 1) {
                    $info = Jenjang::cari($uniq[0]);
                    $jenjangLabel = (string) ($info['kode'] ?? $info['nama'] ?? $uniq[0]);
                } elseif (count($uniq) > 1) {
                    $jenjangLabel = count($uniq) . ' Jenjang';
                }
            }

            return [
                'id' => (int) $a->id,
                'kegiatan_id' => (int) $a->kegiatan_kelas_id,
                'guru_id' => (int) $a->guru_id,
                'guru_nama' => (string) ($a->guru?->nama ?? '-'),
                'kegiatan_judul' => (string) ($k?->judul ?? '-'),
                'kategori' => $k ? $k->labelKategori() : '-',
                'kelas_label' => $kelasLabel,
                'jenjang_label' => $jenjangLabel,
                'jenjang_slugs' => $jenjangSlugs,
                'semua_kelas' => $semua,
                'tanggal' => $k?->tanggal?->format('Y-m-d'),
                'tanggal_label' => $k?->tanggal?->translatedFormat('d M Y'),
                'jam_jadwal' => $k ? $k->labelWaktu() : '-',
                'jam_masuk' => $a->jamMasukLabel() !== '-' ? $a->jamMasukLabel() : '',
                'jam_selesai' => $a->jamSelesaiLabel() !== '-' ? $a->jamSelesaiLabel() : '',
                'status' => (string) $a->status,
                'status_label' => $a->labelStatus(),
                'menit_terlambat' => $a->menit_terlambat,
                'guru_pengganti_id' => $a->guru_pengganti_id ? (int) $a->guru_pengganti_id : null,
                'guru_pengganti_nama' => (string) ($a->guruPengganti?->nama ?? ''),
                'catatan' => (string) ($a->catatan ?? ''),
                'sumber_input' => (string) ($a->sumber_input ?? 'admin'),
                'bukti_path' => (string) ($a->bukti_path ?? ''),
            ];
        })->values()->all();
    }

    private function rekapBulanan(array $absensiData, array $guruOptions, Carbon $today): array
    {
        $bulan = $today->format('Y-m');
        $perGuru = [];
        foreach ($guruOptions as $g) {
            $perGuru[(int) $g['id']] = [
                'guru_id' => (int) $g['id'],
                'nama' => (string) $g['nama'],
                'hadir' => 0,
                'terlambat' => 0,
                'izin' => 0,
                'sakit' => 0,
                'alpa' => 0,
                'digantikan' => 0,
                'total' => 0,
                'persen' => 0,
            ];
        }
        foreach ($absensiData as $row) {
            $tanggal = (string) ($row['tanggal'] ?? '');
            if (substr($tanggal, 0, 7) !== $bulan) {
                continue;
            }
            $gid = (int) $row['guru_id'];
            if (! isset($perGuru[$gid])) {
                $perGuru[$gid] = [
                    'guru_id' => $gid,
                    'nama' => (string) $row['guru_nama'],
                    'hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0, 'digantikan' => 0,
                    'total' => 0, 'persen' => 0,
                ];
            }
            $status = (string) $row['status'];
            if (isset($perGuru[$gid][$status])) {
                $perGuru[$gid][$status]++;
            }
            $perGuru[$gid]['total']++;
        }
        foreach ($perGuru as &$r) {
            $hadirEfektif = $r['hadir'] + $r['terlambat'] + $r['digantikan'];
            $r['persen'] = $r['total'] > 0 ? (int) round(($hadirEfektif / $r['total']) * 100) : 0;
        }
        unset($r);

        usort($perGuru, fn ($a, $b) => strcmp($a['nama'], $b['nama']));
        return array_values($perGuru);
    }

    /** @return array<string, mixed> */
    private function validasiKegiatan(Request $request): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'jenis' => ['required', 'string', Rule::in(KegiatanKelas::JENIS)],
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semua_kelas' => ['nullable', 'boolean'],
            'target_jenjang' => ['nullable', 'array'],
            'target_jenjang.*' => ['nullable', 'string', 'max:100'],
            'target_kelas' => ['nullable', 'array'],
            'target_kelas.*' => ['nullable', 'string', 'max:120'],
            'mata_pelajaran_id' => ['nullable', 'integer', Rule::exists('mata_pelajaran', 'id')],
            'kategori_label' => ['nullable', 'string', 'max:120'],
            'penanggung_jawab_guru_id' => ['nullable', 'integer', Rule::exists('guru', 'id')],
            'penanggung_jawab_nama' => ['nullable', 'string', 'max:150'],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'wajib_absensi_guru' => ['nullable', 'boolean'],
        ], [
            'judul.required' => 'Nama kegiatan wajib diisi.',
            'jenis.required' => 'Jenis kegiatan wajib dipilih.',
            'jenis.in' => 'Jenis kegiatan tidak valid.',
            'tanggal.required' => 'Tanggal kegiatan wajib diisi.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus 2026/2027.',
        ]);

        $data['semua_kelas'] = $request->boolean('semua_kelas');

        if (! $data['semua_kelas']) {
            $targets = $this->normalisasiTarget($request);
            if ($targets === []) {
                throw ValidationException::withMessages([
                    'target_jenjang' => 'Pilih minimal satu jenjang/kelas, atau centang "Semua Kelas".',
                ]);
            }
            $data['target_jenjang'] = $targets;
        } else {
            $data['target_jenjang'] = [];
        }

        // Admin jenjang dipaksa ke jenjangnya.
        $user = auth()->user();
        if (Akses::dibatasiJenjang($user)) {
            $slug = Akses::jenjangSlug($user);
            if (! $slug) {
                abort(403, 'Akun Admin Jenjang belum memiliki jenjang.');
            }
            $data['semua_kelas'] = false;
            $targets = $this->normalisasiTarget($request);
            $targets = array_values(array_filter($targets, static fn ($t) => $t['jenjang'] === $slug));
            if ($targets === []) {
                // default: semua kelas di jenjang admin
                $targets = [['jenjang' => $slug, 'kelas_id' => null, 'kelas_nama' => null]];
            }
            $data['target_jenjang'] = $targets;
        }

        // Isi nama penanggung jawab dari guru jika kosong.
        if (! empty($data['penanggung_jawab_guru_id']) && empty($data['penanggung_jawab_nama'])) {
            $guru = Guru::find((int) $data['penanggung_jawab_guru_id']);
            $data['penanggung_jawab_nama'] = $guru?->nama;
        }

        return $data;
    }

    /** @return array<int, array{jenjang:string, kelas_id:?int, kelas_nama:?string}> */
    private function normalisasiTarget(Request $request): array
    {
        $jenjangs = (array) $request->input('target_jenjang', []);
        $kelas = (array) $request->input('target_kelas', []);
        $result = [];

        // Bentuk 1: target_jenjang[] berisi slug jenjang, target_kelas[] berisi "jenjang|kelas_id|kelas_nama" atau "jenjang|all"
        foreach ($kelas as $item) {
            $item = trim((string) $item);
            if ($item === '') continue;
            $parts = explode('|', $item);
            $slug = Jenjang::normalisasi($parts[0] ?? '') ?: trim((string) ($parts[0] ?? ''));
            if ($slug === '') continue;
            $kelasId = isset($parts[1]) && $parts[1] !== '' && $parts[1] !== 'all' ? (int) $parts[1] : null;
            $kelasNama = isset($parts[2]) && trim((string) $parts[2]) !== '' ? trim((string) $parts[2]) : null;
            if ($kelasId && ! $kelasNama) {
                $kelasModel = Kelas::find($kelasId);
                $kelasNama = $kelasModel?->nama;
            }
            $result[] = ['jenjang' => $slug, 'kelas_id' => $kelasId, 'kelas_nama' => $kelasNama];
        }

        // Bentuk 2: hanya jenjang dipilih (berarti semua kelas di jenjang itu)
        if ($result === []) {
            foreach ($jenjangs as $slug) {
                $slug = Jenjang::normalisasi((string) $slug) ?: trim((string) $slug);
                if ($slug === '') continue;
                $result[] = ['jenjang' => $slug, 'kelas_id' => null, 'kelas_nama' => null];
            }
        }

        // Unikkan
        $uniq = [];
        foreach ($result as $r) {
            $key = $r['jenjang'] . '|' . ($r['kelas_id'] ?? 'all') . '|' . ($r['kelas_nama'] ?? '');
            $uniq[$key] = $r;
        }

        return array_values($uniq);
    }

    private function sinkronTarget(KegiatanKelas $kegiatan, array $data): void
    {
        $kegiatan->targets()->delete();
        if (! empty($data['semua_kelas'])) {
            return;
        }
        foreach (($data['target_jenjang'] ?? []) as $target) {
            $kegiatan->targets()->create([
                'jenjang' => $target['jenjang'],
                'kelas_id' => $target['kelas_id'],
                'kelas_nama' => $target['kelas_nama'],
            ]);
        }
    }

    private function pastikanCakupanBoleh(array $targets): void
    {
        $user = auth()->user();
        if (! Akses::dibatasiJenjang($user)) {
            return;
        }
        $slug = Akses::jenjangSlug($user);
        foreach ($targets as $t) {
            if (($t['jenjang'] ?? '') !== $slug) {
                abort(403, 'Anda tidak berhak mengelola kegiatan untuk jenjang lain.');
            }
        }
    }

    private function pastikanKegiatanBolehDikelola(KegiatanKelas $kegiatan): void
    {
        $user = auth()->user();
        if (! Akses::dibatasiJenjang($user)) {
            return;
        }
        $slug = Akses::jenjangSlug($user);
        if (! $slug) {
            abort(403, 'Akun Admin Jenjang belum memiliki jenjang.');
        }
        $kegiatan->loadMissing('targets');
        if (! $kegiatan->semua_kelas && ! $kegiatan->mencakupJenjang($slug)) {
            abort(403, 'Kegiatan ini berada di luar jenjang yang Anda tangani.');
        }
    }

    private function cekBentrokGuru(int $guruId, KegiatanKelas $kegiatan): ?string
    {
        $bentrok = KegiatanKelas::query()
            ->where('id', '!=', $kegiatan->id)
            ->whereDate('tanggal', $kegiatan->tanggal?->format('Y-m-d'))
            ->where('dibatalkan_pada', null)
            ->where(function ($q) use ($guruId) {
                $q->where('penanggung_jawab_guru_id', $guruId)
                    ->orWhereHas('absensiGuru', fn ($a) => $a->where('guru_id', $guruId));
            })
            ->where('jam_mulai', '<', $kegiatan->jam_selesai)
            ->where('jam_selesai', '>', $kegiatan->jam_mulai)
            ->first(['id', 'judul', 'jam_mulai', 'jam_selesai']);

        if (! $bentrok) {
            return null;
        }

        $mulai = substr((string) $bentrok->jam_mulai, 0, 5);
        $selesai = substr((string) $bentrok->jam_selesai, 0, 5);
        return 'Peringatan: guru ini memiliki jadwal lain yang bentrok ("' . $bentrok->judul . '" pukul ' . $mulai . ' - ' . $selesai . ').';
    }

    /** @return array<int, string> */
    private function semuaSlugJenjang(): array
    {
        return array_values(array_map(static fn (array $j) => (string) $j['slug'], Jenjang::semua()));
    }
}
