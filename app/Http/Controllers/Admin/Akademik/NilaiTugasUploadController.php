<?php

namespace App\Http\Controllers\Admin\Akademik;

use App\Http\Controllers\Controller;
use App\Models\NilaiSantri;
use App\Models\NilaiTugasSantri;
use App\Models\Santri;
use App\Models\TugasAkademik;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\ExcelNilai;
use App\Support\Jenjang;
use App\Support\PdfNilai;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Upload nilai tugas berbasis Excel dan PDF (per kelas maupun per santri).
 *
 * Nilai rinci tiap nama tugas disimpan di `nilai_tugas_santri`, lalu
 * direkap ke `nilai_santri` kategori "tugas" agar halaman Nilai Tugas tetap
 * menampilkan data yang sama.
 */
class NilaiTugasUploadController extends Controller
{
    private const MAKS_BYTES = 5 * 1024 * 1024;

    /* ========================================================= Halaman upload */

    public function halaman(Request $request)
    {
        if (! Akademik::siap()) {
            return view('dashboard.akademik.belum-siap');
        }

        $user = $request->user();
        abort_unless($user->bisa('akademik.ubah'), 403, 'Anda tidak memiliki izin mengunggah nilai.');

        $filter = $this->filterTahunSemester($request);
        $slugAdmin = $this->slugAdmin($user);
        $jenjang = $slugAdmin ?: trim((string) $request->input('jenjang', ''));

        return view('dashboard.akademik.nilai-santri.upload', [
            'filter' => [
                'tahun' => $filter['tahun'],
                'semester' => $filter['semester'],
                'jenjang' => $jenjang,
                'kelas' => trim((string) $request->input('kelas', '')),
                'mapel_id' => (string) $request->input('mata_pelajaran_id', ''),
            ],
            'slugAdmin' => $slugAdmin,
        ]);
    }

    /* ========================================================= Konteks */

    public function konteks(Request $request)
    {
        if (! Akademik::siap()) {
            return response()->json(['message' => 'Modul akademik belum siap.'], 422);
        }

        $user = $request->user();
        $filter = $this->filterTahunSemester($request);
        $daftarJenjang = $this->daftarJenjang($user);
        $slugAdmin = $this->slugAdmin($user);
        $tugasSiap = TugasAkademik::siap() && NilaiTugasSantri::siap();

        $kelasPerJenjang = [];
        foreach ($daftarJenjang as $j) {
            $slug = (string) $j['slug'];
            $peta = Akademik::petaKelas($user, [$slug], $filter['tahun']);
            $daftarKelas = $peta[$slug] ?? [];

            $jumlah = Akademik::santriQuery($user, $slug)
                ->whereNotNull('kelas')
                ->where('kelas', '!=', '')
                ->selectRaw('kelas, COUNT(*) as jumlah')
                ->groupBy('kelas')
                ->pluck('jumlah', 'kelas');

            $kelasPerJenjang[$slug] = array_map(fn ($nama) => [
                'nama' => (string) $nama,
                'jumlah' => (int) ($jumlah[$nama] ?? 0),
            ], $daftarKelas);
        }

        $mapelPerJenjang = [];
        $slugList = array_map(fn ($j) => (string) $j['slug'], $daftarJenjang);
        $mapel = Akademik::mapelQuery($user)
            ->where('aktif', true)
            ->orderBy('nama')
            ->get(['id', 'jenjang', 'nama', 'kode']);

        foreach ($mapel as $m) {
            if ($slugList !== [] && ! in_array($m->jenjang, $slugList, true)) {
                continue;
            }
            $mapelPerJenjang[$m->jenjang][] = [
                'id' => (int) $m->id,
                'nama' => (string) $m->nama,
                'kode' => (string) $m->kode,
                'jenjang' => (string) $m->jenjang,
            ];
        }

        $tugas = [];
        if ($tugasSiap) {
            $tugas = TugasAkademik::query()
                ->when($slugList !== [], fn ($q) => $q->whereIn('jenjang', $slugList))
                ->where('tahun_ajaran', $filter['tahun'])
                ->where('semester', $filter['semester'])
                ->orderBy('nama')
                ->get(['id', 'jenjang', 'mata_pelajaran_id', 'nama', 'tahun_ajaran', 'semester'])
                ->map(fn ($t) => [
                    'id' => (int) $t->id,
                    'nama' => (string) $t->nama,
                    'jenjang' => (string) $t->jenjang,
                    'mata_pelajaran_id' => (int) $t->mata_pelajaran_id,
                ])
                ->values()
                ->all();
        }

        return response()->json([
            'jenjang' => array_values(array_map(fn ($j) => [
                'slug' => (string) $j['slug'],
                'kode' => (string) ($j['kode'] ?? strtoupper((string) $j['slug'])),
                'nama' => (string) ($j['nama'] ?? $j['slug']),
            ], $daftarJenjang)),
            'kelas' => $kelasPerJenjang ?: (object) [],
            'mapel' => $mapelPerJenjang ?: (object) [],
            'tugas' => $tugas,
            'tugas_siap' => $tugasSiap,
            'admin_jenjang' => $slugAdmin,
            'bisa_terbit' => (bool) $user->bisa('akademik.terbit'),
            'skala' => Akademik::skalaNilai(),
            'tahun_ajaran' => $filter['tahun'],
            'semester' => $filter['semester'],
        ]);
    }

