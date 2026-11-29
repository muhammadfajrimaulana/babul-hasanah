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
        'nama',
        'deskripsi',
        'ikon',
        'warna',
        'alias',
    ];

    protected $casts = [
        'alias' => 'array',
    ];
}
