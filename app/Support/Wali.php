<?php

namespace App\Support;

use App\Models\Santri;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Helper tampilan Portal Wali Santri: inisial, sapaan, label jenjang,
 * format tanggal Indonesia, dan waktu relatif.
 */
class Wali
{
    private const BULAN_PENDEK = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    private const BULAN_PANJANG = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /** Inisial nama maksimal dua huruf. */
    public static function inisial(?string $nama): string
    {
        $nama = trim((string) $nama);

        if ($nama === '') {
            return '?';
        }

        $kata = preg_split('/\s+/u', $nama, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $hasil = '';

        foreach (array_slice($kata, 0, 2) as $bagian) {
            $hasil .= mb_strtoupper(mb_substr($bagian, 0, 1));
        }

        return $hasil !== '' ? $hasil : mb_strtoupper(mb_substr($nama, 0, 2));
    }

    /** Normalisasi nilai hubungan menjadi ayah/ibu/wali. */
    public static function normalisasiHubungan(?string $hubungan): ?string
    {
        $teks = strtolower(trim((string) $hubungan));

        if ($teks === '') {
            return null;
        }

        return match (true) {
            str_contains($teks, 'ayah'), str_contains($teks, 'bapak'), str_contains($teks, 'father') => 'ayah',
            str_contains($teks, 'ibu'), str_contains($teks, 'mama'), str_contains($teks, 'mother') => 'ibu',
            str_contains($teks, 'wali'), str_contains($teks, 'orang tua'), str_contains($teks, 'guardian') => 'wali',
            default => null,
        };
    }

    /** Hubungan wali login terhadap satu santri (pivot dulu, lalu kolom lama). */
    public static function hubunganUntuk(User $user, ?Santri $anak): ?string
    {
        if (! $anak) {
            return null;
        }

        $pivot = null;

        try {
            $tertaut = $user->anak()->where('santri.id', $anak->getKey())->first();
            $pivot = $tertaut?->pivot?->hubungan ?? null;
        } catch (\Throwable $e) {
            $pivot = null;
        }

        return self::normalisasiHubungan($pivot)
            ?? self::normalisasiHubungan($anak->hubungan_wali ?? null);
    }

    /** Label hubungan yang ramah dibaca. */
    public static function labelHubungan(?string $hubungan): string
    {
        return match (self::normalisasiHubungan($hubungan)) {
            'ayah' => 'Ayah',
            'ibu' => 'Ibu',
            'wali' => 'Wali',
            default => 'Wali Santri',
        };
    }

    /** Sapaan "Bapak"/"Ibu" sesuai hubungan; kosong bila hubungan wali lain. */
    public static function sapaan(?string $hubungan): string
    {
        return match (self::normalisasiHubungan($hubungan)) {
            'ayah' => 'Bapak',
            'ibu' => 'Ibu',
            default => '',
        };
    }

    /** Nama wali dengan sapaan bila hubungannya ayah/ibu. */
    public static function namaDenganSapaan(User $user, ?Santri $anak): string
    {
        $nama = trim((string) $user->name);
        $sapaan = self::sapaan(self::hubunganUntuk($user, $anak));

        if ($sapaan === '' || preg_match('/^(bapak|ibu|bpk|bu)\b/i', $nama) === 1) {
            return $nama !== '' ? $nama : 'Wali Santri';
        }

        return $sapaan.' '.$nama;
    }

    /** Kode jenjang singkat (MTs, MA, MDTA, dst.). */
    public static function jenjangSingkat(?string $jenjang): string
    {
        $slug = \App\Support\Jenjang::normalisasi($jenjang);

        if ($slug) {
            $info = \App\Support\Jenjang::cari($slug);

            if ($info && filled($info['kode'] ?? null)) {
                return (string) $info['kode'];
            }
        }

        return trim((string) $jenjang) !== '' ? trim((string) $jenjang) : '-';
    }

    /** Label jenjang + kelas, mis. "MTs 8A". */
    public static function labelJenjangKelas(?Santri $anak): string
    {
        if (! $anak) {
            return '-';
        }

        $jenjang = self::jenjangSingkat($anak->jenjang_pendidikan);
        $kelas = trim((string) ($anak->kelas ?? ''));

        return trim($jenjang.' '.$kelas) ?: '-';
    }

    /** Nama wali kelas bila tersedia. */
    public static function namaWaliKelas(?Santri $anak): ?string
    {
        $nama = trim((string) ($anak?->kelasModel?->waliKelas?->nama ?? ''));

        return $nama !== '' ? $nama : null;
    }

    /** Label jabatan guru pada kartu catatan. */
    public static function jabatanGuru($guru, ?Santri $anak): string
    {
        if ($guru && $anak && (int) ($anak->kelasModel?->wali_kelas_id ?? 0) === (int) ($guru->id ?? 0)) {
            return 'Wali Kelas '.self::labelJenjangKelas($anak);
        }

        if ($anak) {
            return 'Guru '.self::jenjangSingkat($anak->jenjang_pendidikan);
        }

        return 'Guru';
    }

    /** Format persentase gaya Indonesia tanpa nol desimal yang tidak perlu. */
    public static function persen(float|int|string|null $nilai): string
    {
        if ($nilai === null || $nilai === '' || ! is_numeric($nilai)) {
            return '-';
        }

        $angka = round((float) $nilai, 1);
        $teks = rtrim(rtrim(number_format($angka, 1, ',', '.'), '0'), ',');

        return $teks.'%';
    }

    /** Tanggal Indonesia singkat, mis. "25 Des 2026". */
    public static function tanggal(mixed $waktu, bool $denganTahun = true): string
    {
        $tanggal = self::keCarbon($waktu);

        if (! $tanggal) {
            return '-';
        }

        $teks = $tanggal->day.' '.self::BULAN_PENDEK[$tanggal->month];

        return $denganTahun ? $teks.' '.$tanggal->year : $teks;
    }

    /** Tanggal Indonesia panjang, mis. "25 Desember 2026". */
    public static function tanggalPanjang(mixed $waktu, bool $denganTahun = true): string
    {
        $tanggal = self::keCarbon($waktu);

        if (! $tanggal) {
            return '-';
        }

        $teks = $tanggal->day.' '.self::BULAN_PANJANG[$tanggal->month];

        return $denganTahun ? $teks.' '.$tanggal->year : $teks;
    }

    /** Waktu relatif singkat: Hari ini, Kemarin, N hari lalu, lalu tanggal. */
    public static function waktuRelatif(mixed $waktu): string
    {
        $tanggal = self::keCarbon($waktu);

        if (! $tanggal) {
            return '-';
        }

        $hariIni = now()->startOfDay();
        $hariTanggal = $tanggal->copy()->startOfDay();
        $selisih = (int) $hariTanggal->diffInDays($hariIni, false);

        if ($selisih < 0) {
            return self::tanggal($tanggal);
        }

        return match (true) {
            $selisih === 0 => 'Hari ini',
            $selisih === 1 => 'Kemarin',
            $selisih < 7 => $selisih.' hari lalu',
            default => self::tanggal($tanggal),
        };
    }

    /** Ubah nilai tanggal menjadi Carbon lokal; null bila kosong/tidak valid. */
    public static function keCarbon(mixed $waktu): ?Carbon
    {
        if ($waktu === null || $waktu === '') {
            return null;
        }

        if ($waktu instanceof CarbonInterface) {
            return Carbon::instance($waktu);
        }

        try {
            return Carbon::parse((string) $waktu);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
