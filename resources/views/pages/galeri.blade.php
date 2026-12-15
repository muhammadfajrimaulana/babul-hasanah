@extends('layouts.app')

@section('title', 'Galeri Pondok Pesantren Babul Hasanah')

@section('content')

@php
    /*
     * DATA ALBUM
     * Jika controller mengirim variabel $galeri, data itu yang dipakai.
     *
     * Format satu album:
     * [
     *   'judul' => '...', 'kategori' => '...', 'tanggal' => '2026-06-20' (opsional),
     *   'deskripsi' => '...' (opsional), 'sampul' => URL (opsional, default item pertama yang punya gambar),
     *   'foto' => [ ...item media... ],
     * ]
     *
     * Format satu item media (boleh dicampur dalam satu album):
     *   - Foto          : URL                                   atau ['gambar' => URL, 'keterangan' => '...']
     *   - Video upload  : ['tipe' => 'video', 'url' => URL file .mp4/.webm, 'poster' => URL (opsional), 'keterangan' => '...']
     *   - Link medsos   : ['url' => 'https://youtube.com/...' | 'https://tiktok.com/@x/video/123' | 'https://instagram.com/reel/abc',
     *                      'poster' => URL (opsional), 'keterangan' => '...']
     *     (platform dideteksi otomatis dari URL)
     */
    $img = asset(\App\Support\GambarPublik::FALLBACK_BANNER);

    $album = $galeri ?? [
        [
            'judul' => 'Wisuda Tahfidz & Haflah Akhirussanah', 'kategori' => 'Wisuda & Haflah', 'tanggal' => '2026-06-20',
            'deskripsi' => 'Momen haru dan bahagia pelepasan santri angkatan kelima bersama keluarga dan para asatidz.',
            'foto' => [
                $img,
                ['gambar' => $img, 'keterangan' => 'Penyerahan piagam oleh pengasuh'],
                ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'keterangan' => 'Cuplikan prosesi wisuda'],
                $img,
                ['gambar' => $img, 'keterangan' => 'Foto bersama wisudawan'],
            ],
        ],
        [
            'judul' => 'Kajian Kitab Kuning Bersama Asatidz', 'kategori' => 'Kajian Kitab', 'tanggal' => '2026-08-12',
            'deskripsi' => 'Suasana bandongan dan sorogan santri di aula utama pondok pesantren.',
            'foto' => [$img, $img, $img, $img],
        ],
        [
            'judul' => 'Lomba Muhadharah 3 Bahasa', 'kategori' => 'Kegiatan Santri', 'tanggal' => '2026-08-20',
            'deskripsi' => 'Melatih mental dan retorika dakwah santri tingkat MA dalam bahasa Arab, Inggris, dan Indonesia.',
            'foto' => [
                $img,
                ['gambar' => $img, 'keterangan' => 'Penampilan juara pertama'],
                ['url' => 'https://www.instagram.com/reel/ABCdef12345/', 'keterangan' => 'Reels dari akun resmi pondok'],
                ['url' => 'https://www.tiktok.com/@babulhasanah/video/7300000000000000000', 'keterangan' => 'Video TikTok lomba'],
            ],
        ],
        [
            'judul' => 'Gedung Asrama Putra Tahap II', 'kategori' => 'Fasilitas Asrama', 'tanggal' => '2026-07-05',
            'deskripsi' => 'Asrama yang bersih, nyaman, dan kondusif untuk belajar.',
            'foto' => [$img, $img, $img],
        ],
        [
            'judul' => 'Penampilan Tim Hadroh', 'kategori' => 'Kegiatan Santri', 'tanggal' => '2026-08-20',
            'deskripsi' => 'Penyaluran bakat seni Islami santri pada acara Desa Manggis.',
            'foto' => [$img, $img, $img, $img],
        ],
        [
            'judul' => 'Setoran Hafalan Al-Qur’an', 'kategori' => 'Kajian Kitab', 'tanggal' => '2026-05-14',
            'deskripsi' => 'Program pembinaan hafalan intensif harian.',
            'foto' => [$img],
        ],
        [
            'judul' => 'Gotong Royong Bersama Santri', 'kategori' => 'Kegiatan Santri', 'tanggal' => '2026-04-02',
            'deskripsi' => 'Menumbuhkan kebersamaan dan kepedulian terhadap lingkungan pesantren.',
            'foto' => [$img, $img, $img],
        ],
    ];

    /* Deteksi platform dari URL dan hasilkan URL embed */
    $deteksi = function (string $u) {
        $u = trim($u);
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/|live/))([\w-]{11})~i', $u, $m)) {
            return ['tipe' => 'youtube', 'src' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0', 'thumb' => 'https://img.youtube.com/vi/' . $m[1] . '/hqdefault.jpg'];
        }
        if (preg_match('~tiktok\.com/.*?/video/(\d+)~i', $u, $m)) {
            return ['tipe' => 'tiktok', 'src' => 'https://www.tiktok.com/embed/v2/' . $m[1], 'thumb' => ''];
        }
        if (preg_match('~instagram\.com/(p|reel|reels|tv)/([\w-]+)~i', $u, $m)) {
            return ['tipe' => 'instagram', 'src' => 'https://www.instagram.com/' . ($m[1] === 'reels' ? 'reel' : $m[1]) . '/' . $m[2] . '/embed', 'thumb' => ''];
        }
        if (preg_match('~\.(mp4|webm|ogg|mov)(\?.*)?$~i', $u)) {
            return ['tipe' => 'video', 'src' => $u, 'thumb' => ''];
        }
        return ['tipe' => 'link', 'src' => '', 'thumb' => ''];
    };

    /* Samakan semua jenis item media ke satu bentuk */
    $norm = function ($f) use ($deteksi) {
        if (! is_array($f)) {
            return ['tipe' => 'foto', 'gambar' => $f, 'src' => $f, 'asli' => $f, 'keterangan' => ''];
        }
        $ket = $f['keterangan'] ?? '';
        if (! empty($f['gambar']) && empty($f['url'])) {
            return ['tipe' => 'foto', 'gambar' => $f['gambar'], 'src' => $f['gambar'], 'asli' => $f['gambar'], 'keterangan' => $ket];
        }
        $url = (string) ($f['url'] ?? '');
        $d = ($f['tipe'] ?? '') === 'video'
            ? ['tipe' => 'video', 'src' => $url, 'thumb' => '']
            : $deteksi($url);

        return [
            'tipe'       => $d['tipe'],
            'gambar'     => $f['poster'] ?? $d['thumb'],
            'src'        => $d['src'],
            'asli'       => $url,
            'keterangan' => $ket,
        ];
    };

    $albums = collect($album)->map(function ($a) use ($img, $norm) {
        $items = collect($a['foto'] ?? [])->map($norm)->filter(fn ($x) => $x['src'] || $x['tipe'] === 'link')->values();

        // Sampul album: gambar sampul → foto/poster pertama → bingkai video unggahan → banner bawaan.
        $sampul = $a['sampul'] ?? null;
        $sampulTipe = 'foto';

        if (! $sampul) {
            $berGambar = $items->first(fn ($x) => ! empty($x['gambar']));

            if ($berGambar) {
                $sampul = $berGambar['gambar'];
            } else {
                $video = $items->first(fn ($x) => $x['tipe'] === 'video');

                if ($video) {
                    $sampul = $video['src'];
                    $sampulTipe = 'video';
                } else {
                    $sampul = $img;
                }
            }
        }

        return [
            'judul'       => $a['judul'],
            // Data contoh / data lama ikut dipetakan ke kategori baku.
            'kategori'    => \App\Models\Album::kategoriBaku($a['kategori'] ?? null),
            'tanggal'     => ! empty($a['tanggal']) ? \Illuminate\Support\Carbon::parse($a['tanggal'])->locale('id')->translatedFormat('d F Y') : '',
            'deskripsi'   => $a['deskripsi'] ?? '',
            'sampul'      => $sampul,
            'sampul_tipe' => $sampulTipe,
            'jml_foto'    => $items->where('tipe', 'foto')->count(),
            'jml_video'   => $items->where('tipe', '!=', 'foto')->count(),
            'foto'        => $items->all(),
        ];
    })->filter(fn ($a) => count($a['foto']) > 0)->values()->all();

    // Ringkasan untuk hero & header galeri
    $totalAlbum    = count($albums);
    $totalFoto     = collect($albums)->sum('jml_foto');
    $totalVideo    = collect($albums)->sum('jml_video');

    // Dropdown kategori menampilkan seluruh kategori baku, termasuk yang belum dipakai.
    $jumlahKategori = collect($albums)->countBy('kategori');
    $kategoriPilihan = collect(\App\Models\Album::KATEGORI);
    $totalKategori = $kategoriPilihan->count();
