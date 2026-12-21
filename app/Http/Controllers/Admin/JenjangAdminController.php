<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\JenjangKustom;
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\MataPelajaran;
use App\Models\Santri;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\DataJenjang;
use App\Support\GambarPublik;
use App\Support\Jenjang;
use App\Support\RekapJenjang;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Kelola Jenjang pendidikan.
 *
 * Halaman utama (dashboard-jenjang) menjadi pusat pengelolaan jenjang,
 * sedangkan form tambah/edit memakai halaman terpisah:
 * - GET  /admin/jenjang/create
 * - GET  /admin/jenjang/{kode}/edit
 * - POST /admin/jenjang
 * - PUT  /admin/jenjang/{kode}
 * - DELETE /admin/jenjang/{kode}
 *
 * Seluruh halaman pengelolaan dan penyimpanan hanya untuk Superadmin.
 */
class JenjangAdminController extends Controller
{
    private const TAHUN_AJARAN_FORM = ['2024/2025', '2025/2026', '2026/2027'];

    private const SISTEM_PENILAIAN = [
        'Kurikulum Merdeka',
        'Kurikulum 2013',
        'Kurikulum Pesantren/Kitab',
        'Lainnya',
    ];

    private const WARNA_PILIHAN = [
        ['nama' => 'Hijau', 'nilai' => '#16A34A'],
        ['nama' => 'Biru', 'nilai' => '#2563EB'],
        ['nama' => 'Kuning', 'nilai' => '#D97706'],
        ['nama' => 'Ungu', 'nilai' => '#7C3AED'],
        ['nama' => 'Teal', 'nilai' => '#0D9488'],
    ];

    private const IKON_PILIHAN = [
        ['nilai' => 'fa-book-open', 'label' => 'Buku Terbuka'],
        ['nilai' => 'fa-graduation-cap', 'label' => 'Topi Wisuda'],
        ['nilai' => 'fa-mosque', 'label' => 'Masjid / Pesantren'],
        ['nilai' => 'fa-gear', 'label' => 'Gear'],
    ];

    public function index(Request $request)
    {
        $user = auth()->user();
        abort_unless(Akses::bisa($user, 'jenjang.lihat'), 403);

        $tahunAktif = Akademik::tahunAjaranAktif();
        $tahunPilihan = Akademik::tahunAjaranPilihan();

        if (! in_array($tahunAktif, $tahunPilihan, true)) {
            array_unshift($tahunPilihan, $tahunAktif);
        }

        $daftarJenjang = Jenjang::semua();
        $jenjangPilihan = Jenjang::normalisasi($request->input('jenjang'));

        // Admin jenjang hanya melihat jenjang yang ditanganinya. Role global
        // (Superadmin, Pengasuh, Pembina) melihat seluruh jenjang.
        if (Akses::dibatasiJenjang($user)) {
            $slugAdmin = Akses::jenjangSlug($user);
            $daftarJenjang = array_values(array_filter(
                $daftarJenjang,
                static fn (array $jenjang): bool => $jenjang['slug'] === $slugAdmin
            ));
            $jenjangPilihan = $slugAdmin;
        }

        $guruPilihan = $this->daftarGuru();
        $guruMap = $guruPilihan->keyBy('id');

        $statistikJenjang = [];
        foreach ($daftarJenjang as $jenjang) {
            // Periode akademik mengikuti pengaturan masing-masing jenjang.
            $tahunJenjang = trim((string) ($jenjang['tahun_ajaran'] ?? ''));

            if (preg_match('/^\d{4}\/\d{4}$/', $tahunJenjang) !== 1) {
                $tahunJenjang = $tahunAktif;
            }

            $statistikJenjang[$jenjang['slug']] = $this->hitungJenjang($jenjang, $tahunJenjang, $guruMap);
        }

        return view('dashboard.roles.kelola-jenjang', [
            'daftarJenjang' => $daftarJenjang,
            'statistikJenjang' => $statistikJenjang,
            'tahunAjaran' => $tahunAktif,
            'tahunPilihan' => $tahunPilihan,
            'jenjangPilihan' => $jenjangPilihan,
            'totalJenjang' => count($daftarJenjang),
            'totalKelas' => (int) array_sum(array_column($statistikJenjang, 'kelas')),
            'totalSantri' => (int) array_sum(array_column($statistikJenjang, 'santri')),
            'totalGuru' => (int) array_sum(array_column($statistikJenjang, 'guru')),
            'bolehKelola' => Akses::superAdmin($user),
            'guruPilihan' => $guruPilihan,
        ]);
    }

