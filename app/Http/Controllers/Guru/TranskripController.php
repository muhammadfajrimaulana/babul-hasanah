<?php

namespace App\Http\Controllers\Guru;

use App\Models\DokumenNilai;
use App\Models\NilaiSantri;
use App\Models\Santri;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\RaporNilai;
use App\Support\Unggah;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TranskripController extends BaseGuruController
{
    public function index(Request $request)
    {
        $this->modul($request, 'guru.transkrip');

        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);
        $user = $request->user();

        if (! Akademik::siap()) {
            return view('dashboard.guru.belum-siap', [
                'judul' => 'Transkrip Nilai',
                'keterangan' => 'Tabel mata_pelajaran dan nilai_santri belum tersedia. Jalankan migrasi terlebih dahulu.',
            ]);
        }

        $filter = $this->filter($request);
        $daftarKelas = Akademik::daftarKelas($user, $slug);

        if ($filter['kelas'] !== '' && ! $daftarKelas->contains($filter['kelas'])) {
            $filter['kelas'] = '';
        }

        $santris = Akademik::santriQuery($user, $slug)
            ->when($filter['kelas'] !== '', fn ($q) => $q->where('kelas', $filter['kelas']))
            ->orderBy('nama_lengkap')
            ->paginate(12)
            ->withQueryString();

        $dokumen = collect();

        if (DokumenNilai::siap() && $santris->count() > 0) {
            $dokumen = DokumenNilai::query()
                ->with('pengunggah')
                ->whereIn('santri_id', $santris->getCollection()->pluck('id'))
                ->where('tahun_ajaran', $filter['tahun'])
                ->where('semester', $filter['semester'])
                ->orderByDesc('updated_at')
                ->get()
                ->unique('santri_id')
                ->keyBy('santri_id');
        }

        return view('dashboard.guru.transkrip.index', [
            'guru' => $guru,
            'jenjangSlug' => $slug,
            'jenjangInfo' => $this->jenjangInfo($request),
            'filter' => $filter,
            'daftarKelas' => $daftarKelas,
            'santris' => $santris,
            'dokumen' => $dokumen,
            'tahunPilihan' => Akademik::tahunAjaranPilihan(),
            'batasUnggah' => Unggah::labelBatas(RaporNilai::MAKS_KB),
        ]);
    }

    public function unggah(Request $request)
    {
        $this->modul($request, 'guru.transkrip');
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);
        $user = $request->user();

        if (! Akademik::siap() || ! RaporNilai::siap()) {
            return back()->with('error', 'Tabel dokumen nilai belum tersedia. Jalankan migrasi terlebih dahulu.');
        }

        $data = $request->validate([
            'santri_id' => ['required', 'integer'],
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
            'judul' => ['nullable', 'string', 'max:150'],
            'file' => ['required', 'file', 'mimes:pdf', 'max:'.RaporNilai::MAKS_KB],
        ], [
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2025/2026.',
            'file.mimes' => 'Berkas rapor harus berupa PDF.',
            'file.max' => 'Ukuran berkas maksimal '.$this->batasUnggahLabel().'.',
        ]);

        $santri = Akademik::santriQuery($user, $slug)->find((int) $data['santri_id']);

        abort_unless($santri, 403, 'Santri ini berada di luar jenjang Anda.');

        try {
            $dokumen = RaporNilai::simpan(
                $santri,
                $request->file('file'),
                $data['tahun_ajaran'],
                $data['semester'],
                $user,
                $data['judul'] ?? null
            );
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal menyimpan rapor PDF. Silakan coba lagi.');
        }

        CatatanAktivitas::catat('rapor_nilai_diunggah', $dokumen, [
            'guru_id' => $guru->id,
            'santri_id' => $santri->id,
            'tahun_ajaran' => $data['tahun_ajaran'],
            'semester' => $data['semester'],
            'judul' => $dokumen->judul,
        ]);

        $params = array_filter([
            'kelas' => trim((string) $request->input('kelas', '')),
            'tahun_ajaran' => $data['tahun_ajaran'],
            'semester' => $data['semester'],
        ], fn ($value) => $value !== '');

        return redirect()
            ->route('guru.transkrip.index', $params)
            ->with('success', 'Rapor PDF '.$santri->nama_lengkap.' berhasil diunggah dan diterbitkan.');
    }

    public function cetak(Request $request, Santri $santri)
    {
        $this->modul($request, 'guru.transkrip');
        $guru = $this->guruAktif($request);

        if (! Akademik::siap()) {
            return view('dashboard.guru.belum-siap', [
                'judul' => 'Transkrip Nilai',
                'keterangan' => 'Tabel mata_pelajaran dan nilai_santri belum tersedia. Jalankan migrasi terlebih dahulu.',
            ]);
        }

        abort_unless(
            Akses::cocokJenjang($request->user(), $santri->jenjang_pendidikan),
            403,
            'Data santri ini berada di luar jenjang yang Anda tangani.'
        );

        $filter = $this->filterUntukSantri($request, $santri);

        return view('dashboard.guru.transkrip.cetak', [
            'santri' => $santri,
            'filter' => $filter,
            'baris' => $this->barisNilai($santri, $filter),
            'ringkasan' => $this->ringkasan($santri, $filter),
            'guru' => $guru,
        ]);
    }

    private function filter(Request $request): array
    {
        $tahunPilihan = Akademik::tahunAjaranPilihan();
        $tahun = trim((string) $request->input('tahun_ajaran', ''));

        if ($tahun === '' || ! in_array($tahun, $tahunPilihan, true)) {
            $tahun = Akademik::tahunAjaranAktif();
        }

        $semester = strtolower(trim((string) $request->input('semester', '')));

        if (! array_key_exists($semester, Akademik::SEMESTER)) {
            $semester = Akademik::semesterSekarang();
        }

        return [
            'kelas' => trim((string) $request->input('kelas', '')),
            'tahun' => $tahun,
            'semester' => $semester,
            'tahun_pilihan' => $tahunPilihan,
        ];
    }

    private function filterUntukSantri(Request $request, Santri $santri): array
    {
        $tahun = trim((string) $request->input('tahun_ajaran', ''));
        $semester = strtolower(trim((string) $request->input('semester', '')));

        if ($tahun === '' || ! array_key_exists($semester, Akademik::SEMESTER)) {
            $terakhir = NilaiSantri::query()
                ->where('santri_id', $santri->id)
                ->where('status', 'published')
                ->orderByDesc('tahun_ajaran')
                ->orderByDesc('semester')
                ->first();

            $tahun = $tahun ?: ($terakhir?->tahun_ajaran ?? Akademik::tahunAjaranAktif());
            $semester = array_key_exists($semester, Akademik::SEMESTER)
                ? $semester
                : ($terakhir?->semester ?? Akademik::semesterSekarang());
        }

        if (! array_key_exists($semester, Akademik::SEMESTER)) {
            $semester = Akademik::semesterSekarang();
        }

        $tahun = $tahun ?: Akademik::tahunAjaranAktif();

        return [
            'kelas' => (string) $santri->kelas,
            'tahun' => $tahun,
            'semester' => $semester,
        ];
    }

    /** Hanya nilai berstatus terbit yang boleh tampil di transkrip cetak. */
    private function barisNilai(Santri $santri, array $filter): array
    {
        $semua = NilaiSantri::query()
            ->with('mataPelajaran.guru')
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran', $filter['tahun'])
            ->where('semester', $filter['semester'])
            ->where('status', 'published')
            ->get()
            ->groupBy('mata_pelajaran_id');

        return $semua->map(function ($grup) {
            $ambil = fn (string $kategori) => $grup->firstWhere('kategori', $kategori)?->nilai;
            $rata = round((float) $grup->avg('nilai'), 2);
            $catatan = $grup->first(fn ($n) => filled($n->catatan))?->catatan;

            return [
                'mapel' => $grup->first()->mataPelajaran,
                'tugas' => $ambil('tugas'),
                'uts' => $ambil('uts'),
                'uas' => $ambil('uas'),
                'hafalan' => $ambil('hafalan'),
                'akhir' => $rata,
                'predikat' => Akademik::predikat($rata),
                'catatan' => $catatan,
            ];
        })->sortBy(fn ($r) => $r['mapel']?->nama)->values()->all();
    }

    private function ringkasan(Santri $santri, array $filter): array
    {
        $nilai = NilaiSantri::query()
            ->with('mataPelajaran')
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran', $filter['tahun'])
            ->where('semester', $filter['semester'])
            ->where('status', 'published')
            ->get();

        $rata = $nilai->avg('nilai');

        return [
            'rata' => $rata !== null ? round((float) $rata, 2) : null,
            'predikat' => Akademik::predikat($rata),
            'mapel' => $nilai->pluck('mata_pelajaran_id')->unique()->count(),
            'kkm' => $nilai->filter(
                fn ($n) => (float) $n->nilai >= (float) ($n->mataPelajaran?->kkm ?? 70)
            )->count(),
        ];
    }

    private function batasUnggahLabel(): string
    {
        return Unggah::labelBatas(RaporNilai::MAKS_KB);
    }
}
