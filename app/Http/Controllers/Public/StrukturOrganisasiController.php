<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\StrukturOrganisasi;
use App\Support\KontenJenjang;

class StrukturOrganisasiController extends Controller
{
    public function index()
    {
        $jenjang = StrukturOrganisasi::aktif()->diKategori('jenjang')->urut()->get();

        // Foto ketua yang diunggah di halaman Profil Jenjang dipakai juga di sini.
        $jenjang->each(function (StrukturOrganisasi $item) {
            $slug = KontenJenjang::slugDariKode($item->kode);

            $item->setAttribute(
                'foto_profil_url',
                $slug ? KontenJenjang::fotoKetuaUpload($slug) : null
            );
        });

        return view('pages.struktur-organisasi', [
            'bagan' => StrukturOrganisasi::baganTree(),
            'jenjang' => $jenjang,
            'bidang' => StrukturOrganisasi::aktif()->diKategori('bidang')->urut()->get(),
            'jumlahPengurus' => StrukturOrganisasi::aktif()->diKategori('bagan')->count(),
        ]);
    }
}
