<?php

namespace App\Support;

use App\Models\NilaiSantri;
use App\Models\RaporSantri;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rekap rapor: rata-rata & peringkat dihitung dari nilai yang sudah
 * diterbitkan. Catatan admin jenjang dan status rapor tidak ikut ditimpa
 * saat perhitungan dijalankan ulang.
 */
class Rapor
{
    public static function siap(): bool
    {
        try {
            return Schema::hasTable('nilai_santri') && Schema::hasTable('rapor_santri');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Rekap satu periode per santri: rata-rata dari rata-rata tiap mapel,
     * lalu peringkat di dalam jenjang + kelas.
     *
     * @return Collection<int, array{jenjang:string,kelas:string,rata:float,peringkat:int|null,jumlah:int}>
     */
    public static function rekap(
        string $tahun,
        string $semester,
        ?string $jenjang = null,
        ?string $kelas = null
    ): Collection {
        $slug = $jenjang ? Jenjang::normalisasi($jenjang) : null;
        $filterKelas = $kelas !== null ? trim($kelas) : '';

        $nilai = NilaiSantri::query()
            ->where('status', 'published')
            ->where('tahun_ajaran', $tahun)
            ->where('semester', $semester)
            ->get(['santri_id', 'jenjang', 'kelas', 'mata_pelajaran_id', 'nilai'])
            ->map(function ($baris) {
                // Jenjang bisa tersimpan sebagai slug (input massal) atau nama
                // lengkap (input per santri). Samakan dulu agar peringkat tidak
                // terpecah menjadi dua kelompok.
                $baris->jenjang = Jenjang::normalisasi($baris->jenjang) ?: (string) $baris->jenjang;

                return $baris;
            })
            ->when($slug, fn (Collection $baris) => $baris->filter(fn ($b) => $b->jenjang === $slug))
            ->when($filterKelas !== '', fn (Collection $baris) => $baris->filter(
                fn ($b) => trim((string) $b->kelas) === $filterKelas
            ));

        $rekap = $nilai->groupBy('santri_id')->map(function (Collection $grup) {
            $rataMapel = $grup->groupBy('mata_pelajaran_id')
                ->map(fn ($g) => round((float) $g->avg('nilai'), 2));

            return [
                'jenjang' => (string) $grup->first()->jenjang,
                'kelas' => (string) $grup->first()->kelas,
                'rata' => round((float) $rataMapel->avg(), 2),
                'peringkat' => null,
                'jumlah' => 0,
            ];
        });

        // Peringkat dihitung per jenjang + kelas. Nilai sama mendapat peringkat sama.
        $rekap->groupBy(fn ($data) => $data['jenjang'].'|'.$data['kelas'])
            ->each(function (Collection $grup) use ($rekap) {
                $jumlah = $grup->count();
                $peringkat = 0;
                $posisi = 0;
                $sebelumnya = null;

                $grup->sortByDesc('rata')->each(function ($data, $santriId) use (
                    $rekap, $jumlah, &$peringkat, &$posisi, &$sebelumnya
                ) {
                    $posisi++;

                    if ($sebelumnya === null || abs(((float) $data['rata']) - $sebelumnya) > 0.001) {
                        $peringkat = $posisi;
                    }

                    $sebelumnya = (float) $data['rata'];

                    $baris = $rekap->get($santriId);
                    $baris['peringkat'] = $peringkat;
                    $baris['jumlah'] = $jumlah;
                    $rekap->put($santriId, $baris);
                });
            });

        return $rekap;
    }

    /**
     * Hitung ulang rata-rata & peringkat dari nilai yang sudah published.
     * Tidak menimpa catatan admin dan tidak mengubah status rapor.
     *
     * @return array{dibuat:int,diperbarui:int,dilewati:int}
     */
    public static function hitungUlang(
        string $tahun,
        string $semester,
        ?User $operator = null,
        ?string $jenjang = null,
        ?string $kelas = null
    ): array {
        if (! self::siap()) {
            return ['dibuat' => 0, 'diperbarui' => 0, 'dilewati' => 0];
        }

        return self::simpan(self::rekap($tahun, $semester, $jenjang, $kelas), $tahun, $semester, $operator);
    }

    /**
     * Sinkron setelah nilai diterbitkan: rekap dihitung ulang lalu ikut
     * diterbitkan karena isinya berasal dari nilai yang sudah terbit, sehingga
     * portal wali langsung menampilkan rekap tanpa aksi tambahan.
     *
     * @return array{dibuat:int,diperbarui:int,dilewati:int,diterbitkan:int}
     */
    public static function terbitkanRekap(
        string $tahun,
        string $semester,
        ?User $operator = null,
        ?string $jenjang = null,
        ?string $kelas = null
    ): array {
        if (! self::siap()) {
            return ['dibuat' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'diterbitkan' => 0];
        }

        $hasil = self::hitungUlang($tahun, $semester, $operator, $jenjang, $kelas);

        $varianJenjang = self::varianJenjang($jenjang);
        $filterKelas = $kelas !== null ? trim($kelas) : '';

        $hasil['diterbitkan'] = RaporSantri::query()
            ->where('tahun_ajaran', $tahun)
            ->where('semester', $semester)
            ->where('status', 'draft')
            ->whereNotNull('rata_rata')
            ->when($varianJenjang !== [], fn ($q) => $q->whereIn('jenjang', $varianJenjang))
            ->when($filterKelas !== '', fn ($q) => $q->where('kelas', $filterKelas))
            ->update([
                'status' => 'published',
                'published_at' => now(),
                'diterbitkan_oleh' => $operator?->id,
                'diperbarui_oleh' => $operator?->id,
                'updated_at' => now(),
            ]);

        return $hasil;
    }

    /**
     * Sinkron setelah nilai kembali menjadi draft atau dihapus: baris rekap
     * yang santrinya tidak lagi punya nilai terbit diturunkan ke draft agar
     * angka lama tidak tertinggal di portal wali.
     *
     * @return array{dibuat:int,diperbarui:int,dilewati:int,diturunkan:int}
     */
    public static function tarikRekap(
        string $tahun,
        string $semester,
        ?User $operator = null,
        ?string $jenjang = null,
        ?string $kelas = null
    ): array {
        if (! self::siap()) {
            return ['dibuat' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'diturunkan' => 0];
        }

        $rekap = self::rekap($tahun, $semester, $jenjang, $kelas);
        $hasil = self::simpan($rekap, $tahun, $semester, $operator);

        $varianJenjang = self::varianJenjang($jenjang);
        $filterKelas = $kelas !== null ? trim($kelas) : '';

        $ditarik = RaporSantri::query()
            ->where('tahun_ajaran', $tahun)
            ->where('semester', $semester)
            ->where('status', 'published')
            ->whereNotNull('rata_rata')
            ->when($varianJenjang !== [], fn ($q) => $q->whereIn('jenjang', $varianJenjang))
            ->when($filterKelas !== '', fn ($q) => $q->where('kelas', $filterKelas))
            ->get()
            ->reject(fn ($baris) => $rekap->has($baris->santri_id));

        foreach ($ditarik as $baris) {
            $baris->update([
                'status' => 'draft',
                'published_at' => null,
                'diterbitkan_oleh' => null,
                'rata_rata' => null,
                'peringkat' => null,
                'jumlah_santri' => null,
                'diperbarui_oleh' => $operator?->id,
            ]);
        }

        $hasil['diturunkan'] = $ditarik->count();

        return $hasil;
    }

    /**
     * Semua bentuk penyimpanan jenjang yang mungkin ada di baris rapor
     * (slug, nama resmi, atau teks asli) agar filter tetap cocok.
     *
     * @return array<int, string>
     */
    private static function varianJenjang(?string $jenjang): array
    {
        if (! $jenjang) {
            return [];
        }

        $slug = Jenjang::normalisasi($jenjang);

        return array_values(array_unique(array_filter([
            $slug,
            $slug ? Jenjang::label($slug) : null,
            $jenjang,
        ])));
    }

    /**
     * Simpan hasil rekap: buat baris baru berstatus draft, atau perbarui
     * baris yang sudah ada tanpa mengubah status dan catatan admin.
     *
     * @param  Collection<int, array{jenjang:string,kelas:string,rata:float,peringkat:int|null,jumlah:int}>  $rekap
     * @return array{dibuat:int,diperbarui:int,dilewati:int}
     */
    private static function simpan(Collection $rekap, string $tahun, string $semester, ?User $operator): array
    {
        $hasil = ['dibuat' => 0, 'diperbarui' => 0, 'dilewati' => 0];

        foreach ($rekap as $santriId => $data) {
            try {
                DB::transaction(function () use ($santriId, $data, $tahun, $semester, $operator, &$hasil) {
                    $row = RaporSantri::firstOrNew([
                        'santri_id' => $santriId,
                        'tahun_ajaran' => $tahun,
                        'semester' => $semester,
                    ]);

                    $baru = ! $row->exists;

                    $row->fill([
                        'jenjang' => $data['jenjang'],
                        'kelas' => $data['kelas'],
                        'rata_rata' => $data['rata'],
                        'peringkat' => $data['peringkat'],
                        'jumlah_santri' => $data['jumlah'],
                        'diperbarui_oleh' => $operator?->id,
                    ]);

                    if ($baru) {
                        $row->created_by = $operator?->id;
                        $row->status = 'draft';
                    }

                    $row->save();

                    $hasil[$baru ? 'dibuat' : 'diperbarui']++;
                });
            } catch (\Throwable $e) {
                $hasil['dilewati']++;
            }
        }

        return $hasil;
    }

    public static function untukPortal(Santri $anak, string $tahun, string $semester): ?RaporSantri
    {
        if (! self::siap()) {
            return null;
        }

        return RaporSantri::query()
            ->where('santri_id', $anak->id)
            ->where('tahun_ajaran', $tahun)
            ->where('semester', $semester)
            ->published()
            ->first();
    }
}
