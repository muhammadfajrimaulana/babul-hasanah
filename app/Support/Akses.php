<?php

namespace App\Support;

use App\Models\User;

/**
 * Pusat kebijakan akses (role, menu, jenjang, dan halaman awal).
 *
 * Enam role final:
 * - super_admin : pengelola tertinggi (pengguna, master data, log)
 * - pengurus    : manajemen & operasional, hanya baca data santri
 * - pembina     : pembinaan harian (hafalan, presensi, pelanggaran, izin)
 * - admin       : Admin Jenjang, terikat tepat satu jenjang
 * - wali_santri : hanya data anaknya sendiri
 * - alumni      : hanya data dirinya sendiri
 */
class Akses
{
    public const ROLE_LABELS = [
        'super_admin' => 'Superadmin',
        'pengurus' => 'Pengurus',
        'pembina' => 'Pembina',
        'admin' => 'Admin Jenjang',
        'guru' => 'Guru',
        'wali_santri' => 'Wali Santri',
        'alumni' => 'Alumni',
    ];

    public const DASHBOARD_ROUTE = [
        'super_admin' => 'admin.dashboard',
        'pengurus' => 'admin.dashboard.pengurus',
        'pembina' => 'admin.dashboard.pembina',
        'admin' => 'admin.dashboard.jenjang',
        'guru' => 'guru.dashboard',
        'wali_santri' => 'portal.dashboard',
        'alumni' => 'alumni.dashboard',
    ];

    /**
     * Matriks hak akses per modul.
     *
     * Nilai dipakai dua kali:
     * - route: `role:` + Akses::roles('nama.modul')
     * - tampilan: Akses::bisa($user, 'nama.modul')
     */
    public const MODUL = [
        'dashboard' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        'profil' => ['super_admin', 'admin', 'pengurus', 'pembina', 'guru'],

        // Baca (monitoring).
        'pendaftaran.lihat' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        'santri.lihat' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        'alumni.lihat' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        'prestasi.lihat' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        'jenjang.lihat' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        'akademik.lihat' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        // Menu Pembinaan tidak ditampilkan di portal Admin Jenjang.
        'pembinaan.lihat' => ['super_admin', 'pengurus', 'pembina'],
        'izin.lihat' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        'pengumuman.lihat' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        'kelas.lihat' => ['super_admin', 'admin', 'pengurus', 'pembina'],

        // Tulis (operasional).
        'jenjang.ubah' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        'pendaftaran.ubah' => ['super_admin', 'admin', 'pembina'],
        'santri.ubah' => ['super_admin', 'admin', 'pembina'],
        'santri.tambah' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        'santri.arsip' => ['super_admin', 'admin'],
        'alumni.ubah' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        'prestasi.ubah' => ['super_admin', 'admin', 'pembina'],
        'pengajuan.ubah' => ['super_admin', 'admin'],
        'legalisir.ubah' => ['super_admin', 'admin'],
        'akademik.ubah' => ['super_admin', 'admin'],
        'akademik.terbit' => ['super_admin', 'admin'],
        'akademik.mapel' => ['super_admin', 'admin'],
        // Tugas harian boleh dikelola admin jenjang, pengurus, dan pembina.
        'tugas.ubah' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        'pembinaan.ubah' => ['super_admin', 'pembina'],
        'izin.verifikasi' => ['super_admin', 'admin', 'pembina'],
        'pengumuman.ubah' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        'kelas.ubah' => ['super_admin', 'admin'],
        'guru.ubah' => ['super_admin', 'admin'],

        // Konten website.
        'berita' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        'galeri' => ['super_admin', 'admin', 'pengurus', 'pembina'],

        // Institusional.
        'konten' => ['super_admin', 'pembina'],
        'struktur' => ['super_admin', 'pembina'],
        'info' => ['super_admin', 'pengurus', 'pembina'],

        // Pengguna & sistem. `pengguna` = kelola akun, `pengguna.lihat` = baca daftar.
        'pengguna.lihat' => ['super_admin', 'pembina'],
        'pengguna' => ['super_admin'],
        'sistem' => ['super_admin'],
        'log' => ['super_admin', 'pembina'],

        // Modul khusus guru.
        'guru.dashboard' => ['guru'],
        'guru.absensi' => ['guru'],
        'guru.nilai' => ['guru'],
        'guru.transkrip' => ['guru'],
        'guru.pengumuman' => ['guru'],
        'guru.santri' => ['guru'],
        'guru.catatan' => ['guru'],
        'guru.jadwal' => ['guru'],
        'guru.kelas' => ['guru'],
        'guru.prestasi' => ['guru'],
        'guru.alumni' => ['guru'],

        // Verifikasi absensi mengajar guru oleh panel admin.
        'absensi-guru.lihat' => ['super_admin', 'admin', 'pengurus', 'pembina'],
        'absensi-guru.verifikasi' => ['super_admin', 'admin'],
    ];

    /** Normalisasi nilai role dari database/input menjadi kunci resmi. */
    public static function normalisasi(?string $role): ?string
    {
        $nilai = strtolower(trim((string) $role));
        $nilai = str_replace([' ', '-'], '_', $nilai);

        $alias = [
            'superadmin' => 'super_admin',
            'super' => 'super_admin',
            'pengasuh' => 'pengurus',
            'pengurus_besar' => 'pengurus',
            'wali' => 'wali_santri',
            'walisantri' => 'wali_santri',
            'orangtua' => 'wali_santri',
            'admin_jenjang' => 'admin',
            'adminjenjang' => 'admin',
            'alumnus' => 'alumni',
        ];

        $nilai = $alias[$nilai] ?? $nilai;

        return array_key_exists($nilai, self::ROLE_LABELS) ? $nilai : null;
    }

