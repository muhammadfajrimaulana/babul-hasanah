<?php

namespace App\Support;

use App\Models\Berita;
use App\Models\InfoHarian;
use App\Models\Izin;
use App\Models\NilaiSantri;
use App\Models\PendaftaranOnline;
use App\Models\Pengumuman;
use App\Models\PrestasiSantri;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Pusat notifikasi panel admin.
 *
 * Notifikasi dikumpulkan langsung dari tabel modul terkait (tanpa tabel
 * notifikasi baru): pendaftaran, berita, info harian, pengumuman, akademik,
 * prestasi, dan izin pulang. Status "sudah dibaca" disimpan per pengguna di
 * cache (fallback ke session) sehingga notifikasi yang masuk saat admin sedang
 * tidak membuka panel tetap terhitung baru pada kunjungan berikutnya.
 */
class NotifikasiAdmin
{
    /** Kunci session cadangan bila cache tidak tersedia. */
    public const SESSION_KEY = 'notifikasi_admin_dibaca_pada';

    /** Jumlah notifikasi yang ditampilkan pada dropdown lonceng. */
    public const BATAS = 8;

    /** Jumlah maksimum baris yang diambil dari setiap modul. */
    private const MAKS_PER_SUMBER = 20;

    /** Lama riwayat yang dianggap "baru" untuk pengguna yang baru pertama kali. */
    private const HARI_AWAL = 7;

    /** Kelas warna ikon per jenis notifikasi. */
    private const WARNA = [
        'pendaftaran' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400',
        'berita' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400',
        'info' => 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400',
        'pengumuman' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
        'akademik' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400',
        'prestasi' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400',
        'izin' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400',
    ];

    /**
     * Ringkasan notifikasi untuk dropdown lonceng.
     *
     * @return array{
     *     daftar: Collection<int, array<string, mixed>>,
     *     belumDibaca: int,
     *     total: int,
     *     dibacaPada: Carbon
     * }
     */
    public static function ringkasan(int $batas = self::BATAS): array
    {
        $dibaca = self::dibacaPada();
        $semua = self::kumpulkan(self::MAKS_PER_SUMBER, $dibaca);
        $daftar = $semua->take($batas)->values();

        return [
            'daftar' => $daftar,
            'belumDibaca' => $semua->where('baru', true)->count(),
            'total' => $semua->count(),
            'dibacaPada' => $dibaca,
        ];
    }

    /**
     * Seluruh notifikasi (dipakai halaman "Lihat semua notifikasi").
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function semua(int $perSumber = 50): Collection
    {
        return self::kumpulkan($perSumber, self::dibacaPada());
    }

    /** Tandai seluruh notifikasi yang ada saat ini sudah dibaca. */
    public static function tandaiDibaca(): void
    {
        self::simpanDibaca(now());
    }

    /**
     * Waktu baseline "sudah dibaca" milik pengguna.
     *
     * Nilai disimpan di cache agar bertahan lintas sesi/login. Pengguna yang
     * belum pernah membuka panel diberi baseline seminggu terakhir supaya
     * data baru tetap muncul tanpa membanjiri lonceng dengan arsip lama.
     */
    public static function dibacaPada(): Carbon
    {
        $nilai = null;

        try {
            $nilai = Cache::get(self::kunciDibaca());
        } catch (\Throwable $e) {
            $nilai = null;
        }

        $nilai = $nilai ?: session(self::SESSION_KEY);

        if (! $nilai) {
            self::simpanDibaca(now()->subDays(self::HARI_AWAL));

            return now()->subDays(self::HARI_AWAL);
        }

        try {
            return Carbon::parse($nilai);
        } catch (\Throwable $e) {
            self::simpanDibaca(now()->subDays(self::HARI_AWAL));

            return now()->subDays(self::HARI_AWAL);
        }
    }

