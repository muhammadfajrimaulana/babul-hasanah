<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PrestasiSantri extends Model
{
    /**
     * Penanda kategori untuk tugas harian.
     *
     * Tugas harian disimpan pada tabel yang sama agar fitur dapat langsung
     * dipakai tanpa menunggu migrasi tabel baru. Seluruh query prestasi biasa
     * otomatis menyaring baris dengan kategori ini lewat global scope.
     */
    public const KATEGORI_TUGAS = 'Tugas Harian';

    protected $table = 'prestasi_santri';

    protected $fillable = [
        'santri_id', 'jenjang', 'judul', 'nama', 'kelas', 'kategori', 'tingkat',
        'wilayah', 'tahun', 'peringkat', 'label', 'deskripsi', 'dicatat_oleh',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'peringkat' => 'integer',
    ];

    /** Pisahkan tugas harian dari daftar prestasi. */
    protected static function booted(): void
    {
        static::addGlobalScope('bukan_tugas_harian', function (Builder $query) {
            $query->where('kategori', '!=', self::KATEGORI_TUGAS);
        });
    }

    /** Santri pemilik prestasi (bila dicatat dari dashboard jenjang). */
    public function santri()
    {
        return $this->belongsTo(Santri::class, 'santri_id');
    }

    /** Admin yang mencatat prestasi. */
    public function pencatat()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
