<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use Illuminate\Http\Request;

class BeritaController extends Controller
{
    public function index(Request $request)
    {
        $perKategori = Berita::published()
            ->selectRaw('kategori, count(*) as total')
            ->groupBy('kategori')
            ->orderByDesc('total')
            ->pluck('total', 'kategori');

        // Kategori baku + kategori lama yang sudah dipakai, agar dropdown
        // menampilkan semua pilihan tanpa menyembunyikan data lama.
        $kategoriPilihan = collect(Berita::KATEGORI)
            ->merge($perKategori->keys())
            ->filter(fn ($k) => filled($k))
            ->unique()
            ->values();

        // Filter kategori opsional (?kategori=Kegiatan) — hanya nilai yang dikenal.
        $kategori = trim((string) $request->query('kategori', ''));
        if ($kategori === '' || ! $kategoriPilihan->contains($kategori)) {
            $kategori = null;
        }

        $cari = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $cariFilter = fn ($q) => $q->where(function ($w) use ($cari) {
            $w->where('judul', 'like', "%{$cari}%")
                ->orWhere('ringkasan', 'like', "%{$cari}%");
        });

        $query = Berita::published()
            ->terbaru()
            ->when($kategori, fn ($q, $k) => $q->where('kategori', $k))
            ->when($cari !== '', $cariFilter);

        // Berita terbaru selalu jadi headline di kolom utama.
        $headline = (clone $query)->first();

        $sub = (clone $query)
            ->when($headline, fn ($q) => $q->where('id', '!=', $headline->id))
            ->take(2)
            ->get();

        $sudahTampil = $sub->pluck('id')->push($headline?->id)->filter()->all();

        $populer = Berita::published()
            ->when($kategori, fn ($q, $k) => $q->where('kategori', $k))
            ->when($cari !== '', $cariFilter)
            ->whereNotIn('id', $sudahTampil)
            ->orderByDesc('views')
            ->terbaru()
            ->take(4)
            ->get();

        $indeks = (clone $query)
            ->whereNotIn('id', $sudahTampil)
            ->paginate(6)
            ->withQueryString();

        $totalBerita = Berita::published()->count();

        return view('pages.berita', compact(
            'headline', 'sub', 'populer', 'indeks',
            'kategori', 'cari', 'perKategori', 'kategoriPilihan', 'totalBerita'
        ));
    }

    public function show(Berita $berita)
    {
        abort_unless(
            $berita->status === 'published' &&
            ($berita->published_at === null || $berita->published_at <= now()),
            404
        );

        $berita->increment('views');

        $terkait = Berita::published()
            ->where('id', '!=', $berita->id)
            ->terbaru()
            ->take(3)
            ->get();

        return view('pages.berita-detail', compact('berita', 'terkait'));
    }
}
