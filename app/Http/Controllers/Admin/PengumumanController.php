<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InfoHarian;
use App\Models\Pengumuman;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Pengumuman per jenjang dan per penerima.
 *
 * - Superadmin, Pengurus & Pembina boleh membuat untuk semua jenjang.
 * - Admin Jenjang hanya untuk jenjangnya sendiri (dipaksa sistem).
 * - Penerima dapat dicentang lebih dari satu: Wali Santri, Alumni, Admin Jenjang, Guru.
 * - Wali Santri & Alumni membaca dari portalnya; Guru membaca dari dashboard guru sesuai penerima.
 */
class PengumumanController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $bolehUbah = $user->bisa('pengumuman.ubah');
        $jenjangAdmin = Akses::jenjangSlug($user);

        $query = Pengumuman::query()->with('pembuat');
        $filterJenjang = '';

        if (Akses::dibatasiJenjang($user)) {
            // Admin Jenjang: hanya pengumuman jenjangnya, bukan pengumuman global.
            $query->where('target_jenjang', $jenjangAdmin ?: '__tidak_ada__');
        } elseif ($request->filled('jenjang')) {
            $slug = Jenjang::normalisasi($request->input('jenjang'));

            if ($slug) {
                $filterJenjang = $slug;
                $query->where(function ($q) use ($slug) {
                    $q->whereNull('target_jenjang')
                        ->orWhere('target_jenjang', $slug);
                });
            }
        }

        $penerimaTerpilih = $this->normalisasiFilterPenerima($request->input('penerima'));

        if ($penerimaTerpilih !== '') {
            $query->denganPenerima($penerimaTerpilih);
        }

        $cari = mb_substr(trim((string) $request->input('q', '')), 0, 100);

        if ($cari !== '') {
            $query->where(function ($q) use ($cari) {
                $q->where('judul', 'like', '%'.$cari.'%')
                    ->orWhere('isi', 'like', '%'.$cari.'%');
            });
        }

        // Susun kalender sebelum pagination agar event tidak terpengaruh
        // offset/limit halaman daftar pengumuman.
        $kalenderEvents = $this->kalenderEvents($query);
        $pengumuman = $query->orderByDesc('tanggal')->orderByDesc('id')->paginate(8)->withQueryString();

        return view('dashboard.pengumuman.index', [
            'pengumuman' => $pengumuman,
            'kalenderEvents' => $kalenderEvents,
            'bolehUbah' => $bolehUbah,
            'jenjangAdmin' => $jenjangAdmin,
            'daftarJenjang' => Jenjang::semua(),
            'daftarPenerima' => Pengumuman::PENERIMA,
            'targetTerpilih' => $filterJenjang,
            'penerimaTerpilih' => $penerimaTerpilih,
            'cari' => $cari,
        ]);
    }

    /**
     * Event kalender gabungan: pengumuman (sesuai filter aktif) dan jadwal
     * dari Info Harian. Aman bila tabel belum tersedia.
     *
     * @return array<int, array<string, mixed>>
     */
    private function kalenderEvents($query): array
    {
        $warna = [
            'Pengumuman' => '#2563eb',
            'Jadwal' => '#12a67a',
            'Agenda' => '#c08a1c',
            'Libur' => '#d6525a',
        ];

        $events = [];

        try {
            $pengumumanKalender = (clone $query)
                ->reorder()
                ->orderBy('tanggal')
                ->orderBy('id')
                ->take(120)
                ->get();

            foreach ($pengumumanKalender as $p) {
                if (! $p->tanggal) {
                    continue;
                }

                $events[] = [
                    'title' => $p->judul,
                    'date' => $p->tanggal->format('Y-m-d'),
                    'time' => '-',
                    'category' => 'Pengumuman',
                    'desc' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $p->isi))), 140),
                    'color' => $warna['Pengumuman'],
                    'sumber' => $p->labelTarget(),
                ];
            }
        } catch (\Throwable $e) {
            // Biarkan daftar jadwal tetap tampil bila pengumuman gagal dimuat.
        }

        try {
            if (class_exists(InfoHarian::class) && Schema::hasTable((new InfoHarian)->getTable())) {
                $jadwal = InfoHarian::jenis('jadwal')->aktif()->berlaku()->sudahTerbit()
                    ->orderBy('tanggal')->orderBy('jam')
                    ->take(120)->get();

                foreach ($jadwal as $j) {
                    if (! $j->tanggal) {
                        continue;
                    }

                    $kategori = $j->kategori ?? 'Jadwal';

                    $events[] = [
                        'title' => $j->judul,
                        'date' => $j->tanggal->format('Y-m-d'),
                        'time' => $j->jam ?? '-',
                        'category' => $kategori,
                        'desc' => $j->isi ?? '',
                        'color' => $warna[$kategori] ?? '#8b5cc6',
                        'sumber' => 'Info Harian',
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Jadwal Info Harian belum tersedia; kalender tetap berisi pengumuman.
        }

        return $events;
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        abort_unless($user->bisa('pengumuman.ubah'), 403);

        $data = $this->validasi($request, $user);

        $payload = [
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'tanggal' => $data['tanggal'],
            'target_jenjang' => $data['target_jenjang'],
            'dibuat_oleh' => $user->id,
        ];

        if (Pengumuman::punyaKolomPenerima()) {
            $payload['target_penerima'] = $data['target_penerima'];
        }

        $pengumuman = Pengumuman::create($payload);

        CatatanAktivitas::catat('buat_pengumuman', $pengumuman, [
            'judul' => $pengumuman->judul,
            'target' => $pengumuman->target_jenjang,
            'penerima' => $data['target_penerima'],
        ]);

        return back()->with('success', 'Pengumuman "'.$pengumuman->judul.'" berhasil dipublikasikan.');
    }

    public function update(Request $request, Pengumuman $pengumuman)
    {
        $user = auth()->user();
        $this->pastikanBolehKelola($user, $pengumuman);

        $data = $this->validasi($request, $user);

        $payload = [
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'tanggal' => $data['tanggal'],
            'target_jenjang' => $data['target_jenjang'],
        ];

        if (Pengumuman::punyaKolomPenerima()) {
            $payload['target_penerima'] = $data['target_penerima'];
        }

        $pengumuman->update($payload);

        CatatanAktivitas::catat('ubah_pengumuman', $pengumuman, [
            'judul' => $pengumuman->judul,
            'target' => $pengumuman->target_jenjang,
            'penerima' => $data['target_penerima'],
        ]);

        return back()->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Pengumuman $pengumuman)
    {
        $user = auth()->user();
        $this->pastikanBolehKelola($user, $pengumuman);

        $judul = $pengumuman->judul;
        $pengumuman->delete();

        CatatanAktivitas::catat('hapus_pengumuman', null, ['judul' => $judul]);

        return back()->with('success', 'Pengumuman "'.$judul.'" berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request, $user): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'isi' => ['required', 'string', 'max:5000'],
            'tanggal' => ['required', 'date'],
            'target_jenjang' => ['nullable', 'string', 'max:100'],
            'target_penerima' => ['required', 'array', 'min:1'],
            'target_penerima.*' => ['string', Rule::in(array_keys(Pengumuman::PENERIMA))],
        ], [
            'judul.required' => 'Judul pengumuman wajib diisi.',
            'isi.required' => 'Isi pengumuman wajib diisi.',
            'tanggal.required' => 'Tanggal pengumuman wajib diisi.',
            'target_penerima.required' => 'Pilih minimal satu penerima pengumuman.',
            'target_penerima.array' => 'Penerima pengumuman tidak valid.',
            'target_penerima.min' => 'Pilih minimal satu penerima pengumuman.',
            'target_penerima.*.in' => 'Penerima pengumuman tidak dikenali.',
        ]);

        if (Akses::dibatasiJenjang($user)) {
            $slug = Akses::jenjangSlug($user);

            if (! $slug) {
                abort(403, 'Akun Admin Jenjang belum memiliki jenjang.');
            }

            // Target dikunci ke jenjang sendiri; input lain diabaikan.
            $data['target_jenjang'] = $slug;
        } else {
            $slug = Jenjang::normalisasi($request->input('target_jenjang'));

            if ($request->filled('target_jenjang') && ! $slug) {
                abort(422, 'Target jenjang tidak dikenali.');
            }

            $data['target_jenjang'] = $slug; // null = semua jenjang
        }

        $data['target_penerima'] = implode(
            ',',
            Pengumuman::normalisasiDaftarPenerima($data['target_penerima'])
        );

        return $data;
    }

    /** Normalisasi filter penerima tunggal; nilai tak dikenal = tanpa filter. */
    private function normalisasiFilterPenerima($nilai): string
    {
        return Pengumuman::kodePenerimaDari(is_string($nilai) ? $nilai : null) ?? '';
    }

    private function pastikanBolehKelola($user, Pengumuman $pengumuman): void
    {
        abort_unless($user->bisa('pengumuman.ubah'), 403);

        if (! Akses::dibatasiJenjang($user)) {
            return;
        }

        $slug = Akses::jenjangSlug($user);

        // Admin Jenjang tidak boleh menyentuh pengumuman global / jenjang lain.
        abort_unless($slug && $pengumuman->target_jenjang === $slug, 403,
            'Pengumuman ini bukan milik jenjang yang Anda tangani.');
    }
}
