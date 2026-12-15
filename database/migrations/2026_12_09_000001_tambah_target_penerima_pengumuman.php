<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penerima pengumuman disimpan sebagai daftar kode dipisah koma:
     * `wali`, `alumni`, dan/atau `admin` (Admin Jenjang).
     *
     * Sebelum kolom ini ada, seluruh pengumuman tampil di portal wali maupun alumni
     * sesuai jenjang. Nilai default "semua" mempertahankan perilaku lama tersebut.
     */
    public function up(): void
    {
        if (Schema::hasTable('pengumuman') && ! Schema::hasColumn('pengumuman', 'target_penerima')) {
            Schema::table('pengumuman', function (Blueprint $table) {
                $table->string('target_penerima', 30)
                    ->nullable()
                    ->default('semua')
                    ->after('target_jenjang');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pengumuman') && Schema::hasColumn('pengumuman', 'target_penerima')) {
            Schema::table('pengumuman', function (Blueprint $table) {
                $table->dropColumn('target_penerima');
            });
        }
    }
};
