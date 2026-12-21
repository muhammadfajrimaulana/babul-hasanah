<?php

namespace App\Support;

use App\Models\JenjangKustom;
use Illuminate\Support\Facades\Schema;

/**
 * Daftar resmi jenjang pendidikan Pondok Pesantren Babul Hasanah.
 *
 * Tujuh jenjang bawaan berada di DAFTAR. Jenjang tambahan dari Dashboard
 * Jenjang diambil dari tabel `jenjang` dan digabung lewat daftarLengkap().
 * Slug sengaja disamakan dengan halaman publik `/jenjang/{slug}` agar
 * tampilan admin dan halaman publik memakai identitas yang sama.
 */
class Jenjang
{
    private static ?array $daftarLengkap = null;

    public const DAFTAR = [
        [
            'slug' => 'mdta',
            'kode' => 'MDTA',
            'nama' => 'Madrasah Diniyah Takmiliyah',
            'deskripsi' => 'Pendidikan diniyah dasar: bacaan Al-Qur’an, ibadah, akhlak, dan pengantar bahasa Arab.',
            'ikon' => 'fa-book-quran',
            'warna' => '#12a67a',
            'alias' => [
                'MDTA',
                'Madrasah Diniyah Takmiliyah',
                'Madrasah Diniyah Takmiliyah (MDTA)',
                'Diniyah',
            ],
        ],
        [
            'slug' => 'pps-wustha',
            'kode' => 'PPS Wustha',
            'nama' => 'PPS Wustha',
            'deskripsi' => 'Pendalaman kitab kuning tingkat menengah pertama dengan kurikulum pesantren salafiyah.',
            'ikon' => 'fa-award',
            'warna' => '#2563eb',
            'alias' => [
                'PPS Wustha',
                'PPS WUSTHA',
                'Pondok Pesantren Salafiyah Wustha',
                'PPS',
            ],
        ],
        [
            'slug' => 'mts',
            'kode' => 'MTs',
            'nama' => 'MTs',
            'deskripsi' => 'Madrasah Tsanawiyah dengan perpaduan kurikulum nasional dan kepesantrenan.',
            'ikon' => 'fa-school',
            'warna' => '#8b5cc6',
            'alias' => [
                'MTs',
                'MTS',
                'Madrasah Tsanawiyah',
            ],
        ],
        [
            'slug' => 'ma',
            'kode' => 'MA',
            'nama' => 'MA',
            'deskripsi' => 'Madrasah Aliyah yang menyiapkan santri melanjutkan ke perguruan tinggi atau Ma’had ‘Aly.',
            'ikon' => 'fa-graduation-cap',
            'warna' => '#b45309',
            'alias' => [
                'MA',
                'MAS',
                'Madrasah Aliyah',
            ],
        ],
        [
            'slug' => 'pdf-wustha',
            'kode' => 'PDF Wustha',
            'nama' => 'Diniyah Formal Wustha',
            'deskripsi' => 'Pendidikan Diniyah Formal jenjang Wustha dengan kajian kitab turats terstruktur.',
            'ikon' => 'fa-book',
            'warna' => '#0e9f8e',
            'alias' => [
                'Diniyah Formal Wustha',
                'PDF Wustha',
                'PDF WUSTHA',
                'PDF (Diniyah Formal) Wustha',
                'Pendidikan Diniyah Formal Wustha',
            ],
        ],
        [
            'slug' => 'pdf-ulya',
            'kode' => 'PDF Ulya',
            'nama' => 'Diniyah Formal Ulya',
            'deskripsi' => 'Kajian lanjutan fiqih, tafsir, hadits, serta latihan bahtsul masail tingkat atas.',
            'ikon' => 'fa-book-open',
            'warna' => '#e11d48',
            'alias' => [
                'Diniyah Formal Ulya',
                'PDF Ulya',
                'PDF ULYA',
                'Pendidikan Diniyah Formal Ulya',
            ],
        ],
        [
            'slug' => 'mahad-aly',
            'kode' => "Ma'had 'Aly",
            'nama' => "Ma'had 'Aly",
            'deskripsi' => 'Pendidikan tinggi pesantren bagi santri yang ingin mendalami ilmu kitab secara lanjut.',
            'ikon' => 'fa-user-graduate',
            'warna' => '#17402f',
            'alias' => [
                "Ma'had 'Aly",
                "MA'HAD 'ALY",
                'Ma’had ‘Aly',
                'Mahad Aly',
            ],
        ],
    ];

