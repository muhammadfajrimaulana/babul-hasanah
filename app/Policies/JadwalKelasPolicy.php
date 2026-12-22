<?php

namespace App\Policies;

use App\Models\JadwalKelas;
use App\Models\User;
use App\Support\Akses;

/**
 * Kebijakan akses arsip Jadwal Kelas (PDF).
 *
 * - Superadmin: seluruh jenjang, boleh melihat/mengunduh/mengelola.
 * - Admin Jenjang: hanya jenjang yang ditangani.
 * - Pengurus/Pembina: boleh melihat & mengunduh data jenjang yang tersedia.
 */
class JadwalKelasPolicy
{
    public function viewAny(User $user): bool
    {
        return Akses::bisa($user, 'kelas.lihat') || Akses::bisa($user, 'akademik.lihat');
    }

    public function view(User $user, JadwalKelas $jadwal): bool
    {
        return $this->viewAny($user) && $this->dalamCakupanJenjang($user, $jadwal);
    }

    public function create(User $user): bool
    {
        return $this->adminPengelola($user);
    }

    public function update(User $user, JadwalKelas $jadwal): bool
    {
        return $this->adminPengelola($user) && $this->dalamCakupanJenjang($user, $jadwal);
    }

    public function delete(User $user, JadwalKelas $jadwal): bool
    {
        return $this->update($user, $jadwal);
    }

    public function lihat(User $user, JadwalKelas $jadwal): bool
    {
        return $this->view($user, $jadwal);
    }

    public function unduh(User $user, JadwalKelas $jadwal): bool
    {
        return $this->view($user, $jadwal);
    }

    private function adminPengelola(User $user): bool
    {
        $role = Akses::normalisasi($user->role);

        return in_array($role, ['super_admin', 'admin'], true)
            && (Akses::bisa($user, 'kelas.ubah') || Akses::bisa($user, 'akademik.ubah'));
    }

    private function dalamCakupanJenjang(User $user, JadwalKelas $jadwal): bool
    {
        if (! Akses::dibatasiJenjang($user)) {
            return true;
        }

        $slug = Akses::jenjangSlug($user);

        return $slug !== null && (string) $jadwal->jenjang === $slug;
    }
}
