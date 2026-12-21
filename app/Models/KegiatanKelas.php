<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class KegiatanKelas extends Model
{
    protected $table = 'kegiatan_kelas';

    public const JENIS = ['Ujian', 'Acara', 'Praktikum', 'Hafalan', 'Rapat', 'Lainnya'];

    protected $fillable = [
        'judul',
        'jenis',
        'tahun_ajaran',
        'semua_kelas',
        'mata_pelajaran_id',
        'kategori_label',
        'penanggung_jawab_guru_id',
        'penanggung_jawab_nama',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'lokasi',
        'deskripsi',
        'wajib_absensi_guru',
        'dibatalkan_pada',
        'dibatalkan_oleh',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'semua_kelas' => 'boolean',
        'wajib_absensi_guru' => 'boolean',
        'tanggal' => 'date',
        'dibatalkan_pada' => 'datetime',
    ];

    public static function siap(): bool
    {
        try {
            return Schema::hasTable('kegiatan_kelas') && Schema::hasTable('kegiatan_kelas_targets');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function targets(): HasMany
    {
        return $this->hasMany(KegiatanKelasTarget::class, 'kegiatan_kelas_id');
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'penanggung_jawab_guru_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function pembatal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    public function absensiGuru(): HasMany
    {
        return $this->hasMany(AbsensiGuruKegiatan::class, 'kegiatan_kelas_id');
    }

    public function scopeTahunAjaran(Builder $query, string $tahun): Builder
    {
        return $query->where('tahun_ajaran', $tahun);
    }

    public function waktuMulai(): Carbon
    {
        return Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . substr((string) $this->jam_mulai, 0, 5));
    }

    public function waktuSelesai(): Carbon
    {
        return Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . substr((string) $this->jam_selesai, 0, 5));
    }

    /** Status otomatis; hanya "Dibatalkan" yang manual. */
    public function statusOtomatis(?Carbon $acuan = null): string
    {
        if ($this->dibatalkan_pada) {
            return 'dibatalkan';
        }

        $acuan = $acuan ?: now();
        $mulai = $this->waktuMulai();
        $selesai = $this->waktuSelesai();

        if ($acuan->lt($mulai)) {
            return 'mendatang';
        }

        if ($acuan->gt($selesai)) {
            return 'selesai';
        }

        return 'berlangsung';
    }

    public function labelStatus(?Carbon $acuan = null): string
    {
        return match ($this->statusOtomatis($acuan)) {
            'mendatang' => 'Mendatang',
            'berlangsung' => 'Berlangsung',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => 'Mendatang',
        };
    }

    public function labelWaktu(): string
    {
        return substr((string) $this->jam_mulai, 0, 5) . ' - ' . substr((string) $this->jam_selesai, 0, 5);
    }

    public function namaPenanggungJawab(): string
    {
        $nama = trim((string) ($this->penanggung_jawab_nama ?: $this->penanggungJawab?->nama ?: ''));

        return $nama !== '' ? $nama : 'Belum ditentukan';
    }

    public function labelKategori(): string
    {
        $kategori = trim((string) ($this->mataPelajaran?->nama ?: $this->kategori_label ?: ''));
        $jenis = trim((string) $this->jenis);

        if ($kategori === '' || strcasecmp($kategori, $jenis) === 0) {
            return $jenis;
        }

        return $jenis . ' • ' . $kategori;
    }

    /** @return array<int, string> */
    public function jenjangSlugs(): array
    {
        if ($this->semua_kelas) {
            return [];
        }

        return $this->targets
            ->pluck('jenjang')
            ->filter()
            ->map(fn ($v) => (string) $v)
            ->unique()
            ->values()
            ->all();
    }

    public function mencakupJenjang(string $slug): bool
    {
        if ($this->semua_kelas) {
            return true;
        }

        return $this->targets->contains(fn ($t) => $t->jenjang === $slug);
    }
}
