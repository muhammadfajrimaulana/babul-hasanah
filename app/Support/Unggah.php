<?php

namespace App\Support;

/**
 * Helper batas unggah berkas mengikuti pengaturan PHP server.
 */
class Unggah
{
    /** Batas ukuran dokumen santri sesuai aturan aplikasi (KB). */
    public const MAKS_DOKUMEN_KB = 10240;

    /**
     * Batas unggah efektif (KB): nilai terkecil antara batas aplikasi dan
     * pengaturan PHP (upload_max_filesize & post_max_size), agar pesan error
     * sesuai dengan batas yang benar-benar berlaku di server.
     */
    public static function batasKb(int $bawaanKb = self::MAKS_DOKUMEN_KB): int
    {
        $keKb = static function (string $nilai): int {
            $nilai = trim($nilai);

            if ($nilai === '') {
                return PHP_INT_MAX;
            }

            $angka = (int) $nilai;

            return match (strtolower(substr($nilai, -1))) {
                'g' => $angka * 1024 * 1024,
                'm' => $angka * 1024,
                'k' => $angka,
                default => (int) round($angka / 1024),
            };
        };

        $batasPhp = min(
            $keKb((string) ini_get('upload_max_filesize')),
            $keKb((string) ini_get('post_max_size')),
        );

        return max(1, min($bawaanKb, $batasPhp));
    }

    /** Label ukuran berkas yang ramah dibaca (mis. "2 MB" atau "512 KB"). */
    public static function label(int $kb): string
    {
        if ($kb >= 1024) {
            return rtrim(rtrim(number_format($kb / 1024, 1, ',', '.'), '0'), ',').' MB';
        }

        return $kb.' KB';
    }

    /** Label batas unggah efektif untuk ditampilkan di form. */
    public static function labelBatas(int $bawaanKb = self::MAKS_DOKUMEN_KB): string
    {
        return self::label(self::batasKb($bawaanKb));
    }
}
