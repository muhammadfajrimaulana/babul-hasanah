<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pendukung Portal Wali Santri (/wali).
 *
 * - tugas_akademik.tenggat : batas waktu tugas untuk tab Mendatang/Sudah Lewat.
 * - pengumuman.target_kelas: sasaran kelas tertentu (null = semua kelas).
 * - pengumuman.aktif       : pengumuman nonaktif tidak ditampilkan di portal.
 * - notifikasi_wali_dibaca : penanda notifikasi yang sudah dibaca per akun wali.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tugas_akademik') && ! Schema::hasColumn('tugas_akademik', 'tenggat')) {
            Schema::table('tugas_akademik', function (Blueprint $table) {
                $table->dateTime('tenggat')->nullable();
            });
        }

        if (Schema::hasTable('pengumuman')) {
            Schema::table('pengumuman', function (Blueprint $table) {
                if (! Schema::hasColumn('pengumuman', 'target_kelas')) {
                    $table->string('target_kelas', 160)->nullable();
                }

                if (! Schema::hasColumn('pengumuman', 'aktif')) {
                    $table->boolean('aktif')->default(true);
                }
            });
        }

        if (! Schema::hasTable('notifikasi_wali_dibaca')) {
            Schema::create('notifikasi_wali_dibaca', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('kunci', 120);
                $table->timestamp('dibaca_pada')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'kunci'], 'notifikasi_wali_dibaca_unik');
                $table->index(['user_id', 'dibaca_pada'], 'notifikasi_wali_dibaca_user_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi_wali_dibaca');

        if (Schema::hasTable('pengumuman')) {
            Schema::table('pengumuman', function (Blueprint $table) {
                if (Schema::hasColumn('pengumuman', 'aktif')) {
                    $table->dropColumn('aktif');
                }

                if (Schema::hasColumn('pengumuman', 'target_kelas')) {
                    $table->dropColumn('target_kelas');
                }
            });
        }

        if (Schema::hasTable('tugas_akademik') && Schema::hasColumn('tugas_akademik', 'tenggat')) {
            Schema::table('tugas_akademik', function (Blueprint $table) {
                $table->dropColumn('tenggat');
            });
        }
    }
};
