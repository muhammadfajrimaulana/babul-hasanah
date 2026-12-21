<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\PendaftaranOnline;
use App\Models\Santri;
use App\Models\User;
use App\Support\Akses;
use App\Support\Jenjang;
use App\Support\Kelulusan;
use App\Support\KodeUnik;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Input manual santri (tombol "Tambah Santri Baru") serta edit/update.
 * Import Excel tetap ditangani SantriController yang sudah ada.
 */
class SantriFormController extends Controller
{
    public function create()
    {
        Gate::authorize('create', Santri::class);

        $user = auth()->user();
        $jenjangList = Jenjang::namaSemua();

        // Admin Jenjang hanya boleh memilih jenjang yang ditanganinya.
        if (Akses::dibatasiJenjang($user)) {
            $jenjangList = [Akses::namaJenjang($user)];
        }

        return view('dashboard.santri.create', [
            'jenjangList' => $jenjangList,
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Santri::class);

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['nullable', Rule::in(array_keys(Santri::JENIS_KELAMIN))],
            'nomor_induk' => ['nullable', 'string', 'max:50', 'unique:santri,nomor_induk'],
            'jenjang_pendidikan' => ['required', 'string', 'max:150'],
            'kelas' => ['nullable', 'string', 'max:50'],
            'nama_wali' => ['nullable', 'string', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'email_wali' => ['nullable', 'email', 'max:255'],
            'email_santri' => ['nullable', 'email', 'max:255', 'different:email_wali'],
            'no_hp_wali' => ['nullable', 'string', 'max:20'],
        ]);

        // Admin Jenjang tidak boleh menambah santri di luar jenjangnya.
        Gate::authorize('jenjang', [Santri::class, $data['jenjang_pendidikan']]);
        abort_unless(
            Akses::cocokJenjang(auth()->user(), $data['jenjang_pendidikan']),
            403,
            'Jenjang yang dipilih berada di luar wewenang Anda.'
        );

        // Jika email wali diisi, cek apakah sudah dipakai akun lain
        $userLama = null;
        if (! empty($data['email_wali'])) {
            $userLama = User::where('email', $data['email_wali'])->first();

            if ($userLama && $userLama->role !== 'wali_santri') {
                return back()->withInput()->withErrors([
                    'email_wali' => "Email ini sudah dipakai akun lain (role: {$userLama->role}). Gunakan email berbeda.",
                ]);
            }
        }

        if (! empty($data['email_santri'])) {
            if (! Santri::siapEmailSantri()) {
                return back()->withInput()->withErrors([
                    'email_santri' => 'Kolom email santri belum tersedia. Jalankan php artisan migrate terlebih dahulu.',
                ]);
            }

            if (User::where('email', $data['email_santri'])->exists()) {
                return back()->withInput()->withErrors([
                    'email_santri' => 'Email santri sudah dipakai akun lain. Gunakan email berbeda.',
                ]);
            }

            if (Santri::where('email_santri', $data['email_santri'])->exists()) {
                return back()->withInput()->withErrors([
                    'email_santri' => 'Email santri sudah dipakai santri lain.',
                ]);
            }
        }

        $hasil = DB::transaction(function () use ($data, $userLama) {
            $user = null;
            $rawPassword = null;

            if (! empty($data['email_wali'])) {
                if ($userLama) {
                    // Wali sudah punya akun (misalnya anak kedua): tautkan saja
                    $user = $userLama;
                } else {
                    $rawPassword = 'babul'.Str::random(6);

                    $user = User::create([
                        'name' => $data['nama_wali'] ?: $data['nama_lengkap'],
                        'email' => $data['email_wali'],
                        'password' => Hash::make($rawPassword),
                        'role' => 'wali_santri',
                        'phone' => $data['no_hp_wali'] ?? null,
                    ]);
                }
            }

            // Nomor induk otomatis jika dikosongkan admin
            $nomorInduk = $data['nomor_induk'] ?? null;
            if (! $nomorInduk) {
                $nomorInduk = KodeUnik::nomorInduk();
            }

            $dataSantri = [
                'user_id' => $user?->id,
                'nomor_induk' => $nomorInduk,
                'nama_lengkap' => $data['nama_lengkap'],
                'jenjang_pendidikan' => $data['jenjang_pendidikan'],
                'kelas' => $data['kelas'] ?? null,
                'alamat' => $data['alamat'] ?? null,
                'nama_wali' => $data['nama_wali'] ?? null,
            ];

            if (Santri::siapEmailSantri() && ! empty($data['email_santri'])) {
                $dataSantri['email_santri'] = $data['email_santri'];
            }

            if (Santri::siapJenisKelamin()) {
                $dataSantri['jenis_kelamin'] = Santri::normalisasiJenisKelamin($data['jenis_kelamin'] ?? null);
            }

            Santri::create($dataSantri);

            return ['rawPassword' => $rawPassword];
        });

        $flash = [
            'success' => 'Santri baru berhasil ditambahkan.',
        ];

        // Link WhatsApp hanya dibuat jika akun wali baru dibuat dan nomor HP ada
        if ($hasil['rawPassword'] && ! empty($data['no_hp_wali'])) {
            $phone = preg_replace('/\D/', '', $data['no_hp_wali']);
            if (str_starts_with($phone, '0')) {
                $phone = '62'.substr($phone, 1);
            }

            $pesan = "Assalamu'alaikum, data santri atas nama *{$data['nama_lengkap']}* telah terdaftar di Pesantren Babul Hasanah.\n\n"
                ."Silakan login ke Portal Wali Santri:\n"
                ."Email: {$data['email_wali']}\n"
                ."Password: {$hasil['rawPassword']}\n\n"
                ."Link login:\n".route('login');

            $flash['wa_link'] = "https://wa.me/{$phone}?text=".urlencode($pesan);
            $flash['nama_santri'] = $data['nama_lengkap'];
            $flash['success'] .= ' Akun portal wali telah dibuat.';
        }

        return redirect()->route('admin.santri.index')->with($flash);
    }

