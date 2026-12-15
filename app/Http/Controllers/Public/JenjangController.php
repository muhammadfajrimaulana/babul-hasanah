<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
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

        foreach (Jenjang::daftarLengkap() as $jenjang) {
            $p = KontenJenjang::untuk($jenjang['slug']) ?? [];

            $daftar[] = [
                'slug' => $jenjang['slug'],
                'kode' => $p['kode'] ?? $jenjang['kode'],
                'nama' => $p['nama'] ?? $jenjang['nama'],
                'tagline' => ($jenjang['deskripsi'] ?? '') ?: ($p['tagline'] ?? ''),
                'ikon' => $p['ikon'] ?? ($jenjang['ikon'] ?: 'fa-graduation-cap'),
                'warna' => $jenjang['warna'] ?? '#047857',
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
        $p = KontenJenjang::untuk($slug);

        abort_unless($p, 404);

        // Hanya tujuh jenjang bawaan yang punya file Blade sendiri.
        $khusus = 'pages.jenjang.'.$slug;
        $pakaiKhusus = in_array($slug, KontenJenjang::SLUGS, true) && view()->exists($khusus);

        return view($pakaiKhusus ? $khusus : 'pages.jenjang.show', compact('p'));
    }
}
