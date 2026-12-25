<?php

namespace App\Http\Controllers\Wali;

use App\Support\DataWali;
use Illuminate\Http\Request;

class CatatanController extends BaseWaliController
{
    public function index(Request $request)
    {
        $anakList = $this->anakList($request);
        $anak = $this->anakAktif($request, $anakList);

        $galat = null;
        $daftar = $anak
            ? $this->coba(fn () => DataWali::catatan($anak), collect(), $galat)
            : collect();

        return view('wali.catatan.index', [
            'anakList' => $anakList,
            'anak' => $anak,
            'daftar' => $daftar,
            'galat' => $galat,
        ]);
    }
}
