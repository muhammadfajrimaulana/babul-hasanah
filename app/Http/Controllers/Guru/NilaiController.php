<?php

namespace App\Http\Controllers\Guru;

use App\Models\MataPelajaran;
use App\Models\NilaiSantri;
use App\Models\Santri;
use App\Support\Akademik;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NilaiController extends BaseGuruController
{
    public function index(Request $request)
    {
        $this->modul($request, 'guru.nilai');

        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! Akademik::siap()) {
            return view('dashboard.guru.belum-siap', [
                'judul' => 'Nilai Santri',
                'keterangan' => 'Tabel mata_pelajaran dan nilai_santri belum tersedia. Jalankan migrasi terlebih dahulu.',
            ]);
        }

        $filter = $this->filter($request);

        $daftarMapel = $this->mapelQuery($request)->get();
        $daftarKelas = $this->kelasTersedia($request);

        if ($filter['kelas'] !== '' && ! $daftarKelas->contains($filter['kelas'])) {
            $filter['kelas'] = '';
        }

        if ($filter['mapel_id'] && ! $daftarMapel->contains('id', $filter['mapel_id'])) {
            $filter['mapel_id'] = null;
        }

        $mapelTerpilih = $filter['mapel_id']
            ? $daftarMapel->firstWhere('id', $filter['mapel_id'])
            : null;

        $santris = collect();
        $nilaiMap = collect();

        if ($mapelTerpilih) {
            $santris = $this->santriUntukKelas($request, $filter['kelas'])
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap', 'nomor_induk', 'kelas', 'jenjang_pendidikan']);

            if ($santris->isNotEmpty()) {
                $nilaiMap = NilaiSantri::query()
                    ->whereIn('santri_id', $santris->pluck('id'))
                    ->where('mata_pelajaran_id', $mapelTerpilih->id)
                    ->where('tahun_ajaran', $filter['tahun'])
                    ->where('semester', $filter['semester'])
                    ->whereIn('kategori', ['tugas', 'uts'])
                    ->get()
                    ->groupBy('santri_id')
                    ->map(fn (Collection $items) => [
                        'tugas' => $items->firstWhere('kategori', 'tugas'),
                        'uts' => $items->firstWhere('kategori', 'uts'),
                    ]);
            }
        }

        $riwayat = collect();

        if (! $mapelTerpilih) {
            $santriScope = $this->santriUntukKelas($request, $filter['kelas']);

            $riwayat = NilaiSantri::query()
                ->with(['santri', 'mataPelajaran'])
                ->whereIn('santri_id', (clone $santriScope)->select('id'))
                ->whereIn('mata_pelajaran_id', $daftarMapel->pluck('id'))
                ->where('tahun_ajaran', $filter['tahun'])
                ->where('semester', $filter['semester'])
                ->whereIn('kategori', ['tugas', 'uts'])
                ->orderByDesc('updated_at')
                ->paginate(15)
                ->withQueryString();
        }

        return view('dashboard.guru.nilai.index', [
            'guru' => $guru,
            'jenjangSlug' => $slug,
            'jenjangInfo' => $this->jenjangInfo($request),
            'filter' => $filter,
            'daftarMapel' => $daftarMapel,
            'daftarKelas' => $daftarKelas,
            'mapelTerpilih' => $mapelTerpilih,
            'santris' => $santris,
            'nilaiMap' => $nilaiMap,
            'riwayat' => $riwayat,
        ]);
    }

    public function simpan(Request $request)
    {
        $this->modul($request, 'guru.nilai');
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! Akademik::siap()) {
            return back()->with('error', 'Tabel akademik belum tersedia.');
        }

        $data = $request->validate([
            'santri_id' => ['required', 'integer'],
            'mata_pelajaran_id' => ['required', 'integer'],
            'kelas' => ['required', 'string', 'max:50'],
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
            'nilai_tugas' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'nilai_uts' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2025/2026.',
            'nilai_tugas.min' => 'Nilai tugas minimal 0.',
            'nilai_tugas.max' => 'Nilai tugas maksimal 100.',
            'nilai_uts.min' => 'Nilai UTS minimal 0.',
            'nilai_uts.max' => 'Nilai UTS maksimal 100.',
        ]);

        $kelas = $this->kelasTerotorisasi($request, $data['kelas']);
        $mapel = $this->mapelTerotorisasi($request, (int) $data['mata_pelajaran_id']);

        $santri = $this->santriUntukKelas($request, $kelas)
            ->whereKey((int) $data['santri_id'])
            ->first();

        abort_unless($santri, 403, 'Santri ini berada di luar kewenangan Anda.');

        $user = $request->user();
        $dilewati = 0;

        foreach (['tugas' => $data['nilai_tugas'] ?? null, 'uts' => $data['nilai_uts'] ?? null] as $kategori => $nilai) {
            $existing = NilaiSantri::query()
                ->where('santri_id', $santri->id)
                ->where('mata_pelajaran_id', $mapel->id)
                ->where('tahun_ajaran', $data['tahun_ajaran'])
                ->where('semester', $data['semester'])
                ->where('kategori', $kategori)
                ->first();

            if ($nilai === null || $nilai === '') {
                if ($existing && $existing->status !== 'published') {
                    $lama = $existing->only(['nilai', 'catatan', 'status']);
                    $existing->delete();
                    CatatanAktivitas::catat('nilai_santri_dihapus', $existing, $lama);
                }

                continue;
            }

            // Nilai yang sudah terbit dikunci; guru hanya dapat mengubah draft.
            if ($existing && $existing->status === 'published') {
                $dilewati++;
                continue;
            }

            $payload = [
                'santri_id' => $santri->id,
                'mata_pelajaran_id' => $mapel->id,
                'jenjang' => $slug,
                'kelas' => $kelas,
                'tahun_ajaran' => $data['tahun_ajaran'],
                'semester' => $data['semester'],
                'kategori' => $kategori,
                'nilai' => $nilai,
                'catatan' => $data['catatan'] ?? null,
                'status' => $existing?->status ?? 'draft',
                'created_by' => $existing?->created_by ?? $user->id,
                'diperbarui_oleh' => $user->id,
            ];

            if ($existing) {
                $lama = $existing->only(['nilai', 'catatan', 'status', 'kategori']);
                $existing->fill($payload);

                if ($existing->isDirty()) {
                    $existing->save();
                    CatatanAktivitas::catat('nilai_santri_diubah', $existing, $lama);
                }
            } else {
                $baru = NilaiSantri::create($payload);
                CatatanAktivitas::catat('nilai_santri_dibuat', $baru, $payload);
            }
        }

        $pesan = 'Nilai santri berhasil disimpan sebagai draft.';
        if ($dilewati > 0) {
            $pesan .= ' '.$dilewati.' nilai yang sudah terbit dilewati.';
        }

        return $this->redirectIndex($request)->with('success', $pesan);
    }

    public function template(Request $request): StreamedResponse
    {
        $this->modul($request, 'guru.nilai');
        $slug = $this->jenjang($request);
        $filter = $this->filter($request);
        $daftarKelas = $this->kelasTersedia($request);

        if ($filter['kelas'] !== '' && ! $daftarKelas->contains($filter['kelas'])) {
            $filter['kelas'] = '';
        }

        $santris = $this->santriUntukKelas($request, $filter['kelas'])
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'nomor_induk', 'kelas', 'jenjang_pendidikan']);

        $mapel = $filter['mapel_id']
            ? $this->mapelQuery($request)->whereKey($filter['mapel_id'])->first()
            : null;

        $daftarMapel = $mapel ? collect([$mapel]) : $this->mapelQuery($request)->get();

        $nama = 'template-nilai-guru.csv';

        return response()->streamDownload(function () use ($santris, $daftarMapel, $filter, $slug) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'santri_id', 'nis', 'nama_santri', 'mata_pelajaran_id', 'kode_mapel',
                'jenjang', 'kelas', 'tahun_ajaran', 'semester', 'nilai_tugas', 'nilai_uts', 'catatan',
            ], ';');

            $sudahDitulis = [];

            foreach ($santris as $santri) {
                foreach ($daftarMapel as $m) {
                    $kunci = $santri->id.'|'.$m->id;
                    if (isset($sudahDitulis[$kunci])) {
                        continue;
                    }
                    $sudahDitulis[$kunci] = true;

                    fputcsv($out, [
                        $santri->id,
                        $santri->nomor_induk,
                        $santri->nama_lengkap,
                        $m->id,
                        $m->kode,
                        $slug,
                        $santri->kelas,
                        $filter['tahun'],
                        $filter['semester'],
                        '',
                        '',
                        '',
                    ], ';');
                }
            }

            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request)
    {
        $this->modul($request, 'guru.nilai');
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! Akademik::siap()) {
            return back()->with('error', 'Tabel akademik belum tersedia.');
        }

        $data = $request->validate([
            'file_nilai' => ['required', 'file', 'max:5120'],
            'mode' => ['nullable', Rule::in(['timpa', 'lewati'])],
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
        ], [
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2025/2026.',
        ]);

        $mode = $data['mode'] ?? 'timpa';
        $file = $request->file('file_nilai');
        $ext = strtolower((string) $file->getClientOriginalExtension());

        if (! in_array($ext, ['csv', 'txt'], true)) {
            return back()->with('error', 'Format file harus CSV. Gunakan template yang disediakan.');
        }

        $handle = fopen($file->getRealPath(), 'r');

        if (! $handle) {
            return back()->with('error', 'File tidak dapat dibaca.');
        }

        $first = fgets($handle);

        if ($first === false) {
            fclose($handle);
            return back()->with('error', 'File kosong.');
        }

        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
        $delimiter = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv(trim($first), $delimiter));
        $idx = fn (array $names) => $this->findCol($header, $names);

        $colSantri = $idx(['santri_id', 'id_santri']);
        $colNis = $idx(['nis', 'nomor_induk']);
        $colMapel = $idx(['mata_pelajaran_id', 'mapel_id', 'id_mapel']);
        $colKodeMapel = $idx(['kode_mapel']);
        $colJenjang = $idx(['jenjang']);
        $colKelas = $idx(['kelas']);
        $colTahun = $idx(['tahun_ajaran', 'tahun']);
        $colSemester = $idx(['semester']);
        $colTugas = $idx(['nilai_tugas', 'tugas']);
        $colUts = $idx(['nilai_uts', 'uts']);
        $colCatatan = $idx(['catatan']);

        $daftarKelas = $this->kelasTersedia($request);
        $user = $request->user();
        $valid = 0;
        $errors = [];
        $line = 1;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $line++;

            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $get = function ($col) use ($row) {
                if ($col === null) {
                    return '';
                }

                return trim((string) ($row[$col] ?? ''));
            };

            $santriId = (int) $get($colSantri);
            $nis = $get($colNis);
            $mapelId = (int) $get($colMapel);
            $kodeMapel = $get($colKodeMapel);
            $jenjang = $get($colJenjang);
            $kelas = $get($colKelas);
            $tahun = $get($colTahun) ?: $data['tahun_ajaran'];
            $semester = strtolower($get($colSemester) ?: $data['semester']);
            $tugasRaw = str_replace(',', '.', $get($colTugas));
            $utsRaw = str_replace(',', '.', $get($colUts));
            $catatan = $get($colCatatan) ?: null;

            $santriScope = $this->santriUntukKelas($request);
            $santri = null;

            if ($santriId > 0) {
                $santri = (clone $santriScope)->whereKey($santriId)->first();
            }

            if (! $santri && $nis !== '') {
                $santri = (clone $santriScope)->where('nomor_induk', $nis)->first();
            }

            if (! $santri) {
                $errors[] = "Baris {$line}: santri/NIS tidak ditemukan atau di luar kelas kewenangan Anda.";
                continue;
            }

            $slugBaris = Jenjang::normalisasi($jenjang ?: (string) $santri->jenjang_pendidikan);

            if (! $slugBaris || $slugBaris !== $slug) {
                $errors[] = "Baris {$line}: jenjang tidak sesuai kewenangan.";
                continue;
            }

            $kelas = $kelas !== '' ? $kelas : trim((string) $santri->kelas);

            if ($kelas === '' || ! $daftarKelas->contains($kelas)) {
                $errors[] = "Baris {$line}: kelas kosong atau di luar kewenangan.";
                continue;
            }

            if (trim((string) $santri->kelas) !== $kelas) {
                $errors[] = "Baris {$line}: kelas tidak sesuai data santri.";
                continue;
            }

            $mapel = null;
            if ($mapelId > 0) {
                $mapel = $this->mapelQuery($request)->whereKey($mapelId)->first();
            }
            if (! $mapel && $kodeMapel !== '') {
                $mapel = $this->mapelQuery($request)->where('kode', $kodeMapel)->first();
            }
            if (! $mapel) {
                $errors[] = "Baris {$line}: mata pelajaran tidak ditemukan atau di luar kewenangan.";
                continue;
            }

            if (Jenjang::normalisasi((string) $mapel->jenjang) !== $slug) {
                $errors[] = "Baris {$line}: mata pelajaran tidak sesuai jenjang.";
                continue;
            }

            if (! array_key_exists($semester, Akademik::SEMESTER)) {
                $errors[] = "Baris {$line}: semester tidak valid.";
                continue;
            }

            if (! preg_match('/^\d{4}\/\d{4}$/', $tahun)) {
                $errors[] = "Baris {$line}: format tahun ajaran tidak valid.";
                continue;
            }

            $nilaiValid = true;
            foreach ([['Tugas', $tugasRaw], ['UTS', $utsRaw]] as [$label, $raw]) {
                if ($raw === '') {
                    continue;
                }
                if (! is_numeric($raw) || (float) $raw < 0 || (float) $raw > 100) {
                    $errors[] = "Baris {$line}: nilai {$label} harus angka 0-100.";
                    $nilaiValid = false;
                    break;
                }
            }

            if (! $nilaiValid) {
                continue;
            }

            $this->simpanNilaiKategori(
                $santri,
                $mapel,
                $slug,
                $kelas,
                $tahun,
                $semester,
                'tugas',
                $tugasRaw === '' ? null : (float) $tugasRaw,
                $catatan,
                $user,
                $mode
            );
            $this->simpanNilaiKategori(
                $santri,
                $mapel,
                $slug,
                $kelas,
                $tahun,
                $semester,
                'uts',
                $utsRaw === '' ? null : (float) $utsRaw,
                $catatan,
                $user,
                $mode
            );
            $valid++;
        }

        fclose($handle);

        CatatanAktivitas::catat('nilai_santri_diimpor', null, [
            'guru_id' => $guru->id,
            'file' => $file->getClientOriginalName(),
            'valid' => $valid,
            'gagal' => count($errors),
            'mode' => $mode,
        ]);

        $redirect = $this->redirectIndex($request)->with('success', "Import selesai: {$valid} baris valid diproses sebagai draft.");

        if ($errors) {
            $redirect->with('error', implode(' ', array_slice($errors, 0, 5))
                .(count($errors) > 5 ? ' ('.count($errors).' error)' : ''));
        }

        return $redirect;
    }

    private function simpanNilaiKategori(
        Santri $santri,
        MataPelajaran $mapel,
        string $slug,
        string $kelas,
        string $tahun,
        string $semester,
        string $kategori,
        ?float $nilai,
        ?string $catatan,
        $user,
        string $mode
    ): void {
        if ($nilai === null) {
            return;
        }

        $existing = NilaiSantri::query()
            ->where('santri_id', $santri->id)
            ->where('mata_pelajaran_id', $mapel->id)
            ->where('tahun_ajaran', $tahun)
            ->where('semester', $semester)
            ->where('kategori', $kategori)
            ->first();

        if ($existing && $mode === 'lewati') {
            return;
        }

        // Nilai yang sudah terbit tidak dapat ditimpa guru.
        if ($existing && $existing->status === 'published') {
            return;
        }

        $payload = [
            'santri_id' => $santri->id,
            'mata_pelajaran_id' => $mapel->id,
            'jenjang' => $slug,
            'kelas' => $kelas,
            'tahun_ajaran' => $tahun,
            'semester' => $semester,
            'kategori' => $kategori,
            'nilai' => $nilai,
            'catatan' => $catatan,
            'status' => $existing?->status ?? 'draft',
            'created_by' => $existing?->created_by ?? $user->id,
            'diperbarui_oleh' => $user->id,
        ];

        if ($existing) {
            $lama = $existing->only(['nilai', 'catatan', 'status']);
            $existing->fill($payload);

            if ($existing->isDirty()) {
                $existing->save();
                CatatanAktivitas::catat('nilai_santri_diubah', $existing, $lama);
            }
        } else {
            $baru = NilaiSantri::create($payload);
            CatatanAktivitas::catat('nilai_santri_dibuat', $baru, $payload);
        }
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
            'mapel_id' => (int) $request->input('mata_pelajaran_id', 0) ?: null,
            'tahun' => $tahun,
            'semester' => $semester,
            'tahun_pilihan' => $tahunPilihan,
        ];
    }

    private function redirectIndex(Request $request)
    {
        $params = $request->only(['kelas', 'mata_pelajaran_id', 'tahun_ajaran', 'semester']);

        return redirect()->route(
            'guru.nilai.index',
            array_filter($params, fn ($value) => $value !== null && $value !== '')
        );
    }

    private function findCol(array $header, array $names): ?int
    {
        foreach ($names as $name) {
            $index = array_search($name, $header, true);
            if ($index !== false) {
                return $index;
            }
        }

        return null;
    }
}
