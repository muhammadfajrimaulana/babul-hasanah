<?php

namespace App\Http\Controllers\Guru;

use App\Models\Alumni;
use App\Models\NilaiSantri;
use App\Support\Akademik;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Daftar dan detail alumni yang dibatasi sesuai jenjang guru (hanya baca).
 */
class AlumniController extends BaseGuruController
{
    public function index(Request $request)
    {
        $this->modul($request, 'guru.alumni');

        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! $this->alumniSiap()) {
            return view('dashboard.guru.belum-siap', [
                'judul' => 'Data Alumni',
                'keterangan' => 'Tabel alumni belum tersedia. Jalankan migrasi terlebih dahulu.',
            ]);
        }

        $base = $this->alumniQuery($request);

        $q = mb_substr(trim((string) $request->input('q', '')), 0, 100);
        $tahun = trim((string) $request->input('tahun_lulus', ''));
        if ($tahun !== '' && ! ctype_digit($tahun)) {
            $tahun = '';
        }

        $kegiatan = trim((string) $request->input('kegiatan', ''));
        if ($kegiatan !== '' && ! in_array($kegiatan, Alumni::KEGIATAN, true)) {
            $kegiatan = '';
        }

        $daftarAlumni = (clone $base)
            ->with('santri')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nama', 'like', '%'.$q.'%')
                        ->orWhere('nisn', 'like', '%'.$q.'%')
                        ->orWhere('instansi', 'like', '%'.$q.'%')
                        ->orWhere('pekerjaan', 'like', '%'.$q.'%');
                });
            })
            ->when($tahun !== '', fn ($query) => $query->where('tahun_lulus', $tahun))
            ->when($kegiatan !== '', fn ($query) => $query->where('kegiatan', $kegiatan))
            ->orderByDesc('tahun_lulus')
            ->orderBy('nama')
            ->paginate(12)
            ->withQueryString();

        $tahunPilihan = (clone $base)
            ->whereNotNull('tahun_lulus')
            ->where('tahun_lulus', '!=', '')
            ->distinct()
            ->orderByDesc('tahun_lulus')
            ->pluck('tahun_lulus')
            ->values();

        $tahunIni = (string) now()->year;

        $stats = [
            'total' => (clone $base)->count(),
            'tahun_ini' => (clone $base)->where('tahun_lulus', $tahunIni)->count(),
            'kuliah' => (clone $base)->where('kegiatan', 'Kuliah')->count(),
            'bekerja' => (clone $base)->whereIn('kegiatan', ['Bekerja', 'Wirausaha'])->count(),
        ];

        return view('dashboard.guru.alumni.index', [
            'guru' => $guru,
            'jenjangSlug' => $slug,
            'jenjangInfo' => $this->jenjangInfo($request),
            'daftarAlumni' => $daftarAlumni,
            'filter' => [
                'q' => $q,
                'tahun_lulus' => $tahun,
                'kegiatan' => $kegiatan,
            ],
            'tahunPilihan' => $tahunPilihan,
            'daftarKegiatan' => Alumni::KEGIATAN,
            'stats' => $stats,
        ]);
    }

    public function show(Request $request, Alumni $alumni)
    {
        $this->modul($request, 'guru.alumni');

        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! $this->alumniSiap()) {
            return redirect()->route('guru.alumni.index')
                ->with('error', 'Tabel alumni belum tersedia.');
        }

        abort_unless(
            $this->alumniQuery($request)->whereKey($alumni->id)->exists(),
            403,
            'Data alumni ini berada di luar jenjang yang Anda tangani.'
        );

        $alumni->load(['santri.kelasModel', 'santri.riwayatKelas', 'tracer']);

        $santri = $alumni->santri;

        $nilaiAkhir = collect();
        if ($santri && Akademik::siap()) {
            $nilaiAkhir = NilaiSantri::query()
                ->with('mataPelajaran')
                ->where('santri_id', $santri->id)
                ->where('status', 'published')
                ->get()
                ->groupBy('mata_pelajaran_id')
                ->map(function ($baris) {
                    return [
                        'mapel' => $baris->first()->mataPelajaran?->nama ?? 'Mata Pelajaran',
                        'rata' => round((float) $baris->avg('nilai'), 1),
                        'jumlah' => $baris->count(),
                    ];
                })
                ->sortByDesc('rata')
                ->values();
        }

        $riwayatKelas = $santri?->riwayatKelas?->sortByDesc('created_at')->values() ?? collect();

        return view('dashboard.guru.alumni.show', [
            'guru' => $guru,
            'jenjangSlug' => $slug,
            'jenjangInfo' => $this->jenjangInfo($request),
            'alumni' => $alumni,
            'santri' => $santri,
            'nilaiAkhir' => $nilaiAkhir,
            'riwayatKelas' => $riwayatKelas,
        ]);
    }

    private function alumniSiap(): bool
    {
        try {
            return Schema::hasTable('alumni');
        } catch (\Throwable $e) {
            return false;
        }
    }
}