    /** Halaman terpisah: Form Tambah Jenjang (/admin/jenjang/create). */
    public function create()
    {
        $this->pastikanSuperadmin();

        $guruPilihan = $this->daftarGuru();
        $formAwal = $this->formAwal(null);

        return view('dashboard.roles.jenjang.form', [
            'mode' => 'tambah',
            'jenjang' => null,
            'formAwal' => $formAwal,
            'guruPilihan' => $guruPilihan,
            'guruMapJs' => $this->guruMapJs($guruPilihan),
            'nipKepalaAwal' => $this->nipKepala($formAwal['kepala_id'], $guruPilihan),
            'tahunPilihan' => $this->opsiTahunAjaran($formAwal['tahun_ajaran']),
            'sistemPenilaian' => $this->opsiSistemPenilaian($formAwal['sistem_penilaian']),
            'warnaPilihan' => $this->opsiWarna($formAwal['warna']),
            'ikonPilihan' => $this->opsiIkon($formAwal['ikon']),
            'logoUrl' => null,
            'logoAwal' => null,
            'auditTerakhir' => null,
        ]);
    }

    /** Halaman terpisah: Form Edit Jenjang (/admin/jenjang/{kode}/edit). */
    public function edit(string $kode)
    {
        $this->pastikanSuperadmin();

        $item = Jenjang::cariKode($kode);
        abort_unless($item, 404);

        $row = $this->barisJenjang($item['slug']);
        $guruPilihan = $this->daftarGuru();
        $formAwal = $this->formAwal($item);
        $logoAwal = GambarPublik::dariStorage($item['logo'] ?? null);
        $hapusLogo = filter_var(old('hapus_logo', false), FILTER_VALIDATE_BOOLEAN);
        $logoUrl = $hapusLogo ? null : $logoAwal;

        return view('dashboard.roles.jenjang.form', [
            'mode' => 'edit',
            'jenjang' => $item,
            'formAwal' => $formAwal,
            'guruPilihan' => $guruPilihan,
            'guruMapJs' => $this->guruMapJs($guruPilihan),
            'nipKepalaAwal' => $this->nipKepala($formAwal['kepala_id'], $guruPilihan),
            'tahunPilihan' => $this->opsiTahunAjaran($formAwal['tahun_ajaran']),
            'sistemPenilaian' => $this->opsiSistemPenilaian($formAwal['sistem_penilaian']),
            'warnaPilihan' => $this->opsiWarna($formAwal['warna']),
            'ikonPilihan' => $this->opsiIkon($formAwal['ikon']),
            'logoUrl' => $logoUrl,
            'logoAwal' => $logoAwal,
            'auditTerakhir' => $this->auditTerakhir($row),
        ]);
    }

    public function store(Request $request)
    {
        $this->pastikanSuperadmin();

        $data = $this->validasi($request, null);
        $data['kode'] = strtoupper(trim($data['kode']));
        $this->pastikanKodeUnik($data['kode']);
        $this->pastikanTidakBentrok($data);

        $slug = $this->slugUnik($data['kode'].' '.$data['nama'].' '.$data['singkatan']);
        $logo = null;

        if ($request->hasFile('logo_file')) {
            $logo = $request->file('logo_file')->store('jenjang', 'public');
        }

        $jenjang = JenjangKustom::create([
            'slug' => $slug,
            'kode' => $data['kode'],
            'singkatan' => $data['singkatan'],
            'nama' => $data['nama'],
            'deskripsi' => $this->teksAtauNull($data['deskripsi'] ?? null),
            'tahun_ajaran' => $data['tahun_ajaran'],
            'jumlah_kelas_maksimal' => (int) $data['jumlah_kelas_maksimal'],
            'kapasitas_kelas' => (int) $data['kapasitas_kelas'],
            'sistem_penilaian' => $data['sistem_penilaian'],
            'tampil_dashboard' => (bool) $data['tampil_dashboard'],
            'terima_santri_baru' => (bool) $data['terima_santri_baru'],
            'ikon' => $data['ikon'],
            'warna' => $data['warna'],
            'logo' => $logo,
            'alias' => array_values(array_unique(array_filter([$data['kode'], $data['nama'], $data['singkatan']]))),
            'kepala_id' => $data['kepala_id'] ?? null,
            'aktif' => (bool) $data['aktif'],
        ]);

        Jenjang::flush();

        CatatanAktivitas::catat('tambah_jenjang', $jenjang, [
            'slug' => $jenjang->slug,
            'kode' => $jenjang->kode,
            'singkatan' => $jenjang->singkatan,
            'nama' => $jenjang->nama,
            'aktif' => $jenjang->aktif,
        ]);

        return redirect()
            ->route('admin.dashboard.jenjang')
            ->with('success', 'Jenjang berhasil disimpan.');
    }