    public function santriKelas(Request $request)
    {
        if (! Akademik::siap()) {
            return response()->json(['message' => 'Modul akademik belum siap.'], 422);
        }

        $user = $request->user();
        $filter = $this->filterTahunSemester($request);
        $slug = $this->slugTerotorisasi($user, (string) $request->input('jenjang', ''));
        $jenjang = Jenjang::cari($slug);
        if (! $jenjang) {
            throw ValidationException::withMessages(['jenjang' => ['Jenjang tidak ditemukan.']]);
        }

        $kelas = trim((string) $request->input('kelas', ''));
        if ($kelas === '') {
            throw ValidationException::withMessages(['kelas' => ['Kelas wajib dipilih.']]);
        }

        $peta = Akademik::petaKelas($user, [$slug], $filter['tahun']);
        if (! in_array($kelas, $peta[$slug] ?? [], true)) {
            throw ValidationException::withMessages(['kelas' => ['Kelas tidak ditemukan pada jenjang ini.']]);
        }

        $santris = $this->daftarSantriKelas($user, $slug, $kelas);
        $kelasLabel = $this->labelKelas($jenjang, $kelas);
        $skala = Akademik::skalaNilai();

        $nilaiLama = collect();
        $mapelId = (int) $request->input('mata_pelajaran_id', 0);
        $tugasId = (int) $request->input('tugas_id', 0);
        if ($mapelId > 0 && $tugasId > 0 && TugasAkademik::siap() && NilaiTugasSantri::siap()) {
            $tugas = TugasAkademik::query()
                ->whereKey($tugasId)
                ->where('jenjang', $slug)
                ->where('mata_pelajaran_id', $mapelId)
                ->where('tahun_ajaran', $filter['tahun'])
                ->where('semester', $filter['semester'])
                ->first();

            if ($tugas && $santris->isNotEmpty()) {
                $nilaiLama = NilaiTugasSantri::query()
                    ->where('tugas_id', $tugas->id)
                    ->whereIn('santri_id', $santris->pluck('id'))
                    ->get()
                    ->keyBy('santri_id');
            }
        }

        $data = $santris->map(function (Santri $s) use ($nilaiLama, $kelasLabel) {
            $lama = $nilaiLama->get($s->id);

            return [
                'id' => (int) $s->id,
                'nama' => (string) $s->nama_lengkap,
                'nis' => (string) $s->nomor_induk,
                'inisial' => $this->inisial((string) $s->nama_lengkap),
                'foto_url' => null,
                'kelas' => (string) $s->kelas,
                'kelas_label' => $kelasLabel,
                'nilai_lama' => $lama ? round((float) $lama->nilai, 2) : null,
                'nilai_lama_label' => $lama ? Akademik::formatNilai($lama->nilai) : '-',
                'status_lama' => $lama?->status,
            ];
        })->values();

        return response()->json([
            'santri' => $data,
            'kelas_label' => $kelasLabel,
            'skala' => $skala,
        ]);
    }

    /* ========================================================= Tugas baru */

    public function storeTugas(Request $request)
    {
        $user = $request->user();
        abort_unless($user->bisa('akademik.ubah'), 403, 'Anda tidak memiliki izin membuat tugas.');

        if (! Akademik::siap() || ! TugasAkademik::siap()) {
            return response()->json([
                'message' => 'Tabel tugas belum tersedia. Jalankan migrasi terbaru terlebih dahulu.',
            ], 422);
        }

        $filter = $this->filterTahunSemester($request);
        $data = $request->validate([
            'jenjang' => ['required', 'string', 'max:100'],
            'mata_pelajaran_id' => ['required', 'integer'],
            'nama' => ['required', 'string', 'max:150'],
        ], [
            'nama.required' => 'Nama tugas wajib diisi.',
            'nama.max' => 'Nama tugas maksimal 150 karakter.',
        ]);

        $slug = $this->slugTerotorisasi($user, (string) $data['jenjang']);
        $mapel = Akademik::mapelQuery($user, $slug)
            ->where('aktif', true)
            ->where('jenjang', $slug)
            ->find((int) $data['mata_pelajaran_id']);
        if (! $mapel) {
            throw ValidationException::withMessages(['mata_pelajaran_id' => ['Mata pelajaran tidak ditemukan pada jenjang ini.']]);
        }

        $nama = trim(preg_replace('/\s+/', ' ', (string) $data['nama']) ?? '');
        if ($nama === '') {
            throw ValidationException::withMessages(['nama' => ['Nama tugas wajib diisi.']]);
        }

        $sudahAda = TugasAkademik::query()
            ->where('mata_pelajaran_id', $mapel->id)
            ->where('nama', $nama)
            ->where('tahun_ajaran', $filter['tahun'])
            ->where('semester', $filter['semester'])
            ->first();

        if ($sudahAda) {
            throw ValidationException::withMessages(['nama' => ['Nama tugas tersebut sudah ada untuk mata pelajaran ini.']]);
        }

        $tugas = TugasAkademik::create([
            'jenjang' => $slug,
            'mata_pelajaran_id' => $mapel->id,
            'nama' => $nama,
            'tahun_ajaran' => $filter['tahun'],
            'semester' => $filter['semester'],
            'created_by' => $user->id,
        ]);

        CatatanAktivitas::catat('tugas_akademik_dibuat', $tugas, [
            'jenjang' => $slug,
            'mata_pelajaran_id' => $mapel->id,
            'nama' => $nama,
            'tahun_ajaran' => $filter['tahun'],
            'semester' => $filter['semester'],
        ]);

        return response()->json([
            'message' => 'Tugas baru berhasil dibuat.',
            'tugas' => [
                'id' => (int) $tugas->id,
                'nama' => (string) $tugas->nama,
                'jenjang' => (string) $tugas->jenjang,
                'mata_pelajaran_id' => (int) $tugas->mata_pelajaran_id,
            ],
        ]);
    }

    /* ========================================================= Template */

