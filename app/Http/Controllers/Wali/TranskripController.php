<?php

namespace App\Http\Controllers\Wali;

use App\Models\DokumenNilai;
use App\Support\DataWali;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class TranskripController extends BaseWaliController
{
    public function index(Request $request)
    {
        $anakList = $this->anakList($request);
        $anak = $this->anakAktif($request, $anakList);

        $galat = null;
        $daftar = $anak
            ? $this->coba(fn () => DataWali::transkrip($anak), collect(), $galat)
            : collect();

        return view('wali.transkrip.index', [
            'anakList' => $anakList,
            'anak' => $anak,
            'daftar' => $daftar,
            'galat' => $galat,
        ]);
    }

    public function lihat(Request $request, DokumenNilai $dokumen)
    {
        $this->pastikan($request, $dokumen);

        return response()->file(
            Storage::disk('public')->path($dokumen->file_path),
            ['Content-Type' => 'application/pdf']
        );
    }

    public function unduh(Request $request, DokumenNilai $dokumen)
    {
        $this->pastikan($request, $dokumen);

        return Storage::disk('public')->download(
            $dokumen->file_path,
            $dokumen->file_name ?: 'transkrip-'.$dokumen->tahun_ajaran.'.pdf'
        );
    }

    private function pastikan(Request $request, DokumenNilai $dokumen): void
    {
        $user = $this->pengguna($request);

        abort_unless(
            $user->memilikiSantri((int) $dokumen->santri_id),
            403,
            'Dokumen ini bukan milik akun Anda.'
        );
        Gate::authorize('portal.lihatDokumen', $dokumen);

        abort_unless($dokumen->status === 'published', 404, 'Transkrip belum diterbitkan.');
        abort_unless(
            filled($dokumen->file_path) && Storage::disk('public')->exists($dokumen->file_path),
            404,
            'Berkas PDF tidak ditemukan.'
        );
    }
}
