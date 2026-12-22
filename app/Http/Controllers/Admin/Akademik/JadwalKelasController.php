<?php

namespace App\Http\Controllers\Admin\Akademik;

use App\Http\Controllers\Controller;
use App\Models\JadwalKelas;
use App\Models\User;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use App\Support\Unggah;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Arsip Jadwal Kelas (PDF) per jenjang, kelas, tahun ajaran, dan semester.
 *
 * Berkas disimpan di disk privat `local` dan hanya dilayani lewat controller
 * agar pembatasan akses per jenjang tetap berlaku saat Lihat/Unduh.
 */
class JadwalKelasController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', JadwalKelas::class);

        $user = auth()->user();
        $jenjangAdmin = Akses::jenjangSlug($user);
        $tahunAktif = Akademik::tahunAjaranAktif();

        $daftarJenjang = $this->daftarJenjangUntukUser($user, $jenjangAdmin);
        $slugJenjang = array_map(static fn (array $j): string => (string) $j['slug'], $daftarJenjang);
        $filters = $this->filterDariRequest($request, $daftarJenjang, $jenjangAdmin);

        $galatMuat = null;
        $jadwalData = [];

        if (! JadwalKelas::siap()) {
            $galatMuat = 'Tabel jadwal kelas belum tersedia. Jalankan migrasi database terlebih dahulu.';
        } else {
            try {
                $query = JadwalKelas::query()
                    ->with(['pengunggah:id,name', 'pengubah:id,name'])
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id');

                if (Akses::dibatasiJenjang($user)) {
                    $query->where('jenjang', $jenjangAdmin ?: '__tidak_ada__');
                }

                foreach ($query->get() as $row) {
                    $jadwalData[] = $this->barisJadwal($row);
                }
            } catch (\Throwable $e) {
                report($e);
                $galatMuat = 'Terjadi kesalahan saat memuat jadwal kelas. Periksa koneksi database lalu muat ulang halaman.';
                $jadwalData = [];
            }
        }

        $tahunPilihan = Akademik::tahunAjaranPilihan();
        foreach (array_merge(array_column($jadwalData, 'tahun_ajaran'), [$tahunAktif]) as $tahun) {
            if (is_string($tahun) && $tahun !== '' && ! in_array($tahun, $tahunPilihan, true)) {
                $tahunPilihan[] = $tahun;
            }
        }
        rsort($tahunPilihan);

        return view('dashboard.akademik.jadwal-kelas.index', [
            'daftarJenjang' => $daftarJenjang,
            'kelasOptions' => $this->opsiKelas($user, $slugJenjang, $jadwalData),
            'jadwalData' => $jadwalData,
            'tahunAjaran' => $tahunAktif,
            'tahunPilihan' => array_values(array_unique($tahunPilihan)),
            'semesterOptions' => Akademik::SEMESTER,
            'semesterAktif' => Akademik::semesterSekarang(),
            'jenjangAdmin' => $jenjangAdmin,
            'filters' => $filters,
            'bolehUbah' => $user->can('create', JadwalKelas::class),
            'galatMuat' => $galatMuat,
            'batasKb' => Unggah::batasKb(),
            'batasLabel' => Unggah::labelBatas(),
            'peranLabel' => Akses::label($user->role),
            'namaInstansi' => Akses::namaJenjang($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', JadwalKelas::class);

        if (! JadwalKelas::siap()) {
            return redirect()->route('admin.akademik.jadwal-kelas.index')->with(
                'error',
                'Tabel jadwal kelas belum tersedia. Jalankan migrasi database terlebih dahulu.'
            );
        }

        $user = auth()->user();
        $data = $this->validasiUpload($request, true);

        $slug = Jenjang::normalisasi((string) $data['jenjang']);
        if (! $slug) {
            throw ValidationException::withMessages([
                'jenjang' => 'Jenjang yang dipilih tidak dikenali.',
            ]);
        }

        if (Akses::dibatasiJenjang($user)) {
            $adminSlug = Akses::jenjangSlug($user);
            if (! $adminSlug) {
                abort(403, 'Akun Admin Jenjang belum memiliki jenjang.');
            }
            if ($slug !== $adminSlug) {
                abort(403, 'Anda tidak berhak mengunggah jadwal untuk jenjang lain.');
            }
            $slug = $adminSlug;
        }

        $kelas = $this->rapikanKelas((string) $data['kelas']);
        if ($kelas === '') {
            throw ValidationException::withMessages(['kelas' => 'Kelas wajib diisi.']);
        }

        $opsiKelas = $this->daftarKelasJenjang($user, $slug);
        if ($opsiKelas !== [] && ! in_array(mb_strtolower($kelas), array_map('mb_strtolower', $opsiKelas), true)) {
            throw ValidationException::withMessages([
                'kelas' => 'Kelas "'.$kelas.'" tidak tersedia di jenjang ini. Pilih kelas dari daftar yang tersedia.',
            ]);
        }

        $this->pastikanBelumDuplikat($slug, $kelas, (string) $data['tahun_ajaran'], (string) $data['semester']);

        $file = $request->file('file');
        $namaAsli = $this->namaFileAsli($file->getClientOriginalName());
        $folder = 'jadwal-kelas/'.$slug;
        $namaSimpan = 'jadwal-'.$slug.'-'.(Str::slug($kelas) ?: 'kelas').'-'
            .str_replace('/', '-', (string) $data['tahun_ajaran']).'-'.$data['semester'].'-'
            .now()->format('YmdHis').'-'.Str::lower(Str::random(6)).'.pdf';

        $path = $file->storeAs($folder, $namaSimpan, 'local');
        if (! $path) {
            return back()->withInput()->with('error', 'Berkas PDF gagal disimpan. Silakan coba unggah ulang.');
        }

        $judul = trim((string) ($data['judul'] ?? ''));
        if ($judul === '') {
            $judul = $this->judulOtomatis($slug, $kelas, (string) $data['semester'], (string) $data['tahun_ajaran']);
        }

        try {
            $jadwal = JadwalKelas::create([
                'jenjang' => $slug,
                'kelas' => $kelas,
                'judul' => Str::limit($judul, 180, ''),
                'tahun_ajaran' => (string) $data['tahun_ajaran'],
                'semester' => (string) $data['semester'],
                'file_path' => $path,
                'file_name' => $namaAsli,
                'file_size' => (int) $file->getSize(),
                'mime_type' => $file->getClientMimeType() ?: 'application/pdf',
                'jumlah_unduh' => 0,
                'jumlah_lihat' => 0,
                'uploaded_by' => $user->id,
                'updated_by' => $user->id,
            ]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);

            if ($this->galatDuplikat($e)) {
                throw ValidationException::withMessages([
                    'kelas' => 'Jadwal untuk kelas '.$kelas.' periode ini sudah ada. Gunakan tombol Ganti pada baris tersebut untuk memperbarui berkas.',
                ]);
            }

            report($e);

            return back()->withInput()->with(
                'error',
                'Jadwal kelas gagal disimpan. Periksa koneksi database lalu coba lagi.'
            );
        }

        CatatanAktivitas::catat('jadwal_kelas_diunggah', $jadwal, [
            'jenjang' => $slug,
            'kelas' => $kelas,
            'tahun_ajaran' => (string) $data['tahun_ajaran'],
            'semester' => (string) $data['semester'],
            'judul' => $jadwal->judul,
            'file' => $namaAsli,
            'ukuran' => (int) $file->getSize(),
        ]);

        return $this->kembaliKeIndex(
            $request,
            'Jadwal kelas '.$kelas.' ('.Akademik::labelSemester((string) $data['semester']).' '.$data['tahun_ajaran'].') berhasil diunggah.'
        );
    }

    public function update(Request $request, JadwalKelas $jadwalKelas): RedirectResponse
    {
        $this->authorize('update', $jadwalKelas);

        if (! JadwalKelas::siap()) {
            return redirect()->route('admin.akademik.jadwal-kelas.index')->with(
                'error',
                'Tabel jadwal kelas belum tersedia. Jalankan migrasi database terlebih dahulu.'
            );
        }

        $data = $this->validasiUpload($request, false);

        $file = $request->file('file');
        $namaAsli = $this->namaFileAsli($file->getClientOriginalName());
        $slug = Jenjang::normalisasi((string) $jadwalKelas->jenjang) ?: (string) $jadwalKelas->jenjang;
        $folder = 'jadwal-kelas/'.$slug;
        $namaSimpan = 'jadwal-'.$slug.'-'.(Str::slug((string) $jadwalKelas->kelas) ?: 'kelas').'-'
            .str_replace('/', '-', (string) $jadwalKelas->tahun_ajaran).'-'.$jadwalKelas->semester.'-'
            .now()->format('YmdHis').'-'.Str::lower(Str::random(6)).'.pdf';

        $pathBaru = $file->storeAs($folder, $namaSimpan, 'local');
        if (! $pathBaru) {
            return back()->withInput()->with('error', 'Berkas PDF gagal disimpan. Silakan coba unggah ulang.');
        }

        $pathLama = (string) $jadwalKelas->file_path;
        $namaLama = (string) $jadwalKelas->file_name;
        $judulLama = (string) $jadwalKelas->judul;

        $judul = trim((string) ($data['judul'] ?? ''));
        if ($judul === '') {
            $judul = $this->judulOtomatis(
                $slug,
                (string) $jadwalKelas->kelas,
                (string) $jadwalKelas->semester,
                (string) $jadwalKelas->tahun_ajaran
            );
        }

        try {
            $jadwalKelas->update([
                'judul' => Str::limit($judul, 180, ''),
                'file_path' => $pathBaru,
                'file_name' => $namaAsli,
                'file_size' => (int) $file->getSize(),
                'mime_type' => $file->getClientMimeType() ?: 'application/pdf',
                'updated_by' => auth()->id(),
            ]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($pathBaru);
            report($e);

            return back()->withInput()->with(
                'error',
                'Berkas jadwal gagal diganti. Periksa koneksi database lalu coba lagi.'
            );
        }

        if ($pathLama !== '' && $pathLama !== $pathBaru) {
            Storage::disk('local')->delete($pathLama);
        }

        CatatanAktivitas::catat('jadwal_kelas_diganti', $jadwalKelas, [
            'jenjang' => (string) $jadwalKelas->jenjang,
            'kelas' => (string) $jadwalKelas->kelas,
            'tahun_ajaran' => (string) $jadwalKelas->tahun_ajaran,
            'semester' => (string) $jadwalKelas->semester,
            'sebelum' => ['judul' => $judulLama, 'file' => $namaLama],
            'sesudah' => ['judul' => $jadwalKelas->judul, 'file' => $namaAsli],
        ]);

        return $this->kembaliKeIndex(
            $request,
            'Jadwal kelas '.$jadwalKelas->kelas.' berhasil diganti. Jumlah unduhan dan lihat tetap dipertahankan.'
        );
    }

    public function destroy(Request $request, JadwalKelas $jadwalKelas): RedirectResponse
    {
        $this->authorize('delete', $jadwalKelas);

        $info = [
            'jenjang' => (string) $jadwalKelas->jenjang,
            'kelas' => (string) $jadwalKelas->kelas,
            'tahun_ajaran' => (string) $jadwalKelas->tahun_ajaran,
            'semester' => (string) $jadwalKelas->semester,
            'judul' => (string) $jadwalKelas->judul,
            'file' => (string) $jadwalKelas->file_name,
        ];
        $path = (string) $jadwalKelas->file_path;
        $id = (int) $jadwalKelas->getKey();

        try {
            $jadwalKelas->delete();
        } catch (\Throwable $e) {
            report($e);

            return $this->kembaliKeIndex(
                $request,
                'Jadwal kelas gagal dihapus. Periksa koneksi database lalu coba lagi.',
                'error'
            );
        }

        if ($path !== '') {
            Storage::disk('local')->delete($path);
        }

        CatatanAktivitas::catat('jadwal_kelas_dihapus', null, array_merge(['jadwal_id' => $id], $info));

        return $this->kembaliKeIndex($request, 'Jadwal kelas '.$info['kelas'].' berhasil dihapus.');
    }

    public function show(JadwalKelas $jadwalKelas): BinaryFileResponse
    {
        $this->authorize('lihat', $jadwalKelas);

        $disk = Storage::disk('local');
        if (! $disk->exists((string) $jadwalKelas->file_path)) {
            abort(404, 'Berkas jadwal kelas tidak ditemukan.');
        }

        try {
            DB::table('jadwal_kelas')
                ->where('id', $jadwalKelas->getKey())
                ->increment('jumlah_lihat');
        } catch (\Throwable $e) {
            report($e);
        }

        $nama = $this->namaUnduhan($jadwalKelas);

        return response()->file($disk->path((string) $jadwalKelas->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$nama.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(JadwalKelas $jadwalKelas): BinaryFileResponse
    {
        $this->authorize('unduh', $jadwalKelas);

        $disk = Storage::disk('local');
        if (! $disk->exists((string) $jadwalKelas->file_path)) {
            abort(404, 'Berkas jadwal kelas tidak ditemukan.');
        }

        try {
            DB::table('jadwal_kelas')
                ->where('id', $jadwalKelas->getKey())
                ->increment('jumlah_unduh');
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->download(
            $disk->path((string) $jadwalKelas->file_path),
            $this->namaUnduhan($jadwalKelas),
            ['Content-Type' => 'application/pdf']
        );
    }

    /** @return array<int, array<string, mixed>> */
    private function daftarJenjangUntukUser(?User $user, ?string $jenjangAdmin): array
    {
        $daftar = Jenjang::semua();

        if ($user && Akses::dibatasiJenjang($user)) {
            $daftar = array_values(array_filter(
                $daftar,
                static fn (array $j): bool => $j['slug'] === $jenjangAdmin
            ));
        }

        return array_values(array_map(static fn (array $j): array => [
            'slug' => (string) $j['slug'],
            'kode' => (string) ($j['kode'] ?? $j['slug']),
            'nama' => (string) $j['nama'],
            'ikon' => (string) ($j['ikon'] ?? 'fa-graduation-cap'),
            'warna' => (string) ($j['warna'] ?? '#059669'),
        ], $daftar));
    }

    /**
     * @param  array<int, array<string, mixed>>  $daftarJenjang
     * @return array{jenjang: string, kelas: string, tahun_ajaran: string, semester: string, q: string}
     */
    private function filterDariRequest(Request $request, array $daftarJenjang, ?string $jenjangAdmin): array
    {
        $slugValid = array_map(static fn (array $j): string => (string) $j['slug'], $daftarJenjang);
        $jenjang = $jenjangAdmin ?: (Jenjang::normalisasi($request->input('jenjang')) ?: '');
        if ($jenjang !== '' && ! in_array($jenjang, $slugValid, true)) {
            $jenjang = $jenjangAdmin ?: '';
        }

        $semester = (string) $request->input('semester', '');
        if (! array_key_exists($semester, Akademik::SEMESTER)) {
            $semester = '';
        }

        $tahun = trim((string) $request->input('tahun_ajaran', ''));
        if ($tahun !== '' && ! preg_match('/^\d{4}\/\d{4}$/', $tahun)) {
            $tahun = '';
        }

        return [
            'jenjang' => $jenjang,
            'kelas' => trim((string) $request->input('kelas', '')),
            'tahun_ajaran' => $tahun,
            'semester' => $semester,
            'q' => trim((string) $request->input('q', '')),
        ];
    }

    /** @return array<string, mixed> */
    private function barisJadwal(JadwalKelas $row): array
    {
        $slug = Jenjang::normalisasi((string) $row->jenjang) ?: (string) $row->jenjang;
        $info = Jenjang::cari($slug);
        $dibuat = $row->created_at;
        $diperbarui = $row->updated_at ?? $dibuat;

        return [
            'id' => (int) $row->id,
            'jenjang' => $slug,
            'jenjang_kode' => (string) ($info['kode'] ?? strtoupper($slug)),
            'jenjang_label' => (string) ($info['nama'] ?? Jenjang::label($slug)),
            'jenjang_ikon' => (string) ($info['ikon'] ?? 'fa-graduation-cap'),
            'jenjang_warna' => (string) ($info['warna'] ?? '#059669'),
            'kelas' => (string) $row->kelas,
            'judul' => (string) ($row->judul ?: 'Jadwal Pelajaran '.$row->kelas),
            'tahun_ajaran' => (string) $row->tahun_ajaran,
            'semester' => (string) $row->semester,
            'semester_label' => Akademik::labelSemester((string) $row->semester),
            'file_name' => (string) $row->file_name,
            'file_size' => (int) $row->file_size,
            'file_size_label' => self::formatUkuran((int) $row->file_size),
            'jumlah_unduh' => (int) $row->jumlah_unduh,
            'jumlah_lihat' => (int) $row->jumlah_lihat,
            'pengunggah_nama' => (string) ($row->pengunggah?->name ?? 'Sistem'),
            'pengubah_nama' => (string) ($row->pengubah?->name ?? $row->pengunggah?->name ?? 'Sistem'),
            'diunggah_ts' => $dibuat?->getTimestamp() ?? 0,
            'diunggah_label' => $dibuat?->locale('id')->translatedFormat('d M Y H:i') ?? '-',
            'diperbarui_ts' => $diperbarui?->getTimestamp() ?? 0,
            'diperbarui_label' => $diperbarui?->locale('id')->translatedFormat('d M Y H:i') ?? '-',
            'lihat_url' => route('admin.akademik.jadwal-kelas.lihat', $row),
            'unduh_url' => route('admin.akademik.jadwal-kelas.unduh', $row),
            'update_url' => route('admin.akademik.jadwal-kelas.update', $row),
            'delete_url' => route('admin.akademik.jadwal-kelas.destroy', $row),
        ];
    }

    /**
     * Opsi kelas untuk form unggah: gabungan master/santri aktif dan kelas
     * yang sudah memiliki arsip jadwal.
     *
     * @param  array<int, string>  $slugJenjang
     * @param  array<int, array<string, mixed>>  $jadwalData
     * @return array<int, array{jenjang: string, nama: string}>
     */
    private function opsiKelas(?User $user, array $slugJenjang, array $jadwalData): array
    {
        $terkumpul = [];

        if ($slugJenjang !== []) {
            try {
                $peta = Akademik::petaKelas($user, $slugJenjang, null);
                foreach ($peta as $slug => $namaKelas) {
                    foreach ((array) $namaKelas as $nama) {
                        $nama = $this->rapikanKelas((string) $nama);
                        if ($nama !== '') {
                            $terkumpul[$slug.'|'.mb_strtolower($nama)] = ['jenjang' => (string) $slug, 'nama' => $nama];
                        }
                    }
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        foreach ($jadwalData as $baris) {
            $nama = $this->rapikanKelas((string) ($baris['kelas'] ?? ''));
            $slug = (string) ($baris['jenjang'] ?? '');
            if ($nama !== '' && $slug !== '') {
                $terkumpul[$slug.'|'.mb_strtolower($nama)] = ['jenjang' => $slug, 'nama' => $nama];
            }
        }

        $urutanJenjang = [];
        foreach (Jenjang::semua() as $indeks => $jenjang) {
            $urutanJenjang[(string) $jenjang['slug']] = $indeks;
        }

        $hasil = array_values($terkumpul);
        usort($hasil, static function (array $a, array $b) use ($urutanJenjang): int {
            $ua = $urutanJenjang[$a['jenjang']] ?? PHP_INT_MAX;
            $ub = $urutanJenjang[$b['jenjang']] ?? PHP_INT_MAX;
            if ($ua !== $ub) {
                return $ua <=> $ub;
            }

            return strnatcasecmp($a['nama'], $b['nama']);
        });

        return $hasil;
    }

    /** @return array<int, string> */
    private function daftarKelasJenjang(User $user, string $slug): array
    {
        try {
            $peta = Akademik::petaKelas($user, [$slug], null);
            $nama = $peta[$slug] ?? [];
        } catch (\Throwable $e) {
            report($e);
            $nama = [];
        }

        $hasil = [];
        foreach ((array) $nama as $item) {
            $bersih = $this->rapikanKelas((string) $item);
            if ($bersih !== '') {
                $hasil[mb_strtolower($bersih)] = $bersih;
            }
        }

        return array_values($hasil);
    }

    /** @return array<string, mixed> */
    private function validasiUpload(Request $request, bool $denganIdentitas): array
    {
        $batasKb = Unggah::batasKb();
        $batasLabel = Unggah::label($batasKb);

        $aturan = [
            'judul' => ['nullable', 'string', 'max:180'],
            'file' => ['required', 'file', 'mimes:pdf', 'max:'.$batasKb],
        ];

        if ($denganIdentitas) {
            $aturan['jenjang'] = ['required', 'string', 'max:100'];
            $aturan['kelas'] = ['required', 'string', 'max:120'];
            $aturan['tahun_ajaran'] = ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'];
            $aturan['semester'] = ['required', Rule::in(array_keys(Akademik::SEMESTER))];
        }

        return $request->validate($aturan, [
            'jenjang.required' => 'Jenjang wajib dipilih.',
            'kelas.required' => 'Kelas wajib diisi.',
            'kelas.max' => 'Nama kelas maksimal 120 karakter.',
            'tahun_ajaran.required' => 'Tahun ajaran wajib dipilih.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
            'semester.required' => 'Semester wajib dipilih.',
            'file.required' => 'Pilih berkas PDF jadwal kelas.',
            'file.mimes' => 'Berkas jadwal harus berformat PDF.',
            'file.uploaded' => 'Ukuran PDF melebihi batas unggah server ('.$batasLabel.').',
            'file.max' => 'Ukuran PDF maksimal '.$batasLabel.'.',
        ]);
    }

    private function pastikanBelumDuplikat(string $slug, string $kelas, string $tahun, string $semester): void
    {
        try {
            $ada = JadwalKelas::query()
                ->where('jenjang', $slug)
                ->whereRaw('LOWER(kelas) = ?', [mb_strtolower($kelas)])
                ->where('tahun_ajaran', $tahun)
                ->where('semester', $semester)
                ->exists();
        } catch (\Throwable $e) {
            report($e);

            return;
        }

        if ($ada) {
            throw ValidationException::withMessages([
                'kelas' => 'Jadwal untuk kelas '.$kelas.' periode '.Akademik::labelSemester($semester).' '.$tahun
                    .' sudah ada. Gunakan tombol Ganti pada baris tersebut untuk memperbarui berkas.',
            ]);
        }
    }

    private function kembaliKeIndex(Request $request, string $pesan, string $tipe = 'success'): RedirectResponse
    {
        $filter = array_filter([
            'jenjang' => $request->input('filter_jenjang'),
            'kelas' => $request->input('filter_kelas'),
            'tahun_ajaran' => $request->input('filter_tahun'),
            'semester' => $request->input('filter_semester'),
            'q' => $request->input('filter_q'),
        ], static fn ($nilai): bool => is_string($nilai) && trim($nilai) !== '');

        return redirect()
            ->route('admin.akademik.jadwal-kelas.index', $filter)
            ->with($tipe, $pesan);
    }

    private function judulOtomatis(string $jenjang, string $kelas, string $semester, string $tahun): string
    {
        $slug = Jenjang::normalisasi($jenjang) ?: $jenjang;
        $info = Jenjang::cari($slug);
        $label = (string) ($info['kode'] ?? $info['nama'] ?? Jenjang::label($slug));

        return Str::limit(
            trim('Jadwal Pelajaran '.$label.' '.$kelas.' '.Akademik::labelSemester($semester).' '.$tahun),
            180,
            ''
        );
    }

    private function rapikanKelas(string $kelas): string
    {
        $kelas = preg_replace('/\s+/u', ' ', trim($kelas));

        return is_string($kelas) ? trim($kelas) : '';
    }

    private function namaFileAsli(string $nama): string
    {
        $nama = basename(str_replace('\\', '/', $nama));
        $nama = preg_replace('/[\x00-\x1F\x7F"]+/u', '', $nama) ?: '';
        $nama = trim($nama, ". \t\n\r\0\x0B");
        if ($nama === '') {
            $nama = 'jadwal-kelas.pdf';
        }
        if (! preg_match('/\.pdf$/i', $nama)) {
            $nama .= '.pdf';
        }
        if (mb_strlen($nama) > 200) {
            $nama = mb_substr($nama, 0, 196).'.pdf';
        }

        return $nama;
    }

    private function namaUnduhan(JadwalKelas $jadwal): string
    {
        $nama = trim((string) $jadwal->file_name);
        $nama = preg_replace('/[\\\\\\/\\:\\*\\?\\"<>\\|\\r\\n]+/u', '-', $nama) ?: '';
        $nama = trim($nama, ". \t\n\r\0\x0B");
        if ($nama === '') {
            $nama = 'jadwal-kelas-'.$this->rapikanKelas((string) $jadwal->kelas).'.pdf';
        }
        if (! preg_match('/\.pdf$/i', $nama)) {
            $nama .= '.pdf';
        }

        return $nama;
    }

    private function galatDuplikat(\Throwable $e): bool
    {
        $pesan = strtolower($e->getMessage());

        return str_contains($pesan, 'duplicate')
            || str_contains($pesan, 'unique')
            || str_contains($pesan, '1062');
    }

    private static function formatUkuran(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 KB';
        }

        if ($bytes >= 1048576) {
            $mb = rtrim(rtrim(number_format($bytes / 1048576, 1, ',', '.'), '0'), ',');

            return $mb.' MB';
        }

        if ($bytes >= 1024) {
            return number_format((int) round($bytes / 1024), 0, ',', '.').' KB';
        }

        return $bytes.' B';
    }
}