    /** Kumpulkan notifikasi dari seluruh modul, terbaru lebih dulu. */
    private static function kumpulkan(int $perSumber, Carbon $dibaca): Collection
    {
        return collect()
            ->merge(self::sumberPendaftaran($perSumber, $dibaca))
            ->merge(self::sumberBerita($perSumber, $dibaca))
            ->merge(self::sumberInfoHarian($perSumber, $dibaca))
            ->merge(self::sumberPengumuman($perSumber, $dibaca))
            ->merge(self::sumberAkademik($perSumber, $dibaca))
            ->merge(self::sumberPrestasi($perSumber, $dibaca))
            ->merge(self::sumberIzin($perSumber, $dibaca))
            ->sortByDesc(fn (array $item) => $item['waktu']?->getTimestamp() ?? 0)
            ->values();
    }

    /* --------------------------------------------------------- Sumber data */

    /** Pendaftaran santri baru (PPDB). */
    private static function sumberPendaftaran(int $batas, Carbon $dibaca): array
    {
        if (! self::boleh('pendaftaran.lihat') || ! self::siap(PendaftaranOnline::class)) {
            return [];
        }

        $user = auth()->user();
        $query = PendaftaranOnline::query();

        if ($user && Akses::dibatasiJenjang($user)) {
            $nilai = Akses::nilaiJenjangDb($user, PendaftaranOnline::class, 'jenjang_tujuan') ?: ['__tidak_ada__'];
            $query->whereIn('jenjang_tujuan', $nilai);
        }

        try {
            $baris = $query->latest()->take($batas)->get();
        } catch (\Throwable $e) {
            return [];
        }

        return $baris->map(function (PendaftaranOnline $row) use ($dibaca) {
            $status = strtolower(trim((string) $row->status_pendaftaran));
            $label = match (true) {
                in_array($status, ['diterima', 'accepted'], true) => 'Diterima',
                in_array($status, ['ditolak', 'rejected'], true) => 'Ditolak',
                default => 'Menunggu verifikasi',
            };

            return self::item([
                'kunci' => $row->id,
                'jenis' => 'pendaftaran',
                'label' => 'Pendaftaran',
                'judul' => 'Pendaftaran baru: '.$row->nama_lengkap,
                'keterangan' => self::gabung([
                    Jenjang::label($row->jenjang_tujuan),
                    $label,
                ]),
                'waktu' => $row->created_at,
                'url' => route('admin.pendaftaran.index'),
                'ikon' => 'fa-file-signature',
            ], $dibaca);
        })->all();
    }

    /** Berita yang sudah dipublikasikan. */
    private static function sumberBerita(int $batas, Carbon $dibaca): array
    {
        if (! self::boleh('berita') || ! self::siap(Berita::class)) {
            return [];
        }

        try {
            $baris = Berita::query()
                ->where('status', 'published')
                ->orderByRaw('COALESCE(published_at, created_at) DESC')
                ->orderByDesc('id')
                ->take($batas)
                ->get();
        } catch (\Throwable $e) {
            return [];
        }

        return $baris->map(fn (Berita $row) => self::item([
            'kunci' => $row->id,
            'jenis' => 'berita',
            'label' => 'Berita',
            'judul' => $row->judul,
            'keterangan' => self::gabung([$row->kategori, 'Dipublikasikan']),
            'waktu' => $row->published_at ?? $row->created_at,
            'url' => route('admin.berita.index'),
            'ikon' => 'fa-newspaper',
        ], $dibaca))->all();
    }

    /** Info harian dan jadwal yang aktif. */
    private static function sumberInfoHarian(int $batas, Carbon $dibaca): array
    {
        if (! self::boleh('info') || ! self::siap(InfoHarian::class)) {
            return [];
        }

        try {
            $baris = InfoHarian::query()
                ->where('aktif', true)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->take($batas)
                ->get();
        } catch (\Throwable $e) {
            return [];
        }

        return $baris->map(function (InfoHarian $row) use ($dibaca) {
            $jenis = $row->jenis === 'jadwal' ? 'Jadwal' : 'Info harian';

            return self::item([
                'kunci' => $row->id,
                'jenis' => 'info',
                'label' => $jenis,
                'judul' => $row->judul,
                'keterangan' => self::gabung([
                    $row->kategori,
                    $row->waktu_label,
                    $row->penting ? 'Penting' : null,
                ]),
                'waktu' => $row->created_at,
                'url' => route('admin.info.index', ['jenis' => $row->jenis]),
                'ikon' => $row->ikon,
            ], $dibaca);
        })->all();
    }