    /** @return array<int, array<string, mixed>> */
    public static function semua(): array
    {
        return self::daftarLengkap();
    }

    /** Nama tampilan seluruh jenjang (termasuk nonaktif), untuk pilihan admin. */
    public static function namaSemua(): array
    {
        return array_values(array_map(
            static fn (array $jenjang): string => (string) $jenjang['nama'],
            self::daftarLengkap()
        ));
    }

    /**
     * Nama jenjang yang aktif saja, untuk pilihan di form.
     *
     * @return array<int, string>
     */
    public static function namaAktif(): array
    {
        return array_values(array_map(
            static fn (array $jenjang): string => (string) $jenjang['nama'],
            self::daftarAktif()
        ));
    }

    /**
     * Nama jenjang yang menerima santri baru (aktif + toggle PPDB terbuka).
     *
     * @return array<int, string>
     */
    public static function namaPendaftaran(): array
    {
        return array_values(array_map(
            static fn (array $jenjang): string => (string) $jenjang['nama'],
            array_filter(
                self::daftarLengkap(),
                static fn (array $jenjang): bool => ! empty($jenjang['aktif'])
                    && ! empty($jenjang['terima_santri_baru'])
            )
        ));
    }

    /** @return array<int, array<string, mixed>> */
    public static function daftarAktif(): array
    {
        return array_values(array_filter(
            self::daftarLengkap(),
            static fn (array $jenjang): bool => ! empty($jenjang['aktif'])
        ));
    }

    /** @return array<int, array<string, mixed>> */
    public static function daftarBeranda(): array
    {
        return array_values(array_filter(
            self::daftarLengkap(),
            static fn (array $jenjang): bool => ! empty($jenjang['aktif'])
                && ! empty($jenjang['tampil_dashboard'])
        ));
    }

    /** Cari data jenjang dari slug, kode, singkatan, atau nama. */
    private static function item(?string $nilai): ?array
    {
        if ($nilai === null || trim($nilai) === '') {
            return null;
        }

        $slug = self::normalisasi($nilai) ?? $nilai;

        return self::cari($slug);
    }

    /** Apakah jenjang berstatus aktif. */
    public static function aktif(?string $nilai): bool
    {
        $item = self::item($nilai);

        return $item !== null && ! empty($item['aktif']);
    }

    /**
     * Tahun ajaran (periode) milik jenjang. Bila belum diisi, memakai
     * fallback atau tahun ajaran aktif panel.
     */
    public static function tahunAjaran(?string $nilai, ?string $bawaan = null): string
    {
        $item = self::item($nilai);
        $tahun = trim((string) ($item['tahun_ajaran'] ?? ''));

        if (preg_match('/^\d{4}\/\d{4}$/', $tahun) === 1) {
            return $tahun;
        }

        $bawaan = trim((string) $bawaan);

        if (preg_match('/^\d{4}\/\d{4}$/', $bawaan) === 1) {
            return $bawaan;
        }

        return Akademik::tahunAjaranAktif();
    }

    /** Batas maksimal jumlah kelas untuk jenjang. */
    public static function batasKelas(?string $nilai): int
    {
        $item = self::item($nilai);

        return max(1, (int) ($item['jumlah_kelas_maksimal'] ?? 10));
    }

    /** Kapasitas maksimal santri per kelas jenjang. */
    public static function kapasitasKelas(?string $nilai): int
    {
        $item = self::item($nilai);

        return max(1, (int) ($item['kapasitas_kelas'] ?? 30));
    }

