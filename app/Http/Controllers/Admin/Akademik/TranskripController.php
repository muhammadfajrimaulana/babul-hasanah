<?php

namespace App\Http\Controllers\Admin\Akademik;

use App\Http\Controllers\Controller;
use App\Models\DokumenNilai;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\NilaiSantri;
use App\Models\RaporSantri;
use App\Models\Santri;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use App\Support\Unggah;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TranskripController extends Controller
{
    public function index(Request $request)
    {
        if (! Akademik::siap()) {
            return view('dashboard.akademik.belum-siap');
        }

        $user = $request->user();
        $filter = $this->filter($request);

        $daftarJenjang = $this->daftarJenjang($user);
        $kelasPerJenjang = $this->kelasPerJenjang($user, $daftarJenjang, $filter['tahun']);
        $dokumenKelas = $this->dokumenKelas($daftarJenjang, $filter['tahun'], $filter['semester']);

        foreach ($kelasPerJenjang as &$jenjang) {
            foreach ($jenjang['kelas'] as &$kelas) {
                $kelas['dokumen'] = $dokumenKelas->get($jenjang['slug'].'|'.$kelas['nama']);
            }
            unset($kelas);
        }
        unset($jenjang);

        return view('dashboard.akademik.transkrip.index', [
            'filter' => $filter,
            'daftarJenjang' => $daftarJenjang,
            'tahunPilihan' => Akademik::tahunAjaranPilihan(),
            'kelasPerJenjang' => $kelasPerJenjang,
            'batasUnggah' => Unggah::labelBatas(),
        ]);
    }

    public function show(Request $request, Santri $santri)
    {
        if (! Akademik::siap()) {
            return view('dashboard.akademik.belum-siap');
        }

        $this->pastikanAkses($santri);

        $filter = $this->filter($request, $santri);

        $dokumenTranskrip = DokumenNilai::siap()
            ? DokumenNilai::query()
                ->with('pengunggah')
                ->where('santri_id', $santri->id)
                ->orderByDesc('tahun_ajaran')
                ->orderByDesc('semester')
                ->get()
            : collect();

        $dokumenPeriode = $dokumenTranskrip->first(fn (DokumenNilai $dokumen) => $dokumen->tahun_ajaran === $filter['tahun']
            && $dokumen->semester === $filter['semester']);

        return view('dashboard.akademik.transkrip.show', [
            'santri' => $santri,
            'filter' => $filter,
            'baris' => $this->barisNilai($santri, $filter, false),
            'ringkasan' => $this->ringkasan($santri, $filter, false),
            'dokumenTranskrip' => $dokumenTranskrip,
            'dokumenPeriode' => $dokumenPeriode,
            'tahunPilihan' => Akademik::tahunAjaranPilihan(),
        ]);
    }

    /** Versi cetak: hanya nilai yang sudah terbit (dokumen resmi). */
    public function cetak(Request $request, Santri $santri)
    {
        if (! Akademik::siap()) {
            return view('dashboard.akademik.belum-siap');
        }

        $this->pastikanAkses($santri);

        $filter = $this->filter($request, $santri);

        return view('dashboard.akademik.transkrip.cetak', [
            'santri' => $santri,
            'filter' => $filter,
            'baris' => $this->barisNilai($santri, $filter, true),
            'ringkasan' => $this->ringkasan($santri, $filter, true),
        ]);
    }

    /* ======================================================= Transkrip kelas */

    /** Unggah satu PDF transkrip untuk seluruh santri pada kelas terpilih. */
    public function unggahKelas(Request $request)
    {
        $user = $request->user();
        abort_unless($user->bisa('akademik.ubah'), 403);

        if (! Akademik::siap() || ! DokumenNilai::siap()) {
            return back()->with(
                'error',
                'Tabel transkrip belum tersedia. Jalankan php artisan migrate terlebih dahulu.'
            );
        }

        $batasKb = Unggah::batasKb();
        $batasLabel = Unggah::label($batasKb);

        $data = $request->validate([
            'jenjang' => ['required', 'string', 'max:100'],
            'kelas' => ['required', 'string', 'max:50'],
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
            'judul' => ['nullable', 'string', 'max:150'],
            'file' => ['required', 'file', 'mimes:pdf', 'max:'.$batasKb],
        ], [
            'jenjang.required' => 'Jenjang wajib ditentukan.',
            'kelas.required' => 'Kelas wajib ditentukan.',
            'tahun_ajaran.required' => 'Tahun ajaran wajib dipilih.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
            'semester.required' => 'Semester wajib dipilih.',
            'file.required' => 'Pilih berkas PDF transkrip.',
            'file.mimes' => 'Transkrip harus berformat PDF.',
            'file.uploaded' => 'Ukuran PDF melebihi batas unggah server ('.$batasLabel.').',
            'file.max' => 'Ukuran PDF maksimal '.$batasLabel.'.',
        ]);

        [$slug, $kelas] = $this->jenjangKelasTerotorisasi($user, $data['jenjang'], $data['kelas']);

        $santris = Akademik::santriQuery($user, $slug)
            ->where('kelas', $kelas)
            ->orderBy('nama_lengkap')
            ->get();

        if ($santris->isEmpty()) {
            throw ValidationException::withMessages([
                'kelas' => 'Tidak ada santri pada kelas '.$kelas.' di jenjang ini.',
            ]);
        }

        $file = $request->file('file');
        $folderKelas = Str::slug($kelas) ?: 'kelas';
        $folder = 'transkrip-kelas/'.$slug.'/'.$folderKelas;
        $namaFile = 'transkrip-'.$slug.'-'.$folderKelas.'-'
            .str_replace('/', '-', $data['tahun_ajaran']).'-'.$data['semester'].'-'
            .now()->format('YmdHis').'.pdf';

        $path = $file->storeAs($folder, $namaFile, 'public');

        if (! $path) {
            return back()->with('error', 'Berkas PDF gagal disimpan. Silakan coba unggah ulang.');
        }

        $judul = trim((string) ($data['judul'] ?? ''))
            ?: 'Transkrip Nilai '.$kelas.' '.Akademik::labelSemester($data['semester']).' '.$data['tahun_ajaran'];
        $idSantri = $santris->pluck('id')->all();
        $pathLama = collect();

        try {
            DB::transaction(function () use (
                $santris, $idSantri, $slug, $kelas, $data, $judul, $path, $file, $user, &$pathLama
            ) {
                // Baris kelas ini yang santrinya sudah tidak berada di kelas
                // tersebut dibersihkan agar PDF kelas tetap satu versi.
                $usang = DokumenNilai::query()
                    ->where('jenjang', $slug)
                    ->where('kelas', $kelas)
                    ->where('tahun_ajaran', $data['tahun_ajaran'])
                    ->where('semester', $data['semester'])
                    ->where('file_path', 'like', 'transkrip-kelas/%')
                    ->whereNotIn('santri_id', $idSantri)
                    ->get();

                foreach ($usang as $row) {
                    if (filled($row->file_path)) {
                        $pathLama->push($row->file_path);
                    }

                    $row->delete();
                }

                foreach ($santris as $santri) {
                    $row = DokumenNilai::firstOrNew([
                        'santri_id' => $santri->id,
                        'tahun_ajaran' => $data['tahun_ajaran'],
                        'semester' => $data['semester'],
                    ]);

                    if ($row->exists && filled($row->file_path) && $row->file_path !== $path) {
                        $pathLama->push($row->file_path);
                    }

                    $row->fill([
                        'jenjang' => $slug,
                        'kelas' => $kelas,
                        'judul' => $judul,
                        'file_path' => $path,
                        'file_name' => mb_substr($file->getClientOriginalName(), 0, 200),
                        'file_size' => (int) $file->getSize(),
                        'status' => 'draft',
                        'diunggah_oleh' => $user->id,
                        'published_at' => null,
                    ]);

                    $row->save();
                }
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);

            throw $e;
        }

        foreach ($pathLama->unique() as $lama) {
            if ($lama !== $path && ! DokumenNilai::query()->where('file_path', $lama)->exists()) {
                Storage::disk('public')->delete($lama);
            }
        }

        CatatanAktivitas::catat('transkrip_kelas_diunggah', null, [
            'jenjang' => $slug,
            'kelas' => $kelas,
            'tahun_ajaran' => $data['tahun_ajaran'],
            'semester' => $data['semester'],
            'jumlah_santri' => $santris->count(),
            'file' => $file->getClientOriginalName(),
        ]);

        return back()->with(
            'success',
            'PDF transkrip kelas '.$kelas.' berhasil diunggah sebagai draft. Tekan "Kirim ke Wali Santri" agar wali dapat membukanya.'
        );
    }

    /** Terbitkan PDF transkrip kelas agar terlihat di portal wali santri. */
    public function kirimKelas(Request $request)
    {
        $user = $request->user();
        abort_unless($user->bisa('akademik.ubah'), 403);

        if (! DokumenNilai::siap()) {
            return back()->with(
                'error',
                'Tabel transkrip belum tersedia. Jalankan php artisan migrate terlebih dahulu.'
            );
        }

        $data = $request->validate([
            'jenjang' => ['required', 'string', 'max:100'],
            'kelas' => ['required', 'string', 'max:50'],
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
        ], [
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ]);

        [$slug, $kelas] = $this->jenjangKelasTerotorisasi($user, $data['jenjang'], $data['kelas']);

        $santris = Akademik::santriQuery($user, $slug)
            ->where('kelas', $kelas)
            ->orderBy('nama_lengkap')
            ->get();

        if ($santris->isEmpty()) {
            return back()->with('error', 'Tidak ada santri pada kelas '.$kelas.' di jenjang ini.');
        }

        $idSantri = $santris->pluck('id')->all();

        $sumber = DokumenNilai::query()
            ->whereIn('santri_id', $idSantri)
            ->where('tahun_ajaran', $data['tahun_ajaran'])
            ->where('semester', $data['semester'])
            ->where('file_path', 'like', 'transkrip-kelas/%')
            ->orderByDesc('updated_at')
            ->first();

        if (! $sumber || ! Storage::disk('public')->exists($sumber->file_path)) {
            return back()->with(
                'error',
                'PDF transkrip kelas '.$kelas.' belum diunggah atau berkasnya tidak ditemukan. Unggah PDF terlebih dahulu.'
            );
        }

        $pathLama = collect();

        DB::transaction(function () use (
            $santris, $slug, $kelas, $data, $sumber, &$pathLama
        ) {
            foreach ($santris as $santri) {
                $row = DokumenNilai::firstOrNew([
                    'santri_id' => $santri->id,
                    'tahun_ajaran' => $data['tahun_ajaran'],
                    'semester' => $data['semester'],
                ]);

                if ($row->exists && filled($row->file_path) && $row->file_path !== $sumber->file_path) {
                    $pathLama->push($row->file_path);
                }

                $row->fill([
                    'jenjang' => $slug,
                    'kelas' => $kelas,
                    'judul' => $sumber->judul,
                    'file_path' => $sumber->file_path,
                    'file_name' => $sumber->file_name,
                    'file_size' => (int) $sumber->file_size,
                    'status' => 'published',
                    'diunggah_oleh' => $row->diunggah_oleh ?: $sumber->diunggah_oleh,
                    'published_at' => now(),
                ]);

                $row->save();
            }
        });

        foreach ($pathLama->unique() as $lama) {
            if ($lama !== $sumber->file_path && ! DokumenNilai::query()->where('file_path', $lama)->exists()) {
                Storage::disk('public')->delete($lama);
            }
        }

        CatatanAktivitas::catat('transkrip_kelas_dikirim', null, [
            'jenjang' => $slug,
            'kelas' => $kelas,
            'tahun_ajaran' => $data['tahun_ajaran'],
            'semester' => $data['semester'],
            'jumlah_santri' => $santris->count(),
            'file' => $sumber->file_name,
        ]);

        return back()->with(
            'success',
            'Transkrip kelas '.$kelas.' berhasil dikirim ke portal wali santri dan sekarang dapat diunduh wali.'
        );
    }

    /** Hapus PDF transkrip kelas beserta salinan datanya untuk seluruh santri. */
    public function hapusKelas(Request $request)
    {
        $user = $request->user();
        abort_unless($user->bisa('akademik.ubah'), 403);

        if (! DokumenNilai::siap()) {
            return back()->with(
                'error',
                'Tabel transkrip belum tersedia. Jalankan php artisan migrate terlebih dahulu.'
            );
        }

        $data = $request->validate([
            'jenjang' => ['required', 'string', 'max:100'],
            'kelas' => ['required', 'string', 'max:50'],
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
        ], [
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ]);

        [$slug, $kelas] = $this->jenjangKelasTerotorisasi($user, $data['jenjang'], $data['kelas']);

        $rows = DokumenNilai::query()
            ->where('jenjang', $slug)
            ->where('kelas', $kelas)
            ->where('tahun_ajaran', $data['tahun_ajaran'])
            ->where('semester', $data['semester'])
            ->where('file_path', 'like', 'transkrip-kelas/%')
            ->get();

        if ($rows->isEmpty()) {
            return back()->with('error', 'Belum ada PDF transkrip kelas '.$kelas.' pada periode ini.');
        }

        $paths = $rows->pluck('file_path')->filter()->unique();
        $jumlah = $rows->pluck('santri_id')->unique()->count();

        foreach ($rows as $row) {
            $row->delete();
        }

        foreach ($paths as $path) {
            if (! DokumenNilai::query()->where('file_path', $path)->exists()) {
                Storage::disk('public')->delete($path);
            }
        }

        CatatanAktivitas::catat('transkrip_kelas_dihapus', null, [
            'jenjang' => $slug,
            'kelas' => $kelas,
            'tahun_ajaran' => $data['tahun_ajaran'],
            'semester' => $data['semester'],
            'jumlah_santri' => $jumlah,
        ]);

        return back()->with(
            'success',
            'PDF transkrip kelas '.$kelas.' berhasil dihapus. Wali tidak dapat membukanya lagi.'
        );
    }

    /* ==================================================== Kelola kelas */

    /** Tambah kelas pada kategori jenjang di halaman transkrip. */
    public function storeKelas(Request $request)
    {
        $user = $request->user();
        abort_unless($user->bisa('akademik.ubah'), 403);

        if (! Akademik::siap() || ! Kelas::siap()) {
            return back()->with(
                'error',
                'Tabel kelas belum tersedia. Jalankan php artisan migrate terlebih dahulu.'
            );
        }

        $data = $request->validate([
            'jenjang' => ['required', 'string', 'max:100'],
            'nama' => ['required', 'string', 'max:50'],
            'tingkat' => ['nullable', 'integer', 'min:1', 'max:12'],
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
        ], [
            'jenjang.required' => 'Jenjang wajib ditentukan.',
            'nama.required' => 'Nama kelas wajib diisi.',
            'nama.max' => 'Nama kelas maksimal 50 karakter.',
            'tingkat.integer' => 'Tingkat harus berupa angka.',
            'tingkat.min' => 'Tingkat minimal 1.',
            'tingkat.max' => 'Tingkat maksimal 12.',
            'tahun_ajaran.required' => 'Tahun ajaran wajib dipilih.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ]);

        [$slug, $nama] = $this->jenjangKelasTerotorisasi($user, $data['jenjang'], $data['nama']);
        $tahun = $data['tahun_ajaran'];

        $duplikat = Kelas::query()
            ->where('jenjang', $slug)
            ->where('tahun_ajaran', $tahun)
            ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
            ->exists();

        if (! $duplikat) {
            $duplikat = Akademik::santriQuery($user, $slug)
                ->whereRaw('LOWER(TRIM(kelas)) = ?', [mb_strtolower($nama)])
                ->exists();
        }

        if ($duplikat) {
            throw ValidationException::withMessages([
                'nama' => 'Kelas '.$nama.' sudah ada di jenjang ini untuk tahun ajaran '.$tahun.'.',
            ]);
        }

        $kelas = Kelas::create([
            'jenjang' => $slug,
            'nama' => $nama,
            'tingkat' => $data['tingkat'] ?? null,
            'tahun_ajaran' => $tahun,
            'wali_kelas_id' => null,
            'aktif' => true,
        ]);

        CatatanAktivitas::catat('buat_kelas', $kelas, [
            'jenjang' => $slug,
            'nama' => $nama,
            'tingkat' => $kelas->tingkat,
            'tahun_ajaran' => $tahun,
            'sumber' => 'transkrip',
        ]);

        return back()->with(
            'success',
            'Kelas '.$nama.' berhasil ditambahkan pada jenjang '.Jenjang::label($slug).'.'
        );
    }

    /** Ubah nama/tingkat kelas dan sesuaikan data santri pada kelas tersebut. */
    public function updateKelas(Request $request)
    {
        $user = $request->user();
        abort_unless($user->bisa('akademik.ubah'), 403);

        if (! Akademik::siap() || ! Kelas::siap()) {
            return back()->with(
                'error',
                'Tabel kelas belum tersedia. Jalankan php artisan migrate terlebih dahulu.'
            );
        }

        $data = $request->validate([
            'kelas_id' => ['nullable', 'integer'],
            'jenjang' => ['required', 'string', 'max:100'],
            'nama_lama' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:50'],
            'tingkat' => ['nullable', 'integer', 'min:1', 'max:12'],
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
        ], [
            'jenjang.required' => 'Jenjang wajib ditentukan.',
            'nama_lama.required' => 'Nama kelas sebelumnya tidak ditemukan.',
            'nama.required' => 'Nama kelas wajib diisi.',
            'nama.max' => 'Nama kelas maksimal 50 karakter.',
            'tingkat.integer' => 'Tingkat harus berupa angka.',
            'tingkat.min' => 'Tingkat minimal 1.',
            'tingkat.max' => 'Tingkat maksimal 12.',
            'tahun_ajaran.required' => 'Tahun ajaran wajib dipilih.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ]);

        [$slug, $namaLama] = $this->jenjangKelasTerotorisasi($user, $data['jenjang'], $data['nama_lama']);
        $nama = trim($data['nama']);

        if ($nama === '') {
            throw ValidationException::withMessages([
                'nama' => 'Nama kelas wajib diisi.',
            ]);
        }

        $tahun = $data['tahun_ajaran'];
        $kelas = null;

        if (! empty($data['kelas_id'])) {
            $kelas = Kelas::find($data['kelas_id']);

            if (! $kelas) {
                return back()->with('error', 'Data kelas tidak ditemukan.');
            }

            $slugModel = Jenjang::normalisasi($kelas->jenjang) ?: $kelas->jenjang;
            [$slug] = $this->jenjangKelasTerotorisasi($user, $slugModel, $kelas->nama);
            $namaLama = (string) $kelas->nama;
            $tahun = (string) ($kelas->tahun_ajaran ?: $tahun);
        } else {
            $kelas = Kelas::query()
                ->where('jenjang', $slug)
                ->where('tahun_ajaran', $tahun)
                ->whereRaw('LOWER(nama) = ?', [mb_strtolower($namaLama)])
                ->first();

            if ($kelas) {
                $namaLama = (string) $kelas->nama;
                $tahun = (string) ($kelas->tahun_ajaran ?: $tahun);
            } else {
                $adaSantri = Akademik::santriQuery($user, $slug)
                    ->whereRaw('LOWER(TRIM(kelas)) = ?', [mb_strtolower($namaLama)])
                    ->exists();

                if (! $adaSantri) {
                    return back()->with('error', 'Kelas '.$namaLama.' tidak ditemukan pada jenjang ini.');
                }
            }
        }

        $duplikatMaster = Kelas::query()
            ->where('jenjang', $slug)
            ->where('tahun_ajaran', $tahun)
            ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
            ->when($kelas, fn ($q) => $q->whereKeyNot($kelas->getKey()))
            ->exists();

        if ($duplikatMaster) {
            throw ValidationException::withMessages([
                'nama' => 'Kelas '.$nama.' sudah ada di jenjang ini untuk tahun ajaran '.$tahun.'.',
            ]);
        }

        if (mb_strtolower($nama) !== mb_strtolower($namaLama)) {
            $bentrokSantri = Akademik::santriQuery($user, $slug)
                ->whereRaw('LOWER(TRIM(kelas)) = ?', [mb_strtolower($nama)])
                ->exists();

            if ($bentrokSantri) {
                throw ValidationException::withMessages([
                    'nama' => 'Kelas '.$nama.' sudah dipakai santri lain di jenjang ini.',
                ]);
            }
        }

        DB::transaction(function () use ($data, $slug, $namaLama, $nama, $tahun, $user, &$kelas) {
            if (! $kelas) {
                $kelas = Kelas::create([
                    'jenjang' => $slug,
                    'nama' => $nama,
                    'tingkat' => $data['tingkat'] ?? null,
                    'tahun_ajaran' => $tahun,
                    'wali_kelas_id' => null,
                    'aktif' => true,
                ]);
            } else {
                $kelas->update([
                    'nama' => $nama,
                    'tingkat' => $data['tingkat'] ?? null,
                ]);
            }

            $santris = Akademik::santriQuery($user, $slug)
                ->where(function ($q) use ($kelas, $namaLama) {
                    $q->where('kelas_id', $kelas->id)
                        ->orWhereRaw('LOWER(TRIM(kelas)) = ?', [mb_strtolower($namaLama)]);
                })
                ->get();

            foreach ($santris as $santri) {
                $santri->update([
                    'kelas' => $nama,
                    'kelas_id' => $kelas->id,
                ]);
            }

            if ($nama !== $namaLama) {
                NilaiSantri::query()
                    ->where('jenjang', $slug)
                    ->where('kelas', $namaLama)
                    ->update(['kelas' => $nama]);

                if (DokumenNilai::siap()) {
                    DokumenNilai::query()
                        ->where('jenjang', $slug)
                        ->where('kelas', $namaLama)
                        ->update(['kelas' => $nama]);
                }

                if (RaporSantri::siap()) {
                    RaporSantri::query()
                        ->where('jenjang', $slug)
                        ->where('kelas', $namaLama)
                        ->update(['kelas' => $nama]);
                }

                if (Schema::hasTable('jadwal_pelajaran')) {
                    JadwalPelajaran::query()
                        ->where('jenjang', $slug)
                        ->where('kelas', $namaLama)
                        ->update(['kelas' => $nama]);
                }
            }
        });

        CatatanAktivitas::catat('ubah_kelas', $kelas, [
            'jenjang' => $slug,
            'nama_lama' => $namaLama,
            'nama_baru' => $nama,
            'tingkat' => $data['tingkat'] ?? null,
            'tahun_ajaran' => $tahun,
            'sumber' => 'transkrip',
        ]);

        return back()->with(
            'success',
            $nama !== $namaLama
                ? 'Kelas '.$namaLama.' berhasil diubah menjadi '.$nama.'.'
                : 'Kelas '.$nama.' berhasil diperbarui.'
        );
    }

    /** Hapus kelas yang tidak memiliki santri pada kategori jenjang. */
    public function destroyKelas(Request $request)
    {
        $user = $request->user();
        abort_unless($user->bisa('akademik.ubah'), 403);

        if (! Akademik::siap() || ! Kelas::siap()) {
            return back()->with(
                'error',
                'Tabel kelas belum tersedia. Jalankan php artisan migrate terlebih dahulu.'
            );
        }

        $data = $request->validate([
            'kelas_id' => ['nullable', 'integer'],
            'jenjang' => ['required', 'string', 'max:100'],
            'nama' => ['required', 'string', 'max:50'],
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
        ], [
            'jenjang.required' => 'Jenjang wajib ditentukan.',
            'nama.required' => 'Nama kelas wajib ditentukan.',
            'tahun_ajaran.required' => 'Tahun ajaran wajib dipilih.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ]);

        [$slug, $nama] = $this->jenjangKelasTerotorisasi($user, $data['jenjang'], $data['nama']);
        $tahun = $data['tahun_ajaran'];
        $kelas = null;

        if (! empty($data['kelas_id'])) {
            $kelas = Kelas::find($data['kelas_id']);

            if (! $kelas) {
                return back()->with('error', 'Data kelas tidak ditemukan.');
            }

            $slugModel = Jenjang::normalisasi($kelas->jenjang) ?: $kelas->jenjang;
            [$slug] = $this->jenjangKelasTerotorisasi($user, $slugModel, $kelas->nama);
            $nama = (string) $kelas->nama;
            $tahun = (string) ($kelas->tahun_ajaran ?: $tahun);
        } else {
            $kelas = Kelas::query()
                ->where('jenjang', $slug)
                ->where('tahun_ajaran', $tahun)
                ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
                ->first();

            if ($kelas) {
                $nama = (string) $kelas->nama;
                $tahun = (string) ($kelas->tahun_ajaran ?: $tahun);
            }
        }

        $jumlahSantri = Akademik::santriQuery($user, $slug)
            ->where(function ($q) use ($kelas, $nama) {
                if ($kelas) {
                    $q->where('kelas_id', $kelas->id)
                        ->orWhereRaw('LOWER(TRIM(kelas)) = ?', [mb_strtolower($nama)]);
                } else {
                    $q->whereRaw('LOWER(TRIM(kelas)) = ?', [mb_strtolower($nama)]);
                }
            })
            ->count();

        if ($jumlahSantri > 0) {
            return back()->with(
                'error',
                'Kelas '.$nama.' masih memiliki '.$jumlahSantri.' santri. Pindahkan santri atau ubah kelasnya terlebih dahulu sebelum menghapus kelas.'
            );
        }

        if (! $kelas) {
            return back()->with('error', 'Kelas '.$nama.' tidak ditemukan atau sudah dihapus.');
        }

        if (Schema::hasTable('jadwal_pelajaran')) {
            $punyaJadwal = JadwalPelajaran::query()
                ->where('jenjang', $slug)
                ->where('kelas', $nama)
                ->exists();

            if ($punyaJadwal) {
                return back()->with(
                    'error',
                    'Kelas '.$nama.' masih dipakai pada jadwal pelajaran. Ubah atau hapus jadwal terkait terlebih dahulu.'
                );
            }
        }

        $kelas->delete();

        CatatanAktivitas::catat('hapus_kelas', null, [
            'jenjang' => $slug,
            'nama' => $nama,
            'tahun_ajaran' => $tahun,
            'sumber' => 'transkrip',
        ]);

        return back()->with(
            'success',
            'Kelas '.$nama.' berhasil dihapus dari jenjang '.Jenjang::label($slug).'.'
        );
    }

    /* ============================================================= Helper */

    private function filter(Request $request, ?Santri $santri = null): array
    {
        $user = $request->user();
        $jenjang = Akses::jenjangSlug($user)
            ?: Jenjang::normalisasi($request->input('jenjang'))
            ?: Jenjang::normalisasi($santri?->jenjang_pendidikan);

        $tahun = trim((string) $request->input('tahun_ajaran'));
        $semester = strtolower((string) $request->input('semester'));

        if ($santri && ($tahun === '' || ! array_key_exists($semester, Akademik::SEMESTER))) {
            $terakhir = NilaiSantri::query()
                ->where('santri_id', $santri->id)
                ->orderByDesc('tahun_ajaran')
                ->orderByDesc('semester')
                ->first();

            $tahun = $tahun ?: ($terakhir?->tahun_ajaran ?? Akademik::tahunAjaranSekarang());
            $semester = array_key_exists($semester, Akademik::SEMESTER)
                ? $semester
                : ($terakhir?->semester ?? Akademik::semesterSekarang());
        }

        $tahun = $tahun ?: Akademik::tahunAjaranSekarang();
        $semester = array_key_exists($semester, Akademik::SEMESTER)
            ? $semester
            : Akademik::semesterSekarang();

        return [
            'jenjang' => $jenjang,
            'kelas' => trim((string) $request->input('kelas')) ?: null,
            'tahun' => $tahun,
            'semester' => $semester,
        ];
    }

    private function pastikanAkses(Santri $santri): void
    {
        abort_if(
            Akses::adminTanpaJenjang(auth()->user()),
            403,
            'Akun admin ini belum memiliki jenjang. Hubungi Super Admin.'
        );

        abort_unless(
            Akses::cocokJenjang(auth()->user(), $santri->jenjang_pendidikan),
            403,
            'Data santri ini berada di luar jenjang yang Anda tangani.'
        );
    }

    /**
     * Pastikan jenjang yang dikirim berada dalam kewenangan admin.
     *
     * @return array{0: string, 1: string}
     */
    private function jenjangKelasTerotorisasi($user, string $jenjang, string $kelas): array
    {
        $slug = Jenjang::normalisasi($jenjang);
        $tersedia = collect($this->daftarJenjang($user))->pluck('slug')->all();

        abort_unless(
            $slug && in_array($slug, $tersedia, true),
            403,
            'Jenjang ini di luar kewenangan Anda.'
        );

        $kelas = trim($kelas);

        if ($kelas === '') {
            throw ValidationException::withMessages([
                'kelas' => 'Kelas wajib ditentukan.',
            ]);
        }

        return [$slug, $kelas];
    }

    /**
     * Daftar kelas per jenjang beserta jumlah santri untuk panel unggah PDF.
     *
     * Kelas berasal dari data santri pada jenjang tersebut ditambah kelas
     * yang dikelola pada tahun ajaran terpilih (termasuk kelas tanpa santri).
     *
     * @param  array<int, array<string, mixed>>  $daftarJenjang
     * @return array<int, array<string, mixed>>
     */
    private function kelasPerJenjang($user, array $daftarJenjang, string $tahun): array
    {
        $hasil = [];

        $slugJenjang = collect($daftarJenjang)->pluck('slug')->filter()->values()->all();

        $kelasMaster = Kelas::siap() && $slugJenjang !== []
            ? Kelas::query()
                ->whereIn('jenjang', $slugJenjang)
                ->where('tahun_ajaran', $tahun)
                ->where('aktif', true)
                ->orderBy('nama')
                ->get()
                ->groupBy('jenjang')
            : collect();

        foreach ($daftarJenjang as $jenjang) {
            $slug = (string) ($jenjang['slug'] ?? '');

            if ($slug === '') {
                continue;
            }

            $peta = [];

            $barisSantri = Akademik::santriQuery($user, $slug)
                ->whereNotNull('kelas')
                ->where('kelas', '!=', '')
                ->selectRaw('kelas, COUNT(*) as jumlah_santri')
                ->groupBy('kelas')
                ->orderBy('kelas')
                ->get();

            foreach ($barisSantri as $row) {
                $nama = (string) $row->kelas;

                if ($nama === '') {
                    continue;
                }

                $peta[$nama] = [
                    'id' => null,
                    'nama' => $nama,
                    'jumlah' => (int) $row->jumlah_santri,
                    'tingkat' => null,
                    'tahun_ajaran' => null,
                    'dokumen' => null,
                ];
            }

            foreach (($kelasMaster->get($slug) ?? collect()) as $master) {
                $nama = (string) $master->nama;

                if ($nama === '') {
                    continue;
                }

                if (isset($peta[$nama])) {
                    $peta[$nama]['id'] = $master->id;
                    $peta[$nama]['tingkat'] = $master->tingkat;
                    $peta[$nama]['tahun_ajaran'] = $master->tahun_ajaran;
                } else {
                    $peta[$nama] = [
                        'id' => $master->id,
                        'nama' => $nama,
                        'jumlah' => 0,
                        'tingkat' => $master->tingkat,
                        'tahun_ajaran' => $master->tahun_ajaran,
                        'dokumen' => null,
                    ];
                }
            }

            uksort($peta, 'strnatcasecmp');

            $hasil[] = [
                'slug' => $slug,
                'kode' => (string) ($jenjang['kode'] ?? strtoupper($slug)),
                'nama' => (string) ($jenjang['nama'] ?? $slug),
                'ikon' => (string) ($jenjang['ikon'] ?? 'fa-school'),
                'warna' => (string) ($jenjang['warna'] ?? '#047857'),
                'kelas' => array_values($peta),
            ];
        }

        return $hasil;
    }

    /**
     * Ringkasan PDF transkrip per kelas pada periode terpilih.
     *
     * @param  array<int, array<string, mixed>>  $daftarJenjang
     * @return Collection<string, array<string, mixed>>
     */
    private function dokumenKelas(array $daftarJenjang, string $tahun, string $semester): Collection
    {
        $slugs = collect($daftarJenjang)->pluck('slug')->filter()->values()->all();

        if (! DokumenNilai::siap() || $slugs === []) {
            return collect();
        }

        return DokumenNilai::query()
            ->with('pengunggah')
            ->whereIn('jenjang', $slugs)
            ->where('tahun_ajaran', $tahun)
            ->where('semester', $semester)
            ->where('file_path', 'like', 'transkrip-kelas/%')
            ->get()
            ->groupBy(fn (DokumenNilai $dokumen) => $dokumen->jenjang.'|'.$dokumen->kelas)
            ->map(function (Collection $rows) {
                /** @var DokumenNilai $terbaru */
                $terbaru = $rows->sortByDesc('updated_at')->first();
                $terbit = $rows->firstWhere('status', 'published');

                return [
                    'file_path' => $terbaru->file_path,
                    'judul' => $terbaru->judul,
                    'file_name' => $terbaru->file_name,
                    'ukuran' => $terbaru->ukuranManusia(),
                    'pengunggah' => $terbaru->pengunggah?->name,
                    'diunggah_pada' => $terbaru->updated_at,
                    'dikirim_pada' => $terbit?->published_at,
                    'status' => $rows->every(fn (DokumenNilai $row) => $row->status === 'published')
                        ? 'published'
                        : 'draft',
                    'jumlah' => $rows->pluck('santri_id')->unique()->count(),
                ];
            });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function barisNilai(Santri $santri, array $filter, bool $hanyaTerbit): array
    {
        $query = NilaiSantri::query()
            ->with('mataPelajaran.guru')
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran', $filter['tahun'])
            ->where('semester', $filter['semester']);

        if ($hanyaTerbit) {
            $query->where('status', 'published');
        }

        $semua = $query->get()->groupBy('mata_pelajaran_id');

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
                'ada_draft' => $grup->contains(fn ($n) => $n->status !== 'published'),
            ];
        })->sortBy(fn ($r) => $r['mapel']?->nama)->values()->all();
    }

    private function ringkasan(Santri $santri, array $filter, bool $hanyaTerbit): array
    {
        $query = NilaiSantri::query()
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran', $filter['tahun'])
            ->where('semester', $filter['semester']);

        if ($hanyaTerbit) {
            $query->where('status', 'published');
        }

        $nilai = $query->get();

        return [
            'rata' => $nilai->avg('nilai'),
            'predikat' => Akademik::predikat($nilai->avg('nilai')),
            'mapel' => $nilai->pluck('mata_pelajaran_id')->unique()->count(),
            'kkm' => $nilai->filter(fn ($n) => (float) $n->nilai >= (float) ($n->mataPelajaran?->kkm ?? 70))->count(),
        ];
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
