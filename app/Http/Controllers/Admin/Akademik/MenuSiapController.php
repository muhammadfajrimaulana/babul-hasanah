<?php

namespace App\Http\Controllers\Admin\Akademik;

use App\Http\Controllers\Controller;

/**
 * Halaman sementara untuk menu Akademik & Prestasi yang belum memiliki
 * tampilan. Setiap halaman akan dirombak satu per satu.
 */
class MenuSiapController extends Controller
{
    public function jenjang()
    {
        return $this->tampil('Kelola Jenjang', 'fa-layer-group');
    }

    public function kegiatanKelas()
    {
        return $this->tampil('Kegiatan Kelas', 'fa-people-roof');
    }

    private function tampil(string $judul, string $ikon)
    {
        return view('dashboard.akademik.segera', [
            'judul' => $judul,
            'ikon' => $ikon,
        ]);
    }
}