    public function templateExcel(Request $request)
    {
        $ctx = $this->resolveKonteks($request, true);
        $santriId = (int) $request->input('santri_id', 0);
        if ($santriId > 0) {
            $santri = $ctx['santris']->firstWhere('id', $santriId);
            if (! $santri) {
                throw ValidationException::withMessages([
                    'santri_id' => ['Santri tidak ditemukan di kelas yang dipilih.'],
                ]);
            }
            $ctx['santris'] = collect([$santri]);
            $ctx['santri_terpilih'] = $santri;
        }
        $template = $this->buatTemplate($ctx);

        if ($request->boolean('meta')) {
            return response()->json([
                'nama' => $template['nama'],
                'ukuran' => $this->ukuranTeks($template['bytes']),
                'bytes' => $template['bytes'],
            ]);
        }

        $nama = $template['nama'];
        $isi = $template['isi'];

        return new StreamedResponse(function () use ($isi) {
            echo $isi;
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
            'Content-Length' => (string) strlen($isi),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /** @return array{nama:string, isi:string, bytes:int} */
    private function buatTemplate(array $ctx): array
    {
        $jenjang = $ctx['jenjang'];
        $kelas = (string) $ctx['kelas'];
        $mapel = $ctx['mapel'];
        $tugas = $ctx['tugas'];

        $barisSantri = [];
        foreach ($ctx['santris'] as $s) {
            $barisSantri[] = [
                (string) $s->nomor_induk,
                (string) $s->nama_lengkap,
                '',
            ];
        }

        $baris = array_merge([['NIS', 'Nama Santri', 'Nilai Tugas']], $barisSantri);
        $santriTerpilih = $ctx['santri_terpilih'] ?? null;
        $petunjuk = [
            ['Petunjuk Pengisian Nilai Tugas'],
            ['1. Isi kolom "Nilai Tugas" dengan angka 0-100 untuk setiap santri.'],
            ['2. Jangan mengubah atau menghapus kolom NIS dan Nama Santri.'],
            ['3. Kosongkan kolom nilai bila santri belum memiliki nilai (akan ditandai kosong).'],
            ['4. Nama kolom "NIS" dan "Nilai Tugas" jangan diubah agar file terbaca sistem.'],
            ['5. Konteks: '.$this->labelKelas($jenjang, $kelas).' • '.$mapel->nama.' • '.$tugas->nama],
            ['6. Periode: Tahun ajaran '.$ctx['tahun'].' semester '.Akademik::labelSemester($ctx['semester']).'.'],
        ];
        if ($santriTerpilih) {
            $petunjuk[] = ['7. Template khusus 1 santri: '.$santriTerpilih->nama_lengkap.' (NIS '.$santriTerpilih->nomor_induk.').'];
        }

        $isi = ExcelNilai::buat([
            ['nama' => 'Nilai Tugas', 'baris' => $baris, 'header' => true],
            ['nama' => 'Petunjuk', 'baris' => $petunjuk, 'header' => true],
        ]);

        $kode = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '', (string) ($jenjang['kode'] ?? '')) ?: (string) $ctx['slug']);
        $bagianKelas = trim(preg_replace('/[^A-Za-z0-9]+/', '_', $kelas) ?? '', '_');
        $bagianMapel = trim(preg_replace('/[^A-Za-z0-9]+/', '_', (string) $mapel->nama) ?? '', '_');

        $nama = 'Template_Nilai_'.$kode.'_'.$bagianKelas.'_'.$bagianMapel.'.xlsx';
        if ($santriTerpilih) {
            $bagianSantri = trim(preg_replace('/[^A-Za-z0-9]+/', '_', (string) $santriTerpilih->nomor_induk) ?? '', '_');
            $nama = 'Template_Nilai_'.$kode.'_'.$bagianKelas.'_'.$bagianMapel
                .($bagianSantri !== '' ? '_'.$bagianSantri : '').'.xlsx';
        }

        return ['nama' => $nama, 'isi' => $isi, 'bytes' => strlen($isi)];
    }

    /* ========================================================= Preview */

    public function preview(Request $request)
    {
        $user = $request->user();
        abort_unless($user->bisa('akademik.ubah'), 403, 'Anda tidak memiliki izin mengunggah nilai.');

        $this->validasiFileUnggahan($request);
        $ctx = $this->resolveKonteks($request, true);
        $hasil = $this->analisaFile($request->file('file'), $ctx);

        $santriTerpilih = null;
        $santriId = (int) $request->input('santri_id', 0);
        if ($santriId > 0) {
            $santriTerpilih = $ctx['santris']->firstWhere('id', $santriId);
            if (! $santriTerpilih) {
                throw ValidationException::withMessages([
                    'santri_id' => ['Santri tidak ditemukan di kelas yang dipilih.'],
                ]);
            }
            $hasil = $this->filterHasilUntukSantri($hasil, $santriTerpilih);
        }

        return response()->json([
            'baris' => $hasil['baris'],
            'ringkasan' => $hasil['ringkasan'],
            'kelas' => (string) $ctx['kelas'],
            'kelas_label' => $this->labelKelas($ctx['jenjang'], (string) $ctx['kelas']),
            'tugas' => [
                'id' => (int) $ctx['tugas']->id,
                'nama' => (string) $ctx['tugas']->nama,
            ],
            'mapel' => [
                'id' => (int) $ctx['mapel']->id,
                'nama' => (string) $ctx['mapel']->nama,
            ],
            'santri' => $santriTerpilih ? [
                'id' => (int) $santriTerpilih->id,
                'nama' => (string) $santriTerpilih->nama_lengkap,
                'nis' => (string) $santriTerpilih->nomor_induk,
                'kelas_label' => $this->labelKelas($ctx['jenjang'], (string) $ctx['kelas']),
            ] : null,
            'skala' => Akademik::skalaNilai(),
        ]);
    }

    /**
     * Ambil hanya baris milik satu santri terpilih dan hitung ulang ringkasan.
     *
     * @param  array{baris: array<int, array<string, mixed>>, ringkasan: array<string, mixed>}  $hasil
     * @return array{baris: array<int, array<string, mixed>>, ringkasan: array<string, mixed>}
     */
    private function filterHasilUntukSantri(array $hasil, Santri $santri): array
    {
        $baris = array_values(array_filter(
            $hasil['baris'],
            fn ($row) => (int) ($row['santri_id'] ?? 0) === (int) $santri->id
        ));

        if ($baris === []) {
            throw ValidationException::withMessages([
                'file' => ['Data nilai untuk '.$santri->nama_lengkap.' (NIS '.$santri->nomor_induk.') tidak ditemukan di file. Pastikan NIS pada file sesuai dengan santri yang dipilih.'],
            ]);
        }

        foreach ($baris as $i => $row) {
            $baris[$i]['no'] = $i + 1;
        }

        $valid = count(array_filter($baris, fn ($row) => ($row['status'] ?? '') === 'valid'));
        $error = count(array_filter($baris, fn ($row) => ($row['status'] ?? '') === 'error'));
        $kosong = count(array_filter($baris, fn ($row) => ($row['status'] ?? '') === 'kosong'));
        $existingCount = count(array_filter($baris, fn ($row) => ! empty($row['ada_nilai'])));
        $existingPublished = count(array_filter(
            $baris,
            fn ($row) => ! empty($row['ada_nilai']) && ($row['status_lama'] ?? null) === 'published'
        ));

        $ringkasan = $hasil['ringkasan'];
        $ringkasan['total'] = count($baris);
        $ringkasan['valid'] = $valid;
        $ringkasan['error'] = $error;
        $ringkasan['kosong'] = $kosong;
        $ringkasan['belum_ada'] = 0;
        $ringkasan['belum_ada_nama'] = [];
        $ringkasan['existing_count'] = $existingCount;
        $ringkasan['existing_published'] = $existingPublished;
        $ringkasan['kelas_jumlah'] = 1;

        return ['baris' => $baris, 'ringkasan' => $ringkasan];
    }

    /* ========================================================= Import */

    public function importExcel(Request $request)
    {
        $user = $request->user();
        abort_unless($user->bisa('akademik.ubah'), 403, 'Anda tidak memiliki izin mengunggah nilai.');

        if (! Akademik::siap() || ! TugasAkademik::siap() || ! NilaiTugasSantri::siap()) {
            return response()->json([
                'message' => 'Tabel nilai tugas belum tersedia. Jalankan migrasi terbaru terlebih dahulu.',
            ], 422);
        }

        $this->validasiFileUnggahan($request);

        $status = (string) $request->input('status', 'draft');
        if (! in_array($status, ['draft', 'published'], true)) {
            throw ValidationException::withMessages(['status' => ['Status simpan tidak valid.']]);
        }
        if ($status === 'published') {
            abort_unless($user->bisa('akademik.terbit'), 403, 'Anda tidak memiliki izin menerbitkan nilai.');
        }

        $mode = (string) $request->input('mode', 'timpa');
        if (! in_array($mode, ['timpa', 'lewati'], true)) {
            $mode = 'timpa';
        }
        $lewatiError = $request->boolean('skip_errors');

        $ctx = $this->resolveKonteks($request, true);
        $hasil = $this->analisaFile($request->file('file'), $ctx);
        $ringkasan = $hasil['ringkasan'];

        if ($ringkasan['error'] > 0 && ! $lewatiError) {
            throw ValidationException::withMessages([
                'file' => ['Masih terdapat '.$ringkasan['error'].' baris error pada file. Perbaiki file atau pilih opsi lewati baris error.'],
            ]);
        }
        if ($ringkasan['valid'] < 1) {
            throw ValidationException::withMessages(['file' => ['Tidak ada baris nilai valid yang dapat disimpan.']]);
        }

        $tugas = $ctx['tugas'];
        $existing = NilaiTugasSantri::query()
            ->where('tugas_id', $tugas->id)
            ->whereIn('santri_id', $ctx['santris']->pluck('id'))
            ->get()
            ->keyBy('santri_id');

        $disimpan = 0;
        $dilewatiExisting = 0;

        foreach ($hasil['baris'] as $baris) {
            if (($baris['status'] ?? '') !== 'valid') {
                continue;
            }
            $santriId = (int) ($baris['santri_id'] ?? 0);
            $nilaiBaru = round((float) $baris['nilai'], 2);
            if ($santriId <= 0) {
                continue;
            }

            $lama = $existing->get($santriId);

            if ($lama && $mode === 'lewati') {
                $dilewatiExisting++;
                continue;
            }
            if ($lama && $lama->status === 'published' && ! $user->bisa('akademik.terbit')) {
                $dilewatiExisting++;
                continue;
            }

            if ($lama) {
                $nilaiLama = round((float) $lama->nilai, 2);
                $statusLama = (string) $lama->status;
                $berubah = abs($nilaiLama - $nilaiBaru) > 0.0001 || $statusLama !== $status;

                if ($berubah) {
                    $lama->fill([
                        'mata_pelajaran_id' => $ctx['mapel']->id,
                        'jenjang' => $ctx['slug'],
                        'kelas' => (string) $ctx['kelas'],
                        'tahun_ajaran' => $ctx['tahun'],
                        'semester' => $ctx['semester'],
                        'nilai' => $nilaiBaru,
                        'status' => $status,
                        'diperbarui_oleh' => $user->id,
                    ]);
                    if ($status === 'published') {
                        $lama->published_at = $lama->published_at ?? now();
                        $lama->diterbitkan_oleh = $lama->diterbitkan_oleh ?? $user->id;
                    } else {
                        $lama->published_at = null;
                        $lama->diterbitkan_oleh = null;
                    }
                    if ($lama->isDirty()) {
                        $lama->save();
                        CatatanAktivitas::catat('nilai_tugas_diubah', $lama, [
                            'sumber' => 'upload_per_kelas',
                            'tugas_id' => $tugas->id,
                            'tugas' => $tugas->nama,
                            'santri_id' => $santriId,
                            'kelas' => (string) $ctx['kelas'],
                            'mapel' => $ctx['mapel']->nama,
                            'nilai_lama' => $nilaiLama,
                            'nilai_baru' => $nilaiBaru,
                            'status_lama' => $statusLama,
                            'status_baru' => $status,
                        ]);
                    }
                }
            } else {
                $baru = NilaiTugasSantri::create([
                    'tugas_id' => $tugas->id,
                    'santri_id' => $santriId,
                    'mata_pelajaran_id' => $ctx['mapel']->id,
                    'jenjang' => $ctx['slug'],
                    'kelas' => (string) $ctx['kelas'],
                    'tahun_ajaran' => $ctx['tahun'],
                    'semester' => $ctx['semester'],
                    'nilai' => $nilaiBaru,
                    'status' => $status,
                    'created_by' => $user->id,
                    'diperbarui_oleh' => $user->id,
                    'diterbitkan_oleh' => $status === 'published' ? $user->id : null,
                    'published_at' => $status === 'published' ? now() : null,
                ]);
                $existing->put($santriId, $baru);
            }

            $this->sinkronkanNilaiSantri($ctx, $santriId);
            $disimpan++;
        }

        $totalBaris = (int) $ringkasan['total'];
        $dilewati = max($dilewatiExisting, $totalBaris - $disimpan);

        CatatanAktivitas::catat('nilai_tugas_diimpor', $tugas, [
            'kelas' => (string) $ctx['kelas'],
            'jenjang' => $ctx['slug'],
            'mapel' => $ctx['mapel']->nama,
            'status' => $status,
            'mode' => $mode,
            'file' => $request->file('file')?->getClientOriginalName(),
            'disimpan' => $disimpan,
            'dilewati' => $dilewati,
            'valid' => $ringkasan['valid'],
            'error' => $ringkasan['error'],
            'kosong' => $ringkasan['kosong'],
        ]);

        return response()->json([
            'message' => $disimpan.' nilai berhasil disimpan, '.$dilewati.' dilewati',
            'disimpan' => $disimpan,
            'dilewati' => $dilewati,
            'status' => $status,
            'ringkasan' => $ringkasan,
        ]);
    }

    /* ========================================================= Per santri */

    public function simpanPerSantri(Request $request)
    {
        $user = $request->user();
        abort_unless($user->bisa('akademik.ubah'), 403, 'Anda tidak memiliki izin mengubah nilai.');

        if (! Akademik::siap() || ! TugasAkademik::siap() || ! NilaiTugasSantri::siap()) {
            return response()->json([
                'message' => 'Tabel nilai tugas belum tersedia. Jalankan migrasi terbaru terlebih dahulu.',
            ], 422);
        }

        $mode = (string) $request->input('mode', 'published');
        if (! in_array($mode, ['draft', 'published'], true)) {
            throw ValidationException::withMessages(['mode' => ['Mode simpan tidak valid.']]);
        }
        if ($mode === 'published') {
            abort_unless($user->bisa('akademik.terbit'), 403, 'Anda tidak memiliki izin menerbitkan nilai.');
        }

        $ctx = $this->resolveKonteks($request, true);

        $items = $request->input('items');
        if (is_string($items)) {
            $items = json_decode($items, true);
        }
        if (! is_array($items) || $items === []) {
            throw ValidationException::withMessages(['items' => ['Minimal satu santri harus diisi nilainya.']]);
        }

        $santriById = $ctx['santris']->keyBy('id');
        $existing = NilaiTugasSantri::query()
            ->where('tugas_id', $ctx['tugas']->id)
            ->whereIn('santri_id', $santriById->keys())
            ->get()
            ->keyBy('santri_id');

        $bersih = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $santriId = (int) ($item['santri_id'] ?? 0);
            if ($santriId <= 0 || ! $santriById->has($santriId)) {
                throw ValidationException::withMessages(['items' => ['Ada santri yang bukan berasal dari kelas yang dipilih.']]);
            }
            $nilaiRaw = $this->normalNilai((string) ($item['nilai'] ?? $item['nilai_baru'] ?? ''));
            if ($nilaiRaw === '' || ! is_numeric($nilaiRaw)) {
                throw ValidationException::withMessages(['items' => ['Nilai tugas harus berupa angka 0-100.']]);
            }
            $nilai = round((float) $nilaiRaw, 2);
            if ($nilai < 0 || $nilai > 100) {
                throw ValidationException::withMessages(['items' => ['Nilai tugas harus berada pada rentang 0-100.']]);
            }
            $alasan = trim((string) ($item['alasan'] ?? ''));
            $bersih[$santriId] = [
                'santri_id' => $santriId,
                'nilai' => $nilai,
                'alasan' => $alasan !== '' ? mb_substr($alasan, 0, 255) : null,
            ];
        }

        if ($bersih === []) {
            throw ValidationException::withMessages(['items' => ['Minimal satu santri harus diisi nilainya.']]);
        }

        // Validasi alasan untuk nilai yang sebelumnya sudah terbit.
        foreach ($bersih as $santriId => $item) {
            $lama = $existing->get($santriId);
            if (! $lama || $lama->status !== 'published') {
                continue;
            }
            $berubah = abs((float) $lama->nilai - (float) $item['nilai']) > 0.0001;
            if ($berubah && ($item['alasan'] === null || $item['alasan'] === '')) {
                $namaSantri = (string) ($santriById->get($santriId)?->nama_lengkap ?? 'Santri');
                throw ValidationException::withMessages([
                    'items' => ['Catatan wajib diisi untuk nilai yang sudah terbit ('.$namaSantri.').'],
                ]);
            }
        }

        $disimpan = 0;
        $dilewati = 0;
        $diproses = [];
        $tugas = $ctx['tugas'];

        foreach ($bersih as $santriId => $item) {
            $lama = $existing->get($santriId);
            $nilaiBaru = (float) $item['nilai'];
            $statusBaru = $mode;

            if ($lama) {
                $nilaiLama = round((float) $lama->nilai, 2);
                $statusLama = (string) $lama->status;
                $berubah = abs($nilaiLama - $nilaiBaru) > 0.0001 || $statusLama !== $statusBaru;
                if (! $berubah) {
                    $dilewati++;
                    continue;
                }

                $lama->fill([
                    'mata_pelajaran_id' => $ctx['mapel']->id,
                    'jenjang' => $ctx['slug'],
                    'kelas' => (string) $ctx['kelas'],
                    'tahun_ajaran' => $ctx['tahun'],
                    'semester' => $ctx['semester'],
                    'nilai' => $nilaiBaru,
                    'status' => $statusBaru,
                    'diperbarui_oleh' => $user->id,
                    'alasan_perubahan' => $item['alasan'] ?: $lama->alasan_perubahan,
                ]);
                if ($statusBaru === 'published') {
                    $lama->published_at = $lama->published_at ?? now();
                    $lama->diterbitkan_oleh = $lama->diterbitkan_oleh ?? $user->id;
                } else {
                    $lama->published_at = null;
                    $lama->diterbitkan_oleh = null;
                }
                if ($lama->isDirty()) {
                    $lama->save();
                    CatatanAktivitas::catat('nilai_tugas_diubah', $lama, [
                        'sumber' => 'per_santri',
                        'tugas_id' => $tugas->id,
                        'tugas' => $tugas->nama,
                        'santri_id' => $santriId,
                        'kelas' => (string) $ctx['kelas'],
                        'mapel' => $ctx['mapel']->nama,
                        'nilai_lama' => $nilaiLama,
                        'nilai_baru' => $nilaiBaru,
                        'status_lama' => $statusLama,
                        'status_baru' => $statusBaru,
                    ], $item['alasan']);
                }
            } else {
                $baru = NilaiTugasSantri::create([
                    'tugas_id' => $tugas->id,
                    'santri_id' => $santriId,
                    'mata_pelajaran_id' => $ctx['mapel']->id,
                    'jenjang' => $ctx['slug'],
                    'kelas' => (string) $ctx['kelas'],
                    'tahun_ajaran' => $ctx['tahun'],
                    'semester' => $ctx['semester'],
                    'nilai' => $nilaiBaru,
                    'status' => $statusBaru,
                    'created_by' => $user->id,
                    'diperbarui_oleh' => $user->id,
                    'diterbitkan_oleh' => $statusBaru === 'published' ? $user->id : null,
                    'published_at' => $statusBaru === 'published' ? now() : null,
                    'alasan_perubahan' => $item['alasan'],
                ]);
                $existing->put($santriId, $baru);
            }

            $this->sinkronkanNilaiSantri($ctx, $santriId);
            $santri = $santriById->get($santriId);
            $diproses[] = [
                'santri_id' => $santriId,
                'nama' => (string) ($santri?->nama_lengkap ?? '-'),
                'nis' => (string) ($santri?->nomor_induk ?? ''),
                'nilai' => $nilaiBaru,
                'status' => $statusBaru,
            ];
            $disimpan++;
        }

        CatatanAktivitas::catat('nilai_tugas_simpan_santri', $tugas, [
            'kelas' => (string) $ctx['kelas'],
            'jenjang' => $ctx['slug'],
            'mapel' => $ctx['mapel']->nama,
            'mode' => $mode,
            'disimpan' => $disimpan,
            'dilewati' => $dilewati,
        ]);

        return response()->json([
            'message' => $disimpan.' nilai berhasil disimpan, '.$dilewati.' dilewati',
            'disimpan' => $disimpan,
            'dilewati' => $dilewati,
            'status' => $mode,
            'tujuan' => [
                'kelas' => (string) $ctx['kelas'],
                'jenjang' => (string) $ctx['slug'],
                'mapel' => (string) $ctx['mapel']->nama,
                'tugas' => (string) $tugas->nama,
                'tahun_ajaran' => (string) $ctx['tahun'],
                'semester' => (string) $ctx['semester'],
            ],
            'santri' => $diproses,
        ]);
    }

