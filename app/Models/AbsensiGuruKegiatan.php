<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class AbsensiGuruKegiatan extends Model
{
    protected $table = 'absensi_guru_kegiatan';

    public const STATUS = ['hadir', 'terlambat', 'izin', 'sakit', 'alpa', 'digantikan'];

    public const STATUS_LABEL = [
        'hadir' => 'Hadir',
        'terlambat' => 'Terlambat',
        'izin' => 'Izin',
        'sakit' => 'Sakit',
        'alpa' => 'Alpa',
        'digantikan' => 'Digantikan',
    ];

    protected $fillable = [
        'kegiatan_kelas_id',
        'guru_id',
        'status',
        'jam_masuk',
        'jam_selesai',
        'menit_terlambat',
        'guru_pengganti_id',
        'bukti_path',
        'catatan',
        'sumber_input',
        'diinput_oleh',
    ];

    protected $casts = [
        'menit_terlambat' => 'integer',
    ];

    public static function siap(): bool
    {
        try {
            return Schema::hasTable('absensi_guru_kegiatan');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanKelas::class, 'kegiatan_kelas_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function guruPengganti(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_pengganti_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diinput_oleh');
    }

    public function labelStatus(): string
    {
        return self::STATUS_LABEL[$this->status] ?? ucfirst((string) $this->status);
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
