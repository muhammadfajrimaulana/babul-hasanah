<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Samakan tipe kolom jenis_kelamin arsip PPDB menjadi string agar
     * menerima kode "L"/"P" yang dipakai Data Santri. Sebagian database lama
     * memakai ENUM berlabel sehingga update "L" gagal (data truncated).
     */
    public function up(): void
    {
        if (! Schema::hasTable('pendaftaran_online')
            || ! Schema::hasColumn('pendaftaran_online', 'jenis_kelamin')
        ) {
            return;
        }

        Schema::table('pendaftaran_online', function (Blueprint $table) {
            $table->string('jenis_kelamin', 20)->nullable()->change();
        });

        // Rapikan nilai lama berlabel menjadi kode L/P.
        $peta = [
            'l' => 'L',
            'laki-laki' => 'L',
            'laki laki' => 'L',
            'pria' => 'L',
            'p' => 'P',
            'perempuan' => 'P',
            'wanita' => 'P',
        ];

        DB::table('pendaftaran_online')
            ->whereNotNull('jenis_kelamin')
            ->orderBy('id')
            ->select(['id', 'jenis_kelamin'])
            ->chunkById(200, function ($baris) use ($peta) {
                foreach ($baris as $item) {
                    $kunci = strtolower(trim((string) $item->jenis_kelamin));
                    $kode = $peta[$kunci] ?? null;

                    if ($kode !== null && $kode !== $item->jenis_kelamin) {
                        DB::table('pendaftaran_online')
                            ->where('id', $item->id)
                            ->update(['jenis_kelamin' => $kode]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Sengaja tidak dikembalikan: kolom string lebih longgar dan aman.
    }
};
