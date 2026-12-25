<?php

namespace App\Support;

use App\Models\DokumenNilai;
use App\Models\NotifikasiWaliDibaca;
use App\Models\NilaiSantri;
use App\Models\NilaiTugasSantri;
use App\Models\CatatanGuru;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Notifikasi Portal Wali Santri.
 *
 * Notifikasi diturunkan secara dinamis dari data terbit milik anak-anak
 * wali (pengumuman, nilai, catatan guru, transkrip). Karena dihitung dari
 * tabel sumber, data yang baru terbit otomatis memicu notifikasi tanpa
 * tabel antrean terpisah. Status "sudah dibaca" disimpan per akun pada
 * tabel notifikasi_wali_dibaca.
 *
 * Lonceng beranda, tab Notifikasi bawah, dan halaman Notifikasi memakai
 * sumber yang sama (untukUser()).
 */
class NotifikasiWali
{
    private const BATAS_PER_SUMBER = 40;

    /**
     * Ambil notifikasi seorang wali (terbaru lebih dahulu).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function untukUser(?User $user): Collection
    {
        if (! $user) {
            return collect();
        }

        $kunciCache = 'wali_notifikasi_user_'.$user->id;

        if (request()->attributes->has($kunciCache)) {
            return request()->attributes->get($kunciCache);
        }

        try {
            $daftar = self::kumpulkan($user);
        } catch (\Throwable $e) {
            report($e);
            $daftar = collect();
        }

        request()->attributes->set($kunciCache, $daftar);

        return $daftar;
    }

    /**
     * Ringkasan untuk badge lonceng/tab.
     *
     * @return array{daftar: Collection<int, array<string, mixed>>, belum_dibaca: int}
     */
    public static function ringkasan(?User $user): array
    {
        $daftar = self::untukUser($user);

        return [
            'daftar' => $daftar,
            'belum_dibaca' => $daftar->where('baru', true)->count(),
        ];
    }

    /** Kunci-kunci notifikasi yang sudah dibaca oleh wali. */
    public static function kunciDibaca(User $user): array
    {
        try {
            if (NotifikasiWaliDibaca::siap()) {
                return NotifikasiWaliDibaca::query()
                    ->where('user_id', $user->id)
                    ->whereNotNull('dibaca_pada')
                    ->pluck('kunci')
                    ->all();
            }
        } catch (\Throwable $e) {
            // Abaikan dan pakai cadangan session.
        }

        return array_values((array) session('notifikasi_wali_dibaca', []));
    }

    /** Tandai satu notifikasi sudah dibaca. */
    public static function tandaiDibaca(User $user, string $kunci): void
    {
        if (! self::kunciValid($kunci)) {
            return;
        }

        try {
            if (NotifikasiWaliDibaca::siap()) {
                NotifikasiWaliDibaca::query()->updateOrCreate(
                    ['user_id' => $user->id, 'kunci' => $kunci],
                    ['dibaca_pada' => now()]
                );

                return;
            }
        } catch (\Throwable $e) {
            // Lanjut ke cadangan session.
        }

        $daftar = array_values(array_unique(array_merge(
            (array) session('notifikasi_wali_dibaca', []),
            [$kunci]
        )));

        session(['notifikasi_wali_dibaca' => $daftar]);
    }

    /** Tandai semua notifikasi user saat ini sudah dibaca. */
    public static function tandaiSemuaDibaca(User $user): void
    {
        $daftar = self::untukUser($user);

        if ($daftar->isEmpty()) {
            return;
        }

        $kunci = $daftar->pluck('kunci')->all();

        try {
            if (NotifikasiWaliDibaca::siap()) {
                $sekarang = now();

                foreach ($kunci as $item) {
                    NotifikasiWaliDibaca::query()->updateOrCreate(
                        ['user_id' => $user->id, 'kunci' => $item],
                        ['dibaca_pada' => $sekarang]
                    );
                }

                return;
            }
        } catch (\Throwable $e) {
            // Lanjut ke cadangan session.
        }

        $lama = (array) session('notifikasi_wali_dibaca', []);
        session(['notifikasi_wali_dibaca' => array_values(array_unique(array_merge($lama, $kunci)))]);
    }

    public static function kunciValid(string $kunci): bool
    {
        return preg_match('/^(pengumuman|nilai_tugas|nilai_santri|catatan|transkrip):\d+$/', $kunci) === 1;
    }

    /** Token URL-aman untuk kunci notifikasi. */
    public static function token(string $kunci): string
    {
        return rtrim(strtr(base64_encode($kunci), '+/', '-_'), '=');
    }

    /** Kembalikan kunci dari token URL. */
    public static function kunciDariToken(string $token): ?string
    {
        $sisa = strlen($token) % 4;

        if ($sisa > 0) {
            $token .= str_repeat('=', 4 - $sisa);
        }

        $kunci = base64_decode(strtr($token, '-_', '+/'), true);

        if (! is_string($kunci) || ! self::kunciValid($kunci)) {
            return null;
        }

        return $kunci;
    }

