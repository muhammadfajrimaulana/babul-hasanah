<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan role `guru` dan tabel absensi mengajar guru.
 *
 * Absensi mengajar terikat ke jadwal pelajaran guru pada tanggal tertentu.
 * Rekap absensi yang diinput guru diverifikasi oleh Superadmin/Admin Jenjang
 * melalui menu "Absensi Guru".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', [
                    'super_admin',
                    'pengurus',
                    'pembina',
                    'admin',
                    'guru',
                    'wali_santri',
                    'alumni',
                ])->default('wali_santri')->change();
            });
        }

        if (Schema::hasTable('absensi_mengajar_guru')) {
            return;
        }

        Schema::create('absensi_mengajar_guru', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_pelajaran_id')->constrained('jadwal_pelajaran')->cascadeOnDelete();
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('status', 20)->default('hadir'); // hadir, terlambat, izin, sakit, alpa
            $table->string('status_verifikasi', 20)->default('menunggu'); // menunggu, disetujui, ditolak
            $table->time('jam_masuk')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->unsignedSmallInteger('menit_terlambat')->nullable();
            $table->text('catatan')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->string('sumber_input', 20)->default('guru'); // guru | admin
            $table->timestamps();

            $table->unique(['jadwal_pelajaran_id', 'tanggal'], 'absensi_mengajar_guru_unik');
            $table->index(['guru_id', 'tanggal'], 'absensi_mengajar_guru_guru_tanggal_idx');
            $table->index(['status_verifikasi', 'tanggal'], 'absensi_mengajar_guru_verifikasi_tanggal_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi_mengajar_guru');

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', [
                    'super_admin',
                    'pengurus',
                    'pembina',
                    'admin',
                    'wali_santri',
                    'alumni',
                ])->default('wali_santri')->change();
            });
        }
    }
};
