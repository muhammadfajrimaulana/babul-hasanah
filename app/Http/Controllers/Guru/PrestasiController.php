<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Admin\PrestasiAdminController;
use App\Models\PrestasiSantri;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Input dan pengelolaan prestasi santri oleh guru, dibatasi pada jenjang guru.
 */
class PrestasiController extends BaseGuruController
{
    public function index(Request $request)
    {
        $this->modul($request, 'guru.prestasi');

        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! $this->prestasiSiap()) {
            return view('dashboard.guru.belum-siap', [
                'judul' => 'Prestasi Santri',
                'keterangan' => 'Tabel prestasi_santri belum tersedia. Jalankan migrasi terlebih dahulu.',
            ]);
        }

        $base = $this->prestasiQuery($request);

        $q = mb_substr(trim((string) $request->input('q', '')), 0, 100);
        $tingkat = trim((string) $request->input('tingkat', ''));
        if ($tingkat !== '' && ! in_array($tingkat, PrestasiAdminController::TINGKAT, true)) {
            $tingkat = '';
        }

        $daftarPrestasi = (clone $base)
            ->with(['santri', 'pencatat'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('judul', 'like', '%'.$q.'%')
                        ->orWhere('nama', 'like', '%'.$q.'%')
                        ->orWhere('kelas', 'like', '%'.$q.'%')
                        ->orWhere('kategori', 'like', '%'.$q.'%');
                });
            })
            ->when($tingkat !== '', fn ($query) => $query->where('tingkat', $tingkat))
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $tahunIni = (int) now()->year;

        $stats = [
            'total' => (clone $base)->count(),
            'juara' => (clone $base)->where('peringkat', '>', 0)->count(),
            'tinggi' => (clone $base)->whereIn('tingkat', ['Nasional', 'Internasional'])->count(),
            'tahun_ini' => (clone $base)->where('tahun', $tahunIni)->count(),
        ];

        return view('dashboard.guru.prestasi.index', [
            'guru' => $guru,
            'jenjangSlug' => $slug,
            'jenjangInfo' => $this->jenjangInfo($request),
            'daftarPrestasi' => $daftarPrestasi,
            'filter' => ['q' => $q, 'tingkat' => $tingkat],
            'daftarTingkat' => PrestasiAdminController::TINGKAT,
            'stats' => $stats,
            'tahunIni' => $tahunIni,
        ]);
    }

    public function create(Request $request)
    {
        $this->modul($request, 'guru.prestasi');
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! $this->prestasiSiap()) {
            return redirect()->route('guru.prestasi.index')
                ->with('error', 'Tabel prestasi santri belum tersedia.');
        }

        return view('dashboard.guru.prestasi.form', $this->dataForm($request, null));
    }

    public function store(Request $request)
    {
        $this->modul($request, 'guru.prestasi');
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! $this->prestasiSiap()) {
            return back()->with('error', 'Tabel prestasi santri belum tersedia.');
        }

        $data = $this->validasi($request);
        $santri = $this->santriJenjang($request)->findOrFail((int) $data['santri_id']);

        $prestasi = PrestasiSantri::create([
            'santri_id' => $santri->id,
            'jenjang' => $slug,
            'judul' => $data['judul'],
            'nama' => $santri->nama_lengkap,
            'kelas' => (string) ($santri->kelas ?? '-'),
            'kategori' => $data['kategori'],
            'tingkat' => $data['tingkat'],
            'wilayah' => $data['wilayah'] ?? null,
            'tahun' => (int) $data['tahun'],
            'peringkat' => (int) ($data['peringkat'] ?? 0),
            'label' => $data['label'] ?: ((int) ($data['peringkat'] ?? 0) > 0
                ? 'Juara '.(int) $data['peringkat']
                : 'Penghargaan'),
            'deskripsi' => $data['deskripsi'] ?? null,
            'dicatat_oleh' => $request->user()->id,
        ]);

        CatatanAktivitas::catat('prestasi_santri_dibuat', $prestasi, [
            'guru_id' => $guru->id,
            'santri_id' => $santri->id,
            'judul' => $prestasi->judul,
        ]);

        return redirect()
            ->route('guru.prestasi.index')
            ->with('success', 'Prestasi '.$santri->nama_lengkap.' berhasil dicatat.');
    }

    public function edit(Request $request, PrestasiSantri $prestasi)
    {
        $this->modul($request, 'guru.prestasi');
        $this->guruAktif($request);
        $this->jenjang($request);

        if (! $this->prestasiSiap()) {
            return redirect()->route('guru.prestasi.index')
                ->with('error', 'Tabel prestasi santri belum tersedia.');
        }

        $this->pastikanPrestasi($request, $prestasi);

        return view('dashboard.guru.prestasi.form', $this->dataForm($request, $prestasi));
    }

    public function update(Request $request, PrestasiSantri $prestasi)
    {
        $this->modul($request, 'guru.prestasi');
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! $this->prestasiSiap()) {
            return back()->with('error', 'Tabel prestasi santri belum tersedia.');
        }

        $this->pastikanPrestasi($request, $prestasi);

        $data = $this->validasi($request);
        $santri = $this->santriJenjang($request)->findOrFail((int) $data['santri_id']);

        $prestasi->update([
            'santri_id' => $santri->id,
            'jenjang' => $slug,
            'judul' => $data['judul'],
            'nama' => $santri->nama_lengkap,
            'kelas' => (string) ($santri->kelas ?? '-'),
            'kategori' => $data['kategori'],
            'tingkat' => $data['tingkat'],
            'wilayah' => $data['wilayah'] ?? null,
            'tahun' => (int) $data['tahun'],
            'peringkat' => (int) ($data['peringkat'] ?? 0),
            'label' => $data['label'] ?: ((int) ($data['peringkat'] ?? 0) > 0
                ? 'Juara '.(int) $data['peringkat']
                : 'Penghargaan'),
            'deskripsi' => $data['deskripsi'] ?? null,
        ]);

        CatatanAktivitas::catat('prestasi_santri_diubah', $prestasi, [
            'guru_id' => $guru->id,
            'judul' => $prestasi->judul,
        ]);

        return redirect()
            ->route('guru.prestasi.index')
            ->with('success', 'Prestasi santri berhasil diperbarui.');
    }

    public function destroy(Request $request, PrestasiSantri $prestasi)
    {
        $this->modul($request, 'guru.prestasi');
        $guru = $this->guruAktif($request);
        $this->jenjang($request);

        if (! $this->prestasiSiap()) {
            return back()->with('error', 'Tabel prestasi santri belum tersedia.');
        }

        $this->pastikanPrestasi($request, $prestasi);

        $judul = $prestasi->judul;
        $prestasi->delete();

        CatatanAktivitas::catat('prestasi_santri_dihapus', null, [
            'guru_id' => $guru->id,
            'judul' => $judul,
        ]);

        return back()->with('success', 'Prestasi "'.$judul.'" berhasil dihapus.');
    }

    /* ============================================================ Helper */

    private function prestasiSiap(): bool
    {
        try {
            return Schema::hasTable('prestasi_santri');
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function prestasiQuery(Request $request)
    {
        $nilaiJenjang = Akses::nilaiJenjangDb($request->user(), PrestasiSantri::class, 'jenjang')
            ?: ['__tidak_ada__'];

        return PrestasiSantri::query()->whereIn('jenjang', $nilaiJenjang);
    }

    private function santriJenjang(Request $request)
    {
        return Akademik::santriQuery($request->user(), $this->jenjang($request));
    }

    private function pastikanPrestasi(Request $request, PrestasiSantri $prestasi): void
    {
        abort_unless(
            $this->prestasiQuery($request)->whereKey($prestasi->id)->exists(),
            403,
            'Prestasi ini berada di luar jenjang yang Anda tangani.'
        );
    }

    private function dataForm(Request $request, ?PrestasiSantri $prestasi): array
    {
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);
        $tahunIni = (int) now()->year;

        $daftarSantri = $this->santriJenjang($request)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'nomor_induk', 'kelas']);

        $tahunPilihan = range($tahunIni + 1, $tahunIni - 8);

        return [
            'guru' => $guru,
            'jenjangSlug' => $slug,
            'jenjangInfo' => $this->jenjangInfo($request),
            'item' => $prestasi,
            'daftarSantri' => $daftarSantri,
            'daftarTingkat' => PrestasiAdminController::TINGKAT,
            'tahunPilihan' => $tahunPilihan,
            'tahunIni' => $tahunIni,
        ];
    }

    private function validasi(Request $request): array
    {
        $tahunIni = (int) now()->year;

        $request->merge([
            'judul' => trim((string) $request->input('judul')),
            'kategori' => trim((string) $request->input('kategori')),
            'label' => trim((string) $request->input('label')),
            'wilayah' => trim((string) $request->input('wilayah')),
        ]);

        $data = $request->validate([
            'santri_id' => ['required', 'integer'],
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string', 'max:100'],
            'tingkat' => ['required', Rule::in(PrestasiAdminController::TINGKAT)],
            'wilayah' => ['nullable', 'string', 'max:150'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:'.($tahunIni + 1)],
            'peringkat' => ['nullable', 'integer', 'min:0', 'max:100'],
            'label' => ['nullable', 'string', 'max:40'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ], [
            'santri_id.required' => 'Pilih santri yang berprestasi.',
            'judul.required' => 'Nama lomba/capaian wajib diisi.',
            'kategori.required' => 'Bidang lomba wajib diisi.',
            'tingkat.required' => 'Pilih tingkat lomba.',
            'tingkat.in' => 'Tingkat lomba tidak dikenali.',
            'tahun.min' => 'Tahun tidak valid.',
            'tahun.max' => 'Tahun tidak valid.',
        ]);

        $ada = $this->santriJenjang($request)->whereKey((int) $data['santri_id'])->exists();
        abort_unless($ada, 403, 'Santri ini berada di luar jenjang Anda.');

        return $data;
    }
}
