<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arsip file jadwal kelas (PDF) per jenjang, kelas, tahun ajaran, dan semester.
 *
 * Satu kombinasi jenjang + kelas + tahun ajaran + semester hanya memiliki satu
 * file aktif; pembaruan file dilakukan lewat aksi "Ganti".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('jadwal_kelas')) {
            return;
        }

        Schema::create('jadwal_kelas', function (Blueprint $table) {
            $table->id();
            $table->string('jenjang', 100);
            $table->string('kelas', 120);
            $table->string('judul', 180)->nullable();
            $table->string('tahun_ajaran', 20);
            $table->string('semester', 10)->default('ganjil');

            $table->string('file_path', 255);
            $table->string('file_name', 255);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('mime_type', 100)->nullable();

            $table->unsignedInteger('jumlah_unduh')->default(0);
            $table->unsignedInteger('jumlah_lihat')->default(0);

            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['jenjang', 'kelas', 'tahun_ajaran', 'semester'],
                'jadwal_kelas_unik'
            );
            $table->index(
                ['jenjang', 'tahun_ajaran', 'semester'],
                'jadwal_kelas_scope_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_kelas');
    }
};
