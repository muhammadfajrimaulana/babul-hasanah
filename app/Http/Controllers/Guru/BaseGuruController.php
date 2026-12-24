<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\MataPelajaran;
use App\Models\Santri;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\Jenjang;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Dasar controller dashboard guru.
 *
 * Semua halaman guru fail-closed: akun harus ber-role guru, tertaut ke data
 * guru aktif, dan memiliki jenjang yang dikenali. Data hanya boleh diakses
 * untuk jenjang guru tersebut.
 */
abstract class BaseGuruController extends Controller
{
    protected function modul(Request $request, string $modul): void
    {
        abort_unless(
            Akses::bisa($request->user(), $modul),
            403,
            'Anda tidak memiliki akses ke modul ini.'
        );
    }

    /** Data guru aktif yang tertaut ke akun guru yang sedang login. */
    protected function guruAktif(Request $request): Guru
    {
        $user = $request->user();

        abort_unless(
            $user && Akses::normalisasi($user->role) === 'guru',
            403,
            'Halaman ini khusus akun guru.'
        );

        $guru = Akses::guruTerhubung($user);

        abort_unless(
            $guru && (bool) $guru->aktif,
            403,
            'Akun guru belum tertaut ke data guru aktif. Hubungi Superadmin.'
        );

        return $guru;
    }

    /** Slug jenjang guru; fail-closed bila belum diatur. */
    protected function jenjang(Request $request): string
    {
        $slug = Akses::jenjangSlug($request->user());

        abort_unless($slug, 403, 'Jenjang guru belum diatur. Hubungi Superadmin.');

        return $slug;
    }

    /** Data jenjang lengkap untuk tampilan. */
    protected function jenjangInfo(Request $request): ?array
    {
        return Jenjang::cari($this->jenjang($request));
    }