    /* ========================================================= Parser file */

    /**
     * @return array{baris: array<int, array<string, mixed>>, ringkasan: array<string, mixed>}
     */
    private function analisaFile($file, array $ctx): array
    {
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $isPdf = $ext === 'pdf';

        try {
            $mentahBaris = $isPdf
                ? PdfNilai::baca((string) $file->getRealPath())
                : ExcelNilai::baca((string) $file->getRealPath(), $ext);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['file' => [$e->getMessage() ?: 'File tidak dapat dibaca.']]);
        }

        $mentahBaris = array_values(array_filter(
            $mentahBaris,
            fn ($r) => count(array_filter((array) $r, fn ($c) => trim((string) $c) !== '')) > 0
        ));

        if ($mentahBaris === []) {
            throw ValidationException::withMessages(['file' => ['File kosong atau tidak memiliki data.']]);
        }

        $headerIdx = -1;
        $peta = ['nis' => null, 'nama' => null, 'nilai' => null];

        foreach (array_slice($mentahBaris, 0, 8, true) as $idx => $row) {
            $norm = array_map(fn ($c) => $this->normalHeader((string) $c), (array) $row);
            $cari = function (array $needles) use ($norm): ?int {
                foreach ($norm as $ci => $h) {
                    foreach ($needles as $needle) {
                        if ($h === $needle || $this->cocokKata($h, $needle)) {
                            return $ci;
                        }
                    }
                }

                return null;
            };

            $cNis = $cari(['nis', 'nomor induk', 'no induk']);
            if ($cNis === null) {
                continue;
            }

            $headerIdx = (int) $idx;
            $peta['nis'] = $cNis;
            $peta['nama'] = $cari(['nama']);

            $cNilai = null;
            foreach ($norm as $ci => $h) {
                if ($this->cocokKata($h, 'nilai') && ! $this->cocokKata($h, 'uts') && ! $this->cocokKata($h, 'uas')) {
                    $cNilai = $ci;
                    break;
                }
            }
            if ($cNilai === null) {
                $cNilai = $cari(['tugas']);
            }
            $peta['nilai'] = $cNilai;
            break;
        }

