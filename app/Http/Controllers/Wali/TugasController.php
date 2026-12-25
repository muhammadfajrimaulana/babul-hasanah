<?php

namespace App\Http\Controllers\Wali;

use App\Support\DataWali;
use Illuminate\Http\Request;

class TugasController extends BaseWaliController
{
    public function index(Request $request)
    {
        $anakList = $this->anakList($request);
        $anak = $this->anakAktif($request, $anakList);

        $tab = $request->query('tab') === 'lewat' ? 'lewat' : 'mendatang';
        $tahun = DataWali::tahunAjaran();
        $galat = null;
        $hasil = $anak
            ? $this->coba(
                fn () => DataWali::tugas($anak, $tahun),
                ['mendatang' => collect(), 'lewat' => collect()],
                $galat
            )
            : ['mendatang' => collect(), 'lewat' => collect()];

        return view('wali.tugas.index', [
            'anakList' => $anakList,
            'anak' => $anak,
            'tahun' => $tahun,
            'tab' => $tab,
            'mendatang' => $hasil['mendatang'] ?? collect(),
            'lewat' => $hasil['lewat'] ?? collect(),
            'daftar' => $tab === 'lewat' ? ($hasil['lewat'] ?? collect()) : ($hasil['mendatang'] ?? collect()),
            'galat' => $galat,
        ]);
    }
}
