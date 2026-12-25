<?php

namespace App\Support;

/**
 * Konfigurasi tunggal menu Portal Wali Santri.
 *
 * Menu Beranda (grid 5 kolom), bottom navigation, dan bottom sheet "Lainnya"
 * dibaca dari sini agar penambahan menu cukup dilakukan di satu tempat.
 */
class MenuWali
{
    /**
     * Menu grid pada Beranda, sesuai urutan tampilan.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function beranda(): array
    {
        return [
            [
                'kunci' => 'anak',
                'label' => 'Daftar Anak',
                'ikon' => 'fa-user-group',
                'warna' => 'bg-emerald-50 text-emerald-600',
                'route' => 'wali.anak.index',
                'aksi' => null,
                'aktif' => 'wali.anak.*',
            ],
            [
                'kunci' => 'catatan',
                'label' => 'Catatan Guru',
                'ikon' => 'fa-file-pen',
                'warna' => 'bg-sky-50 text-sky-600',
                'route' => 'wali.catatan.index',
                'aksi' => null,
                'aktif' => 'wali.catatan.*',
            ],
            [
                'kunci' => 'tugas',
                'label' => 'Tugas Harian',
                'ikon' => 'fa-clipboard-check',
                'warna' => 'bg-amber-50 text-amber-600',
                'route' => 'wali.tugas.index',
                'aksi' => null,
                'aktif' => 'wali.tugas.*',
            ],
            [
                'kunci' => 'nilai',
                'label' => 'Nilai Terbaru',
                'ikon' => 'fa-chart-column',
                'warna' => 'bg-violet-50 text-violet-600',
                'route' => 'wali.nilai.index',
                'aksi' => null,
                'aktif' => 'wali.nilai.*',
            ],
            [
                'kunci' => 'prestasi',
                'label' => 'Prestasi',
                'ikon' => 'fa-trophy',
                'warna' => 'bg-yellow-50 text-yellow-600',
                'route' => 'wali.prestasi.index',
                'aksi' => null,
                'aktif' => 'wali.prestasi.*',
            ],
            [
                'kunci' => 'transkrip',
                'label' => 'Transkrip Nilai',
                'ikon' => 'fa-file-lines',
                'warna' => 'bg-emerald-50 text-emerald-600',
                'route' => 'wali.transkrip.index',
                'aksi' => null,
                'aktif' => 'wali.transkrip.*',
            ],
            [
                'kunci' => 'jadwal',
                'label' => 'Jadwal Kelas',
                'ikon' => 'fa-calendar-days',
                'warna' => 'bg-rose-50 text-rose-600',
                'route' => 'wali.jadwal.index',
                'aksi' => null,
                'aktif' => 'wali.jadwal.*',
            ],
            [
                'kunci' => 'pengumuman',
                'label' => 'Pengumuman',
                'ikon' => 'fa-bullhorn',
                'warna' => 'bg-sky-50 text-sky-600',
                'route' => 'wali.pengumuman.index',
                'aksi' => null,
                'aktif' => 'wali.pengumuman.*',
            ],
            [
                'kunci' => 'lainnya',
                'label' => 'Lainnya',
                'ikon' => 'fa-grip',
                'warna' => 'bg-slate-100 text-slate-500',
                'route' => null,
                'aksi' => 'sheet',
                'aktif' => null,
            ],
        ];
    }

    /**
     * Navigasi bawah tetap (4 tab).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function bawah(): array
    {
        return [
            [
                'kunci' => 'beranda',
                'label' => 'Beranda',
                'ikon' => 'fa-house',
                'route' => 'wali.beranda',
                'aktif' => ['wali.beranda'],
            ],
            [
                'kunci' => 'anak',
                'label' => 'Anak',
                'ikon' => 'fa-user-group',
                'route' => 'wali.anak.index',
                'aktif' => ['wali.anak.*'],
            ],
            [
                'kunci' => 'notifikasi',
                'label' => 'Notifikasi',
                'ikon' => 'fa-bell',
                'route' => 'wali.notifikasi.index',
                'aktif' => ['wali.notifikasi.*'],
            ],
            [
                'kunci' => 'profil',
                'label' => 'Profil',
                'ikon' => 'fa-user',
                'route' => 'wali.profil.index',
                'aktif' => ['wali.profil.*', 'wali.bantuan', 'wali.tentang'],
            ],
        ];
    }

    /**
     * Isi bottom sheet "Lainnya".
     *
     * @return array<int, array<string, mixed>>
     */
    public static function lainnya(): array
    {
        return [
            [
                'label' => 'Pusat Bantuan',
                'ikon' => 'fa-circle-question',
                'warna' => 'bg-sky-50 text-sky-600',
                'jenis' => 'link',
                'route' => 'wali.bantuan',
            ],
            [
                'label' => 'Pengaturan Akun',
                'ikon' => 'fa-gear',
                'warna' => 'bg-emerald-50 text-emerald-600',
                'jenis' => 'link',
                'url' => 'wali.profil.index',
                'anchor' => '#pengaturan',
            ],
            [
                'label' => 'Tentang Aplikasi',
                'ikon' => 'fa-circle-info',
                'warna' => 'bg-violet-50 text-violet-600',
                'jenis' => 'link',
                'route' => 'wali.tentang',
            ],
            [
                'label' => 'Keluar',
                'ikon' => 'fa-right-from-bracket',
                'warna' => 'bg-rose-50 text-rose-600',
                'jenis' => 'logout',
            ],
        ];
    }
}