    /** Sistem penilaian yang berlaku untuk jenjang. */
    public static function sistemPenilaian(?string $nilai): string
    {
        $item = self::item($nilai);
        $sistem = trim((string) ($item['sistem_penilaian'] ?? ''));

        return $sistem !== '' ? $sistem : 'Kurikulum Merdeka';
    }

    /** Apakah jenjang ditampilkan di beranda/halaman utama. */
    public static function tampilDashboard(?string $nilai): bool
    {
        $item = self::item($nilai);

        return $item === null || ! empty($item['tampil_dashboard']);
    }

    /** Apakah jenjang menerima pendaftaran santri baru. */
    public static function terimaSantriBaru(?string $nilai): bool
    {
        $item = self::item($nilai);

        return $item === null || ! empty($item['terima_santri_baru']);
    }

    /**
     * Gabungan jenjang bawaan + jenjang tambahan dari database.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function daftarLengkap(): array
    {
        if (self::$daftarLengkap !== null) {
            return self::$daftarLengkap;
        }

        $bawaan = [];
        foreach (self::DAFTAR as $jenjang) {
            $bawaan[$jenjang['slug']] = true;
        }

        $penimpa = [];
        $kustom = [];

        try {
            if (Schema::hasTable('jenjang')) {
                foreach (JenjangKustom::query()->orderBy('nama')->get() as $row) {
                    $slug = (string) $row->slug;

                    // Baris dengan slug jenjang bawaan adalah pengaturan
                    // tambahan (kepala/status/warna), bukan jenjang baru.
                    if (isset($bawaan[$slug])) {
                        $penimpa[$slug] = $row;
                    } else {
                        $kustom[] = $row;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Tabel belum tersedia atau DB error: daftar bawaan tetap dipakai.
        }

        $daftar = [];

        foreach (self::DAFTAR as $jenjang) {
            $row = $penimpa[$jenjang['slug']] ?? null;
            $item = $jenjang;
            $item['kustom'] = false;
            $item['kepala_id'] = $row?->kepala_id;
            $item['aktif'] = $row && $row->aktif !== null ? (bool) $row->aktif : true;
            $item['singkatan'] = (string) ($row?->singkatan ?: ($row?->kode ?: $jenjang['kode']));
            $item['tahun_ajaran'] = (string) ($row?->tahun_ajaran ?: Akademik::tahunAjaranSekarang());
            $item['jumlah_kelas_maksimal'] = (int) ($row?->jumlah_kelas_maksimal ?: 10);
            $item['kapasitas_kelas'] = (int) ($row?->kapasitas_kelas ?: 30);
            $item['sistem_penilaian'] = (string) ($row?->sistem_penilaian ?: 'Kurikulum Merdeka');
            $item['tampil_dashboard'] = $row && $row->tampil_dashboard !== null ? (bool) $row->tampil_dashboard : true;
            $item['terima_santri_baru'] = $row && $row->terima_santri_baru !== null ? (bool) $row->terima_santri_baru : true;
            $item['logo'] = $row?->logo;

            if ($row) {
                $item['kode'] = (string) ($row->kode ?: $jenjang['kode']);
                $item['nama'] = (string) ($row->nama ?: $jenjang['nama']);
                $item['deskripsi'] = (string) ($row->deskripsi ?? $jenjang['deskripsi']);
                $item['ikon'] = (string) ($row->ikon ?: $jenjang['ikon']);
                $item['warna'] = (string) ($row->warna ?: $jenjang['warna']);

                // Alias baru (nama/kode/singkatan hasil ubahan) ikut dikenali
                // agar data lama maupun tautan yang memakai nama baru tetap terpetakan.
                $aliasTambahan = is_array($row->alias) ? $row->alias : [];
                $aliasTambahan[] = $item['kode'];
                $aliasTambahan[] = $item['nama'];
                $aliasTambahan[] = $item['singkatan'];

                $item['alias'] = array_values(array_unique(array_filter(array_map(
                    static fn ($nilai): string => trim((string) $nilai),
                    array_merge($jenjang['alias'], $aliasTambahan)
                ))));
            }

            $daftar[] = $item;
        }

        foreach ($kustom as $row) {
            $singkatan = (string) ($row->singkatan ?: $row->kode);
            $alias = [(string) $row->slug, (string) $row->kode, (string) $row->nama, $singkatan];

            foreach (is_array($row->alias) ? $row->alias : [] as $item) {
                $alias[] = (string) $item;
            }

            $daftar[] = [
                'slug' => (string) $row->slug,
                'kode' => (string) $row->kode,
                'singkatan' => $singkatan,
                'nama' => (string) $row->nama,
                'deskripsi' => (string) ($row->deskripsi ?? ''),
                'tahun_ajaran' => (string) ($row->tahun_ajaran ?: Akademik::tahunAjaranSekarang()),
                'jumlah_kelas_maksimal' => (int) ($row->jumlah_kelas_maksimal ?: 10),
                'kapasitas_kelas' => (int) ($row->kapasitas_kelas ?: 30),
                'sistem_penilaian' => (string) ($row->sistem_penilaian ?: 'Kurikulum Merdeka'),
                'tampil_dashboard' => $row->tampil_dashboard !== null ? (bool) $row->tampil_dashboard : true,
                'terima_santri_baru' => $row->terima_santri_baru !== null ? (bool) $row->terima_santri_baru : true,
                'ikon' => (string) ($row->ikon ?: 'fa-graduation-cap'),
                'warna' => (string) ($row->warna ?: '#16A34A'),
                'logo' => $row->logo,
                'alias' => array_values(array_unique(array_filter(array_map('trim', $alias)))),
                'kustom' => true,
                'kepala_id' => $row->kepala_id,
                'aktif' => $row->aktif !== null ? (bool) $row->aktif : true,
            ];
        }

        return self::$daftarLengkap = $daftar;
    }

    /** Hapus cache daftar setelah jenjang ditambah/dihapus. */
    public static function flush(): void
    {
        self::$daftarLengkap = null;
    }

