<?php

namespace App\Http\Controllers\Admin\Akademik;

use App\Http\Controllers\Controller;
use App\Models\MataPelajaran;
use App\Models\NilaiSantri;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\ImportNilai;
use App\Support\Jenjang;
use App\Support\Rapor;
use App\Support\TugasHarian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class NilaiController extends Controller
{
    /* ============================================================ Daftar */

    public function index(Request $request)
    {
        if (! Akademik::siap()) {
            return view('dashboard.akademik.belum-siap');
        }

        $user = $request->user();
        $filter = $this->filter($request);

        $santriQuery = Akademik::santriQuery($user, $filter['jenjang'])
            ->when($filter['kelas'], fn ($q) => $q->where('kelas', $filter['kelas']));

        $santris = (clone $santriQuery)
            ->orderBy('nama_lengkap')
            ->paginate(24)
            ->withQueryString();

        $idSantri = (clone $santriQuery)->pluck('id');

        $nilaiQuery = NilaiSantri::query()
            ->whereIn('santri_id', $idSantri)
            ->where('tahun_ajaran', $filter['tahun'])
            ->where('semester', $filter['semester'])
            ->when($filter['mapel'], fn ($q) => $q->where('mata_pelajaran_id', $filter['mapel']->id))
            ->when($filter['kategori'], fn ($q) => $q->where('kategori', $filter['kategori']));

        $nilai = $nilaiQuery->get()->groupBy('santri_id');

        $semuaNilai = $nilai->flatten(1);

        $ringkasan = [
            'total' => $santris->total(),
            'terisi' => $nilai->count(),
            'draft' => $semuaNilai->where('status', 'draft')->count(),
            'terbit' => $semuaNilai->where('status', 'published')->count(),
            'rata' => $semuaNilai->avg('nilai'),
            'tugas_belum' => TugasHarian::query()
                ->whereIn('santri_id', $idSantri)
                ->where('label', TugasHarian::BELUM)
                ->count(),
        ];

        // Data panel input cepat: semua santri pada kelas terpilih beserta
        // nilai untuk mapel & kategori yang sedang dipilih di filter.
        $santriKonteks = $filter['lengkap']
            ? Akademik::santriQuery($user, $filter['jenjang'])
                ->where('kelas', $filter['kelas'])
                ->orderBy('nama_lengkap')
                ->get()
            : collect();

        $nilaiKonteks = $filter['lengkap']
            ? NilaiSantri::query()
                ->whereIn('santri_id', $santriKonteks->pluck('id'))
                ->where('mata_pelajaran_id', $filter['mapel']->id)
                ->where('tahun_ajaran', $filter['tahun'])
                ->where('semester', $filter['semester'])
                ->where('kategori', $filter['kategori'])
                ->get()
                ->keyBy('santri_id')
            : collect();

        return view('dashboard.akademik.nilai.index', [
            'filter' => $filter,
            'santris' => $santris,
            'nilai' => $nilai,
            'ringkasan' => $ringkasan,
            'santriKonteks' => $santriKonteks,
            'nilaiKonteks' => $nilaiKonteks,
            'daftarKelas' => Akademik::daftarKelas($user, $filter['jenjang']),
            'daftarMapel' => $this->daftarMapel($user, $filter['jenjang']),
            'daftarJenjang' => $this->daftarJenjang($user),
            'tahunPilihan' => Akademik::tahunAjaranPilihan(),
        ]);
    }

    /* ======================================================= Input manual */

    public function store(Request $request)
    {
        Gate::authorize('create', NilaiSantri::class);
        abort_unless($request->user()->bisa('akademik.ubah'), 403);

        $konteks = $this->konteks($request);
        $user = $request->user();

        $data = $request->validate([
            'nilai' => ['array'],
            'nilai.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'catatan' => ['array'],
            'catatan.*' => ['nullable', 'string', 'max:255'],
        ], [
            'nilai.*.numeric' => 'Nilai harus berupa angka.',
            'nilai.*.min' => 'Nilai minimal 0.',
            'nilai.*.max' => 'Nilai maksimal 100.',
        ]);

        $idSantri = Akademik::santriQuery($user, $konteks['jenjang'])
            ->where('kelas', $konteks['kelas'])
            ->pluck('id')
            ->all();

        $jumlah = 0;
        $dikembalikan = 0;

        DB::transaction(function () use ($data, $konteks, $idSantri, $user, &$jumlah, &$dikembalikan) {
            $inputNilai = is_array($data['nilai'] ?? null) ? $data['nilai'] : [];

            foreach ($idSantri as $santriId) {
                // Santri yang tidak dirender pada form tidak boleh dianggap
                // dikosongkan, agar draft miliknya tidak ikut terhapus.
                if (! array_key_exists($santriId, $inputNilai)) {
                    continue;
                }

                $nilaiBaru = $inputNilai[$santriId];
                $catatanBaru = trim((string) ($data['catatan'][$santriId] ?? '')) ?: null;

                $kunci = [
                    'santri_id' => $santriId,
                    'mata_pelajaran_id' => $konteks['mapel']->id,
                    'tahun_ajaran' => $konteks['tahun'],
                    'semester' => $konteks['semester'],
                    'kategori' => $konteks['kategori'],
                ];

                if ($nilaiBaru === null || $nilaiBaru === '') {
                    // Nilai draft yang dikosongkan dianggap dibatalkan.
                    NilaiSantri::where($kunci)->where('status', 'draft')->delete();

                    continue;
                }

                $row = NilaiSantri::firstOrNew($kunci);
                $baru = ! $row->exists;
                $berubah = $baru
                    || abs(((float) $row->nilai) - ((float) $nilaiBaru)) > 0.001
                    || (string) $row->catatan !== (string) $catatanBaru;

                if ($berubah && ! $baru && $row->status === 'published') {
                    $dikembalikan++;
                }

                $row->fill([
                    'jenjang' => $konteks['jenjang'],
                    'kelas' => $konteks['kelas'],
                    'nilai' => $nilaiBaru,
                    'catatan' => $catatanBaru,
                    'diperbarui_oleh' => $user->id,
                ]);

                if ($baru) {
                    $row->created_by = $user->id;
                }

                if ($berubah) {
                    $row->status = 'draft';
                    $row->published_at = null;
                    $row->diterbitkan_oleh = null;
                }

                $row->save();
                $jumlah++;
            }
        });

        // Nilai terbit yang diubah kembali menjadi draft bisa mengubah rekap
        // kelas: hitung ulang dan turunkan rekap yang sumbernya sudah kosong.
        if ($dikembalikan > 0 && Rapor::siap()) {
            Rapor::tarikRekap(
                $konteks['tahun'],
                $konteks['semester'],
                $user,
                $konteks['jenjang'],
                $konteks['kelas']
            );
        }

        $pesan = $jumlah.' nilai disimpan sebagai draft.';
        if ($dikembalikan > 0) {
            $pesan .= ' '.$dikembalikan.' nilai yang sudah terbit dikembalikan ke draft karena diubah.'
                .' Rekap rapor ikut dihitung ulang.';
        }

        return redirect()
            ->route('admin.akademik.nilai.index', $this->queryKonteks($konteks))
            ->with('success', $pesan);
    }

    /* ============================================================= Import */

    /**
     * Import nilai massal dari CSV.
     *
     * Konteks (jenjang, kelas, mapel, tahun, semester, kategori) diambil dari
     * filter halaman dan diverifikasi ulang lewat konteks(). Kolom pada CSV
     * boleh menimpa konteks tersebut selama masih dalam kewenangan user.
     */
    public function import(Request $request)
    {
        Gate::authorize('create', NilaiSantri::class);
        abort_unless($request->user()->bisa('akademik.ubah'), 403);

        $konteks = $this->konteks($request);

        $data = $request->validate([
            'file_csv' => ['required', 'file', 'extensions:csv,txt', 'max:5120'],
        ], [
            'file_csv.required' => 'Pilih berkas CSV terlebih dahulu.',
            'file_csv.extensions' => 'Berkas harus berformat CSV/TXT.',
            'file_csv.max' => 'Ukuran berkas maksimal 5 MB.',
        ]);

        $namaFile = $request->file('file_csv')->getClientOriginalName();

        try {
            $hasil = ImportNilai::proses(
                $request->file('file_csv')->getRealPath(),
                $request->user(),
                $konteks
            );
        } catch (\Throwable $e) {
            CatatanAktivitas::catat('import_nilai_csv_gagal', null, [
                'file' => $namaFile,
                'alasan' => $e->getMessage(),
            ]);

            return redirect()
                ->route('admin.akademik.nilai.index', $this->queryKonteks($konteks))
                ->with('error', 'Gagal membaca berkas CSV: '.$e->getMessage());
        }

        CatatanAktivitas::catat('import_nilai_csv', null, [
            'file' => $namaFile,
            'jenjang' => $konteks['jenjang'],
            'kelas' => $konteks['kelas'],
            'mata_pelajaran_id' => $konteks['mapel']->id,
            'tahun_ajaran' => $konteks['tahun'],
            'semester' => $konteks['semester'],
            'kategori' => $konteks['kategori'],
            'berhasil' => $hasil['berhasil'],
            'gagal' => $hasil['gagal'],
            'dikembalikan' => $hasil['dikembalikan'],
            'contoh_error' => array_slice($hasil['errors'], 0, 3),
        ]);

        $pesan = "Import selesai: {$hasil['berhasil']} nilai disimpan sebagai draft, {$hasil['gagal']} baris dilewati.";

        if ($hasil['dikembalikan'] > 0) {
            $pesan .= ' '.$hasil['dikembalikan'].' nilai yang sudah terbit dikembalikan ke draft karena diubah.';
        }

        $flash = ['success' => $pesan];

        if ($hasil['errors'] !== []) {
            $flash['import_errors'] = array_slice($hasil['errors'], 0, 20);
        }

        return redirect()
            ->route('admin.akademik.nilai.index', $this->queryKonteks($konteks))
            ->with($flash);
    }

    /** Template CSV dihasilkan langsung, tanpa berkas statis di public/. */
    public function downloadTemplate()
    {
        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, ImportNilai::kolomTemplate(), ';');
        fputcsv($handle, [
            '',
            'SANTRI-2026-AB12',
            'Siti Aminah',
            '',
            '',
            'MTs',
            '7A',
            Akademik::tahunAjaranSekarang(),
            Akademik::semesterSekarang(),
            'tugas',
            '85',
            'Contoh catatan singkat',
        ], ';');
        fputcsv($handle, [
            '',
            'SANTRI-2026-CD34',
            'Ahmad Amin',
            '',
            'FIQIH',
            'MTs',
            '7A',
            Akademik::tahunAjaranSekarang(),
            Akademik::semesterSekarang(),
            'uts',
            '90,5',
            '',
        ], ';');

        rewind($handle);
        $isi = stream_get_contents($handle);
        fclose($handle);

        return response("\xEF\xBB\xBF".$isi, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_import_nilai.csv"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /* ========================================================= Publikasi */

    public function terbitkan(Request $request)
    {
        Gate::authorize('terbitkan', NilaiSantri::class);
        abort_unless($request->user()->bisa('akademik.terbit'), 403);

        $konteks = $this->konteks($request);
        $idSantri = Akademik::santriQuery($request->user(), $konteks['jenjang'])
            ->where('kelas', $konteks['kelas'])
            ->pluck('id')
            ->all();

        $jumlah = NilaiSantri::query()
            ->whereIn('santri_id', $idSantri)
            ->where('jenjang', $konteks['jenjang'])
            ->where('kelas', $konteks['kelas'])
            ->konteks($konteks['mapel']->id, $konteks['tahun'], $konteks['semester'], $konteks['kategori'])
            ->where('status', 'draft')
            ->update([
                'status' => 'published',
                'published_at' => now(),
                'diterbitkan_oleh' => $request->user()->id,
                'updated_at' => now(),
            ]);

        $pesan = $jumlah > 0
            ? $jumlah.' nilai diterbitkan dan sekarang terlihat di portal wali santri.'
            : 'Tidak ada nilai draft pada konteks ini.';

        // Rekap (rata-rata & peringkat) ikut diterbitkan agar portal wali
        // langsung menampilkan "Rekap Rapor Akademik" tanpa langkah tambahan.
        if ($jumlah > 0 && Rapor::siap()) {
            Rapor::terbitkanRekap(
                $konteks['tahun'],
                $konteks['semester'],
                $request->user(),
                $konteks['jenjang'],
                $konteks['kelas']
            );

            $pesan .= ' Rekap rapor kelas ini ikut diperbarui.';
        }

        return redirect()
            ->route('admin.akademik.nilai.index', $this->queryKonteks($konteks))
            ->with($jumlah > 0 ? 'success' : 'info', $pesan);
    }

    /**
     * Form alasan pembukaan nilai published.
     *
     * Nilai yang sudah terbit tidak boleh berubah diam-diam: Superadmin dan
     * Admin Jenjang wajib menyebut alasan dan aksinya dicatat.
     */
    public function bukaKembaliForm(NilaiSantri $nilai)
    {
        Gate::authorize('bukaKembali', $nilai);

        abort_unless($nilai->status === 'published', 404, 'Nilai ini tidak berstatus terbit.');

        return view('dashboard.akademik.nilai.buka-kembali', [
            'nilai' => $nilai->load(['santri', 'mataPelajaran']),
        ]);
    }

    public function bukaKembali(Request $request, NilaiSantri $nilai)
    {
        Gate::authorize('bukaKembali', $nilai);

        abort_unless($nilai->status === 'published', 404, 'Nilai ini tidak berstatus terbit.');

        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'alasan.required' => 'Alasan pembukaan nilai wajib diisi.',
            'alasan.min' => 'Alasan minimal 5 karakter.',
        ]);

        $alasan = trim($data['alasan']);
        $riwayat = [
            'santri_id' => $nilai->santri_id,
            'mata_pelajaran_id' => $nilai->mata_pelajaran_id,
            'nilai' => $nilai->nilai,
            'jenjang' => $nilai->jenjang,
            'kelas' => $nilai->kelas,
            'tahun_ajaran' => $nilai->tahun_ajaran,
            'semester' => $nilai->semester,
            'kategori' => $nilai->kategori,
        ];

        $nilai->update([
            'status' => 'draft',
            'published_at' => null,
            'diterbitkan_oleh' => null,
            'diperbarui_oleh' => $request->user()->id,
        ]);

        CatatanAktivitas::catat('nilai_dibuka_kembali', $nilai, $riwayat, $alasan);

        // Rekap yang bersumber dari nilai ini harus ikut disesuaikan.
        if (Rapor::siap()) {
            Rapor::tarikRekap(
                $nilai->tahun_ajaran,
                $nilai->semester,
                $request->user(),
                $nilai->jenjang,
                $nilai->kelas
            );
        }

        return redirect()
            ->route('admin.akademik.nilai.index', $this->queryKonteksNilai($nilai))
            ->with('success', 'Nilai berhasil dibuka kembali menjadi draft. Alasan tercatat di log aktivitas.');
    }

    /* ============================================================= Helper */

    private function filter(Request $request): array
    {
        $user = $request->user();
        $mapelId = (int) $request->input('mata_pelajaran_id');
        $mapel = $mapelId ? MataPelajaran::with('guru')->find($mapelId) : null;

        $jenjang = Akses::jenjangSlug($user)
            ?: Jenjang::normalisasi($request->input('jenjang'))
            ?: $mapel?->jenjang;

        $kelas = trim((string) $request->input('kelas')) ?: null;
        $tahun = trim((string) $request->input('tahun_ajaran')) ?: Akademik::tahunAjaranSekarang();
        $semester = strtolower((string) $request->input('semester')) ?: Akademik::semesterSekarang();
        $kategori = strtolower((string) $request->input('kategori')) ?: 'tugas';

        if (! array_key_exists($semester, Akademik::SEMESTER)) {
            $semester = Akademik::semesterSekarang();
        }

        if (! array_key_exists($kategori, Akademik::KATEGORI)) {
            $kategori = 'tugas';
        }

        // Admin tanpa jenjang: jangan tampilkan konteks apa pun.
        if (Akses::adminTanpaJenjang($user)) {
            return [
                'jenjang' => null,
                'kelas' => null,
                'mapel' => null,
                'tahun' => $tahun,
                'semester' => $semester,
                'kategori' => $kategori,
                'mismatch' => false,
                'lengkap' => false,
            ];
        }

        $mismatch = $jenjang && $mapel && $mapel->jenjang !== $jenjang;

        return [
            'jenjang' => $jenjang,
            'kelas' => $kelas,
            'mapel' => $mapel,
            'tahun' => $tahun,
            'semester' => $semester,
            'kategori' => $kategori,
            'mismatch' => $mismatch,
            'lengkap' => $jenjang && $kelas && $mapel && ! $mismatch,
        ];
    }

    /**
     * Validasi konteks nilai dan scoping jenjang.
     *
     * @return array{jenjang:string,kelas:string,tahun:string,semester:string,kategori:string,mapel:MataPelajaran}
     */
    private function konteks(Request $request): array
    {
        $data = $request->validate([
            'jenjang' => ['nullable', 'string', 'max:100'],
            'kelas' => ['required', 'string', 'max:50'],
            'mata_pelajaran_id' => ['required', 'integer'],
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
            'kategori' => ['required', Rule::in(array_keys(Akademik::KATEGORI))],
        ], [
            'kelas.required' => 'Pilih kelas terlebih dahulu.',
            'mata_pelajaran_id.required' => 'Pilih mata pelajaran.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ]);

        $user = $request->user();

        abort_if(
            Akses::adminTanpaJenjang($user),
            403,
            'Akun admin ini belum memiliki jenjang. Hubungi Super Admin.'
        );

        $mapel = MataPelajaran::find($data['mata_pelajaran_id']);

        if (! $mapel) {
            throw ValidationException::withMessages([
                'mata_pelajaran_id' => 'Mata pelajaran tidak ditemukan.',
            ]);
        }

        $jenjang = Akses::jenjangSlug($user)
            ?: Jenjang::normalisasi($data['jenjang'] ?? '')
            ?: $mapel->jenjang;

        Gate::authorize('jenjang', [NilaiSantri::class, $jenjang]);
        abort_unless(Akses::cocokJenjang($user, $jenjang), 403, 'Jenjang ini di luar kewenangan Anda.');

        if ($mapel->jenjang !== $jenjang) {
            throw ValidationException::withMessages([
                'mata_pelajaran_id' => 'Mata pelajaran ini bukan untuk jenjang yang Anda pilih.',
            ]);
        }

        $adaSantri = Akademik::santriQuery($user, $jenjang)
            ->where('kelas', $data['kelas'])
            ->exists();

        if (! $adaSantri) {
            throw ValidationException::withMessages([
                'kelas' => 'Tidak ada santri pada kelas ini di jenjang Anda.',
            ]);
        }

        return [
            'jenjang' => $jenjang,
            'kelas' => $data['kelas'],
            'tahun' => $data['tahun_ajaran'],
            'semester' => $data['semester'],
            'kategori' => $data['kategori'],
            'mapel' => $mapel,
        ];
    }

    /** @return array<string, mixed> */
    private function queryKonteksNilai(NilaiSantri $nilai): array
    {
        return [
            'jenjang' => $nilai->jenjang,
            'kelas' => $nilai->kelas,
            'mata_pelajaran_id' => $nilai->mata_pelajaran_id,
            'tahun_ajaran' => $nilai->tahun_ajaran,
            'semester' => $nilai->semester,
            'kategori' => $nilai->kategori,
        ];
    }

    private function queryKonteks(array $konteks): array
    {
        return [
            'jenjang' => $konteks['jenjang'],
            'kelas' => $konteks['kelas'],
            'mata_pelajaran_id' => $konteks['mapel']->id,
            'tahun_ajaran' => $konteks['tahun'],
            'semester' => $konteks['semester'],
            'kategori' => $konteks['kategori'],
        ];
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
}
