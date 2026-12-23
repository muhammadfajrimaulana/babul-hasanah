<?php

namespace App\Policies;

use App\Models\AbsensiMengajarGuru;
use App\Models\User;
use App\Support\Akses;
use App\Support\Jenjang;

/**
 * Kebijakan verifikasi absensi mengajar guru.
 *
 * - Superadmin, Pengurus & Pembina dapat melihat rekap sesuai cakupan jenjang.
 * - Superadmin & Admin Jenjang memverifikasi (setujui/tolak) absensi.
 * - Admin Jenjang hanya untuk guru pada jenjang yang ditanganinya.
 */
class AbsensiMengajarGuruPolicy
{
    public function viewAny(User $user): bool
    {
        return Akses::bisa($user, 'absensi-guru.lihat');
    }

    public function view(User $user, AbsensiMengajarGuru $absensi): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        return $this->dalamCakupanJenjang($user, $absensi);
    }

    public function verifikasi(User $user, AbsensiMengajarGuru $absensi): bool
    {
        if (! Akses::bisa($user, 'absensi-guru.verifikasi')) {
            return false;
        }

        return $this->dalamCakupanJenjang($user, $absensi);
    }

    private function dalamCakupanJenjang(User $user, AbsensiMengajarGuru $absensi): bool
    {
        if (! Akses::dibatasiJenjang($user)) {
            return true;
        }

        $slug = Akses::jenjangSlug($user);

        if (! $slug) {
            return false;
        }

        $absensi->loadMissing('guru', 'jadwalPelajaran');

        return Jenjang::normalisasi($absensi->guru?->jenjang) === $slug
            || Jenjang::normalisasi($absensi->jadwalPelajaran?->jenjang) === $slug;
    }
}
