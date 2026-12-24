<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\CatatanGuru;
use App\Models\DokumenNilai;
use App\Models\Santri;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Detail anak pada portal wali — hanya baca.
 *
 * Wali tidak punya tombol edit data. Perubahan harus diajukan ke Admin
 * Jenjang lewat menu "Ajukan Perubahan Data".
 */
class PortalSantriController extends Controller
{
    public function show(Request $request, Santri $santri)
    {
        abort_unless($request->user()->memilikiSantri($santri->id), 403,
            'Data santri ini bukan milik akun Anda.');
        Gate::authorize('portal.lihatAnak', $santri);

        $relasi = [
            'kelasModel.waliKelas',
            'pendaftaranOnline',
            'hafalan' => fn ($q) => $q->latest('tanggal'),
            'pelanggaran' => fn ($q) => $q->latest('tanggal'),
            'izin' => fn ($q) => $q->latest(),
            // Detail anak juga hanya boleh menampilkan nilai yang sudah terbit.
            'nilai' => fn ($q) => $q->with('mataPelajaran.guru')
                ->where('status', 'published')
                ->latest(),
            'absensi' => fn ($q) => $q->latest('tanggal')->limit(50),
            'dokumen',
            'prestasi' => fn ($q) => $q->latest(),
            'tugasHarian' => fn ($q) => $q->latest('created_at'),
            'riwayatKelas' => fn ($q) => $q->latest(),
            'alumni',
        ];

        // Transkrip PDF hanya ditampilkan jika tabelnya tersedia dan
        // statusnya sudah diterbitkan (draft tidak boleh terlihat wali).
        if (DokumenNilai::siap()) {
            $relasi['dokumenNilai'] = fn ($q) => $q->with('pengunggah')
                ->where('status', 'published')
                ->orderByDesc('published_at')
                ->orderByDesc('tahun_ajaran')
                ->orderByDesc('semester');
        } else {
            $santri->setRelation('dokumenNilai', collect());
        }

        // Catatan guru untuk wali: tandai sudah dibaca saat detail anak dibuka.
        if (CatatanGuru::siap()) {
            CatatanGuru::query()
                ->where('santri_id', $santri->id)
                ->whereNull('dibaca_pada')
                ->update(['dibaca_pada' => now()]);

            $relasi['catatanGuru'] = fn ($q) => $q->with('guru')
                ->orderByDesc('tanggal')
                ->orderByDesc('id');
        } else {
            $santri->setRelation('catatanGuru', collect());
        }

        $santri->load($relasi);

        return view('portal.anak.show', [
            'santri' => $santri,
            'anakList' => $request->user()->daftarAnak(),
        ]);
    }
}
