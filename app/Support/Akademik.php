<?php

namespace App\Support;

use App\Models\Kelas;
use App\Models\Konten;
use App\Models\MataPelajaran;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Aturan bersama modul akademik: daftar kategori, tahun ajaran, predikat,
 * dan scoping santri per jenjang. Semua controller akademik memakai kelas ini
 * agar tampilan admin, transkrip, dan portal wali tidak berbeda aturan.
 */
class Akademik
{
    /** Kategori penilaian yang dipakai di form dan template CSV. */
    public const KATEGORI = [
        'tugas' => 'Tugas Harian',
        'uts' => 'UTS',
        'uas' => 'UAS',
        'hafalan' => 'Setoran Hafalan',
    ];

    public const SEMESTER = [
        'ganjil' => 'Ganjil',
        'genap' => 'Genap',
    ];

    public const STATUS = [
        'draft' => 'Draft',
        'published' => 'Terbit',
    ];

    /** Apakah tabel akademik sudah dimigrasikan. */
    public static function siap(): bool
    {
        try {
            return Schema::hasTable('mata_pelajaran') && Schema::hasTable('nilai_santri');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Tahun ajaran berjalan, mis. 2026/2027 (mulai Juli). */
    public static function tahunAjaranSekarang(): string
    {
        $tahun = (int) now()->year;

        return now()->month >= 7
            ? $tahun.'/'.($tahun + 1)
            : ($tahun - 1).'/'.$tahun;
    }

    /**
     * Tahun ajaran yang sedang dipilih pada topbar admin.
     *
     * Disimpan di session agar semua halaman panel memakai periode yang sama.
     * Bila belum dipilih atau nilainya tidak dikenal, kembali ke tahun berjalan.
     */
    public static function tahunAjaranAktif(): string
    {
        try {
            $tahun = trim((string) session('tahun_ajaran', ''));

            if ($tahun !== '' && in_array($tahun, self::tahunAjaranPilihan(), true)) {
                return $tahun;
            }
        } catch (\Throwable $e) {
            // Session belum tersedia (mis. perintah CLI): pakai tahun berjalan.
        }

        return self::tahunAjaranSekarang();
    }

    public static function semesterSekarang(): string
    {
        return now()->month >= 7 ? 'ganjil' : 'genap';
    }

    /**
     * Pilihan tahun ajaran: tahun berjalan + 4 tahun sebelumnya.
     *
     * @return array<int, string>
     */
    public static function tahunAjaranPilihan(): array
    {
        $mulai = (int) explode('/', self::tahunAjaranSekarang())[0];
        $daftar = [];

        for ($i = 0; $i < 5; $i++) {
            $daftar[] = ($mulai - $i).'/'.($mulai - $i + 1);
        }

        return $daftar;
    }

    public static function labelKategori(?string $kategori): string
    {
        return self::KATEGORI[$kategori] ?? ucfirst((string) $kategori);
    }

    public static function labelSemester(?string $semester): string
    {
        return self::SEMESTER[$semester] ?? ucfirst((string) $semester);
    }

    public static function labelStatus(?string $status): string
    {
        return self::STATUS[$status] ?? ucfirst((string) $status);
    }

    /** Predikat sederhana berbasis skala 0–100. */
    public static function predikat(float|int|string|null $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return '-';
        }

        $angka = (float) $nilai;

        return match (true) {
            $angka >= 90 => 'A',
            $angka >= 80 => 'B',
            $angka >= 70 => 'C',
            default => 'D',
        };
    }

    /**
     * Skala keterangan nilai (dari Pengaturan bila tersedia).
     *
     * Disimpan pada tabel konten dengan key `skala_nilai` berupa JSON array
     * berisi {min, label, warna}. Bila belum diatur, dipakai skala bawaan.
     *
     * @return array<int, array{min:int, label:string, warna:string}>
     */
    public static function skalaNilai(): array
    {
        $bawaan = [
            ['min' => 90, 'label' => 'Sangat Baik', 'warna' => 'emerald'],
            ['min' => 80, 'label' => 'Baik', 'warna' => 'lime'],
            ['min' => 70, 'label' => 'Cukup', 'warna' => 'amber'],
            ['min' => 0, 'label' => 'Kurang', 'warna' => 'rose'],
        ];

        try {
            if (Schema::hasTable('konten')) {
                $mentah = Konten::query()->where('key', 'skala_nilai')->value('value');
                $data = $mentah ? json_decode((string) $mentah, true) : null;

                if (is_array($data) && $data !== []) {
                    $hasil = [];
                    foreach ($data as $item) {
                        if (! is_array($item)) {
                            continue;
                        }
                        $min = $item['min'] ?? $item['nilai_min'] ?? null;
                        $label = trim((string) ($item['label'] ?? $item['keterangan'] ?? ''));
                        if ($min === null || $label === '') {
                            continue;
                        }
                        $hasil[] = [
                            'min' => (int) $min,
                            'label' => $label,
                            'warna' => (string) ($item['warna'] ?? 'emerald'),
                        ];
                    }
                    if ($hasil !== []) {
                        usort($hasil, fn ($a, $b) => $b['min'] <=> $a['min']);

                        return $hasil;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Tabel pengaturan belum tersedia: gunakan skala bawaan.
        }

        return $bawaan;
    }

    /**
     * Keterangan + warna untuk satu nilai berdasarkan skala nilai.
     *
     * @return array{label:string, warna:string}
     */
    public static function keteranganNilai(float|int|string|null $nilai): array
    {
        if ($nilai === null || $nilai === '' || ! is_numeric($nilai)) {
            return ['label' => '-', 'warna' => 'slate'];
        }

        $angka = (float) $nilai;
        $skala = self::skalaNilai();

        foreach ($skala as $band) {
            if ($angka >= (float) $band['min']) {
                return ['label' => (string) $band['label'], 'warna' => (string) $band['warna']];
            }
        }

        $terakhir = end($skala) ?: ['label' => 'Kurang', 'warna' => 'rose'];

        return ['label' => (string) $terakhir['label'], 'warna' => (string) $terakhir['warna']];
    }

    /** Format angka gaya Indonesia tanpa memaksa desimal nol. */
    public static function formatNilai(float|int|string|null $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return '-';
        }

        $angka = (float) $nilai;

        return fmod($angka, 1.0) === 0.0
            ? number_format($angka, 0, ',', '.')
            : number_format($angka, 1, ',', '.');
    }

    /**
     * Query santri yang boleh diakses user.
     *
     * Admin Jenjang dibatasi ke jenjangnya; Super Admin & Pengasuh melihat
     * semua jenjang. Parameter $jenjang mempersempit ke satu jenjang.
     */
    public static function santriQuery(?User $user, ?string $jenjang = null): Builder
    {
        $query = Santri::query();

        // Admin tanpa jenjang tidak boleh melihat data jenjang mana pun.
        if (Akses::adminTanpaJenjang($user)) {
            return $query->whereRaw('1 = 0');
        }

        if ($user && Akses::dibatasiJenjang($user)) {
            $nilai = Akses::nilaiJenjangDb($user, Santri::class, 'jenjang_pendidikan');
            $query->whereIn('jenjang_pendidikan', $nilai ?: ['__tidak_ada__']);
        }

        $slug = Jenjang::normalisasi($jenjang);

        if ($slug) {
            $nilai = RekapJenjang::nilaiDb(Santri::class, 'jenjang_pendidikan', $slug);
            $query->whereIn('jenjang_pendidikan', $nilai ?: ['__tidak_ada__']);
        }

        return $query;
    }

    /** @return Collection<int, string> */
    public static function daftarKelas(?User $user, ?string $jenjang = null): Collection
    {
        return self::santriQuery($user, $jenjang)
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '')
            ->distinct()
            ->orderBy('kelas')
            ->pluck('kelas');
    }

    /**
     * Peta kelas per jenjang untuk dropdown modul akademik.
     *
     * Menggabungkan kelas master (tabel kelas, tahun ajaran terpilih) dengan
     * kelas yang sedang dipakai santri. Dengan begitu pilihan kelas di jadwal,
     * nilai, dan transkrip mengikuti sumber yang sama, termasuk kelas master
     * yang belum memiliki santri.
     *
     * @param  array<int, string>  $slugJenjang
     * @return array<string, array<int, string>>
     */
    public static function petaKelas(?User $user, array $slugJenjang, ?string $tahun = null): array
    {
        $slugJenjang = array_values(array_unique(array_filter($slugJenjang)));
        $peta = [];

        foreach ($slugJenjang as $slug) {
            $peta[$slug] = [];
        }

        if ($slugJenjang === []) {
            return $peta;
        }

        if (Kelas::siap()) {
            $master = Kelas::query()
                ->whereIn('jenjang', $slugJenjang)
                ->where('aktif', true)
                ->when($tahun, fn ($q) => $q->where('tahun_ajaran', $tahun))
                ->orderBy('nama')
                ->get(['jenjang', 'nama']);

            foreach ($master as $row) {
                $nama = trim((string) $row->nama);
                $slug = (string) $row->jenjang;

                if ($nama !== '' && isset($peta[$slug])) {
                    $peta[$slug][] = $nama;
                }
            }
        }

        foreach ($slugJenjang as $slug) {
            $kelasSantri = self::santriQuery($user, $slug)
                ->whereNotNull('kelas')
                ->where('kelas', '!=', '')
                ->distinct()
                ->pluck('kelas');

            foreach ($kelasSantri as $nama) {
                $nama = trim((string) $nama);

                if ($nama !== '') {
                    $peta[$slug][] = $nama;
                }
            }

            $peta[$slug] = array_values(array_unique($peta[$slug]));
            usort($peta[$slug], 'strnatcasecmp');
        }

        return $peta;
    }

    /**
     * Query mata pelajaran sesuai jenjang user.
     *
     * Admin Jenjang selalu dibatasi ke jenjangnya sendiri; Super Admin/Pengasuh
     * dapat mempersempit lewat parameter $jenjang (dashboard per jenjang).
     */
    public static function mapelQuery(?User $user, ?string $jenjang = null): Builder
    {
        $query = MataPelajaran::query();

        if (Akses::adminTanpaJenjang($user)) {
            return $query->whereRaw('1 = 0');
        }

        if ($user && Akses::dibatasiJenjang($user)) {
            $slug = Akses::jenjangSlug($user);

            // Guru/admin tanpa jenjang tidak boleh melihat mapel apa pun.
            if (! $slug) {
                return $query->whereRaw('1 = 0');
            }
        } else {
            $slug = Jenjang::normalisasi($jenjang);
        }

        if ($slug) {
            $query->where('jenjang', $slug);
        }

        return $query;
    }
}
