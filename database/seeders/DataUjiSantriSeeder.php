<?php

namespace Database\Seeders;

use App\Support\ImportSantri;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Mail;

/**
 * Mengisi data uji: 3 santri untuk setiap jenjang (total 21 santri).
 *
 * Jalankan (oleh administrator, bukan oleh agen AI):
 *   php artisan db:seed --class=DataUjiSantriSeeder
 *
 * Data sumber ada di database/seeders/data/data-uji-santri.csv dan memakai
 * logika impor yang sama dengan fitur Import CSV di halaman Santri.
 */
class DataUjiSantriSeeder extends Seeder
{
    public function run(): void
    {
        // Hindari pengiriman email kredensial wali saat seeding data uji.
        Mail::fake();

        $path = database_path('seeders/data/data-uji-santri.csv');

        if (! is_file($path)) {
            $this->command?->error('Berkas data uji tidak ditemukan: '.$path);

            return;
        }

        $hasil = ImportSantri::proses($path, null);

        $this->command?->info(
            "Data uji santri selesai: {$hasil['berhasil']} berhasil, {$hasil['gagal']} dilewati, "
            ."{$hasil['akunWaliBaru']} akun wali dibuat."
        );

        foreach ($hasil['errors'] as $galat) {
            $this->command?->warn($galat);
        }
    }
}
