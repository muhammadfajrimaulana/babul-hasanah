<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kelengkapan pengaturan jenjang untuk halaman Daftar & Form Jenjang.
 *
 * Kolom baru menyimpan identitas singkat, pengaturan akademik, preferensi
 * tampilan dashboard/pendaftaran, dan logo jenjang. Baris bawaan yang belum
 * pernah diubah tetap memakai nilai default di App\Support\Jenjang.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('jenjang')) {
            return;
        }

        if (! Schema::hasColumn('jenjang', 'singkatan')) {
            Schema::table('jenjang', function (Blueprint $table) {
                $table->string('singkatan', 10)->nullable()->after('kode');
            });
        }

        if (! Schema::hasColumn('jenjang', 'tahun_ajaran')) {
            Schema::table('jenjang', function (Blueprint $table) {
                $table->string('tahun_ajaran', 20)->nullable()->after('deskripsi');
            });
        }

        if (! Schema::hasColumn('jenjang', 'jumlah_kelas_maksimal')) {
            Schema::table('jenjang', function (Blueprint $table) {
                $table->unsignedSmallInteger('jumlah_kelas_maksimal')->nullable()->after('tahun_ajaran');
            });
        }

        if (! Schema::hasColumn('jenjang', 'kapasitas_kelas')) {
            Schema::table('jenjang', function (Blueprint $table) {
                $table->unsignedSmallInteger('kapasitas_kelas')->nullable()->after('jumlah_kelas_maksimal');
            });
        }

        if (! Schema::hasColumn('jenjang', 'sistem_penilaian')) {
            Schema::table('jenjang', function (Blueprint $table) {
                $table->string('sistem_penilaian', 50)->nullable()->after('kapasitas_kelas');
            });
        }

        if (! Schema::hasColumn('jenjang', 'tampil_dashboard')) {
            Schema::table('jenjang', function (Blueprint $table) {
                $table->boolean('tampil_dashboard')->default(true)->after('sistem_penilaian');
            });
        }

        if (! Schema::hasColumn('jenjang', 'terima_santri_baru')) {
            Schema::table('jenjang', function (Blueprint $table) {
                $table->boolean('terima_santri_baru')->default(true)->after('tampil_dashboard');
            });
        }

        if (! Schema::hasColumn('jenjang', 'logo')) {
            Schema::table('jenjang', function (Blueprint $table) {
                $table->string('logo')->nullable()->after('warna');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('jenjang')) {
            return;
        }

        foreach ([
            'logo',
            'terima_santri_baru',
            'tampil_dashboard',
            'sistem_penilaian',
            'kapasitas_kelas',
            'jumlah_kelas_maksimal',
            'tahun_ajaran',
            'singkatan',
        ] as $kolom) {
            if (Schema::hasColumn('jenjang', $kolom)) {
                Schema::table('jenjang', function (Blueprint $table) use ($kolom) {
                    $table->dropColumn($kolom);
                });
            }
        }
    }
};
