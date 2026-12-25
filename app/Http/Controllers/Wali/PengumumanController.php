<?php

namespace App\Http\Controllers\Wali;

use App\Models\Pengumuman;
use App\Support\DataWali;
use App\Support\NotifikasiWali;
use Illuminate\Http\Request;

class PengumumanController extends BaseWaliController
{
    public function index(Request $request)
    {
        $user = $this->pengguna($request);
        $anakList = $this->anakList($request);
        $anak = $this->anakAktif($request, $anakList);

        $galat = null;
        $daftar = $anak
            ? $this->coba(fn () => DataWali::pengumuman($anak), collect(), $galat)
            : collect();

        return view('wali.pengumuman.index', [
            'user' => $user,
            'anakList' => $anakList,
            'anak' => $anak,
            'daftar' => $daftar,
            'dibaca' => array_flip(NotifikasiWali::kunciDibaca($user)),
            'galat' => $galat,
        ]);
    }

    public function show(Request $request, Pengumuman $pengumuman)
    {
        $user = $this->pengguna($request);
        $anakList = $this->anakList($request);
        $anak = $this->anakAktif($request, $anakList);

        abort_unless($anak !== null, 404, 'Pengumuman tidak ditemukan.');

        if (! DataWali::pengumumanBerlaku($pengumuman, $anak)) {
            // Bila anak terpilih tidak cocok, cari anak lain yang berhak.
            $cocok = $anakList->first(fn ($item) => DataWali::pengumumanBerlaku($pengumuman, $item));

            abort_unless($cocok !== null, 404, 'Pengumuman tidak ditemukan.');

            $request->session()->put('wali_anak_id', (int) $cocok->id);
            $anak = $cocok;
        }

        NotifikasiWali::tandaiDibaca($user, 'pengumuman:'.$pengumuman->id);

        return view('wali.pengumuman.show', [
            'pengumuman' => $pengumuman->loadMissing('pembuat'),
            'anak' => $anak,
        ]);
    }
}