@endphp

<style>
    /* ===== Hero: container, font, dan judul mengikuti acuan halaman profil ===== */
    /* .site-container di layout adalah 1180/92%; di sini disamakan ke 1200/90% seperti halaman lain. */
    .gl-hero .site-container, .gl-body .site-container { width: min(1200px, 90%); }
    .gl-hero, .gl-body { font-family: 'Poppins', system-ui, -apple-system, sans-serif; font-size: 15px; line-height: 1.6; }
    .gl-hero {
        position: relative; overflow: hidden; padding: 38px 0 58px; color: #fff;
        background: linear-gradient(135deg, var(--green) 0%, var(--green-2) 68%, #2a6a4d 100%);
    }
    .gl-hero::before {
        content: ""; position: absolute; inset: 0; opacity: .55;
        background-image: radial-gradient(rgba(255, 255, 255, .12) 1px, transparent 1px); background-size: 22px 22px;
        -webkit-mask-image: radial-gradient(ellipse at center, #000, transparent 78%); mask-image: radial-gradient(ellipse at center, #000, transparent 78%);
    }
    .gl-hero::after {
        content: "\f03e"; font-family: "Font Awesome 6 Free"; font-weight: 900; position: absolute;
        right: 2%; top: 50%; transform: translateY(-50%); pointer-events: none;
        font-size: clamp(120px, 18vw, 230px); color: rgba(255, 255, 255, .06);
    }
    .gl-hero .site-container { position: relative; z-index: 1; }
    .gl-eyebrow {
        display: inline-flex; align-items: center; gap: 10px; font-size: 11.5px; font-weight: 700;
        letter-spacing: .16em; text-transform: uppercase; color: var(--gold);
    }
    .gl-eyebrow::before { content: ""; width: 26px; height: 2px; background: currentColor; }
    .gl-hero .gl-eyebrow { color: var(--gold-light); }
    .gl-title {
        color: #fff; font-size: clamp(1.75rem, 4vw, 2.9rem); font-weight: 800; line-height: 1.18;
        letter-spacing: -.02em; margin: 12px 0 10px; max-width: 680px;
    }
    .gl-title span { color: var(--emerald); }
    .gl-sub { color: rgba(255, 255, 255, .85); max-width: 680px; font-size: 1rem; line-height: 1.8; }

    .gl-hero-meta { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 22px; }
    .gl-meta-chip {
        display: inline-flex; align-items: center; gap: 8px; font-size: 12px; color: #dcece3;
        background: rgba(255, 255, 255, .08); border: 1px solid rgba(255, 255, 255, .16);
        border-radius: 999px; padding: 8px 14px;
    }
    .gl-meta-chip i { color: var(--emerald); font-size: 11px; }
    .gl-meta-chip b { color: #fff; font-weight: 600; }

    .gl-body { padding: 64px 0; }

    /* Ticker album terbaru */
    .gl-ticker {
        display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;
        margin-bottom: 22px; padding: 13px 16px; border-radius: 16px;
        background: #fff; border: 1px solid var(--line); border-left: 4px solid var(--emerald);
        box-shadow: 0 8px 24px rgba(23, 64, 47, .06);
    }
    .gl-ticker-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .gl-pill {
        display: inline-flex; align-items: center; gap: 6px; flex: none;
        background: var(--emerald); color: #fff; font-size: 9.5px; font-weight: 700;
        letter-spacing: .09em; text-transform: uppercase; padding: 5px 11px; border-radius: 999px;
    }
    .gl-ticker-text {
        font-size: 12.5px; font-weight: 500; color: var(--ink);
        overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    }
    .gl-ticker-btn {
        display: inline-flex; align-items: center; gap: 7px; flex: none; cursor: pointer;
        font-family: inherit; font-size: 12px; font-weight: 600; color: var(--emerald-d);
        background: none; border: 0; padding: 0; transition: color .2s ease;
    }
    .gl-ticker-btn:hover { color: var(--green); }

    /* Header daftar album */
    .gl-sec-head {
        display: flex; align-items: flex-end; justify-content: space-between; gap: 16px;
        flex-wrap: wrap; margin: 0 0 20px;
    }
    .gl-sec-title { font-size: clamp(1.5rem, 2.6vw, 2.05rem); font-weight: 800; line-height: 1.3; letter-spacing: -.015em; color: var(--green); margin-top: 4px; }
    .gl-sec-note { font-size: 12px; color: var(--muted); }
    .gl-sec-note b { color: var(--green); }

    /* Filter ringkas: pencarian + dropdown kategori. */
    .gl-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 22px; }
    .gl-search { position: relative; flex: 1 1 260px; min-width: 0; }
    .gl-search i {
        position: absolute; left: 15px; top: 50%; transform: translateY(-50%);
        font-size: 12px; color: var(--muted); pointer-events: none;
    }
    .gl-search input, .gl-select {
        font-family: inherit; font-size: 12.5px; color: var(--ink); background: #fff;
        border: 1px solid var(--line); border-radius: 999px; padding: 11px 16px; outline: none;
        transition: border-color .2s ease, box-shadow .2s ease;
    }
    .gl-search input { width: 100%; padding-left: 38px; }
    .gl-search input::placeholder { color: #9aa8a0; }
    .gl-select { flex: 0 1 240px; min-width: 0; cursor: pointer; padding-right: 34px; font-size: 11.5px; }
    .gl-search input:focus, .gl-select:focus {
        border-color: var(--emerald); box-shadow: 0 0 0 3px rgba(16, 122, 87, .12);
    }
    .gl-reset {
        display: inline-flex; align-items: center; gap: 7px; flex: none; white-space: nowrap;
        font-family: inherit; font-size: 12px; font-weight: 600; color: var(--muted);
        background: none; border: 0; padding: 8px 4px; cursor: pointer; transition: color .2s ease;
    }
    .gl-reset:hover { color: var(--green); }

    /* Kartu album */
    .gl-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; }
    .gl-card {
        background: #fff; border: 1px solid var(--line); border-radius: 22px; overflow: hidden; cursor: pointer;
        text-align: left; font-family: inherit; padding: 0; display: block; width: 100%; min-width: 0;
        transition: transform .25s ease, box-shadow .25s ease;
    }
    .gl-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); border-color: #cfe3d8; }
    .gl-card:focus-visible { outline: 2px solid var(--emerald); outline-offset: 3px; }
    .gl-img { position: relative; aspect-ratio: 4 / 3; overflow: hidden; background: var(--cream); }
    .gl-img img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .5s ease; }
    /* Video tanpa gambar sampul dipakai sebagai sampul: bingkai pertama video tampil di kartu. */
    .gl-img video { width: 100%; height: 100%; object-fit: cover; display: block; pointer-events: none; transition: transform .5s ease; }
    .gl-card:hover .gl-img img, .gl-card:hover .gl-img video { transform: scale(1.06); }
    .gl-badge {
        position: absolute; right: 14px; bottom: 14px; display: inline-flex; align-items: center; gap: 7px;
        background: rgba(23, 64, 47, .88); color: #fff; font-size: 11.5px; font-weight: 500;
        padding: 6px 12px; border-radius: 999px; backdrop-filter: blur(4px);
    }
    .gl-badge i { color: var(--emerald-l); font-size: 11px; }
    .gl-badge-vid { right: auto; left: 14px; }
    .gl-info { padding: 16px 20px 20px; }
    .gl-cat {
        display: inline-flex; align-items: center; gap: 7px; font-size: 9.5px; font-weight: 600;
        letter-spacing: .08em; text-transform: uppercase; color: var(--gold);
    }
    .gl-cat::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; flex: none; }
    .gl-date { font-size: 11.5px; color: var(--muted); font-weight: 400; letter-spacing: 0; text-transform: none; }
    .gl-h { font-size: 1rem; font-weight: 800; color: var(--green); line-height: 1.3; letter-spacing: -.015em; margin: 6px 0; overflow-wrap: anywhere; transition: color .2s ease; }
    .gl-card:hover .gl-h { color: var(--emerald-d); }
    .gl-p { font-size: 12.5px; color: var(--muted); line-height: 1.7; }
    .clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }

    .gl-more { text-align: center; margin-top: 40px; }
    .gl-more button {
        font-family: inherit; font-size: 13.5px; font-weight: 600; color: var(--green); background: var(--cream); cursor: pointer;
        border: 1px solid var(--gold-light); padding: 14px 28px; border-radius: 999px; transition: all .25s ease;
    }
    .gl-more button:hover { background: #fff; border-color: var(--green); color: var(--green); transform: translateY(-2px); box-shadow: 0 10px 22px rgba(0, 0, 0, .12); }
    .gl-empty {
        text-align: center; color: var(--muted); font-size: 13.5px; padding: 54px 22px;
        background: #fff; border: 1px dashed var(--line); border-radius: 22px;
    }
    .gl-empty i { display: block; font-size: 32px; color: var(--line); margin-bottom: 12px; }

    /* Lightbox album */
    .gl-lb {
        --h: min(58vh, 560px);      /* tinggi area media (landscape) */
        --hp: min(66vh, 640px);     /* tinggi area media (TikTok / Instagram, portrait) */
        position: fixed; inset: 0; z-index: 10000; background: rgba(15, 40, 30, .95);
        display: flex; align-items: center; justify-content: center; padding: 24px;
    }
    .gl-lb-box { max-width: 960px; width: 100%; max-height: 100%; overflow-y: auto; }
    .gl-stage { position: relative; }
    .gl-lb-img { width: 100%; height: var(--h); object-fit: contain; border-radius: 18px; background: rgba(0, 0, 0, .25); display: block; }

    /* Embed video medsos */
    .gl-embed { margin: 0 auto; border-radius: 18px; overflow: hidden; background: #000; }
    .gl-embed iframe { width: 100%; height: 100%; border: 0; display: block; }
    .gl-embed-youtube { width: min(100%, calc(var(--h) * 16 / 9)); aspect-ratio: 16 / 9; }
    .gl-embed-tiktok { height: var(--hp); width: min(100%, calc(var(--hp) * 9 / 16)); }
    .gl-embed-instagram { height: var(--hp); width: min(100%, calc(var(--hp) * 0.62)); background: #fff; }

    /* Link yang tidak bisa disematkan */
    .gl-linkbox {
        height: var(--h); border-radius: 18px; background: rgba(0, 0, 0, .25); color: #cfe0d6;
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 14px; text-align: center; padding: 20px;
    }
    .gl-linkbox i { font-size: 38px; color: var(--emerald-l); }
    .gl-linkbox a {
        background: var(--emerald); color: #fff; font-size: 13px; font-weight: 600; padding: 10px 22px; border-radius: 999px; text-decoration: none;
    }

    .gl-lb-cap { text-align: center; color: #cfe0d6; margin-top: 16px; }
    .gl-lb-cap .gl-cat { color: var(--emerald-l); }
    .gl-lb-cap h3 { color: #fff; font-size: 18px; font-weight: 800; letter-spacing: -.015em; margin: 6px 0; }
    .gl-lb-cap p { font-size: 13px; line-height: 1.7; max-width: 600px; margin: 0 auto; }
    .gl-lb-note { display: inline-block; margin-top: 10px; background: rgba(255, 255, 255, .1); color: #fff; font-size: 12.5px; padding: 6px 14px; border-radius: 999px; }
    .gl-lb-src { display: inline-block; margin-top: 10px; margin-left: 6px; font-size: 12.5px; color: var(--emerald-l); text-decoration: underline; }
    .gl-lb-num { font-size: 11.5px; margin-top: 10px; opacity: .7; }

    .gl-thumbs { display: flex; gap: 8px; overflow-x: auto; padding: 14px 2px 4px; justify-content: safe center; }
    .gl-th {
        position: relative; flex: none; width: 66px; height: 50px; border-radius: 10px; overflow: hidden; border: 2px solid transparent;
        padding: 0; cursor: pointer; opacity: .55; background: rgba(255, 255, 255, .1); color: #fff; transition: all .2s ease;
        display: grid; place-items: center;
    }
    .gl-th img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .gl-th video { width: 100%; height: 100%; object-fit: cover; display: block; pointer-events: none; }
    .gl-th:hover { opacity: .9; }
    .gl-th.on { border-color: var(--emerald-l); opacity: 1; }
    .gl-th-ic { font-size: 18px; }
    .gl-th-play {
        position: absolute; right: 4px; bottom: 4px; width: 18px; height: 18px; border-radius: 50%;
        background: rgba(23, 64, 47, .9); font-size: 8px; display: grid; place-items: center; color: #fff;
    }

    .gl-btn {
        position: absolute; width: 44px; height: 44px; border-radius: 50%; border: 0; cursor: pointer; color: #fff;
        background: rgba(255, 255, 255, .12); display: grid; place-items: center; font-size: 15px; transition: background .2s ease;
    }
    .gl-btn:hover { background: var(--emerald); }
    .gl-close { top: 20px; right: 20px; z-index: 2; }
    .gl-prev { left: 20px; top: 50%; transform: translateY(-50%); }
    .gl-next { right: 20px; top: 50%; transform: translateY(-50%); }

    @media (max-width: 1024px) { .gl-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 640px) {
        .gl-hero { padding: 32px 0 46px; }
        .gl-hero::after { display: none; }
        .gl-hero-meta { gap: 8px; margin-top: 18px; }
        .gl-meta-chip { font-size: 11.5px; padding: 7px 12px; }
        .gl-body { padding: 30px 0 56px; }
        .gl-ticker { flex-direction: column; align-items: stretch; gap: 10px; padding: 12px 14px; }
        .gl-ticker-left { width: 100%; }
        .gl-ticker-text { white-space: normal; overflow-wrap: anywhere; }
        .gl-ticker-btn {
            width: 100%; min-height: 42px; justify-content: space-between; padding: 0 14px;
            background: var(--cream); border: 1px solid var(--line); border-radius: 999px;
        }
        .gl-sec-head { gap: 8px; }
        .gl-sec-note { width: 100%; }
        .gl-tools { gap: 8px; }
        .gl-search, .gl-select { flex: 1 1 100%; width: 100%; }
        .gl-search input, .gl-select { height: 46px; }
        .gl-reset {
            width: 100%; min-height: 44px; justify-content: center; margin-left: 0; padding: 0 16px;
            background: #fff; border: 1px solid var(--line); border-radius: 999px; color: var(--green);
        }
        .gl-grid { grid-template-columns: 1fr; }
        .gl-info { padding: 16px 18px 18px; }
        .gl-more { margin-top: 30px; }
        .gl-more button { width: 100%; min-height: 48px; }
        .gl-lb { --h: 42vh; --hp: 56vh; padding: 64px 14px 14px; align-items: flex-start; }
        .gl-prev { left: 8px; } .gl-next { right: 8px; }
        .gl-prev, .gl-next { width: 44px; height: 44px; }
        .gl-th { width: 72px; height: 54px; }
        .gl-lb-cap h3 { overflow-wrap: anywhere; }
        .gl-lb-cap p { font-size: 12.5px; }
    }
    @media (max-width: 480px) {
        .gl-ticker { padding: 10px 12px; }
        .gl-ticker-btn { min-height: 40px; font-size: 11.5px; }
        .gl-hero-meta { gap: 6px; }
        .gl-meta-chip { font-size: 11px; padding: 6px 10px; }
        .gl-more button { font-size: 13px; padding: 0 20px; }
        .gl-lb { padding: 58px 10px 10px; }
        .gl-prev, .gl-next { width: 42px; height: 42px; }
        .gl-prev { left: 4px; } .gl-next { right: 4px; }
        .gl-close { width: 42px; height: 42px; top: 12px; right: 12px; }
    }
</style>

<script>
    /*
     * Video tanpa berkas poster dipakai sebagai sampul album.
     * Sebagian browser hanya memuat metadata dan tidak menggambar bingkai
     * apa pun, sehingga kartu terlihat kosong. Setelah metadata siap, posisi
     * dipindah sedikit agar bingkai pertama benar-benar ter-decode.
     */
    document.addEventListener('loadedmetadata', (e) => {
        const v = e.target;
        if (!(v instanceof HTMLVideoElement) || !v.hasAttribute('data-bingkai')) return;
        try {
            if (!(v.currentTime > 0)) v.currentTime = 0.1;
        } catch (err) {
            // Abaikan: sebagian format video tidak mengizinkan seek.
        }
    }, true);

    document.addEventListener('alpine:init', () => {
        Alpine.data('galeri', (albums) => ({
            albums,
            aktif: 'Semua',
            cari: '',
            batas: 6,
            langkah: 6,
            a: null,   // indeks album yang dibuka (pada daftar tersaring)
            f: 0,      // indeks media di dalam album

            get tersaring() {
                const q = this.cari.trim().toLowerCase();

                return this.albums.filter(x => {
                    if (this.aktif !== 'Semua' && x.kategori !== this.aktif) return false;
                    if (!q) return true;

                    return [x.judul, x.deskripsi, x.kategori].join(' ').toLowerCase().includes(q);
                });
            },
            get tampil() { return this.tersaring.slice(0, this.batas); },
            get sisa() { return this.tersaring.length - this.batas; },
            get album() { return this.a === null ? null : this.tersaring[this.a]; },
            get foto() { return this.album ? this.album.foto[this.f] : null; },
            get jumlah() { return this.album ? this.album.foto.length : 0; },
            get embed() { return this.foto && ['youtube', 'tiktok', 'instagram'].includes(this.foto.tipe); },

            ikon(tipe) {
                return { youtube: 'fa-brands fa-youtube', tiktok: 'fa-brands fa-tiktok', instagram: 'fa-brands fa-instagram' }[tipe] || 'fa-solid fa-circle-play';
            },
            ringkas(x) {
                const p = [];
                if (x.jml_foto) p.push(x.jml_foto + ' foto');
                if (x.jml_video) p.push(x.jml_video + ' video');
                return p.join(' • ');
            },

            lagi() { this.batas += this.langkah; },

            buka(i) { this.a = i; this.f = 0; document.body.style.overflow = 'hidden'; },
            tutup() { this.a = null; document.body.style.overflow = ''; },
            ke(i) {
                this.f = i;
                this.$nextTick(() => document.getElementById('gl-th-' + i)?.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' }));
            },
            maju() { if (this.jumlah > 1) this.ke((this.f + 1) % this.jumlah); },
            mundur() { if (this.jumlah > 1) this.ke((this.f - 1 + this.jumlah) % this.jumlah); },
        }));
    });
</script>

{{-- ===================== HERO ===================== --}}
<section class="gl-hero">
    <div class="site-container">
        <span class="gl-eyebrow">Dokumentasi Visual</span>
        <h1 class="gl-title">Galeri Kegiatan &amp; <span>Fasilitas Pesantren</span></h1>
        <p class="gl-sub">Album foto dan video dokumentasi momen kebersamaan, kegiatan belajar mengajar, ekstrakurikuler, serta suasana asrama di Pondok Pesantren Babul Hasanah.</p>

        <div class="gl-hero-meta">
            <span class="gl-meta-chip"><i class="fa-regular fa-images"></i> <b>{{ $totalAlbum }}</b> album</span>
            <span class="gl-meta-chip"><i class="fa-solid fa-camera-retro"></i> <b>{{ $totalFoto }}</b> foto</span>
            <span class="gl-meta-chip"><i class="fa-solid fa-circle-play"></i> <b>{{ $totalVideo }}</b> video</span>
            <span class="gl-meta-chip"><i class="fa-solid fa-tags"></i> <b>{{ $totalKategori }}</b> kategori</span>
        </div>
    </div>
</section>

{{-- ===================== ISI ===================== --}}
<section class="gl-body">
    <div class="site-container"
         x-data="galeri(@js($albums))"
         @keydown.window.escape="tutup()"
         @keydown.window.arrow-right="album && maju()"
         @keydown.window.arrow-left="album && mundur()">

        {{-- Ticker album terbaru --}}
        <div class="gl-ticker" x-show="albums.length > 0" x-cloak>
            <div class="gl-ticker-left">
                <span class="gl-pill"><i class="fa-solid fa-bolt"></i> Terbaru</span>
                <span class="gl-ticker-text" x-text="albums.length ? albums[0].judul : ''"></span>
            </div>
            <button type="button" class="gl-ticker-btn" @click="aktif = 'Semua'; cari = ''; batas = langkah; buka(0)">
                Lihat album <i class="fa-solid fa-arrow-right" style="font-size:11px"></i>
            </button>
        </div>

        {{-- Filter ringkas: pencarian judul + dropdown kategori --}}
        <div class="gl-tools">
            <label class="gl-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" x-model="cari" @input="batas = langkah"
                    placeholder="Cari judul atau deskripsi album..." aria-label="Cari album">
            </label>

            <select class="gl-select" x-model="aktif" @change="batas = langkah" aria-label="Filter kategori">
                <option value="Semua">Semua kategori ({{ $totalAlbum }})</option>
                @foreach ($kategoriPilihan as $k)
                    <option value="{{ $k }}">{{ $k }} ({{ $jumlahKategori[$k] ?? 0 }})</option>
                @endforeach
            </select>

            <button type="button" class="gl-reset" x-show="aktif !== 'Semua' || cari !== ''"
                @click="aktif = 'Semua'; cari = ''; batas = langkah" x-cloak>
                <i class="fa-solid fa-rotate-left"></i> Reset
            </button>
        </div>

        {{-- Header daftar album --}}
        <div class="gl-sec-head">
            <div>
                <span class="gl-eyebrow">Album</span>
                <h2 class="gl-sec-title">Jelajahi Galeri</h2>
            </div>
            <span class="gl-sec-note">
                Menampilkan <b x-text="tampil.length"></b> dari <b x-text="tersaring.length"></b> album
            </span>
        </div>

        {{-- Grid album --}}
        <div class="gl-grid">
            <template x-for="(item, i) in tampil" :key="item.judul + i">
                <button type="button" class="gl-card" @click="buka(i)"
                        x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-2"
                        x-transition:enter-end="opacity-100 translate-y-0">
                    <div class="gl-img">
                        {{-- Video tanpa sampul: bingkai video dipakai sebagai sampul album. --}}
                        <template x-if="item.sampul_tipe === 'video'">
                            <video :src="item.sampul + '#t=0.1'" muted playsinline preload="metadata"
                                data-bingkai aria-hidden="true"></video>
                        </template>
                        <template x-if="item.sampul_tipe !== 'video'">
                            <img :src="item.sampul" :alt="item.judul" loading="lazy">
                        </template>
                        <span class="gl-badge gl-badge-vid" x-show="item.jml_video > 0"><i class="fa-solid fa-circle-play"></i>Video</span>
                        <span class="gl-badge"><i class="fa-regular fa-images"></i><span x-text="ringkas(item)"></span></span>
                    </div>
                    <div class="gl-info">
                        <span class="gl-cat">
                            <span x-text="item.kategori"></span>
                            <span class="gl-date" x-show="item.tanggal" x-text="'• ' + item.tanggal"></span>
                        </span>
                        <h3 class="gl-h" x-text="item.judul"></h3>
                        <p class="gl-p clamp-2" x-text="item.deskripsi"></p>
                    </div>
                </button>
            </template>
        </div>

        {{-- Kosong --}}
        <div class="gl-empty" x-show="tersaring.length === 0" x-cloak>
            <i class="fa-regular fa-images"></i>
            <span x-text="albums.length === 0 ? 'Belum ada album yang dipublikasikan.' : (cari.trim() !== '' ? 'Tidak ada album yang cocok dengan pencarian.' : 'Belum ada album pada kategori ini.')"></span>
        </div>

        {{-- Muat lebih banyak --}}
        <div class="gl-more" x-show="sisa > 0" x-cloak>
            <button type="button" @click="lagi()">
                Muat Lebih Banyak Album <span x-text="'(' + sisa + ' lagi)'"></span>
            </button>
        </div>

        {{-- Lightbox album --}}
        <div class="gl-lb" x-show="album" x-cloak @click.self="tutup()"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             role="dialog" aria-modal="true" aria-label="Album foto dan video">

            <button type="button" class="gl-btn gl-close" @click="tutup()" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>

            <div class="gl-lb-box" x-show="album" @click.self="tutup()">
                <div class="gl-stage">

                    {{-- Foto --}}
                    <template x-if="foto && foto.tipe === 'foto'">
                        <img class="gl-lb-img" :src="foto.src" :alt="album.judul">
                    </template>

                    {{-- Video yang diunggah admin --}}
                    <template x-if="foto && foto.tipe === 'video'">
                        <video class="gl-lb-img" :src="foto.gambar ? foto.src : foto.src + '#t=0.1'"
                            :poster="foto.gambar || null" controls playsinline preload="metadata"></video>
                    </template>

                    {{-- YouTube / TikTok / Instagram (iframe dibuang saat pindah slide, jadi video otomatis berhenti) --}}
                    <template x-if="embed">
                        <div class="gl-embed" :class="'gl-embed-' + foto.tipe">
                            <iframe :src="foto.src" :title="album.judul" loading="lazy" allowfullscreen
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"></iframe>
                        </div>
                    </template>

                    {{-- Link yang tidak bisa disematkan (mis. link pendek vm.tiktok.com) --}}
                    <template x-if="foto && foto.tipe === 'link'">
                        <div class="gl-linkbox">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                            <span>Video ini tidak bisa diputar di halaman ini.</span>
                            <a :href="foto.asli" target="_blank" rel="noopener">Buka video</a>
                        </div>
                    </template>

                    <button type="button" class="gl-btn gl-prev" x-show="jumlah > 1" @click="mundur()" aria-label="Sebelumnya"><i class="fa-solid fa-chevron-left"></i></button>
                    <button type="button" class="gl-btn gl-next" x-show="jumlah > 1" @click="maju()" aria-label="Berikutnya"><i class="fa-solid fa-chevron-right"></i></button>
                </div>

                <div class="gl-lb-cap">
                    <span class="gl-cat">
                        <span x-text="album && album.kategori"></span>
                        <span class="gl-date" style="color:#a9c4b6" x-show="album && album.tanggal" x-text="'• ' + (album ? album.tanggal : '')"></span>
                    </span>
                    <h3 x-text="album && album.judul"></h3>
                    <p x-show="album && album.deskripsi" x-text="album && album.deskripsi"></p>
                    <span class="gl-lb-note" x-show="foto && foto.keterangan" x-text="foto && foto.keterangan"></span>
                    <a class="gl-lb-src" x-show="embed" :href="foto && foto.asli" target="_blank" rel="noopener">Lihat di aplikasi aslinya</a>
                    <div class="gl-lb-num" x-text="(f + 1) + ' / ' + jumlah"></div>
                </div>

                <div class="gl-thumbs" x-show="jumlah > 1">
                    <template x-for="(t, ti) in (album ? album.foto : [])" :key="ti">
                        <button type="button" class="gl-th" :id="'gl-th-' + ti" :class="{ 'on': f === ti }" @click="ke(ti)" :aria-label="(t.tipe === 'foto' ? 'Foto ' : 'Video ') + (ti + 1)">
                            <template x-if="t.gambar">
                                <img :src="t.gambar" :alt="t.judul ? t.judul : 'Foto galeri ' + (ti + 1)" loading="lazy">
                            </template>
                            {{-- Video tanpa sampul: tampilkan bingkai video sebagai thumbnail. --}}
                            <template x-if="!t.gambar && t.tipe === 'video'">
                                <video :src="t.src + '#t=0.1'" muted playsinline preload="metadata" data-bingkai
                                    aria-hidden="true"></video>
                            </template>
                            <template x-if="!t.gambar && t.tipe !== 'video'">
                                <i class="gl-th-ic" :class="ikon(t.tipe)"></i>
                            </template>
                            <span class="gl-th-play" x-show="t.tipe !== 'foto'"><i class="fa-solid fa-play"></i></span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

    </div>
</section>

@endsection
