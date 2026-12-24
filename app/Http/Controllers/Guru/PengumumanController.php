<?php

namespace App\Http\Controllers\Guru;

use App\Models\Pengumuman;
use Illuminate\Http\Request;

class PengumumanController extends BaseGuruController
{
    public function index(Request $request)
    {
        $this->modul($request, 'guru.pengumuman');

        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        $pengumuman = Pengumuman::query()
            ->with('pembuat')
            ->untukPenerima('guru')
            ->untukJenjang($slug)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('dashboard.guru.pengumuman.index', [
            'guru' => $guru,
            'jenjangSlug' => $slug,
            'jenjangInfo' => $this->jenjangInfo($request),
            'pengumuman' => $pengumuman,
        ]);
    }
}
