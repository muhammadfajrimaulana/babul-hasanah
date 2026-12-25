<?php

namespace App\Http\Controllers\Wali;

use App\Support\NotifikasiWali;
use Illuminate\Http\Request;

class NotifikasiController extends BaseWaliController
{
    public function index(Request $request)
    {
        $user = $this->pengguna($request);
        $daftar = NotifikasiWali::untukUser($user);

        return view('wali.notifikasi.index', [
            'daftar' => $daftar,
            'belumDibaca' => $daftar->where('baru', true)->count(),
        ]);
    }

    /** Tandai satu notifikasi dibaca lalu arahkan ke halaman terkait. */
    public function buka(Request $request, string $token)
    {
        $user = $this->pengguna($request);
        $kunci = NotifikasiWali::kunciDariToken($token);

        abort_unless($kunci !== null, 404);

        $daftar = NotifikasiWali::untukUser($user);
        $item = $daftar->firstWhere('kunci', $kunci);

        abort_unless($item !== null, 404, 'Notifikasi tidak ditemukan.');

        NotifikasiWali::tandaiDibaca($user, $kunci);

        $santriId = NotifikasiWali::santriTerkait($kunci) ?? (int) ($item['anak_id'] ?? 0);

        if ($santriId > 0 && $user->memilikiSantri($santriId)) {
            $request->session()->put('wali_anak_id', $santriId);
        }

        $bagian = explode(':', $kunci, 2);
        $id = (int) ($bagian[1] ?? 0);

        return match ($bagian[0] ?? '') {
            'pengumuman' => redirect()->route('wali.pengumuman.show', ['pengumuman' => $id]),
            'nilai_tugas', 'nilai_santri' => redirect()->route('wali.nilai.index'),
            'catatan' => redirect()->route('wali.catatan.index'),
            'transkrip' => redirect()->route('wali.transkrip.index'),
            default => redirect()->route('wali.notifikasi.index'),
        };
    }

    public function bacaSemua(Request $request)
    {
        $user = $this->pengguna($request);
        NotifikasiWali::tandaiSemuaDibaca($user);

        return redirect()->route('wali.notifikasi.index')
            ->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }
}