    protected function jadwalSiap(): bool
    {
        try {
            return Schema::hasTable('jadwal_pelajaran');
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function hariIni(): string
    {
        return JadwalPelajaran::HARI[now()->dayOfWeekIso - 1] ?? 'Senin';
    }

    /**
     * Mata pelajaran yang boleh dikelola guru:
     * - diampu langsung (mata_pelajaran.guru_id = guru), atau
     * - memiliki jadwal mengajar milik guru pada jenjang yang sama.
     */
    protected function mapelQuery(Request $request): Builder
    {
        $guru = $this->guruAktif($request);
        $user = $request->user();
        $nilaiJenjang = Akses::nilaiJenjangDb($user, MataPelajaran::class, 'jenjang')
            ?: ['__tidak_ada__'];

        $jadwalMapelIds = $this->jadwalSiap()
            ? JadwalPelajaran::query()
                ->where('guru_id', $guru->id)
                ->whereIn('jenjang', $nilaiJenjang)
                ->whereNotNull('mata_pelajaran_id')
                ->pluck('mata_pelajaran_id')
                ->filter()
                ->unique()
                ->values()
                ->all()
            : [];

        return MataPelajaran::query()
            ->whereIn('jenjang', $nilaiJenjang)
            ->where('aktif', true)
            ->where(function (Builder $q) use ($guru, $jadwalMapelIds) {
                $q->where('guru_id', $guru->id);

                if ($jadwalMapelIds !== []) {
                    $q->orWhereIn('id', $jadwalMapelIds);
                }
            })
            ->orderBy('nama');
    }

    /**
     * Kelas yang boleh dikelola guru:
     * kelas dari jadwal mengajar guru bila ada, selain itu kelas pada jenjangnya.
     *
     * @return Collection<int, string>
     */
    protected function kelasTersedia(Request $request): Collection
    {
        $guru = $this->guruAktif($request);
        $user = $request->user();
        $slug = $this->jenjang($request);

        $kelasJadwal = collect();

        if ($this->jadwalSiap()) {
            $nilaiJenjang = Akses::nilaiJenjangDb($user, JadwalPelajaran::class, 'jenjang')
                ?: ['__tidak_ada__'];

            $kelasJadwal = JadwalPelajaran::query()
                ->where('guru_id', $guru->id)
                ->whereIn('jenjang', $nilaiJenjang)
                ->whereNotNull('kelas')
                ->where('kelas', '!=', '')
                ->pluck('kelas')
                ->map(fn ($kelas) => trim((string) $kelas))
                ->filter()
                ->unique()
                ->values();
        }

        if ($kelasJadwal->isNotEmpty()) {
            return $kelasJadwal
                ->sort(fn ($a, $b) => strnatcasecmp($a, $b))
                ->values();
        }

        return Akademik::daftarKelas($user, $slug)
            ->map(fn ($kelas) => trim((string) $kelas))
            ->filter()
            ->unique()
            ->sort(fn ($a, $b) => strnatcasecmp($a, $b))
            ->values();
    }

    /**
     * Seluruh kelas pada jenjang guru untuk tahun ajaran tertentu.
     *
     * Menggabungkan master kelas, kelas santri, dan kelas yang sudah dipakai
     * pada jadwal milik guru. Dipakai form jadwal dan pengelolaan kelas.
     *
     * @return Collection<int, string>
     */
    protected function kelasJenjang(Request $request, ?string $tahun = null): Collection
    {
        $guru = $this->guruAktif($request);
        $user = $request->user();
        $slug = $this->jenjang($request);
        $tahun = $tahun ?: Akademik::tahunAjaranAktif();

        $peta = Akademik::petaKelas($user, [$slug], $tahun);
        $kelas = collect($peta[$slug] ?? []);

        if ($this->jadwalSiap()) {
            $nilaiJenjang = Akses::nilaiJenjangDb($user, JadwalPelajaran::class, 'jenjang')
                ?: ['__tidak_ada__'];

            $kelasJadwal = JadwalPelajaran::query()
                ->where('guru_id', $guru->id)
                ->whereIn('jenjang', $nilaiJenjang)
                ->where('tahun_ajaran', $tahun)
                ->whereNotNull('kelas')
                ->where('kelas', '!=', '')
                ->pluck('kelas');

            $kelas = $kelas->merge($kelasJadwal);
        }

        return $kelas
            ->map(fn ($nama) => trim((string) $nama))
            ->filter()
            ->unique()
            ->sort(fn ($a, $b) => strnatcasecmp($a, $b))
            ->values();
    }

    /**
     * Query alumni pada jenjang guru (fail-closed).
     */
    protected function alumniQuery(Request $request): Builder
    {
        $user = $request->user();
        $nilaiJenjang = Akses::nilaiJenjangDb($user, \App\Models\Alumni::class, 'jenjang')
            ?: ['__tidak_ada__'];

        return \App\Models\Alumni::query()->whereIn('jenjang', $nilaiJenjang);
    }

    /**
     * Query santri pada jenjang guru, dibatasi ke kelas yang boleh dikelola.
     * Fail-closed bila tidak ada kelas yang dapat diakses.
     */
    protected function santriUntukKelas(Request $request, string $kelas = ''): Builder
    {
        $query = Akademik::santriQuery($request->user(), $this->jenjang($request));
        $tersedia = $this->kelasTersedia($request);

        if ($tersedia->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        $kelas = trim($kelas);

        if ($kelas !== '') {
            $query->where('kelas', $kelas);
        } else {
            $query->whereIn('kelas', $tersedia->all());
        }

        return $query;
    }

    /** Pastikan kelas termasuk kewenangan guru. */
    protected function kelasTerotorisasi(Request $request, string $kelas): string
    {
        $kelas = trim($kelas);
        $tersedia = $this->kelasTersedia($request);

        abort_unless(
            $kelas !== '' && $tersedia->contains($kelas),
            403,
            'Kelas ini berada di luar kewenangan Anda.'
        );

        return $kelas;
    }

    /** Pastikan mata pelajaran termasuk kewenangan guru. */
    protected function mapelTerotorisasi(Request $request, int $mapelId): MataPelajaran
    {
        $mapel = $this->mapelQuery($request)->whereKey($mapelId)->first();

        abort_unless($mapel, 403, 'Mata pelajaran ini berada di luar kewenangan Anda.');

        return $mapel;
    }

    /** Pastikan santri berada pada jenjang guru. */
    protected function pastikanSantriJenjang(Request $request, Santri $santri): void
    {
        abort_unless(
            Akses::cocokJenjang($request->user(), $santri->jenjang_pendidikan),
            403,
            'Data santri ini berada di luar jenjang yang Anda tangani.'
        );
    }
}