    public function update(Request $request, string $kode)
    {
        $this->pastikanSuperadmin();

        $info = Jenjang::cariKode($kode);
        abort_unless($info, 404);

        $data = $this->validasi($request, $info);
        // Kode jenjang bersifat terkunci saat edit: pakai nilai yang tersimpan.
        $data['kode'] = (string) $info['kode'];
        $this->pastikanTidakBentrok($data, $info['slug']);

        $jenjang = JenjangKustom::firstOrNew(['slug' => $info['slug']]);
        $alias = is_array($jenjang->alias) ? $jenjang->alias : [];
        $alias[] = $data['kode'];
        $alias[] = $data['nama'];
        $alias[] = $data['singkatan'];

        $lama = $jenjang->logo;
        $logoBaru = $lama;

        if ($request->hasFile('logo_file')) {
            $logoBaru = $request->file('logo_file')->store('jenjang', 'public');

            if ($lama) {
                GambarPublik::hapus($lama);
            }
        } elseif ($request->boolean('hapus_logo')) {
            if ($lama) {
                GambarPublik::hapus($lama);
            }

            $logoBaru = null;
        }

        $jenjang->fill([
            'kode' => $data['kode'],
            'singkatan' => $data['singkatan'],
            'nama' => $data['nama'],
            'deskripsi' => $this->teksAtauNull($data['deskripsi'] ?? null),
            'tahun_ajaran' => $data['tahun_ajaran'],
            'jumlah_kelas_maksimal' => (int) $data['jumlah_kelas_maksimal'],
            'kapasitas_kelas' => (int) $data['kapasitas_kelas'],
            'sistem_penilaian' => $data['sistem_penilaian'],
            'tampil_dashboard' => (bool) $data['tampil_dashboard'],
            'terima_santri_baru' => (bool) $data['terima_santri_baru'],
            'ikon' => $data['ikon'],
            'warna' => $data['warna'],
            'logo' => $logoBaru,
            'alias' => array_values(array_unique(array_filter(array_map('trim', $alias)))),
            'kepala_id' => $data['kepala_id'] ?? null,
            'aktif' => (bool) $data['aktif'],
        ]);
        $jenjang->save();

        Jenjang::flush();

        CatatanAktivitas::catat('ubah_jenjang', $jenjang, [
            'slug' => $jenjang->slug,
            'kode' => $jenjang->kode,
            'singkatan' => $jenjang->singkatan,
            'nama' => $jenjang->nama,
            'kepala_id' => $jenjang->kepala_id,
            'aktif' => $jenjang->aktif,
        ]);

        return redirect()
            ->route('admin.dashboard.jenjang')
            ->with('success', 'Jenjang berhasil disimpan.');
    }

