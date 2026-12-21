<?php

namespace App\Http\Controllers\Admin\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\NilaiSantri;
use App\Models\Santri;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NilaiSantriController extends Controller
{
    /** Bobot default penilaian (Tugas/UTS) bila belum ada pengaturan khusus. */
    private const BOBOT_TUGAS = 60;
    private const BOBOT_UTS = 40;

    public function index(Request $request)
    {
        if (! Akademik::siap()) {
            return view('dashboard.akademik.belum-siap');
        }

        $user = $request->user();
        $filter = $this->filter($request);
        $daftarJenjang = $this->daftarJenjang($user);
        $kelasPerJenjang = $this->kelasPerJenjang($user, $daftarJenjang, $filter['tahun']);
        $daftarMapel = $this->daftarMapel($user, $filter['jenjang']);

        $rows = $this->barisNilai($user, $filter);
        $stats = $this->statistik($user, $filter, $rows);

        $q = trim((string) $request->input('q', ''));
        $statusFilter = (string) $request->input('status_nilai', '');
        $predikatFilter = strtoupper(trim((string) $request->input('predikat', '')));

        $filteredRows = $rows
            ->when($q !== '', function (Collection $c) use ($q) {
                $needle = mb_strtolower($q);

                return $c->filter(function ($r) use ($needle) {
                    return str_contains(mb_strtolower((string) $r['nama']), $needle)
                        || str_contains(mb_strtolower((string) $r['nis']), $needle);
                });
            })
            ->when(in_array($statusFilter, ['draft', 'final'], true), fn (Collection $c) => $c->filter(fn ($r) => $r['status'] === $statusFilter))
            ->when($predikatFilter !== '', fn (Collection $c) => $c->filter(fn ($r) => $r['predikat'] === $predikatFilter))
            ->values();

        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $page = max(1, (int) $request->input('page', 1));
        $total = $filteredRows->count();
        $items = $filteredRows->forPage($page, $perPage)->values();
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $selectedKey = (string) $request->input('selected', '');
        $selected = $this->resolveSelected($filteredRows, $items, $selectedKey);
        $detail = $selected ? $this->detailSantri($user, $filter, $selected['santri_id']) : null;

        $semuaKelas = $kelasPerJenjang;
        $daftarKelas = collect($kelasPerJenjang)
            ->when($filter['jenjang'], fn (Collection $c) => $c->where('slug', $filter['jenjang']))
            ->flatMap(fn ($j) => collect($j['kelas'])->map(fn ($nama) => ['jenjang' => $j['slug'], 'jenjang_kode' => $j['kode'], 'nama' => $nama]))
            ->values();

        return view('dashboard.akademik.nilai-santri.index', [
            'filter' => $filter,
            'daftarJenjang' => $daftarJenjang,
            'kelasPerJenjang' => $kelasPerJenjang,
            'daftarKelas' => $daftarKelas,
            'daftarMapel' => $daftarMapel,
            'rows' => $paginator,
            'allRows' => $rows,
            'stats' => $stats,
            'selected' => $selected,
            'detail' => $detail,
            'bobotTugas' => self::BOBOT_TUGAS,
            'bobotUts' => self::BOBOT_UTS,
            'perPage' => $perPage,
            'q' => $q,
            'statusFilter' => $statusFilter,
            'predikatFilter' => $predikatFilter,
        ]);
    }

    public function detail(Request $request)
    {
        if (! Akademik::siap()) {
            return response()->json(['message' => 'Modul akademik belum siap.'], 422);
        }

        $user = $request->user();
        $filter = $this->filter($request);
        $santriId = (int) $request->input('santri_id');
        $santri = Akademik::santriQuery($user, $filter['jenjang'])->whereKey($santriId)->firstOrFail();
        $detail = $this->detailSantri($user, $filter, $santri->id);

        return response()->json($detail);
    }

    /** Data tabel + statistik terbaru untuk pembaruan tanpa memuat ulang halaman. */
    public function data(Request $request)
    {
        if (! Akademik::siap()) {
            return response()->json(['message' => 'Modul akademik belum siap.'], 422);
        }

        $user = $request->user();
        $filter = $this->filter($request);
        $rows = $this->barisNilai($user, $filter);
        $stats = $this->statistik($user, $filter, $rows);

        return response()->json([
            'rows' => $rows->values(),
            'stats' => $stats,
            'total' => $rows->count(),
            'filter' => $filter,
        ]);
    }

    public function simpan(Request $request)
    {
        $user = $request->user();
        abort_unless($user->bisa('akademik.ubah'), 403);
        if (! Akademik::siap()) {
            return back()->with('error', 'Tabel akademik belum tersedia.');
        }

        $data = $request->validate([
            'santri_id' => ['required', 'integer'],
            'mata_pelajaran_id' => ['required', 'integer'],
            'jenjang' => ['required', 'string', 'max:100'],
            'kelas' => ['required', 'string', 'max:50'],
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
            'nilai_tugas' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'nilai_uts' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2025/2026.',
        ]);

        [$slug] = $this->jenjangKelasTerotorisasi($user, $data['jenjang'], $data['kelas']);
        $santri = Akademik::santriQuery($user, $slug)->where('kelas', $data['kelas'])->findOrFail($data['santri_id']);
        $mapel = Akademik::mapelQuery($user, $slug)->findOrFail($data['mata_pelajaran_id']);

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

            if ($existing && $existing->status === 'published' && ! $user->bisa('akademik.terbit')) {
                continue;
            }

            $payload = [
                'santri_id' => $santri->id,
                'mata_pelajaran_id' => $mapel->id,
                'jenjang' => $slug,
                'kelas' => $data['kelas'],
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

        return $this->redirectIndex($request)->with('success', 'Nilai santri berhasil disimpan.');
    }

    public function finalkan(Request $request)
    {
        $user = $request->user();
        abort_unless($user->bisa('akademik.ubah'), 403);
        if (! Akademik::siap()) {
            return back()->with('error', 'Tabel akademik belum tersedia.');
        }

        $data = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
            'jenjang' => ['nullable', 'string', 'max:100'],
            'kelas' => ['nullable', 'string', 'max:50'],
            'mata_pelajaran_id' => ['nullable', 'integer'],
            'selected' => ['nullable', 'array'],
            'selected.*' => ['string'],
        ]);

        $slug = $this->jenjangFilter($user, $data['jenjang'] ?? null);
        $query = NilaiSantri::query()
            ->where('tahun_ajaran', $data['tahun_ajaran'])
            ->where('semester', $data['semester'])
            ->where('status', 'draft')
            ->whereIn('kategori', ['tugas', 'uts']);

        if ($slug) {
            $query->where('jenjang', $slug);
        }
        if (! empty($data['kelas'])) {
            $query->where('kelas', $data['kelas']);
        }
        if (! empty($data['mata_pelajaran_id'])) {
            $query->where('mata_pelajaran_id', (int) $data['mata_pelajaran_id']);
        }

        $selected = collect($data['selected'] ?? [])->filter()->values();
        if ($selected->isNotEmpty()) {
            $pairs = $selected->map(function ($key) {
                [$sid, $mid] = array_pad(explode(':', (string) $key, 2), 2, null);
                return ['santri_id' => (int) $sid, 'mata_pelajaran_id' => (int) $mid];
            })->filter(fn ($p) => $p['santri_id'] > 0 && $p['mata_pelajaran_id'] > 0);

            $query->where(function ($q) use ($pairs) {
                foreach ($pairs as $p) {
                    $q->orWhere(function ($qq) use ($p) {
                        $qq->where('santri_id', $p['santri_id'])->where('mata_pelajaran_id', $p['mata_pelajaran_id']);
                    });
                }
            });
        }

        $jumlah = $query->count();
        $query->update([
            'status' => 'published',
            'published_at' => now(),
            'diterbitkan_oleh' => $user->id,
            'diperbarui_oleh' => $user->id,
        ]);

        CatatanAktivitas::catat('nilai_santri_difinalkan', null, [
            'tahun_ajaran' => $data['tahun_ajaran'],
            'semester' => $data['semester'],
            'jenjang' => $slug,
            'kelas' => $data['kelas'] ?? null,
            'jumlah' => $jumlah,
            'terpilih' => $selected->count(),
        ]);

        return $this->redirectIndex($request)->with('success', $jumlah > 0
            ? $jumlah.' nilai berhasil difinalkan.'
            : 'Tidak ada nilai draft yang bisa difinalkan pada konteks ini.');
    }

    public function ekspor(Request $request): StreamedResponse
    {
        $user = $request->user();
        if (! Akademik::siap()) {
            abort(422, 'Modul akademik belum siap.');
        }

        $filter = $this->filter($request);
        $rows = $this->barisNilai($user, $filter);
        $q = trim((string) $request->input('q', ''));
        $statusFilter = (string) $request->input('status_nilai', '');
        $predikatFilter = strtoupper(trim((string) $request->input('predikat', '')));
        $selected = collect($request->input('selected', []))->filter()->values();

        $rows = $rows
            ->when($q !== '', function (Collection $c) use ($q) {
                $needle = mb_strtolower($q);
                return $c->filter(fn ($r) => str_contains(mb_strtolower((string) $r['nama']), $needle)
                    || str_contains(mb_strtolower((string) $r['nis']), $needle));
            })
            ->when(in_array($statusFilter, ['draft', 'final'], true), fn (Collection $c) => $c->filter(fn ($r) => $r['status'] === $statusFilter))
            ->when($predikatFilter !== '', fn (Collection $c) => $c->filter(fn ($r) => $r['predikat'] === $predikatFilter))
            ->when($selected->isNotEmpty(), fn (Collection $c) => $c->filter(fn ($r) => $selected->contains($r['key'])))
            ->values();

        $nama = 'nilai-santri-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows, $filter) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Santri', 'NIS', 'Kelas', 'Mata Pelajaran', 'Tugas', 'UTS', 'Nilai Akhir', 'Predikat', 'Status', 'Tahun Ajaran', 'Semester'], ';');
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['nama'],
                    $r['nis'],
                    $r['kelas_label'],
                    $r['mapel'],
                    $this->num($r['tugas']),
                    $this->num($r['uts']),
                    $this->num($r['akhir']),
                    $r['predikat'],
                    $r['status'] === 'final' ? 'Final' : 'Draft',
                    $filter['tahun'],
                    Akademik::labelSemester($filter['semester']),
                ], ';');
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function template(Request $request): StreamedResponse
    {
        $user = $request->user();
        $filter = $this->filter($request);
        $slug = $this->jenjangFilter($user, $filter['jenjang']);
        $kelas = trim((string) $request->input('kelas', ''));

        $santris = Akademik::santriQuery($user, $slug)
            ->when($kelas !== '', fn ($q) => $q->where('kelas', $kelas))
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'nomor_induk', 'kelas', 'jenjang_pendidikan']);

        $mapelId = (int) $request->input('mata_pelajaran_id');
        $mapel = $mapelId ? MataPelajaran::find($mapelId) : null;

        $nama = 'template-nilai-santri.csv';
        return response()->streamDownload(function () use ($santris, $mapel, $filter, $slug) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['santri_id', 'nis', 'nama_santri', 'mata_pelajaran_id', 'kode_mapel', 'jenjang', 'kelas', 'tahun_ajaran', 'semester', 'nilai_tugas', 'nilai_uts', 'catatan'], ';');
            foreach ($santris as $s) {
                fputcsv($out, [
                    $s->id,
                    $s->nomor_induk,
                    $s->nama_lengkap,
                    $mapel?->id,
                    $mapel?->kode,
                    $slug ?: Jenjang::normalisasi((string) $s->jenjang_pendidikan),
                    $s->kelas,
                    $filter['tahun'],
                    $filter['semester'],
                    '',
                    '',
                    '',
                ], ';');
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request)
    {
        $user = $request->user();
        abort_unless($user->bisa('akademik.ubah'), 403);
        if (! Akademik::siap()) {
            return back()->with('error', 'Tabel akademik belum tersedia.');
        }

        $data = $request->validate([
            'file_nilai' => ['required', 'file', 'max:5120'],
            'mode' => ['nullable', Rule::in(['timpa', 'lewati'])],
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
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

        $valid = 0;
        $errors = [];
        $line = 1;
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $line++;
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $get = function ($col) use ($row) {
                if ($col === null) return '';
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

            $santri = null;
            if ($santriId > 0) {
                $santri = Santri::find($santriId);
            }
            if (! $santri && $nis !== '') {
                $santri = Santri::query()->where('nomor_induk', $nis)->first();
            }
            if (! $santri) {
                $errors[] = "Baris {$line}: santri/NIS tidak ditemukan.";
                continue;
            }

            $slug = Jenjang::normalisasi($jenjang ?: (string) $santri->jenjang_pendidikan);
            if (! $slug || ($user->isAdminJenjang() && $user->jenjangSlug() !== $slug)) {
                $errors[] = "Baris {$line}: jenjang tidak sesuai kewenangan.";
                continue;
            }
            $kelas = $kelas ?: (string) $santri->kelas;
            if ($kelas === '') {
                $errors[] = "Baris {$line}: kelas kosong.";
                continue;
            }

            $mapel = null;
            if ($mapelId > 0) $mapel = MataPelajaran::find($mapelId);
            if (! $mapel && $kodeMapel !== '') $mapel = MataPelajaran::query()->where('jenjang', $slug)->where('kode', $kodeMapel)->first();
            if (! $mapel) {
                $errors[] = "Baris {$line}: mata pelajaran tidak ditemukan.";
                continue;
            }
            if ($mapel->jenjang !== $slug) {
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

            foreach ([['Tugas', $tugasRaw, 'tugas'], ['UTS', $utsRaw, 'uts']] as [$label, $raw, $kategori]) {
                if ($raw === '') continue;
                if (! is_numeric($raw) || (float) $raw < 0 || (float) $raw > 100) {
                    $errors[] = "Baris {$line}: nilai {$label} harus angka 0-100.";
                    continue 2;
                }
            }

            $this->simpanNilaiKategori($santri, $mapel, $slug, $kelas, $tahun, $semester, 'tugas', $tugasRaw === '' ? null : (float) $tugasRaw, $catatan, $user, $mode);
            $this->simpanNilaiKategori($santri, $mapel, $slug, $kelas, $tahun, $semester, 'uts', $utsRaw === '' ? null : (float) $utsRaw, $catatan, $user, $mode);
            $valid++;
        }
        fclose($handle);

        CatatanAktivitas::catat('nilai_santri_diimpor', null, [
            'file' => $file->getClientOriginalName(),
            'valid' => $valid,
            'gagal' => count($errors),
            'mode' => $mode,
        ]);

        $redirect = $this->redirectIndex($request)->with('success', "Import selesai: {$valid} baris valid diproses.");
        if ($errors) {
            $redirect->with('error', implode(' ', array_slice($errors, 0, 5)) . (count($errors) > 5 ? ' ('.count($errors).' error)' : ''));
        }
        return $redirect;
    }
    private function simpanNilaiKategori(Santri $santri, MataPelajaran $mapel, string $slug, string $kelas, string $tahun, string $semester, string $kategori, ?float $nilai, ?string $catatan, $user, string $mode): void
    {
        $existing = NilaiSantri::query()
            ->where('santri_id', $santri->id)
            ->where('mata_pelajaran_id', $mapel->id)
            ->where('tahun_ajaran', $tahun)
            ->where('semester', $semester)
            ->where('kategori', $kategori)
            ->first();

        if ($nilai === null) {
            return;
        }

        if ($existing && $mode === 'lewati') {
            return;
        }
        if ($existing && $existing->status === 'published' && ! $user->bisa('akademik.terbit')) {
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
        $user = $request->user();
        $jenjang = $this->jenjangFilter($user, $request->input('jenjang'));
        $kelas = trim((string) $request->input('kelas', ''));
        $tahun = trim((string) $request->input('tahun_ajaran', ''));
        $semester = strtolower(trim((string) $request->input('semester', '')));
        $mapelId = (int) $request->input('mata_pelajaran_id', 0);

        $tahunPilihan = Akademik::tahunAjaranPilihan();
        $tahunDefault = $jenjang ? Jenjang::tahunAjaran($jenjang, Akademik::tahunAjaranAktif()) : Akademik::tahunAjaranAktif();
        if ($tahun === '' || ! in_array($tahun, $tahunPilihan, true)) {
            $tahun = $tahunDefault;
        }
        if (! array_key_exists($semester, Akademik::SEMESTER)) {
            $semester = Akademik::semesterSekarang();
        }

        return [
            'jenjang' => $jenjang,
            'kelas' => $kelas,
            'tahun' => $tahun,
            'semester' => $semester,
            'mapel_id' => $mapelId > 0 ? $mapelId : null,
            'tahun_pilihan' => $tahunPilihan,
        ];
    }

    private function jenjangFilter($user, $raw): ?string
    {
        $slug = Jenjang::normalisasi((string) $raw);
        if ($user && $user->isAdminJenjang()) {
            return $user->jenjangSlug();
        }
        return $slug ?: null;
    }

    private function daftarJenjang($user): array
    {
        if (Akses::adminTanpaJenjang($user)) {
            return [];
        }
        $slug = Akses::jenjangSlug($user);
        if (! $slug) {
            return Jenjang::semua();
        }
        $jenjang = Jenjang::cari($slug);
        return $jenjang ? [$jenjang] : [];
    }

    private function kelasPerJenjang($user, array $daftarJenjang, string $tahun): array
    {
        $hasil = [];
        foreach ($daftarJenjang as $j) {
            $slug = $j['slug'];
            $peta = Akademik::petaKelas($user, [$slug], $tahun);
            $hasil[] = [
                'slug' => $slug,
                'kode' => $j['kode'],
                'nama' => $j['nama'],
                'kelas' => $peta[$slug] ?? [],
            ];
        }
        return $hasil;
    }

    private function daftarMapel($user, ?string $jenjang)
    {
        return Akademik::mapelQuery($user)
            ->with('guru')
            ->where('aktif', true)
            ->when($jenjang, fn ($q) => $q->where('jenjang', $jenjang))
            ->orderBy('nama')
            ->get();
    }

    private function barisNilai($user, array $filter): Collection
    {
        $slug = $filter['jenjang'];
        $santriQuery = Akademik::santriQuery($user, $slug)
            ->when($filter['kelas'] !== '', fn ($q) => $q->where('kelas', $filter['kelas']))
            ->orderBy('nama_lengkap');
        $santris = $santriQuery->get(['id', 'nama_lengkap', 'nomor_induk', 'kelas', 'jenjang_pendidikan']);
        $idSantri = $santris->pluck('id');
        if ($idSantri->isEmpty()) {
            return collect();
        }

        $nilai = NilaiSantri::query()
            ->with('mataPelajaran')
            ->whereIn('santri_id', $idSantri)
            ->where('tahun_ajaran', $filter['tahun'])
            ->where('semester', $filter['semester'])
            ->whereIn('kategori', ['tugas', 'uts'])
            ->when($filter['mapel_id'], fn ($q) => $q->where('mata_pelajaran_id', $filter['mapel_id']))
            ->get();

        $grouped = $nilai->groupBy(fn ($n) => $n->santri_id.'|'.$n->mata_pelajaran_id);
        $santriById = $santris->keyBy('id');
        $rows = collect();

        foreach ($grouped as $key => $items) {
            [$santriId, $mapelId] = explode('|', $key);
            $santri = $santriById->get((int) $santriId);
            if (! $santri) continue;
            $mapel = $items->first()->mataPelajaran;
            $tugas = $items->where('kategori', 'tugas')->avg('nilai');
            $uts = $items->where('kategori', 'uts')->avg('nilai');
            $akhir = $this->hitungAkhir($tugas, $uts);
            $predikat = Akademik::predikat($akhir);
            $allPublished = $items->isNotEmpty() && $items->every(fn ($n) => $n->status === 'published');
            $status = $allPublished ? 'final' : 'draft';
            $jenjangSlug = Jenjang::normalisasi((string) $santri->jenjang_pendidikan) ?: ($slug ?? '');
            $kelasLabel = trim(($jenjangSlug ? strtoupper($jenjangSlug).' ' : '').(string) $santri->kelas);

            $rows->push([
                'key' => $santriId.':'.$mapelId,
                'santri_id' => (int) $santriId,
                'mata_pelajaran_id' => (int) $mapelId,
                'nama' => $santri->nama_lengkap,
                'nis' => $santri->nomor_induk,
                'foto' => null,
                'foto_url' => null,
                'kelas' => $santri->kelas,
                'kelas_label' => $kelasLabel !== '' ? $kelasLabel : (string) $santri->kelas,
                'jenjang' => $jenjangSlug,
                'mapel' => $mapel?->nama ?? 'Mata pelajaran',
                'mapel_kode' => $mapel?->kode ?? '-',
                'tugas' => $tugas !== null ? round((float) $tugas, 2) : null,
                'uts' => $uts !== null ? round((float) $uts, 2) : null,
                'akhir' => $akhir,
                'predikat' => $predikat,
                'status' => $status,
            ]);
        }

        return $rows->sortBy([['nama', 'asc'], ['mapel', 'asc']])->values();
    }

    private function statistik($user, array $filter, Collection $rows): array
    {
        $santriQuery = Akademik::santriQuery($user, $filter['jenjang'])
            ->when($filter['kelas'] !== '', fn ($q) => $q->where('kelas', $filter['kelas']));
        $totalSantri = (clone $santriQuery)->count();

        $santriDinilaiIds = NilaiSantri::query()
            ->whereIn('santri_id', (clone $santriQuery)->select('id'))
            ->where('tahun_ajaran', $filter['tahun'])
            ->where('semester', $filter['semester'])
            ->whereIn('kategori', ['tugas', 'uts'])
            ->whereNotNull('nilai')
            ->distinct()
            ->pluck('santri_id');

        $sudah = $santriDinilaiIds->count();
        $belum = max(0, $totalSantri - $sudah);
        $rata = $rows->avg('akhir');

        return [
            'total_santri' => $totalSantri,
            'sudah_dinilai' => $sudah,
            'belum_dinilai' => $belum,
            'rata_rata' => $rata !== null ? round((float) $rata, 2) : null,
        ];
    }

    private function resolveSelected(Collection $rows, Collection $items, string $selectedKey): ?array
    {
        if ($selectedKey !== '') {
            $found = $rows->firstWhere('key', $selectedKey);
            if ($found) return $found;
        }
        return $items->first();
    }

    private function detailSantri($user, array $filter, int $santriId): array
    {
        $santri = Akademik::santriQuery($user, $filter['jenjang'])->with([])->findOrFail($santriId);
        $nilai = NilaiSantri::query()
            ->with('mataPelajaran.guru')
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran', $filter['tahun'])
            ->where('semester', $filter['semester'])
            ->whereIn('kategori', ['tugas', 'uts'])
            ->get();

        $byMapel = $nilai->groupBy('mata_pelajaran_id');
        $daftar = [];
        foreach ($byMapel as $mapelId => $items) {
            $mapel = $items->first()->mataPelajaran;
            $tugas = $items->where('kategori', 'tugas')->avg('nilai');
            $uts = $items->where('kategori', 'uts')->avg('nilai');
            $akhir = $this->hitungAkhir($tugas, $uts);
            $daftar[] = [
                'mata_pelajaran_id' => (int) $mapelId,
                'mapel' => $mapel?->nama ?? 'Mata pelajaran',
                'tugas' => $tugas !== null ? round((float) $tugas, 2) : null,
                'uts' => $uts !== null ? round((float) $uts, 2) : null,
                'akhir' => $akhir,
                'predikat' => Akademik::predikat($akhir),
                'status' => $items->isNotEmpty() && $items->every(fn ($n) => $n->status === 'published') ? 'final' : 'draft',
            ];
        }
        usort($daftar, fn ($a, $b) => strcmp($a['mapel'], $b['mapel']));

        $rata = collect($daftar)->avg('akhir');
        $rata = $rata !== null ? round((float) $rata, 2) : null;
        $predikat = Akademik::predikat($rata);
        $status = empty($daftar) ? 'draft' : (collect($daftar)->every(fn ($d) => $d['status'] === 'final') ? 'final' : 'draft');

        $kelasLabel = trim((strtoupper((string) (Jenjang::normalisasi((string) $santri->jenjang_pendidikan) ?: '')).' '.(string) $santri->kelas));
        $wali = $this->waliKelas($santri);

        return [
            'santri' => [
                'id' => $santri->id,
                'nama' => $santri->nama_lengkap,
                'nis' => $santri->nomor_induk,
                'foto_url' => null,
                'inisial' => $this->inisial($santri->nama_lengkap),
                'kelas' => $santri->kelas,
                'kelas_label' => $kelasLabel ?: (string) $santri->kelas,
                'jenjang' => Jenjang::normalisasi((string) $santri->jenjang_pendidikan),
                'wali_kelas' => $wali,
            ],
            'nilai' => $daftar,
            'ringkasan' => [
                'rata_rata' => $rata,
                'predikat' => $predikat,
                'status' => $status,
            ],
        ];
    }

    private function waliKelas(Santri $santri): string
    {
        $slug = Jenjang::normalisasi((string) $santri->jenjang_pendidikan);
        $kelas = trim((string) $santri->kelas);
        if (! $slug || $kelas === '' || ! Kelas::siap()) {
            return '-';
        }
        $row = Kelas::query()
            ->with('waliKelas')
            ->where('jenjang', $slug)
            ->where('nama', $kelas)
            ->orderByDesc('tahun_ajaran')
            ->first();

        return $row?->waliKelas?->nama ?: '-';
    }

    private function hitungAkhir($tugas, $uts): ?float
    {
        if ($tugas === null && $uts === null) {
            return null;
        }
        $t = $tugas !== null ? (float) $tugas : 0.0;
        $u = $uts !== null ? (float) $uts : 0.0;
        // Jika salah satu kosong, gunakan yang ada agar tetap informatif.
        if ($tugas === null) {
            return round($u, 2);
        }
        if ($uts === null) {
            return round($t, 2);
        }
        $nilai = ($t * self::BOBOT_TUGAS / 100) + ($u * self::BOBOT_UTS / 100);
        return round($nilai, 2);
    }

    private function inisial(?string $nama): string
    {
        $parts = preg_split('/\s+/', trim((string) $nama)) ?: [];
        $parts = array_values(array_filter($parts));
        $inisial = '';
        foreach (array_slice($parts, 0, 2) as $p) {
            $inisial .= mb_strtoupper(mb_substr($p, 0, 1));
        }
        return $inisial !== '' ? $inisial : 'S';
    }

    private function jenjangKelasTerotorisasi($user, string $jenjang, string $kelas): array
    {
        $slug = Jenjang::normalisasi($jenjang);
        if ($user && $user->isAdminJenjang()) {
            $slug = $user->jenjangSlug();
        }
        abort_unless($slug, 403, 'Jenjang tidak valid.');
        $kelas = trim($kelas);
        abort_unless($kelas !== '', 422, 'Kelas wajib dipilih.');
        return [$slug, $kelas];
    }

    private function redirectIndex(Request $request)
    {
        $params = $request->only(['jenjang', 'kelas', 'mata_pelajaran_id', 'tahun_ajaran', 'semester', 'q', 'status_nilai', 'predikat', 'per_page', 'selected']);
        return redirect()->route('admin.akademik.nilai-tugas.index', array_filter($params, fn ($v) => $v !== null && $v !== ''));
    }

    private function findCol(array $header, array $names): ?int
    {
        foreach ($names as $name) {
            $i = array_search($name, $header, true);
            if ($i !== false) return $i;
        }
        return null;
    }

    private function num($value): string
    {
        if ($value === null || $value === '') return '';
        $n = (float) $value;
        $formatted = fmod($n, 1.0) === 0.0 ? number_format($n, 0, ',', '.') : number_format($n, 2, ',', '.');
        // trim trailing zeros for decimals
        if (str_contains($formatted, ',')) {
            $formatted = rtrim(rtrim($formatted, '0'), ',');
        }
        return $formatted;
    }
}