    public function edit($id)
    {
        $santri = Santri::with([
            'user',
            'pendaftaranOnline',
            'waliUsers',
            'kelasModel.waliKelas',
        ])->findOrFail($id);

        Gate::authorize('update', $santri);
        abort_unless(
            Akses::cocokJenjang(auth()->user(), $santri->jenjang_pendidikan),
            403,
            'Data santri ini berada di luar jenjang yang Anda tangani.'
        );

        $user = auth()->user();
        $pendaftaranOnline = $this->pendaftaranSantri($santri);
        $profil = $this->profilEfektif($santri, $pendaftaranOnline);

        $semuaJenjang = Jenjang::semua();
        if (Akses::dibatasiJenjang($user)) {
            $slugAdmin = Akses::jenjangSlug($user);
            $semuaJenjang = array_values(array_filter(
                $semuaJenjang,
                fn (array $j) => $j['slug'] === $slugAdmin
            ));
        }

        $daftarKelas = [];
        if (Kelas::siap()) {
            try {
                $query = Kelas::query()
                    ->orderBy('jenjang')
                    ->orderBy('nama')
                    ->orderBy('tahun_ajaran');

                if (Akses::dibatasiJenjang($user)) {
                    $query->where('jenjang', Akses::jenjangSlug($user) ?: '__tidak_ada__');
                }

                $daftarKelas = $query->get()->map(fn (Kelas $k) => [
                    'id' => $k->id,
                    'nama' => (string) $k->nama,
                    'jenjang' => Jenjang::normalisasi($k->jenjang) ?: (string) $k->jenjang,
                    'tahun_ajaran' => (string) ($k->tahun_ajaran ?? ''),
                    'aktif' => (bool) $k->aktif,
                ])->all();
            } catch (\Throwable $e) {
                $daftarKelas = [];
            }
        }

        $jenjangAktif = Jenjang::normalisasi($santri->jenjang_pendidikan) ?: '';

        return view('dashboard.santri.edit', compact(
            'santri',
            'pendaftaranOnline',
            'profil',
            'semuaJenjang',
            'daftarKelas',
            'jenjangAktif'
        ));
    }

