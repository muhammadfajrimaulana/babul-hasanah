<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Public\PendaftaranOnlineController as PublicPendaftaranController;
use App\Mail\KredensialMail;
use App\Models\Alumni;
use App\Models\PendaftaranOnline;
use App\Models\RiwayatKelas;
use App\Models\Santri;
use App\Models\User;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use App\Support\Kelulusan;
use App\Support\KodeUnik;
use App\Support\RekapJenjang;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PendaftaranController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        // Pendaftar yang sudah diterima tidak lagi tampil di halaman verifikasi
        // karena datanya sudah dipindahkan menjadi Data Santri.
        $query = PendaftaranOnline::query()->where(function ($q) {
            $q->whereNull('status_pendaftaran')
                ->orWhere('status_pendaftaran', '!=', 'diterima');
        });

        // Admin Jenjang hanya melihat pendaftar pada jenjangnya.
        if (Akses::dibatasiJenjang($user)) {
            $query->whereIn(
                'jenjang_tujuan',
                Akses::nilaiJenjangDb($user, PendaftaranOnline::class, 'jenjang_tujuan') ?: ['__tidak_ada__']
            );
        }

        // Superadmin & Pembina boleh memilih satu jenjang; role lain tetap
        // melihat cakupan bawaan mereka (Admin Jenjang terkunci pada jenjangnya).
        $bisaFilterJenjang = ! Akses::dibatasiJenjang($user)
            && in_array(Akses::normalisasi($user?->role), ['super_admin', 'pembina'], true);
        $daftarJenjang = $bisaFilterJenjang ? Jenjang::semua() : [];

        $totalSemua = (clone $query)->count();
        $filterJenjang = '';
        $jenjangFilterDb = null;

        if ($bisaFilterJenjang) {
            $filterJenjang = trim((string) $request->input('jenjang'));

            if ($filterJenjang !== '') {
                $slugFilter = Jenjang::normalisasi($filterJenjang);

                if ($slugFilter) {
                    $filterJenjang = $slugFilter;
                    $jenjangFilterDb = RekapJenjang::nilaiDb(
                        PendaftaranOnline::class,
                        'jenjang_tujuan',
                        $slugFilter
                    ) ?: ['__tidak_ada__'];
                } else {
                    $filterJenjang = '';
                }
            }
        }

        $query->when($jenjangFilterDb, function ($q) use ($jenjangFilterDb, $filterJenjang) {
            $nilaiSantri = $filterJenjang !== ''
                ? RekapJenjang::nilaiDb(Santri::class, 'jenjang_pendidikan', $filterJenjang)
                : [];

            $q->where(function ($w) use ($jenjangFilterDb, $nilaiSantri) {
                $w->whereIn('jenjang_tujuan', $jenjangFilterDb);

                if ($nilaiSantri !== []) {
                    $w->orWhereHas('santri', fn ($s) => $s->whereIn('jenjang_pendidikan', $nilaiSantri));
                }
            });
        });

        $totalDiterima = (clone $query)
            ->where('status_pendaftaran', 'diterima')
            ->count();

        $pendaftar = $query->latest()->get();

        // Tandai santri tertaut untuk data lama yang lolos dari filter status.
        $santriArsip = $this->petaSantriTertaut($pendaftar);

        $alumniArsip = collect();
        if (Kelulusan::siapTautan() && $santriArsip->isNotEmpty()) {
            $alumniArsip = Alumni::query()
                ->whereIn('santri_id', $santriArsip->pluck('id'))
                ->get()
                ->keyBy('santri_id');
        }

        // Pendaftar yang sudah tertaut Data Santri (termasuk data lama tanpa
        // status "diterima") juga tidak ditampilkan di halaman verifikasi.
        $pendaftar = $pendaftar
            ->reject(fn (PendaftaranOnline $item) => $santriArsip->has($item->id))
            ->values();

        foreach ($pendaftar as $item) {
            $santriTertaut = $santriArsip->get($item->id);
            $item->santri_tertaut = $santriTertaut;
            $item->alumni_tertaut = $santriTertaut
                ? $alumniArsip->get($santriTertaut->id)
                : null;
            $item->profil = $this->profilEfektifPendaftar($item, $santriTertaut);
        }

        return view('dashboard.pendaftaran.index', compact(
            'pendaftar',
            'bisaFilterJenjang',
            'daftarJenjang',
            'filterJenjang',
            'totalSemua',
            'totalDiterima'
        ));
    }

    /**
     * Tolak akses bila data pendaftar berada di luar jenjang user.
     * Role global (Super Admin, Pengasuh, Pembina) selalu lolos.
     */
    private function pastikanJenjang(PendaftaranOnline $pendaftaran): void
    {
        abort_unless(
            Akses::cocokJenjang(auth()->user(), $pendaftaran->jenjang_tujuan),
            403,
            'Data pendaftar ini berada di luar jenjang yang Anda tangani.'
        );
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status_pendaftaran' => ['required', 'in:diterima,ditolak'],
        ]);

        $pendaftaran = PendaftaranOnline::findOrFail($id);
        $this->pastikanJenjang($pendaftaran);

        if ($pendaftaran->status_pendaftaran === 'diterima') {
            return redirect()->back()->with('error', 'Pendaftar ini sudah diterima sebelumnya dan akunnya sudah dibuat!');
        }

        if ($request->status_pendaftaran === 'ditolak') {
            $pendaftaran->update(['status_pendaftaran' => 'ditolak']);

            CatatanAktivitas::catat('tolak_ppdb', $pendaftaran, [
                'no_pendaftaran' => $pendaftaran->no_pendaftaran,
            ]);

            return redirect()->back()->with('success', 'Status pendaftaran berhasil diperbarui.');
        }

        if (empty($pendaftaran->email)) {
            return redirect()->back()->with('error', 'Gagal membuat akun: Email orang tua/wali pendaftar masih kosong!');
        }

        $userLama = User::where('email', $pendaftaran->email)->first();

        if ($userLama && $userLama->role !== 'wali_santri') {
            return redirect()->back()->with(
                'error',
                "Gagal: email orang tua/wali {$pendaftaran->email} sudah dipakai akun lain (role: {$userLama->role}). Minta wali memakai email berbeda."
            );
        }

        $hasil = DB::transaction(function () use ($pendaftaran, $userLama) {
            $pendaftaran->update(['status_pendaftaran' => 'diterima']);

            $namaWali = $pendaftaran->nama_ortu_wali
                ?: ($pendaftaran->nama_ayah ?: ($pendaftaran->nama_ibu ?: $pendaftaran->nama_lengkap));

            // Wali yang sudah punya akun (anak kedua) memakai akun lama.
            if ($userLama) {
                $user = $userLama;
                $rawPassword = null;
            } else {
                $rawPassword = Str::password(12, symbols: false);

                $user = User::create([
                    'name' => $namaWali,
                    'email' => $pendaftaran->email,
                    'password' => Hash::make($rawPassword),
                    'role' => 'wali_santri',
                    'phone' => $pendaftaran->no_hp_ortu,
                    'is_active' => true,
                    // Kredensial dikirim ke email wali dan langsung dipakai untuk login.
                    'must_change_password' => false,
                    'temp_password_expires_at' => null,
                ]);
            }

            $nomorInduk = KodeUnik::nomorInduk();

            // Salin seluruh profil PPDB (TTL, HP, data wali, email santri,
            // jenis kelamin) agar Data Santri langsung sesuai dengan pendaftaran.
            $profil = $this->saringKolomSantri($this->profilSantriDariPendaftaran($pendaftaran));
            $hubunganWali = $profil['hubungan_wali'] ?? $this->hubunganWaliDariPendaftaran($pendaftaran);

            $dataSantri = array_merge($profil, [
                'user_id' => $user->id,
                'pendaftaran_online_id' => $pendaftaran->id,
                'nomor_induk' => $nomorInduk,
                'kelas' => '1',
                'kamar' => null,
                'status_kelulusan' => Santri::STATUS_AKTIF,
            ]);

            $santri = Santri::create($dataSantri);

            // Dukung ayah & ibu dengan akun berbeda lewat pivot.
            $user->anak()->syncWithoutDetaching([
                $santri->id => ['hubungan' => $hubunganWali, 'utama' => true],
            ]);

            RiwayatKelas::create([
                'santri_id' => $santri->id,
                'jenjang' => $santri->jenjang_pendidikan,
                'kelas' => $santri->kelas,
                'kamar' => $santri->kamar,
                'tahun_ajaran' => now()->month >= 7
                    ? now()->year.'/'.(now()->year + 1)
                    : (now()->year - 1).'/'.now()->year,
                'semester' => '1',
                'status' => 'naik',
                'keterangan' => 'Data awal dari PPDB',
                'diproses_oleh' => auth()->id(),
            ]);

            return ['user' => $user, 'santri' => $santri, 'rawPassword' => $rawPassword];
        });

        $emailTerkirim = false;

        if ($hasil['rawPassword']) {
            try {
                Mail::to($pendaftaran->email, $hasil['user']->name)->send(new KredensialMail(
                    nama: $hasil['user']->name,
                    email: $pendaftaran->email,
                    passwordSementara: $hasil['rawPassword'],
                    peran: 'Wali Santri',
                    judul: 'Akun Portal Wali Santri',
                    catatan: 'Akun ini terhubung dengan santri '.$pendaftaran->nama_lengkap.'.',
                    wajibGanti: false,
                ));
                $emailTerkirim = true;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        CatatanAktivitas::catat('terima_ppdb', $pendaftaran, [
            'santri_id' => $hasil['santri']->id,
            'akun_baru' => (bool) $hasil['rawPassword'],
            'email_terkirim' => $emailTerkirim,
        ]);

        $phone = preg_replace('/\D/', '', $pendaftaran->no_hp_ortu ?: ($pendaftaran->no_hp_aktif ?? ''));
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }

        $loginUrl = route('login');
        $pesanWa = "Alhamdulillah, Pendaftaran santri atas nama *{$pendaftaran->nama_lengkap}* telah *DITERIMA* di Pesantren Babul Hasanah.\n\n"
            ."Akun Portal Wali Santri: {$pendaftaran->email}\n"
            .($hasil['rawPassword']
                ? "Username dan password telah dikirim ke email wali. Gunakan kredensial tersebut untuk masuk ke portal.\n\n"
                : "Silakan gunakan password akun portal yang sudah ada.\n\n")
            ."Login melalui: {$loginUrl}";

        $waLink = "https://wa.me/{$phone}?text=".urlencode($pesanWa);

        $success = $hasil['rawPassword']
            ? 'Status berhasil diubah menjadi Diterima! Data santri & akun wali dibuat.'
            : 'Status berhasil diubah menjadi Diterima! Santri ditautkan ke akun wali yang sudah ada.';

        if ($hasil['rawPassword'] && ! $emailTerkirim) {
            $success .= ' Namun email kredensial gagal dikirim. Gunakan tombol Reset Password Wali di detail santri.';
        }

        return redirect()->back()->with([
            'success' => $success,
            'wa_link' => $waLink,
            'nama_santri' => $pendaftaran->nama_lengkap,
        ]);
    }

    /** Form edit data pendaftar sekaligus penyelarasan dengan Data Santri. */
    public function edit($id)
    {
        $pendaftaran = PendaftaranOnline::findOrFail($id);
        $this->pastikanJenjang($pendaftaran);

        $santriTertaut = $this->santriTertaut($pendaftaran);

        return view('dashboard.pendaftaran.edit', [
            'pendaftaran' => $pendaftaran,
            'jenjangList' => PublicPendaftaranController::pilihanJenjang(),
            'santriTertaut' => $santriTertaut,
            'profil' => $this->profilEfektifPendaftar($pendaftaran, $santriTertaut),
        ]);
    }

    /** Simpan perubahan data pendaftar sekaligus menyelaraskan data santri. */
    public function update(Request $request, $id)
    {
        $pendaftaran = PendaftaranOnline::findOrFail($id);
        $this->pastikanJenjang($pendaftaran);

        $pilihanJenjang = PublicPendaftaranController::pilihanJenjang();
        $jenjangLama = trim((string) $pendaftaran->jenjang_tujuan);

        // Data lama tetap bisa disimpan walau jenjangnya sudah dihapus.
        if ($jenjangLama !== '' && ! in_array($jenjangLama, $pilihanJenjang, true)) {
            $pilihanJenjang[] = $jenjangLama;
        }

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['nullable', Rule::in(array_keys(Santri::JENIS_KELAMIN))],
            'tempat_tanggal_lahir' => ['required', 'string', 'max:255'],
            'no_hp_aktif' => ['required', 'string', 'max:30'],
            'alamat_domisili' => ['required', 'string', 'max:1000'],
            // Email wali sengaja TIDAK unik: satu wali boleh mendaftarkan banyak anak.
            'email' => ['required', 'email', 'max:255'],
            'email_santri' => ['required', 'email', 'max:255', 'different:email'],
            'nama_ortu_wali' => ['required', 'string', 'max:255'],
            'no_hp_ortu' => ['required', 'string', 'max:30'],
            'pekerjaan_ortu' => ['nullable', 'string', 'max:150'],
            'asal_sekolah' => ['required', 'string', 'max:255'],
            'alamat_sekolah' => ['required', 'string', 'max:1000'],
            'tahun_lulus' => ['required', 'digits:4'],
            'nisn' => ['nullable', 'string', 'max:20'],
            'jenjang_tujuan' => ['required', Rule::in($pilihanJenjang)],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'jenis_kelamin.in' => 'Jenis kelamin tidak valid.',
            'tempat_tanggal_lahir.required' => 'Tempat tanggal lahir wajib diisi.',
            'no_hp_aktif.required' => 'Nomor handphone aktif wajib diisi.',
            'alamat_domisili.required' => 'Alamat tinggal (domisili) wajib diisi.',
            'email.required' => 'Email orang tua/wali wajib diisi.',
            'email.email' => 'Format email orang tua/wali tidak valid.',
            'email_santri.required' => 'Email santri wajib diisi untuk akun alumni kelak.',
            'email_santri.email' => 'Format email santri tidak valid.',
            'email_santri.different' => 'Email santri harus berbeda dengan email orang tua/wali.',
            'nama_ortu_wali.required' => 'Nama orang tua/wali wajib diisi.',
            'no_hp_ortu.required' => 'Nomor handphone orang tua wajib diisi.',
            'asal_sekolah.required' => 'Sekolah asal wajib diisi.',
            'alamat_sekolah.required' => 'Alamat sekolah asal wajib diisi.',
            'tahun_lulus.required' => 'Tahun lulus wajib diisi.',
            'tahun_lulus.digits' => 'Tahun lulus harus 4 angka, contoh: 2026.',
            'jenjang_tujuan.required' => 'Pilihan jenjang wajib dipilih.',
            'jenjang_tujuan.in' => 'Pilihan jenjang tidak valid.',
        ]);

        // Pastikan struktur tabel sudah mendukung 13 field PPDB.
        if ($kolomHilang = PendaftaranOnline::kolomFormHilang()) {
            return back()->withInput()->withErrors([
                'database' => PendaftaranOnline::pesanSkemaBelumSiap($kolomHilang),
            ]);
        }

        // Santri hasil verifikasi & akun wali yang tertaut (jika sudah diterima).
        $santri = $this->santriTertaut($pendaftaran);
        $userTertaut = $santri?->user ?: User::where('email', $pendaftaran->email)->first();

        // Email tidak boleh dipakai akun lain (selain akun wali yang tertaut).
        $emailPemilik = User::where('email', $validated['email'])->first();
        if ($emailPemilik && $emailPemilik->id !== $userTertaut?->id) {
            return back()->withInput()->withErrors([
                'email' => "Email orang tua/wali {$validated['email']} sudah dipakai akun lain. Gunakan email berbeda.",
            ]);
        }

        // Email santri akan jadi username akun alumni. Akun alumni yang sudah
        // terbentuk boleh mempertahankan email yang sama.
        $emailSantri = $validated['email_santri'];
        $pemilikEmailSantri = User::where('email', $emailSantri)->first();
        $pemilikDiperbolehkan = array_filter([
            $userTertaut?->id,
            Kelulusan::siapTautan() ? $santri?->alumni?->user_id : null,
        ]);

        if ($pemilikEmailSantri && ! in_array($pemilikEmailSantri->id, $pemilikDiperbolehkan, true)) {
            $rolePemilik = filled($pemilikEmailSantri->role ?? null)
                ? " (akun {$pemilikEmailSantri->role})"
                : '';

            return back()->withInput()->withErrors([
                'email_santri' => "Email santri {$emailSantri} sudah dipakai akun lain{$rolePemilik}. Gunakan email berbeda, atau pastikan akun alumni sudah tertaut ke santri ini.",
            ]);
        }

        if (PendaftaranOnline::where('email_santri', $emailSantri)
            ->whereKeyNot($pendaftaran->id)
            ->exists()
        ) {
            return back()->withInput()->withErrors([
                'email_santri' => 'Email santri ini sudah dipakai pendaftaran lain.',
            ]);
        }

        $namaWali = $validated['nama_ortu_wali'] ?: $validated['nama_lengkap'];

        DB::transaction(function () use ($validated, $pendaftaran, $santri, $userTertaut, $namaWali, $emailSantri) {
            $dataPendaftaran = [
                'nama_lengkap' => $validated['nama_lengkap'],
                'tempat_tanggal_lahir' => $validated['tempat_tanggal_lahir'],
                'no_hp_aktif' => $validated['no_hp_aktif'],
                'alamat_domisili' => $validated['alamat_domisili'],
                'email' => $validated['email'],
                'email_santri' => $emailSantri,
                'nama_ortu_wali' => $validated['nama_ortu_wali'],
                'no_hp_ortu' => $validated['no_hp_ortu'],
                'asal_sekolah' => $validated['asal_sekolah'],
                'alamat_sekolah' => $validated['alamat_sekolah'],
                'tahun_lulus' => $validated['tahun_lulus'],
                'nisn' => $validated['nisn'] ?? null,
                'jenjang_tujuan' => $validated['jenjang_tujuan'],
            ];

            if (Schema::hasColumn('pendaftaran_online', 'jenis_kelamin')) {
                $jkArsip = $this->nilaiJenisKelaminArsip(
                    Santri::normalisasiJenisKelamin($validated['jenis_kelamin'] ?? null)
                );

                if ($jkArsip !== false) {
                    $dataPendaftaran['jenis_kelamin'] = $jkArsip;
                }
            }

            if (Schema::hasColumn('pendaftaran_online', 'pekerjaan_ortu')) {
                $dataPendaftaran['pekerjaan_ortu'] = $validated['pekerjaan_ortu'] ?? null;
            }

            $pendaftaran->update($dataPendaftaran);

            // Sinkronkan akun portal wali agar login tetap memakai data terbaru.
            if ($userTertaut) {
                $userTertaut->update([
                    'name' => $namaWali,
                    'email' => $validated['email'],
                    'phone' => $validated['no_hp_ortu'],
                ]);
            }

            // Sinkronkan seluruh profil ke data santri yang sudah diverifikasi
            // agar halaman Data Santri, detail, dan PPDB menampilkan data sama.
            if ($santri) {
                $profil = $this->profilSantriDariPendaftaran($pendaftaran);

                // Ambil langsung dari input tervalidasi agar tetap tersinkron
                // walau kolom tambahan pada arsip PPDB belum termigrasi.
                $profil['jenis_kelamin'] = Santri::normalisasiJenisKelamin($validated['jenis_kelamin'] ?? null);
                $profil['pekerjaan_wali'] = $validated['pekerjaan_ortu'] ?? null;

                // PPDB tidak menyimpan hubungan wali secara eksplisit; bila nama
                // wali tidak cocok dengan nama ayah/ibu, pertahankan hubungan
                // yang sudah diatur admin di Data Santri.
                $hubunganLama = strtolower(trim((string) ($santri->hubungan_wali ?? '')));
                if (($profil['hubungan_wali'] ?? 'wali') === 'wali'
                    && in_array($hubunganLama, ['ayah', 'ibu', 'wali'], true)
                    && $hubunganLama !== '') {
                    $profil['hubungan_wali'] = $hubunganLama;
                }

                $santri->update($this->saringKolomSantri($profil));

                $waliId = $santri->user_id ?: $userTertaut?->id;
                if ($waliId && Schema::hasTable('santri_wali')) {
                    $santri->waliUsers()->updateExistingPivot($waliId, [
                        'hubungan' => $profil['hubungan_wali'] ?? 'wali',
                    ]);
                }
            }
        });

        $pesan = $santri
            ? 'Data pendaftaran berhasil diperbarui dan diselaraskan dengan Data Santri.'
            : 'Data pendaftaran berhasil diperbarui.';

        return redirect()
            ->route('admin.pendaftaran.index')
            ->with('success', $pesan);
    }

    /**
     * Hapus data pendaftaran yang belum pernah diverifikasi.
     *
     * Pendaftar yang sudah menjadi santri (termasuk yang kini berstatus
     * alumni) dipertahankan sebagai arsip PPDB sehingga tidak bisa dihapus.
     */
    public function destroy($id)
    {
        $pendaftaran = PendaftaranOnline::findOrFail($id);
        $this->pastikanJenjang($pendaftaran);

        $santri = $this->santriTertaut($pendaftaran);

        if ($santri) {
            return back()->with(
                'error',
                'Data pendaftaran '.$pendaftaran->no_pendaftaran.' sudah tertaut Data Santri ('
                .$santri->nama_lengkap.') sehingga disimpan sebagai arsip PPDB dan tidak bisa dihapus. '
                .'Hapus data santri terlebih dahulu bila memang data ini keliru.'
            );
        }

        $pendaftaran->delete();

        return redirect()
            ->route('admin.pendaftaran.index')
            ->with('success', 'Data pendaftaran berhasil dihapus.');
    }

    /**
     * Cari santri yang tertaut ke pendaftar: relasi utama pendaftaran_online_id,
     * lalu fallback email akun wali + nama santri untuk data lama.
     */
    private function santriTertaut(PendaftaranOnline $pendaftaran): ?Santri
    {
        $santri = Santri::with('user')
            ->where('pendaftaran_online_id', $pendaftaran->id)
            ->first();

        if ($santri || blank($pendaftaran->email)) {
            return $santri;
        }

        return Santri::with('user')
            ->where('nama_lengkap', $pendaftaran->nama_lengkap)
            ->whereHas('user', fn ($q) => $q->where('email', $pendaftaran->email))
            ->latest('id')
            ->first();
    }

    /**
     * Peta santri tertaut untuk daftar pendaftar (termasuk fallback data lama).
     *
     * @param  Collection<int, PendaftaranOnline>  $pendaftar
     * @return Collection<int, Santri>
     */
    private function petaSantriTertaut($pendaftar)
    {
        $santriArsip = Santri::with('user')
            ->whereIn('pendaftaran_online_id', $pendaftar->pluck('id'))
            ->get()
            ->keyBy('pendaftaran_online_id');

        $tanpaTautan = $pendaftar->filter(
            fn (PendaftaranOnline $item) => ! $santriArsip->has($item->id) && filled($item->email)
        );

        if ($tanpaTautan->isEmpty()) {
            return $santriArsip;
        }

        $emails = $tanpaTautan->pluck('email')->filter()->unique()->values()->all();
        $namas = $tanpaTautan->pluck('nama_lengkap')->filter()->unique()->values()->all();

        if ($emails === [] || $namas === []) {
            return $santriArsip;
        }

        $kandidat = Santri::with('user')
            ->whereIn('nama_lengkap', $namas)
            ->whereHas('user', fn ($q) => $q->whereIn('email', $emails))
            ->get();

        $pasangan = [];
        foreach ($kandidat as $santri) {
            $kunci = mb_strtolower(trim((string) ($santri->user?->email ?? '')))
                .'|'.mb_strtolower(trim((string) $santri->nama_lengkap));
            $pasangan[$kunci] = $santri;
        }

        foreach ($tanpaTautan as $item) {
            $kunci = mb_strtolower(trim((string) $item->email))
                .'|'.mb_strtolower(trim((string) $item->nama_lengkap));

            if (isset($pasangan[$kunci]) && ! $santriArsip->has($item->id)) {
                $santriArsip->put($item->id, $pasangan[$kunci]);
            }
        }

        return $santriArsip;
    }

    /**
     * Nilai jenis kelamin yang aman ditulis ke arsip PPDB.
     *
     * Sebagian database lama menyimpan kolom jenis_kelamin sebagai ENUM
     * berlabel ("Laki-laki"/"Perempuan"), sedangkan form mengirim kode
     * "L"/"P". Nilai disesuaikan dengan definisi kolom agar tidak memicu
     * error "Data truncated for column 'jenis_kelamin'". Mengembalikan
     * false bila tidak ada nilai yang cocok (kolom arsip dilewati).
     *
     * @return string|false|null
     */
    private function nilaiJenisKelaminArsip(?string $kode)
    {
        if ($kode === null || $kode === '') {
            return null;
        }

        try {
            $kolom = Schema::getColumn('pendaftaran_online', 'jenis_kelamin');
        } catch (\Throwable $e) {
            return false;
        }

        $tipe = (string) ($kolom['type'] ?? '');
        $namaTipe = strtolower((string) ($kolom['type_name'] ?? ''));

        if ($namaTipe !== 'enum') {
            return $kode;
        }

        if (preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'/", $tipe, $cocok)) {
            $nilaiEnum = array_map(fn ($v) => stripcslashes($v), $cocok[1]);

            foreach ($nilaiEnum as $nilai) {
                if (strcasecmp($nilai, $kode) === 0) {
                    return $nilai;
                }
            }

            $label = Santri::JENIS_KELAMIN[$kode] ?? null;
            if ($label) {
                foreach ($nilaiEnum as $nilai) {
                    if (strcasecmp($nilai, $label) === 0) {
                        return $nilai;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Hubungan wali diturunkan dari nama ayah/ibu pada arsip PPDB.
     */
    private function hubunganWaliDariPendaftaran(PendaftaranOnline $pendaftaran, ?string $namaWali = null): string
    {
        $nama = mb_strtolower(trim((string) ($namaWali ?? $pendaftaran->nama_ortu_wali ?? '')));

        if ($nama !== '') {
            $ayah = mb_strtolower(trim((string) ($pendaftaran->nama_ayah ?? '')));
            $ibu = mb_strtolower(trim((string) ($pendaftaran->nama_ibu ?? '')));

            if ($ayah !== '' && $nama === $ayah) {
                return 'ayah';
            }

            if ($ibu !== '' && $nama === $ibu) {
                return 'ibu';
            }
        }

        return 'wali';
    }

    /**
     * Profil santri yang diturunkan dari satu arsip pendaftaran PPDB.
     *
     * @return array<string, mixed>
     */
    private function profilSantriDariPendaftaran(PendaftaranOnline $pendaftaran): array
    {
        $namaWali = trim((string) ($pendaftaran->nama_ortu_wali
            ?: ($pendaftaran->nama_ayah ?: ($pendaftaran->nama_ibu ?: $pendaftaran->nama_lengkap))));

        $alamat = trim((string) ($pendaftaran->alamat_domisili ?? ''));
        if ($alamat === '') {
            $alamat = collect([
                $pendaftaran->alamat_jalan,
                $pendaftaran->alamat_rt_rw,
                $pendaftaran->alamat_desa_kelurahan,
                $pendaftaran->alamat_kecamatan,
                $pendaftaran->alamat_kabupaten_kota,
                $pendaftaran->alamat_provinsi,
            ])->filter()->implode(', ');
        }

        if ($alamat === '' && filled($pendaftaran->asal_sekolah)) {
            $alamat = 'Asal sekolah: '.$pendaftaran->asal_sekolah;
        }

        return [
            'nama_lengkap' => $pendaftaran->nama_lengkap,
            'jenis_kelamin' => Santri::normalisasiJenisKelamin($pendaftaran->jenis_kelamin),
            'tempat_tanggal_lahir' => $pendaftaran->tempat_tanggal_lahir,
            'no_hp' => $pendaftaran->no_hp_aktif,
            'email_santri' => $pendaftaran->email_santri ?: null,
            'alamat' => $alamat ?: null,
            'nama_wali' => $namaWali,
            'hubungan_wali' => $this->hubunganWaliDariPendaftaran($pendaftaran, $namaWali),
            'no_hp_wali' => $pendaftaran->no_hp_ortu ?: null,
            'pekerjaan_wali' => $pendaftaran->pekerjaan_ortu,
            'jenjang_pendidikan' => Jenjang::label($pendaftaran->jenjang_tujuan),
        ];
    }

    /**
     * Buang kolom profil yang belum tersedia di tabel santri (bila migrasi
     * belum dijalankan) agar proses simpan tetap aman.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function saringKolomSantri(array $data): array
    {
        $kolomDasar = ['nama_lengkap', 'jenjang_pendidikan', 'nama_wali', 'alamat'];

        foreach (array_keys($data) as $kolom) {
            if (! in_array($kolom, $kolomDasar, true) && ! Santri::siapKolom($kolom)) {
                unset($data[$kolom]);
            }
        }

        return $data;
    }

    /**
     * Nilai efektif pendaftar untuk tampilan admin. Bila sudah tertaut santri,
     * kolom santri menjadi sumber utama (fallback ke arsip PPDB).
     *
     * @return array<string, mixed>
     */
    private function profilEfektifPendaftar(PendaftaranOnline $pendaftaran, ?Santri $santri = null): array
    {
        $ppdb = $this->profilSantriDariPendaftaran($pendaftaran);

        $ambil = function (string $kolom, mixed $fallback) use ($santri) {
            if (! $santri) {
                return $fallback;
            }

            $nilai = $santri->{$kolom} ?? null;

            return filled($nilai) ? $nilai : $fallback;
        };

        $namaWali = trim((string) $ambil('nama_wali', $ppdb['nama_wali']));
        $hubungan = strtolower(trim((string) ($santri?->hubungan_wali ?? '')));
        if (! in_array($hubungan, ['ayah', 'ibu', 'wali'], true)) {
            $hubungan = $ppdb['hubungan_wali'];
        }

        $jenjang = (string) $ambil('jenjang_pendidikan', $pendaftaran->jenjang_tujuan);
        $jenjangSlug = Jenjang::normalisasi($jenjang);
        $jenjangInfo = $jenjangSlug ? Jenjang::cari($jenjangSlug) : null;

        $statusKey = null;
        if ($santri) {
            $statusKey = match (true) {
                $santri->sudah_lulus => 'lulus',
                $santri->status_kelulusan === Santri::STATUS_KELUAR => 'keluar',
                $santri->status_kelulusan === Santri::STATUS_ARSIP => 'arsip',
                default => 'aktif',
            };
        }

        return [
            'nama_lengkap' => (string) $ambil('nama_lengkap', $pendaftaran->nama_lengkap),
            'jenis_kelamin' => Santri::normalisasiJenisKelamin($ambil('jenis_kelamin', $pendaftaran->jenis_kelamin)),
            'tempat_tanggal_lahir' => (string) $ambil('tempat_tanggal_lahir', $pendaftaran->tempat_tanggal_lahir),
            'no_hp' => (string) $ambil('no_hp', $pendaftaran->no_hp_aktif),
            'email_santri' => (string) $ambil('email_santri', $pendaftaran->email_santri),
            'alamat' => (string) $ambil('alamat', $ppdb['alamat']),
            'nama_wali' => $namaWali,
            'hubungan_wali' => $hubungan,
            'no_hp_wali' => (string) $ambil('no_hp_wali', $ppdb['no_hp_wali']),
            'pekerjaan_wali' => (string) $ambil('pekerjaan_wali', $pendaftaran->pekerjaan_ortu),
            'email_wali' => (string) (filled($pendaftaran->email)
                ? $pendaftaran->email
                : ($santri?->user?->email ?? '')),
            'jenjang' => Jenjang::label($jenjang) ?: $jenjang,
            'jenjang_kode' => $jenjangInfo['kode'] ?? ($jenjang ?: '-'),
            'jenjang_slug' => $jenjangSlug ?: Jenjang::normalisasi($pendaftaran->jenjang_tujuan),
            'nomor_induk' => (string) ($santri->nomor_induk ?? ''),
            'kelas' => (string) ($santri->kelas ?? ''),
            'status_key' => $statusKey,
            'status_santri' => $santri?->labelStatus(),
            'nisn' => (string) ($pendaftaran->nisn ?? ''),
            'asal_sekolah' => (string) ($pendaftaran->asal_sekolah ?? ''),
            'alamat_sekolah' => (string) ($pendaftaran->alamat_sekolah ?? ''),
            'tahun_lulus' => (string) ($pendaftaran->tahun_lulus ?? ''),
        ];
    }
}
