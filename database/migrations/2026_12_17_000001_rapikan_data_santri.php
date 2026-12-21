<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Merapikan data santri agar form edit dan halaman detail memakai sumber
 * data yang sama. Data pribadi & wali yang sebelumnya hanya tersimpan di
 * arsip pendaftaran_online (TTL, HP santri, hubungan/HP/pekerjaan wali)
 * disalin ke tabel santri sebagai data aktif yang bisa diedit admin.
 *
 * Arsip pendaftaran_online tidak diubah agar tetap utuh sebagai arsip PPDB.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('santri')) {
            return;
        }

        $kolomBaru = [
            'tempat_tanggal_lahir' => fn (Blueprint $table) => $table->string('tempat_tanggal_lahir')->nullable()->after('nama_lengkap'),
            'no_hp' => fn (Blueprint $table) => $table->string('no_hp', 30)->nullable()->after('tempat_tanggal_lahir'),
            'hubungan_wali' => fn (Blueprint $table) => $table->string('hubungan_wali', 20)->nullable()->after('nama_wali'),
            'no_hp_wali' => fn (Blueprint $table) => $table->string('no_hp_wali', 30)->nullable()->after('hubungan_wali'),
            'pekerjaan_wali' => fn (Blueprint $table) => $table->string('pekerjaan_wali', 150)->nullable()->after('no_hp_wali'),
        ];

        foreach ($kolomBaru as $nama => $buat) {
            if (! Schema::hasColumn('santri', $nama)) {
                Schema::table('santri', $buat);
            }
        }

        $this->backfill();
    }

    public function down(): void
    {
        if (! Schema::hasTable('santri')) {
            return;
        }

        foreach (['tempat_tanggal_lahir', 'no_hp', 'hubungan_wali', 'no_hp_wali', 'pekerjaan_wali'] as $nama) {
            if (Schema::hasColumn('santri', $nama)) {
                Schema::table('santri', function (Blueprint $table) use ($nama) {
                    $table->dropColumn($nama);
                });
            }
        }
    }

    /**
     * Salin data dari arsip pendaftaran_online yang tertaut ke santri hanya
     * untuk kolom santri yang masih kosong (tidak menimpa hasil edit admin).
     */
    private function backfill(): void
    {
        if (! Schema::hasTable('pendaftaran_online')
            || ! Schema::hasColumn('santri', 'pendaftaran_online_id')
        ) {
            return;
        }

        $punyaKolom = function (string $kolom): bool {
            return Schema::hasColumn('santri', $kolom);
        };

        $bisaFallbackEmail = Schema::hasColumn('pendaftaran_online', 'email')
            && Schema::hasColumn('pendaftaran_online', 'nama_lengkap')
            && Schema::hasColumn('santri', 'user_id');

        DB::table('santri')
            ->chunkById(100, function ($daftarSantri) use ($punyaKolom, $bisaFallbackEmail) {
                foreach ($daftarSantri as $santri) {
                    $p = null;

                    if (! empty($santri->pendaftaran_online_id)) {
                        $p = DB::table('pendaftaran_online')
                            ->where('id', $santri->pendaftaran_online_id)
                            ->first();
                    }

                    // Data lama yang belum tertaut relasi: cocokkan lewat email
                    // akun wali + nama santri agar tidak salah ambil arsip.
                    if (! $p && $bisaFallbackEmail && ! empty($santri->user_id)) {
                        $emailUser = DB::table('users')->where('id', $santri->user_id)->value('email');
                        if ($emailUser) {
                            $p = DB::table('pendaftaran_online')
                                ->where('email', $emailUser)
                                ->where('nama_lengkap', $santri->nama_lengkap)
                                ->orderByDesc('id')
                                ->first();
                        }
                    }

                    if (! $p) {
                        continue;
                    }

                    $data = [];

                    if ($punyaKolom('tempat_tanggal_lahir') && blank($santri->tempat_tanggal_lahir ?? null)) {
                        $nilai = trim((string) ($p->tempat_tanggal_lahir ?? ''));
                        if ($nilai !== '') {
                            $data['tempat_tanggal_lahir'] = $nilai;
                        }
                    }

                    if ($punyaKolom('no_hp') && blank($santri->no_hp ?? null)) {
                        $nilai = trim((string) ($p->no_hp_aktif ?? ''));
                        if ($nilai !== '') {
                            $data['no_hp'] = $nilai;
                        }
                    }

                    $namaWali = trim((string) ($santri->nama_wali ?? ''));
                    if ($namaWali === '') {
                        $namaWali = trim((string) ($p->nama_ortu_wali ?? ''));
                        if ($namaWali !== '') {
                            $data['nama_wali'] = $namaWali;
                        }
                    }

                    if ($punyaKolom('alamat') && blank($santri->alamat ?? null)) {
                        $nilai = trim((string) ($p->alamat_domisili ?? ''));
                        if ($nilai !== '') {
                            $data['alamat'] = $nilai;
                        }
                    }

                    if ($punyaKolom('no_hp_wali') && blank($santri->no_hp_wali ?? null)) {
                        $nilai = trim((string) ($p->no_hp_ortu ?? ''));
                        if ($nilai !== '') {
                            $data['no_hp_wali'] = $nilai;
                        }
                    }

                    if ($punyaKolom('pekerjaan_wali') && blank($santri->pekerjaan_wali ?? null)) {
                        $nilai = trim((string) ($p->pekerjaan_ortu ?? ''));
                        if ($nilai !== '') {
                            $data['pekerjaan_wali'] = $nilai;
                        }
                    }

                    if ($punyaKolom('hubungan_wali') && blank($santri->hubungan_wali ?? null) && $namaWali !== '') {
                        $namaKecil = mb_strtolower($namaWali);
                        $ayah = mb_strtolower(trim((string) ($p->nama_ayah ?? '')));
                        $ibu = mb_strtolower(trim((string) ($p->nama_ibu ?? '')));

                        $data['hubungan_wali'] = match (true) {
                            $ayah !== '' && $namaKecil === $ayah => 'ayah',
                            $ibu !== '' && $namaKecil === $ibu => 'ibu',
                            default => 'wali',
                        };
                    }

                    if ($data !== []) {
                        DB::table('santri')->where('id', $santri->id)->update($data);
                    }
                }
            });
    }
};
