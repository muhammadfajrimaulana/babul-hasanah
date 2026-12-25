<?php

namespace App\Http\Controllers\Wali;

use App\Support\Akademik;
use App\Support\DataWali;
use Illuminate\Http\Request;

class NilaiController extends BaseWaliController
{
    public function index(Request $request)
    {
        $anakList = $this->anakList($request);
        $anak = $this->anakAktif($request, $anakList);

        $tahun = DataWali::tahunAjaran();
        $semester = strtolower(trim((string) $request->input('semester', DataWali::semesterAktif())));

        if (! array_key_exists($semester, Akademik::SEMESTER)) {
            $semester = DataWali::semesterAktif();
        }

        $mapelId = (int) $request->input('mapel', 0) ?: null;
        $galat = null;
        $daftar = collect();
        $opsiMapel = collect();
        $ringkasan = null;

        if ($anak) {
            $semua = $this->coba(
                fn () => DataWali::daftarNilai($anak, $tahun, $semester),
                collect(),
                $galat
            );

            $opsiMapel = $semua
                ->filter(fn (array $item) => $item['mapel_id'] !== null)
                ->mapWithKeys(fn (array $item) => [$item['mapel_id'] => $item['mapel']])
                ->unique()
                ->sort();

            $daftar = $mapelId
                ? $semua->where('mapel_id', $mapelId)->values()
                : $semua;

            if ($mapelId) {
                if ($daftar->isNotEmpty()) {
                    $rata = round((float) $daftar->avg('nilai'), 2);
                    $ringkasan = [
                        'rata' => $rata,
                        'label' => Akademik::formatNilai($rata),
                        'predikat' => Akademik::predikat($rata),
                    ];
                }
            } else {
                $ringkasan = $this->coba(
                    fn () => DataWali::rataRata($anak, $tahun, $semester),
                    null,
                    $galat
                );
            }
        }

        return view('wali.nilai.index', [
            'anakList' => $anakList,
            'anak' => $anak,
            'tahun' => $tahun,
            'semester' => $semester,
            'semesterOptions' => Akademik::SEMESTER,
            'mapelId' => $mapelId,
            'opsiMapel' => $opsiMapel,
            'ringkasan' => $ringkasan,
            'daftar' => $daftar,
            'galat' => $galat,
        ]);
    }
}
