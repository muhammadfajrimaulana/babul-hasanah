<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class NilaiTugasSantri extends Model
{
    protected $table = 'nilai_tugas_santri';

    protected $fillable = [
        'tugas_id',
        'santri_id',
        'mata_pelajaran_id',
        'jenjang',
        'kelas',
        'tahun_ajaran',
        'semester',
        'nilai',
        'status',
        'created_by',
        'diperbarui_oleh',
        'diterbitkan_oleh',
        'published_at',
        'alasan_perubahan',
    ];

    protected $casts = [
        'nilai' => 'decimal:2',
        'published_at' => 'datetime',
    ];

    public static function siap(): bool
    {
        try {
            return Schema::hasTable('nilai_tugas_santri');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function tugas()
    {
        return $this->belongsTo(TugasAkademik::class, 'tugas_id');
    }

    public function santri()
    {
        return $this->belongsTo(Santri::class, 'santri_id');
    }

    public function mataPelajaran()
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }
}
