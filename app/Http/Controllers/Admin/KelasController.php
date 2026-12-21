<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Hafalan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\NilaiSantri;
use App\Models\Pelanggaran;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Master kelas & guru.
 *
 * Guru adalah data nama (tanpa akun login). Wali Kelas adalah jabatan pada
 * satu kelas: tabel kelas hanya punya satu kolom wali_kelas_id.
 */
class KelasController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $jenjangAdmin = Akses::jenjangSlug($user);
        $tahunAktif = Akademik::tahunAjaranAktif();

        $daftarJenjang = Jenjang::semua();

        if (Akses::dibatasiJenjang($user)) {
            $daftarJenjang = array_values(array_filter(
                $daftarJenjang,
                static fn (array $jenjang): bool => $jenjang['slug'] === $jenjangAdmin
            ));
        }

        $filterJenjang = $jenjangAdmin
            ?: (Jenjang::normalisasi($request->input('jenjang')) ?: null);

        $galatMuat = null;
        $kelasData = [];

        if (! Kelas::siap()) {
            $galatMuat = 'Tabel kelas belum tersedia. Jalankan migrasi database terlebih dahulu.';
        } else {
            try {
                $query = Kelas::query()
                    ->with(['waliKelas'])
                    ->withCount('santri')
                    ->where('tahun_ajaran', $tahunAktif);

                if (Akses::dibatasiJenjang($user)) {
                    $query->where('jenjang', $jenjangAdmin ?: '__tidak_ada__');
                }

                $urutanJenjang = [];
                foreach (Jenjang::semua() as $indeks => $jenjang) {
                    $urutanJenjang[$jenjang['slug']] = $indeks;
                }

                $daftarKelas = $query->get()->sort(function (Kelas $a, Kelas $b) use ($urutanJenjang): int {
                    $slugA = Jenjang::normalisasi($a->jenjang) ?: (string) $a->jenjang;
                    $slugB = Jenjang::normalisasi($b->jenjang) ?: (string) $b->jenjang;
                    $urutanA = $urutanJenjang[$slugA] ?? PHP_INT_MAX;
                    $urutanB = $urutanJenjang[$slugB] ?? PHP_INT_MAX;

                    if ($urutanA !== $urutanB) {
                        return $urutanA <=> $urutanB;
                    }

                    return strnatcasecmp((string) $a->nama, (string) $b->nama);
                })->values();

                foreach ($daftarKelas as $k) {
                    $slug = Jenjang::normalisasi($k->jenjang) ?: (string) $k->jenjang;
                    $info = Jenjang::cari($slug);
                    $kapasitas = Jenjang::kapasitasKelas($slug);
                    $jumlahSantri = (int) ($k->santri_count ?? 0);
                    $persen = $kapasitas > 0
                        ? (int) round(($jumlahSantri / $kapasitas) * 100)
                        : 0;
                    $tahun = (string) ($k->tahun_ajaran ?: $tahunAktif);

                    $kelasData[] = [
                        'id' => (int) $k->id,
                        'nama' => (string) $k->nama,
                        'tingkat' => $k->tingkat,
                        'tahun_ajaran' => $tahun,
                        'jenjang' => $slug,
                        'jenjang_kode' => (string) ($info['kode'] ?? strtoupper($slug)),
                        'jenjang_label' => (string) ($info['nama'] ?? Jenjang::label($slug)),
                        'wali_kelas_id' => $k->wali_kelas_id ? (string) $k->wali_kelas_id : '__none__',
                        'wali_nama' => $k->waliKelas?->nama ?? 'Belum ditentukan',
                        'santri_count' => $jumlahSantri,
                        'kapasitas' => $kapasitas,
                        'penuh' => $jumlahSantri >= $kapasitas,
                        'persen' => $persen,
                        'ruang' => 'Ruang '.$k->nama,
                        'aktif' => (bool) $k->aktif,
                        'santri_url' => route('admin.santri.index', [
                            'jenjang' => $slug,
                            'kelas' => $k->nama,
                        ]),
                        'jadwal_url' => route('admin.akademik.jadwal.index', [
                            'jenjang' => $slug,
                            'kelas' => $k->nama,
                            'tahun_ajaran' => $tahun,
                        ]),
                        'rekap_url' => route('admin.kelas.rekap', $k),
                        'update_url' => route('admin.kelas.update', $k),
                        'delete_url' => route('admin.kelas.destroy', $k),
                        'duplikat_url' => route('admin.kelas.duplikat', $k),
                        'arsip_url' => route('admin.kelas.arsip', $k),
                    ];
                }
            } catch (\Throwable $e) {
                report($e);
                $galatMuat = 'Terjadi kesalahan saat memuat data kelas. Periksa koneksi database lalu muat ulang halaman.';
                $kelasData = [];
            }
        }

        $dataJenjang = [];
        foreach ($daftarJenjang as $jenjang) {
            $dataJenjang[] = [
                'slug' => (string) $jenjang['slug'],
                'kode' => (string) ($jenjang['kode'] ?? $jenjang['slug']),
                'nama' => (string) $jenjang['nama'],
                'ikon' => (string) ($jenjang['ikon'] ?? 'fa-graduation-cap'),
                'warna' => (string) ($jenjang['warna'] ?? '#059669'),
            ];
        }

        $guruData = [];
        try {
            $guruData = Guru::query()
                ->orderBy('nama')
                ->get(['id', 'nama'])
                ->map(static fn (Guru $guru): array => [
                    'id' => (string) $guru->id,
                    'nama' => (string) $guru->nama,
                ])
                ->values()
                ->all();
        } catch (\Throwable $e) {
            report($e);
            $guruData = [];
            if (! $galatMuat) {
                $galatMuat = 'Terjadi kesalahan saat memuat data kelas. Periksa koneksi database lalu muat ulang halaman.';
            }
        }

        return view('dashboard.kelas.index', [
            'kelasData' => $kelasData,
            'gurus' => $guruData,
            'daftarJenjang' => $dataJenjang,
            'jenjangAdmin' => $jenjangAdmin,
            'filterJenjang' => $filterJenjang,
            'bolehUbah' => $user->bisa('kelas.ubah'),
            'tahunAjaran' => $tahunAktif,
            'tahunPilihan' => Akademik::tahunAjaranPilihan(),
            'galatMuat' => $galatMuat,
            'peranLabel' => Akses::label($user->role),
        ]);
    }

    /**
     * Rekap kelas untuk Wali Kelas.
     *
     * Wali Kelas tidak memiliki akun login. Admin Jenjang mencetak rekap ini,
     * memberikannya ke Wali Kelas untuk diperiksa/direkap, lalu Admin Jenjang
     * yang menginput perubahan ke sistem (tercatat di Log Aktivitas).
     */
    public function rekap(Request $request, Kelas $kelas)
    {
        $this->pastikanJenjang($kelas);

        $tahun = trim((string) $request->input('tahun_ajaran'))
            ?: Jenjang::tahunAjaran($kelas->jenjang, Akademik::tahunAjaranAktif());
        $semester = strtolower((string) $request->input('semester')) ?: Akademik::semesterSekarang();

        if (! array_key_exists($semester, Akademik::SEMESTER)) {
            $semester = Akademik::semesterSekarang();
        }

        $santris = $kelas->santri()->orderBy('nama_lengkap')->get();
        $idSantri = $santris->pluck('id');

        $mapel = MataPelajaran::query()
            ->with('guru')
            ->where('jenjang', $kelas->jenjang)
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        $nilai = NilaiSantri::query()
            ->whereIn('santri_id', $idSantri)
            ->where('tahun_ajaran', $tahun)
            ->where('semester', $semester)
            ->where('status', 'published')
            ->get()
            ->groupBy(fn (NilaiSantri $n) => $n->santri_id.'|'.$n->mata_pelajaran_id)
            ->map(fn ($grup) => round((float) $grup->avg('nilai'), 2));

        $hafalan = Hafalan::query()
            ->whereIn('santri_id', $idSantri)
            ->selectRaw('santri_id, COUNT(*) as jumlah')
            ->groupBy('santri_id')
            ->pluck('jumlah', 'santri_id');

        $pelanggaran = Pelanggaran::query()
            ->whereIn('santri_id', $idSantri)
            ->selectRaw('santri_id, COUNT(*) as jumlah, COALESCE(SUM(poin), 0) as poin')
            ->groupBy('santri_id')
            ->get()
            ->keyBy('santri_id');

        $presensi = Absensi::query()
            ->whereIn('santri_id', $idSantri)
            ->where('status_kehadiran', 'hadir')
            ->selectRaw('santri_id, COUNT(*) as jumlah')
            ->groupBy('santri_id')
            ->pluck('jumlah', 'santri_id');

        return view('dashboard.kelas.rekap', [
            'kelas' => $kelas,
            'santris' => $santris,
            'mapel' => $mapel,
            'nilai' => $nilai,
            'hafalan' => $hafalan,
            'pelanggaran' => $pelanggaran,
            'presensi' => $presensi,
            'tahun' => $tahun,
            'semester' => $semester,
            'tahunPilihan' => Akademik::tahunAjaranPilihan(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->bisa('kelas.ubah'), 403);

        $data = $this->validasi($request);

        if ($this->namaKelasSudahAda($data['jenjang'], $data['tahun_ajaran'], $data['nama'])) {
            return back()->withInput()->with(
                'error',
                'Kelas '.$data['nama'].' sudah ada di jenjang ini untuk tahun ajaran '.$data['tahun_ajaran'].'.'
            );
        }

        if ($galat = $this->cekBatasKelas($data['jenjang'], $data['tahun_ajaran'])) {
            return back()->withInput()->with('error', $galat);
        }

        $kelas = Kelas::create([
            'jenjang' => $data['jenjang'],
            'nama' => $data['nama'],
            'tingkat' => $data['tingkat'] ?? null,
            'tahun_ajaran' => $data['tahun_ajaran'],
            'wali_kelas_id' => $data['wali_kelas_id'] ?? null,
            'aktif' => true,
        ]);

        CatatanAktivitas::catat('buat_kelas', $kelas, [
            'jenjang' => $kelas->jenjang,
            'nama' => $kelas->nama,
            'wali_kelas_id' => $kelas->wali_kelas_id,
        ]);

        return back()->with('success', 'Kelas '.$kelas->nama.' berhasil ditambahkan.');
    }

    public function update(Request $request, Kelas $kelas)
    {
        abort_unless(auth()->user()->bisa('kelas.ubah'), 403);
        $this->pastikanJenjang($kelas);

        $data = $this->validasi($request);

        if ($this->namaKelasSudahAda($data['jenjang'], $data['tahun_ajaran'], $data['nama'], $kelas->id)) {
            return back()->withInput()->with(
                'error',
                'Kelas '.$data['nama'].' sudah ada di jenjang ini untuk tahun ajaran '.$data['tahun_ajaran'].'.'
            );
        }

        $pindahJenjang = $kelas->jenjang !== $data['jenjang']
            || (string) $kelas->tahun_ajaran !== $data['tahun_ajaran'];

        if ($pindahJenjang
            && ($galat = $this->cekBatasKelas($data['jenjang'], $data['tahun_ajaran'], $kelas->id))
        ) {
            return back()->withInput()->with('error', $galat);
        }

        $waliLama = $kelas->wali_kelas_id;
        $kelas->update([
            'jenjang' => $data['jenjang'],
            'nama' => $data['nama'],
            'tingkat' => $data['tingkat'] ?? null,
            'tahun_ajaran' => $data['tahun_ajaran'],
            'wali_kelas_id' => $data['wali_kelas_id'] ?? null,
        ]);

        // Perubahan wali kelas wajib tercatat dan langsung tampil di portal wali.
        if ((int) $waliLama !== (int) $kelas->wali_kelas_id) {
            CatatanAktivitas::catat('ganti_wali_kelas', $kelas, [
                'jenjang' => $kelas->jenjang,
                'kelas' => $kelas->nama,
                'wali_kelas_lama' => $waliLama,
                'wali_kelas_baru' => $kelas->wali_kelas_id,
            ]);
        }

        return back()->with('success', 'Kelas '.$kelas->nama.' berhasil diperbarui.');
    }

    public function destroy(Kelas $kelas)
    {
        abort_unless(auth()->user()->bisa('kelas.ubah'), 403);
        $this->pastikanJenjang($kelas);

        if ($kelas->santri()->exists()) {
            return back()->with('error', 'Kelas masih memiliki santri. Pindahkan santri terlebih dahulu.');
        }

        $nama = $kelas->nama;
        $kelas->delete();

        CatatanAktivitas::catat('hapus_kelas', null, ['nama' => $nama]);

        return back()->with('success', 'Kelas '.$nama.' berhasil dihapus.');
    }

    public function duplikat(Kelas $kelas)
    {
        abort_unless(auth()->user()->bisa('kelas.ubah'), 403);
        $this->pastikanJenjang($kelas);

        $tahun = (string) ($kelas->tahun_ajaran ?: Akademik::tahunAjaranAktif());

        if ($galat = $this->cekBatasKelas($kelas->jenjang, $tahun)) {
            return back()->with('error', $galat);
        }

        $dasar = trim((string) $kelas->nama) ?: 'Kelas';
        $nama = $dasar.' (Salinan)';
        $urutan = 2;

        while ($this->namaKelasSudahAda($kelas->jenjang, $tahun, $nama)) {
            $nama = $dasar.' (Salinan '.$urutan.')';
            $urutan++;
        }

        $baru = Kelas::create([
            'jenjang' => $kelas->jenjang,
            'nama' => $nama,
            'tingkat' => $kelas->tingkat,
            'tahun_ajaran' => $tahun,
            'wali_kelas_id' => $kelas->wali_kelas_id,
            'aktif' => true,
        ]);

        CatatanAktivitas::catat('duplikat_kelas', $baru, [
            'sumber_id' => $kelas->id,
            'jenjang' => $baru->jenjang,
            'nama' => $baru->nama,
        ]);

        return back()->with('success', 'Kelas '.$kelas->nama.' berhasil diduplikasi menjadi '.$baru->nama.'.');
    }

    public function arsip(Kelas $kelas)
    {
        abort_unless(auth()->user()->bisa('kelas.ubah'), 403);
        $this->pastikanJenjang($kelas);

        $aktifkan = ! $kelas->aktif;
        $kelas->update(['aktif' => $aktifkan]);

        CatatanAktivitas::catat($aktifkan ? 'aktifkan_kelas' : 'arsipkan_kelas', $kelas, [
            'jenjang' => $kelas->jenjang,
            'nama' => $kelas->nama,
        ]);

        return back()->with(
            'success',
            $aktifkan
                ? 'Kelas '.$kelas->nama.' berhasil diaktifkan kembali.'
                : 'Kelas '.$kelas->nama.' berhasil diarsipkan.'
        );
    }

    private function namaKelasSudahAda(string $jenjang, string $tahun, string $nama, ?int $kecualiId = null): bool
    {
        if (! Kelas::siap()) {
            return false;
        }

        $query = Kelas::query()
            ->where('jenjang', $jenjang)
            ->where('tahun_ajaran', $tahun)
            ->whereRaw('LOWER(nama) = ?', [mb_strtolower(trim($nama))]);

        if ($kecualiId) {
            $query->whereKeyNot($kecualiId);
        }

        try {
            return $query->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request): array
    {
        $user = auth()->user();

        $data = $request->validate([
            'jenjang' => ['nullable', 'string', 'max:100'],
            'nama' => ['required', 'string', 'max:50'],
            'tingkat' => ['nullable', 'integer', 'min:1', 'max:12'],
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'wali_kelas_id' => ['nullable', 'integer', Rule::exists('guru', 'id')],
        ], [
            'nama.required' => 'Nama kelas wajib diisi (contoh: 8A).',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus 2026/2027.',
            'wali_kelas_id.exists' => 'Wali kelas yang dipilih tidak terdaftar.',
        ]);

        if (Akses::dibatasiJenjang($user)) {
            $slug = Akses::jenjangSlug($user);

            if (! $slug) {
                abort(403, 'Akun Admin Jenjang belum memiliki jenjang.');
            }

            // Admin Jenjang tidak bisa membuat kelas jenjang lain.
            $data['jenjang'] = $slug;
        } else {
            $slug = Jenjang::normalisasi($data['jenjang'] ?? '');

            if (! $slug) {
                abort(422, 'Pilih jenjang untuk kelas ini.');
            }

            $data['jenjang'] = $slug;
        }

        return $data;
    }

    /**
     * Alasan batas kelas terlampaui, atau null bila masih boleh.
     * Batas dihitung per jenjang dan tahun ajaran.
     */
    private function cekBatasKelas(string $slug, string $tahun, ?int $kecualiId = null): ?string
    {
        if (! Kelas::siap()) {
            return null;
        }

        try {
            $query = Kelas::query()
                ->where('jenjang', $slug)
                ->where('tahun_ajaran', $tahun);

            if ($kecualiId) {
                $query->whereKeyNot($kecualiId);
            }

            $terpakai = (int) $query->count();
        } catch (\Throwable $e) {
            return null;
        }

        $batas = Jenjang::batasKelas($slug);

        if ($terpakai < $batas) {
            return null;
        }

        return 'Batas maksimal kelas jenjang '.Jenjang::label($slug)
            .' untuk tahun ajaran '.$tahun.' adalah '.$batas.' kelas. '
            .'Ubah pengaturan jumlah kelas maksimal jenjang bila perlu.';
    }

    /**
     * Ringkasan pemakaian kuota kelas tiap jenjang untuk ditampilkan di view.
     *
     * @param  array<int, array<string, mixed>>  $daftarJenjang
     * @return array<string, array{terpakai: int, batas: int, tahun: string}>
     */
    private function ringkasanKuota(array $daftarJenjang, string $tahunDefault): array
    {
        $hasil = [];

        if (! Kelas::siap()) {
            return $hasil;
        }

        foreach ($daftarJenjang as $jenjang) {
            $slug = (string) $jenjang['slug'];
            $tahun = Jenjang::tahunAjaran($slug, $tahunDefault);

            try {
                $terpakai = (int) Kelas::query()
                    ->where('jenjang', $slug)
                    ->where('tahun_ajaran', $tahun)
                    ->count();
            } catch (\Throwable $e) {
                $terpakai = 0;
            }

            $hasil[$slug] = [
                'terpakai' => $terpakai,
                'batas' => Jenjang::batasKelas($slug),
                'tahun' => $tahun,
            ];
        }

        return $hasil;
    }

    private function pastikanJenjang(Kelas $kelas): void
    {
        if (Akses::dibatasiJenjang(auth()->user())) {
            abort_unless(
                Akses::cocokJenjang(auth()->user(), $kelas->jenjang),
                403,
                'Kelas ini berada di luar jenjang yang Anda tangani.'
            );
        }
    }
}