    /** @return array<string, mixed>|null */
    public static function cari(?string $slug): ?array
    {
        foreach (self::daftarLengkap() as $jenjang) {
            if ($jenjang['slug'] === $slug) {
                return $jenjang;
            }
        }

        return null;
    }

    /**
     * Cari jenjang berdasarkan slug, kode, atau singkatan (tidak peka huruf besar/kecil).
     *
     * @return array<string, mixed>|null
     */
    public static function cariKode(?string $kode): ?array
    {
        $dicari = strtolower(trim((string) $kode));

        if ($dicari === '') {
            return null;
        }

        foreach (self::daftarLengkap() as $jenjang) {
            if (strtolower((string) $jenjang['slug']) === $dicari
                || strtolower((string) $jenjang['kode']) === $dicari
                || strtolower((string) ($jenjang['singkatan'] ?? '')) === $dicari) {
                return $jenjang;
            }
        }

        $slug = self::normalisasi($kode);

        return $slug ? self::cari($slug) : null;
    }

    /**
     * Ubah nilai jenjang dari database (bisa beda penulisan) menjadi slug resmi.
     */
    public static function normalisasi(?string $nilai): ?string
    {
        $bersih = self::bersihkan($nilai);

        if ($bersih === '') {
            return null;
        }

        foreach (self::daftarLengkap() as $jenjang) {
            foreach ($jenjang['alias'] as $alias) {
                if (self::bersihkan($alias) === $bersih) {
                    return $jenjang['slug'];
                }
            }
        }

        return null;
    }

    /** Nama tampilan resmi dari sebuah nilai jenjang. */
    public static function label(?string $nilai): string
    {
        $slug = self::normalisasi($nilai);

        return $slug ? (self::cari($slug)['nama'] ?? $nilai) : (string) $nilai;
    }

    private static function bersihkan(?string $nilai): string
    {
        $nilai = str_replace(['’', '‘', '`'], "'", (string) $nilai);
        $nilai = strtolower($nilai);
        $nilai = preg_replace('/[^a-z0-9]+/', ' ', $nilai);

        return trim((string) $nilai);
    }
}
