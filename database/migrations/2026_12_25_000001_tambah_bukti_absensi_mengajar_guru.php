<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom bukti mengajar pada absensi_mengajar_guru.
 *
 * - bukti_foto          : path foto bukti mengajar (disk public)
 * - materi              : materi yang diajarkan saat pertemuan
 * - jumlah_santri_hadir : jumlah santri yang hadir pada kelas tersebut
 * - durasi_menit        : durasi mengajar aktual (dari jam masuk ke jam selesai)
 *
 * Aman dijalankan ulang: setiap kolom dicek terlebih dahulu.
 */
return new class extends Migration
{
    private array $kolom = [
        'bukti_foto',
        'materi',
        'jumlah_santri_hadir',
        'durasi_menit',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('absensi_mengajar_guru')) {
            return;
        }

        $tambah = array_values(array_filter(
            $this->kolom,
            fn (string $nama) => ! Schema::hasColumn('absensi_mengajar_guru', $nama)
        ));

        if ($tambah === []) {
            return;
        }

        Schema::table('absensi_mengajar_guru', function (Blueprint $table) use ($tambah) {
            foreach ($tambah as $nama) {
                match ($nama) {
                    'bukti_foto' => $table->string('bukti_foto', 255)->nullable(),
                    'materi' => $table->text('materi')->nullable(),
                    'jumlah_santri_hadir' => $table->unsignedSmallInteger('jumlah_santri_hadir')->nullable(),
                    'durasi_menit' => $table->unsignedSmallInteger('durasi_menit')->nullable(),
                };
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('absensi_mengajar_guru')) {
            return;
        }

        foreach ($this->kolom as $nama) {
            if (Schema::hasColumn('absensi_mengajar_guru', $nama)) {
                Schema::table('absensi_mengajar_guru', function (Blueprint $table) use ($nama) {
                    $table->dropColumn($nama);
                });
            }
        }
    }
};
