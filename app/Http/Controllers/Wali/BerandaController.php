<?php

namespace App\Http\Controllers\Wali;

use App\Support\DataWali;
use App\Support\Wali;
use Illuminate\Http\Request;

class BerandaController extends BaseWaliController
{
    public function __invoke(Request $request)
    {
        $user = $this->pengguna($request);
        $anakList = $this->anakList($request);
        $anak = $this->anakAktif($request, $anakList);

        $tahun = DataWali::tahunAjaran();
        $semester = DataWali::semesterAktif();

        $galat = null;
        $ringkasan = null;
        $kehadiran = null;
        $catatanTerbaru = null;
        $nilaiTerbaru = collect();

        if ($anak) {
            $ringkasan = $this->coba(
                fn () => DataWali::rataRata($anak, $tahun, $semester),
                null,
                $galat
            );
            $kehadiran = $this->coba(
                fn () => DataWali::kehadiran($anak),
                null,
                $galat
            );
            $catatanTerbaru = $this->coba(
                fn () => DataWali::catatan($anak, 1)->first(),
                null,
                $galat
            );
            $nilaiTerbaru = $this->coba(
                fn () => DataWali::daftarNilai($anak, null, null, null, true)->take(2),
                collect(),
                $galat
            );
        }

        $hubungan = $anak ? Wali::hubunganUntuk($user, $anak) : null;

        return view('wali.beranda', [
            'user' => $user,
            'anakList' => $anakList,
            'anak' => $anak,
            'tahun' => $tahun,
            'semester' => $semester,
            'ringkasan' => $ringkasan,
            'kehadiran' => $kehadiran,
            'catatanTerbaru' => $catatanTerbaru,
            'nilaiTerbaru' => $nilaiTerbaru,
            'hubungan' => $hubungan,
            'sapaan' => Wali::sapaan($hubungan),
            'galat' => $galat,
        ]);
    }
}
