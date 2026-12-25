<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Controller;
use App\Models\Santri;
use App\Models\User;
use App\Support\Akses;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Dasar seluruh halaman Portal Wali Santri (/wali).
 *
 * Menyediakan resolusi anak aktif (tersimpan di session selama sesi),
 * pemeriksaan kepemilikan anak di server lewat kebijakan portal, serta
 * pembungkus error agar halaman dapat menampilkan tombol "Coba lagi".
 */
abstract class BaseWaliController extends Controller
{
    protected function pengguna(Request $request): User
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User && Akses::normalisasi($user->role) === 'wali_santri',
            403,
            'Halaman ini hanya dapat dibuka oleh akun wali santri.'
        );

        return $user;
    }

    /** Semua anak yang tertaut ke akun wali, terurut nama. */
    protected function anakList(Request $request): Collection
    {
        $user = $this->pengguna($request);

        return $user->anakQuery()
            ->with(['kelasModel.waliKelas'])
            ->orderBy('nama_lengkap')
            ->get();
    }

    /**
     * Anak yang sedang dipilih: parameter ?anak= (divalidasi kepemilikannya)
     * atau pilihan terakhir di session, fallback ke anak pertama.
     */
    protected function anakAktif(Request $request, ?Collection $anakList = null): ?Santri
    {
        $daftar = $anakList ?? $this->anakList($request);

        if ($daftar->isEmpty()) {
            return null;
        }

        $idInput = (int) $request->input('anak', 0);
        $idSession = (int) $request->session()->get('wali_anak_id', 0);

        if ($idInput > 0) {
            $pilihan = $daftar->firstWhere('id', $idInput);

            abort_unless($pilihan, 403, 'Data anak ini bukan milik akun Anda.');
            Gate::authorize('portal.lihatAnak', $pilihan);
            $anak = $pilihan;
        } else {
            $anak = $daftar->firstWhere('id', $idSession) ?? $daftar->first();
        }

        if ($anak) {
            Gate::authorize('portal.lihatAnak', $anak);
            $request->session()->put('wali_anak_id', (int) $anak->id);
        }

        return $anak;
    }

    /**
     * Jalankan query data; bila terjadi galat, catat dan isi $galat agar
     * tampilan menampilkan keadaan error dengan tombol "Coba lagi".
     */
    protected function coba(callable $aksi, mixed $bawaan, ?string &$galat, string $pesan = 'Terjadi kesalahan saat memuat data. Periksa koneksi lalu coba lagi.'): mixed
    {
        try {
            return $aksi();
        } catch (\Throwable $e) {
            report($e);
            $galat = $pesan;

            return $bawaan;
        }
    }
}
