<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Absensi guru mengajar per kegiatan kelas.
 *
 * Menyimpan siapa yang menginput (diinput_oleh) dan sumber input (admin/guru)
 * agar saat role guru ditambahkan nanti, alur absensi tidak perlu dirombak.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('absensi_guru_kegiatan')) {
            return;
        }

        Schema::create('absensi_guru_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_kelas_id')->constrained('kegiatan_kelas')->cascadeOnDelete();
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->string('status', 20); // hadir, terlambat, izin, sakit, alpa, digantikan
            $table->time('jam_masuk')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->unsignedSmallInteger('menit_terlambat')->nullable();
            $table->foreignId('guru_pengganti_id')->nullable()->constrained('guru')->nullOnDelete();
            $table->string('bukti_path')->nullable();
            $table->text('catatan')->nullable();
            $table->string('sumber_input', 20)->default('admin'); // admin | guru
            $table->foreignId('diinput_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['kegiatan_kelas_id', 'guru_id'], 'absensi_guru_kegiatan_unik');
            $table->index(['guru_id', 'created_at'], 'absensi_guru_guru_waktu_idx');
            $table->index('status', 'absensi_guru_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi_guru_kegiatan');
    }
};
