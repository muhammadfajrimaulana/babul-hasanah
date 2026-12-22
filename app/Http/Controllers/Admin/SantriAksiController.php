<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\KredensialMail;
use App\Models\Kelas;
use App\Models\RiwayatKelas;
use App\Models\Santri;
use App\Models\User;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use App\Support\RekapJenjang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SantriAksiController extends Controller
{
    /** Reset password wali menjadi password baru yang langsung bisa dipakai. */
    public function resetPasswordWali($id)
    {
        $santri = Santri::with('user')->findOrFail($id);
        $this->pastikanJenjang($santri);

        $wali = $santri->user;

        if (! $wali || $wali->role !== 'wali_santri') {
            return back()->with('error', 'Santri ini belum memiliki akun wali santri.');
        }

        $password = Str::password(12, symbols: false);

        $wali->forceFill([
            'password' => Hash::make($password),
            'must_change_password' => false,
            'temp_password_expires_at' => null,
            'is_active' => true,
        ])->save();

        $terkirim = false;

        try {
            Mail::to($wali->email, $wali->name)->send(new KredensialMail(
                nama: $wali->name,
                email: $wali->email,
                passwordSementara: $password,
                peran: 'Wali Santri',
                judul: 'Reset Password Portal Wali Santri',
                catatan: 'Password baru untuk akun wali santri '.$santri->nama_lengkap.'.',
                wajibGanti: false,
            ));
            $terkirim = true;
        } catch (\Throwable $e) {
            report($e);
        }

        CatatanAktivitas::catat('reset_password_wali', $santri, [
            'wali_id' => $wali->id,
            'email_terkirim' => $terkirim,
        ]);

        return back()->with(
            $terkirim ? 'success' : 'error',
            $terkirim
                ? 'Password wali direset. Password baru telah dikirim ke email wali dan bisa langsung dipakai.'
                : 'Password wali direset, tetapi email gagal dikirim. Periksa konfigurasi email.'
        );
    }

    /** Pindahkan santri ke jenjang lain tanpa membuat data baru. */
    public function pindahJenjang(Request $request, $id)
    {
        $santri = Santri::findOrFail($id);
        $this->pastikanJenjang($santri);

        $data = $request->validate([
            'jenjang' => ['required', 'string'],
            'kelas' => ['required', 'string', 'max:50'],
            'alasan' => ['required', 'string', 'max:500'],
        ], [
            'jenjang.required' => 'Jenjang tujuan wajib dipilih.',
            'kelas.required' => 'Kelas tujuan wajib diisi.',
            'alasan.required' => 'Alasan pindah jenjang wajib diisi.',
        ]);

        $slug = Jenjang::normalisasi($data['jenjang']);

        if (! $slug) {
            return back()->withErrors(['jenjang' => 'Jenjang tujuan tidak valid.']);
        }

        $tujuan = Jenjang::label($slug);

        if (Jenjang::normalisasi($santri->jenjang_pendidikan) === $slug) {
            return back()->with('error', 'Santri sudah berada di jenjang tersebut.');
        }

        $tahunTujuan = Jenjang::tahunAjaran($slug, $this->tahunAjaran());
        $kelasNama = trim((string) $data['kelas']);
        $kelasTujuan = Kelas::query()
            ->where('jenjang', $slug)
            ->where('nama', $kelasNama)
            ->where('tahun_ajaran', $tahunTujuan)
            ->first();

        if ($kelasTujuan) {
            $kapasitas = Jenjang::kapasitasKelas($slug);
            $terisi = $this->jumlahSantriKelas($kelasTujuan->id, (int) $santri->id);

            if ($terisi >= $kapasitas) {
                return back()->withInput()->with(
                    'error',
                    'Kelas tujuan '.$kelasNama.' sudah penuh ('.$terisi.'/'.$kapasitas
                    .' santri). Pilih kelas lain atau naikkan kapasitas jenjang di Pengaturan Akademik.'
                );
            }
        }

        DB::transaction(function () use ($santri, $tujuan, $data, $slug, $tahunTujuan) {
            $lama = [
                'jenjang' => $santri->jenjang_pendidikan,
                'kelas' => $santri->kelas,
                'kelas_id' => $santri->kelas_id,
            ];

            $kelas = Kelas::firstOrCreate(
                [
                    'jenjang' => $slug,
                    'nama' => $data['kelas'],
                    'tahun_ajaran' => $tahunTujuan,
                ],
                ['aktif' => true]
            );

            $santri->update([
                'jenjang_pendidikan' => $tujuan,
                'kelas' => $data['kelas'],
                'kelas_id' => $kelas->id,
            ]);

            RiwayatKelas::create([
                'santri_id' => $santri->id,
                'kelas_id' => $kelas->id,
                'jenjang' => $tujuan,
                'kelas' => $data['kelas'],
                'kamar' => $santri->kamar,
                'tahun_ajaran' => $tahunTujuan,
                'semester' => '1',
                'status' => 'pindah',
                'keterangan' => $data['alasan'].' (dari '.$lama['jenjang'].' '.$lama['kelas'].')',
                'diproses_oleh' => auth()->id(),
            ]);

            CatatanAktivitas::catat('pindah_jenjang', $santri, [
                'dari' => $lama,
                'ke' => ['jenjang' => $tujuan, 'kelas' => $data['kelas']],
            ], $data['alasan']);
        });

        return back()->with('success', 'Santri berhasil dipindahkan ke jenjang '.$tujuan.'. Riwayat lama tetap tersimpan.');
    }

    /** Arsipkan santri yang keluar/berhenti (bukan dihapus). */
    public function arsipkan(Request $request, $id)
    {
        $santri = Santri::findOrFail($id);
        $this->pastikanJenjang($santri);

        $data = $request->validate([
            'status' => ['required', 'in:keluar,arsip'],
            'alasan' => ['required', 'string', 'max:500'],
        ]);

        $santri->update([
            'status_kelulusan' => $data['status'],
        ]);

        RiwayatKelas::create([
            'santri_id' => $santri->id,
            'kelas_id' => $santri->kelas_id,
            'jenjang' => $santri->jenjang_pendidikan,
            'kelas' => $santri->kelas,
            'kamar' => $santri->kamar,
            'tahun_ajaran' => $this->tahunAjaran(),
            'semester' => '1',
            'status' => 'keluar',
            'keterangan' => $data['alasan'],
            'diproses_oleh' => auth()->id(),
        ]);

        CatatanAktivitas::catat('arsipkan_santri', $santri, ['status' => $data['status']], $data['alasan']);

        // Form yang sama dipakai untuk dua status. Pesan harus mengikuti pilihan
        // pengguna, jadi status "keluar" tidak diberi pesan "diarsipkan".
        $pesan = $data['status'] === Santri::STATUS_KELUAR
            ? 'Santri berhasil ditandai Keluar / Berhenti.'
            : 'Data santri berhasil diarsipkan.';

        return back()->with('success', $pesan.' Akun wali tetap aktif untuk melihat riwayat anak.');
    }

    /** Kembalikan santri dari arsip (khusus Superadmin). */
    public function kembalikan($id)
    {
        abort_unless(Akses::superAdmin(auth()->user()), 403);

        $santri = Santri::findOrFail($id);
        $santri->update([
            'status_kelulusan' => Santri::STATUS_AKTIF,
            'tahun_lulus' => null,
        ]);

        CatatanAktivitas::catat('kembalikan_santri', $santri, [], 'Dikembalikan dari arsip oleh Superadmin');

        return back()->with('success', 'Santri dikembalikan ke status aktif.');
    }

    /**
     * Pulihkan santri dari tempat sampah (soft delete).
     *
     * Berbeda dengan kembalikan(), aksi ini mengembalikan baris yang sempat
     * ditandai terhapus. Status kelulusan sengaja tidak diubah agar riwayat
     * alumni/nilai tetap konsisten.
     */
    public function pulihkan($id)
    {
        abort_unless(Akses::superAdmin(auth()->user()), 403, 'Hanya Superadmin yang dapat memulihkan data terhapus.');

        $santri = Santri::onlyTrashed()->findOrFail($id);

        Gate::authorize('restore', $santri);

        $santri->restore();

        CatatanAktivitas::catat('pulihkan_santri', $santri, [
            'nama_lengkap' => $santri->nama_lengkap,
            'jenjang' => $santri->jenjang_pendidikan,
        ], 'Dipulihkan dari tempat sampah');

        return back()->with('success', 'Data santri berhasil dipulihkan. Seluruh riwayatnya kembali tersedia.');
    }

    /** Form proses naik kelas. */
    public function naikKelasForm(Request $request)
    {
        $user = auth()->user();
        $batasiJenjang = Akses::dibatasiJenjang($user);
        $jenjang = Jenjang::normalisasi($request->input('jenjang'));

        if ($batasiJenjang) {
            $jenjang = Akses::jenjangSlug($user) ?: $jenjang;
        }

        $daftarJenjang = collect(Jenjang::semua())
            ->filter(fn (array $j) => ! $batasiJenjang || $j['slug'] === $jenjang)
            ->map(fn (array $j) => [
                'slug' => (string) $j['slug'],
                'kode' => (string) $j['kode'],
                'nama' => (string) $j['nama'],
            ])
            ->values();

        $basis = Santri::query()->where('status_kelulusan', Santri::STATUS_AKTIF);

        if ($batasiJenjang) {
            $basis->whereIn(
                'jenjang_pendidikan',
                Akses::nilaiJenjangDb($user, Santri::class, 'jenjang_pendidikan') ?: ['__tidak_ada__']
            );
        }

        // Pilihan kelas dihitung sebelum filter kelas diterapkan agar dropdown
        // tetap memuat seluruh kelas yang tersedia.
        $barisKelas = (clone $basis)
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '')
            ->get(['jenjang_pendidikan', 'kelas']);

        $kelasPerJenjang = [];
        $semuaKelas = [];

        foreach ($barisKelas as $baris) {
            $slug = Jenjang::normalisasi($baris->jenjang_pendidikan);
            $nama = trim((string) $baris->kelas);

            if (! $slug || $nama === '') {
                continue;
            }

            $kelasPerJenjang[$slug][] = $nama;
            $semuaKelas[] = $nama;
        }

        foreach ($kelasPerJenjang as $slug => $daftar) {
            $kelasPerJenjang[$slug] = array_values(array_unique($daftar));
            usort($kelasPerJenjang[$slug], 'strnatcasecmp');
        }

        $semuaKelas = array_values(array_unique($semuaKelas));
        usort($semuaKelas, 'strnatcasecmp');

        $kelasFilter = trim((string) $request->input('kelas', ''));
        $daftarKelas = $jenjang
            ? ($kelasPerJenjang[$jenjang] ?? [])
            : $semuaKelas;

        if ($kelasFilter !== '' && ! in_array($kelasFilter, $daftarKelas, true)) {
            $daftarKelas[] = $kelasFilter;
            usort($daftarKelas, 'strnatcasecmp');
        }

        $basisJenjang = clone $basis;

        if ($jenjang) {
            $basisJenjang->whereIn(
                'jenjang_pendidikan',
                RekapJenjang::nilaiDb(Santri::class, 'jenjang_pendidikan', $jenjang) ?: ['__tidak_ada__']
            );
        }

        $santris = $kelasFilter !== ''
            ? (clone $basisJenjang)->where('kelas', $kelasFilter)->orderBy('nama_lengkap')->get()
            : collect();

        $tahunAjaran = Jenjang::tahunAjaran($jenjang, $this->tahunAjaran());
        $tahunTarget = (string) old('tahun_ajaran', $tahunAjaran);

        if (! preg_match('/^\d{4}\/\d{4}$/', $tahunTarget)) {
            $tahunTarget = $tahunAjaran;
        }

        $infoSantri = [];
        $santriJs = [];

        if ($santris->isNotEmpty()) {
            $slugSantri = $santris
                ->map(fn (Santri $s) => Jenjang::normalisasi($s->jenjang_pendidikan) ?: (string) $s->jenjang_pendidikan)
                ->filter()
                ->unique()
                ->values()
                ->all();

            $kelasMaster = collect();

            if (Kelas::siap() && $slugSantri !== []) {
                $kelasMaster = Kelas::query()
                    ->whereIn('jenjang', $slugSantri)
                    ->where('tahun_ajaran', $tahunTarget)
                    ->get()
                    ->keyBy(fn (Kelas $k) => $k->jenjang.'|'.$k->nama);
            }

            $idKelas = $kelasMaster->pluck('id')->all();
            $terisiKelas = [];

            if ($idKelas !== []) {
                $terisiKelas = Santri::query()
                    ->whereIn('kelas_id', $idKelas)
                    ->where(function ($q) {
                        $q->whereNull('status_kelulusan')
                            ->orWhere('status_kelulusan', Santri::STATUS_AKTIF);
                    })
                    ->selectRaw('kelas_id, COUNT(*) as jumlah')
                    ->groupBy('kelas_id')
                    ->pluck('jumlah', 'kelas_id')
                    ->map(fn ($n) => (int) $n)
                    ->all();
            }

            foreach ($santris as $santri) {
                $slug = Jenjang::normalisasi($santri->jenjang_pendidikan)
                    ?: (string) $santri->jenjang_pendidikan;
                $kelasLama = trim((string) $santri->kelas);
                $kelasNaik = $this->naikkanKelas($kelasLama);
                $kapasitas = Jenjang::kapasitasKelas($slug);
                $naikOtomatis = (bool) preg_match('/\d+/', $kelasLama);

                $buatInfo = function (string $namaTujuan) use ($slug, $kapasitas, $kelasMaster, $terisiKelas, $santri) {
                    $master = $kelasMaster->get($slug.'|'.$namaTujuan);
                    $terisi = $master
                        ? (int) ($terisiKelas[$master->id] ?? 0) - ((int) $santri->kelas_id === (int) $master->id ? 1 : 0)
                        : 0;
                    $terisi = max(0, $terisi);

                    return [
                        'nama' => $namaTujuan,
                        'ada' => (bool) $master,
                        'terisi' => $terisi,
                        'kapasitas' => $kapasitas,
                        'tersisa' => max(0, $kapasitas - $terisi),
                        'penuh' => $master ? $terisi >= $kapasitas : false,
                    ];
                };

                $tujuan = [
                    'naik' => $buatInfo($kelasNaik),
                    'tinggal' => $buatInfo($kelasLama),
                ];

                $infoSantri[$santri->id] = [
                    'slug' => $slug,
                    'naik_ke' => $kelasNaik,
                    'naik_otomatis' => $naikOtomatis,
                    'tujuan' => $tujuan,
                ];

                $santriJs[] = [
                    'id' => (string) $santri->id,
                    'nama' => (string) $santri->nama_lengkap,
                    'nis' => (string) ($santri->nomor_induk ?: '-'),
                    'jenjang' => $slug,
                    'jenjang_label' => Jenjang::label($santri->jenjang_pendidikan) ?: '-',
                    'kelas' => $kelasLama,
                    'naik_ke' => $kelasNaik,
                    'naik_otomatis' => $naikOtomatis,
                    'tujuan' => $tujuan,
                ];
            }
        }

        $riwayatTerbaru = collect();

        try {
            $queryRiwayat = RiwayatKelas::query()
                ->with(['santri', 'pemroses'])
                ->whereIn('status', ['naik', 'tinggal', 'dibatalkan'])
                ->latest('id');

            if ($batasiJenjang) {
                $queryRiwayat->whereIn(
                    'jenjang',
                    Akses::nilaiJenjangDb($user, RiwayatKelas::class, 'jenjang') ?: ['__tidak_ada__']
                );
            } elseif ($jenjang) {
                $queryRiwayat->whereIn(
                    'jenjang',
                    RekapJenjang::nilaiDb(RiwayatKelas::class, 'jenjang', $jenjang) ?: ['__tidak_ada__']
                );
            }

            $riwayatTerbaru = $queryRiwayat->limit(8)->get();
        } catch (\Throwable $e) {
            $riwayatTerbaru = collect();
        }

        $mulaiDepan = (int) explode('/', Akademik::tahunAjaranSekarang())[0] + 1;
        $tahunDepan = $mulaiDepan.'/'.($mulaiDepan + 1);
        $tahunPilihan = array_values(array_unique(array_merge(
            [$tahunAjaran, $tahunDepan],
            Akademik::tahunAjaranPilihan()
        )));

        return view('dashboard.santri.naik-kelas', [
            'santris' => $santris,
            'santriJs' => $santriJs,
            'infoSantri' => $infoSantri,
            'daftarKelas' => $daftarKelas,
            'kelasPerJenjang' => $kelasPerJenjang,
            'semuaKelas' => $semuaKelas,
            'daftarJenjang' => $daftarJenjang,
            'jenjang' => $jenjang,
            'kelasFilter' => $kelasFilter,
            'tahunAjaran' => $tahunAjaran,
            'tahunPilihan' => $tahunPilihan,
            'bisaPilihJenjang' => ! $batasiJenjang,
            'riwayatTerbaru' => $riwayatTerbaru,
            'bisaRollback' => Akses::superAdmin($user),
        ]);
    }

    /** Simpan proses naik kelas / tinggal kelas. */
    public function naikKelasProses(Request $request)
    {
        $data = $request->validate([
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', 'in:1,2'],
            'santri_id' => ['required', 'array', 'min:1'],
            'santri_id.*' => ['integer'],
            'status' => ['required', 'array'],
            'status.*' => ['required', 'in:naik,tinggal'],
        ], [
            'santri_id.required' => 'Pilih minimal satu santri untuk diproses.',
            'santri_id.min' => 'Pilih minimal satu santri untuk diproses.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus 2026/2027.',
        ]);

        if (! Kelas::siap()) {
            return back()->withInput()->with('error', 'Tabel kelas belum tersedia. Jalankan migrasi terlebih dahulu.');
        }

        $diproses = 0;
        $dilewatiKapasitas = 0;
        $dilewatiSudah = 0;
        $dilewatiJenjang = 0;

        DB::transaction(function () use ($data, &$diproses, &$dilewatiKapasitas, &$dilewatiSudah, &$dilewatiJenjang) {
            foreach ($data['santri_id'] as $id) {
                $santri = Santri::find($id);

                if (! $santri || ! Akses::cocokJenjang(auth()->user(), $santri->jenjang_pendidikan)) {
                    $dilewatiJenjang++;

                    continue;
                }

                $status = $data['status'][$id] ?? null;

                if (! in_array($status, ['naik', 'tinggal'], true)) {
                    continue;
                }

                $sudahDiproses = RiwayatKelas::query()
                    ->where('santri_id', $santri->id)
                    ->where('tahun_ajaran', $data['tahun_ajaran'])
                    ->where('semester', $data['semester'])
                    ->whereIn('status', ['naik', 'tinggal'])
                    ->exists();

                if ($sudahDiproses) {
                    $dilewatiSudah++;

                    continue;
                }

                $kelasLama = trim((string) $santri->kelas);

                if ($kelasLama === '') {
                    $dilewatiJenjang++;

                    continue;
                }

                $kelasBaru = $status === 'naik' ? $this->naikkanKelas($kelasLama) : $kelasLama;
                $slugJenjang = Jenjang::normalisasi($santri->jenjang_pendidikan)
                    ?: $santri->jenjang_pendidikan;

                $kelas = Kelas::query()
                    ->where('jenjang', $slugJenjang)
                    ->where('nama', $kelasBaru)
                    ->where('tahun_ajaran', $data['tahun_ajaran'])
                    ->first();

                if (! $kelas) {
                    $kelas = Kelas::create([
                        'jenjang' => $slugJenjang,
                        'nama' => $kelasBaru,
                        'tingkat' => $this->tingkatKelas($kelasBaru),
                        'tahun_ajaran' => $data['tahun_ajaran'],
                        'aktif' => true,
                    ]);
                }

                $kapasitas = Jenjang::kapasitasKelas($slugJenjang);

                if ($this->jumlahSantriKelas($kelas->id, (int) $santri->id) >= $kapasitas) {
                    $dilewatiKapasitas++;

                    continue;
                }

                $santri->update(['kelas' => $kelasBaru, 'kelas_id' => $kelas->id]);

                RiwayatKelas::create([
                    'santri_id' => $santri->id,
                    'kelas_id' => $kelas->id,
                    'jenjang' => $santri->jenjang_pendidikan,
                    'kelas' => $kelasBaru,
                    'kamar' => $santri->kamar,
                    'tahun_ajaran' => $data['tahun_ajaran'],
                    'semester' => $data['semester'],
                    'status' => $status,
                    'keterangan' => $status === 'naik'
                        ? 'Naik dari '.$kelasLama.' ke '.$kelasBaru
                        : 'Tinggal di kelas '.$kelasLama,
                    'diproses_oleh' => auth()->id(),
                ]);

                CatatanAktivitas::catat('naik_kelas', $santri, [
                    'dari' => $kelasLama,
                    'ke' => $kelasBaru,
                    'status' => $status,
                    'tahun_ajaran' => $data['tahun_ajaran'],
                    'semester' => $data['semester'],
                ]);

                $diproses++;
            }
        });

        $pesan = $diproses.' santri berhasil diproses. Nilai dan riwayat lama tetap tersimpan.';

        $dilewati = [];

        if ($dilewatiKapasitas > 0) {
            $dilewati[] = $dilewatiKapasitas.' karena kapasitas kelas tujuan penuh';
        }
        if ($dilewatiSudah > 0) {
            $dilewati[] = $dilewatiSudah.' karena sudah diproses pada periode ini';
        }
        if ($dilewatiJenjang > 0) {
            $dilewati[] = $dilewatiJenjang.' karena data jenjang/kelas tidak valid';
        }

        if ($dilewati !== []) {
            $pesan .= ' Dilewati: '.implode('; ', $dilewati).'.';
        }

        $parameterKembali = array_filter([
            'jenjang' => $request->input('jenjang'),
            'kelas' => $request->input('kelas'),
        ], fn ($nilai) => $nilai !== null && $nilai !== '');

        return redirect()
            ->route('admin.santri.naik-kelas', $parameterKembali)
            ->with($diproses > 0 ? 'success' : 'error', $pesan);
    }

    /** Rollback kenaikan kelas (khusus Superadmin, wajib alasan). */
    public function rollbackNaikKelas(Request $request, RiwayatKelas $riwayat)
    {
        abort_unless(Akses::superAdmin(auth()->user()), 403);

        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:500'],
        ]);

        $santri = $riwayat->santri;

        if (! $santri) {
            return back()->with('error', 'Data santri untuk riwayat ini tidak ditemukan.');
        }

        // Kelas sebelum proses ada di keterangan; fallback ke riwayat sebelumnya.
        $sebelumnya = RiwayatKelas::query()
            ->where('santri_id', $santri->id)
            ->where('id', '<', $riwayat->id)
            ->orderByDesc('id')
            ->first();

        $kelasLama = $sebelumnya?->kelas;

        if (! $kelasLama && preg_match('/Naik dari (.+?) ke /', (string) $riwayat->keterangan, $m)) {
            $kelasLama = $m[1];
        }

        if (! $kelasLama) {
            return back()->with('error', 'Kelas sebelum kenaikan tidak dapat ditentukan. Periksa riwayat secara manual.');
        }

        DB::transaction(function () use ($santri, $riwayat, $kelasLama, $data) {
            $santri->update(['kelas' => $kelasLama, 'kelas_id' => null]);
            $riwayat->update(['status' => 'dibatalkan', 'keterangan' => $riwayat->keterangan.' | Dibatalkan: '.$data['alasan']]);

            CatatanAktivitas::catat('rollback_naik_kelas', $santri, [
                'riwayat_id' => $riwayat->id,
                'dikembalikan_ke' => $kelasLama,
            ], $data['alasan']);
        });

        return back()->with('success', 'Kenaikan kelas dibatalkan dan dicatat di log aktivitas.');
    }

    private function pastikanJenjang(Santri $santri): void
    {
        abort_unless(
            Akses::cocokJenjang(auth()->user(), $santri->jenjang_pendidikan),
            403,
            'Data santri ini berada di luar jenjang yang Anda tangani.'
        );
    }

    /** Jumlah santri aktif pada satu kelas, opsional tanpa mengecualikan santri tertentu. */
    private function jumlahSantriKelas(int $kelasId, ?int $kecualiSantriId = null): int
    {
        $query = Santri::query()
            ->where('kelas_id', $kelasId)
            ->where(function ($q) {
                $q->whereNull('status_kelulusan')
                    ->orWhere('status_kelulusan', Santri::STATUS_AKTIF);
            });

        if ($kecualiSantriId) {
            $query->whereKeyNot($kecualiSantriId);
        }

        return (int) $query->count();
    }

    private function naikkanKelas(string $kelas): string
    {
        $kelas = trim($kelas);

        if ($kelas === '') {
            return $kelas;
        }

        $hasil = preg_replace_callback(
            '/\d+/',
            fn (array $m) => (string) ((int) $m[0] + 1),
            $kelas,
            1
        );

        return $hasil ?? $kelas;
    }

    private function tingkatKelas(string $kelas): ?int
    {
        return preg_match('/\d+/', $kelas, $m) ? (int) $m[0] : null;
    }

    private function tahunAjaran(): string
    {
        return now()->month >= 7
            ? now()->year.'/'.(now()->year + 1)
            : (now()->year - 1).'/'.now()->year;
    }
}
