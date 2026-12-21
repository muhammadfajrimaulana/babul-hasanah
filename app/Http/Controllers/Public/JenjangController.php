<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\GambarPublik;
use App\Support\Jenjang;
use App\Support\KontenJenjang;

class JenjangController extends Controller
{
    /**
     * Daftar semua jenjang pendidikan (bawaan + tambahan dari dashboard).
     */
    public function index()
    {
        $daftar = [];

        // Hanya jenjang berstatus aktif yang tampil di halaman publik.
        foreach (Jenjang::daftarAktif() as $jenjang) {
            $p = KontenJenjang::untuk($jenjang['slug']) ?? [];

            $daftar[] = [
                'slug' => $jenjang['slug'],
                'kode' => $p['kode'] ?? $jenjang['kode'],
                'nama' => $p['nama'] ?? $jenjang['nama'],
                'tagline' => ($jenjang['deskripsi'] ?? '') ?: ($p['tagline'] ?? ''),
                'ikon' => $p['ikon'] ?? ($jenjang['ikon'] ?: 'fa-graduation-cap'),
                'warna' => $jenjang['warna'] ?? '#047857',
                'logo_url' => GambarPublik::dariStorage($jenjang['logo'] ?? null),
                'banner_url' => $p['banner_url'] ?? asset('assets/img/banner/banner.png'),
            ];
        }

        return view('pages.jenjang.index', compact('daftar'));
    }

    /**
     * Tampilkan satu halaman jenjang.
     *
     * Tujuh jenjang bawaan punya file Blade sendiri; jenjang tambahan
     * otomatis memakai template generik `pages.jenjang.show` sehingga
     * halaman langsung tersedia begitu admin menambahkannya.
     *
     * Nilai bawaan berasal dari App\Support\DataJenjang (atau data jenjang
     * tambahan), lalu ditimpa isian admin (tabel `konten`) lewat
     * App\Support\KontenJenjang.
     */
    public function show(string $slug)
    {
        abort_unless(Jenjang::aktif($slug), 404);

        $p = KontenJenjang::untuk($slug);

        abort_unless($p, 404);

        // Logo jenjang hasil upload dashboard (null bila belum di-upload).
        $jenjang = Jenjang::cari($slug);
        $p['logo_url'] = GambarPublik::dariStorage($jenjang['logo'] ?? null);

        // Hanya tujuh jenjang bawaan yang punya file Blade sendiri.
        $khusus = 'pages.jenjang.'.$slug;
        $pakaiKhusus = in_array($slug, KontenJenjang::SLUGS, true) && view()->exists($khusus);

        return view($pakaiKhusus ? $khusus : 'pages.jenjang.show', compact('p'));
    }
}
