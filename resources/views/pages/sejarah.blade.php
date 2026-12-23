@extends('layouts.app')

@section('title', 'Sejarah - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $cerita = trim((string) ($konten['sejarah_cerita'] ?? ''));
        $paragraf = array_values(array_filter(
            preg_split('/\R+/u', $cerita) ?: [],
            fn ($baris) => trim($baris) !== ''
        ));

        $foto = trim((string) ($konten['sejarah_foto'] ?? ''));
        $fotoRel = $foto !== '' ? preg_replace('#^storage/#', '', $foto) : '';
        $fotoUrl = $fotoRel && is_file(public_path('storage/'.$fotoRel))
            ? asset('storage/'.$fotoRel)
            : null;

        $daftarTitle = $konten['sejarah_daftar_title'] ?? 'Bergabung bersama Pondok Pesantren Babul Hasanah';
        $daftarDesc = $konten['sejarah_daftar_desc'] ?? 'Pondok Pesantren Babul Hasanah membuka pendaftaran santri baru setiap tahun ajaran.';
        $daftarButton = $konten['sejarah_daftar_button'] ?? 'Daftar Santri Baru';
    @endphp

    <style>
        .sj-page {
            --sj-green: #17402f;
            --sj-green-2: #1d4d3a;
            --sj-green-3: #25684d;
            --sj-gold: #b7791f;
            --sj-gold-light: #f3d9a0;
            --sj-cream: #f3f1ea;
            --sj-paper: #fbfaf6;
            --sj-ink: #1f2a24;
            --sj-muted: #66716b;
            --sj-line: #e4e0d4;
            color: var(--sj-ink);
            font-family: 'Poppins', system-ui, sans-serif;
            background: linear-gradient(180deg, var(--sj-cream) 0%, var(--sj-paper) 42%, var(--sj-cream) 100%);
            padding-bottom: 56px;
        }
        .sj-page *, .sj-page *::before, .sj-page *::after { box-sizing: border-box; }
        /* Samakan lebar konten dengan halaman profil lain (desktop 90%, mobile 92%). */
        .sj-wrap { width: min(1200px, 90%); margin-inline: auto; }

        /* Hero */
        .sj-hero {
            position: relative;
            overflow: hidden;
            padding: 40px 0 78px;
            color: #fff;
            background: linear-gradient(135deg, #143a2a 0%, var(--sj-green) 45%, var(--sj-green-3) 100%);
        }
        .sj-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, .12) 1px, transparent 1px);
            background-size: 24px 24px;
            opacity: .45;
            -webkit-mask-image: radial-gradient(ellipse at 50% 20%, #000, transparent 78%);
            mask-image: radial-gradient(ellipse at 50% 20%, #000, transparent 78%);
        }
        .sj-hero::after {
            content: "";
            position: absolute;
            right: -120px;
            top: -150px;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(243, 217, 160, .18), transparent 70%);
        }
        .sj-hero .sj-wrap { position: relative; z-index: 1; }
        .sj-crumb {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-bottom: 26px;
            font-size: 12.5px;
            color: rgba(255, 255, 255, .7);
        }
        .sj-crumb a { color: #fff; text-decoration: none; }
        .sj-crumb a:hover { color: var(--sj-gold-light); }
        .sj-crumb i { font-size: 9px; opacity: .6; }

        .sj-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: var(--sj-gold-light);
        }
        .sj-eyebrow::before { content: ""; width: 24px; height: 2px; background: currentColor; }

        .sj-hero h1 {
            margin: 0 0 14px;
            max-width: 720px;
            font-size: clamp(1.65rem, 3.6vw, 2.55rem);
            font-weight: 800;
            line-height: 1.22;
            letter-spacing: -.02em;
            color: #fff;
        }
        .sj-hero h1 span { color: var(--sj-gold-light); }
        .sj-hero p {
            margin: 0;
            max-width: 58ch;
            font-size: .95rem;
            line-height: 1.8;
            color: rgba(255, 255, 255, .82);
        }
        .sj-hero-meta {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px 14px;
            margin-top: 22px;
            padding: 9px 16px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, .2);
            background: rgba(255, 255, 255, .08);
            font-size: .78rem;
            color: rgba(255, 255, 255, .86);
            backdrop-filter: blur(6px);
        }
        .sj-hero-meta strong { color: var(--sj-gold-light); font-size: .95rem; }
        .sj-hero-meta span { display: inline-flex; align-items: center; gap: 6px; }
        .sj-hero-meta i { font-size: 10px; color: var(--sj-gold-light); }

        /* Kartu cerita */
        .sj-main { position: relative; margin-top: -42px; z-index: 2; }
        .sj-card {
            position: relative;
            overflow: hidden;
            padding: clamp(22px, 4vw, 50px);
            border: 1px solid var(--sj-line);
            border-radius: 26px;
            background: #fff;
            box-shadow: 0 26px 60px -38px rgba(23, 64, 47, .45);
        }
        .sj-card::before {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            top: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--sj-green), var(--sj-green-3), var(--sj-gold));
        }

        .sj-figure { margin: 0 0 30px; }
        .sj-figure img {
            display: block;
            width: 100%;
            max-height: 500px;
            object-fit: cover;
            border-radius: 20px;
            border: 1px solid var(--sj-line);
            box-shadow: 0 18px 40px -30px rgba(23, 64, 47, .5);
        }
        .sj-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-height: 200px;
            margin-bottom: 30px;
            padding: 24px;
            border: 1px dashed var(--sj-line);
            border-radius: 20px;
            background: linear-gradient(160deg, #fff, var(--sj-cream));
            text-align: center;
        }
        .sj-placeholder img { width: 64px; height: 64px; object-fit: contain; opacity: .9; }
        .sj-placeholder span { max-width: 42ch; font-size: .8rem; line-height: 1.6; color: var(--sj-muted); }

        .sj-prose { font-size: 1rem; line-height: 1.95; color: #3d4a43; }
        .sj-prose p { margin: 0; }
        .sj-prose p + p { margin-top: 1.25em; }
        .sj-prose p:first-child::first-letter {
            float: left;
            margin: .08em .12em 0 0;
            font-size: 3.25em;
            font-weight: 800;
            line-height: .86;
            color: var(--sj-green);
        }
        .sj-prose p:first-child { margin-top: 0; }

        .sj-divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 34px 0 24px;
            color: var(--sj-gold);
        }
        .sj-divider::before, .sj-divider::after {
            content: "";
            height: 1px;
            flex: 1;
            background: var(--sj-line);
        }
        .sj-divider i { font-size: 11px; opacity: .85; }

        /* CTA */
        .sj-cta { margin-top: 26px; }
        .sj-cta-card {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: clamp(22px, 4vw, 34px);
            border-radius: 24px;
            color: #fff;
            background: linear-gradient(135deg, var(--sj-green), var(--sj-green-2));
            box-shadow: 0 20px 44px -28px rgba(23, 64, 47, .55);
        }
        .sj-cta-card::before {
            content: "";
            position: absolute;
            right: -70px;
            bottom: -100px;
            width: 250px;
            height: 250px;
            border-radius: 50%;
            border: 38px solid rgba(255, 255, 255, .05);
        }
        .sj-cta-card > * { position: relative; z-index: 1; }
        .sj-cta-card h2 {
            margin: 0 0 6px;
            max-width: 28ch;
            font-size: clamp(1.05rem, 2.2vw, 1.35rem);
            font-weight: 800;
            line-height: 1.35;
            color: #fff;
        }
        .sj-cta-card p {
            margin: 0;
            max-width: 52ch;
            font-size: .82rem;
            line-height: 1.7;
            color: rgba(255, 255, 255, .8);
        }
        .sj-cta-btn {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 12px 22px;
            border-radius: 999px;
            background: var(--sj-gold-light);
            color: var(--sj-green);
            font-size: .82rem;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: transform .2s ease, box-shadow .2s ease, background .2s ease;
        }
        .sj-cta-btn i { font-size: .75rem; transition: transform .2s ease; }
        .sj-cta-btn:hover {
            background: #fff;
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, .18);
        }
        .sj-cta-btn:hover i { transform: translateX(3px); }

        @media (max-width: 640px) {
            .sj-wrap { width: min(1200px, 92%); }
            .sj-hero { padding: 30px 0 64px; }
            .sj-main { margin-top: -34px; }
            .sj-card { padding: 22px 18px; border-radius: 20px; }
            .sj-cta-card { padding: 22px 18px; border-radius: 20px; }
            .sj-prose { font-size: .95rem; line-height: 1.85; }
            .sj-cta-btn { width: 100%; justify-content: center; }
        }
    </style>

    <div class="sj-page">
        <header class="sj-hero">
            <div class="sj-wrap">
                <nav class="sj-crumb" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Profil</span>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Sejarah</span>
                </nav>

                <div class="sj-eyebrow">Profil Pesantren</div>
                <h1>Sejarah Pondok Pesantren <span>Babul Hasanah</span></h1>
                <p>Menelusuri perjalanan pesantren sejak masa perintisan hingga tumbuh bersama masyarakat sebagai rumah belajar ilmu dan akhlak.</p>

                <div class="sj-hero-meta">
                    <span><i class="fa-solid fa-landmark"></i> Berdiri sejak <strong>1997</strong></span>
                    <span><i class="fa-solid fa-location-dot"></i> Manggis, Padang Lawas</span>
                </div>
            </div>
        </header>

        <main class="sj-main">
            <div class="sj-wrap">
                <article class="sj-card">
                    @if ($fotoUrl)
                        <figure class="sj-figure">
                            <img src="{{ $fotoUrl }}" alt="Foto Pondok Pesantren Babul Hasanah" loading="lazy">
                        </figure>
                    @else
                        <div class="sj-placeholder">
                            <img src="{{ asset('assets/img/logo/logo.png') }}" alt="Logo Babul Hasanah">
                            <span>Foto pesantren belum ditambahkan. Admin dapat mengunggahnya dari menu Pengelolaan Konten.</span>
                        </div>
                    @endif

                    @if (count($paragraf) > 0)
                        <div class="sj-prose">
                            @foreach ($paragraf as $isi)
                                <p>{{ $isi }}</p>
                            @endforeach
                        </div>
                    @else
                        <div class="sj-divider"><i class="fa-solid fa-book-open"></i></div>
                        <p class="sj-prose">Sejarah pesantren belum dituliskan.</p>
                    @endif
                </article>

                <section class="sj-cta" aria-label="Pendaftaran Santri Baru">
                    <div class="sj-cta-card">
                        <div>
                            <h2>{{ $daftarTitle }}</h2>
                            <p>{{ $daftarDesc }}</p>
                        </div>
                        <a href="{{ route('pendaftaran.index') }}" class="sj-cta-btn">
                            {{ $daftarButton }} <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </section>
            </div>
        </main>
    </div>
@endsection
