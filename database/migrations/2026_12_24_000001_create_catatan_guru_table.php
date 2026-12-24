<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan guru untuk orang tua/wali santri.
 *
 * Catatan terikat ke satu santri dan guru penulis, serta menyimpan jenjang
 * agar portal wali dan rekap guru dapat dibatasi sesuai jenjang.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('catatan_guru')) {
            return;
        }

        Schema::create('catatan_guru', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('guru')->cascadeOnDelete();
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->string('jenjang', 100);
            $table->string('judul', 150);
            $table->string('kategori', 50)->nullable();
            $table->text('isi');
            $table->date('tanggal');
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();

            $table->index(['santri_id', 'tanggal'], 'catatan_guru_santri_idx');
            $table->index(['guru_id', 'tanggal'], 'catatan_guru_guru_idx');
            $table->index(['jenjang', 'tanggal'], 'catatan_guru_jenjang_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catatan_guru');
    }
};
