<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Album extends Model
{
    /**
     * Kategori baku galeri. Filter di halaman publik hanya memakai daftar ini
     * agar jumlah kategori tidak bertambah setiap kali admin menambah album.
     */
    public const KATEGORI = [
        'Kegiatan Santri',
        'Kajian Kitab',
        'Wisuda & Haflah',
        'Ekstrakurikuler',
        'Prestasi',
        'Fasilitas',
        'Lainnya',
    ];

    public const KATEGORI_LAINNYA = 'Lainnya';

    protected $fillable = ['judul', 'kategori', 'tanggal', 'deskripsi', 'sampul'];

    protected $casts = ['tanggal' => 'date'];

    /**
     * Ubah kategori bebas (data lama atau kiriman lama) menjadi kategori baku
     * supaya chip filter tidak terus bertambah.
     */
    public static function kategoriBaku(?string $kategori): string
    {
        $kategori = trim((string) $kategori);

        if ($kategori === '') {
            return self::KATEGORI_LAINNYA;
        }

        foreach (self::KATEGORI as $baku) {
            if (strcasecmp($kategori, $baku) === 0) {
                return $baku;
            }
        }

        $kecil = strtolower($kategori);

        return match (true) {
            str_contains($kecil, 'fasilitas') => 'Fasilitas',
            str_contains($kecil, 'wisuda'), str_contains($kecil, 'haflah') => 'Wisuda & Haflah',
            str_contains($kecil, 'kajian'), str_contains($kecil, 'kitab') => 'Kajian Kitab',
            str_contains($kecil, 'ekstra') => 'Ekstrakurikuler',
            str_contains($kecil, 'prestasi') => 'Prestasi',
            str_contains($kecil, 'kegiatan'), str_contains($kecil, 'santri') => 'Kegiatan Santri',
            default => self::KATEGORI_LAINNYA,
        };
    }

    public function media()
    {
        return $this->hasMany(AlbumMedia::class)->orderBy('urutan');
    }
}