        if ($headerIdx >= 0) {
            $dataBaris = array_slice($mentahBaris, $headerIdx + 1);
        } else {
            $peta = ['nis' => 0, 'nama' => 1, 'nilai' => 2];
            $dataBaris = $mentahBaris;
        }
        if ($peta['nilai'] === null) {
            $peta['nilai'] = 2;
        }
        if ($peta['nama'] === null) {
            $peta['nama'] = $peta['nis'] === 0 ? 1 : null;
        }

        $data = [];
        foreach ($dataBaris as $row) {
            $row = (array) $row;
            $get = fn (?int $i): string => $i !== null ? trim((string) ($row[$i] ?? '')) : '';
            $nis = $this->normalNis($get($peta['nis']));
            $namaFile = $get($peta['nama']);
            $nilaiRaw = $get($peta['nilai']);

            if ($nis === '' && $namaFile === '' && $nilaiRaw === '') {
                continue;
            }

            $data[] = [
                'nis' => $nis,
                'nama_file' => $namaFile,
                'nilai_raw' => $nilaiRaw,
            ];
        }

        if ($data === []) {
            throw ValidationException::withMessages(['file' => ['File tidak memiliki baris data nilai.']]);
        }

        $hitunganNis = [];
        foreach ($data as $i => $row) {
            if ($row['nis'] === '') {
                continue;
            }
            $hitunganNis[$this->kunciNis($row['nis'])][] = $i;
        }