    /** Pengumuman sesuai cakupan jenjang pengguna. */
    private static function sumberPengumuman(int $batas, Carbon $dibaca): array
    {
        if (! self::boleh('pengumuman.lihat') || ! self::siap(Pengumuman::class)) {
            return [];
        }

        $user = auth()->user();
        $query = Pengumuman::query();

        if ($user && Akses::dibatasiJenjang($user)) {
            $slug = Akses::jenjangSlug($user);
            $query->where('target_jenjang', $slug ?: '__tidak_ada__');
        }

        try {
            $baris = $query->orderByDesc('created_at')->orderByDesc('id')->take($batas)->get();
        } catch (\Throwable $e) {
            return [];
        }

        return $baris->map(fn (Pengumuman $row) => self::item([
            'kunci' => $row->id,
            'jenis' => 'pengumuman',
            'label' => 'Pengumuman',
            'judul' => $row->judul,
            'keterangan' => self::gabung([
                $row->labelTarget(),
                $row->labelPenerima(),
            ]),
            'waktu' => $row->created_at,
            'url' => route('admin.pengumuman.index'),
            'ikon' => 'fa-bullhorn',
        ], $dibaca))->all();
    }

    /**
     * Nilai/rapor baru yang sudah terbit.
     *
     * Satu kelas bisa menghasilkan puluhan baris nilai saat impor, sehingga
     * baris digabung per kelas + tahun ajaran + semester + tanggal terbit agar
     * lonceng tetap ringkas.
     */
    private static function sumberAkademik(int $batas, Carbon $dibaca): array
    {
        if (! self::boleh('akademik.lihat') || ! self::siap(NilaiSantri::class)) {
            return [];
        }

        $user = auth()->user();
        $query = NilaiSantri::query()
            ->terbit()
            ->whereNotNull('published_at');

        if ($user && Akses::dibatasiJenjang($user)) {
            $nilai = Akses::nilaiJenjangDb($user, NilaiSantri::class, 'jenjang') ?: ['__tidak_ada__'];
            $query->whereIn('jenjang', $nilai);
        }

        try {
            $baris = $query
                ->selectRaw('jenjang, kelas, tahun_ajaran, semester, DATE(published_at) as tanggal, MAX(published_at) as terakhir, COUNT(*) as jumlah')
                ->groupBy('jenjang', 'kelas', 'tahun_ajaran', 'semester')
                ->groupByRaw('DATE(published_at)')
                ->orderByDesc('terakhir')
                ->take($batas)
                ->get();
        } catch (\Throwable $e) {
            return [];
        }

        return $baris->map(function (NilaiSantri $row) use ($dibaca) {
            return self::item([
                'kunci' => md5(implode('|', [
                    $row->jenjang,
                    $row->kelas,
                    $row->tahun_ajaran,
                    $row->semester,
                    $row->tanggal,
                ])),
                'jenis' => 'akademik',
                'label' => 'Akademik',
                'judul' => 'Nilai baru terbit: '.($row->kelas ?: 'Kelas'),
                'keterangan' => self::gabung([
                    Jenjang::label($row->jenjang),
                    $row->tahun_ajaran,
                    $row->semester ? 'Semester '.$row->semester : null,
                    (int) $row->jumlah.' nilai',
                ]),
                'waktu' => $row->terakhir,
                'url' => route('admin.akademik.nilai.index'),
                'ikon' => 'fa-book-open-reader',
            ], $dibaca);
        })->all();
    }

    /** Prestasi santri yang baru dicatat. */
    private static function sumberPrestasi(int $batas, Carbon $dibaca): array
    {
        if (! self::boleh('prestasi.lihat') || ! self::siap(PrestasiSantri::class)) {
            return [];
        }

        $user = auth()->user();
        $query = PrestasiSantri::query();

        if ($user && Akses::dibatasiJenjang($user)) {
            $nilai = Akses::nilaiJenjangDb($user, PrestasiSantri::class, 'jenjang') ?: ['__tidak_ada__'];
            $query->whereIn('jenjang', $nilai);
        }

        try {
            $baris = $query->latest()->take($batas)->get();
        } catch (\Throwable $e) {
            return [];
        }

        return $baris->map(fn (PrestasiSantri $row) => self::item([
            'kunci' => $row->id,
            'jenis' => 'prestasi',
            'label' => 'Prestasi',
            'judul' => $row->judul,
            'keterangan' => self::gabung([
                $row->nama,
                $row->kelas,
                $row->label,
                $row->tingkat,
            ]),
            'waktu' => $row->created_at,
            'url' => route('admin.prestasi.index'),
            'ikon' => 'fa-trophy',
        ], $dibaca))->all();
    }

