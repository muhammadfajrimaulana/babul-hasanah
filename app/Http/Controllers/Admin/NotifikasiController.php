<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\NotifikasiAdmin;

/**
 * Notifikasi lintas modul pada panel admin.
 *
 * Daftar notifikasi dibaca langsung dari tabel modul terkait (pendaftaran,
 * berita, info harian, pengumuman, prestasi, dan izin pulang); controller ini
 * hanya menyimpan penanda "sudah dibaca" milik pengguna.
 */
class NotifikasiController extends Controller
{
    public function index()
    {
        $dibaca = NotifikasiAdmin::dibacaPada();
        $daftar = NotifikasiAdmin::semua();

        $perJenis = $daftar
            ->groupBy('jenis')
            ->map(fn ($items, $jenis) => [
                'jenis' => $jenis,
                'label' => $items->first()['label'] ?? ucfirst($jenis),
                'ikon' => $items->first()['ikon'] ?? 'fa-bell',
                'warna' => $items->first()['warna'] ?? '',
                'jumlah' => $items->count(),
                'baru' => $items->where('baru', true)->count(),
            ])
            ->values();

        return view('dashboard.notifikasi.index', [
            'daftar' => $daftar,
            'perJenis' => $perJenis,
            'dibacaPada' => $dibaca,
            'belumDibaca' => $daftar->where('baru', true)->count(),
        ]);
    }

    public function tandaiDibaca()
    {
        NotifikasiAdmin::tandaiDibaca();

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }
}
