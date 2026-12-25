<?php

namespace App\Http\Controllers\Wali;

use App\Models\JadwalKelas;
use App\Support\DataWali;
use App\Support\Jenjang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class JadwalController extends BaseWaliController
{
    public function index(Request $request)
    {
        $anakList = $this->anakList($request);
        $anak = $this->anakAktif($request, $anakList);

        $tahun = DataWali::tahunAjaran();
        $galat = null;
        $daftar = $anak
            ? $this->coba(fn () => DataWali::jadwal($anak, $tahun), collect(), $galat)
            : collect();

        return view('wali.jadwal.index', [
            'anakList' => $anakList,
            'anak' => $anak,
            'tahun' => $tahun,
            'daftar' => $daftar,
            'galat' => $galat,
        ]);
    }

    public function lihat(Request $request, JadwalKelas $jadwalKelas)
    {
        $this->pastikan($request, $jadwalKelas);

        return response()->file(
            Storage::disk('local')->path($jadwalKelas->file_path),
            ['Content-Type' => 'application/pdf']
        );
    }

    public function unduh(Request $request, JadwalKelas $jadwalKelas)
    {
        $this->pastikan($request, $jadwalKelas);

        return Storage::disk('local')->download(
            $jadwalKelas->file_path,
            $jadwalKelas->file_name ?: 'jadwal-kelas-'.$jadwalKelas->kelas.'.pdf'
        );
    }

    /**
     * Wali hanya boleh membuka jadwal kelas yang sesuai dengan jenjang,
     * kelas, dan tahun ajaran salah satu anaknya.
     */
    private function pastikan(Request $request, JadwalKelas $jadwalKelas): void
    {
        $user = $this->pengguna($request);
        $jenjangJadwal = Jenjang::normalisasi((string) $jadwalKelas->jenjang)
            ?: strtolower(trim((string) $jadwalKelas->jenjang));
        $kelasJadwal = trim((string) $jadwalKelas->kelas);
        $tahunAktif = DataWali::tahunAjaran();

        $cocok = $user->anakQuery()->get()->contains(function ($anak) use ($jenjangJadwal, $kelasJadwal, $jadwalKelas, $tahunAktif) {
            $jenjangAnak = Jenjang::normalisasi((string) $anak->jenjang_pendidikan)
                ?: strtolower(trim((string) $anak->jenjang_pendidikan));
            $kelasAnak = trim((string) ($anak->kelas ?? ''));

            return $jenjangAnak === $jenjangJadwal
                && (string) $jadwalKelas->tahun_ajaran === $tahunAktif
                && $kelasAnak !== ''
                && strcasecmp($kelasJadwal, $kelasAnak) === 0;
        });

        abort_unless($cocok, 403, 'Jadwal ini bukan milik kelas anak Anda.');
        abort_unless(
            filled($jadwalKelas->file_path) && Storage::disk('local')->exists($jadwalKelas->file_path),
            404,
            'Berkas PDF tidak ditemukan.'
        );
    }
}