    public function destroy(string $kode)
    {
        $this->pastikanSuperadmin();

        $info = Jenjang::cariKode($kode);
        abort_unless($info, 404);

        if (empty($info['kustom'])) {
            return redirect()
                ->route('admin.dashboard.jenjang')
                ->with('error', 'Jenjang bawaan tidak dapat dihapus. Ubah statusnya menjadi nonaktif bila tidak digunakan.');
        }

        $jumlahKelas = $this->jumlahKelas($info['slug']);
        $jumlahSantri = $this->jumlahSantriAktif($info['slug']);

        if ($jumlahKelas > 0 || $jumlahSantri > 0) {
            $rincian = [];

            if ($jumlahKelas > 0) {
                $rincian[] = $jumlahKelas.' kelas';
            }

            if ($jumlahSantri > 0) {
                $rincian[] = $jumlahSantri.' santri aktif';
            }

            return redirect()
                ->route('admin.dashboard.jenjang')
                ->with(
                    'error',
                    'Jenjang '.$info['nama'].' belum dapat dihapus karena masih memiliki '.implode(' dan ', $rincian).'.'
                );
        }

        $jenjang = JenjangKustom::where('slug', $info['slug'])->first();

        if (! $jenjang) {
            return redirect()
                ->route('admin.dashboard.jenjang')
                ->with('error', 'Data jenjang tidak ditemukan.');
        }

        $nama = $jenjang->nama;
        $logo = $jenjang->logo;

        CatatanAktivitas::catat('hapus_jenjang', $jenjang, [
            'slug' => $jenjang->slug,
            'nama' => $nama,
        ]);

        $jenjang->delete();

        if ($logo) {
            GambarPublik::hapus($logo);
        }

        Jenjang::flush();

        return redirect()
            ->route('admin.dashboard.jenjang')
            ->with('success', 'Jenjang '.$nama.' berhasil dihapus.');
    }

    /**
     * Validasi form tambah/edit. Kode hanya divalidasi pada mode tambah
     * karena pada mode edit kode terkunci.
     *
     * @param  array<string, mixed>|null  $existing
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?array $existing): array
    {
        $opsiTahun = $this->opsiTahunAjaran($existing['tahun_ajaran'] ?? null);
        $opsiSistem = $this->opsiSistemPenilaian($existing['sistem_penilaian'] ?? '');

        $rules = [
            'singkatan' => ['required', 'string', 'max:10'],
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'kepala_id' => ['nullable', 'integer', 'exists:guru,id'],
            'aktif' => ['required', 'boolean'],
            'tahun_ajaran' => ['required', 'string', Rule::in($opsiTahun)],
            'jumlah_kelas_maksimal' => ['required', 'integer', 'min:1', 'max:999'],
            'kapasitas_kelas' => ['required', 'integer', 'min:1', 'max:1000'],
            'sistem_penilaian' => ['required', 'string', Rule::in($opsiSistem)],
            'tampil_dashboard' => ['nullable', 'boolean'],
            'terima_santri_baru' => ['nullable', 'boolean'],
            'warna' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'ikon' => ['required', 'string', 'max:100', 'regex:/^fa-[a-z0-9-]+$/'],
            'logo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_logo' => ['nullable', 'boolean'],
        ];

        if ($existing === null) {
            $rules['kode'] = ['required', 'string', 'max:30'];
        }

        $data = $request->validate($rules, [
            'kode.required' => 'Kode jenjang wajib diisi.',
            'kode.max' => 'Kode jenjang maksimal 30 karakter.',
            'singkatan.required' => 'Singkatan jenjang wajib diisi.',
            'singkatan.max' => 'Singkatan maksimal 10 karakter.',
            'nama.required' => 'Nama jenjang wajib diisi.',
            'nama.max' => 'Nama jenjang maksimal 150 karakter.',
            'deskripsi.max' => 'Deskripsi maksimal 2000 karakter.',
            'kepala_id.exists' => 'Kepala jenjang yang dipilih tidak ditemukan pada data guru.',
            'aktif.required' => 'Status jenjang wajib dipilih.',
            'aktif.boolean' => 'Status jenjang tidak dikenali.',
            'tahun_ajaran.required' => 'Tahun ajaran wajib dipilih.',
            'tahun_ajaran.in' => 'Tahun ajaran tidak tersedia.',
            'jumlah_kelas_maksimal.required' => 'Jumlah kelas maksimal wajib diisi.',
            'jumlah_kelas_maksimal.integer' => 'Jumlah kelas maksimal harus berupa angka.',
            'jumlah_kelas_maksimal.min' => 'Jumlah kelas maksimal minimal 1.',
            'kapasitas_kelas.required' => 'Kapasitas per kelas wajib diisi.',
            'kapasitas_kelas.integer' => 'Kapasitas per kelas harus berupa angka.',
            'kapasitas_kelas.min' => 'Kapasitas per kelas minimal 1.',
            'sistem_penilaian.required' => 'Sistem penilaian wajib dipilih.',
            'sistem_penilaian.in' => 'Sistem penilaian tidak tersedia.',
            'warna.required' => 'Warna kartu wajib dipilih.',
            'warna.regex' => 'Warna kartu harus berupa kode hex yang valid.',
            'ikon.required' => 'Ikon jenjang wajib dipilih.',
            'ikon.regex' => 'Ikon jenjang tidak valid.',
            'logo_file.image' => 'Logo harus berupa gambar.',
            'logo_file.mimes' => 'Logo harus berformat PNG, JPG, atau WEBP.',
            'logo_file.max' => 'Ukuran logo maksimal 2MB.',
        ]);

        $data['nama'] = trim((string) $data['nama']);
        $data['singkatan'] = trim((string) $data['singkatan']);
        $data['deskripsi'] = trim((string) ($data['deskripsi'] ?? ''));
        $data['aktif'] = $request->boolean('aktif');
        $data['tampil_dashboard'] = $request->has('tampil_dashboard')
            ? $request->boolean('tampil_dashboard')
            : (bool) ($existing['tampil_dashboard'] ?? true);
        $data['terima_santri_baru'] = $request->has('terima_santri_baru')
            ? $request->boolean('terima_santri_baru')
            : (bool) ($existing['terima_santri_baru'] ?? true);

        if ($existing === null) {
            $data['kode'] = strtoupper(trim((string) $data['kode']));
        }

        return $data;
    }

    /** Kode jenjang harus unik terhadap kode/singkatan seluruh jenjang. */
    private function pastikanKodeUnik(string $kode): void
    {
        foreach (Jenjang::semua() as $item) {
            if (strcasecmp(trim((string) $item['kode']), $kode) === 0
                || strcasecmp(trim((string) ($item['singkatan'] ?? '')), $kode) === 0) {
                throw ValidationException::withMessages([
                    'kode' => 'Kode jenjang "'.$kode.'" sudah digunakan oleh jenjang lain.',
                ]);
            }
        }
    }

