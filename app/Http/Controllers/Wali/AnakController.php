<?php

namespace App\Http\Controllers\Wali;

use App\Models\Santri;
use App\Support\DataWali;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AnakController extends BaseWaliController
{
    public function index(Request $request)
    {
        $anakList = $this->anakList($request);
        $this->anakAktif($request, $anakList);

        $tahun = DataWali::tahunAjaran();
        $semester = DataWali::semesterAktif();
        $galat = null;
        $kartu = [];

        foreach ($anakList as $anak) {
            $kartu[$anak->id] = [
                'ringkasan' => $this->coba(
                    fn () => DataWali::rataRata($anak, $tahun, $semester),
                    null,
                    $galat
                ),
                'kehadiran' => $this->coba(
                    fn () => DataWali::kehadiran($anak),
                    null,
                    $galat
                ),
            ];
        }

        return view('wali.anak.index', [
            'anakList' => $anakList,
            'kartu' => $kartu,
            'tahun' => $tahun,
            'semester' => $semester,
            'galat' => $galat,
        ]);
    }

    public function show(Request $request, Santri $santri)
    {
        $user = $this->pengguna($request);

        abort_unless(
            $user->memilikiSantri((int) $santri->id),
            403,
            'Data anak ini bukan milik akun Anda.'
        );
        Gate::authorize('portal.lihatAnak', $santri);

        $request->session()->put('wali_anak_id', (int) $santri->id);
        $santri->loadMissing(['kelasModel.waliKelas']);

        $tahun = DataWali::tahunAjaran();
        $semester = DataWali::semesterAktif();
        $galat = null;

        $ringkasan = $this->coba(
            fn () => DataWali::rataRata($santri, $tahun, $semester),
            null,
            $galat
        );
        $mapel = $this->coba(
            fn () => DataWali::ringkasanMapel($santri, $tahun, $semester),
            collect(),
            $galat
        );
        $kehadiran = $this->coba(
            fn () => DataWali::kehadiran($santri),
            null,
            $galat
        );

        return view('wali.anak.show', [
            'anak' => $santri,
            'anakList' => $this->anakList($request),
            'tahun' => $tahun,
            'semester' => $semester,
            'ringkasan' => $ringkasan,
            'mapel' => $mapel,
            'kehadiran' => $kehadiran,
            'galat' => $galat,
        ]);
    }
}