    public function update(Request $request, $id)
    {
        $santri = Santri::with(['user', 'alumni'])->findOrFail($id);

        Gate::authorize('update', $santri);
        abort_unless(
            Akses::cocokJenjang(auth()->user(), $santri->jenjang_pendidikan),
            403,
            'Data santri ini berada di luar jenjang yang Anda tangani.'
        );

        $data = $request->validate([
            'nomor_induk' => ['nullable', 'string', 'max:50', 'unique:santri,nomor_induk,'.$santri->id],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['nullable', Rule::in(array_keys(Santri::JENIS_KELAMIN))],
            'tempat_tanggal_lahir' => ['nullable', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'jenjang_pendidikan' => ['required', 'string', 'max:150'],
            'kelas_id' => ['nullable', 'integer'],
            'kelas' => ['nullable', 'string', 'max:50'],
            'nama_wali' => ['nullable', 'string', 'max:255'],
            'hubungan_wali' => ['nullable', Rule::in(['ayah', 'ibu', 'wali'])],
            'no_hp_wali' => ['nullable', 'string', 'max:30'],
            'pekerjaan_wali' => ['nullable', 'string', 'max:150'],
            'email_santri' => ['nullable', 'email', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:2000'],
        ], [
            'hubungan_wali.in' => 'Hubungan wali harus Ayah, Ibu, atau Wali.',
        ]);

        // Jenjang disimpan sebagai nama resmi (konsisten dengan impor & PPDB).
        $slugJenjang = Jenjang::normalisasi($data['jenjang_pendidikan'] ?? null);
        if (! $slugJenjang) {
            return back()->withInput()->withErrors([
                'jenjang_pendidikan' => 'Jenjang yang dipilih tidak dikenali.',
            ]);
        }
        $data['jenjang_pendidikan'] = Jenjang::label($slugJenjang);

        if (! empty($data['email_santri'])) {
            if (! Santri::siapEmailSantri()) {
                return back()->withInput()->withErrors([
                    'email_santri' => 'Kolom email santri belum tersedia. Jalankan php artisan migrate terlebih dahulu.',
                ]);
            }

            if (Santri::where('email_santri', $data['email_santri'])
                ->whereKeyNot($santri->id)
                ->exists()
            ) {
                return back()->withInput()->withErrors([
                    'email_santri' => 'Email santri sudah dipakai santri lain.',
                ]);
            }

            // Akun alumni yang sudah ada boleh mempertahankan email yang sama.
            $pemilikEmail = User::where('email', $data['email_santri'])->first();
            $userIdAlumni = Kelulusan::siapTautan() ? $santri->alumni?->user_id : null;

            if ($pemilikEmail && $pemilikEmail->id !== $userIdAlumni) {
                return back()->withInput()->withErrors([
                    'email_santri' => 'Email santri sudah dipakai akun lain.',
                ]);
            }
        }

        // Jenjang baru juga harus tetap di dalam wewenang user.
        Gate::authorize('jenjang', [Santri::class, $data['jenjang_pendidikan']]);
        abort_unless(
            Akses::cocokJenjang(auth()->user(), $data['jenjang_pendidikan']),
            403,
            'Jenjang yang dipilih berada di luar wewenang Anda.'
        );

        // Kolom profil baru: tolak dengan pesan jelas bila migrasi belum jalan.
        foreach (Santri::KOLOM_PROFIL as $kolom) {
            if (! Santri::siapKolom($kolom)) {
                if (filled($data[$kolom] ?? null)) {
                    return back()->withInput()->withErrors([
                        $kolom => 'Kolom data santri belum tersedia. Jalankan php artisan migrate terlebih dahulu.',
                    ]);
                }

                unset($data[$kolom]);
            }
        }

        // Sinkronkan kelas dengan master kelas (bila tabel kelas tersedia).
        $namaKelas = trim((string) ($data['kelas'] ?? ''));
        $kelasId = null;

        if (Kelas::siap()) {
            $master = null;

            if (! empty($data['kelas_id'])) {
                $master = Kelas::find($data['kelas_id']);
                $slugMaster = $master ? (Jenjang::normalisasi($master->jenjang) ?: (string) $master->jenjang) : null;

                if (! $master || $slugMaster !== $slugJenjang) {
                    return back()->withInput()->withErrors([
                        'kelas_id' => 'Kelas yang dipilih tidak sesuai dengan jenjang santri.',
                    ]);
                }
            } elseif ($namaKelas !== '') {
                $master = Kelas::query()
                    ->where('nama', $namaKelas)
                    ->orderByDesc('aktif')
                    ->get()
                    ->first(fn (Kelas $k) => (Jenjang::normalisasi($k->jenjang) ?: (string) $k->jenjang) === $slugJenjang);
            }

            if ($master) {
                $kelasLamaId = (int) ($santri->kelas_id ?? 0);

                if ($kelasLamaId !== (int) $master->id) {
                    $kapasitas = Jenjang::kapasitasKelas($master->jenjang ?: $slugJenjang);
                    $terisi = Santri::query()
                        ->where('kelas_id', $master->id)
                        ->whereKeyNot($santri->id)
                        ->where(function ($q) {
                            $q->whereNull('status_kelulusan')
                                ->orWhere('status_kelulusan', Santri::STATUS_AKTIF);
                        })
                        ->count();

                    if ($terisi >= $kapasitas) {
                        return back()->withInput()->withErrors([
                            'kelas_id' => 'Kelas '.$master->nama.' sudah penuh ('.$terisi.'/'.$kapasitas
                                .' santri). Pilih kelas lain atau naikkan kapasitas jenjang di Pengaturan Akademik.',
                        ]);
                    }
                }

                $kelasId = $master->id;
                $namaKelas = (string) $master->nama;
            }
        }

        $data['kelas'] = $namaKelas !== '' ? $namaKelas : null;

        if (Santri::siapKolom('kelas_id')) {
            $data['kelas_id'] = $kelasId;
        } else {
            unset($data['kelas_id']);
        }

        if (! Santri::siapEmailSantri()) {
            unset($data['email_santri']);
        }

        if (! Santri::siapJenisKelamin()) {
            unset($data['jenis_kelamin']);
        } else {
            $data['jenis_kelamin'] = Santri::normalisasiJenisKelamin($data['jenis_kelamin'] ?? null);
        }

        if (isset($data['hubungan_wali']) && $data['hubungan_wali'] !== null) {
            $data['hubungan_wali'] = strtolower((string) $data['hubungan_wali']);
        }

        $santri->update($data);

        return redirect()
            ->route('admin.santri.detail', $santri->id)
            ->with('success', 'Data santri berhasil diperbarui.');
    }

    /** Arsip PPDB santri: relasi utama, fallback lewat email akun wali. */
    private function pendaftaranSantri(Santri $santri): ?PendaftaranOnline
    {
        if ($santri->pendaftaranOnline) {
            return $santri->pendaftaranOnline;
        }

        $email = $santri->user?->email;

        return $email
            ? PendaftaranOnline::where('email', $email)->latest()->first()
            : null;
    }

    /**
     * Nilai efektif untuk form edit. Kolom santri menjadi sumber utama;
     * arsip PPDB dipakai sebagai fallback bila kolom santri masih kosong.
     *
     * @return array<string, string>
     */
    private function profilEfektif(Santri $santri, ?PendaftaranOnline $p): array
    {
        $namaWali = trim((string) (($santri->nama_wali ?: null)
            ?: ($p->nama_ortu_wali ?? null)
            ?: ($santri->user?->name ?? '')));

        $hubungan = strtolower(trim((string) ($santri->hubungan_wali ?? '')));
        if (! in_array($hubungan, ['ayah', 'ibu', 'wali'], true)) {
            $hubungan = '';

            if ($santri->relationLoaded('waliUsers')) {
                $waliUtama = $santri->waliUsers
                    ->sortByDesc(fn ($u) => (int) ($u->pivot->utama ?? 0))
                    ->first();

                if ($waliUtama && filled($waliUtama->pivot->hubungan ?? null)) {
                    $kandidat = strtolower(trim((string) $waliUtama->pivot->hubungan));
                    if (in_array($kandidat, ['ayah', 'ibu', 'wali'], true)) {
                        $hubungan = $kandidat;
                    }
                }
            }

            if ($hubungan === '' && $p && $namaWali !== '') {
                $namaKecil = mb_strtolower($namaWali);
                if ($namaKecil === mb_strtolower(trim((string) ($p->nama_ayah ?? '')))) {
                    $hubungan = 'ayah';
                } elseif ($namaKecil === mb_strtolower(trim((string) ($p->nama_ibu ?? '')))) {
                    $hubungan = 'ibu';
                }
            }

            $hubungan = $hubungan ?: 'wali';
        }

        $ambil = function (string $kolom, mixed $fallback) use ($santri): string {
            $nilaiSantri = trim((string) ($santri->{$kolom} ?? ''));

            return $nilaiSantri !== '' ? $nilaiSantri : trim((string) ($fallback ?? ''));
        };

        return [
            'nama_lengkap' => (string) ($santri->nama_lengkap ?? ''),
            'nama_wali' => $namaWali,
            'hubungan_wali' => $hubungan,
            'tempat_tanggal_lahir' => $ambil('tempat_tanggal_lahir', $p->tempat_tanggal_lahir ?? ''),
            'no_hp' => $ambil('no_hp', $p->no_hp_aktif ?? ''),
            'no_hp_wali' => $ambil('no_hp_wali', ($p->no_hp_ortu ?? null) ?: ($santri->user?->phone ?? '')),
            'pekerjaan_wali' => $ambil('pekerjaan_wali', $p->pekerjaan_ortu ?? ''),
            'alamat' => trim((string) (($santri->alamat ?: null) ?: ($p->alamat_domisili ?? ''))),
            'email_santri' => (string) ($santri->email_santri ?? ''),
        ];
    }
}
