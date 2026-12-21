<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel tugas bernama dan nilai tugas per santri.
 *
 * NilaiSantri tetap dipakai halaman Nilai Tugas sebagai rekap kategori
 * "tugas". Tabel ini menyimpan rincian nilai per nama tugas agar upload
 * per kelas/per santri dan riwayat perubahan nilai dapat ditelusuri.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tugas_akademik')) {
            Schema::create('tugas_akademik', function (Blueprint $table) {
                $table->id();
                $table->string('jenjang', 100);
                $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnDelete();
                $table->string('nama', 150);
                $table->string('tahun_ajaran', 20);
                $table->string('semester', 10)->default('ganjil');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(
                    ['mata_pelajaran_id', 'nama', 'tahun_ajaran', 'semester'],
                    'tugas_akademik_unik'
                );
                $table->index(['jenjang', 'tahun_ajaran', 'semester'], 'tugas_akademik_scope_idx');
            });
        }

        if (! Schema::hasTable('nilai_tugas_santri')) {
            Schema::create('nilai_tugas_santri', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tugas_id')->constrained('tugas_akademik')->cascadeOnDelete();
                $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
                $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnDelete();
                $table->string('jenjang', 100);
                $table->string('kelas', 50);
                $table->string('tahun_ajaran', 20);
                $table->string('semester', 10);
                $table->decimal('nilai', 5, 2);
                $table->string('status', 20)->default('draft');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('diperbarui_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('diterbitkan_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->string('alasan_perubahan', 255)->nullable();
                $table->timestamps();

                $table->unique(['tugas_id', 'santri_id'], 'nilai_tugas_santri_unik');
                $table->index(
                    ['jenjang', 'kelas', 'tahun_ajaran', 'semester'],
                    'nilai_tugas_scope_idx'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_tugas_santri');
        Schema::dropIfExists('tugas_akademik');
    }
};
