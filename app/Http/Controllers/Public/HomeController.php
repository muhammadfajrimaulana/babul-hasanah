<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Alumni;
use App\Models\Berita;
use App\Models\InfoHarian;
use App\Models\Konten;
use App\Models\PrestasiSantri;
use App\Models\Santri;
use App\Models\StrukturOrganisasi;
use App\Support\GambarPublik;
use App\Support\Jenjang;
use App\Support\KontenJenjang;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    /**
     * Label kategori dan durasi kartu jenjang di beranda untuk jenjang bawaan.
     * Jenjang tambahan memakai label umum agar otomatis ikut tampil.
     */
    private const KARTU_JENJANG = [
        'mdta' => ['kategori' => 'Diniyah Nonformal', 'durasi' => 'Program 4 tahun'],
        'pps-wustha' => ['kategori' => 'Ketarbiyahan', 'durasi' => 'Program 3 tahun'],
        'mts' => ['kategori' => 'Pendidikan Formal', 'durasi' => 'Program 3 tahun'],
        'ma' => ['kategori' => 'Pendidikan Formal', 'durasi' => 'Program 3 tahun'],
        'pdf-wustha' => ['kategori' => 'Diniyah Formal', 'durasi' => 'Program 3 tahun'],
        'pdf-ulya' => ['kategori' => 'Diniyah Formal', 'durasi' => 'Program 1 tahun'],
        'mahad-aly' => ['kategori' => 'Pendidikan Tinggi', 'durasi' => 'Program 1 tahun'],
    ];

    /**
     * Halaman beranda publik.
     *
     * Semua pengambilan data ada di sini agar Blade hanya bertugas menampilkan.
     * Guard Schema::hasTable dipertahankan supaya beranda tetap tampil sebelum
     * migrasi tabel pendukung dijalankan.
     */
    public function index()
    {
        // Nama tabel hasil migrasi adalah `beritas` (bukan `berita`).
        $beritaTerbaru = Schema::hasTable('beritas')
            ? Berita::published()->terbaru()->take(3)->get()
            : collect();

        $pengurus = StrukturOrganisasi::where('aktif', 1)
            ->where('kategori', 'bagan')
            ->orderBy('urutan')->orderBy('id')
            ->take(4)->get();

        // Info Harian: konten section "Kabar & jadwal pesantren hari ini",
        // dikelola lewat dashboard super admin (Pengelolaan > Info Harian).
        $infoHarian = collect();
        $jadwalHariIni = collect();

        if (Schema::hasTable('info_harian')) {
            $infoHarian = InfoHarian::info()->aktif()->berlaku()->sudahTerbit()
                ->orderByDesc('penting')->orderByDesc('tanggal')->orderByDesc('id')
                ->take(4)->get();

            $jadwalHariIni = InfoHarian::jadwal()->aktif()->berlaku()
                ->orderBy('jam')->orderBy('urutan')->orderBy('id')->get();
        }

        $teksInfo = $infoHarian->where('penting', true)->pluck('judul')->implode('   •   ');

        // Angka statistik dihitung langsung dari data admin.
        $jumlahSantri = Schema::hasTable('santri')
            ? Santri::count() : 0;
        $jumlahPrestasi = Schema::hasTable('prestasi_santri')
            ? PrestasiSantri::count() : 0;
        $jumlahBerita = Schema::hasTable('beritas')
            ? Berita::published()->count() : 0;
        $jumlahAlumni = Schema::hasTable('alumni')
            ? Alumni::count() : 0;

        // Urutan sama dengan halaman /prestasi: tahun terbaru, juara 1-3 dulu,
        // penghargaan di akhir.
        $prestasiTerbaru = PrestasiSantri::query()
            ->orderByDesc('tahun')
            ->orderByRaw('peringkat = 0, peringkat')
            ->orderByDesc('id')
            ->take(3)->get();

        // Galeri: slot besar diprioritaskan untuk album yang memuat video,
        // sisanya 2 album terbaru.
        $albumTerbaru = Album::with('media')
            ->orderByDesc('tanggal')->orderByDesc('id')->take(6)->get();
        $albumUtama = $albumTerbaru->first(
            fn ($a) => $a->media->where('tipe', '!=', 'foto')->isNotEmpty()
        ) ?? $albumTerbaru->first();
        $albumLain = $albumTerbaru->reject(
            fn ($a) => $albumUtama && $a->id === $albumUtama->id
        )->take(2);
        $galeriBeranda = $albumUtama ? collect([$albumUtama])->merge($albumLain) : collect();
        $gambarDefault = asset('assets/img/banner/banner.png');

        // Sampul yang ditampilkan selalu diambil dari kolom sampul album.
        // Foto/poster pertama hanya dipakai bila sampul belum diunggah.
        $galeriBeranda->each(function ($album) use ($gambarDefault) {
            $foto = $album->media->first(fn ($m) => $m->tipe === 'foto' && $m->path);
            $poster = $album->media->first(fn ($m) => ! empty($m->poster));

            $sampul = null;
            foreach ([$album->sampul, $foto?->path, $poster?->poster] as $path) {
                if ($url = GambarPublik::dariStorage($path)) {
                    $sampul = $url;
                    break;
                }
            }

            $album->sampul_url = $sampul ?? $gambarDefault;
        });

        // Testimoni alumni: section disembunyikan bila belum ada testimoni.
        $testimoniAlumni = collect();
        if (Schema::hasTable('alumni')) {
            $testimoniAlumni = Alumni::query()
                ->whereNotNull('testimoni')
                ->where('testimoni', '<>', '')
                ->orderByDesc('tahun_lulus')
                ->orderBy('nama')
                ->take(12)
                ->get();
        }

        // Fasilitas unggulan di beranda: empat kartu foto + keterangan.
        // Foto diambil dari key fasilitas_{n}_foto yang dikelola di /admin/konten.
        $fasilitasBeranda = Schema::hasTable('konten')
            ? collect(Konten::fasilitasCards())
                ->take(4)
                ->map(fn (array $f) => array_merge($f, [
                    'gambar' => GambarPublik::dariStorage($f['foto'] ?? null),
                ]))
            : collect();

        // Kartu jenjang di beranda mengikuti daftar resmi, sehingga jenjang
        // yang ditambah/dihapus dari Dashboard Jenjang langsung ikut berubah.
        $jenjangBeranda = [];

        // Hanya jenjang aktif dan bertanda tampil di beranda yang muncul.
        foreach (Jenjang::daftarBeranda() as $jenjang) {
            $p = KontenJenjang::untuk($jenjang['slug']);

            if ($p === null) {
                continue;
            }

            $kartu = self::KARTU_JENJANG[$jenjang['slug']] ?? [
                'kategori' => 'Jenjang Pendidikan',
                'durasi' => null,
            ];

            // Deskripsi kartu mengikuti isian Profil Jenjang (tagline atau
            // paragraf pertama deskripsi) bila sudah diubah admin.
            $ringkasan = KontenJenjang::ringkasanBeranda((string) $jenjang['slug']);

            $jenjangBeranda[] = [
                'slug' => (string) $jenjang['slug'],
                'kode' => (string) ($p['kode'] ?? $jenjang['kode']),
                'nama' => (string) ($p['nama'] ?? $jenjang['nama']),
                'kategori' => $kartu['kategori'],
                'deskripsi' => (string) ($ringkasan ?? (($jenjang['deskripsi'] ?? '') ?: ($p['tagline'] ?? ''))),
                'durasi' => $kartu['durasi'],
                'logo_url' => $p['logo_url'] ?? GambarPublik::dariStorage($jenjang['logo'] ?? null),
            ];
        }

        return view('pages.beranda', compact(
            'beritaTerbaru', 'pengurus', 'infoHarian', 'jadwalHariIni', 'teksInfo',
            'jumlahSantri', 'jumlahPrestasi', 'jumlahBerita', 'jumlahAlumni',
            'prestasiTerbaru', 'galeriBeranda', 'gambarDefault',
            'testimoniAlumni', 'fasilitasBeranda', 'jenjangBeranda'
        ));
    }
}