    /** Label role yang aman untuk ditampilkan. */
    public static function label(?string $role): string
    {
        $role = self::normalisasi($role);

        return $role ? self::ROLE_LABELS[$role] : 'Tanpa Peran';
    }

    /** Daftar role untuk middleware `role:` (dipisah koma). */
    public static function roles(string $modul): string
    {
        return implode(',', self::MODUL[$modul] ?? []);
    }

    /** Apakah user boleh membuka modul tertentu. */
    public static function bisa(?User $user, string $modul): bool
    {
        $role = self::normalisasi($user?->role);

        if (! $role) {
            return false;
        }

        return in_array($role, self::MODUL[$modul] ?? [], true);
    }

    /** Nama route dashboard sesuai role. */
    public static function dashboardRoute(?User $user): string
    {
        $role = self::normalisasi($user?->role);

        return self::DASHBOARD_ROUTE[$role] ?? 'login';
    }

    /** URL dashboard sesuai role. */
    public static function dashboardUrl(?User $user): string
    {
        return route(self::dashboardRoute($user));
    }

    /** Route tujuan setelah login; null berarti role tidak valid. */
    public static function ruteSetelahLogin(?User $user): ?string
    {
        return self::normalisasi($user?->role) ? self::dashboardRoute($user) : null;
    }

    /** Role yang memakai panel admin. */
    public static function rolePanel(?string $role): bool
    {
        return in_array(self::normalisasi($role), ['super_admin', 'pengurus', 'pembina', 'admin', 'guru'], true);
    }

    /** Role yang memakai portal (wali/alumni). */
    public static function rolePortal(?string $role): bool
    {
        return in_array(self::normalisasi($role), ['wali_santri', 'alumni'], true);
    }

    /**
     * Data guru yang tertaut ke akun user (role guru).
     *
     * Relasi opsional: akun guru lama bisa belum tertaut ke baris `guru`.
     */
    public static function guruTerhubung(?User $user): ?\App\Models\Guru
    {
        if (! $user) {
            return null;
        }

        try {
            return $user->guru()->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Slug jenjang yang menjadi tanggung jawab user.
     *
     * Role `admin` memakai users.jenjang; role `guru` memakai jenjang data guru
     * yang tertaut (fallback ke users.jenjang). Fail-closed bila belum diatur.
     */
    public static function jenjangSlug(?User $user): ?string
    {
        $role = self::normalisasi($user?->role);

        if ($role === 'admin') {
            return Jenjang::normalisasi($user?->jenjang ?? null);
        }

        if ($role === 'guru') {
            $jenjangGuru = self::guruTerhubung($user)?->jenjang;

            return Jenjang::normalisasi($jenjangGuru)
                ?: Jenjang::normalisasi($user?->jenjang ?? null);
        }

        return null;
    }

    /** Data jenjang lengkap (slug, kode, nama, warna, ikon) milik user. */
    public static function jenjangInfo(?User $user): ?array
    {
        $slug = self::jenjangSlug($user);

        return $slug ? Jenjang::cari($slug) : null;
    }

    /** Nama jenjang untuk header; "Pusat / Umum" bila tidak dibatasi. */
    public static function namaJenjang(?User $user): string
    {
        if (self::dibatasiJenjang($user) && self::jenjangSlug($user) === null) {
            return 'Jenjang Belum Diatur';
        }

        return self::jenjangInfo($user)['nama'] ?? 'Pusat / Umum';
    }

    /** Apakah user adalah Super Admin (menerima variasi penulisan lama). */
    public static function superAdmin(?User $user): bool
    {
        return self::normalisasi($user?->role) === 'super_admin';
    }

    /**
     * Apakah data user dibatasi ke satu jenjang.
     *
     * Admin Jenjang & Guru selalu dianggap dibatasi, termasuk saat jenjangnya
     * belum diatur. Kondisi belum diatur harus fail-closed, bukan global.
     */
    public static function dibatasiJenjang(?User $user): bool
    {
        return in_array(self::normalisasi($user?->role), ['admin', 'guru'], true);
    }

    /**
     * Admin yang belum memiliki jenjang (kolom kosong / tidak dikenali).
     * Diperlakukan sebagai "tidak berhak atas jenjang mana pun".
     */
    public static function adminTanpaJenjang(?User $user): bool
    {
        return self::normalisasi($user?->role) === 'admin'
            && self::jenjangSlug($user) === null;
    }

    /**
     * Nilai asli kolom jenjang di database yang termasuk jenjang user.
     *
     * @return array<int, string>
     */
    public static function nilaiJenjangDb(?User $user, string $model, string $kolom): array
    {
        $slug = self::jenjangSlug($user);

        if (! $slug) {
            return [];
        }

        return RekapJenjang::nilaiDb($model, $kolom, $slug);
    }

    /**
     * Pastikan satu nilai jenjang milik user.
     *
     * Fail-closed: admin tanpa jenjang tidak cocok dengan data apa pun.
     */
    public static function cocokJenjang(?User $user, ?string $nilai): bool
    {
        if (! self::dibatasiJenjang($user)) {
            return true; // role global
        }

        $slug = self::jenjangSlug($user);

        if (! $slug) {
            return false;
        }

        return Jenjang::normalisasi($nilai) === $slug;
    }

    /** Apakah user boleh melihat seluruh jenjang. */
    public static function semuaJenjang(?User $user): bool
    {
        return in_array(self::normalisasi($user?->role), ['super_admin', 'pengurus', 'pembina'], true);
    }
}
