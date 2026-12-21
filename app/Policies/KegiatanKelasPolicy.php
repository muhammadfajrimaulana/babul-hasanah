<?php

namespace App\Policies;

use App\Models\AbsensiGuruKegiatan;
use App\Models\Guru;
use App\Models\KegiatanKelas;
use App\Models\User;
use App\Support\Akses;
use Illuminate\Support\Carbon;

/**
 * Kebijakan akses Kegiatan Kelas & absensi guru.
 *
 * Saat ini hanya superadmin dan admin jenjang yang mengelola.
 * Struktur ini disiapkan agar role guru bisa ditambahkan nanti tanpa ubah controller:
 * - guru hanya boleh mengabsen dirinya sendiri
 * - hanya untuk kegiatan yang jadwalnya hari ini
 * - tidak boleh mengubah data absensi lama
 */
class KegiatanKelasPolicy
{
    public function viewAny(User $user): bool
    {
        return Akses::bisa($user, 'akademik.lihat');
    }

    public function view(User $user, KegiatanKelas $kegiatan): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        return $this->dalamCakupanJenjang($user, $kegiatan);
    }

    public function create(User $user): bool
    {
        return $this->adminPengelola($user);
    }

    public function update(User $user, KegiatanKelas $kegiatan): bool
    {
        return $this->adminPengelola($user) && $this->dalamCakupanJenjang($user, $kegiatan);
    }

    public function delete(User $user, KegiatanKelas $kegiatan): bool
    {
        return $this->update($user, $kegiatan);
    }

    public function cancel(User $user, KegiatanKelas $kegiatan): bool
    {
        return $this->update($user, $kegiatan);
    }

    public function absen(User $user, KegiatanKelas $kegiatan, ?Guru $guru = null): bool
    {
        if ($this->adminPengelola($user)) {
            return $this->dalamCakupanJenjang($user, $kegiatan);
        }

        // Persiapan role guru (belum diaktifkan sekarang).
        if ($this->adalahGuru($user)) {
            return $this->guruBolehAbsen($user, $kegiatan, $guru);
        }

        return false;
    }

    public function ubahAbsensi(User $user, AbsensiGuruKegiatan $absensi): bool
    {
        if ($this->adminPengelola($user)) {
            return $this->dalamCakupanJenjang($user, $absensi->kegiatan);
        }

        // Persiapan role guru: tidak boleh mengubah data lama.
        if ($this->adalahGuru($user)) {
            return false;
        }

        return false;
    }

    private function adminPengelola(User $user): bool
    {
        $role = Akses::normalisasi($user->role);

        return in_array($role, ['super_admin', 'admin'], true)
            && Akses::bisa($user, 'akademik.ubah');
    }

    private function adalahGuru(User $user): bool
    {
        // Belum ada role guru resmi; disiapkan untuk masa depan.
        return Akses::normalisasi($user->role) === 'guru';
    }

    private function guruBolehAbsen(User $user, KegiatanKelas $kegiatan, ?Guru $guru): bool
    {
        if (! $guru || ! $guru->user_id || (int) $guru->user_id !== (int) $user->id) {
            return false; // hanya diri sendiri
        }

        $hariIni = Carbon::today();
        $tanggal = $kegiatan->tanggal instanceof Carbon
            ? $kegiatan->tanggal->copy()->startOfDay()
            : Carbon::parse($kegiatan->tanggal)->startOfDay();

        // Hanya kegiatan yang jadwalnya hari ini.
        return $tanggal->isSameDay($hariIni);
    }

    private function dalamCakupanJenjang(User $user, KegiatanKelas $kegiatan): bool
    {
        if (! Akses::dibatasiJenjang($user)) {
            return true;
        }

        $slug = Akses::jenjangSlug($user);
        if (! $slug) {
            return false;
        }

        // Kegiatan semua kelas/jenjang tetap bisa dilihat admin jenjang (relevan),
        // tapi pengelolaan dibatasi: admin jenjang boleh kelola jika mencakup jenjangnya
        // atau dibuat untuk semua jenjang.
        return $kegiatan->semua_kelas || $kegiatan->mencakupJenjang($slug);
    }
}
