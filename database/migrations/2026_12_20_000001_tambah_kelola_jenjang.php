<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom tambahan untuk Kelola Jenjang.
 *
 * Tabel `jenjang` semula hanya menampung jenjang tambahan. Sekarang tabel yang
 * sama juga dipakai untuk menyimpan pengaturan (kepala jenjang & status aktif)
 * atas tujuh jenjang bawaan. Baris dengan slug yang sama dengan jenjang bawaan
 * diperlakukan sebagai penimpa (override), bukan jenjang baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('jenjang')) {
            return;
        }

        if (! Schema::hasColumn('jenjang', 'kepala_id')) {
            Schema::table('jenjang', function (Blueprint $table) {
                $table->unsignedBigInteger('kepala_id')->nullable()->after('alias');

                if (Schema::hasTable('guru')) {
                    $table->foreign('kepala_id')
                        ->references('id')
                        ->on('guru')
                        ->nullOnDelete();
                }
            });
        }

        if (! Schema::hasColumn('jenjang', 'aktif')) {
            Schema::table('jenjang', function (Blueprint $table) {
                $table->boolean('aktif')->default(true)->after('kepala_id');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('jenjang')) {
            return;
        }

        if (Schema::hasColumn('jenjang', 'kepala_id')) {
            Schema::table('jenjang', function (Blueprint $table) {
                if (Schema::hasTable('guru')) {
                    $table->dropForeign(['kepala_id']);
                }

                $table->dropColumn('kepala_id');
            });
        }

        if (Schema::hasColumn('jenjang', 'aktif')) {
            Schema::table('jenjang', function (Blueprint $table) {
                $table->dropColumn('aktif');
            });
        }
    }
};
