<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Target jenjang/kelas untuk sebuah kegiatan kelas.
 *
 * - Jika kegiatan_kelas.semua_kelas = true, tabel ini boleh kosong (berlaku semua).
 * - Baris dengan kelas_id/kelas_nama null berarti seluruh kelas pada jenjang tersebut.
 * - Baris dengan kelas_id/kelas_nama terisi berarti kelas spesifik.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kegiatan_kelas_targets')) {
            return;
        }

        Schema::create('kegiatan_kelas_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_kelas_id')->constrained('kegiatan_kelas')->cascadeOnDelete();
            $table->string('jenjang', 100);
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->string('kelas_nama', 120)->nullable();
            $table->timestamps();

            $table->index(['jenjang', 'kelas_nama'], 'kegiatan_target_jenjang_kelas_idx');
            $table->unique(['kegiatan_kelas_id', 'jenjang', 'kelas_id'], 'kegiatan_target_unik_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kegiatan_kelas_targets');
    }
};
