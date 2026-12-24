<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan guru untuk orang tua/wali santri.
 *
 * Tabel ini ditambahkan lewat migrasi 2026_12_24; seluruh pemakaian harus
 * memeriksa CatatanGuru::siap() agar halaman tetap aman sebelum migrasi jalan.
 */
class CatatanGuru extends Model
{
    protected $table = 'catatan_guru';

    public const KATEGORI = [
        'akademik' => 'Akademik',
        'perilaku' => 'Perilaku',
        'ibadah' => 'Ibadah',
        'umum' => 'Catatan Umum',
    ];

    protected $fillable = [
        'guru_id', 'santri_id', 'jenjang', 'judul', 'kategori',
        'isi', 'tanggal', 'dibaca_pada',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'dibaca_pada' => 'datetime',
    ];

    public static function siap(): bool
    {
        try {
            return Schema::hasTable('catatan_guru');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function santri()
    {
        return $this->belongsTo(Santri::class, 'santri_id');
    }

    public function labelKategori(): string
    {
        return self::KATEGORI[$this->kategori] ?? 'Catatan Umum';
    }

    public function sudahDibaca(): bool
    {
        return $this->dibaca_pada !== null;
    }
}