        $santris = $ctx['santris'];
        $santriById = $santris->keyBy('id');
        $santriByKunciNis = [];
        foreach ($santris as $s) {
            $santriByKunciNis[$this->kunciNis((string) $s->nomor_induk)] = $s;
        }

        $nilaiLama = collect();
        if ($ctx['tugas'] && NilaiTugasSantri::siap() && $santris->isNotEmpty()) {
            $nilaiLama = NilaiTugasSantri::query()
                ->where('tugas_id', $ctx['tugas']->id)
                ->whereIn('santri_id', $santris->pluck('id'))
                ->get()
                ->keyBy('santri_id');
        }

        $kelasLabel = $this->labelKelas($ctx['jenjang'], (string) $ctx['kelas']);
        $cacheGlobal = [];
        $baris = [];
        $valid = 0;
        $error = 0;
        $kosong = 0;
        $existingCount = 0;
        $existingPublished = 0;
        $validIds = [];

        foreach ($data as $i => $row) {
            $nis = $row['nis'];
            $kunci = $nis !== '' ? $this->kunciNis($nis) : '';
            $santri = null;
            $pesan = '';
            $status = 'valid';

            if ($nis === '') {
                $pesan = 'NIS tidak ditemukan';
            } elseif (count($hitunganNis[$kunci] ?? []) > 1) {
                $pesan = 'NIS ganda';
            } else {
                $santri = $santriByKunciNis[$kunci] ?? null;
                if (! $santri) {
                    if (! array_key_exists($kunci, $cacheGlobal)) {
                        $cacheGlobal[$kunci] = $this->cariSantriGlobal($nis);
                    }
                    $global = $cacheGlobal[$kunci];
                    $pesan = $global ? 'Santri bukan dari kelas yang dipilih' : 'NIS tidak ditemukan';
                }
            }

            $nilai = null;
            if ($pesan === '') {
                $bersih = $this->normalNilai($row['nilai_raw']);
                if ($bersih === '') {
                    $status = 'kosong';
                    $pesan = 'Nilai kosong';
                } elseif (! is_numeric($bersih)) {
                    $pesan = 'Nilai bukan angka';
                } else {
                    $angka = (float) $bersih;
                    if ($angka < 0 || $angka > 100) {
                        $pesan = 'Nilai di luar 0-100';
                    } else {
                        $nilai = round($angka, 2);
                    }
                }
            }

            if ($pesan !== '' && $status !== 'kosong') {
                $status = 'error';
            }

            $nama = $santri?->nama_lengkap ?: ($row['nama_file'] !== '' ? $row['nama_file'] : '-');
            $labelBaris = $kelasLabel;
            if ($santri) {
                $labelSantri = $this->labelKelasSantri($santri, $ctx['jenjang']);
                if ((string) $santri->kelas !== (string) $ctx['kelas'] || $labelSantri !== $kelasLabel) {
                    $labelBaris = $labelSantri;
                }
            }

            $lama = ($santri && $nilaiLama->has($santri->id)) ? $nilaiLama->get($santri->id) : null;
            $ket = $nilai !== null ? Akademik::keteranganNilai($nilai) : ['label' => '-', 'warna' => 'slate'];

            if ($status === 'valid') {
                $valid++;
                if ($santri) {
                    $validIds[$santri->id] = true;
                    if ($lama) {
                        $existingCount++;
                        if ($lama->status === 'published') {
                            $existingPublished++;
                        }
                    }
                }
            } elseif ($status === 'error') {
                $error++;
            } else {
                $kosong++;
            }

            $baris[] = [
                'no' => count($baris) + 1,
                'santri_id' => $santri?->id,
                'nama' => (string) $nama,
                'nis' => (string) $nis,
                'inisial' => $this->inisial((string) $nama),
                'foto_url' => null,
                'kelas_label' => $labelBaris,
                'nilai_raw' => (string) $row['nilai_raw'],
                'nilai' => $nilai,
                'nilai_label' => $nilai !== null ? Akademik::formatNilai($nilai) : '-',
                'status' => $status,
                'pesan' => (string) $pesan,
                'keterangan' => $ket,
                'ada_nilai' => (bool) $lama,
                'nilai_lama' => $lama ? round((float) $lama->nilai, 2) : null,
                'status_lama' => $lama?->status,
            ];
        }

