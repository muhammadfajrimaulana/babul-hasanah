<?php

namespace App\Http\Controllers\Admin\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Kelola guru & wali kelas.
 *
 * Guru tidak memiliki akun login. Setiap guru dapat dikelompokkan ke satu
 * jenjang utama (kolom `guru.jenjang`), dan tetap tampil pada kolom jenjang
 * lain tempat ia menjadi wali kelas atau mengampu mata pelajaran.
 */
class GuruController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->bisa('akademik.lihat'), 403);

        $user = auth()->user();
        $jenjangAdmin = Akses::jenjangSlug($user);
        $batasiJenjang = Akses::dibatasiJenjang($user);
        $bolehUbah = $user->bisa('guru.ubah');
        $adaKolomJenjang = Guru::siapJenjang();
        $tahunAktif = Akademik::tahunAjaranAktif();

        $daftarJenjang = Jenjang::semua();

        if ($batasiJenjang) {
            $daftarJenjang = array_values(array_filter(
                $daftarJenjang,
                static fn (array $jenjang): bool => $jenjang['slug'] === $jenjangAdmin
            ));
        }

        $dataJenjang = [];
        foreach ($daftarJenjang as $jenjang) {
            $dataJenjang[] = [
                'slug' => (string) $jenjang['slug'],
                'kode' => (string) ($jenjang['kode'] ?? $jenjang['slug']),
                'nama' => (string) ($jenjang['nama'] ?? $jenjang['slug']),
                'ikon' => (string) ($jenjang['ikon'] ?? 'fa-graduation-cap'),
                'warna' => (string) ($jenjang['warna'] ?? '#059669'),
                'aktif' => (bool) ($jenjang['aktif'] ?? true),
            ];
        }

        $galatMuat = null;
        $guruData = [];

        if ($batasiJenjang && ! $jenjangAdmin) {
            // Admin Jenjang tanpa jenjang: fail-closed, tidak ada data.
            $galatMuat = 'Akun Admin Jenjang belum memiliki jenjang. Hubungi Superadmin untuk mengatur jenjang akun Anda.';
        } else {
            try {
                $daftarGuru = Guru::query()
                    ->with([
                        'kelas' => fn ($q) => $q->orderBy('nama'),
                        'mataPelajaran' => fn ($q) => $q->orderBy('nama'),
                    ])
                    ->orderBy('nama')
                    ->get();

                foreach ($daftarGuru as $guru) {
                    $kelas = $guru->kelas;
                    $mapel = $guru->mataPelajaran;

                    $relasiSlug = $kelas->pluck('jenjang')
                        ->merge($mapel->pluck('jenjang'))
                        ->map(static fn ($nilai) => Jenjang::normalisasi(is_string($nilai) ? $nilai : null))
                        ->filter()
                        ->unique()
                        ->values()
                        ->all();

                    $utama = $adaKolomJenjang
                        ? Jenjang::normalisasi($guru->getAttribute('jenjang'))
                        : null;

                    $tampil = array_values(array_unique(array_filter(array_merge(
                        $utama ? [$utama] : [],
                        $relasiSlug
                    ))));

                    if ($batasiJenjang && ! in_array($jenjangAdmin, $tampil, true)) {
                        continue;
                    }

                    $waliAktif = $kelas
                        ->where('tahun_ajaran', $tahunAktif)
                        ->map(static fn ($k): array => [
                            'nama' => (string) $k->nama,
                            'jenjang' => Jenjang::normalisasi($k->jenjang) ?: (string) $k->jenjang,
                            'tahun_ajaran' => (string) $k->tahun_ajaran,
                        ])
                        ->values()
                        ->all();

                    $guruData[] = [
                        'id' => (int) $guru->id,
                        'nama' => (string) $guru->nama,
                        'nip' => (string) ($guru->nip ?? ''),
                        'jenis_kelamin' => (string) ($guru->jenis_kelamin ?? ''),
                        'aktif' => (bool) $guru->aktif,
                        'jenjang' => $utama ?? '',
                        'jenjang_tampil' => $tampil,
                        'jenjang_relasi' => $relasiSlug,
                        'wali_kelas' => $waliAktif,
                        'mapel_count' => $mapel->count(),
                        'update_url' => route('admin.guru.update', $guru),
                        'delete_url' => route('admin.guru.destroy', $guru),
                    ];
                }
            } catch (\Throwable $e) {
                report($e);
                $guruData = [];
                $galatMuat = 'Terjadi kesalahan saat memuat data guru. Periksa koneksi database lalu muat ulang halaman.';
            }
        }

        return view('dashboard.akademik.guru.index', [
            'guruData' => $guruData,
            'daftarJenjang' => $dataJenjang,
            'jenjangAdmin' => $jenjangAdmin,
            'bolehUbah' => $bolehUbah,
            'adaKolomJenjang' => $adaKolomJenjang,
            'tahunAjaran' => $tahunAktif,
            'galatMuat' => $galatMuat,
            'peranLabel' => Akses::label($user->role),
            'adminTanpaJenjang' => Akses::adminTanpaJenjang($user),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->bisa('guru.ubah'), 403);

        $data = $this->validasi($request);
        $adaKolomJenjang = Guru::siapJenjang();

        $payload = [
            'nama' => $data['nama'],
            'nip' => $data['nip'] ?? null,
            'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
            'aktif' => $request->boolean('aktif', true),
        ];

        if ($adaKolomJenjang) {
            $payload['jenjang'] = $data['jenjang'] ?? null;
        }

        $guru = Guru::create($payload);

        CatatanAktivitas::catat('tambah_guru', $guru, [
            'nama' => $guru->nama,
            'jenjang' => $payload['jenjang'] ?? null,
        ]);

        return back()->with('success', 'Data guru '.$guru->nama.' berhasil ditambahkan.');
    }

    public function update(Request $request, Guru $guru)
    {
        abort_unless(auth()->user()->bisa('guru.ubah'), 403);
        $this->pastikanBolehKelola($guru);

        $data = $this->validasi($request);
        $adaKolomJenjang = Guru::siapJenjang();

        $payload = [
            'nama' => $data['nama'],
            'nip' => $data['nip'] ?? null,
            'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
            'aktif' => $request->boolean('aktif', true),
        ];

        if ($adaKolomJenjang) {
            $payload['jenjang'] = $data['jenjang'] ?? null;
        }

        $guru->update($payload);

        CatatanAktivitas::catat('ubah_guru', $guru, [
            'nama' => $guru->nama,
            'jenjang' => $payload['jenjang'] ?? null,
        ]);

        return back()->with('success', 'Data guru '.$guru->nama.' berhasil diperbarui.');
    }

    public function destroy(Guru $guru)
    {
        abort_unless(auth()->user()->bisa('guru.ubah'), 403);
        $this->pastikanBolehKelola($guru);

        if ($guru->kelas()->exists()) {
            return back()->with('error', 'Guru ini masih menjadi wali kelas. Ganti wali kelas terlebih dahulu.');
        }

        $nama = $guru->nama;
        $jenjang = $guru->getAttribute('jenjang');
        $guru->delete();

        CatatanAktivitas::catat('hapus_guru', null, [
            'nama' => $nama,
            'jenjang' => $jenjang,
        ]);

        return back()->with('success', 'Data guru '.$nama.' berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request): array
    {
        $user = auth()->user();

        $slugValid = array_map(
            static fn (array $jenjang): string => (string) $jenjang['slug'],
            Jenjang::semua()
        );

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'nip' => ['nullable', 'string', 'max:50'],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'aktif' => ['nullable', 'boolean'],
            'jenjang' => ['nullable', 'string', Rule::in($slugValid)],
        ], [
            'nama.required' => 'Nama guru wajib diisi.',
            'nama.max' => 'Nama guru maksimal 150 karakter.',
            'nip.max' => 'NIP maksimal 50 karakter.',
            'jenis_kelamin.in' => 'Jenis kelamin tidak dikenali.',
            'jenjang.in' => 'Jenjang yang dipilih tidak terdaftar.',
        ]);

        if (Akses::dibatasiJenjang($user)) {
            $slug = Akses::jenjangSlug($user);

            if (! $slug) {
                abort(403, 'Akun Admin Jenjang belum memiliki jenjang.');
            }

            $data['jenjang'] = $slug;
        } else {
            $data['jenjang'] = filled($data['jenjang'] ?? null)
                ? Jenjang::normalisasi($data['jenjang'])
                : null;
        }

        return $data;
    }

    /** Admin Jenjang hanya boleh mengubah/menghapus guru di jenjangnya. */
    private function pastikanBolehKelola(Guru $guru): void
    {
        if (! Akses::dibatasiJenjang(auth()->user())) {
            return;
        }

        $slug = Akses::jenjangSlug(auth()->user());

        if (! $slug) {
            abort(403, 'Akun Admin Jenjang belum memiliki jenjang.');
        }

        $tampil = [];

        foreach ($guru->kelas()->pluck('jenjang') as $nilai) {
            $tampil[] = Jenjang::normalisasi(is_string($nilai) ? $nilai : null);
        }

        foreach ($guru->mataPelajaran()->pluck('jenjang') as $nilai) {
            $tampil[] = Jenjang::normalisasi(is_string($nilai) ? $nilai : null);
        }

        if (Guru::siapJenjang()) {
            $tampil[] = Jenjang::normalisasi($guru->getAttribute('jenjang'));
        }

        $tampil = array_values(array_unique(array_filter($tampil)));

        if (! in_array($slug, $tampil, true)) {
            abort(403, 'Data guru ini berada di luar jenjang yang Anda kelola.');
        }
    }
}