    /**
     * Kumpulkan notifikasi dari seluruh anak milik wali.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private static function kumpulkan(User $user): Collection
    {
        $anakList = $user->anakQuery()->orderBy('nama_lengkap')->get();

        if ($anakList->isEmpty()) {
            return collect();
        }

        $sudahDibaca = array_flip(self::kunciDibaca($user));
        $items = collect();
        $terpakai = [];

        foreach ($anakList as $anak) {
            $namaAnak = (string) $anak->nama_lengkap;

            // Pengumuman baru.
            $pengumuman = DataWali::pengumuman($anak)->take(self::BATAS_PER_SUMBER);

            foreach ($pengumuman as $row) {
                $kunci = 'pengumuman:'.$row->id;

                if (isset($terpakai[$kunci])) {
                    continue;
                }

                $terpakai[$kunci] = true;
                $items->push(self::item(
                    $kunci,
                    'pengumuman',
                    'Pengumuman Baru',
                    (string) $row->judul,
                    $row->tanggal ?? $row->created_at,
                    'fa-bullhorn',
                    'bg-sky-50 text-sky-600',
                    route('wali.pengumuman.show', ['pengumuman' => $row->id]),
                    $anak,
                    $sudahDibaca
                ));
            }

            // Nilai baru terbit (rincian tugas + kategori lain).
            $nilai = DataWali::daftarNilai($anak, null, null, null, true, self::BATAS_PER_SUMBER)
                ->take(self::BATAS_PER_SUMBER);

            foreach ($nilai as $row) {
                $kunci = $row['kunci'];

                if (isset($terpakai[$kunci])) {
                    continue;
                }

                $terpakai[$kunci] = true;

                $items->push(self::item(
                    $kunci,
                    'nilai',
                    'Nilai Baru Terbit',
                    $row['mapel'].' — '.$row['nama'].' ('.$row['nilai_label'].' / '.$row['predikat'].')',
                    $row['tanggal'],
                    'fa-chart-column',
                    'bg-violet-50 text-violet-600',
                    route('wali.nilai.index'),
                    $anak,
                    $sudahDibaca
                ));
            }

            // Catatan guru baru.
            $catatan = DataWali::catatan($anak, self::BATAS_PER_SUMBER);

            foreach ($catatan as $row) {
                $kunci = 'catatan:'.$row->id;

                if (isset($terpakai[$kunci])) {
                    continue;
                }

                $terpakai[$kunci] = true;

                $items->push(self::item(
                    $kunci,
                    'catatan',
                    'Catatan Guru Baru',
                    ($row->guru?->nama ? $row->guru->nama.' • ' : '').\Illuminate\Support\Str::limit((string) $row->isi, 120),
                    $row->tanggal ?? $row->created_at,
                    'fa-comment-dots',
                    'bg-emerald-50 text-emerald-600',
                    route('wali.catatan.index'),
                    $anak,
                    $sudahDibaca
                ));
            }

            // Transkrip baru terbit.
            $transkrip = DataWali::transkrip($anak)->take(self::BATAS_PER_SUMBER);

            foreach ($transkrip as $row) {
                $kunci = 'transkrip:'.$row->id;

                if (isset($terpakai[$kunci])) {
                    continue;
                }

                $terpakai[$kunci] = true;

                $items->push(self::item(
                    $kunci,
                    'transkrip',
                    'Transkrip Nilai Terbit',
                    'Transkrip '.Akademik::labelSemester((string) $row->semester).' tahun ajaran '.$row->tahun_ajaran.' telah terbit.',
                    $row->published_at ?? $row->created_at,
                    'fa-file-pdf',
                    'bg-amber-50 text-amber-600',
                    route('wali.transkrip.index'),
                    $anak,
                    $sudahDibaca
                ));
            }
        }

        return $items
            ->sortByDesc(fn (array $item) => $item['_ts'])
            ->values();
    }

    /** Susun satu baris notifikasi. */
    private static function item(
        string $kunci,
        string $jenis,
        string $judul,
        string $isi,
        mixed $waktu,
        string $ikon,
        string $warna,
        string $url,
        Santri $anak,
        array $sudahDibaca
    ): array {
        $carbon = Wali::keCarbon($waktu);

        return [
            'kunci' => $kunci,
            'token' => self::token($kunci),
            'jenis' => $jenis,
            'judul' => $judul,
            'isi' => $isi,
            'waktu' => $carbon,
            'waktu_relatif' => Wali::waktuRelatif($carbon),
            'ikon' => $ikon,
            'warna' => $warna,
            'url' => $url,
            'anak_id' => (int) $anak->id,
            'anak_nama' => (string) $anak->nama_lengkap,
            'baru' => ! isset($sudahDibaca[$kunci]),
            '_ts' => $carbon ? $carbon->timestamp : 0,
        ];
    }

    /**
     * Santri terkait sebuah kunci notifikasi (untuk memilih anak aktif).
     */
    public static function santriTerkait(string $kunci): ?int
    {
        $bagian = explode(':', $kunci, 2);

        if (count($bagian) !== 2 || ! ctype_digit($bagian[1])) {
            return null;
        }

        [$jenis, $id] = [$bagian[0], (int) $bagian[1]];

        try {
            $santriId = match ($jenis) {
                'nilai_tugas' => NilaiTugasSantri::siap() ? NilaiTugasSantri::query()->whereKey($id)->value('santri_id') : null,
                'nilai_santri' => NilaiSantri::query()->whereKey($id)->value('santri_id'),
                'catatan' => CatatanGuru::siap() ? CatatanGuru::query()->whereKey($id)->value('santri_id') : null,
                'transkrip' => DokumenNilai::siap() ? DokumenNilai::query()->whereKey($id)->value('santri_id') : null,
                default => null,
            };

            return $santriId !== null ? (int) $santriId : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
