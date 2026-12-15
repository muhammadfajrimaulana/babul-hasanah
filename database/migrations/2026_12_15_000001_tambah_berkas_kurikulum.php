<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dokumen PDF kurikulum.
     *
     * Satu kurikulum dapat memiliki satu berkas PDF yang diunggah admin
     * jenjang dan ditampilkan di portal wali setelah kurikulum diterbitkan:
     * - berkas_path   : lokasi file pada disk `public`
     * - berkas_nama   : nama asli berkas saat diunggah
     * - berkas_ukuran : ukuran berkas dalam byte
     */
    public function up(): void
    {
        if (! Schema::hasTable('kurikulum')) {
            return;
        }

        Schema::table('kurikulum', function (Blueprint $table) {
            if (! Schema::hasColumn('kurikulum', 'berkas_path')) {
                $table->string('berkas_path')->nullable()->after('deskripsi');
            }

            if (! Schema::hasColumn('kurikulum', 'berkas_nama')) {
                $table->string('berkas_nama')->nullable()->after('berkas_path');
            }

            if (! Schema::hasColumn('kurikulum', 'berkas_ukuran')) {
                $table->unsignedBigInteger('berkas_ukuran')->nullable()->after('berkas_nama');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('kurikulum')) {
            return;
        }

        Schema::table('kurikulum', function (Blueprint $table) {
            foreach (['berkas_ukuran', 'berkas_nama', 'berkas_path'] as $kolom) {
                if (Schema::hasColumn('kurikulum', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
