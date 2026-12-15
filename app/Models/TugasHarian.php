<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Tugas harian santri.
 *
 * Data disimpan pada tabel `prestasi_santri` dengan kategori khusus agar
 * tidak memerlukan tabel baru. Global scope memastikan model ini hanya
 * mengambil baris tugas harian, bukan prestasi biasa.
 */
class TugasHarian extends Model
{
    public const KATEGORI = 'Tugas Harian';

    public const BELUM = 'belum';

    public const SELESAI = 'selesai';

    protected $table = 'prestasi_santri';

    protected $fillable = [
        'santri_id', 'jenjang', 'judul', 'nama', 'kelas', 'kategori', 'tingkat',
        'wilayah', 'tahun', 'peringkat', 'label', 'deskripsi', 'dicatat_oleh',
        'berkas_path', 'berkas_nama', 'berkas_ukuran',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'peringkat' => 'integer',
        'berkas_ukuran' => 'integer',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('hanya_tugas_harian', function (Builder $query) {
            $query->where('kategori', self::KATEGORI);
        });
    }

    public function santri()
    {
        return $this->belongsTo(Santri::class, 'santri_id');
    }

    public function pencatat()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public static function labelStatus(?string $status): string
    {
        return $status === self::SELESAI ? 'Sudah dikerjakan' : 'Belum dikerjakan';
    }

    public function sudahSelesai(): bool
    {
        return $this->label === self::SELESAI;
    }

    /** Apakah tugas memiliki lampiran berkas yang tersimpan. */
    public function punyaBerkas(): bool
    {
        return filled($this->berkas_path);
    }

    /** Nama berkas yang ditampilkan (fallback ke nama file di disk). */
    public function namaBerkas(): string
    {
        if (filled($this->berkas_nama)) {
            return $this->berkas_nama;
        }

        return basename((string) $this->berkas_path);
    }

    /** Ukuran berkas dalam format ramah baca. */
    public function ukuranBerkasManusia(): string
    {
        $ukuran = (int) ($this->berkas_ukuran ?? 0);

        if ($ukuran >= 1048576) {
            return number_format($ukuran / 1048576, 1, ',', '.').' MB';
        }

        if ($ukuran >= 1024) {
            return number_format($ukuran / 1024, 0, ',', '.').' KB';
        }

        return $ukuran.' B';
    }

    /** URL publik lampiran (disk `public`). */
    public function urlBerkas(): ?string
    {
        if (! $this->punyaBerkas()) {
            return null;
        }

        return Storage::disk('public')->url($this->berkas_path);
    }
}
