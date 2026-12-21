<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\InfoHarian;
use App\Models\JadwalPelajaran;
use App\Models\MataPelajaran;
use App\Models\Santri;
use App\Models\User;
use App\Support\Akademik;
use App\Support\Jenjang;
use App\Support\TugasHarian as TugasHarianSupport;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

/**
 * Kegiatan anak pada portal wali santri.
 *
 * Menghubungkan data Kelola Guru (wali kelas & guru pengampu) dengan kegiatan
 * anak: presensi/kegiatan harian, jadwal pelajaran, agenda pesantren, hafalan,
 * dan tugas harian. Seluruh data hanya milik anak yang terhubung ke akun wali.
 */
class PortalKegiatanController extends Controller
{
    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $anakList = $user->anakQuery()->orderBy('nama_lengkap')->get();
        $anak = $this->pilihAnak($request, $anakList);

        $tahun = Akademik::tahunAjaranSekarang();
        $semester = Akademik::semesterSekarang();
        $hariIni = now()->locale('id')->translatedFormat('l');

        $waliKelas = null;
        $guruPengampu = collect();
        $jadwal = collect();
        $jadwalPerHari = collect();
        $jadwalHariIni = collect();
        $periodeJadwal = ['tahun_ajaran' => $tahun, 'semester' => $semester];
        $agenda = collect();
        $jadwalPesantren = collect();
        $presensi = collect();
        $ringkasanPresensi = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
        $totalPresensi = 0;
        $hafalan = collect();
        $totalHafalan = 0;
        $tugas = collect();
        $totalTugas = 0;
        $tugasSelesai = 0;

