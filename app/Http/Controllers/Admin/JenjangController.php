<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\DokumenNilai;
use App\Models\JadwalPelajaran;
use App\Models\JenjangKustom;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\MataPelajaran;
use App\Models\NilaiSantri;
use App\Models\PendaftaranOnline;
use App\Models\Pengumuman;
use App\Models\PrestasiSantri;
use App\Models\RaporSantri;
use App\Models\Santri;
use App\Models\User;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use App\Support\RekapJenjang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Tambah/hapus jenjang tambahan dari Dashboard Jenjang.
 *
 * Tujuh jenjang bawaan berada di App\Support\Jenjang::DAFTAR dan sengaja
 * tidak bisa dihapus dari UI. Jenjang yang masih dipakai data juga ditolak.
 */
class JenjangController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(Akses::bisa(auth()->user(), 'jenjang.ubah'), 403);

        if (! Schema::hasTable('jenjang')) {
            return back()->withInput()->with('error', 'Tabel jenjang belum tersedia. Jalankan migrasi database terlebih dahulu.');
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'kode' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'ikon' => ['nullable', 'string', 'max:100'],
            'warna' => ['nullable', 'string', 'max:20'],
            'alias' => ['nullable', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama jenjang wajib diisi.',
            'kode.required' => 'Kode jenjang wajib diisi.',
        ]);

        $slug = Str::slug((string) ($data['slug'] ?: $data['nama']));

        if ($slug === '') {
            return back()->withInput()->with('error', 'Slug jenjang tidak valid. Periksa kembali nama/slug yang diisi.');
        }

        if (Jenjang::cari($slug)) {
            return back()->withInput()->with('error', 'Jenjang dengan slug "'.$slug.'" sudah ada. Gunakan slug lain.');
        }

        $alias = collect(explode(',', (string) ($data['alias'] ?? '')))
            ->map(fn ($item) => trim($item))
            ->filter()
            ->values()
            ->all();

        $jenjang = JenjangKustom::create([
            'slug' => $slug,
            'kode' => trim($data['kode']),
            'nama' => trim($data['nama']),
            'deskripsi' => trim((string) ($data['deskripsi'] ?? '')) ?: null,
            'ikon' => trim((string) ($data['ikon'] ?? '')) ?: 'fa-graduation-cap',
            'warna' => trim((string) ($data['warna'] ?? '')) ?: '#047857',
            'alias' => $alias ?: null,
        ]);

        Jenjang::flush();

        CatatanAktivitas::catat('buat_jenjang', $jenjang, [
            'slug' => $jenjang->slug,
            'nama' => $jenjang->nama,
        ]);

        return back()->with('success', 'Jenjang '.$jenjang->nama.' berhasil ditambahkan.');
    }

    public function destroy(string $jenjang)
    {
        abort_unless(Akses::bisa(auth()->user(), 'jenjang.ubah'), 403);

        if (! Schema::hasTable('jenjang')) {
            return back()->with('error', 'Tabel jenjang belum tersedia. Jalankan migrasi database terlebih dahulu.');
        }

        $row = JenjangKustom::query()->where('slug', $jenjang)->first();

        if (! $row) {
            return back()->with('error', 'Jenjang bawaan tidak bisa dihapus.');
        }

        $digunakan = [];

        foreach ([
            [Santri::class, 'jenjang_pendidikan', 'Santri'],
            [PendaftaranOnline::class, 'jenjang_tujuan', 'Pendaftaran'],
            [Alumni::class, 'jenjang', 'Alumni'],
            [User::class, 'jenjang', 'Pengguna'],
            [Kelas::class, 'jenjang', 'Kelas'],
            [MataPelajaran::class, 'jenjang', 'Mata Pelajaran'],
            [NilaiSantri::class, 'jenjang', 'Nilai Santri'],
            [DokumenNilai::class, 'jenjang', 'Dokumen Nilai'],
            [PrestasiSantri::class, 'jenjang', 'Prestasi'],
            [Pengumuman::class, 'target_jenjang', 'Pengumuman'],
            [JadwalPelajaran::class, 'jenjang', 'Jadwal Pelajaran'],
            [Kurikulum::class, 'jenjang', 'Kurikulum'],
            [RaporSantri::class, 'jenjang', 'Rapor'],
        ] as [$model, $kolom, $label]) {
            if (RekapJenjang::nilaiDb($model, $kolom, $jenjang) !== []) {
                $digunakan[] = $label;
            }
        }

        if ($digunakan !== []) {
            return back()->with('error', 'Jenjang masih dipakai oleh '.implode(', ', $digunakan).'. Pindahkan data tersebut terlebih dahulu.');
        }

        $nama = $row->nama;

        CatatanAktivitas::catat('hapus_jenjang', null, [
            'slug' => $row->slug,
            'nama' => $nama,
        ]);

        $row->delete();
        Jenjang::flush();

        return back()->with('success', 'Jenjang '.$nama.' berhasil dihapus.');
    }
}
