<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lampiran berkas untuk tugas harian.
     *
     * Tugas harian disimpan pada tabel `prestasi_santri` (kategori khusus),
     * sehingga kolom lampiran cukup ditambahkan di tabel yang sama:
     * - berkas_path   : lokasi file pada disk `public`
     * - berkas_nama   : nama asli berkas saat diunggah
     * - berkas_ukuran : ukuran berkas dalam byte
     */
    public function up(): void
    {
        if (! Schema::hasTable('prestasi_santri')) {
            return;
        }

        Schema::table('prestasi_santri', function (Blueprint $table) {
            if (! Schema::hasColumn('prestasi_santri', 'berkas_path')) {
                $table->string('berkas_path')->nullable()->after('deskripsi');
            }

            if (! Schema::hasColumn('prestasi_santri', 'berkas_nama')) {
                $table->string('berkas_nama')->nullable()->after('berkas_path');
            }

            if (! Schema::hasColumn('prestasi_santri', 'berkas_ukuran')) {
                $table->unsignedBigInteger('berkas_ukuran')->nullable()->after('berkas_nama');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('prestasi_santri')) {
            return;
        }

        Schema::table('prestasi_santri', function (Blueprint $table) {
            foreach (['berkas_ukuran', 'berkas_nama', 'berkas_path'] as $kolom) {
                if (Schema::hasColumn('prestasi_santri', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