        if ($anak) {
            $jenjang = Jenjang::normalisasi($anak->jenjang_pendidikan);

            // Wali kelas dari data Kelola Guru (kelas -> wali_kelas_id).
            try {
                $anak->loadMissing('kelasModel.waliKelas');
                $waliKelas = $anak->kelasModel?->waliKelas;

                if (! $jenjang && $anak->kelasModel?->jenjang) {
                    $jenjang = Jenjang::normalisasi($anak->kelasModel->jenjang);
                }
            } catch (\Throwable $e) {
                report($e);
            }

            // Jadwal pelajaran + guru pengampu (fallback seluruh jadwal jenjang).
            try {
                [$jadwal, $periodeJadwal] = $this->jadwalAnak($anak, $jenjang, $tahun, $semester);
                $jadwalPerHari = $this->kelompokHari($jadwal);
                $jadwalHariIni = $jadwal
                    ->filter(static fn ($baris) => strcasecmp((string) $baris->hari, (string) $hariIni) === 0)
                    ->values();
                $guruPengampu = $this->guruPengampu($jenjang, $jadwal);
            } catch (\Throwable $e) {
                report($e);
            }

            // Agenda & jadwal rutin pesantren.
            if ($this->tabelAda('info_harian')) {
                try {
                    $agenda = InfoHarian::info()->aktif()->berlaku()->sudahTerbit()
                        ->orderByDesc('penting')->orderByDesc('tanggal')->orderByDesc('id')
                        ->limit(8)->get();

                    $jadwalPesantren = InfoHarian::jadwal()->aktif()->berlaku()
                        ->orderBy('jam')->orderBy('urutan')->orderBy('id')
                        ->limit(12)->get();
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            // Presensi / kegiatan harian anak.
            if ($this->tabelAda('absensi')) {
                try {
                    $presensi = $anak->absensi()
                        ->orderByDesc('tanggal')->orderByDesc('id')
                        ->limit(30)->get();

                    $rekap = $anak->absensi()
                        ->selectRaw('status_kehadiran, COUNT(*) as total')
                        ->groupBy('status_kehadiran')
                        ->pluck('total', 'status_kehadiran');

                    foreach (array_keys($ringkasanPresensi) as $status) {
                        $ringkasanPresensi[$status] = (int) ($rekap[$status] ?? 0);
                    }

                    $totalPresensi = array_sum($ringkasanPresensi);
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            // Hafalan / setoran.
            if ($this->tabelAda('hafalan')) {
                try {
                    $hafalan = $anak->hafalan()
                        ->orderByDesc('tanggal')->orderByDesc('id')
                        ->limit(10)->get();

                    $totalHafalan = $anak->hafalan()->count();
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            // Tugas harian.
            if ($this->tabelAda('prestasi_santri')) {
                try {
                    $tugas = $anak->tugasHarian()
                        ->orderByDesc('created_at')->orderByDesc('id')
                        ->limit(8)->get();

                    $totalTugas = $anak->tugasHarian()->count();
                    $tugasSelesai = $anak->tugasHarian()
                        ->where('label', TugasHarianSupport::SELESAI)
                        ->count();
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        return view('portal.kegiatan.index', [
            'anakList' => $anakList,
            'anak' => $anak,
            'waliKelas' => $waliKelas,
            'guruPengampu' => $guruPengampu,
            'jadwal' => $jadwal,
            'jadwalPerHari' => $jadwalPerHari,
            'jadwalHariIni' => $jadwalHariIni,
            'hariIni' => $hariIni,
            'periodeJadwal' => $periodeJadwal,
            'agenda' => $agenda,
            'jadwalPesantren' => $jadwalPesantren,
            'presensi' => $presensi,
            'ringkasanPresensi' => $ringkasanPresensi,
            'totalPresensi' => $totalPresensi,
            'hafalan' => $hafalan,
            'totalHafalan' => $totalHafalan,
            'tugas' => $tugas,
            'totalTugas' => $totalTugas,
            'tugasSelesai' => $tugasSelesai,
        ]);
    }

    /** Pilih anak dari daftar milik wali; kepemilikan selalu dicek di server. */
    private function pilihAnak(Request $request, Collection $anakList): ?Santri
    {
        if ($anakList->isEmpty()) {
            return null;
        }

        $id = (int) $request->input('anak');

        $anak = $id === 0
            ? $anakList->first()
            : $anakList->firstWhere('id', $id);

        abort_unless($anak, 403, 'Data anak ini bukan milik akun Anda.');
        Gate::authorize('portal.lihatAnak', $anak);

        return $anak;
    }

    /**
     * Jadwal pelajaran anak pada periode aktif; bila belum ada, memakai periode
     * terbaru yang tersedia. Bila jadwal khusus kelas belum diisi, memakai
     * seluruh jadwal jenjang.
     *
     * @return array{0: Collection, 1: array{tahun_ajaran: string, semester: string}}
     */
    private function jadwalAnak(Santri $anak, ?string $jenjang, string $tahun, string $semester): array
    {
        $periode = ['tahun_ajaran' => $tahun, 'semester' => $semester];

        if (! $jenjang || ! $this->tabelAda('jadwal_pelajaran')) {
            return [collect(), $periode];
        }

        $dasar = JadwalPelajaran::query()
            ->with(['mataPelajaran.guru', 'guru'])
            ->where('jenjang', $jenjang);

        $baris = (clone $dasar)
            ->where('tahun_ajaran', $tahun)
            ->where('semester', $semester)
            ->get();

        if ($baris->isEmpty()) {
            $terakhir = (clone $dasar)
                ->orderByDesc('tahun_ajaran')
                ->orderByDesc('semester')
                ->first();

            if ($terakhir) {
                $periode = [
                    'tahun_ajaran' => (string) $terakhir->tahun_ajaran,
                    'semester' => (string) $terakhir->semester,
                ];

                $baris = (clone $dasar)
                    ->where('tahun_ajaran', $terakhir->tahun_ajaran)
                    ->where('semester', $terakhir->semester)
                    ->get();
            }
        }

        if ($baris->isEmpty()) {
            return [collect(), $periode];
        }

        $kelasAnak = trim((string) ($anak->kelas ?? ''));
        $sesuaiKelas = $kelasAnak === ''
            ? collect()
            : $baris->filter(static fn ($row) => strcasecmp((string) $row->kelas, $kelasAnak) === 0);

        $dipakai = $sesuaiKelas->isNotEmpty() ? $sesuaiKelas : $baris;
        $urut = array_flip(JadwalPelajaran::HARI);

        $jadwal = $dipakai
            ->sortBy(static fn ($row) => [
                $urut[$row->hari] ?? 99,
                (string) $row->jam_mulai,
                (int) $row->urutan,
            ])
            ->values();

        return [$jadwal, $periode];
    }

    /** Kelompokkan jadwal per hari (Senin s.d. Minggu). */
    private function kelompokHari(Collection $jadwal): Collection
    {
        $urut = array_flip(JadwalPelajaran::HARI);

        return $jadwal
            ->groupBy('hari')
            ->sortBy(static fn ($baris, $hari) => $urut[$hari] ?? 99)
            ->map(static fn ($baris, $hari): array => [
                'hari' => (string) $hari,
                'sesi' => $baris->values(),
            ])
            ->values();
    }

    /**
     * Daftar mata pelajaran beserta guru pengampu untuk anak. Diambil dari
     * jadwal pelajaran kelas/jenjang; bila kosong, fallback ke mapel jenjang
     * yang sudah memiliki guru pengampu.
     */
    private function guruPengampu(?string $jenjang, Collection $jadwal): Collection
    {
        $dariJadwal = $jadwal
            ->map(static function ($baris): ?array {
                $mapel = $baris->mataPelajaran;
                $guru = $baris->guru ?? $mapel?->guru;

                if (! $mapel && ! $guru) {
                    return null;
                }

                return [
                    'mapel' => (string) ($mapel?->nama ?? '-'),
                    'guru' => $guru?->nama,
                    'nip' => $guru?->nip,
                ];
            })
            ->filter()
            ->unique(static fn (array $baris): string => mb_strtolower($baris['mapel'].'|'.($baris['guru'] ?? '')))
            ->values();

        if ($dariJadwal->isNotEmpty()) {
            return $dariJadwal;
        }

        if (! $jenjang || ! $this->tabelAda('mata_pelajaran')) {
            return collect();
        }

        try {
            if (! Schema::hasColumn('mata_pelajaran', 'guru_id')) {
                return collect();
            }

            return MataPelajaran::query()
                ->with('guru')
                ->where('jenjang', $jenjang)
                ->whereNotNull('guru_id')
                ->orderBy('nama')
                ->get()
                ->map(static fn (MataPelajaran $mapel): array => [
                    'mapel' => (string) $mapel->nama,
                    'guru' => $mapel->guru?->nama,
                    'nip' => $mapel->guru?->nip,
                ])
                ->values();
        } catch (\Throwable $e) {
            report($e);

            return collect();
        }
    }

    private function tabelAda(string $nama): bool
    {
        try {
            return Schema::hasTable($nama);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