        $belumNama = [];
        foreach ($santris as $s) {
            if (isset($validIds[$s->id])) {
                continue;
            }
            if ($nilaiLama->has($s->id)) {
                continue;
            }
            $belumNama[] = (string) $s->nama_lengkap;
        }

        return [
            'baris' => $baris,
            'ringkasan' => [
                'total' => count($baris),
                'valid' => $valid,
                'error' => $error,
                'kosong' => $kosong,
                'belum_ada' => count($belumNama),
                'belum_ada_nama' => array_slice($belumNama, 0, 25),
                'existing_count' => $existingCount,
                'existing_published' => $existingPublished,
                'kelas_jumlah' => $santris->count(),
            ],
        ];
    }

    /* ========================================================= Sinkron rekap */

    private function sinkronkanNilaiSantri(array $ctx, int $santriId): void
    {
        if (! Akademik::siap() || ! NilaiTugasSantri::siap()) {
            return;
        }

        $user = $ctx['user'];
        $mapel = $ctx['mapel'];
        $tugas = $ctx['tugas'];

        $rows = NilaiTugasSantri::query()
            ->where('mata_pelajaran_id', $mapel->id)
            ->where('santri_id', $santriId)
            ->where('tahun_ajaran', $ctx['tahun'])
            ->where('semester', $ctx['semester'])
            ->get();

        if ($rows->isEmpty()) {
            return;
        }

        $rata = round((float) $rows->avg('nilai'), 2);
        $semuaTerbit = $rows->every(fn ($r) => $r->status === 'published');
        $status = $semuaTerbit ? 'published' : 'draft';

        $existing = NilaiSantri::query()
            ->where('santri_id', $santriId)
            ->where('mata_pelajaran_id', $mapel->id)
            ->where('tahun_ajaran', $ctx['tahun'])
            ->where('semester', $ctx['semester'])
            ->where('kategori', 'tugas')
            ->first();

        $payload = [
            'santri_id' => $santriId,
            'mata_pelajaran_id' => $mapel->id,
            'jenjang' => $ctx['slug'],
            'kelas' => (string) $ctx['kelas'],
            'tahun_ajaran' => $ctx['tahun'],
            'semester' => $ctx['semester'],
            'kategori' => 'tugas',
            'nilai' => $rata,
            'status' => $status,
            'diperbarui_oleh' => $user->id,
        ];

        if ($existing) {
            $lama = $existing->only(['nilai', 'status']);
            $existing->fill($payload);
            if ($status === 'published') {
                $existing->published_at = $existing->published_at ?? now();
                $existing->diterbitkan_oleh = $existing->diterbitkan_oleh ?? $user->id;
            } else {
                $existing->published_at = null;
                $existing->diterbitkan_oleh = null;
            }
            if ($existing->isDirty()) {
                $existing->save();
                CatatanAktivitas::catat('nilai_santri_diubah', $existing, array_merge($lama, [
                    'sumber' => 'nilai_tugas',
                    'tugas_id' => $tugas->id,
                ]));
            }
        } else {
            $payload['created_by'] = $user->id;
            if ($status === 'published') {
                $payload['published_at'] = now();
                $payload['diterbitkan_oleh'] = $user->id;
            }
            $baru = NilaiSantri::create($payload);
            CatatanAktivitas::catat('nilai_santri_dibuat', $baru, [
                'sumber' => 'nilai_tugas',
                'tugas_id' => $tugas->id,
                'nilai' => $rata,
                'status' => $status,
            ]);
        }
    }

    /* ========================================================= Helper */

    private function validasiFileUnggahan(Request $request): void
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:5120'],
        ], [
            'file.required' => 'Pilih file Excel atau PDF terlebih dahulu.',
            'file.file' => 'Berkas yang diunggah tidak valid.',
            'file.max' => 'Ukuran file melebihi 5 MB.',
        ]);

        $file = $data['file'];
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'pdf'], true)) {
            throw ValidationException::withMessages(['file' => ['Format file harus .xlsx, .xls, atau .pdf.']]);
        }
        if ((int) $file->getSize() > self::MAKS_BYTES) {
            throw ValidationException::withMessages(['file' => ['Ukuran file melebihi 5 MB.']]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveKonteks(Request $request, bool $wajibTugas = true): array
    {
        $user = $request->user();
        $filter = $this->filterTahunSemester($request);
        $tahun = $filter['tahun'];
        $semester = $filter['semester'];

        $slug = $this->slugTerotorisasi($user, (string) $request->input('jenjang', ''));
        $jenjang = Jenjang::cari($slug);
        if (! $jenjang) {
            throw ValidationException::withMessages(['jenjang' => ['Jenjang tidak ditemukan.']]);
        }

        $kelas = trim((string) $request->input('kelas', ''));
        if ($kelas === '') {
            throw ValidationException::withMessages(['kelas' => ['Kelas wajib dipilih.']]);
        }
        $peta = Akademik::petaKelas($user, [$slug], $tahun);
        if (! in_array($kelas, $peta[$slug] ?? [], true)) {
            throw ValidationException::withMessages(['kelas' => ['Kelas tidak ditemukan pada jenjang ini.']]);
        }

        $mapelId = (int) $request->input('mata_pelajaran_id', 0);
        $mapel = null;
        if ($mapelId > 0) {
            $mapel = Akademik::mapelQuery($user, $slug)
                ->where('aktif', true)
                ->where('jenjang', $slug)
                ->find($mapelId);
        }
        if ($mapelId <= 0) {
            throw ValidationException::withMessages(['mata_pelajaran_id' => ['Mata pelajaran wajib dipilih.']]);
        }
        if (! $mapel) {
            throw ValidationException::withMessages(['mata_pelajaran_id' => ['Mata pelajaran tidak ditemukan pada jenjang ini.']]);
        }

        $tugas = null;
        $tugasId = (int) $request->input('tugas_id', 0);
        if ($wajibTugas || $tugasId > 0) {
            if (! TugasAkademik::siap()) {
                throw ValidationException::withMessages(['tugas_id' => ['Tabel tugas belum tersedia. Jalankan migrasi terbaru terlebih dahulu.']]);
            }
            if ($tugasId <= 0) {
                throw ValidationException::withMessages(['tugas_id' => ['Nama tugas wajib dipilih.']]);
            }
            $tugas = TugasAkademik::query()
                ->whereKey($tugasId)
                ->where('jenjang', $slug)
                ->where('mata_pelajaran_id', $mapel->id)
                ->where('tahun_ajaran', $tahun)
                ->where('semester', $semester)
                ->first();
            if (! $tugas) {
                throw ValidationException::withMessages(['tugas_id' => ['Tugas tidak ditemukan untuk mata pelajaran dan periode ini.']]);
            }
        }

        return [
            'user' => $user,
            'slug' => $slug,
            'jenjang' => $jenjang,
            'kelas' => $kelas,
            'mapel' => $mapel,
            'tugas' => $tugas,
            'tahun' => $tahun,
            'semester' => $semester,
            'santris' => $this->daftarSantriKelas($user, $slug, $kelas),
        ];
    }

    private function filterTahunSemester(Request $request): array
    {
        $tahun = trim((string) $request->input('tahun_ajaran', $request->input('tahun', '')));
        if (! preg_match('/^\d{4}\/\d{4}$/', $tahun)) {
            $tahun = Akademik::tahunAjaranAktif();
        }

        $semester = strtolower(trim((string) $request->input('semester', '')));
        if (! array_key_exists($semester, Akademik::SEMESTER)) {
            $semester = Akademik::semesterSekarang();
        }

        return ['tahun' => $tahun, 'semester' => $semester];
    }

    private function slugAdmin($user): ?string
    {
        if (! Akses::dibatasiJenjang($user)) {
            return null;
        }

        return Akses::jenjangSlug($user);
    }

    private function slugTerotorisasi($user, string $raw): string
    {
        if (Akses::dibatasiJenjang($user)) {
            $slug = Akses::jenjangSlug($user);
            if (! $slug) {
                throw ValidationException::withMessages(['jenjang' => ['Akun admin belum memiliki jenjang.']]);
            }

            return $slug;
        }

        $slug = Jenjang::normalisasi($raw);
        if (! $slug) {
            throw ValidationException::withMessages(['jenjang' => ['Jenjang wajib dipilih.']]);
        }

        return $slug;
    }

    private function daftarJenjang($user): array
    {
        if (Akses::adminTanpaJenjang($user)) {
            return [];
        }

        $slug = $this->slugAdmin($user);
        if (! $slug) {
            return Jenjang::semua();
        }

        $jenjang = Jenjang::cari($slug);

        return $jenjang ? [$jenjang] : [];
    }

    private function daftarSantriKelas($user, string $slug, string $kelas): Collection
    {
        return Akademik::santriQuery($user, $slug)
            ->where('kelas', $kelas)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'nomor_induk', 'kelas', 'jenjang_pendidikan']);
    }

    private function labelKelas(array $jenjang, string $kelas): string
    {
        $kode = trim((string) ($jenjang['kode'] ?? $jenjang['slug'] ?? ''));

        return trim(($kode !== '' ? $kode.' ' : '').$kelas);
    }

    private function labelKelasSantri(Santri $santri, string $fallbackSlug): string
    {
        $slug = Jenjang::normalisasi((string) $santri->jenjang_pendidikan) ?: $fallbackSlug;
        $jenjang = Jenjang::cari($slug) ?: ['kode' => strtoupper($slug), 'slug' => $slug];

        return $this->labelKelas($jenjang, trim((string) $santri->kelas));
    }

    private function cariSantriGlobal(string $nis): ?Santri
    {
        $kandidat = array_values(array_unique(array_filter([
            $nis,
            ltrim($nis, '0'),
            preg_replace('/^0+/', '', $nis) ?: '0',
        ], fn ($v) => $v !== null && $v !== '')));

        if ($kandidat === []) {
            return null;
        }

        return Santri::query()->whereIn('nomor_induk', $kandidat)->first();
    }

    private function normalTeks(string $v): string
    {
        return trim($v);
    }

    private function normalNis(string $v): string
    {
        $v = trim($v);
        $v = preg_replace('/^[\'\x{2018}\x{2019}]+/u', '', $v) ?? $v;
        $v = trim($v);
        if (preg_match('/^(\d+)\.0+$/', $v, $m)) {
            return $m[1];
        }

        return $v;
    }

    private function normalNilai(string $v): string
    {
        $v = trim($v);
        $v = str_replace(["\xC2\xA0", ' '], '', $v);
        $v = rtrim($v, '%');
        $v = str_replace(',', '.', $v);

        return trim($v);
    }

    private function kunciNis(string $nis): string
    {
        $nis = mb_strtolower(trim($nis));
        $tanpaNol = ltrim($nis, '0');

        return $tanpaNol !== '' ? $tanpaNol : '0';
    }

    private function normalHeader(string $v): string
    {
        $v = mb_strtolower(trim($v));
        $v = preg_replace('/[^a-z0-9]+/', ' ', $v) ?? $v;

        return trim($v);
    }

    private function cocokKata(string $teks, string $kata): bool
    {
        return (bool) preg_match('/(?<![a-z0-9])'.preg_quote($kata, '/').'(?![a-z0-9])/i', $teks);
    }

    private function inisial(string $nama): string
    {
        $parts = preg_split('/\s+/', trim($nama)) ?: [];
        $parts = array_values(array_filter($parts));
        $inisial = '';
        foreach (array_slice($parts, 0, 2) as $p) {
            $inisial .= mb_strtoupper(mb_substr($p, 0, 1));
        }

        return $inisial !== '' ? $inisial : 'S';
    }

    private function ukuranTeks(int $bytes): string
    {
        if ($bytes < 1024 * 1024) {
            return max(1, (int) round($bytes / 1024)).' KB';
        }

        return number_format($bytes / (1024 * 1024), 1, ',', '.').' MB';
    }
}
