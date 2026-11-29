<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jenjang tambahan yang dibuat dari Dashboard Jenjang.
 *
 * Tujuh jenjang bawaan tetap berada di App\Support\Jenjang::DAFTAR dan tidak
 * disimpan di sini, sehingga tidak bisa dihapus dari UI. Tabel ini hanya
 * menampung jenjang buatan admin; App\Support\Jenjang menggabungkan keduanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('jenjang')) {
            return;
        }

        Schema::create('jenjang', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique('jenjang_slug_unik');
            $table->string('kode', 100);
            $table->string('nama', 150);
            $table->text('deskripsi')->nullable();
            $table->string('ikon', 100)->default('fa-graduation-cap');
            $table->string('warna', 20)->default('#047857');
            $table->json('alias')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenjang');
    }
};
