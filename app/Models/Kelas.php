<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = ['jenjang', 'nama', 'tingkat', 'tahun_ajaran', 'wali_kelas_id', 'aktif'];

    protected $casts = ['aktif' => 'boolean', 'tingkat' => 'integer'];

    /** Apakah tabel kelas sudah dimigrasikan. */
    public static function siap(): bool
    {
        try {
            return Schema::hasTable('kelas');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function waliKelas()
    {
        return $this->belongsTo(Guru::class, 'wali_kelas_id');
    }

    public function santri()
    {
        return $this->hasMany(Santri::class, 'kelas_id');
    }
}
