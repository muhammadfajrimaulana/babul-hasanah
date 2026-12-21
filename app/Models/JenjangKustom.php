<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Jenjang tambahan hasil input admin (tujuh jenjang bawaan tetap di Support\Jenjang).
 */
class JenjangKustom extends Model
{
    protected $table = 'jenjang';

    protected $fillable = [
        'slug',
        'kode',
        'singkatan',
        'nama',
        'deskripsi',
        'tahun_ajaran',
        'jumlah_kelas_maksimal',
        'kapasitas_kelas',
        'sistem_penilaian',
        'tampil_dashboard',
        'terima_santri_baru',
        'ikon',
        'warna',
        'logo',
        'alias',
        'kepala_id',
        'aktif',
    ];

    protected $casts = [
        'alias' => 'array',
        'kepala_id' => 'integer',
        'aktif' => 'boolean',
        'tampil_dashboard' => 'boolean',
        'terima_santri_baru' => 'boolean',
        'jumlah_kelas_maksimal' => 'integer',
        'kapasitas_kelas' => 'integer',
    ];

    /** Guru yang ditunjuk sebagai kepala jenjang. */
    public function kepala()
    {
        return $this->belongsTo(Guru::class, 'kepala_id');
    }
}
