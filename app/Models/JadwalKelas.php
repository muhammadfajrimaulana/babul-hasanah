<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class JadwalKelas extends Model
{
    protected $table = 'jadwal_kelas';

    protected $fillable = [
        'jenjang',
        'kelas',
        'judul',
        'tahun_ajaran',
        'semester',
        'file_path',
        'file_name',
        'file_size',
        'mime_type',
        'jumlah_unduh',
        'jumlah_lihat',
        'uploaded_by',
        'updated_by',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'jumlah_unduh' => 'integer',
        'jumlah_lihat' => 'integer',
    ];

    public static function siap(): bool
    {
        try {
            return Schema::hasTable('jadwal_kelas');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
