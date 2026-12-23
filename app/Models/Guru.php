<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Guru extends Model
{
    protected $table = 'guru';

    protected $fillable = ['user_id', 'nama', 'nip', 'jenis_kelamin', 'aktif', 'jenjang'];

    protected $casts = ['aktif' => 'boolean'];

    /** Apakah kolom jenjang pada tabel guru sudah dimigrasikan. */
    public static function siapJenjang(): bool
    {
        try {
            return Schema::hasTable('guru') && Schema::hasColumn('guru', 'jenjang');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kelas()
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    /** Mata pelajaran yang diampu guru ini. */
    public function mataPelajaran()
    {
        return $this->hasMany(MataPelajaran::class, 'guru_id');
    }

    /** Jadwal mengajar yang diampu guru ini. */
    public function jadwalPelajaran()
    {
        return $this->hasMany(JadwalPelajaran::class, 'guru_id');
    }

    /** Rekap absensi mengajar guru ini. */
    public function absensiMengajar()
    {
        return $this->hasMany(AbsensiMengajarGuru::class, 'guru_id');
    }
}