    /** Pengajuan izin pulang dari wali santri. */
    private static function sumberIzin(int $batas, Carbon $dibaca): array
    {
        if (! self::boleh('izin.lihat') || ! self::siap(Izin::class)) {
            return [];
        }

        $user = auth()->user();
        $query = Izin::query()->with('santri');

        if ($user && Akses::dibatasiJenjang($user)) {
            $query->whereIn('santri_id', Akademik::santriQuery($user)->select('id'));
        }

        try {
            $baris = $query->latest()->take($batas)->get();
        } catch (\Throwable $e) {
            return [];
        }

        return $baris->map(function (Izin $row) use ($dibaca) {
            $nama = $row->santri?->nama_lengkap ?? 'Santri';

            return self::item([
                'kunci' => $row->id,
                'jenis' => 'izin',
                'label' => 'Izin Pulang',
                'judul' => 'Izin pulang: '.$nama,
                'keterangan' => self::gabung([
                    $row->labelStatus(),
                    $row->tanggal_pulang?->locale('id')->translatedFormat('d M'),
                    $row->tanggal_kembali?->locale('id')->translatedFormat('d M'),
                ]),
                'waktu' => $row->created_at,
                'url' => route('admin.izin.index'),
                'ikon' => 'fa-door-open',
            ], $dibaca);
        })->all();
    }

    /* -------------------------------------------------------------- Helper */

    /**
     * Bentuk satu baris notifikasi yang seragam untuk semua modul.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function item(array $data, Carbon $dibaca): array
    {
        $waktu = $data['waktu'] instanceof Carbon
            ? $data['waktu']
            : Carbon::parse($data['waktu'] ?? now());
        $jenis = $data['jenis'];

        return [
            'id' => $jenis.'-'.$data['kunci'],
            'jenis' => $jenis,
            'label' => $data['label'],
            'judul' => $data['judul'],
            'keterangan' => $data['keterangan'] ?? '',
            'waktu' => $waktu,
            'waktu_label' => $waktu->copy()->locale('id')->diffForHumans(),
            'url' => $data['url'],
            'ikon' => $data['ikon'],
            'warna' => self::WARNA[$jenis] ?? 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
            'baru' => $waktu->gt($dibaca),
        ];
    }

    /** Gabungkan potongan keterangan tanpa menyisakan pemisah kosong. */
    private static function gabung(array $bagian): string
    {
        return collect($bagian)
            ->map(fn ($nilai) => trim((string) $nilai))
            ->filter(fn (string $nilai) => $nilai !== '')
            ->implode(' · ');
    }

    /** Apakah pengguna berhak melihat modul sumber notifikasi. */
    private static function boleh(string $modul): bool
    {
        return Akses::bisa(auth()->user(), $modul);
    }

    /** Apakah tabel model tersedia (aman saat migrasi belum dijalankan). */
    private static function siap(string $model): bool
    {
        try {
            return class_exists($model) && Schema::hasTable((new $model)->getTable());
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Kunci cache status baca milik pengguna saat ini. */
    private static function kunciDibaca(): string
    {
        return 'notifikasi_admin_dibaca:'.(auth()->id() ?? 'tamu');
    }

    /** Simpan baseline "sudah dibaca" ke cache sekaligus session cadangan. */
    private static function simpanDibaca(Carbon $waktu): void
    {
        $nilai = $waktu->toDateTimeString();
        session([self::SESSION_KEY => $nilai]);

        try {
            Cache::forever(self::kunciDibaca(), $nilai);
        } catch (\Throwable $e) {
            // Cache bisa tidak tersedia; session di atas sudah menjadi cadangan.
        }
    }
}
