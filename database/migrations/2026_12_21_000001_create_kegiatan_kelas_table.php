<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kegiatan kelas (agenda/aktivitas belajar) per jenjang dan kelas.
 *
 * Status ditampilkan otomatis dari tanggal & jam (mendatang/berlangsung/selesai),
 * kecuali dibatalkan yang ditandai lewat kolom dibatalkan_pada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kegiatan_kelas')) {
            return;
        }

        Schema::create('kegiatan_kelas', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 180);
            $table->string('jenis', 30); // Ujian, Acara, Praktikum, Hafalan, Rapat, Lainnya
            $table->string('tahun_ajaran', 9); // contoh: 2026/2027
            $table->boolean('semua_kelas')->default(false);
            $table->foreignId('mata_pelajaran_id')->nullable()->constrained('mata_pelajaran')->nullOnDelete();
            $table->string('kategori_label', 120)->nullable();
            $table->foreignId('penanggung_jawab_guru_id')->nullable()->constrained('guru')->nullOnDelete();
            $table->string('penanggung_jawab_nama', 150)->nullable();
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('lokasi', 150)->nullable();
            $table->text('deskripsi')->nullable();
            $table->boolean('wajib_absensi_guru')->default(true);
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tahun_ajaran', 'tanggal'], 'kegiatan_kelas_tahun_tanggal_idx');
            $table->index(['tanggal', 'jam_mulai'], 'kegiatan_kelas_jadwal_idx');
            $table->index('penanggung_jawab_guru_id', 'kegiatan_kelas_pj_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kegiatan_kelas');
    }
};
