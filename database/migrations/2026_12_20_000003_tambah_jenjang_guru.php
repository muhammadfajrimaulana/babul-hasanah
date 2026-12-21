<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom jenjang pada data guru.
 *
 * Guru dapat dikelompokkan per jenjang pada halaman Kelola Guru. Nilai kolom
 * berisi slug jenjang resmi (lihat App\Support\Jenjang). Bila kosong, guru
 * tetap tampil pada jenjang tempat ia menjadi wali kelas / mengampu mapel.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('guru')) {
            return;
        }

        if (! Schema::hasColumn('guru', 'jenjang')) {
            Schema::table('guru', function (Blueprint $table) {
                $table->string('jenjang', 100)->nullable()->after('nip');
                $table->index(['jenjang', 'aktif'], 'guru_jenjang_aktif_idx');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('guru') || ! Schema::hasColumn('guru', 'jenjang')) {
            return;
        }

        Schema::table('guru', function (Blueprint $table) {
            $table->dropIndex('guru_jenjang_aktif_idx');
            $table->dropColumn('jenjang');
        });
    }
};
