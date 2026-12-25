<?php

namespace App\Http\Controllers\Wali;

use App\Support\DataWali;
use Illuminate\Http\Request;

class HalamanController extends BaseWaliController
{
    public function bantuan(Request $request)
    {
        $this->pengguna($request);

        return view('wali.bantuan', [
            'tahun' => DataWali::tahunAjaran(),
        ]);
    }

    public function tentang(Request $request)
    {
        $this->pengguna($request);

        return view('wali.tentang', [
            'tahun' => DataWali::tahunAjaran(),
        ]);
    }
}