    /**
     * Cegah nama/singkatan baru bentrok dengan identitas jenjang lain.
     *
     * @param  array<string, mixed>  $data
     */
    private function pastikanTidakBentrok(array $data, ?string $slug = null): void
    {
        $cek = [
            'kode' => $data['kode'] ?? '',
            'nama' => $data['nama'] ?? '',
            'singkatan' => $data['singkatan'] ?? '',
        ];

        foreach ($cek as $kolom => $nilai) {
            $bentrok = Jenjang::normalisasi((string) $nilai);

            if ($bentrok && $bentrok !== $slug) {
                throw ValidationException::withMessages([
                    $kolom => 'Nilai tersebut sudah dipakai oleh jenjang lain.',
                ]);
            }
        }
    }

    private function slugUnik(string $teks): string
    {
        $dasar = rtrim(mb_substr(Str::slug($teks) ?: 'jenjang', 0, 80), '-') ?: 'jenjang';
        $slug = $dasar;
        $urutan = 2;

        while (Jenjang::cari($slug) || JenjangKustom::where('slug', $slug)->exists()) {
            $slug = $dasar.'-'.$urutan;
            $urutan++;
        }

        return $slug;
    }

    /** Baris tabel jenjang (override atau kustom) bila sudah ada. */
    private function barisJenjang(string $slug): ?JenjangKustom
    {
        try {
            return JenjangKustom::where('slug', $slug)->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Nilai awal form tambah/edit. Saat validasi gagal, input lama dipakai
     * kembali agar data tidak hilang.
     *
     * @param  array<string, mixed>|null  $item
     * @return array<string, mixed>
     */
    private function formAwal(?array $item): array
    {
        $tahunDefault = in_array(Akademik::tahunAjaranAktif(), self::TAHUN_AJARAN_FORM, true)
            ? Akademik::tahunAjaranAktif()
            : self::TAHUN_AJARAN_FORM[2];

        return [
            'kode' => strtoupper((string) old('kode', $item['kode'] ?? '')),
            'nama' => (string) old('nama', $item['nama'] ?? ''),
            'singkatan' => (string) old('singkatan', $item['singkatan'] ?? ''),
            'deskripsi' => (string) old('deskripsi', $item['deskripsi'] ?? ''),
            'kepala_id' => (string) old('kepala_id', $item['kepala_id'] ?? ''),
            'aktif' => (string) old('aktif', $item ? (! empty($item['aktif']) ? '1' : '0') : '1'),
            'tahun_ajaran' => (string) old('tahun_ajaran', $item['tahun_ajaran'] ?? $tahunDefault),
            'jumlah_kelas_maksimal' => (string) old('jumlah_kelas_maksimal', $item['jumlah_kelas_maksimal'] ?? 10),
            'kapasitas_kelas' => (string) old('kapasitas_kelas', $item['kapasitas_kelas'] ?? 30),
            'sistem_penilaian' => (string) old('sistem_penilaian', $item['sistem_penilaian'] ?? 'Kurikulum Merdeka'),
            'tampil_dashboard' => (bool) filter_var(
                old('tampil_dashboard', $item['tampil_dashboard'] ?? true),
                FILTER_VALIDATE_BOOLEAN
            ),
            'terima_santri_baru' => (bool) filter_var(
                old('terima_santri_baru', $item['terima_santri_baru'] ?? true),
                FILTER_VALIDATE_BOOLEAN
            ),
            'warna' => (string) old('warna', $item['warna'] ?? self::WARNA_PILIHAN[0]['nilai']),
            'ikon' => (string) old('ikon', $item['ikon'] ?? 'fa-graduation-cap'),
        ];
    }

    /** @param  int|string|null  $tahunTersimpan */
    private function opsiTahunAjaran($tahunTersimpan = null): array
    {
        $opsi = self::TAHUN_AJARAN_FORM;

        foreach ([Akademik::tahunAjaranAktif(), $tahunTersimpan] as $tahun) {
            $tahun = trim((string) $tahun);

            if ($tahun !== '' && ! in_array($tahun, $opsi, true)) {
                $opsi[] = $tahun;
            }
        }

        return $opsi;
    }

    /** @return array<int, array{nama: string, nilai: string}> */
    private function opsiWarna(string $warnaTersimpan): array
    {
        $opsi = self::WARNA_PILIHAN;
        $nilai = array_map('strtolower', array_column($opsi, 'nilai'));

        if ($warnaTersimpan !== '' && ! in_array(strtolower($warnaTersimpan), $nilai, true)) {
            $labelLama = [
                '#12a67a' => 'Hijau Tosca',
                '#8b5cc6' => 'Ungu Lembut',
                '#b45309' => 'Cokelat',
                '#0e9f8e' => 'Teal Tosca',
                '#e11d48' => 'Merah',
                '#17402f' => 'Hijau Tua',
            ];

            $opsi[] = [
                'nama' => $labelLama[strtolower($warnaTersimpan)] ?? 'Warna saat ini',
                'nilai' => $warnaTersimpan,
            ];
        }

        return $opsi;
    }

    /**
     * Opsi sistem penilaian. Nilai lama di luar daftar tetap ditampilkan agar
     * tidak hilang saat form edit dibuka.
     *
     * @return array<int, string>
     */
    private function opsiSistemPenilaian(string $tersimpan = ''): array
    {
        $opsi = self::SISTEM_PENILAIAN;
        $tersimpan = trim($tersimpan);

        if ($tersimpan !== '' && ! in_array($tersimpan, $opsi, true)) {
            $opsi[] = $tersimpan;
        }

        return $opsi;
    }

    /** @return array<int, array{nilai: string, label: string}> */
    private function opsiIkon(string $ikonTersimpan): array
    {
        $opsi = self::IKON_PILIHAN;
        $nilai = array_column($opsi, 'nilai');

        if ($ikonTersimpan !== '' && ! in_array($ikonTersimpan, $nilai, true)) {
            $labelLama = [
                'fa-book-quran' => "Kitab / Al-Qur'an",
                'fa-award' => 'Penghargaan',
                'fa-school' => 'Sekolah',
                'fa-book' => 'Buku',
                'fa-user-graduate' => 'Sarjana',
            ];

            $opsi[] = [
                'nilai' => $ikonTersimpan,
                'label' => $labelLama[$ikonTersimpan] ?? 'Ikon saat ini',
            ];
        }

        return $opsi;
    }

    /** @param  Collection<int, Guru>  $guruPilihan */
    private function nipKepala(string $kepalaId, $guruPilihan): string
    {
        if ($kepalaId === '') {
            return '';
        }

        $guru = $guruPilihan->firstWhere('id', (int) $kepalaId);

        return (string) ($guru?->nip ?? '');
    }

    /**
     * @param  Collection<int, Guru>  $guruPilihan
     * @return array<string, array{nama: string, nip: string, inisial: string}>
     */
    private function guruMapJs($guruPilihan): array
    {
        $map = [];

        foreach ($guruPilihan as $guru) {
            $map[(string) $guru->id] = [
                'nama' => (string) $guru->nama,
                'nip' => (string) ($guru->nip ?? ''),
                'inisial' => $this->inisial($guru->nama),
            ];
        }

        return $map;
    }

    /**
     * Audit terakhir dari log aktivitas jenjang (bukan data karangan).
     *
     * @return array{tanggal: string, oleh: string}|null
     */
    private function auditTerakhir(?JenjangKustom $row): ?array
    {
        if (! $row) {
            return null;
        }

        try {
            $log = LogAktivitas::with('user')
                ->where('model_type', JenjangKustom::class)
                ->where('model_id', $row->getKey())
                ->whereIn('aksi', ['tambah_jenjang', 'ubah_jenjang'])
                ->latest('id')
                ->first();

            if (! $log) {
                return null;
            }

            return [
                'tanggal' => $this->tanggalIndonesia($log->created_at),
                'oleh' => $log->user?->name ?: 'Sistem',
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function tanggalIndonesia($tanggal): string
    {
        if (! $tanggal) {
            return '-';
        }

        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $tanggal->day.' '.($bulan[(int) $tanggal->month] ?? '').' '.$tanggal->year;
    }

    private function teksAtauNull(?string $teks): ?string
    {
        $teks = trim((string) $teks);

        return $teks === '' ? null : $teks;
    }

    /**
     * Alasan jenjang tidak dapat dihapus, atau null bila boleh dihapus.
     *
     * @param  array<string, mixed>  $item
     */
    private function alasanTidakBisaDihapus(array $item): ?string
    {
        if (empty($item['kustom'])) {
            return 'Jenjang bawaan tidak dapat dihapus. Ubah statusnya menjadi nonaktif bila tidak digunakan.';
        }

        $kelas = $this->jumlahKelas((string) $item['slug']);
        $santri = $this->jumlahSantriAktif((string) $item['slug']);
        $rincian = [];

        if ($kelas > 0) {
            $rincian[] = $kelas.' kelas';
        }

        if ($santri > 0) {
            $rincian[] = $santri.' santri aktif';
        }

        if ($rincian === []) {
            return null;
        }

        return 'Jenjang masih memiliki '.implode(' dan ', $rincian).' sehingga belum dapat dihapus.';
    }

    /** @return Collection<int, Guru> */
    private function daftarGuru()
    {
        try {
            if (Schema::hasTable('guru')) {
                return Guru::query()->orderBy('nama')->get();
            }
        } catch (\Throwable $e) {
            // Tabel guru belum tersedia: pilihan kepala jenjang dikosongkan.
        }

        return collect();
    }

    /**
     * Statistik satu jenjang pada tahun ajaran terpilih.
     *
     * @param  array<string, mixed>  $jenjang
     * @param  Collection<int, Guru>  $guruMap
     * @return array<string, mixed>
     */
    private function hitungJenjang(array $jenjang, string $tahun, $guruMap): array
    {
        $slug = (string) $jenjang['slug'];
        $kelasJenjang = collect();
        $jumlahKelas = 0;
        $guruIds = collect();

        try {
            if (Kelas::siap()) {
                $kelasJenjang = Kelas::query()
                    ->where('jenjang', $slug)
                    ->where('tahun_ajaran', $tahun)
                    ->get();

                $jumlahKelas = $kelasJenjang->count();
                $guruIds = $guruIds->merge($kelasJenjang->pluck('wali_kelas_id')->filter());
            }
        } catch (\Throwable $e) {
            // Modul kelas belum siap.
        }

        try {
            if (Schema::hasTable('mata_pelajaran')) {
                $guruIds = $guruIds->merge(
                    MataPelajaran::query()
                        ->where('jenjang', $slug)
                        ->whereNotNull('guru_id')
                        ->pluck('guru_id')
                );
            }
        } catch (\Throwable $e) {
            // Modul mata pelajaran belum siap.
        }

        $guruIds = $guruIds->unique()->values();
        $jumlahGuru = 0;

        if ($guruIds->isNotEmpty()) {
            try {
                $jumlahGuru = Guru::query()
                    ->whereIn('id', $guruIds)
                    ->where('aktif', true)
                    ->count();
            } catch (\Throwable $e) {
                $jumlahGuru = 0;
            }
        }

        $jumlahSantri = $this->jumlahSantriAktif($slug, $kelasJenjang);

        $kepala = $jenjang['kepala_id'] ? ($guruMap[$jenjang['kepala_id']] ?? null) : null;
        $namaKepala = $kepala?->nama;
        $fotoKepala = null;

        if (! $kepala) {
            $data = DataJenjang::untuk($slug);

            if (is_array($data)) {
                $namaKepala = trim((string) ($data['ketua']['nama'] ?? '')) ?: null;
                $foto = trim((string) ($data['ketua']['foto'] ?? ''));

                if ($foto !== '') {
                    $fotoKepala = GambarPublik::ketua($foto);
                }
            }
        }

        return [
            'santri' => $jumlahSantri,
            'kelas' => $jumlahKelas,
            'guru' => $jumlahGuru,
            'kepala' => $kepala,
            'kepala_nama' => $namaKepala,
            'kepala_foto' => $fotoKepala,
            'inisial' => $this->inisial($namaKepala),
        ];
    }

    /**
     * Jumlah santri aktif pada satu jenjang.
     *
     * Bila tahun ajaran terpilih sudah memiliki kelas, santri dihitung dari
     * kelas tahun tersebut ditambah santri yang belum ditempatkan ke kelas.
     * Bila belum ada kelas, seluruh santri aktif jenjang tetap dihitung agar
     * angka tidak tiba-tiba menjadi nol.
     *
     * @param  Collection<int, Kelas>|null  $kelasJenjang
     */
    private function jumlahSantriAktif(string $slug, $kelasJenjang = null): int
    {
        try {
            $nilaiJenjang = RekapJenjang::nilaiDb(Santri::class, 'jenjang_pendidikan', $slug);

            $query = Santri::query()
                ->whereIn('jenjang_pendidikan', $nilaiJenjang ?: ['__tidak_ada__'])
                ->where(function ($q) {
                    $q->whereNull('status_kelulusan')
                        ->orWhereNotIn('status_kelulusan', [
                            Santri::STATUS_LULUS,
                            Santri::STATUS_KELUAR,
                            Santri::STATUS_ARSIP,
                        ]);
                });

            if ($kelasJenjang && $kelasJenjang->isNotEmpty()) {
                $ids = $kelasJenjang->pluck('id');

                $query->where(function ($q) use ($ids) {
                    $q->whereIn('kelas_id', $ids)->orWhereNull('kelas_id');
                });
            }

            return (int) $query->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function jumlahKelas(string $slug): int
    {
        try {
            return Kelas::siap() ? (int) Kelas::query()->where('jenjang', $slug)->count() : 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function hitungTotalGuru(string $tahun): int
    {
        $guruIds = collect();

        try {
            if (Kelas::siap()) {
                $guruIds = $guruIds->merge(
                    Kelas::query()
                        ->where('tahun_ajaran', $tahun)
                        ->whereNotNull('wali_kelas_id')
                        ->pluck('wali_kelas_id')
                );
            }
        } catch (\Throwable $e) {
            // Modul kelas belum siap.
        }

        try {
            if (Schema::hasTable('mata_pelajaran')) {
                $guruIds = $guruIds->merge(
                    MataPelajaran::query()->whereNotNull('guru_id')->pluck('guru_id')
                );
            }
        } catch (\Throwable $e) {
            // Modul mata pelajaran belum siap.
        }

        $guruIds = $guruIds->unique()->values();

        try {
            if ($guruIds->isNotEmpty()) {
                $jumlah = Guru::query()
                    ->whereIn('id', $guruIds)
                    ->where('aktif', true)
                    ->count();

                if ($jumlah > 0) {
                    return (int) $jumlah;
                }
            }

            return (int) Guru::query()->where('aktif', true)->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function inisial(?string $nama): string
    {
        $potong = preg_split('/\s+/u', trim((string) $nama)) ?: [];

        return mb_strtoupper(
            mb_substr($potong[0] ?? '', 0, 1).mb_substr($potong[1] ?? '', 0, 1)
        );
    }

    private function pastikanSuperadmin(): void
    {
        abort_unless(
            Akses::superAdmin(auth()->user()),
            403,
            'Hanya Superadmin yang dapat mengelola jenjang.'
        );
    }
}
