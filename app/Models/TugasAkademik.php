<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class TugasAkademik extends Model
{
    protected $table = 'tugas_akademik';

    protected $fillable = [
        'jenjang',
        'mata_pelajaran_id',
        'nama',
        'tahun_ajaran',
        'semester',
        'tenggat',
        'created_by',
    ];

    protected $casts = [
        'tenggat' => 'datetime',
    ];

    public static function siap(): bool
    {
        try {
            return Schema::hasTable('tugas_akademik');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function mataPelajaran()
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function nilai()
    {
        return $this->hasMany(NilaiTugasSantri::class, 'tugas_id');
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
