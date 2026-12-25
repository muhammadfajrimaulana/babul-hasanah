<?php

namespace App\Support;

use App\Models\Absensi;
use App\Models\CatatanGuru;
use App\Models\DokumenNilai;
use App\Models\JadwalKelas;
use App\Models\NilaiSantri;
use App\Models\NilaiTugasSantri;
use App\Models\Pengumuman;
use App\Models\PrestasiSantri;
use App\Models\Santri;
use App\Models\TugasAkademik;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Sumber data Portal Wali Santri.
 *
 * Semua query membaca langsung dari database dan hanya mengambil data yang
 * boleh dilihat wali: nilai berstatus terbit, transkrip terbit, catatan guru
 * milik anak, tugas jenjang anak, serta pengumuman untuk wali sesuai jenjang
 * dan kelas anak.
 */
class DataWali
{
    public static function tahunAjaran(): string
    {
        return Akademik::tahunAjaranSekarang();
    }

    public static function semesterAktif(): string
    {
        return Akademik::semesterSekarang();
    }

    public static function tabelAda(string $tabel): bool
    {
        try {
            return Schema::hasTable($tabel);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function kolomAda(string $tabel, string $kolom): bool
    {
        try {
            return Schema::hasTable($tabel) && Schema::hasColumn($tabel, $kolom);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /* ------------------------------------------------------------ Nilai */

    /** Baris nilai_santri yang sudah terbit. */
    private static function nilaiSantri(
        Santri $anak,
        ?string $tahun = null,
        ?string $semester = null,
        ?int $mapelId = null,
        int $batas = 0
    ): Collection {
        if (! Akademik::siap()) {
            return collect();
        }

        $query = NilaiSantri::query()
            ->with('mataPelajaran')
            ->where('santri_id', $anak->id)
            ->where('status', 'published');

        if ($tahun !== null && $tahun !== '') {
            $query->where('tahun_ajaran', $tahun);
        }

        if ($semester !== null && $semester !== '') {
            $query->where('semester', $semester);
        }

        if ($mapelId) {
            $query->where('mata_pelajaran_id', $mapelId);
        }

        $query->orderByDesc('published_at')->orderByDesc('id');

        if ($batas > 0) {
            $query->limit($batas);
        }

        return $query->get();
    }

    /** Baris nilai tugas per santri yang sudah terbit. */
    private static function nilaiTugas(
        Santri $anak,
        ?string $tahun = null,
        ?string $semester = null,
        ?int $mapelId = null,
        int $batas = 0
    ): Collection {
        if (! NilaiTugasSantri::siap() || ! TugasAkademik::siap()) {
            return collect();
        }

        $query = NilaiTugasSantri::query()
            ->with(['tugas', 'mataPelajaran'])
            ->where('santri_id', $anak->id)
            ->where('status', 'published');

        if ($tahun !== null && $tahun !== '') {
            $query->where('tahun_ajaran', $tahun);
        }

        if ($semester !== null && $semester !== '') {
            $query->where('semester', $semester);
        }

        if ($mapelId) {
            $query->where('mata_pelajaran_id', $mapelId);
        }

        $query->orderByDesc('published_at')->orderByDesc('id');

        if ($batas > 0) {
            $query->limit($batas);
        }

        return $query->get();
    }

    /**
     * Daftar nilai terbit terpadu (nilai tugas rinci + nilai kategori lain).
     *
     * Bila rincian nilai tugas sudah ada, nilai_santri kategori "tugas"
     * dilewati agar tidak terjadi duplikasi.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function daftarNilai(
        Santri $anak,
        ?string $tahun = null,
        ?string $semester = null,
        ?int $mapelId = null,
        bool $semuaPeriode = false,
        int $batas = 0
    ): Collection {
        $tahunFilter = $semuaPeriode ? null : ($tahun ?: self::tahunAjaran());
        $semesterFilter = $semuaPeriode ? null : ($semester ?: self::semesterAktif());

        $tugas = self::nilaiTugas($anak, $tahunFilter, $semesterFilter, $mapelId, $batas);
        $nilai = self::nilaiSantri($anak, $tahunFilter, $semesterFilter, $mapelId, $batas);
        $adaTugas = $tugas->isNotEmpty();

        $items = collect();

        foreach ($tugas as $row) {
            $items->push([
                'kunci' => 'nilai_tugas:'.$row->id,
                'nama' => (string) ($row->tugas?->nama ?? 'Tugas'),
                'mapel' => (string) ($row->mataPelajaran?->nama ?? 'Mata Pelajaran'),
                'mapel_id' => $row->mata_pelajaran_id ? (int) $row->mata_pelajaran_id : null,
                'nilai' => round((float) $row->nilai, 2),
                'nilai_label' => Akademik::formatNilai($row->nilai),
                'predikat' => Akademik::predikat($row->nilai),
                'tanggal' => $row->published_at ?? $row->updated_at ?? $row->created_at,
                'tahun_ajaran' => (string) $row->tahun_ajaran,
                'semester' => (string) $row->semester,
                'jenis' => 'tugas',
            ]);
        }

        foreach ($nilai as $row) {
            if ($adaTugas && $row->kategori === 'tugas') {
                continue;
            }

            $items->push([
                'kunci' => 'nilai_santri:'.$row->id,
                'nama' => $row->kategori === 'tugas'
                    ? 'Nilai Tugas'
                    : Akademik::labelKategori($row->kategori),
                'mapel' => (string) ($row->mataPelajaran?->nama ?? 'Mata Pelajaran'),
                'mapel_id' => $row->mata_pelajaran_id ? (int) $row->mata_pelajaran_id : null,
                'nilai' => round((float) $row->nilai, 2),
                'nilai_label' => Akademik::formatNilai($row->nilai),
                'predikat' => Akademik::predikat($row->nilai),
                'tanggal' => $row->published_at ?? $row->updated_at ?? $row->created_at,
                'tahun_ajaran' => (string) $row->tahun_ajaran,
                'semester' => (string) $row->semester,
                'jenis' => 'nilai',
            ]);
        }

        return $items
            ->sortByDesc(fn (array $item) => self::timestamp($item['tanggal']))
            ->values();
    }

    /**
     * Rata-rata nilai terbit pada periode tertentu (default semester berjalan).
     *
     * @return array{rata: float, label: string, predikat: string}|null
     */
    public static function rataRata(Santri $anak, ?string $tahun = null, ?string $semester = null): ?array
    {
        $tahun ??= self::tahunAjaran();
        $semester ??= self::semesterAktif();

        $nilai = self::nilaiSantri($anak, $tahun, $semester);

        if ($nilai->isNotEmpty()) {
            $rata = round((float) $nilai
                ->groupBy('mata_pelajaran_id')
                ->map(fn (Collection $grup) => (float) $grup->avg('nilai'))
                ->avg(), 2);

            return [
                'rata' => $rata,
                'label' => Akademik::formatNilai($rata),
                'predikat' => Akademik::predikat($rata),
            ];
        }

        $tugas = self::nilaiTugas($anak, $tahun, $semester);

        if ($tugas->isNotEmpty()) {
            $rata = round((float) $tugas->avg('nilai'), 2);

            return [
                'rata' => $rata,
                'label' => Akademik::formatNilai($rata),
                'predikat' => Akademik::predikat($rata),
            ];
        }

        return null;
    }

    /**
     * Ringkasan nilai per mata pelajaran pada periode tertentu.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function ringkasanMapel(Santri $anak, ?string $tahun = null, ?string $semester = null): Collection
    {
        $tahun ??= self::tahunAjaran();
        $semester ??= self::semesterAktif();

        $nilai = self::nilaiSantri($anak, $tahun, $semester);
        $sumber = $nilai->isNotEmpty() ? $nilai : self::nilaiTugas($anak, $tahun, $semester);

        return $sumber
            ->groupBy('mata_pelajaran_id')
            ->map(function (Collection $grup) {
                $rata = round((float) $grup->avg('nilai'), 2);
                $mapel = $grup->first()->mataPelajaran;

                return [
                    'mapel_id' => (int) $grup->first()->mata_pelajaran_id,
                    'mapel' => (string) ($mapel?->nama ?? 'Mata Pelajaran'),
                    'rata' => $rata,
                    'label' => Akademik::formatNilai($rata),
                    'predikat' => Akademik::predikat($rata),
                    'kkm' => (float) ($mapel?->kkm ?? 70),
                ];
            })
            ->sortBy('mapel')
            ->values();
    }

    /* -------------------------------------------------------- Kehadiran */

    /**
     * Persentase kehadiran anak dari seluruh baris absensinya.
     *
     * @return array{persen: float, hadir: int, total: int}|null
     */
    public static function kehadiran(Santri $anak): ?array
    {
        if (! self::tabelAda('absensi')) {
            return null;
        }

        $rekap = Absensi::query()
            ->where('santri_id', $anak->id)
            ->selectRaw('status_kehadiran, COUNT(*) as total')
            ->groupBy('status_kehadiran')
            ->pluck('total', 'status_kehadiran');

        $total = (int) $rekap->sum();

        if ($total <= 0) {
            return null;
        }

        $hadir = (int) ($rekap['hadir'] ?? 0);

        return [
            'persen' => round($hadir / $total * 100, 1),
            'hadir' => $hadir,
            'total' => $total,
        ];
    }

    /* ----------------------------------------------------------- Catatan */

    /** Catatan guru untuk anak, terbaru lebih dahulu. */
    public static function catatan(Santri $anak, ?int $batas = null): Collection
    {
        if (! CatatanGuru::siap()) {
            return collect();
        }

        $query = CatatanGuru::query()
            ->with('guru')
            ->where('santri_id', $anak->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        if ($batas) {
            $query->limit($batas);
        }

        return $query->get();
    }

    /* ---------------------------------------------------------- Prestasi */

    public static function prestasi(Santri $anak): Collection
    {
        if (! self::tabelAda('prestasi_santri') || ! self::kolomAda('prestasi_santri', 'santri_id')) {
            return collect();
        }

        return PrestasiSantri::query()
            ->where('santri_id', $anak->id)
            ->orderByDesc('tahun')
            ->orderByRaw('peringkat = 0, peringkat')
            ->orderByDesc('id')
            ->get();
    }

    /* ---------------------------------------------------------- Transkrip */

    /** Dokumen transkrip/rapor PDF yang sudah terbit. */
    public static function transkrip(Santri $anak): Collection
    {
        if (! DokumenNilai::siap()) {
            return collect();
        }

        return DokumenNilai::query()
            ->with('pengunggah')
            ->where('santri_id', $anak->id)
            ->where('status', 'published')
            ->orderByDesc('tahun_ajaran')
            ->orderByDesc('semester')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();
    }

    /* ------------------------------------------------------------ Jadwal */

    /** Jadwal kelas PDF anak untuk tahun ajaran aktif. */
    public static function jadwal(Santri $anak, ?string $tahun = null): Collection
    {
        if (! JadwalKelas::siap()) {
            return collect();
        }

        $tahun ??= self::tahunAjaran();
        $slug = \App\Support\Jenjang::normalisasi((string) $anak->jenjang_pendidikan);
        $kelas = trim((string) ($anak->kelas ?? ''));

        $query = JadwalKelas::query()->where('tahun_ajaran', $tahun);

        if ($slug) {
            $query->where('jenjang', $slug);
        } else {
            $query->where('jenjang', (string) $anak->jenjang_pendidikan);
        }

        if ($kelas !== '') {
            $query->where('kelas', $kelas);
        }

        return $query
            ->orderByRaw("CASE WHEN semester = 'ganjil' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->get();
    }

    /* ------------------------------------------------------------- Tugas */

    /**
     * Daftar tugas jenjang anak pada tahun ajaran aktif, dipisah mendatang
     * dan sudah lewat berdasarkan tenggat.
     *
     * @return array{mendatang: Collection<int, array<string, mixed>>, lewat: Collection<int, array<string, mixed>>}
     */
    public static function tugas(Santri $anak, ?string $tahun = null): array
    {
        $kosong = ['mendatang' => collect(), 'lewat' => collect()];

        if (! TugasAkademik::siap() || ! self::tabelAda('mata_pelajaran')) {
            return $kosong;
        }

        $tahun ??= self::tahunAjaran();
        $slug = \App\Support\Jenjang::normalisasi((string) $anak->jenjang_pendidikan);

        $daftar = TugasAkademik::query()
            ->with('mataPelajaran')
            ->where('tahun_ajaran', $tahun)
            ->when(
                $slug,
                fn ($query) => $query->where('jenjang', $slug),
                fn ($query) => $query->where('jenjang', (string) $anak->jenjang_pendidikan)
            )
            ->orderBy('id')
            ->get();

        if ($daftar->isEmpty()) {
            return $kosong;
        }

        $nilai = collect();

        if (NilaiTugasSantri::siap()) {
            $nilai = NilaiTugasSantri::query()
                ->where('santri_id', $anak->id)
                ->whereIn('tugas_id', $daftar->pluck('id'))
                ->get()
                ->keyBy('tugas_id');
        }

        $sekarang = now();

        $items = $daftar->map(function (TugasAkademik $tugas) use ($nilai, $sekarang) {
            $row = $nilai->get($tugas->id);
            $tenggat = $tugas->tenggat ?? null;

            if (! $tenggat instanceof CarbonInterface && filled($tenggat)) {
                try {
                    $tenggat = Carbon::parse((string) $tenggat);
                } catch (\Throwable $e) {
                    $tenggat = null;
                }
            }

            $lewat = $tenggat instanceof CarbonInterface && $tenggat->lt($sekarang);
            $sudahDinilai = $row !== null && $row->status === 'published' && $row->nilai !== null;

            return [
                'id' => (int) $tugas->id,
                'nama' => (string) $tugas->nama,
                'mapel' => (string) ($tugas->mataPelajaran?->nama ?? 'Mata Pelajaran'),
                'semester' => (string) $tugas->semester,
                'tenggat' => $tenggat instanceof CarbonInterface ? $tenggat : null,
                'lewat' => $lewat,
                'sudah_dinilai' => $sudahDinilai,
                'nilai' => $sudahDinilai ? (float) $row->nilai : null,
                'nilai_label' => $sudahDinilai ? Akademik::formatNilai($row->nilai) : null,
                'predikat' => $sudahDinilai ? Akademik::predikat($row->nilai) : null,
                'published_at' => $row?->published_at,
            ];
        });

        $mendatang = $items
            ->filter(fn (array $item) => ! $item['lewat'])
            ->sortBy(fn (array $item) => $item['tenggat'] ? $item['tenggat']->timestamp : PHP_INT_MAX)
            ->values();

        $lewat = $items
            ->filter(fn (array $item) => $item['lewat'])
            ->sortByDesc(fn (array $item) => $item['tenggat']->timestamp)
            ->values();

        return ['mendatang' => $mendatang, 'lewat' => $lewat];
    }

    /* -------------------------------------------------------- Pengumuman */

    /**
     * Pengumuman aktif untuk wali pada jenjang dan kelas anak.
     *
     * @return Collection<int, Pengumuman>
     */
    public static function pengumuman(Santri $anak): Collection
    {
        if (! self::tabelAda('pengumuman')) {
            return collect();
        }

        $query = Pengumuman::query()
            ->with('pembuat')
            ->untukPenerima('wali')
            ->untukJenjang($anak->jenjang_pendidikan);

        if (self::kolomAda('pengumuman', 'aktif')) {
            $query->where(function ($sub) {
                $sub->where('aktif', true)->orWhereNull('aktif');
            });
        }

        if (self::kolomAda('pengumuman', 'target_kelas')) {
            $kelas = trim((string) ($anak->kelas ?? ''));

            $query->where(function ($sub) use ($kelas) {
                $sub->whereNull('target_kelas')->orWhere('target_kelas', '');

                if ($kelas !== '') {
                    $sub->orWhere('target_kelas', $kelas)
                        ->orWhere('target_kelas', 'like', $kelas.',%')
                        ->orWhere('target_kelas', 'like', '%,'.$kelas)
                        ->orWhere('target_kelas', 'like', '%,'.$kelas.',%');
                }
            });
        }

        return $query
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();
    }

    /** True bila pengumuman ditujukan untuk jenjang/kelas anak tertentu. */
    public static function pengumumanBerlaku(Pengumuman $pengumuman, Santri $anak): bool
    {
        $slugAnak = \App\Support\Jenjang::normalisasi((string) $anak->jenjang_pendidikan);
        $slugTarget = $pengumuman->target_jenjang
            ? \App\Support\Jenjang::normalisasi((string) $pengumuman->target_jenjang)
            : null;

        if ($slugTarget !== null && $slugTarget !== $slugAnak) {
            return false;
        }

        $targetPenerima = $pengumuman->penerimaKode();

        if (! in_array('wali', $targetPenerima, true)) {
            return false;
        }

        if (self::kolomAda('pengumuman', 'aktif') && $pengumuman->aktif === false) {
            return false;
        }

        if (self::kolomAda('pengumuman', 'target_kelas')) {
            $targetKelas = trim((string) ($pengumuman->target_kelas ?? ''));

            if ($targetKelas !== '') {
                $kelasAnak = trim((string) ($anak->kelas ?? ''));
                $daftar = array_filter(array_map('trim', explode(',', $targetKelas)));

                if ($kelasAnak === '' || ! in_array($kelasAnak, $daftar, true)) {
                    return false;
                }
            }
        }

        return true;
    }

    /* ------------------------------------------------------------ Helper */

    private static function timestamp(mixed $waktu): int
    {
        $carbon = Wali::keCarbon($waktu);

        return $carbon ? $carbon->timestamp : 0;
    }
}
