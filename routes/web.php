<?php

use App\Http\Controllers\Admin\Akademik\GuruController as AdminGuruController;
use App\Http\Controllers\Admin\Akademik\JadwalController as AdminJadwalController;
use App\Http\Controllers\Admin\Akademik\JadwalKelasController;
use App\Http\Controllers\Admin\Akademik\KurikulumController as AdminKurikulumController;
use App\Http\Controllers\Admin\Akademik\MataPelajaranController as AdminMapelController;
use App\Http\Controllers\Admin\Akademik\MenuSiapController as AdminMenuSiapController;
use App\Http\Controllers\Admin\Akademik\KegiatanKelasController;
use App\Http\Controllers\Admin\Akademik\NilaiController as AdminNilaiController;
use App\Http\Controllers\Admin\Akademik\NilaiDetailController as AdminNilaiDetailController;
use App\Http\Controllers\Admin\Akademik\NilaiSantriController as AdminNilaiSantriController;
use App\Http\Controllers\Admin\Akademik\NilaiTugasUploadController as AdminNilaiTugasUploadController;
use App\Http\Controllers\Admin\Akademik\RaporController as AdminRaporController;
use App\Http\Controllers\Admin\Akademik\TranskripController as AdminTranskripController;
use App\Http\Controllers\Admin\AbsensiGuruController as AdminAbsensiGuruController;
use App\Http\Controllers\Admin\AlumniController as AdminAlumniController;
use App\Http\Controllers\Admin\BeritaController as AdminBeritaController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\DokumenAlumniController;
use App\Http\Controllers\Admin\GaleriController as AdminGaleriController;
use App\Http\Controllers\Admin\InfoHarianController as AdminInfoHarianController;
use App\Http\Controllers\Admin\IzinController as AdminIzinController;
use App\Http\Controllers\Admin\JenjangAdminController as AdminJenjangController;
use App\Http\Controllers\Admin\JenjangProfilController as AdminJenjangProfilController;
use App\Http\Controllers\Admin\KegiatanController as AdminKegiatanController;
use App\Http\Controllers\Admin\KelasController as AdminKelasController;
use App\Http\Controllers\Admin\KontenController as AdminKontenController;
use App\Http\Controllers\Admin\LegalisirController as AdminLegalisirController;
use App\Http\Controllers\Admin\LogAktivitasController;
use App\Http\Controllers\Admin\NotifikasiController as AdminNotifikasiController;
use App\Http\Controllers\Admin\PembinaanController;
use App\Http\Controllers\Admin\PendaftaranController as AdminPendaftaranController;
use App\Http\Controllers\Admin\PengajuanPerubahanController as AdminPengajuanController;
use App\Http\Controllers\Admin\PenggunaController as AdminPenggunaController;
use App\Http\Controllers\Admin\PengumumanController as AdminPengumumanController;
use App\Http\Controllers\Admin\PrestasiAdminController;
use App\Http\Controllers\Admin\RoleDashboardController as AdminRoleDashboard;
use App\Http\Controllers\Admin\SantriAksiController;
use App\Http\Controllers\Admin\SantriController as AdminDataSantriController;
use App\Http\Controllers\Admin\SantriFormController as AdminSantriFormController;
use App\Http\Controllers\Admin\StrukturOrganisasiController as AdminStrukturController;
use App\Http\Controllers\Alumni\AlumniPortalController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\GantiPasswordController;
use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Guru\AbsensiController as GuruAbsensiController;
use App\Http\Controllers\Guru\AlumniController as GuruAlumniController;
use App\Http\Controllers\Guru\CatatanController as GuruCatatanController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Guru\JadwalController as GuruJadwalController;
use App\Http\Controllers\Guru\KelasController as GuruKelasController;
use App\Http\Controllers\Guru\NilaiController as GuruNilaiController;
use App\Http\Controllers\Guru\PengumumanController as GuruPengumumanController;
use App\Http\Controllers\Guru\PrestasiController as GuruPrestasiController;
use App\Http\Controllers\Guru\SantriController as GuruSantriController;
use App\Http\Controllers\Guru\TranskripController as GuruTranskripController;
use App\Http\Controllers\Portal\PortalAkademikController;
use App\Http\Controllers\Portal\PortalDashboardController as PortalDashboard;
use App\Http\Controllers\Portal\PortalDokumenController;
use App\Http\Controllers\Portal\PortalIzinController;
use App\Http\Controllers\Portal\PortalKegiatanController;
use App\Http\Controllers\Portal\PortalPengajuanController;
use App\Http\Controllers\Portal\PortalPengumumanController;
use App\Http\Controllers\Portal\PortalPrestasiController;
use App\Http\Controllers\Portal\PortalSantriController;
use App\Http\Controllers\Wali\AnakController as WaliAnakController;
use App\Http\Controllers\Wali\BerandaController as WaliBerandaController;
use App\Http\Controllers\Wali\CatatanController as WaliCatatanController;
use App\Http\Controllers\Wali\HalamanController as WaliHalamanController;
use App\Http\Controllers\Wali\JadwalController as WaliJadwalController;
use App\Http\Controllers\Wali\NilaiController as WaliNilaiController;
use App\Http\Controllers\Wali\NotifikasiController as WaliNotifikasiController;
use App\Http\Controllers\Wali\PengumumanController as WaliPengumumanController;
use App\Http\Controllers\Wali\PrestasiController as WaliPrestasiController;
use App\Http\Controllers\Wali\ProfilController as WaliProfilController;
use App\Http\Controllers\Wali\TranskripController as WaliTranskripController;
use App\Http\Controllers\Wali\TugasController as WaliTugasController;
use App\Http\Controllers\Public\AlumniController as PublicAlumniController;
use App\Http\Controllers\Public\BeritaController as PublicBeritaController;
use App\Http\Controllers\Public\GaleriController as PublicGaleriController;
use App\Http\Controllers\Public\HomeController as PublicHomeController;
use App\Http\Controllers\Public\InfoHarianController as PublicInfoHarianController;
use App\Http\Controllers\Public\JenjangController as PublicJenjangController;
use App\Http\Controllers\Public\PendaftaranOnlineController;
use App\Http\Controllers\Public\PrestasiController;
use App\Http\Controllers\Public\ProfilController as PublicProfilController;
use App\Http\Controllers\Public\StrukturOrganisasiController;
use App\Support\Akses;
use Illuminate\Support\Facades\Route;

// ==========================================
// 1. PUBLIC ROUTES (Halaman Depan & Pendaftaran)
// ==========================================
Route::get('/', [PublicHomeController::class, 'index'])->name('home');

// ######## PROFIL ########### //
Route::get('/profil', [PublicProfilController::class, 'index'])->name('profil');

Route::prefix('profil')->name('profil.')->group(function () {
    Route::get('/sejarah', [PublicProfilController::class, 'sejarah'])->name('sejarah');
    Route::get('/visi-misi', [PublicProfilController::class, 'visiMisi'])->name('visi-misi');
    Route::get('/struktur-organisasi', [StrukturOrganisasiController::class, 'index'])->name('struktur-organisasi');
    Route::get('/pembelajaran', [PublicProfilController::class, 'pembelajaran'])->name('pembelajaran');
    Route::get('/fasilitas', [PublicProfilController::class, 'fasilitas'])->name('fasilitas');
});

// ######## JENJANG ########### //
// Halaman ringkasan semua jenjang (bawaan + tambahan dari dashboard).
Route::get('/jenjang', [PublicJenjangController::class, 'index'])->name('jenjang.index');

