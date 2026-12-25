<?php

namespace App\Http\Controllers\Wali;

use App\Support\CatatanAktivitas;
use App\Support\DataWali;
use App\Support\Wali;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfilController extends BaseWaliController
{
    public function index(Request $request)
    {
        $user = $this->pengguna($request);
        $anakList = $this->anakList($request);
        $galat = null;

        $hubunganAnak = $anakList->mapWithKeys(function ($anak) use ($user) {
            return [$anak->id => Wali::labelHubungan(Wali::hubunganUntuk($user, $anak))];
        });

        return view('wali.profil.index', [
            'user' => $user,
            'anakList' => $anakList,
            'hubunganAnak' => $hubunganAnak,
            'tahun' => DataWali::tahunAjaran(),
            'galat' => $galat,
        ]);
    }

    public function ubahSandi(Request $request)
    {
        $this->pengguna($request);

        return view('wali.profil.kata-sandi');
    }

    public function updateSandi(Request $request)
    {
        $user = $this->pengguna($request);

        $request->validate([
            'password_lama' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:password_lama'],
        ], [
            'password_lama.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi sebelumnya.',
        ]);

        if (! Hash::check((string) $request->password_lama, (string) $user->password)) {
            throw ValidationException::withMessages([
                'password_lama' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make((string) $request->password),
            'must_change_password' => false,
            'temp_password_expires_at' => null,
        ])->save();

        CatatanAktivitas::catat('ganti_password', $user, ['role' => $user->role]);

        return redirect()->route('wali.profil.index')
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
