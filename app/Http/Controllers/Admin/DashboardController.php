<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AbsensiMengajarGuru;
use App\Models\Album;
use App\Models\Alumni;
use App\Models\Berita;
use App\Models\Guru;
use App\Models\InfoHarian;
use App\Models\Izin;
use App\Models\Legalisir;
use App\Models\LogAktivitas;
use App\Models\PendaftaranOnline;
use App\Models\PengajuanPerubahan;
use App\Models\Pengumuman;
use App\Models\PrestasiSantri;
use App\Models\Program;
use App\Models\Santri;
use App\Models\User;
use App\Support\Akses;
use App\Support\Jenjang;
use App\Support\RekapJenjang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Halaman ini khusus Super Admin. Role lain diarahkan ke dashboard-nya
        // sendiri agar tidak pernah melihat data/layout yang salah.
        if (! Akses::superAdmin(auth()->user())) {
            return redirect()->route(Akses::dashboardRoute(auth()->user()));
        }

        $now = now();

        $totalSantri = $this->hitung(Santri::class);
        $totalPendaftar = PendaftaranOnline::count();
        $pendaftarMenunggu = PendaftaranOnline::where(function ($q) {
            $q->whereNull('status_pendaftaran')
                ->orWhereNotIn('status_pendaftaran', ['diterima', 'ditolak', 'Diterima', 'Ditolak']);
        })->count();
        $pendaftarTerbaru = PendaftaranOnline::latest()->take(5)->get();

        $totalBerita = Berita::published()->count();
        $beritaBulanIni = Berita::published()
            ->whereMonth('published_at', $now->month)
            ->whereYear('published_at', $now->year)
            ->count();

        $jmlGaleri = $this->hitung(Album::class);
        $totalAlumni = $this->hitung(Alumni::class);
        $totalPengguna = $this->hitung(User::class);
        $isSuperAdmin = in_array(strtolower((string) (auth()->user()->role ?? '')), ['super_admin', 'superadmin', 'super admin', 'super'], true);
        $jmlPrestasi = $this->hitung(PrestasiSantri::class);

        // ---- Data guru & antrean persetujuan (aman bila tabel belum tersedia) ----
        $totalGuru = $this->hitung(Guru::class);
        $guruAktif = $this->hitung(Guru::class, fn ($q) => $q->where('aktif', true));

        $izinMenunggu = $this->hitung(Izin::class, fn ($q) => $q->where('status', Izin::MENUNGGU));
        $legalisirMenunggu = $this->hitung(Legalisir::class, fn ($q) => $q->where('status', 'menunggu'));
        $pengajuanMenunggu = $this->hitung(PengajuanPerubahan::class, fn ($q) => $q->where('status', 'menunggu'));

        $absensiGuruMenunggu = 0;
        try {
            if (AbsensiMengajarGuru::siap()) {
                $absensiGuruMenunggu = AbsensiMengajarGuru::query()
                    ->where('status_verifikasi', 'menunggu')
                    ->count();
            }
        } catch (\Throwable $e) {
            $absensiGuruMenunggu = 0;
        }

        $totalAntrean = $pendaftarMenunggu + $izinMenunggu + $legalisirMenunggu
            + $pengajuanMenunggu + $absensiGuruMenunggu;

        // ---- Berita terbaru yang sudah tayang ----
        $beritaTerbaru = collect();
        try {
            if (Schema::hasTable((new Berita)->getTable())) {
                $beritaTerbaru = Berita::published()->terbaru()->take(4)->get();
            }
        } catch (\Throwable $e) {
            $beritaTerbaru = collect();
        }

        // ---- Log aktivitas terbaru ----
        $logTerbaru = collect();
        try {
            if (class_exists(LogAktivitas::class) && Schema::hasTable((new LogAktivitas)->getTable())) {
                $logTerbaru = LogAktivitas::with('user')->latest()->take(6)->get();
            }
        } catch (\Throwable $e) {
            $logTerbaru = collect();
        }
        // ---- Ambil nama jenjang berdasarkan relasi program atau kolom user ----
        $user = auth()->user()->load('program');

        // Deteksi nama jenjang secara bertingkat agar tidak pernah meleset:
        $namaJenjang = 'Pusat / Umum'; // Default

        if ($user->program) {
            // 1. Jika relasi program_id terhubung dengan benar
            $namaJenjang = $user->program->nama_program;
        } elseif (! empty($user->jenjang)) {
            // 2. Jika kolom 'jenjang' diisi slug (misal: 'mahad-aly') atau nama langsung
            $foundProgram = Program::where('slug', $user->jenjang)
                ->orWhere('nama_program', 'LIKE', '%'.$user->jenjang.'%')
                ->first();

            $namaJenjang = $foundProgram ? $foundProgram->nama_program : ucwords(str_replace('-', ' ', $user->jenjang));
        }

        $tahunAjaran = $now->month >= 7
            ? $now->year.'/'.($now->year + 1)
            : ($now->year - 1).'/'.$now->year;

        // ---- Grafik: Pendaftar per Jenjang ----
        $pendaftarPerJenjang = $this->pendaftarPerJenjang();

        // ---- Grafik: Santri per Jenjang ----
        $santriPerJenjang = $this->santriPerJenjang($totalSantri);

        // ---- Grafik: Alumni per Jenjang ----
        $alumniPerJenjang = $this->alumniPerJenjang($totalAlumni);

        // ---- Ringkasan data seluruh 7 jenjang ----
        $jenjangStats = RekapJenjang::ringkasan();

        // ---- Grafik: Tren pendaftar 6 bulan ----
        $tren = $this->trenPendaftar();

        // ---- Info Harian (dengan guard tabel belum ada) ----
        $infoHarian = [];
        try {
            if (class_exists(InfoHarian::class) && Schema::hasTable((new InfoHarian)->getTable())) {
                $infoHarian = InfoHarian::aktif()->berlaku()->sudahTerbit()
                    ->orderByDesc('penting')->orderByDesc('tanggal')->orderByDesc('urutan')
                    ->take(8)->get();
            }
        } catch (\Throwable $e) {
            $infoHarian = [];
        }

        // ---- Kalender: event dari InfoHarian (jenis jadwal) ----
        $kalenderEvents = [];
        try {
            if (class_exists(InfoHarian::class) && Schema::hasTable((new InfoHarian)->getTable())) {
                $kalenderEvents = InfoHarian::jenis('jadwal')->aktif()->berlaku()->sudahTerbit()
                    ->orderBy('tanggal')->orderBy('jam')
                    ->take(12)->get()->map(function ($e) {
                        return [
                            'title' => $e->judul,
                            'date' => $e->tanggal ? $e->tanggal->format('Y-m-d') : now()->format('Y-m-d'),
                            'time' => $e->jam ?? '-',
                            'category' => $e->kategori ?? 'Jadwal',
                            'desc' => $e->isi ?? '',
                            'color' => $this->warnaKategori($e->kategori ?? 'Jadwal'),
                        ];
                    })->all();
            }
        } catch (\Throwable $e) {
            $kalenderEvents = [];
        }

        // ---- Kalender: tambahkan pengumuman agar menyatu dengan fitur Pengumuman ----
        try {
            if (class_exists(Pengumuman::class) && Schema::hasTable((new Pengumuman)->getTable())) {
                $pengumumanKalender = Pengumuman::query()
                    ->whereNotNull('tanggal')
                    ->orderByDesc('tanggal')
                    ->orderByDesc('id')
                    ->take(60)
                    ->get();

                foreach ($pengumumanKalender as $p) {
                    if (! $p->tanggal) {
                        continue;
                    }

                    $kalenderEvents[] = [
                        'title' => $p->judul,
                        'date' => $p->tanggal->format('Y-m-d'),
                        'time' => '-',
                        'category' => 'Pengumuman',
                        'desc' => \Illuminate\Support\Str::limit(
                            trim(preg_replace('/\s+/', ' ', strip_tags((string) $p->isi))),
                            140
                        ),
                        'color' => '#2563eb',
                        'sumber' => 'Pengumuman',
                        'url' => route('admin.pengumuman.index'),
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Kalender tetap menampilkan jadwal Info Harian bila pengumuman gagal dimuat.
        }

        // ---- Agenda terdekat ----
        $agenda = $this->agendaTerdekat();

        // ---- Pengumuman terbaru untuk kartu dashboard ----
        $pengumumanTerbaru = collect();
        $totalPengumuman = 0;

        try {
            if (class_exists(Pengumuman::class) && Schema::hasTable((new Pengumuman)->getTable())) {
                $totalPengumuman = Pengumuman::count();
                $pengumumanTerbaru = Pengumuman::query()
                    ->orderByDesc('tanggal')
                    ->orderByDesc('id')
                    ->take(3)
                    ->get();
            }
        } catch (\Throwable $e) {
            $pengumumanTerbaru = collect();
            $totalPengumuman = 0;
        }

        // ---- Panel Dashboard Jenjang (Super Admin bisa kelola semua jenjang) ----
        // Data ini sama dengan halaman Dashboard Jenjang: statistik, form input
        // nilai/prestasi, tabel alumni, dan santri untuk jenjang terpilih.
        $jenjangPanel = app(RoleDashboardController::class)->dataJenjang($request);

        // ---- Komposisi putra/putri (kolom bisa belum ada sebelum migrasi) ----
        [$santriPutra, $santriPutri] = $this->komposisiJenisKelamin();
        $komposisiKelamin = ($santriPutra + $santriPutri) > 0
            ? "Putra: {$santriPutra} | Putri: {$santriPutri}"
            : 'Jenis kelamin belum diisi';

        $data = [
            'totalSantri' => $totalSantri,
            'santriPutra' => $santriPutra,
            'santriPutri' => $santriPutri,
            'komposisiKelamin' => $komposisiKelamin,
            'totalPendaftar' => $totalPendaftar,
            'pendaftarMenunggu' => $pendaftarMenunggu,
            'pendaftarTerbaru' => $pendaftarTerbaru,
            'totalBerita' => $totalBerita,
            'beritaBulanIni' => $beritaBulanIni,
            'jmlGaleri' => $jmlGaleri,
            'totalAlumni' => $totalAlumni,
            'totalPengguna' => $totalPengguna,
            'isSuperAdmin' => $isSuperAdmin,
            'jmlPrestasi' => $jmlPrestasi,
            'totalGuru' => $totalGuru,
            'guruAktif' => $guruAktif,
            'izinMenunggu' => $izinMenunggu,
            'legalisirMenunggu' => $legalisirMenunggu,
            'pengajuanMenunggu' => $pengajuanMenunggu,
            'absensiGuruMenunggu' => $absensiGuruMenunggu,
            'totalAntrean' => $totalAntrean,
            'beritaTerbaru' => $beritaTerbaru,
            'logTerbaru' => $logTerbaru,
            'tahunAjaran' => $tahunAjaran,
            'tren' => $tren,
            'komposisi' => $santriPerJenjang,
            'agenda' => $agenda,
            'pendaftarPerJenjang' => $pendaftarPerJenjang,
            'santriPerJenjang' => $santriPerJenjang,
            'alumniPerJenjang' => $alumniPerJenjang,
            'jenjangStats' => $jenjangStats,
            'jenjangPanel' => $jenjangPanel,
            'infoHarian' => $infoHarian,
            'pengumumanTerbaru' => $pengumumanTerbaru,
            'totalPengumuman' => $totalPengumuman,
            'kalenderEvents' => $kalenderEvents,
            'userAvatar' => auth()->user()->avatar ?? null,
            'namaJenjang' => $namaJenjang,
        ];

        return view('dashboard.index', $data);
    }

    /** Halaman pengaturan sistem (khusus Superadmin). */
    public function settings()
    {
        return view('dashboard.settings', [
            'user' => auth()->user(),
            'infoSistem' => [
                'Aplikasi' => config('app.name'),
                'Lingkungan' => app()->environment(),
                'Versi Laravel' => app()->version(),
                'Versi PHP' => PHP_VERSION,
                'Zona Waktu' => config('app.timezone'),
                'URL Aplikasi' => config('app.url'),
            ],
        ]);
    }

    /** Halaman pengaturan profil pengguna yang login. */
    public function profil()
    {
        return view('dashboard.profil', [
            'user' => auth()->user(),
        ]);
    }

    /**
     * Update nama & email akun sendiri.
     *
     * Role sengaja TIDAK bisa diubah dari halaman ini. Perubahan role hanya
     * boleh lewat halaman Super Admin > Pengguna agar ada pemeriksaan
     * "Super Admin terakhir" dan tidak terjadi eskalasi hak akses.
     */
    public function updateProfil(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,'.$user->id,
        ]);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->save();

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    /** Ganti / reset password akun yang login. */
    public function updatePassword(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user->password = Hash::make($request->password);
        $user->save();

        return back()->with('success', 'Password berhasil diubah.');
    }

    /** Upload / ubah foto profil. */
    public function updateAvatar(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'avatar' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'avatar.required' => 'Pilih file foto terlebih dahulu.',
            'avatar.image' => 'File yang dipilih bukan gambar.',
            'avatar.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto maksimal 2 MB.',
            'avatar.uploaded' => 'Foto gagal diunggah (melebihi batas server).',
        ]);

        $lama = $user->avatar;
        $path = $request->file('avatar')->store('avatars', 'public');

        if (! $path) {
            return back()->with('error', 'Foto gagal diunggah. Silakan coba lagi.');
        }

        $user->avatar = $path;
        $user->save();

        // Hapus foto lama hanya setelah foto baru benar-benar tersimpan.
        if ($lama && $lama !== $path) {
            Storage::disk('public')->delete($lama);
        }

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    /** Cek model aman. */
    private function modelAda(string $model): bool
    {
        try {
            return class_exists($model);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Hitung data dengan aman. */
    private function hitung(string $model, ?callable $filter = null): int
    {
        if (! $this->modelAda($model)) {
            return 0;
        }
        $instance = new $model;
        if (! Schema::hasTable($instance->getTable())) {
            return 0;
        }
        try {
            $query = $model::query();
            if ($filter) {
                $filter($query);
            }

            return $query->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /** Jumlah santri putra/putri; aman bila kolom belum tersedia. */
    private function komposisiJenisKelamin(): array
    {
        if (! Santri::siapJenisKelamin()) {
            return [0, 0];
        }

        try {
            $rekap = Santri::query()
                ->selectRaw('jenis_kelamin, COUNT(*) as jml')
                ->whereIn('jenis_kelamin', array_keys(Santri::JENIS_KELAMIN))
                ->groupBy('jenis_kelamin')
                ->pluck('jml', 'jenis_kelamin');

            return [(int) ($rekap['L'] ?? 0), (int) ($rekap['P'] ?? 0)];
        } catch (\Throwable $e) {
            return [0, 0];
        }
    }

    /** Jumlah pendaftar per jenjang tujuan. */
    private function pendaftarPerJenjang(): array
    {
        $model = PendaftaranOnline::class;
        if (! $this->modelAda($model) || ! Schema::hasTable((new $model)->getTable())) {
            return [];
        }
        try {
            $rows = $model::query()
                ->selectRaw('jenjang_tujuan as jenjang, COUNT(*) as jml')
                ->whereNotNull('jenjang_tujuan')
                ->groupBy('jenjang_tujuan')
                ->get();

            $hasil = [];

            foreach ($this->agregatJenjang($rows, 'jenjang') as $slug => $jml) {
                $info = Jenjang::cari($slug);

                $hasil[] = [
                    'jenjang' => $info['nama'] ?? 'Lainnya',
                    'jml' => $jml,
                ];
            }

            return $hasil;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Komposisi santri per jenjang pendidikan: [nama, persen, jumlah, warna, ikon]. */
    private function santriPerJenjang(int $total): array
    {
        $model = Santri::class;
        if ($total === 0 || ! $this->modelAda($model)) {
            return [];
        }
        try {
            $rows = $model::query()
                ->selectRaw('jenjang_pendidikan as jenjang, COUNT(*) as jml')
                ->whereNotNull('jenjang_pendidikan')
                ->groupBy('jenjang_pendidikan')
                ->get();
        } catch (\Throwable $e) {
            return [];
        }

        $warna = ['#17402f', '#b08d3e', '#3b82c4', '#8b5cc6', '#d6525a', '#0e9f8e', '#9cb49d'];
        $ikon = 'fa-graduation-cap';

        $agregat = $this->agregatJenjang($rows, 'jenjang');
        $total = array_sum($agregat);

        if ($total === 0) {
            return [];
        }

        $hasil = [];
        $i = 0;

        foreach ($agregat as $slug => $jml) {
            $info = Jenjang::cari($slug);

            $hasil[] = [
                'jenjang' => $info['nama'] ?? 'Lainnya',
                'persen' => round($jml / $total * 100),
                'jml' => $jml,
                'warna' => $info['warna'] ?? $warna[$i % count($warna)],
                'ikon' => $info['ikon'] ?? $ikon,
            ];

            $i++;
        }

        return $hasil;
    }

    /** Alumni per jenjang. */
    private function alumniPerJenjang(int $total): array
    {
        $model = Alumni::class;
        if ($total === 0 || ! $this->modelAda($model)) {
            return [];
        }
        try {
            $rows = $model::query()
                ->selectRaw('jenjang, COUNT(*) as jml')
                ->whereNotNull('jenjang')
                ->groupBy('jenjang')
                ->get();

            $hasil = [];

            foreach ($this->agregatJenjang($rows, 'jenjang') as $slug => $jml) {
                $info = Jenjang::cari($slug);

                $hasil[] = [
                    'jenjang' => $info['nama'] ?? 'Lainnya',
                    'jml' => $jml,
                ];
            }

            return $hasil;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Gabungkan baris agregat per jenjang menjadi [slug => jumlah].
     *
     * Nilai jenjang di database bisa berupa nama resmi, kode, atau variasi
     * penulisan lama. Semuanya dinormalisasi lewat Jenjang::normalisasi();
     * jenjang yang sudah dihapus tidak lagi muncul di grafik. Baris yang tidak
     * dikenali digabung pada kunci '-'.
     *
     * @param  Collection<int, object>  $rows
     * @return array<string, int>
     */
    private function agregatJenjang($rows, string $kolom = 'jenjang'): array
    {
        $hasil = [];

        foreach ($rows as $row) {
            $nilai = trim((string) ($row->{$kolom} ?? ''));
            $slug = Jenjang::normalisasi($nilai) ?: '-';
            $hasil[$slug] = ($hasil[$slug] ?? 0) + (int) ($row->jml ?? 0);
        }

        arsort($hasil);

        return $hasil;
    }

    /** Jumlah pendaftar per bulan, 6 bulan terakhir. */
    private function trenPendaftar(): array
    {
        $tren = [];
        for ($i = 5; $i >= 0; $i--) {
            $awal = now()->subMonths($i)->startOfMonth();
            $label = $awal->copy()->locale('id')->translatedFormat('M');
            $tren[$label] = PendaftaranOnline::whereBetween('created_at', [$awal, $awal->copy()->endOfMonth()])->count();
        }

        return $tren;
    }

    /** Agenda terdekat (dari InfoHarian jadwal). */
    private function agendaTerdekat(): array
    {
        try {
            if (! class_exists(InfoHarian::class) || ! Schema::hasTable((new InfoHarian)->getTable())) {
                return [];
            }

            return InfoHarian::jenis('jadwal')->aktif()->berlaku()->sudahTerbit()
                ->orderBy('tanggal')->orderBy('jam')
                ->take(3)->get()->map(function ($k) {
                    $tgl = Carbon::parse($k->tanggal)->locale('id');

                    return [
                        $tgl->format('d'),
                        $k->judul ?? 'Kegiatan',
                        $k->jam ?? '-',
                        $k->kategori ?? '-',
                        strtoupper($tgl->translatedFormat('M')),
                    ];
                })->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function warnaKategori(string $kategori): string
    {
        return match ($kategori) {
            'Pengumuman' => '#3b82c4',
            'Jadwal' => '#12a67a',
            'Agenda' => '#c08a1c',
            'Libur' => '#d6525a',
            default => '#8b5cc6',
        };
    }
}
