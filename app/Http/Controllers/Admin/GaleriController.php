<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\AlbumMedia;
use App\Support\GambarPublik;
use Illuminate\Http\Request;

class GaleriController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->input('q', ''));

        $albums = Album::with('media')
            ->withCount([
                'media as foto_count' => fn ($q) => $q->where('tipe', 'foto'),
                'media as video_count' => fn ($q) => $q->where('tipe', '!=', 'foto'),
            ])
            ->when($cari !== '', fn ($q) => $q->where(function ($w) use ($cari) {
                $w->where('judul', 'like', "%{$cari}%")
                    ->orWhere('kategori', 'like', "%{$cari}%");
            }))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $statistik = [
            'album' => Album::count(),
            'foto' => AlbumMedia::query()->where('tipe', 'foto')->count(),
            'video' => AlbumMedia::query()->where('tipe', '!=', 'foto')->count(),
            // Hitung kategori baku, bukan teks bebas, supaya angka tidak membengkak.
            'kategori' => Album::query()->pluck('kategori')
                ->map(fn ($k) => Album::kategoriBaku($k))
                ->unique()
                ->count(),
        ];

        return view('dashboard.galeri.index', compact('albums', 'cari', 'statistik'));
    }

    public function create()
    {
        return view('dashboard.galeri.form', [
            'kategori' => Album::KATEGORI,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'judul' => 'required|string|max:150',
            'kategori' => 'required|string|max:60',
            'tanggal' => 'nullable|date',
            'deskripsi' => 'nullable|string|max:300',
            'sampul' => 'nullable|image|max:4096',
            'foto' => 'nullable|array',
            'foto.*' => 'image|max:4096',

            'media' => 'nullable|array',
            'media.*.tipe' => 'required|in:upload,link',
            'media.*.file' => 'nullable|required_if:media.*.tipe,upload|file|mimetypes:video/mp4,video/webm,video/quicktime|max:51200', // 50 MB
            'media.*.url' => 'nullable|required_if:media.*.tipe,link|url|max:500',
            'media.*.poster' => 'nullable|image|max:4096',
            'media.*.keterangan' => 'nullable|string|max:120',
        ], [
            'media.*.file.mimetypes' => 'File video harus berformat mp4, webm, atau mov.',
            'media.*.file.max' => 'Ukuran video maksimal 50 MB.',
            'media.*.url.url' => 'Link video harus diawali https://',
        ]);

        $album = Album::create([
            'judul' => $data['judul'],
            // Kiriman lama tetap diterima, tetapi selalu disimpan sebagai kategori baku.
            'kategori' => Album::kategoriBaku($data['kategori']),
            'tanggal' => $data['tanggal'] ?? null,
            'deskripsi' => $data['deskripsi'] ?? null,
            'sampul' => $request->file('sampul')?->store('galeri/sampul', 'public'),
        ]);

        $urutan = 0;

        foreach ($request->file('foto', []) as $file) {
            $album->media()->create([
                'tipe' => 'foto',
                'path' => $file->store('galeri/foto', 'public'),
                'urutan' => $urutan++,
            ]);
        }

        foreach ($request->input('media', []) as $i => $row) {
            $poster = $request->file("media.$i.poster")?->store('galeri/poster', 'public');

            if ($row['tipe'] === 'upload') {
                $album->media()->create([
                    'tipe' => 'video',
                    'path' => $request->file("media.$i.file")->store('galeri/video', 'public'),
                    'poster' => $poster,
                    'keterangan' => $row['keterangan'] ?? null,
                    'urutan' => $urutan++,
                ]);
            } else {
                $album->media()->create([
                    'tipe' => 'link',
                    'url' => $row['url'],
                    'poster' => $poster,
                    'keterangan' => $row['keterangan'] ?? null,
                    'urutan' => $urutan++,
                ]);
            }
        }

        return redirect()->route('admin.galeri.index')->with('success', 'Album berhasil disimpan.');
    }

    public function destroy(Album $galeri)
    {
        // Hapus hanya berkas yang memang berada di disk public. Path publik lama
        // (public/upload/...) sengaja dibiarkan agar data legacy tidak berubah.
        $files = $galeri->media->flatMap(fn ($m) => [$m->path, $m->poster])->push($galeri->sampul);
        $files->each(function ($path) {
            // Callback tidak boleh mengembalikan false: Collection::each() akan berhenti
            // lebih awal (mis. saat poster kosong) sehingga sampul tidak terhapus.
            GambarPublik::hapus($path);
        });

        $galeri->delete(); // baris album_media ikut terhapus (cascade)

        return redirect()->route('admin.galeri.index')->with('success', 'Album dihapus.');
    }
}
