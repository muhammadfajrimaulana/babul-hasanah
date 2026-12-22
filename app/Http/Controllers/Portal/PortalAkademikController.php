<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\DokumenNilai;
use App\Models\DokumenSantri;
use App\Models\JadwalPelajaran;
use App\Models\Kurikulum;
use App\Models\NilaiSantri;
use App\Models\NilaiTugasSantri;
use App\Models\Pelanggaran;
use App\Models\PrestasiSantri;
use App\Models\RaporSantri;
use App\Models\Santri;
use App\Models\TugasAkademik;
use App\Support\Akademik;
use App\Support\Jenjang;
use App\Support\Rapor;
use App\Support\TugasHarian;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PortalAkademikController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $anakList = $user->anakQuery()->orderBy('nama_lengkap')->get();
        $anak = $this->pilihAnak($request, $anakList);

        if (! Akademik::siap()) {
            return view('portal.akademik.index', [
                'anakList' => $anakList,
                'anak' => $anak,
                'filter' => null,
                'opsi' => collect(),
                'data' => null,
                'dokumen' => collect(),
                'jadwal' => collect(),
                'kurikulum' => null,
                'rapor' => null,
                'tugasHarian' => collect(),
                'tugasBelum' => collect(),
                'tugasSelesai' => collect(),
                'tugasMingguan' => collect(),
                'prestasiSantri' => collect(),
                'dokumenSantri' => collect(),
                'pelanggaran' => collect(),
                'transkripSemua' => collect(),
                'siap' => false,
            ]);
        }

        $filter = $this->filter($request, $anak);
        $data = $anak ? $this->data($anak, $filter) : null;
        $tugasMingguan = $anak ? $this->tugasMingguan($anak, $filter) : collect();

        $tugasBelum = $anak
            ? TugasHarian::untukSantri($anak->id)
                ->where(function ($query) {
                    $query->where('label', '!=', TugasHarian::SELESAI)
                        ->orWhereNull('label');
                })
                ->orderBy('created_at')
                ->get()
            : collect();

        $tugasSelesai = $anak
            ? TugasHarian::untukSantri($anak->id)
                ->where('label', TugasHarian::SELESAI)
                ->latest('updated_at')
                ->get()
            : collect();

        $tugasHarian = $tugasBelum->concat($tugasSelesai);

        $prestasiSantri = $anak
            ? PrestasiSantri::query()
                ->where('santri_id', $anak->id)
                ->orderByDesc('tahun')
                ->orderByDesc('id')
                ->take(12)
                ->get()
            : collect();

        $dokumenSantri = $anak
            ? DokumenSantri::query()
                ->where('santri_id', $anak->id)
                ->where('status', 'published')
                ->orderBy('jenis')
                ->get()
                ->keyBy('jenis')
            : collect();

        $pelanggaran = $anak
            ? Pelanggaran::query()
                ->where('santri_id', $anak->id)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get()
            : collect();

        $dokumenPeriode = $anak ? $this->dokumen($anak, $filter) : collect();
        $idDokumenPeriode = $dokumenPeriode->pluck('id')->all();

        // Transkrip periode terpilih sudah tampil sebagai Rapor PDF di atas,
        // jadi daftar arsip hanya menampilkan periode lainnya.
        $transkripSemua = $anak && $this->dokumenSiap()
            ? DokumenNilai::query()
                ->where('santri_id', $anak->id)
                ->where('status', 'published')
                ->whereNotIn('id', $idDokumenPeriode)
                ->orderByDesc('tahun_ajaran')
                ->orderByDesc('semester')
                ->get()
            : collect();

        return view('portal.akademik.index', [
            'anakList' => $anakList,
            'anak' => $anak,
            'filter' => $filter,
            'opsi' => $anak ? $this->opsi($anak) : collect(),
            'data' => $data,
            'dokumen' => $dokumenPeriode,
            'jadwal' => $anak ? $this->jadwal($anak, $filter) : collect(),
            'kurikulum' => $anak ? $this->kurikulum($anak, $filter) : null,
            'rapor' => $anak ? Rapor::untukPortal($anak, $filter['tahun'], $filter['semester']) : null,
            'tugasHarian' => $tugasHarian,
            'tugasBelum' => $tugasBelum,
            'tugasSelesai' => $tugasSelesai,
            'tugasMingguan' => $tugasMingguan,
            'prestasiSantri' => $prestasiSantri,
            'dokumenSantri' => $dokumenSantri,
            'pelanggaran' => $pelanggaran,
            'transkripSemua' => $transkripSemua,
            'siap' => true,
        ]);
    }

    public function cetak(Request $request)
    {
        $user = $request->user();
        $anakList = $user->anakQuery()->orderBy('nama_lengkap')->get();
        $anak = $this->pilihAnak($request, $anakList);

        abort_unless($anak, 404, 'Pilih anak terlebih dahulu.');
        abort_unless(Akademik::siap(), 404, 'Modul nilai belum tersedia.');

        $filter = $this->filter($request, $anak);

        return view('portal.akademik.cetak', [
            'anak' => $anak,
            'filter' => $filter,
            'data' => $this->data($anak, $filter),
        ]);
    }

    /** Unduh rincian nilai terbit milik anak dalam format CSV. */
    public function unduhNilai(Request $request)
    {
        $user = $request->user();
        $anakList = $user->anakQuery()->orderBy('nama_lengkap')->get();
        $anak = $this->pilihAnak($request, $anakList);

        abort_unless($anak, 404, 'Pilih anak terlebih dahulu.');
        abort_unless(Akademik::siap(), 404, 'Modul nilai belum tersedia.');

        $filter = $this->filter($request, $anak);
        $data = $this->data($anak, $filter);

        abort_if($data['mapel']->isEmpty(), 404, 'Belum ada nilai terbit untuk diunduh.');

        $angka = static function ($nilai): string {
            if ($nilai === null || $nilai === '') {
                return '';
            }

            return rtrim(rtrim(number_format((float) $nilai, 2, ',', ''), '0'), ',');
        };

        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, [
            'nama_santri', 'nomor_induk', 'jenjang', 'kelas', 'tahun_ajaran', 'semester',
            'mata_pelajaran', 'tugas', 'uts', 'uas', 'hafalan', 'nilai_akhir',
            'predikat', 'kkm', 'tuntas', 'catatan',
        ], ';');

        foreach ($data['mapel'] as $row) {
            fputcsv($handle, [
                $anak->nama_lengkap,
                $anak->nomor_induk,
                $anak->jenjang_pendidikan,
                $anak->kelas,
                $filter['tahun'],
                Akademik::labelSemester($filter['semester']),
                $row['mapel']?->nama ?? '-',
                $angka($row['tugas']),
                $angka($row['uts']),
                $angka($row['uas']),
                $angka($row['hafalan']),
                $angka($row['akhir']),
                $row['predikat'],
                $angka($row['mapel']?->kkm),
                $row['tuntas'] ? 'Ya' : 'Tidak',
                $row['catatan'] ?? '',
            ], ';');
        }

        rewind($handle);
        $isi = stream_get_contents($handle);
        fclose($handle);

        $namaFile = 'nilai-'.($anak->nomor_induk ?: $anak->id).'-'
            .str_replace('/', '-', $filter['tahun']).'-'.$filter['semester'].'.csv';
        $namaFile = preg_replace('/[^A-Za-z0-9._-]+/', '-', $namaFile) ?: 'nilai-santri.csv';

        return response("\xEF\xBB\xBF".$isi, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$namaFile.'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /* ============================================================= Helper */

    /**
     * Jadwal anak pada jenjang & periode terpilih. Jika kelas anak belum
     * tersedia di jadwal, tampilkan seluruh jadwal jenjang tersebut.
     */
    private function jadwal(Santri $anak, array $filter): Collection
    {
        if (! $this->tabelAda('jadwal_pelajaran')) {
            return collect();
        }

        $jenjang = Jenjang::normalisasi($anak->jenjang_pendidikan);

        $semua = JadwalPelajaran::query()
            ->with(['mataPelajaran', 'guru'])
            ->where('jenjang', $jenjang)
            ->where('tahun_ajaran', $filter['tahun'])
            ->where('semester', $filter['semester'])
            ->get();

        $kelasAnak = trim((string) $anak->kelas);
        $sesuaiKelas = $kelasAnak === ''
            ? $semua
            : $semua->filter(fn ($row) => strcasecmp((string) $row->kelas, $kelasAnak) === 0);

        return ($sesuaiKelas->isNotEmpty() ? $sesuaiKelas : $semua)
            ->sortBy(fn ($row) => [
                array_search($row->hari, JadwalPelajaran::HARI, true) ?: 99,
                (string) $row->jam_mulai,
            ])
            ->values();
    }

    /** Kurikulum published untuk jenjang & periode anak. */
    private function kurikulum(Santri $anak, array $filter): ?Kurikulum
    {
        if (! $this->tabelAda('kurikulum')) {
            return null;
        }

        return Kurikulum::query()
            ->with('item.mataPelajaran')
            ->where('status', 'published')
            ->where('jenjang', Jenjang::normalisasi($anak->jenjang_pendidikan))
            ->where('tahun_ajaran', $filter['tahun'])
            ->where('semester', $filter['semester'])
            ->first();
    }

    private function tabelAda(string $nama): bool
    {
        try {
            return Schema::hasTable($nama);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function pilihAnak(Request $request, Collection $anakList): ?Santri
    {
        if ($anakList->isEmpty()) {
            return null;
        }

        $id = (int) $request->input('anak');

        if ($id === 0) {
            return $anakList->first();
        }

        $anak = $anakList->firstWhere('id', $id);

        // Jangan pernah mengandalkan dropdown saja: kepemilikan anak dicek
        // di server pada setiap request.
        abort_unless($anak, 403, 'Data anak ini bukan milik akun Anda.');
        Gate::authorize('portal.lihatAnak', $anak);

        return $anak;
    }

    /**
     * @return array{tahun:string,semester:string}
     */
    private function filter(Request $request, ?Santri $anak): array
    {
        $tahun = trim((string) $request->input('tahun_ajaran'));
        $semester = strtolower((string) $request->input('semester'));

        if ($anak && $tahun === '') {
            $terakhir = $this->periodeTerakhir($anak);

            $tahun = $terakhir?->tahun_ajaran ?? Akademik::tahunAjaranSekarang();
        }

        if ($anak && ! array_key_exists($semester, Akademik::SEMESTER)) {
            $terakhir = $this->periodeTerakhir($anak, $tahun);

            $semester = $terakhir?->semester ?? Akademik::semesterSekarang();
        }

        return [
            'tahun' => $tahun ?: Akademik::tahunAjaranSekarang(),
            'semester' => array_key_exists($semester, Akademik::SEMESTER)
                ? $semester
                : Akademik::semesterSekarang(),
        ];
    }

    /** Pilihan tahun/semester yang benar-benar punya nilai atau rapor terbit. */
    private function opsi(Santri $anak): Collection
    {
        $nilai = NilaiSantri::query()
            ->where('santri_id', $anak->id)
            ->where('status', 'published')
            ->select('tahun_ajaran', 'semester')
            ->distinct()
            ->get();

        $dokumen = $this->dokumenSiap()
            ? DokumenNilai::query()
                ->where('santri_id', $anak->id)
                ->where('status', 'published')
                ->select('tahun_ajaran', 'semester')
                ->distinct()
                ->get()
            : collect();

        // Catatan admin jenjang juga menjadi penanda periode yang bisa dipilih.
        $rapor = Rapor::siap()
            ? RaporSantri::query()
                ->where('santri_id', $anak->id)
                ->where('status', 'published')
                ->whereNotNull('catatan_wali_kelas')
                ->select('tahun_ajaran', 'semester')
                ->distinct()
                ->get()
            : collect();

        // Kurikulum terbit juga menjadi pilihan periode walau anak belum
        // memiliki nilai/rapor pada periode tersebut.
        $kurikulum = $this->tabelAda('kurikulum')
            ? Kurikulum::query()
                ->where('status', 'published')
                ->where('jenjang', Jenjang::normalisasi($anak->jenjang_pendidikan))
                ->select('tahun_ajaran', 'semester')
                ->distinct()
                ->get()
            : collect();

        return $nilai
            ->concat($dokumen)
            ->concat($rapor)
            ->concat($kurikulum)
            ->unique(fn ($baris) => $baris->tahun_ajaran.'|'.$baris->semester)
            ->sortByDesc(fn ($baris) => $baris->tahun_ajaran.'|'.$baris->semester)
            ->values();
    }

    /**
     * Periode terbaru yang punya nilai, rapor PDF, atau kurikulum terbit.
     * Dipakai agar halaman tetap membuka periode yang benar meskipun
     * santri hanya punya rapor PDF/kurikulum tanpa nilai angka.
     */
    private function periodeTerakhir(Santri $anak, ?string $tahun = null): ?object
    {
        $santriId = (int) $anak->id;

        $nilai = NilaiSantri::query()
            ->where('santri_id', $santriId)
            ->where('status', 'published')
            ->when($tahun, fn ($q) => $q->where('tahun_ajaran', $tahun))
            ->orderByDesc('tahun_ajaran')
            ->orderByDesc('semester')
            ->first();

        $dokumen = $this->dokumenSiap()
            ? DokumenNilai::query()
                ->where('santri_id', $santriId)
                ->where('status', 'published')
                ->when($tahun, fn ($q) => $q->where('tahun_ajaran', $tahun))
                ->orderByDesc('tahun_ajaran')
                ->orderByDesc('semester')
                ->first()
            : null;

        $rapor = Rapor::siap()
            ? RaporSantri::query()
                ->where('santri_id', $santriId)
                ->where('status', 'published')
                ->whereNotNull('catatan_wali_kelas')
                ->when($tahun, fn ($q) => $q->where('tahun_ajaran', $tahun))
                ->orderByDesc('tahun_ajaran')
                ->orderByDesc('semester')
                ->first()
            : null;

        $kurikulum = $this->tabelAda('kurikulum')
            ? Kurikulum::query()
                ->where('status', 'published')
                ->where('jenjang', Jenjang::normalisasi($anak->jenjang_pendidikan))
                ->when($tahun, fn ($q) => $q->where('tahun_ajaran', $tahun))
                ->orderByDesc('tahun_ajaran')
                ->orderByDesc('semester')
                ->first()
            : null;

        return collect([$nilai, $dokumen, $rapor, $kurikulum])
            ->filter()
            ->sortByDesc(fn ($baris) => $baris->tahun_ajaran.'|'.$baris->semester)
            ->first();
    }

    /** Rapor PDF terbit untuk satu anak pada periode terpilih. */
    private function dokumen(Santri $anak, array $filter): Collection
    {
        if (! $this->dokumenSiap()) {
            return collect();
        }

        return DokumenNilai::query()
            ->with('pengunggah')
            ->where('santri_id', $anak->id)
            ->where('status', 'published')
            ->where('tahun_ajaran', $filter['tahun'])
            ->where('semester', $filter['semester'])
            ->orderByDesc('created_at')
            ->get();
    }

    private function dokumenSiap(): bool
    {
        return Akademik::siap() && DokumenNilai::siap();
    }

    /** Pastikan dokumen benar-benar milik anak dari akun wali ini. */
    private function pastikanMilik(Request $request, DokumenNilai $dokumen): void
    {
        $milik = $request->user()
            ->anakQuery()
            ->whereKey($dokumen->santri_id)
            ->exists();

        abort_unless($milik, 403, 'Dokumen ini bukan milik akun Anda.');
        Gate::authorize('portal.lihatDokumen', $dokumen);

        abort_unless(
            filled($dokumen->file_path) && Storage::disk('public')->exists($dokumen->file_path),
            404,
            'Berkas PDF tidak ditemukan.'
        );
    }

    /** Tampilkan PDF langsung di browser (untuk pratinjau/iframe). */
    public function dokumenLihat(Request $request, DokumenNilai $dokumen)
    {
        $this->pastikanMilik($request, $dokumen);

        return response()->file(
            Storage::disk('public')->path($dokumen->file_path),
            ['Content-Type' => 'application/pdf']
        );
    }

    /** Unduh PDF rapor ke perangkat wali. */
    public function dokumenUnduh(Request $request, DokumenNilai $dokumen)
    {
        $this->pastikanMilik($request, $dokumen);

        return Storage::disk('public')->download(
            $dokumen->file_path,
            $dokumen->file_name ?: 'rapor-'.$dokumen->tahun_ajaran.'.pdf'
        );
    }

    /**
     * Pastikan dokumen kurikulum sudah terbit, sesuai jenjang salah satu anak
     * milik wali, dan berkas PDF-nya masih tersedia.
     */
    private function pastikanKurikulumMilik(Request $request, Kurikulum $kurikulum): void
    {
        abort_unless($kurikulum->status === 'published', 404, 'Kurikulum belum diterbitkan.');

        $jenjangAnak = $request->user()
            ->anakQuery()
            ->pluck('jenjang_pendidikan')
            ->map(fn ($jenjang) => Jenjang::normalisasi((string) $jenjang))
            ->filter()
            ->unique()
            ->all();

        abort_unless(
            in_array($kurikulum->jenjang, $jenjangAnak, true),
            403,
            'Kurikulum ini bukan untuk jenjang anak Anda.'
        );

        abort_unless(
            filled($kurikulum->berkas_path) && Storage::disk('public')->exists($kurikulum->berkas_path),
            404,
            'Berkas kurikulum tidak ditemukan.'
        );
    }

    /** Tampilkan PDF kurikulum langsung di browser (pratinjau). */
    public function kurikulumBerkasLihat(Request $request, Kurikulum $kurikulum)
    {
        $this->pastikanKurikulumMilik($request, $kurikulum);

        return response()->file(
            Storage::disk('public')->path($kurikulum->berkas_path),
            ['Content-Type' => 'application/pdf']
        );
    }

    /** Unduh PDF kurikulum ke perangkat wali. */
    public function kurikulumBerkasUnduh(Request $request, Kurikulum $kurikulum)
    {
        $this->pastikanKurikulumMilik($request, $kurikulum);

        return Storage::disk('public')->download(
            $kurikulum->berkas_path,
            $kurikulum->berkas_nama ?: 'kurikulum-'.$kurikulum->id.'.pdf'
        );
    }

    /**
     * Rincian nilai tugas mingguan yang sudah diterbitkan untuk satu anak,
     * dikelompokkan per mata pelajaran beserta rata-rata nilainya.
     */
    private function tugasMingguan(Santri $anak, array $filter): Collection
    {
        if (! NilaiTugasSantri::siap() || ! TugasAkademik::siap()) {
            return collect();
        }

        $rows = NilaiTugasSantri::query()
            ->with(['tugas', 'mataPelajaran'])
            ->where('santri_id', $anak->id)
            ->where('status', 'published')
            ->where('tahun_ajaran', $filter['tahun'])
            ->where('semester', $filter['semester'])
            ->get();

        return $rows
            ->filter(fn ($row) => $row->tugas !== null)
            ->groupBy(fn ($row) => $row->mata_pelajaran_id ?: 'lain')
            ->map(function ($grup) {
                $items = $grup
                    ->sortBy(fn ($row) => [(string) ($row->tugas?->nama ?? ''), (int) $row->tugas_id])
                    ->map(function ($row) {
                        $nilai = round((float) $row->nilai, 2);

                        return [
                            'tugas_id' => (int) $row->tugas_id,
                            'nama' => (string) ($row->tugas?->nama ?? 'Tugas'),
                            'nilai' => $nilai,
                            'nilai_label' => Akademik::formatNilai($nilai),
                            'keterangan' => Akademik::keteranganNilai($nilai),
                            'published_at' => $row->published_at,
                        ];
                    })
                    ->values();

                $rata = $items->isNotEmpty() ? round((float) $items->avg('nilai'), 2) : null;
                $mapel = $grup->first()->mataPelajaran;

                return [
                    'mapel' => $mapel,
                    'nama_mapel' => (string) ($mapel?->nama ?? 'Mata pelajaran'),
                    'rata' => $rata,
                    'rata_label' => $rata !== null ? Akademik::formatNilai($rata) : '-',
                    'predikat' => $rata !== null ? Akademik::predikat($rata) : '-',
                    'items' => $items,
                ];
            })
            ->sortBy('nama_mapel')
            ->values();
    }

    /**
     * Susun nilai per mata pelajaran untuk satu anak.
     *
     * @return array<string, mixed>
     */
    private function data(Santri $anak, array $filter): array
    {
        $rows = NilaiSantri::query()
            ->with('mataPelajaran.guru')
            ->where('santri_id', $anak->id)
            ->where('status', 'published')
            ->where('tahun_ajaran', $filter['tahun'])
            ->where('semester', $filter['semester'])
            ->get();

        $mapel = $rows->groupBy('mata_pelajaran_id')->map(function ($grup) {
            $ambil = fn (string $kategori) => $grup->firstWhere('kategori', $kategori)?->nilai;
            $angka = $grup->pluck('nilai')->map(fn ($n) => (float) $n);
            $akhir = round((float) $angka->avg(), 2);
            $kkm = (float) ($grup->first()->mataPelajaran?->kkm ?? 70);

            return [
                'mapel' => $grup->first()->mataPelajaran,
                'tugas' => $ambil('tugas'),
                'uts' => $ambil('uts'),
                'uas' => $ambil('uas'),
                'hafalan' => $ambil('hafalan'),
                'akhir' => $akhir,
                'predikat' => Akademik::predikat($akhir),
                'tuntas' => $akhir >= $kkm,
                'catatan' => $grup->first(fn ($n) => filled($n->catatan))?->catatan,
            ];
        })->sortBy(fn ($r) => $r['mapel']?->nama)->values();

        $rata = $mapel->avg('akhir');
        $terakhir = $rows->max('published_at');
        $catatan = $mapel->first(fn ($r) => filled($r['catatan']));

        return [
            'mapel' => $mapel,
            'rata' => $rata,
            'predikat' => Akademik::predikat($rata),
            'jumlah' => $mapel->count(),
            'tuntas' => $mapel->where('tuntas', true)->count(),
            'catatan' => $catatan['catatan'] ?? null,
            'terakhir' => $terakhir,
            'baru' => $terakhir && $terakhir->gte(now()->subDays(14)),
        ];
    }
}
