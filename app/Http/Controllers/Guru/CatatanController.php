<?php

namespace App\Http\Controllers\Guru;

use App\Models\CatatanGuru;
use App\Support\CatatanAktivitas;
use Illuminate\Http\Request;

/**
 * Catatan guru untuk orang tua/wali santri.
 *
 * Guru hanya dapat mengirim dan menghapus catatan miliknya sendiri untuk
 * santri pada kelas/jenjang yang menjadi kewenangannya.
 */
class CatatanController extends BaseGuruController
{
    public function index(Request $request)
    {
        $this->modul($request, 'guru.catatan');

        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! CatatanGuru::siap()) {
            return view('dashboard.guru.belum-siap', [
                'judul' => 'Catatan untuk Orang Tua',
                'keterangan' => 'Tabel catatan_guru belum tersedia. Jalankan migrasi terlebih dahulu.',
            ]);
        }

        $daftarSantri = $this->santriUntukKelas($request)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'nomor_induk', 'kelas', 'jenjang_pendidikan']);

        $catatan = CatatanGuru::query()
            ->with('santri')
            ->where('guru_id', $guru->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $base = CatatanGuru::query()->where('guru_id', $guru->id);

        $stats = [
            'total' => (clone $base)->count(),
            'bulan_ini' => (clone $base)->where('tanggal', '>=', now()->startOfMonth()->toDateString())->count(),
            'belum_dibaca' => (clone $base)->whereNull('dibaca_pada')->count(),
            'santri' => $daftarSantri->count(),
        ];

        return view('dashboard.guru.catatan.index', [
            'guru' => $guru,
            'jenjangSlug' => $slug,
            'jenjangInfo' => $this->jenjangInfo($request),
            'daftarSantri' => $daftarSantri,
            'catatan' => $catatan,
            'stats' => $stats,
            'daftarKategori' => CatatanGuru::KATEGORI,
        ]);
    }

    public function store(Request $request)
    {
        $this->modul($request, 'guru.catatan');

        if (! CatatanGuru::siap()) {
            return back()->with('error', 'Tabel catatan guru belum tersedia. Jalankan migrasi terlebih dahulu.');
        }

        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        $data = $request->validate([
            'santri_id' => ['required', 'integer'],
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['nullable', 'string', 'max:50'],
            'isi' => ['required', 'string', 'max:2000'],
            'tanggal' => ['nullable', 'date'],
        ], [
            'santri_id.required' => 'Pilih santri penerima catatan.',
            'judul.required' => 'Judul catatan wajib diisi.',
            'isi.required' => 'Isi catatan wajib diisi.',
            'isi.max' => 'Isi catatan maksimal 2000 karakter.',
        ]);

        $santri = $this->santriUntukKelas($request)->find((int) $data['santri_id']);

        abort_unless($santri, 403, 'Santri ini berada di luar kewenangan Anda.');

        $kategori = $data['kategori'] ?? null;
        if ($kategori !== null && ! array_key_exists($kategori, CatatanGuru::KATEGORI)) {
            $kategori = null;
        }

        $catatan = CatatanGuru::create([
            'guru_id' => $guru->id,
            'santri_id' => $santri->id,
            'jenjang' => $slug,
            'judul' => trim((string) $data['judul']),
            'kategori' => $kategori,
            'isi' => trim((string) $data['isi']),
            'tanggal' => $data['tanggal'] ?? today()->toDateString(),
        ]);

        CatatanAktivitas::catat('catatan_guru_dikirim', $catatan, [
            'guru_id' => $guru->id,
            'santri_id' => $santri->id,
            'judul' => $catatan->judul,
        ]);

        return back()->with('success', 'Catatan untuk orang tua '.$santri->nama_lengkap.' berhasil dikirim.');
    }

    public function destroy(Request $request, CatatanGuru $catatan)
    {
        $this->modul($request, 'guru.catatan');

        if (! CatatanGuru::siap()) {
            return back()->with('error', 'Tabel catatan guru belum tersedia.');
        }

        $guru = $this->guruAktif($request);
        $this->jenjang($request);

        abort_unless((int) $catatan->guru_id === (int) $guru->id, 403, 'Catatan ini bukan milik Anda.');

        $judul = $catatan->judul;
        $catatan->delete();

        CatatanAktivitas::catat('catatan_guru_dihapus', null, [
            'guru_id' => $guru->id,
            'judul' => $judul,
        ]);

        return back()->with('success', 'Catatan "'.$judul.'" berhasil dihapus.');
    }
}
