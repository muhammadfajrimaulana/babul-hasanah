<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class AbsensiMengajarGuru extends Model
{
    protected $table = 'absensi_mengajar_guru';

    public const STATUS = ['hadir', 'terlambat', 'izin', 'sakit', 'alpa'];

    public const STATUS_LABEL = [
        'hadir' => 'Hadir',
        'terlambat' => 'Terlambat',
        'izin' => 'Izin',
        'sakit' => 'Sakit',
        'alpa' => 'Alpa',
    ];

    public const VERIFIKASI = [
        'menunggu' => 'Menunggu',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ];

    protected $fillable = [
        'jadwal_pelajaran_id',
        'guru_id',
        'tanggal',
        'status',
        'status_verifikasi',
        'jam_masuk',
        'jam_selesai',
        'menit_terlambat',
        'catatan',
        'catatan_verifikasi',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'sumber_input',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'menit_terlambat' => 'integer',
        'diverifikasi_pada' => 'datetime',
    ];

    public static function siap(): bool
    {
        try {
            return Schema::hasTable('absensi_mengajar_guru');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function jadwalPelajaran(): BelongsTo
    {
        return $this->belongsTo(JadwalPelajaran::class, 'jadwal_pelajaran_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function labelStatus(): string
    {
        return self::STATUS_LABEL[$this->status] ?? ucfirst((string) $this->status);
    }

    public function labelVerifikasi(): string
    {
        return self::VERIFIKASI[$this->status_verifikasi] ?? ucfirst((string) $this->status_verifikasi);
    }

    public function jamMasukLabel(): string
    {
        return $this->jam_masuk ? substr((string) $this->jam_masuk, 0, 5) : '-';
    }

    public function jamSelesaiLabel(): string
    {
        return $this->jam_selesai ? substr((string) $this->jam_selesai, 0, 5) : '-';
    }
}
