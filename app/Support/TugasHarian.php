<?php

namespace App\Support;

use App\Models\TugasHarian as ModelTugasHarian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Helper tugas harian untuk controller dan tampilan.
 *
 * Model TugasHarian memakai tabel prestasi_santri dengan kategori khusus,
 * sehingga fitur berjalan tanpa tabel baru dan tidak mengganggu data prestasi.
 */
class TugasHarian
{
    public const KATEGORI = ModelTugasHarian::KATEGORI;

    public const BELUM = ModelTugasHarian::BELUM;

    public const SELESAI = ModelTugasHarian::SELESAI;

    public static function query(): Builder
    {
        return ModelTugasHarian::query();
    }

    public static function untukSantri(int $santriId): Builder
    {
        return ModelTugasHarian::query()->where('santri_id', $santriId);
    }

    public static function labelStatus(?string $status): string
    {
        return ModelTugasHarian::labelStatus($status);
    }

    public static function sudahSelesai(?Model $tugas): bool
    {
        return $tugas instanceof ModelTugasHarian && $tugas->sudahSelesai();
    }
}
