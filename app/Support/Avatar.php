<?php

namespace App\Support;

use App\Models\User;

/**
 * Tampilan foto profil pengguna panel admin.
 *
 * Path avatar disimpan di disk `public`; helper ini memastikan berkasnya
 * benar-benar ada sebelum dipakai. Bila foto kosong atau hilang, pemanggil
 * dapat menampilkan inisial nama sebagai pengganti yang tetap rapi.
 */
class Avatar
{
    /** Palette gradien untuk latar inisial (deterministik per pengguna). */
    private const PALET = [
        'from-emerald-600 to-emerald-800',
        'from-teal-600 to-emerald-800',
        'from-sky-600 to-indigo-700',
        'from-amber-500 to-orange-700',
        'from-rose-500 to-rose-700',
        'from-violet-600 to-purple-800',
    ];

    /** URL foto profil yang benar-benar ada, atau null bila tidak ada. */
    public static function url(?User $user): ?string
    {
        return GambarPublik::dariStorage($user?->avatar);
    }

    /** Inisial nama pengguna, maksimal dua huruf. */
    public static function inisial(?User $user): string
    {
        $nama = trim((string) ($user?->name ?? ''));

        if ($nama === '') {
            return '?';
        }

        $kata = preg_split('/\s+/u', $nama, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $inisial = '';

        foreach (array_slice($kata, 0, 2) as $bagian) {
            $inisial .= mb_strtoupper(mb_substr($bagian, 0, 1));
        }

        return $inisial !== '' ? $inisial : mb_strtoupper(mb_substr($nama, 0, 2));
    }

    /** Kelas gradien latar inisial agar konsisten untuk pengguna yang sama. */
    public static function warna(?User $user): string
    {
        $kunci = (int) ($user?->id ?? crc32((string) ($user?->name ?? '')));

        return self::PALET[abs($kunci) % count(self::PALET)];
    }
}
