<?php

namespace App\Models;

use App\Support\Jenjang;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Pengumuman extends Model
{
    protected $table = 'pengumuman';

    /**
     * Penerima pengumuman beserta labelnya.
     *
     * Nilai disimpan sebagai daftar kode dipisah koma, contoh: `wali,alumni`.
     * Data lama (`semua`, `wali_santri`, `admin_jenjang`, atau kosong) tetap
     * dibaca lewat normalisasi agar tidak perlu mengubah baris yang sudah ada.
     */
    public const PENERIMA = [
        'wali' => 'Wali Santri',
        'alumni' => 'Alumni',
        'admin' => 'Admin Jenjang',
        'guru' => 'Guru',
    ];

    protected $fillable = ['judul', 'isi', 'tanggal', 'target_jenjang', 'target_kelas', 'target_penerima', 'aktif', 'dibuat_oleh'];

    protected $casts = ['tanggal' => 'date', 'aktif' => 'boolean'];

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function labelTarget(): string
    {
        return $this->target_jenjang ? Jenjang::label($this->target_jenjang) : 'Semua Jenjang';
    }

    /** Label penerima; data lama tanpa kolom/nilai dianggap untuk semua penerima. */
    public function labelPenerima(): string
    {
        return collect($this->penerimaKode())
            ->map(fn (string $kode) => self::PENERIMA[$kode] ?? $kode)
            ->implode(', ');
    }

    /** Daftar kode penerima pada pengumuman ini (selalu minimal satu). */
    public function penerimaKode(): array
    {
        return self::normalisasiDaftarPenerima($this->target_penerima);
    }

    /** True bila pengumuman ini ditujukan untuk kode penerima tertentu. */
    public function untukPenerima(string $kode): bool
    {
        return in_array($kode, $this->penerimaKode(), true);
    }

    /** Ubah satu nilai (termasuk alias lama) menjadi satu kode baru, atau null. */
    public static function kodePenerimaDari(?string $nilai): ?string
    {
        return match (strtolower(trim((string) $nilai))) {
            'wali', 'wali_santri' => 'wali',
            'alumni' => 'alumni',
            'admin', 'admin_jenjang' => 'admin',
            'guru' => 'guru',
            default => null,
        };
    }

    /**
     * Normalisasi array/string penerima menjadi daftar kode baru yang unik
     * dan terurut.
     *
     * Nilai kosong atau `semua` dianggap Wali Santri + Alumni + Guru agar
     * seluruh pengumuman lama tetap tampil di portal dan dashboard terkait.
     *
     * @return array<int, string>
     */
    public static function normalisasiDaftarPenerima(mixed $nilai): array
    {
        $bagian = is_array($nilai) ? $nilai : explode(',', (string) $nilai);
        $bagian = array_filter(
            array_map(fn ($item) => strtolower(trim((string) $item)), $bagian),
            fn (string $item) => $item !== ''
        );

        if ($bagian === [] || in_array('semua', $bagian, true)) {
            return ['wali', 'alumni', 'guru'];
        }

        $hasil = [];

        foreach ($bagian as $item) {
            $kode = self::kodePenerimaDari($item);

            if ($kode) {
                $hasil[$kode] = true;
            }
        }

        if ($hasil === []) {
            return ['wali', 'alumni', 'guru'];
        }

        $urutan = array_flip(array_keys(self::PENERIMA));
        $kode = array_keys($hasil);
        usort($kode, fn (string $a, string $b) => ($urutan[$a] ?? 99) <=> ($urutan[$b] ?? 99));

        return $kode;
    }

    /** True bila kolom target_penerima sudah tersedia di database. */
    public static function punyaKolomPenerima(): bool
    {
        return Schema::hasTable('pengumuman') && Schema::hasColumn('pengumuman', 'target_penerima');
    }

    /** Pengumuman yang tampil untuk satu jenjang (termasuk pengumuman global). */
    public function scopeUntukJenjang(Builder $query, ?string $jenjang): Builder
    {
        $slug = Jenjang::normalisasi($jenjang);

        return $query->where(function (Builder $q) use ($slug) {
            $q->whereNull('target_jenjang');

            if ($slug) {
                $q->orWhere('target_jenjang', $slug);
            }
        });
    }

    /**
     * Pengumuman yang boleh dibaca oleh penerima tertentu (`wali`/`alumni`).
     *
     * Kode baru disimpan sebagai daftar dipisah koma, sehingga pencocokan
     * memakai pola batas koma. Pengumuman lama tanpa nilai / `semua` tetap
     * dianggap untuk Wali Santri & Alumni.
     */
    public function scopeUntukPenerima(Builder $query, ?string $penerima): Builder
    {
        if (! self::punyaKolomPenerima()) {
            return $query;
        }

        $kode = self::kodePenerimaDari($penerima);

        if (! $kode) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($kode) {
            if (in_array($kode, ['wali', 'alumni', 'guru'], true)) {
                $q->whereNull('target_penerima')
                    ->orWhere('target_penerima', '')
                    ->orWhere('target_penerima', 'semua');
            }

            $this->saringKodePenerima($q, $kode);
        });
    }

    /** Saring tepat satu penerima (dipakai filter halaman admin). */
    public function scopeDenganPenerima(Builder $query, string $penerima): Builder
    {
        if (! self::punyaKolomPenerima()) {
            return $query;
        }

        $kode = self::kodePenerimaDari($penerima);

        if (! $kode) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($kode) {
            if (in_array($kode, ['wali', 'alumni', 'guru'], true)) {
                $q->whereNull('target_penerima')
                    ->orWhere('target_penerima', '')
                    ->orWhere('target_penerima', 'semua');
            }

            $this->saringKodePenerima($q, $kode);
        });
    }

    /**
     * Tambahkan kondisi agar kolom target_penerima memuat kode tertentu,
     * baik sebagai nilai tunggal maupun bagian dari daftar dipisah koma.
     */
    private function saringKodePenerima(Builder $query, string $kode): void
    {
        $query->orWhere('target_penerima', $kode)
            ->orWhere('target_penerima', 'like', $kode.',%')
            ->orWhere('target_penerima', 'like', '%,'.$kode)
            ->orWhere('target_penerima', 'like', '%,'.$kode.',%');

        // Alias lama yang belum sempat dinormalisasi.
        if ($kode === 'wali') {
            $query->orWhere('target_penerima', 'wali_santri');
        } elseif ($kode === 'admin') {
            $query->orWhere('target_penerima', 'admin_jenjang');
        }
    }
}
