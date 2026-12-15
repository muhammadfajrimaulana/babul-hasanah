<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Kurikulum extends Model
{
    protected $table = 'kurikulum';

    protected $fillable = [
        'jenjang', 'tahun_ajaran', 'semester', 'nama', 'deskripsi',
        'berkas_path', 'berkas_nama', 'berkas_ukuran',
        'status', 'created_by',
    ];

    protected $casts = [
        'berkas_ukuran' => 'integer',
    ];

    /** Apakah kolom berkas kurikulum sudah dimigrasikan. */
    public static function siapBerkas(): bool
    {
        try {
            return Schema::hasTable('kurikulum')
                && Schema::hasColumn('kurikulum', 'berkas_path');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function item()
    {
        return $this->hasMany(KurikulumItem::class, 'kurikulum_id')->orderBy('urutan');
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function punyaBerkas(): bool
    {
        return filled($this->berkas_path);
    }

    /** Ukuran berkas dalam format yang mudah dibaca. */
    public function ukuranBerkasManusia(): string
    {
        $ukuran = (int) $this->berkas_ukuran;

        if ($ukuran >= 1024 * 1024) {
            return number_format($ukuran / (1024 * 1024), 1, ',', '.').' MB';
        }

        if ($ukuran >= 1024) {
            return number_format($ukuran / 1024, 0, ',', '.').' KB';
        }

        return $ukuran.' B';
    }

    /** Hapus berkas fisik saat data kurikulum dihapus. */
    protected static function booted(): void
    {
        static::deleting(function (Kurikulum $kurikulum) {
            if (blank($kurikulum->berkas_path)) {
                return;
            }

            Storage::disk('public')->delete($kurikulum->berkas_path);
        });
    }
}
