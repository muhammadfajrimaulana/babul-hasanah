<?php

namespace App\Http\Controllers\Guru;

use App\Models\AbsensiMengajarGuru;
use App\Models\Alumni;
use App\Models\CatatanGuru;
use App\Models\JadwalPelajaran;
use App\Models\Pengumuman;
use App\Models\PrestasiSantri;
use App\Support\Akademik;
use App\Support\Akses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DashboardController extends BaseGuruController
{
    public function index(Request $request)
    {
        $this->modul($request, 'guru.dashboard');

        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);
        $user = $request->user();
        $hari = $this->hariIni();

        $jadwalHariIni = collect();

        if ($this->jadwalSiap()) {
            $nilaiJenjang = Akses::nilaiJenjangDb($user, JadwalPelajaran::class, 'jenjang')
                ?: ['__tidak_ada__'];

            $jadwalHariIni = JadwalPelajaran::query()
                ->with('mataPelajaran')
                ->where('guru_id', $guru->id)
                ->whereIn('jenjang', $nilaiJenjang)
                ->where('hari', $hari)
                ->where('tahun_ajaran', Akademik::tahunAjaranSekarang())
                ->where('semester', Akademik::semesterSekarang())
                ->orderBy('jam_mulai')
                ->orderBy('urutan')
                ->get();
        }

        $absensiHariIni = collect();

        if (AbsensiMengajarGuru::siap() && $jadwalHariIni->isNotEmpty()) {
            $absensiHariIni = AbsensiMengajarGuru::query()
                ->with('verifikator')
                ->where('guru_id', $guru->id)
                ->whereIn('jadwal_pelajaran_id', $jadwalHariIni->pluck('id'))
                ->whereDate('tanggal', today()->toDateString())
                ->get()
                ->keyBy('jadwal_pelajaran_id');
        }

        $statistikTambahan = [
            'prestasi' => 0,
            'catatan' => 0,
            'alumni' => 0,
        ];

        try {
            if (Schema::hasTable('prestasi_santri')) {
                $nilaiJenjang = Akses::nilaiJenjangDb($user, PrestasiSantri::class, 'jenjang')
                    ?: ['__tidak_ada__'];
                $statistikTambahan['prestasi'] = PrestasiSantri::query()
                    ->whereIn('jenjang', $nilaiJenjang)
                    ->count();
            }
        } catch (\Throwable $e) {
            // Tabel prestasi belum tersedia; tampilkan nol.
        }

        if (CatatanGuru::siap()) {
            $statistikTambahan['catatan'] = CatatanGuru::query()
                ->where('guru_id', $guru->id)
                ->count();
        }

        try {
            if (Schema::hasTable('alumni')) {
                $nilaiJenjang = Akses::nilaiJenjangDb($user, Alumni::class, 'jenjang')
                    ?: ['__tidak_ada__'];
                $statistikTambahan['alumni'] = Alumni::query()
                    ->whereIn('jenjang', $nilaiJenjang)
                    ->count();
            }
        } catch (\Throwable $e) {
            // Tabel alumni belum tersedia; tampilkan nol.
        }

        $stats = array_merge([
            'mapel' => $this->mapelQuery($request)->count(),
            'kelas' => $this->kelasTersedia($request)->count(),
            'santri' => Akademik::santriQuery($user, $slug)->count(),
            'jadwal_hari_ini' => $jadwalHariIni->count(),
        ], $statistikTambahan);

        $absensiStats = [
            'total' => 0,
            'menunggu' => 0,
            'disetujui' => 0,
            'ditolak' => 0,
        ];

        if (AbsensiMengajarGuru::siap()) {
            $base = AbsensiMengajarGuru::query()->where('guru_id', $guru->id);

            $absensiStats = [
                'total' => (clone $base)->count(),
                'menunggu' => (clone $base)->where('status_verifikasi', 'menunggu')->count(),
                'disetujui' => (clone $base)->where('status_verifikasi', 'disetujui')->count(),
                'ditolak' => (clone $base)->where('status_verifikasi', 'ditolak')->count(),
            ];
        }

        $pengumumanTerbaru = Pengumuman::query()
            ->with('pembuat')
            ->untukPenerima('guru')
            ->untukJenjang($slug)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        return view('dashboard.guru.dashboard', [
            'guru' => $guru,
            'jenjangSlug' => $slug,
            'jenjangInfo' => $this->jenjangInfo($request),
            'hari' => $hari,
            'jadwalHariIni' => $jadwalHariIni,
            'absensiHariIni' => $absensiHariIni,
            'stats' => $stats,
            'absensiStats' => $absensiStats,
            'pengumumanTerbaru' => $pengumumanTerbaru,
        ]);
    }
}
