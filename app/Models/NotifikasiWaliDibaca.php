<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda notifikasi Portal Wali yang sudah dibaca per akun.
 *
 * Notifikasi sendiri diturunkan secara dinamis dari data terbit (nilai,
 * transkrip, catatan, pengumuman); tabel ini hanya menyimpan kunci item
 * yang sudah dibaca agar status "baru" bertahan lintas sesi.
 */
class NotifikasiWaliDibaca extends Model
{
    protected $table = 'notifikasi_wali_dibaca';

    protected $fillable = ['user_id', 'kunci', 'dibaca_pada'];

    protected $casts = [
        'dibaca_pada' => 'datetime',
    ];

    public static function siap(): bool
    {
        try {
            return Schema::hasTable('notifikasi_wali_dibaca');
        } catch (\Throwable $e) {
            return false;
        }
    }
}
