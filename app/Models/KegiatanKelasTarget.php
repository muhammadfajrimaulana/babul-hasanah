<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KegiatanKelasTarget extends Model
{
    protected $table = 'kegiatan_kelas_targets';

    protected $fillable = [
        'kegiatan_kelas_id',
        'jenjang',
        'kelas_id',
        'kelas_nama',
    ];

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanKelas::class, 'kegiatan_kelas_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function labelKelas(): string
    {
        $nama = trim((string) ($this->kelas_nama ?: $this->kelas?->nama ?: ''));

        return $nama !== '' ? $nama : 'Semua Kelas';
    }
}