// Slug bebas agar jenjang tambahan otomatis punya halaman detail.
// Controller tetap mengembalikan 404 bila slug tidak dikenal.
Route::get('/jenjang/{slug}', [PublicJenjangController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('jenjang.show');

// ######## BERITA, GALERI, KEGIATAN ########### //
Route::get('/berita', [PublicBeritaController::class, 'index'])->name('berita.index');
Route::get('/berita/{berita:slug}', [PublicBeritaController::class, 'show'])->name('berita.show');

Route::get('/galeri', [PublicGaleriController::class, 'index'])->name('galeri');

// Halaman kegiatan publik kini digabung ke Info Harian (agenda & jadwal).
// Route lama dipertahankan agar tautan/bookmark lama tidak error 500.
Route::get('/kegiatan', fn () => redirect()->route('info-harian.index'))->name('kegiatan');

// ######## PRESTASI SANTRI ########### //
Route::get('/prestasi', [PrestasiController::class, 'index'])->name('prestasi.index');

// ######## ALUMNI ########### //
Route::get('/alumni', [PublicAlumniController::class, 'index'])->name('alumni.index');

// ######## INFO HARIAN ########### //
Route::get('/info-harian', [PublicInfoHarianController::class, 'index'])->name('info-harian.index');

// ######## PENDAFTARAN ONLINE ########### //
Route::get('/pendaftaran', function () {
    return view('pages.pendaftaran');
})->name('pendaftaran.index');

// Batasi 5 pengiriman per 10 menit per IP untuk mencegah spam pendaftaran.
Route::post('/pendaftaran', [PendaftaranOnlineController::class, 'store'])
    ->middleware('throttle:5,10')
    ->name('pendaftaran.store');

Route::get('/kontak', function () {
    return view('pages.kontak');
})->name('kontak');

// ==========================================
// 2. AUTHENTICATION ROUTES
// ==========================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    // Batasi 6 percobaan per menit per IP untuk mencegah brute force.
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1');

    // Login Google (Socialite). Tombol di halaman login hanya tampil bila
    // kredensial sudah diisi; lihat docs/17-google-oauth.md.
    Route::get('/auth/google', [GoogleLoginController::class, 'redirect'])
        ->name('auth.google');
    Route::get('/auth/google/callback', [GoogleLoginController::class, 'callback'])
        ->name('auth.google.callback');

    // Lupa kata sandi: tautan reset dikirim ke email akun yang terdaftar.
    Route::get('/lupa-kata-sandi', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/lupa-kata-sandi', [ForgotPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

});

// Tautan reset sengaja tidak berada di dalam middleware guest. Bila dibuka
// saat masih login, controller akan logout lebih dulu sebelum menampilkan form.
Route::get('/reset-kata-sandi/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
Route::post('/reset-kata-sandi', [ResetPasswordController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('password.store');

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout')->middleware('auth');

// Wajib ganti password sementara (24 jam). Tidak bisa dilewati.
Route::middleware('auth')->group(function () {
    Route::get('/ganti-password', [GantiPasswordController::class, 'show'])->name('password.change');
    Route::put('/ganti-password', [GantiPasswordController::class, 'update'])->name('password.change.update');
});

// ==========================================
// 3. ROUTES PENGGUNA — hanya Superadmin
// ==========================================
Route::middleware(['auth'])->prefix('super')->name('super.')->group(function () {
    Route::get('/pengaturan-sistem', [AdminDashboard::class, 'settings'])
        ->middleware('role:super_admin')->name('settings');

    // Baca daftar pengguna (Pembina hanya melihat, tanpa mengelola akun).
    Route::middleware('role:'.Akses::roles('pengguna.lihat'))->group(function () {
        Route::get('/pengguna', [AdminPenggunaController::class, 'index'])->name('pengguna.index');
    });

    // Tambah/ubah/hapus akun tetap Superadmin saja.
    Route::middleware('role:'.Akses::roles('pengguna'))->group(function () {
        Route::get('/pengguna/create', [AdminPenggunaController::class, 'create'])->name('pengguna.create');
        Route::post('/pengguna', [AdminPenggunaController::class, 'store'])->name('pengguna.store');
        Route::get('/pengguna/{pengguna}/edit', [AdminPenggunaController::class, 'edit'])->name('pengguna.edit');
        Route::match(['put', 'patch'], '/pengguna/{pengguna}', [AdminPenggunaController::class, 'update'])
            ->name('pengguna.update');
        Route::delete('/pengguna/{pengguna}', [AdminPenggunaController::class, 'destroy'])->name('pengguna.destroy');
    });
});

// ==========================================
// 4. PANEL ADMIN — SATU DASHBOARD PER ROLE
// ==========================================
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {

    // 4.1 Dashboard per role
    Route::get('/dashboard', [AdminDashboard::class, 'index'])
        ->middleware('role:super_admin')->name('dashboard');

    // Halaman utama: Kelola Jenjang (dulu dashboard per jenjang).
    Route::get('/dashboard-jenjang', [AdminJenjangController::class, 'index'])
        ->middleware('role:'.Akses::roles('jenjang.lihat'))->name('dashboard.jenjang');

    // Pengelolaan jenjang memakai halaman terpisah (bukan modal):
    // tambah, edit, simpan, hapus. Hanya Superadmin (dicek ulang di controller).
    Route::middleware('role:super_admin')->prefix('jenjang')->name('jenjang.')->group(function () {
        // Halaman daftar terpisah sudah dihapus; tautan lama diarahkan ke halaman utama.
        Route::get('/', fn () => redirect()->route('admin.dashboard.jenjang'))->name('daftar');
        Route::get('/create', [AdminJenjangController::class, 'create'])->name('create');
        Route::post('/', [AdminJenjangController::class, 'store'])->name('store');
        Route::get('/{kode}/edit', [AdminJenjangController::class, 'edit'])->name('edit');
        Route::put('/{kode}', [AdminJenjangController::class, 'update'])->name('update');
        Route::delete('/{kode}', [AdminJenjangController::class, 'destroy'])->name('destroy');
    });

    // Pilihan Tahun Ajaran global di topbar (disimpan di session).
    Route::post('/tahun-ajaran', function () {
        $tahun = trim((string) request()->input('tahun_ajaran'));

        if (in_array($tahun, \App\Support\Akademik::tahunAjaranPilihan(), true)) {
            session(['tahun_ajaran' => $tahun]);
        }

        return back();
    })->middleware('role:'.Akses::roles('profil'))->name('tahun-ajaran');

    Route::get('/dashboard-pengurus', [AdminRoleDashboard::class, 'pengurus'])
        ->middleware('role:pengurus')->name('dashboard.pengurus');

    // Alias lama agar tautan lama tidak rusak.
    Route::get('/dashboard-pengasuh', fn () => redirect()->route('admin.dashboard.pengurus'))
        ->middleware('role:pengurus')->name('dashboard.pengasuh');

    Route::get('/dashboard-pembina', [AdminRoleDashboard::class, 'pembina'])
        ->middleware('role:pembina')->name('dashboard.pembina');

    // Halaman input nilai lama dialihkan ke menu Akademik → Nilai Santri.
    Route::get('/dashboard-jenjang/input-nilai', [AdminRoleDashboard::class, 'formNilai'])
        ->middleware('role:admin,super_admin,pengurus')->name('dashboard.jenjang.nilai.form');

    Route::get('/dashboard-jenjang/input-prestasi', [AdminRoleDashboard::class, 'formPrestasi'])
        ->middleware('role:admin,super_admin,pengurus,pembina')->name('dashboard.jenjang.prestasi.form');

    Route::post('/dashboard-jenjang/nilai', [AdminRoleDashboard::class, 'simpanNilai'])
        ->middleware('role:admin,super_admin')->name('dashboard.jenjang.nilai');

    Route::post('/dashboard-jenjang/prestasi', [AdminRoleDashboard::class, 'simpanPrestasi'])
        ->middleware('role:admin,super_admin,pembina')->name('dashboard.jenjang.prestasi');

    Route::post('/dashboard-jenjang/nilai/pdf', [AdminRoleDashboard::class, 'simpanDokumenNilai'])
        ->middleware('role:admin,super_admin')->name('dashboard.jenjang.nilai.pdf');

    Route::post('/dashboard-jenjang/nilai/pdf/massal', [AdminRoleDashboard::class, 'pdfMassal'])
        ->middleware('role:admin,super_admin')->name('dashboard.jenjang.nilai.pdf.massal');

    Route::get('/dashboard-jenjang/nilai/pdf/{dokumen}/unduh', [AdminRoleDashboard::class, 'unduhDokumenNilai'])
        ->middleware('role:admin,super_admin,pengurus,pembina')->name('dashboard.jenjang.nilai.pdf.unduh');

    Route::delete('/dashboard-jenjang/nilai/pdf/{dokumen}', [AdminRoleDashboard::class, 'hapusDokumenNilai'])
        ->middleware('role:admin,super_admin')->name('dashboard.jenjang.nilai.pdf.hapus');

    // 4.2 Profil akun sendiri (semua peran panel)
    Route::middleware('role:'.Akses::roles('profil'))->group(function () {
        Route::get('/profil-saya', [AdminDashboard::class, 'profil'])->name('profil');
        Route::put('/profil-saya', [AdminDashboard::class, 'updateProfil'])->name('profil.update');
        Route::put('/profil-saya/password', [AdminDashboard::class, 'updatePassword'])->name('profil.password');
        Route::post('/profil-saya/avatar', [AdminDashboard::class, 'updateAvatar'])->name('profil.avatar');
    });

    // 4.2b Notifikasi lintas modul di panel admin (semua peran panel).
    Route::middleware('role:'.Akses::roles('profil'))->group(function () {
        Route::get('/notifikasi', [AdminNotifikasiController::class, 'index'])->name('notifikasi.index');
        Route::post('/notifikasi/dibaca', [AdminNotifikasiController::class, 'tandaiDibaca'])->name('notifikasi.dibaca');
    });

    // 4.3 Operasional (tulis) — tiap aksi dipisah menurut modulnya.

    // Tambah santri baru: Pengurus & Pembina boleh menambah, tetapi ubah/arsip
    // tetap mengikuti modul `santri.ubah` di bawah.
    Route::middleware('role:'.Akses::roles('santri.tambah'))->group(function () {
        Route::get('/santri/tambah', [AdminSantriFormController::class, 'create'])->name('santri.create');
        Route::post('/santri', [AdminSantriFormController::class, 'store'])->name('santri.store');
    });

    Route::middleware('role:'.Akses::roles('santri.ubah'))->group(function () {
        // Santri (aksi yang mengubah data) — didaftarkan lebih dulu agar
        // /santri/template tidak tertangkap oleh /santri/{id}.
        Route::get('/santri/template', [AdminDataSantriController::class, 'downloadTemplate'])->name('santri.template');
        Route::post('/santri/import', [AdminDataSantriController::class, 'import'])->name('santri.import');
        Route::get('/santri/naik-kelas', [SantriAksiController::class, 'naikKelasForm'])->name('santri.naik-kelas');
        Route::post('/santri/naik-kelas', [SantriAksiController::class, 'naikKelasProses'])->name('santri.naik-kelas.proses');
        Route::get('/santri/{id}/edit', [AdminSantriFormController::class, 'edit'])->name('santri.edit');
        Route::put('/santri/{id}', [AdminSantriFormController::class, 'update'])->name('santri.update');
        Route::delete('/santri/{id}', [AdminDataSantriController::class, 'destroy'])->name('santri.destroy');

        // Aksi santri: reset wali, pindah jenjang, arsip, kelulusan.
        Route::post('/santri/{id}/reset-password-wali', [SantriAksiController::class, 'resetPasswordWali'])->name('santri.reset-wali');
        Route::post('/santri/{id}/pindah-jenjang', [SantriAksiController::class, 'pindahJenjang'])->name('santri.pindah-jenjang');
        Route::post('/santri/{id}/arsipkan', [SantriAksiController::class, 'arsipkan'])->name('santri.arsipkan');
        Route::post('/santri/luluskan-massal', [AdminDataSantriController::class, 'luluskanMassal'])->name('santri.luluskan-massal');
        Route::post('/santri/{id}/luluskan', [AdminDataSantriController::class, 'luluskan'])->name('santri.luluskan');
        Route::post('/santri/{id}/batalkan-kelulusan', [AdminDataSantriController::class, 'batalkanKelulusan'])->name('santri.batalkan-kelulusan');
    });

    Route::middleware('role:'.Akses::roles('pendaftaran.ubah'))->group(function () {
        // Pendaftaran (verifikasi & ubah)
        Route::patch('/pendaftaran/{id}', [AdminPendaftaranController::class, 'updateStatus'])->name('pendaftaran.verifikasi');
        Route::get('/pendaftaran/{id}/edit', [AdminPendaftaranController::class, 'edit'])->name('pendaftaran.edit');
        Route::put('/pendaftaran/{id}', [AdminPendaftaranController::class, 'update'])->name('pendaftaran.update');
        Route::delete('/pendaftaran/{id}', [AdminPendaftaranController::class, 'destroy'])->name('pendaftaran.destroy');
    });

    Route::middleware('role:'.Akses::roles('alumni.ubah'))->group(function () {
        // Alumni (CRUD, tanpa index yang sudah ada di grup baca)
        Route::post('/data-alumni/buat-akun-massal', [AdminAlumniController::class, 'buatAkunMassal'])->name('alumni.buat-akun-massal');
        Route::post('/data-alumni/tarik-santri-lulus', [AdminAlumniController::class, 'tarikSantriLulus'])->name('alumni.tarik-santri-lulus');
        Route::get('/data-alumni/create', [AdminAlumniController::class, 'create'])->name('alumni.create');
        Route::post('/data-alumni', [AdminAlumniController::class, 'store'])->name('alumni.store');
        Route::get('/data-alumni/{alumni}/edit', [AdminAlumniController::class, 'edit'])->name('alumni.edit');
        Route::put('/data-alumni/{alumni}', [AdminAlumniController::class, 'update'])->name('alumni.update');
        Route::delete('/data-alumni/{alumni}', [AdminAlumniController::class, 'destroy'])->name('alumni.destroy');
        Route::post('/data-alumni/{alumni}/reset-password', [AdminAlumniController::class, 'resetPassword'])->name('alumni.reset-password');

        // Berkas nilai/transkrip alumni.
        Route::post('/data-alumni/{alumni}/nilai', [AdminAlumniController::class, 'uploadNilai'])->name('alumni.nilai.upload');
        Route::delete('/data-alumni/{alumni}/nilai', [AdminAlumniController::class, 'hapusNilai'])->name('alumni.nilai.hapus');

        // Dokumen kelulusan (ijazah, SKL, transkrip final, sertifikat).
        // Satu-satunya jalur unggah: halaman Data Alumni, setelah santri lulus.
        Route::post('/santri/{id}/dokumen', [DokumenAlumniController::class, 'store'])->name('santri.dokumen.store');
        Route::delete('/dokumen/{dokumen}', [DokumenAlumniController::class, 'destroy'])->name('santri.dokumen.hapus');
    });

    Route::middleware('role:'.Akses::roles('prestasi.ubah'))->group(function () {
        // Prestasi (CRUD, tanpa index)
        Route::get('/pengelolaan-prestasi/tambah', [PrestasiAdminController::class, 'create'])->name('prestasi.create');
        Route::post('/pengelolaan-prestasi', [PrestasiAdminController::class, 'store'])->name('prestasi.store');
        Route::get('/pengelolaan-prestasi/{prestasi}/edit', [PrestasiAdminController::class, 'edit'])->name('prestasi.edit');
        Route::put('/pengelolaan-prestasi/{prestasi}', [PrestasiAdminController::class, 'update'])->name('prestasi.update');
        Route::delete('/pengelolaan-prestasi/{prestasi}', [PrestasiAdminController::class, 'destroy'])->name('prestasi.destroy');
    });

    Route::middleware('role:'.Akses::roles('pengajuan.ubah'))->group(function () {
        // Pengajuan perubahan data dari wali: setujui / tolak.
        Route::patch('/pengajuan-perubahan/{pengajuan}/setujui', [AdminPengajuanController::class, 'setujui'])->name('pengajuan.setujui');
        Route::patch('/pengajuan-perubahan/{pengajuan}/tolak', [AdminPengajuanController::class, 'tolak'])->name('pengajuan.tolak');
    });

    Route::middleware('role:'.Akses::roles('legalisir.ubah'))->group(function () {
        // Ajukan & proses legalisir alumni dari detail santri/Data Alumni.
        Route::post('/data-alumni/{alumni}/legalisir', [AdminLegalisirController::class, 'ajukan'])->name('alumni.legalisir.store');
        Route::patch('/legalisir/{legalisir}', [AdminLegalisirController::class, 'proses'])->name('legalisir.proses');
    });

    // Rollback kenaikan kelas — khusus Superadmin, wajib alasan.
    Route::post('/riwayat-kelas/{riwayat}/rollback', [SantriAksiController::class, 'rollbackNaikKelas'])
        ->middleware('role:super_admin')->name('riwayat.rollback');

    Route::post('/santri/{id}/kembalikan', [SantriAksiController::class, 'kembalikan'])
        ->middleware('role:super_admin')->name('santri.kembalikan');

    Route::post('/santri/{id}/pulihkan', [SantriAksiController::class, 'pulihkan'])
        ->middleware('role:super_admin')->name('santri.pulihkan');

    // 4.4 Konten website — Superadmin, Admin Jenjang, dan Pembina.
    Route::middleware('role:'.Akses::roles('berita'))->group(function () {
        Route::resource('pengelolaan-berita', AdminBeritaController::class)
            ->parameters(['pengelolaan-berita' => 'berita'])
            ->except('show')
            ->names('berita');

        Route::post('/pengelolaan-berita/upload-gambar', [AdminBeritaController::class, 'uploadGambar'])
            ->name('berita.upload-gambar');
    });

    Route::middleware('role:'.Akses::roles('galeri'))->group(function () {
        Route::get('/pengelolaan-galeri', [AdminGaleriController::class, 'index'])->name('galeri.index');
        Route::get('/pengelolaan-galeri/tambah', [AdminGaleriController::class, 'create'])->name('galeri.create');
        Route::post('/pengelolaan-galeri', [AdminGaleriController::class, 'store'])->name('galeri.store');
        Route::delete('/pengelolaan-galeri/{galeri}', [AdminGaleriController::class, 'destroy'])->name('galeri.destroy');
    });

    // 4.5 Baca / monitoring — semua peran panel (tanpa aksi ubah)
    Route::middleware('role:'.Akses::roles('pendaftaran.lihat'))->group(function () {
        Route::get('/pendaftaran', [AdminPendaftaranController::class, 'index'])->name('pendaftaran.index');
    });

    Route::middleware('role:'.Akses::roles('santri.lihat'))->group(function () {
        Route::get('/santri', [AdminDataSantriController::class, 'index'])->name('santri.index');

        // Didaftarkan sebelum /santri/{id} agar tidak tertangkap sebagai id.
        Route::get('/santri/terhapus', [AdminDataSantriController::class, 'terhapus'])
            ->middleware('role:super_admin')->name('santri.terhapus');

        Route::get('/santri/{id}', [AdminDataSantriController::class, 'detail'])->name('santri.detail');

        Route::get('/pengelolaan-prestasi', [PrestasiAdminController::class, 'index'])->name('prestasi.index');

        // Halaman jenjang sudah disatukan di Dashboard Jenjang. Tautan lama dialihkan.
        Route::get('/pengelolaan-jenjang', fn () => redirect()->route('admin.dashboard.jenjang'))
            ->name('jenjang.index');
        Route::get('/pengelolaan-jenjang/{jenjang}', fn (string $jenjang) => redirect()->route(
            'admin.dashboard.jenjang',
            ['jenjang' => $jenjang]
        ))->name('jenjang.show');

        Route::get('/pengelolaan-program', fn () => redirect()->route('admin.dashboard.jenjang'))
            ->name('program.index');

        Route::get('/pengelolaan-kegiatan', [AdminKegiatanController::class, 'index'])->name('kegiatan.index');

        // Pengajuan perubahan data dari wali.
        Route::get('/pengajuan-perubahan', [AdminPengajuanController::class, 'index'])->name('pengajuan.index');
    });

    Route::middleware('role:'.Akses::roles('alumni.lihat'))->group(function () {
        Route::get('/data-alumni', [AdminAlumniController::class, 'index'])->name('alumni.index');
        Route::get('/data-alumni/{alumni}/nilai', [AdminAlumniController::class, 'unduhNilai'])->name('alumni.nilai.unduh');
        Route::get('/data-alumni/{alumni}', [AdminAlumniController::class, 'show'])->name('alumni.show');

        // Antrean legalisir berdiri sendiri (menu di bawah Data Alumni) agar
        // tidak bercampur saat data pengajuan banyak.
        Route::get('/legalisir', [AdminLegalisirController::class, 'index'])->name('legalisir.index');
    });

    // 4.6 Pembinaan, izin, pengumuman, kelas & guru
    Route::middleware('role:'.Akses::roles('pembinaan.lihat'))->group(function () {
        Route::get('/pembinaan', [PembinaanController::class, 'index'])->name('pembinaan.index');
    });

    Route::middleware('role:'.Akses::roles('pembinaan.ubah'))->group(function () {
        Route::post('/pembinaan/hafalan', [PembinaanController::class, 'simpanHafalan'])->name('pembinaan.hafalan.store');
        Route::delete('/pembinaan/hafalan/{hafalan}', [PembinaanController::class, 'hapusHafalan'])->name('pembinaan.hafalan.hapus');
        Route::post('/pembinaan/pelanggaran', [PembinaanController::class, 'simpanPelanggaran'])->name('pembinaan.pelanggaran.store');
        Route::delete('/pembinaan/pelanggaran/{pelanggaran}', [PembinaanController::class, 'hapusPelanggaran'])->name('pembinaan.pelanggaran.hapus');
        Route::post('/pembinaan/absensi', [PembinaanController::class, 'simpanAbsensi'])->name('pembinaan.absensi.store');
    });

    Route::middleware('role:'.Akses::roles('izin.lihat'))->group(function () {
        Route::get('/izin', [AdminIzinController::class, 'index'])->name('izin.index');
    });

    Route::middleware('role:'.Akses::roles('izin.verifikasi'))->group(function () {
        Route::patch('/izin/{izin}/setujui', [AdminIzinController::class, 'setujui'])->name('izin.setujui');
        Route::patch('/izin/{izin}/tolak', [AdminIzinController::class, 'tolak'])->name('izin.tolak');
        Route::patch('/izin/{izin}/kembali', [AdminIzinController::class, 'kembali'])->name('izin.kembali');
    });

    Route::middleware('role:'.Akses::roles('pengumuman.lihat'))->group(function () {
        Route::get('/pengumuman', [AdminPengumumanController::class, 'index'])->name('pengumuman.index');
    });

    Route::middleware('role:'.Akses::roles('pengumuman.ubah'))->group(function () {
        Route::post('/pengumuman', [AdminPengumumanController::class, 'store'])->name('pengumuman.store');
        Route::put('/pengumuman/{pengumuman}', [AdminPengumumanController::class, 'update'])->name('pengumuman.update');
        Route::delete('/pengumuman/{pengumuman}', [AdminPengumumanController::class, 'destroy'])->name('pengumuman.destroy');
    });

    Route::middleware('role:'.Akses::roles('kelas.lihat'))->group(function () {
        Route::get('/kelas', [AdminKelasController::class, 'index'])->name('kelas.index');
        Route::get('/kelas/{kelas}/rekap', [AdminKelasController::class, 'rekap'])->name('kelas.rekap');
    });

    Route::middleware('role:'.Akses::roles('kelas.ubah'))->group(function () {
        Route::post('/kelas', [AdminKelasController::class, 'store'])->name('kelas.store');
        Route::post('/kelas/{kelas}/duplikat', [AdminKelasController::class, 'duplikat'])->name('kelas.duplikat');
        Route::post('/kelas/{kelas}/arsip', [AdminKelasController::class, 'arsip'])->name('kelas.arsip');
        Route::put('/kelas/{kelas}', [AdminKelasController::class, 'update'])->name('kelas.update');
        Route::delete('/kelas/{kelas}', [AdminKelasController::class, 'destroy'])->name('kelas.destroy');
    });

    Route::middleware('role:'.Akses::roles('guru.ubah'))->group(function () {
        Route::post('/guru', [AdminGuruController::class, 'store'])->name('guru.store');
        Route::put('/guru/{guru}', [AdminGuruController::class, 'update'])->name('guru.update');
        Route::delete('/guru/{guru}', [AdminGuruController::class, 'destroy'])->name('guru.destroy');
    });

    // 4.7 Pengelolaan institusional — Superadmin & Pembina
    Route::middleware('role:'.Akses::roles('konten'))->group(function () {
        Route::get('/pengelolaan-konten', [AdminKontenController::class, 'index'])->name('konten.index');
        Route::post('/konten', [AdminKontenController::class, 'store'])->name('konten.store');
        Route::put('/konten/update', [AdminKontenController::class, 'updateProfil'])->name('konten.update');

        Route::get('/profil-jenjang', [AdminJenjangProfilController::class, 'index'])->name('jenjang-profil.index');
        Route::get('/profil-jenjang/{slug}', [AdminJenjangProfilController::class, 'edit'])->name('jenjang-profil.edit');
        Route::put('/profil-jenjang/{slug}', [AdminJenjangProfilController::class, 'update'])->name('jenjang-profil.update');
        Route::delete('/profil-jenjang/{slug}', [AdminJenjangProfilController::class, 'reset'])->name('jenjang-profil.reset');
    });

    Route::middleware('role:'.Akses::roles('struktur'))->group(function () {
        Route::resource('struktur-organisasi', AdminStrukturController::class)
            ->parameters(['struktur-organisasi' => 'struktur'])
            ->except('show')
            ->names('struktur');
    });

    Route::middleware('role:'.Akses::roles('info'))->group(function () {
        Route::resource('info-harian', AdminInfoHarianController::class)
            ->parameters(['info-harian' => 'info'])
            ->except('show')
            ->names('info');
    });

    // 4.8 Log aktivitas — Superadmin & Pembina
    Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])
        ->middleware('role:'.Akses::roles('log'))->name('log.index');

    // 4.9 Akademik — nilai, transkrip, dan master mata pelajaran.
    Route::prefix('akademik')->name('akademik.')->group(function () {
        Route::middleware('role:'.Akses::roles('akademik.lihat'))->group(function () {
            Route::get('/nilai', fn () => redirect()->route('admin.akademik.nilai-tugas.index', request()->query()))->name('nilai.index');
            Route::get('/nilai/{santri}', [AdminNilaiDetailController::class, 'show'])
                ->whereNumber('santri')
                ->name('nilai.detail');
            Route::get('/nilai-santri', fn () => redirect()->route('admin.akademik.nilai-tugas.index', request()->query()))->name('nilai-santri.index');
            Route::get('/nilai-santri/detail', [AdminNilaiSantriController::class, 'detail'])->name('nilai-santri.detail');
            Route::get('/nilai-santri/ekspor', [AdminNilaiSantriController::class, 'ekspor'])->name('nilai-santri.ekspor');
            Route::get('/nilai-santri/template', [AdminNilaiSantriController::class, 'template'])->name('nilai-santri.template');
            Route::get('/nilai-tugas', [AdminNilaiSantriController::class, 'index'])->name('nilai-tugas.index');
            Route::get('/nilai-tugas/upload', [AdminNilaiTugasUploadController::class, 'halaman'])->name('nilai-tugas.upload');
            Route::get('/nilai-tugas/data', [AdminNilaiSantriController::class, 'data'])->name('nilai-tugas.data');
            Route::get('/nilai-tugas/konteks', [AdminNilaiTugasUploadController::class, 'konteks'])->name('nilai-tugas.konteks');
            Route::get('/nilai-tugas/santri-kelas', [AdminNilaiTugasUploadController::class, 'santriKelas'])->name('nilai-tugas.santri-kelas');
            Route::get('/nilai-tugas/template-excel', [AdminNilaiTugasUploadController::class, 'templateExcel'])->name('nilai-tugas.template-excel');
            Route::get('/nilai-tugas/detail', [AdminNilaiSantriController::class, 'detail'])->name('nilai-tugas.detail');
            Route::get('/nilai-tugas/ekspor', [AdminNilaiSantriController::class, 'ekspor'])->name('nilai-tugas.ekspor');
            Route::get('/nilai-tugas/template', [AdminNilaiSantriController::class, 'template'])->name('nilai-tugas.template');
            Route::get('/transkrip', [AdminTranskripController::class, 'index'])->name('transkrip.index');
            Route::get('/transkrip/{santri}/cetak', [AdminTranskripController::class, 'cetak'])->name('transkrip.cetak');
            Route::get('/transkrip/{santri}', [AdminTranskripController::class, 'show'])->name('transkrip.show');
            Route::get('/jadwal', [AdminJadwalController::class, 'index'])->name('jadwal.index');
            Route::get('/kurikulum', [AdminKurikulumController::class, 'index'])->name('kurikulum.index');

            // Menu Rapor Santri dihapus: input nilai, catatan, dan transkrip
            // sekarang dilakukan dari halaman detail santri.
            Route::get('/rapor', fn () => redirect()->route(
                'admin.akademik.nilai.index',
                request()->only(['tahun_ajaran', 'semester', 'jenjang', 'kelas'])
            ))->name('rapor.index');
        });

        // Menu sementara Akademik & Prestasi yang belum memiliki tampilan.
        Route::middleware('role:'.Akses::roles('akademik.lihat'))->group(function () {
            // Tautan lama menuju Kelola Jenjang diarahkan ke halaman utamanya.
            Route::get('/kelola-jenjang', fn () => redirect()->route('admin.dashboard.jenjang'))
                ->name('jenjang.index');
            Route::get('/kelola-guru', [AdminGuruController::class, 'index'])->name('guru.index');
            Route::get('/kegiatan-kelas', [KegiatanKelasController::class, 'index'])
                ->name('kegiatan-kelas.index');
            Route::get('/kegiatan-kelas/absensi/rekap', [KegiatanKelasController::class, 'eksporRekap'])
                ->name('kegiatan-kelas.absensi.rekap');
            Route::get('/kegiatan-kelas/{kegiatan}/absensi/{guru}/riwayat', [KegiatanKelasController::class, 'riwayatAbsensi'])
                ->name('kegiatan-kelas.absensi.riwayat');

            // Arsip jadwal kelas (PDF) — dapat dilihat semua peran akademik
            // sesuai cakupan jenjangnya.
            Route::get('/jadwal-kelas', [JadwalKelasController::class, 'index'])
                ->name('jadwal-kelas.index');
            Route::get('/jadwal-kelas/{jadwalKelas}/lihat', [JadwalKelasController::class, 'show'])
                ->whereNumber('jadwalKelas')
                ->name('jadwal-kelas.lihat');
            Route::get('/jadwal-kelas/{jadwalKelas}/unduh', [JadwalKelasController::class, 'download'])
                ->whereNumber('jadwalKelas')
                ->name('jadwal-kelas.unduh');
        });

        Route::middleware('role:'.Akses::roles('akademik.ubah'))->group(function () {
            Route::get('/kegiatan-kelas/tambah', [KegiatanKelasController::class, 'create'])
                ->name('kegiatan-kelas.create');
            Route::post('/kegiatan-kelas', [KegiatanKelasController::class, 'store'])
                ->name('kegiatan-kelas.store');
            Route::get('/kegiatan-kelas/{kegiatan}/edit', [KegiatanKelasController::class, 'edit'])
                ->name('kegiatan-kelas.edit');
            Route::put('/kegiatan-kelas/{kegiatan}', [KegiatanKelasController::class, 'update'])
                ->name('kegiatan-kelas.update');
            Route::delete('/kegiatan-kelas/{kegiatan}', [KegiatanKelasController::class, 'destroy'])
                ->name('kegiatan-kelas.destroy');
            Route::post('/kegiatan-kelas/{kegiatan}/duplikat', [KegiatanKelasController::class, 'duplicate'])
                ->name('kegiatan-kelas.duplicate');
            Route::post('/kegiatan-kelas/{kegiatan}/batalkan', [KegiatanKelasController::class, 'cancel'])
                ->name('kegiatan-kelas.cancel');
            Route::post('/kegiatan-kelas/{kegiatan}/absensi', [KegiatanKelasController::class, 'simpanAbsensi'])
                ->name('kegiatan-kelas.absensi.simpan');
            Route::post('/jadwal-kelas', [JadwalKelasController::class, 'store'])
                ->name('jadwal-kelas.store');
            Route::put('/jadwal-kelas/{jadwalKelas}', [JadwalKelasController::class, 'update'])
                ->whereNumber('jadwalKelas')
                ->name('jadwal-kelas.update');
            Route::delete('/jadwal-kelas/{jadwalKelas}', [JadwalKelasController::class, 'destroy'])
                ->whereNumber('jadwalKelas')
                ->name('jadwal-kelas.destroy');
            Route::get('/nilai/template', [AdminNilaiController::class, 'downloadTemplate'])->name('nilai.template');
            Route::post('/nilai/import', [AdminNilaiController::class, 'import'])->name('nilai.import');
            Route::post('/nilai-santri/simpan', [AdminNilaiSantriController::class, 'simpan'])->name('nilai-santri.simpan');
            Route::post('/nilai-santri/import', [AdminNilaiSantriController::class, 'import'])->name('nilai-santri.import');
            Route::post('/nilai-tugas/simpan', [AdminNilaiSantriController::class, 'simpan'])->name('nilai-tugas.simpan');
            Route::post('/nilai-tugas/import', [AdminNilaiSantriController::class, 'import'])->name('nilai-tugas.import');
            Route::post('/nilai-tugas/tugas', [AdminNilaiTugasUploadController::class, 'storeTugas'])->name('nilai-tugas.tugas.store');
            Route::post('/nilai-tugas/preview', [AdminNilaiTugasUploadController::class, 'preview'])->name('nilai-tugas.preview');
            Route::post('/nilai-tugas/import-excel', [AdminNilaiTugasUploadController::class, 'importExcel'])->name('nilai-tugas.import-excel');
            Route::post('/nilai-tugas/simpan-santri', [AdminNilaiTugasUploadController::class, 'simpanPerSantri'])->name('nilai-tugas.simpan-santri');
            Route::get('/nilai/{nilai}/buka-kembali', [AdminNilaiController::class, 'bukaKembaliForm'])
                ->name('nilai.buka-kembali.form');
            Route::post('/nilai/{nilai}/buka-kembali', [AdminNilaiController::class, 'bukaKembali'])
                ->name('nilai.buka-kembali');

            // Unggah PDF transkrip per kelas (satu PDF untuk seluruh santri
            // di kelas) lalu kirim ke portal wali santri.
            Route::post('/transkrip/kelas', [AdminTranskripController::class, 'unggahKelas'])
                ->name('transkrip.kelas.unggah');
            Route::post('/transkrip/kelas/kirim', [AdminTranskripController::class, 'kirimKelas'])
                ->name('transkrip.kelas.kirim');
            Route::delete('/transkrip/kelas', [AdminTranskripController::class, 'hapusKelas'])
                ->name('transkrip.kelas.hapus');

            // Kelola daftar kelas per jenjang dari halaman transkrip.
            Route::post('/transkrip/kelola-kelas', [AdminTranskripController::class, 'storeKelas'])
                ->name('transkrip.kelas.store');
            Route::put('/transkrip/kelola-kelas', [AdminTranskripController::class, 'updateKelas'])
                ->name('transkrip.kelas.update');
            Route::delete('/transkrip/kelola-kelas', [AdminTranskripController::class, 'destroyKelas'])
                ->name('transkrip.kelas.destroy');

            // Detail santri: nilai semesteran, prestasi, tugas, catatan,
            // dan pelanggaran. Dokumen kelulusan dikelola di Data Alumni.
            Route::prefix('/nilai/{santri}')->whereNumber('santri')->name('nilai.detail.')->group(function () {
                Route::post('/nilai', [AdminNilaiDetailController::class, 'simpanNilai'])->name('nilai');
                Route::delete('/nilai', [AdminNilaiDetailController::class, 'hapusNilai'])->name('nilai.hapus');
                Route::post('/prestasi', [AdminNilaiDetailController::class, 'simpanPrestasi'])->name('prestasi');
                Route::put('/prestasi/{prestasi}', [AdminNilaiDetailController::class, 'perbaruiPrestasi'])->name('prestasi.perbarui');
                Route::delete('/prestasi/{prestasi}', [AdminNilaiDetailController::class, 'hapusPrestasi'])->name('prestasi.hapus');
                Route::post('/catatan', [AdminNilaiDetailController::class, 'simpanCatatan'])->name('catatan');
                Route::delete('/catatan', [AdminNilaiDetailController::class, 'hapusCatatan'])->name('catatan.hapus');
            });

            // Jadwal pelajaran.
            Route::get('/jadwal/tambah', [AdminJadwalController::class, 'create'])->name('jadwal.create');
            Route::post('/jadwal', [AdminJadwalController::class, 'store'])->name('jadwal.store');
            Route::get('/jadwal/{jadwal}/edit', [AdminJadwalController::class, 'edit'])->name('jadwal.edit');
            Route::put('/jadwal/{jadwal}', [AdminJadwalController::class, 'update'])->name('jadwal.update');
            Route::patch('/jadwal/{jadwal}', [AdminJadwalController::class, 'update']);
            Route::delete('/jadwal/{jadwal}', [AdminJadwalController::class, 'destroy'])->name('jadwal.destroy');

            // Kurikulum & item. Route /tambah sengaja sebelum /{kurikulum}.
            Route::get('/kurikulum/tambah', [AdminKurikulumController::class, 'create'])->name('kurikulum.create');
            Route::post('/kurikulum', [AdminKurikulumController::class, 'store'])->name('kurikulum.store');
            Route::get('/kurikulum/{kurikulum}/edit', [AdminKurikulumController::class, 'edit'])->name('kurikulum.edit');
            Route::put('/kurikulum/{kurikulum}', [AdminKurikulumController::class, 'update'])->name('kurikulum.update');
            Route::patch('/kurikulum/{kurikulum}', [AdminKurikulumController::class, 'update']);
            Route::delete('/kurikulum/{kurikulum}', [AdminKurikulumController::class, 'destroy'])->name('kurikulum.destroy');
            Route::post('/kurikulum/{kurikulum}/item', [AdminKurikulumController::class, 'itemStore'])->name('kurikulum.item.store');
            Route::put('/kurikulum/{kurikulum}/item/{item}', [AdminKurikulumController::class, 'itemUpdate'])->name('kurikulum.item.update');
            Route::delete('/kurikulum/{kurikulum}/item/{item}', [AdminKurikulumController::class, 'itemDestroy'])->name('kurikulum.item.destroy');
            Route::post('/kurikulum/{kurikulum}/berkas', [AdminKurikulumController::class, 'unggahBerkas'])->name('kurikulum.berkas.unggah');
            Route::delete('/kurikulum/{kurikulum}/berkas', [AdminKurikulumController::class, 'hapusBerkas'])->name('kurikulum.berkas.hapus');

            // Rapor rekap.
            Route::post('/rapor/hitung-ulang', [AdminRaporController::class, 'hitungUlang'])->name('rapor.hitung-ulang');
            Route::get('/rapor/{rapor}/edit', [AdminRaporController::class, 'edit'])->name('rapor.edit');
            Route::put('/rapor/{rapor}', [AdminRaporController::class, 'update'])->name('rapor.update');
            Route::patch('/rapor/{rapor}', [AdminRaporController::class, 'update']);
        });

        // Tugas harian: boleh dikelola admin jenjang, pengurus, dan pembina
        // tanpa memberi akses ubah nilai/dokumen.
        Route::middleware('role:'.Akses::roles('tugas.ubah'))->group(function () {
            Route::prefix('/nilai/{santri}')->whereNumber('santri')->name('nilai.detail.')->group(function () {
                Route::post('/tugas', [AdminNilaiDetailController::class, 'simpanTugas'])->name('tugas');
                Route::put('/tugas/{tugas}', [AdminNilaiDetailController::class, 'perbaruiTugas'])->name('tugas.perbarui');
                Route::post('/tugas/{tugas}/toggle', [AdminNilaiDetailController::class, 'toggleTugas'])->name('tugas.toggle');
                Route::delete('/tugas/{tugas}', [AdminNilaiDetailController::class, 'hapusTugas'])->name('tugas.hapus');
            });
        });

        // Catatan pelanggaran pada halaman detail santri: pengelolaan
        // pembinaan (admin jenjang, pembina, super admin).
        Route::middleware('role:super_admin,admin,pembina')->group(function () {
            Route::prefix('/nilai/{santri}')->whereNumber('santri')->name('nilai.detail.')->group(function () {
                Route::post('/pelanggaran', [AdminNilaiDetailController::class, 'simpanPelanggaran'])->name('pelanggaran');
                Route::put('/pelanggaran/{pelanggaran}', [AdminNilaiDetailController::class, 'perbaruiPelanggaran'])->name('pelanggaran.perbarui');
                Route::delete('/pelanggaran/{pelanggaran}', [AdminNilaiDetailController::class, 'hapusPelanggaran'])->name('pelanggaran.hapus');
            });
        });

        Route::middleware('role:'.Akses::roles('akademik.terbit'))->group(function () {
            Route::post('/nilai/terbitkan', [AdminNilaiController::class, 'terbitkan'])->name('nilai.terbitkan');
            Route::post('/nilai-santri/finalkan', [AdminNilaiSantriController::class, 'finalkan'])->name('nilai-santri.finalkan');
            Route::post('/nilai-tugas/finalkan', [AdminNilaiSantriController::class, 'finalkan'])->name('nilai-tugas.finalkan');
            Route::post('/kurikulum/{kurikulum}/terbitkan', [AdminKurikulumController::class, 'terbitkan'])->name('kurikulum.terbitkan');
            Route::post('/rapor/terbitkan-semua', [AdminRaporController::class, 'terbitkanSemua'])->name('rapor.terbitkan-semua');
            Route::post('/rapor/{rapor}/terbitkan', [AdminRaporController::class, 'terbitkan'])->name('rapor.terbitkan');
        });

        // Didaftarkan paling akhir agar /kurikulum/tambah tidak tertangkap
        // sebagai {kurikulum}.
        Route::get('/kurikulum/{kurikulum}', [AdminKurikulumController::class, 'show'])
            ->middleware('role:'.Akses::roles('akademik.lihat'))
            ->name('kurikulum.show');

        Route::middleware('role:'.Akses::roles('akademik.mapel'))->group(function () {
            Route::resource('mata-pelajaran', AdminMapelController::class)
                ->parameters(['mata-pelajaran' => 'mapel'])
                ->except('show')
                ->names('mapel');
        });
    });

    // Rekap & verifikasi absensi mengajar guru.
    Route::middleware('role:'.Akses::roles('absensi-guru.lihat'))->group(function () {
        Route::get('/absensi-guru', [AdminAbsensiGuruController::class, 'index'])
            ->name('absensi-guru.index');
    });

    Route::middleware('role:'.Akses::roles('absensi-guru.verifikasi'))->group(function () {
        Route::patch('/absensi-guru/{absensi}/setujui', [AdminAbsensiGuruController::class, 'setujui'])
            ->name('absensi-guru.setujui');
        Route::patch('/absensi-guru/{absensi}/tolak', [AdminAbsensiGuruController::class, 'tolak'])
            ->name('absensi-guru.tolak');
    });
});

// ==========================================
// 5. DASHBOARD GURU
// ==========================================
Route::middleware(['auth', 'role:guru'])->prefix('guru')->name('guru.')->group(function () {
    Route::get('/', [GuruDashboardController::class, 'index'])->name('dashboard');

    // Absensi mengajar guru.
    Route::get('/absensi', [GuruAbsensiController::class, 'index'])->name('absensi.index');
    Route::post('/absensi/{jadwal}/masuk', [GuruAbsensiController::class, 'masuk'])->name('absensi.masuk');
    Route::post('/absensi/{jadwal}/selesai', [GuruAbsensiController::class, 'selesai'])->name('absensi.selesai');
    Route::post('/absensi/{jadwal}/perbarui', [GuruAbsensiController::class, 'perbarui'])->name('absensi.perbarui');
    Route::post('/absensi/{jadwal}/izin', [GuruAbsensiController::class, 'izin'])->name('absensi.izin');

    // Nilai santri (input manual & impor CSV).
    Route::get('/nilai', [GuruNilaiController::class, 'index'])->name('nilai.index');
    Route::post('/nilai', [GuruNilaiController::class, 'simpan'])->name('nilai.simpan');
    Route::get('/nilai/template', [GuruNilaiController::class, 'template'])->name('nilai.template');
    Route::post('/nilai/import', [GuruNilaiController::class, 'import'])->name('nilai.import');

    // Transkrip nilai (unggah PDF & cetak).
    Route::get('/transkrip', [GuruTranskripController::class, 'index'])->name('transkrip.index');
    Route::post('/transkrip/unggah', [GuruTranskripController::class, 'unggah'])->name('transkrip.unggah');
    Route::get('/transkrip/{santri}/cetak', [GuruTranskripController::class, 'cetak'])->name('transkrip.cetak');

    // Pengumuman & data santri sesuai jenjang guru.
    Route::get('/pengumuman', [GuruPengumumanController::class, 'index'])->name('pengumuman.index');
    Route::get('/santri', [GuruSantriController::class, 'index'])->name('santri.index');

    // Catatan untuk orang tua/wali santri.
    Route::get('/catatan', [GuruCatatanController::class, 'index'])->name('catatan.index');
    Route::post('/catatan', [GuruCatatanController::class, 'store'])->name('catatan.store');
    Route::delete('/catatan/{catatan}', [GuruCatatanController::class, 'destroy'])->name('catatan.destroy');

    // Jadwal mengajar milik guru.
    Route::get('/jadwal', [GuruJadwalController::class, 'index'])->name('jadwal.index');
    Route::get('/jadwal/tambah', [GuruJadwalController::class, 'create'])->name('jadwal.create');
    Route::post('/jadwal', [GuruJadwalController::class, 'store'])->name('jadwal.store');
    Route::get('/jadwal/{jadwal}/ubah', [GuruJadwalController::class, 'edit'])->name('jadwal.edit');
    Route::put('/jadwal/{jadwal}', [GuruJadwalController::class, 'update'])->name('jadwal.update');
    Route::delete('/jadwal/{jadwal}', [GuruJadwalController::class, 'destroy'])->name('jadwal.destroy');

    // Kelola kelas sesuai jenjang guru.
    Route::get('/kelas', [GuruKelasController::class, 'index'])->name('kelas.index');
    Route::post('/kelas', [GuruKelasController::class, 'store'])->name('kelas.store');
    Route::put('/kelas/{kelas}', [GuruKelasController::class, 'update'])->name('kelas.update');
    Route::delete('/kelas/{kelas}', [GuruKelasController::class, 'destroy'])->name('kelas.destroy');

    // Prestasi santri sesuai jenjang guru.
    Route::get('/prestasi', [GuruPrestasiController::class, 'index'])->name('prestasi.index');
    Route::get('/prestasi/tambah', [GuruPrestasiController::class, 'create'])->name('prestasi.create');
    Route::post('/prestasi', [GuruPrestasiController::class, 'store'])->name('prestasi.store');
    Route::get('/prestasi/{prestasi}/ubah', [GuruPrestasiController::class, 'edit'])->name('prestasi.edit');
    Route::put('/prestasi/{prestasi}', [GuruPrestasiController::class, 'update'])->name('prestasi.update');
    Route::delete('/prestasi/{prestasi}', [GuruPrestasiController::class, 'destroy'])->name('prestasi.destroy');

    // Data alumni sesuai jenjang guru (baca saja).
    Route::get('/alumni', [GuruAlumniController::class, 'index'])->name('alumni.index');
    Route::get('/alumni/{alumni}', [GuruAlumniController::class, 'show'])->name('alumni.show');
});

// ==========================================
// 6. PORTAL WALI SANTRI
// ==========================================
Route::middleware(['auth', 'role:wali_santri'])->prefix('portal')->name('portal.')->group(function () {
    Route::get('/dashboard', [PortalDashboard::class, 'index'])->name('dashboard');
    Route::get('/nilai', [PortalAkademikController::class, 'index'])->name('nilai');
    Route::get('/kegiatan', [PortalKegiatanController::class, 'index'])->name('kegiatan.index');
    Route::get('/nilai/cetak', [PortalAkademikController::class, 'cetak'])->name('nilai.cetak');
    Route::get('/nilai/unduh', [PortalAkademikController::class, 'unduhNilai'])->name('nilai.unduh');

    Route::get('/nilai/dokumen/{dokumen}', [PortalAkademikController::class, 'dokumenLihat'])->name('nilai.dokumen');
    Route::get('/nilai/dokumen/{dokumen}/unduh', [PortalAkademikController::class, 'dokumenUnduh'])->name('nilai.dokumen.unduh');
    Route::get('/nilai/kurikulum/{kurikulum}/berkas', [PortalAkademikController::class, 'kurikulumBerkasLihat'])->name('nilai.kurikulum.berkas');
    Route::get('/nilai/kurikulum/{kurikulum}/berkas/unduh', [PortalAkademikController::class, 'kurikulumBerkasUnduh'])->name('nilai.kurikulum.berkas.unduh');
    Route::get('/prestasi', [PortalPrestasiController::class, 'index'])->name('prestasi');

    // Detail anak (hanya baca) + seluruh riwayat.
    Route::get('/anak/{santri}', [PortalSantriController::class, 'show'])->name('anak.show');

    // Pengumuman sesuai jenjang anak.
    Route::get('/pengumuman', [PortalPengumumanController::class, 'index'])->name('pengumuman.index');

    // Izin pulang.
    Route::get('/izin', [PortalIzinController::class, 'index'])->name('izin.index');
    Route::post('/izin', [PortalIzinController::class, 'store'])->name('izin.store');

    // Ajukan perubahan data anak.
    Route::get('/pengajuan', [PortalPengajuanController::class, 'index'])->name('pengajuan.index');
    Route::post('/pengajuan', [PortalPengajuanController::class, 'store'])->name('pengajuan.store');

    // Dokumen kelulusan anak (ijazah, SKL, transkrip, sertifikat).
    Route::get('/dokumen', [PortalDokumenController::class, 'index'])->name('dokumen.index');
    Route::get('/dokumen/{dokumen}/unduh', [PortalDokumenController::class, 'unduh'])->name('dokumen.unduh');
});

// ==========================================
// 6a. PORTAL WALI SANTRI BARU (MOBILE-FIRST)
// ==========================================
Route::middleware(['auth', 'role:wali'])->prefix('wali')->name('wali.')->group(function () {
    Route::get('/', fn () => redirect()->route('wali.beranda'))->name('index');
    Route::get('/beranda', WaliBerandaController::class)->name('beranda');

    Route::get('/anak', [WaliAnakController::class, 'index'])->name('anak.index');
    Route::get('/anak/{santri}', [WaliAnakController::class, 'show'])->name('anak.show');

    Route::get('/catatan', [WaliCatatanController::class, 'index'])->name('catatan.index');
    Route::get('/tugas', [WaliTugasController::class, 'index'])->name('tugas.index');
    Route::get('/nilai', [WaliNilaiController::class, 'index'])->name('nilai.index');
    Route::get('/prestasi', [WaliPrestasiController::class, 'index'])->name('prestasi.index');

    Route::get('/transkrip', [WaliTranskripController::class, 'index'])->name('transkrip.index');
    Route::get('/transkrip/{dokumen}/lihat', [WaliTranskripController::class, 'lihat'])->name('transkrip.lihat');
    Route::get('/transkrip/{dokumen}/unduh', [WaliTranskripController::class, 'unduh'])->name('transkrip.unduh');

    Route::get('/jadwal', [WaliJadwalController::class, 'index'])->name('jadwal.index');
    Route::get('/jadwal/{jadwalKelas}/lihat', [WaliJadwalController::class, 'lihat'])->name('jadwal.lihat');
    Route::get('/jadwal/{jadwalKelas}/unduh', [WaliJadwalController::class, 'unduh'])->name('jadwal.unduh');

    Route::get('/pengumuman', [WaliPengumumanController::class, 'index'])->name('pengumuman.index');
    Route::get('/pengumuman/{pengumuman}', [WaliPengumumanController::class, 'show'])->name('pengumuman.show');

    Route::get('/notifikasi', [WaliNotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/baca-semua', [WaliNotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
    Route::get('/notifikasi/buka/{token}', [WaliNotifikasiController::class, 'buka'])->name('notifikasi.buka');

    Route::get('/profil', [WaliProfilController::class, 'index'])->name('profil.index');
    Route::get('/profil/kata-sandi', [WaliProfilController::class, 'ubahSandi'])->name('profil.kata-sandi');
    Route::put('/profil/kata-sandi', [WaliProfilController::class, 'updateSandi'])->name('profil.kata-sandi.update');

    Route::get('/bantuan', [WaliHalamanController::class, 'bantuan'])->name('bantuan');
    Route::get('/tentang', [WaliHalamanController::class, 'tentang'])->name('tentang');
});

// ==========================================
// 6. PORTAL ALUMNI
// ==========================================
Route::middleware(['auth', 'role:alumni'])->prefix('alumni')->name('alumni.')->group(function () {
    Route::get('/dashboard', [AlumniPortalController::class, 'dashboard'])->name('dashboard');

    Route::get('/profil', [AlumniPortalController::class, 'profil'])->name('profil');
    Route::put('/profil', [AlumniPortalController::class, 'updateProfil'])->name('profil.update');

    // History nilai terkunci (hanya baca).
    Route::get('/nilai', [AlumniPortalController::class, 'nilai'])->name('nilai');

    Route::get('/dokumen', [AlumniPortalController::class, 'dokumen'])->name('dokumen');
    Route::get('/dokumen/{dokumen}/unduh', [AlumniPortalController::class, 'unduhDokumen'])->name('dokumen.unduh');

    Route::get('/legalisir', [AlumniPortalController::class, 'legalisir'])->name('legalisir');
    Route::post('/legalisir', [AlumniPortalController::class, 'ajukanLegalisir'])->name('legalisir.store');
    Route::get('/legalisir/{legalisir}/unduh', [AlumniPortalController::class, 'unduhLegalisir'])->name('legalisir.unduh');

    Route::get('/pengumuman', [AlumniPortalController::class, 'pengumuman'])->name('pengumuman');
});
