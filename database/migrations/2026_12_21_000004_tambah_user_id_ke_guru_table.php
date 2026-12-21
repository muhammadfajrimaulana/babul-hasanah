<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Relasi opsional guru -> user.
 *
 * Disiapkan agar nanti ketika role/login guru dibuat, data guru bisa ditautkan
 * ke akun user tanpa mengubah struktur absensi kegiatan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('guru') || Schema::hasColumn('guru', 'user_id')) {
            return;
        }

        Schema::table('guru', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->unique('user_id', 'guru_user_id_unik');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('guru') || ! Schema::hasColumn('guru', 'user_id')) {
            return;
        }

        Schema::table('guru', function (Blueprint $table) {
            $table->dropUnique('guru_user_id_unik');
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
