@extends('layouts.app')

@section('title', $berita->judul . ' - Babul Hasanah')

@section('content')
<style>
    .bd-wrap { padding: 48px 0 80px; }
    .bd-article { max-width: 1040px; margin: 0 auto; }
    .bd-cat { font-size: 11px; font-weight: 600; letter-spacing: .1em; text-transform: uppercase; color: var(--gold); }
    .bd-title { font-size: clamp(26px, 4vw, 40px); font-weight: 700; color: var(--green); line-height: 1.22; margin: 10px 0 16px; }
    .bd-meta { font-size: 12.5px; color: var(--muted); display: flex; gap: 18px; flex-wrap: wrap; padding-bottom: 22px; border-bottom: 1px solid var(--line); }
    .bd-meta span { display: inline-flex; align-items: center; gap: 7px; }
    .bd-img { display: block; width: 100%; max-height: 560px; object-fit: cover; border-radius: 24px; margin: 30px 0 6px; background: var(--cream); }

    /* Isi berita: teks selebar artikel, gambar dari editor tetap mengikuti posisinya. */
    .bd-body { font-size: 16.5px; line-height: 1.9; color: var(--ink); white-space: pre-line; text-align: justify; }
    .bd-body p { margin: 0 0 1.15em; }
    .bd-body > :last-child { margin-bottom: 0; }
    .bd-body h1, .bd-body h2, .bd-body h3, .bd-body h4 {
        color: var(--green); font-weight: 700; line-height: 1.35; margin: 1.6em 0 .55em; text-align: left;
    }
    .bd-body h1 { font-size: clamp(23px, 3vw, 30px); }
    .bd-body h2 { font-size: clamp(21px, 2.6vw, 27px); }
    .bd-body h3 { font-size: clamp(18px, 2.2vw, 22px); }
    .bd-body h4 { font-size: 17px; }
    .bd-body ul, .bd-body ol { margin: 0 0 1.15em; padding-left: 1.5em; }
    .bd-body ul { list-style: disc; }
    .bd-body ol { list-style: decimal; }
    .bd-body li + li { margin-top: .35em; }
    .bd-body blockquote {
        margin: 1.5em 0; padding: 18px 24px; background: var(--cream); border-left: 4px solid var(--gold);
        border-radius: 0 16px 16px 0; color: var(--green); font-style: italic;
    }
    .bd-body blockquote p:last-child { margin-bottom: 0; }
    .bd-body a { color: var(--emerald-d); text-decoration: underline; text-underline-offset: 3px; }
    .bd-body a:hover { color: var(--green); }
    .bd-body img { max-width: 100%; height: auto; border-radius: 16px; }
    .bd-body img[data-align="left"] { float: left; margin: 4px 26px 18px 0; }
    .bd-body img[data-align="right"] { float: right; margin: 4px 0 18px 26px; }
    .bd-body img[data-align="center"] { display: block; margin: 22px auto; }
    .bd-body img[data-align="full"] { display: block; width: 100%; margin: 24px 0; }
    .bd-body iframe, .bd-body video {
        display: block; width: 100%; max-width: 100%; aspect-ratio: 16 / 9; height: auto;
        border: 0; border-radius: 16px; margin: 24px 0;
    }
    .bd-body .ql-align-center { text-align: center; }
    .bd-body .ql-align-right { text-align: right; }
    .bd-body .ql-align-justify { text-align: justify; }
    .bd-body::after { content: ""; display: block; clear: both; }

    .bd-rel { max-width: 1040px; margin: 64px auto 0; }
    .bd-rel h3 { font-size: 20px; font-weight: 600; color: var(--green); margin-bottom: 20px; }
    .bd-rel-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
    .bd-rel a { background: #fff; border: 1px solid var(--line); border-radius: 18px; overflow: hidden; display: block; transition: transform .25s; }
    .bd-rel a:hover { transform: translateY(-3px); box-shadow: var(--shadow-lg); }
    .bd-rel img { width: 100%; height: 160px; object-fit: cover; }
    .bd-rel div { padding: 14px 16px; font-size: 13.5px; font-weight: 600; color: var(--green); line-height: 1.4; }
    @media (max-width: 720px) {
        .bd-rel-grid { grid-template-columns: 1fr; }
        .bd-body { font-size: 15.5px; line-height: 1.85; }
        .bd-img { max-height: 320px; border-radius: 18px; }
    }
</style>

<section class="bd-wrap">
    <div class="site-container">
        <article class="bd-article">
            <a href="{{ route('berita.index') }}" style="font-size:13px;font-weight:600;color:var(--emerald-d)">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Berita
            </a>

            <div style="margin-top:24px">
                <span class="bd-cat">{{ $berita->kategori }}</span>
                <h1 class="bd-title">{{ $berita->judul }}</h1>
                <div class="bd-meta">
                    <span><i class="fa-regular fa-calendar"></i> {{ $berita->tanggal_terbit->translatedFormat('d F Y') }}</span>
                    <span><i class="fa-regular fa-user"></i> {{ $berita->penulis }}</span>
                    <span><i class="fa-regular fa-eye"></i> {{ number_format($berita->views) }}x dibaca</span>
                </div>
            </div>

            @if ($berita->gambar)
                <img src="{{ $berita->gambar_url }}" alt="{{ $berita->judul }}" class="bd-img" loading="eager">
            @endif

            <div class="bd-body">{!! $berita->isi_tampil !!}</div>
        </article>

        @if ($terkait->count())
            <div class="bd-rel">
                <h3>Berita Lainnya</h3>
                <div class="bd-rel-grid">
                    @foreach ($terkait as $t)
                        <a href="{{ route('berita.show', $t) }}">
                            <img src="{{ $t->gambar_url }}" alt="{{ $t->judul }}" loading="lazy">
                            <div>{{ $t->judul }}</div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
