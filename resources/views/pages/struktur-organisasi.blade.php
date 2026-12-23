@extends('layouts.app')

@section('title', 'Struktur Organisasi - Pondok Pesantren Babul Hasanah')

@section('content')
    {{-- Data dikelola admin: Dashboard > Struktur Organisasi (controller: Public\StrukturOrganisasiController) --}}

    @php
        // Ratakan bagan per kedudukan (level) agar mudah ditampilkan bertingkat.
        $levelBagan = [];

        if ($bagan->isNotEmpty()) {
            $ratakan = function ($nodes, $depth) use (&$ratakan, &$levelBagan) {
                foreach ($nodes as $n) {
                    $levelBagan[$depth][] = $n;
                    if ($n->anak->isNotEmpty()) {
                        $ratakan($n->anak, $depth + 1);
                    }
                }
            };

            $ratakan($bagan, 0);
            ksort($levelBagan);
        }
    @endphp

    <style>
        .so-page {
            --so-green: #17402f;
            --so-green-2: #1d4d3a;
            --so-green-3: #25684d;
            --so-gold: #b7791f;
            --so-gold-light: #f3d9a0;
            --so-cream: #f3f1ea;
            --so-paper: #fbfaf6;
            --so-ink: #1f2a24;
            --so-muted: #66716b;
            --so-line: #e4e0d4;
            color: var(--so-ink);
            font-family: 'Poppins', system-ui, sans-serif;
            background: linear-gradient(180deg, var(--so-cream) 0%, var(--so-paper) 42%, var(--so-cream) 100%);
            padding-bottom: 56px;
        }
        .so-page *, .so-page *::before, .so-page *::after { box-sizing: border-box; }
        /* Lebar konten mengikuti halaman profil lain (desktop 90%, mobile 92%). */
        .so-wrap { width: min(1200px, 90%); margin-inline: auto; }
        .so-page section[id] { scroll-margin-top: 88px; }

        /* ====== Hero ====== */
        .so-hero {
            position: relative;
            overflow: hidden;
            padding: 40px 0 86px;
            color: #fff;
            background: linear-gradient(135deg, #143a2a 0%, var(--so-green) 45%, var(--so-green-3) 100%);
        }
        .so-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, .12) 1px, transparent 1px);
            background-size: 24px 24px;
            opacity: .45;
            -webkit-mask-image: radial-gradient(ellipse at 50% 20%, #000, transparent 78%);
            mask-image: radial-gradient(ellipse at 50% 20%, #000, transparent 78%);
        }
        .so-hero::after {
            content: "";
            position: absolute;
            right: -120px;
            top: -150px;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(243, 217, 160, .18), transparent 70%);
        }
        .so-hero .so-wrap { position: relative; z-index: 1; }

        .so-crumb {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-bottom: 24px;
            font-size: 12.5px;
            color: rgba(255, 255, 255, .7);
        }
        .so-crumb a { color: #fff; text-decoration: none; }
        .so-crumb a:hover { color: var(--so-gold-light); }
        .so-crumb i { font-size: 9px; opacity: .6; }

        .so-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: var(--so-green-3);
        }
        .so-eyebrow::before { content: ""; width: 24px; height: 2px; background: currentColor; }
        .so-hero .so-eyebrow { color: var(--so-gold-light); }

        .so-hero h1 {
            margin: 0 0 14px;
            max-width: 720px;
            font-size: clamp(1.65rem, 3.6vw, 2.55rem);
            font-weight: 800;
            line-height: 1.22;
            letter-spacing: -.02em;
            color: #fff;
        }
        .so-hero h1 span { color: var(--so-gold-light); }
        .so-hero p {
            margin: 0;
            max-width: 60ch;
            font-size: .95rem;
            line-height: 1.8;
            color: rgba(255, 255, 255, .82);
        }

        .so-stats { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 22px; }
        .so-stat {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 10px 16px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, .18);
            background: rgba(255, 255, 255, .09);
            color: #fff;
            font-size: .76rem;
            font-weight: 600;
            text-decoration: none;
            backdrop-filter: blur(6px);
            transition: background .2s ease, border-color .2s ease, transform .2s ease;
        }
        .so-stat:hover { background: rgba(255, 255, 255, .16); border-color: rgba(255, 255, 255, .32); transform: translateY(-2px); }
        .so-stat i { font-size: .78rem; color: var(--so-gold-light); }
        .so-stat strong { font-size: .98rem; font-weight: 800; color: #fff; }
        .so-stat span { color: rgba(255, 255, 255, .82); }

        /* ====== Panel bagan (menumpuk di atas hero) ====== */
        .so-bagan { position: relative; margin-top: -44px; z-index: 2; }
        .so-panel {
            position: relative;
            overflow: hidden;
            padding: clamp(22px, 4vw, 42px);
            border: 1px solid var(--so-line);
            border-radius: 28px;
            background: #fff;
            box-shadow: 0 26px 60px -38px rgba(23, 64, 47, .45);
        }
        .so-panel::before {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            top: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--so-green), var(--so-green-3), var(--so-gold));
        }
        .so-panel-head { margin-bottom: 30px; }
        .so-panel-head h2 {
            margin: 0;
            font-size: clamp(1.35rem, 2.6vw, 1.85rem);
            font-weight: 800;
            letter-spacing: -.015em;
            color: var(--so-green);
        }
        .so-panel-head p {
            margin: 8px 0 0;
            max-width: 62ch;
            font-size: .88rem;
            line-height: 1.75;
            color: var(--so-muted);
        }

        /* ====== Pohon bagan ====== */
        .so-tree { display: flex; flex-direction: column; align-items: center; gap: 24px; }
        .so-tier {
            position: relative;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: stretch;
            gap: 20px 18px;
            width: 100%;
        }

        .so-person {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 220px;
            padding: 22px 16px 20px;
            border: 1px solid var(--so-line);
            border-radius: 20px;
            background: #fff;
            text-align: center;
            box-shadow: 0 12px 28px -22px rgba(23, 64, 47, .45);
            transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
        }
        .so-person:hover {
            transform: translateY(-4px);
            border-color: #c5ddcf;
            box-shadow: 0 20px 38px -22px rgba(23, 64, 47, .55);
        }

        .so-avatar {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 82px;
            height: 82px;
            margin-bottom: 14px;
            overflow: hidden;
            border: 4px solid #fff;
            border-radius: 50%;
            background: linear-gradient(140deg, #eafcf3, #d3f3e4);
            color: var(--so-green-3);
            font-size: 28px;
            box-shadow: 0 6px 16px rgba(23, 64, 47, .14);
        }
        .so-avatar img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }

        .so-role {
            display: block;
            margin-bottom: 6px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .1em;
            text-transform: uppercase;
            line-height: 1.5;
            color: var(--so-green-3);
            overflow-wrap: anywhere;
        }
        .so-person h3 {
            margin: 0;
            font-size: .98rem;
            font-weight: 800;
            line-height: 1.35;
            color: var(--so-ink);
            overflow-wrap: anywhere;
        }

        /* Pimpinan puncak */
        .so-person.is-top {
            width: 300px;
            padding: 28px 22px 24px;
            border: 0;
            background: linear-gradient(140deg, var(--so-green), var(--so-green-3));
            box-shadow: 0 24px 46px -22px rgba(23, 64, 47, .7);
        }
        .so-person.is-top:hover { box-shadow: 0 28px 52px -22px rgba(23, 64, 47, .8); }
        .so-person.is-top .so-avatar {
            width: 96px;
            height: 96px;
            border-color: rgba(255, 255, 255, .3);
            background: linear-gradient(140deg, #d99a2b, var(--so-gold));
            color: #fff;
            font-size: 32px;
        }
        .so-person.is-top .so-role { color: var(--so-gold-light); font-size: 10.5px; }
        .so-person.is-top h3 { color: #fff; font-size: 1.12rem; }

        /* Garis penghubung bagan (hanya layar lebar agar rapi) */
        @media (min-width: 1140px) {
            .so-tree { gap: 0; }
            .so-tier { padding-top: 28px; }
            .so-tree > .so-tier:first-child { padding-top: 0; }

            .so-tier:not(:first-child)::before {
                content: "";
                position: absolute;
                top: 0;
                left: 50%;
                width: 2px;
                background: var(--so-line);
                transform: translateX(-50%);
            }
            .so-tier:not(.is-multi)::before { height: 28px; }
            .so-tier.is-multi::before { height: 14px; }

            .so-tier.is-multi:not(:first-child)::after {
                content: "";
                position: absolute;
                top: 14px;
                left: 50%;
                width: var(--so-branch-w, 0px);
                height: 2px;
                background: var(--so-line);
                transform: translateX(-50%);
            }

            .so-person::before {
                content: "";
                position: absolute;
                top: -14px;
                left: 50%;
                width: 2px;
                height: 14px;
                background: var(--so-line);
                transform: translateX(-50%);
            }
            .so-tree > .so-tier:first-child .so-person::before,
            .so-tier:not(.is-multi) .so-person::before,
            .so-tier.is-grid .so-person:nth-child(n+5)::before { display: none; }
        }

        .so-empty {
            padding: 30px 16px 18px;
            text-align: center;
            font-size: .88rem;
            color: var(--so-muted);
        }
        .so-empty span {
            display: grid;
            place-items: center;
            width: 54px;
            height: 54px;
            margin: 0 auto 12px;
            border-radius: 16px;
            background: #eef6f1;
            color: #8bb7a0;
            font-size: 18px;
        }

        /* ====== Section umum ====== */
        .so-sec { padding: 54px 0 0; }
        .so-sec-head { max-width: 680px; margin-bottom: 26px; }
        .so-sec-head h2 {
            margin: 0 0 8px;
            font-size: clamp(1.4rem, 2.6vw, 1.95rem);
            font-weight: 800;
            letter-spacing: -.015em;
            line-height: 1.3;
            color: var(--so-green);
        }
        .so-sec-head p { margin: 0; font-size: .9rem; line-height: 1.75; color: var(--so-muted); }

        /* ====== Ketua jenjang ====== */
        .so-jenjang { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 22px; }
        .so-jj {
            overflow: hidden;
            border: 1px solid var(--so-line);
            border-radius: 22px;
            background: #fff;
            text-align: center;
            box-shadow: 0 14px 34px -24px rgba(23, 64, 47, .45);
            transition: transform .25s ease, box-shadow .25s ease;
        }
        .so-jj:hover { transform: translateY(-4px); box-shadow: 0 24px 42px -24px rgba(23, 64, 47, .55); }
        .so-jj-head {
            padding: 22px 16px 50px;
            background: linear-gradient(140deg, var(--so-green), var(--so-green-3));
            color: #fff;
        }
        .so-jj-head b { display: block; font-size: 1.45rem; font-weight: 800; line-height: 1.2; }
        .so-jj-head small { display: block; margin-top: 5px; font-size: .78rem; line-height: 1.45; color: rgba(255, 255, 255, .82); }
        .so-jj-body { padding: 0 16px 22px; }
        .so-jj .so-avatar { width: 84px; height: 84px; margin: -42px auto 12px; }
        .so-jj h3 { margin: 0 0 8px; font-size: .98rem; font-weight: 800; line-height: 1.35; color: var(--so-ink); overflow-wrap: anywhere; }
        .so-jj-tag {
            display: inline-block;
            padding: 5px 14px;
            border-radius: 999px;
            background: #eef6f1;
            color: var(--so-green-3);
            font-size: 11.5px;
            font-weight: 700;
        }

        /* ====== Bidang pelayanan ====== */
        .so-bidang { counter-reset: so-bidang; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 22px; }
        .so-bidang-item {
            counter-increment: so-bidang;
            position: relative;
            overflow: hidden;
            display: grid;
            grid-template-columns: 52px minmax(0, 1fr);
            gap: 16px;
            align-items: start;
            padding: 24px 22px;
            border: 1px solid var(--so-line);
            border-radius: 22px;
            background: #fff;
            box-shadow: 0 14px 34px -26px rgba(23, 64, 47, .45);
            transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
        }
        .so-bidang-item::before {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            top: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--so-green-3), var(--so-gold));
            transform: scaleX(0);
            transform-origin: left;
            transition: transform .3s ease;
        }
        .so-bidang-item:hover {
            transform: translateY(-4px);
            border-color: #cfe3d7;
            box-shadow: 0 22px 42px -26px rgba(23, 64, 47, .55);
        }
        .so-bidang-item:hover::before { transform: scaleX(1); }
        .so-bidang-no {
            position: absolute;
            top: 14px;
            right: 16px;
            font-size: 1.5rem;
            font-weight: 800;
            line-height: 1;
            letter-spacing: -.04em;
            color: rgba(23, 64, 47, .08);
            pointer-events: none;
        }
        .so-bidang-no::before { content: counter(so-bidang, decimal-leading-zero); }
        .so-bidang-ico {
            display: grid;
            place-items: center;
            width: 52px;
            height: 52px;
            border: 1px solid #d9ebe1;
            border-radius: 16px;
            background: #eef6f1;
            color: var(--so-green-3);
            font-size: 19px;
            transition: background .25s ease, color .25s ease;
        }
        .so-bidang-item:hover .so-bidang-ico {
            background: linear-gradient(140deg, var(--so-green), var(--so-green-3));
            color: #fff;
        }
        .so-bidang-item h3 {
            margin: 2px 30px 6px 0;
            font-size: 1rem;
            font-weight: 800;
            line-height: 1.4;
            color: var(--so-green);
            overflow-wrap: anywhere;
        }
        .so-bidang-item p { margin: 0; font-size: .85rem; line-height: 1.7; color: var(--so-muted); overflow-wrap: anywhere; }

        /* ====== CTA ====== */
        .so-cta-sec { padding: 54px 0 0; }
        .so-cta {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            padding: clamp(26px, 4vw, 44px);
            border-radius: 28px;
            background: linear-gradient(135deg, var(--so-green), var(--so-green-3));
            color: #fff;
            box-shadow: 0 26px 54px -30px rgba(23, 64, 47, .7);
        }
        .so-cta::after {
            content: "";
            position: absolute;
            right: -80px;
            top: -80px;
            width: 260px;
            height: 260px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(243, 217, 160, .22), transparent 70%);
            pointer-events: none;
        }
        .so-cta > * { position: relative; z-index: 1; }
        .so-cta h2 { margin: 0 0 8px; font-size: clamp(1.25rem, 2.4vw, 1.75rem); font-weight: 800; color: #fff; }
        .so-cta p { margin: 0; max-width: 540px; font-size: .9rem; line-height: 1.75; color: rgba(255, 255, 255, .82); }
        .so-cta-actions { display: flex; flex-wrap: wrap; gap: 10px; }
        .so-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 12px 24px;
            border-radius: 999px;
            font-size: .82rem;
            font-weight: 700;
            text-decoration: none;
            transition: transform .2s ease, background .2s ease, box-shadow .2s ease;
        }
        .so-btn-primary { background: var(--so-gold-light); color: #3b2a0c; }
        .so-btn-primary:hover { background: #fff; transform: translateY(-2px); box-shadow: 0 12px 24px rgba(0, 0, 0, .16); }
        .so-btn-ghost { border: 1px solid rgba(255, 255, 255, .3); background: rgba(255, 255, 255, .1); color: #fff; }
        .so-btn-ghost:hover { background: rgba(255, 255, 255, .18); transform: translateY(-2px); }
        .so-btn:focus-visible, .so-stat:focus-visible, .so-crumb a:focus-visible { outline: 3px solid var(--so-gold-light); outline-offset: 2px; }

        /* ====== Responsif ====== */
        @media (max-width: 1024px) {
            .so-jenjang { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 920px) {
            .so-jenjang { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .so-bidang { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 640px) {
            .so-wrap { width: min(1200px, 92%); }
            .so-hero { padding: 30px 0 70px; }
            .so-hero h1 { font-size: clamp(1.6rem, 7vw, 2.1rem); }
            .so-stats { gap: 8px; }
            .so-stat { padding: 8px 12px; font-size: .72rem; }
            .so-bagan { margin-top: -36px; }
            .so-panel { padding: 22px 16px; border-radius: 22px; }
            .so-panel-head { margin-bottom: 22px; }
            .so-tree { gap: 18px; }
            .so-tier { gap: 16px; }
            .so-person, .so-person.is-top { width: 100%; max-width: 360px; padding: 20px 16px; }
            .so-person.is-top .so-avatar { width: 84px; height: 84px; font-size: 28px; }
            .so-sec { padding-top: 42px; }
            .so-cta-sec { padding-top: 42px; }
            .so-cta { padding: 26px 20px; border-radius: 22px; }
            .so-cta-actions { width: 100%; }
            .so-btn { flex: 1 1 100%; }
        }
        @media (max-width: 600px) {
            .so-jenjang, .so-bidang { grid-template-columns: 1fr; }
        }
        @media (prefers-reduced-motion: reduce) {
            .so-person, .so-jj, .so-bidang-item, .so-bidang-ico, .so-bidang-item::before, .so-stat, .so-btn { transition: none; }
            .so-person:hover, .so-jj:hover, .so-bidang-item:hover, .so-stat:hover, .so-btn:hover { transform: none; }
        }
    </style>

    <div class="so-page">
        {{-- ============ HERO ============ --}}
        <header class="so-hero">
            <div class="so-wrap">
                <nav class="so-crumb" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Profil</span>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Struktur Organisasi</span>
                </nav>

                <div class="so-eyebrow">Pondok Pesantren Babul Hasanah</div>
                <h1>Berkhidmat dengan <span>penuh amanah.</span></h1>
                <p>
                    Para pengasuh dan pengurus yang berkhidmat menjaga, membimbing, dan mengelola pesantren
                    dengan penuh amanah.
                </p>

                <div class="so-stats">
                    <a href="#bagan" class="so-stat">
                        <i class="fa-solid fa-sitemap"></i>
                        <strong>{{ $jumlahPengurus }}</strong>
                        <span>Pengurus</span>
                    </a>
                    @if ($jenjang->isNotEmpty())
                        <a href="#jenjang" class="so-stat">
                            <i class="fa-solid fa-graduation-cap"></i>
                            <strong>{{ $jenjang->count() }}</strong>
                            <span>Ketua Jenjang</span>
                        </a>
                    @endif
                    @if ($bidang->isNotEmpty())
                        <a href="#bidang" class="so-stat">
                            <i class="fa-solid fa-people-group"></i>
                            <strong>{{ $bidang->count() }}</strong>
                            <span>Bidang Pelayanan</span>
                        </a>
                    @endif
                </div>
            </div>
        </header>

        {{-- ============ BAGAN KEPENGURUSAN ============ --}}
        <section class="so-bagan" id="bagan">
            <div class="so-wrap">
                <div class="so-panel">
                    <div class="so-panel-head">
                        <div class="so-eyebrow">Kepengurusan</div>
                        <h2>Susunan pengurus pesantren</h2>
                        <p>Struktur kepengurusan dari pimpinan puncak hingga pengurus di setiap tingkatan.</p>
                    </div>

                    @if ($bagan->isNotEmpty())
                        <div class="so-tree">
                            @foreach ($levelBagan as $depth => $nodes)
                                @php
                                    $tierCount = count($nodes);
                                    $branchWidth = (min($tierCount, 4) - 1) * 238;
                                @endphp
                                <div @class([
                                        'so-tier',
                                        'is-multi' => $tierCount > 1,
                                        'is-grid' => $tierCount > 4,
                                    ])
                                    @if ($tierCount > 1) style="--so-branch-w: {{ $branchWidth }}px" @endif>
                                    @foreach ($nodes as $node)
                                        <article class="so-person {{ $depth === 0 ? 'is-top' : '' }}">
                                            <div class="so-avatar">
                                                <i class="fa-solid {{ $node->ikon ?: ($depth === 0 ? 'fa-user-tie' : 'fa-user') }}"></i>
                                                @if ($node->foto_url)
                                                    <img src="{{ $node->foto_url }}" alt="{{ $node->nama }}" loading="lazy">
                                                @endif
                                            </div>
                                            <span class="so-role">{{ $node->jabatan }}</span>
                                            <h3>{{ $node->nama }}</h3>
                                        </article>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="so-empty">
                            <span><i class="fa-solid fa-sitemap"></i></span>
                            Susunan pengurus belum diisi.
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- ============ KETUA TIAP JENJANG ============ --}}
        @if ($jenjang->isNotEmpty())
            <section class="so-sec" id="jenjang">
                <div class="so-wrap">
                    <div class="so-sec-head">
                        <div class="so-eyebrow">Jenjang Pendidikan</div>
                        <h2>Ketua jenjang pendidikan</h2>
                        <p>
                            {{ $jenjang->count() }} jenjang dan program pendidikan di bawah naungan Yayasan Pondok
                            Pesantren Babul Hasanah (PPBH), masing-masing dipimpin seorang ketua.
                        </p>
                    </div>

                    <div class="so-jenjang">
                        @foreach ($jenjang as $j)
                            @php($fotoJenjang = $j->foto_profil_url ?: $j->foto_url)
                            <article class="so-jj">
                                <div class="so-jj-head">
                                    <b>{{ $j->kode }}</b>
                                    @if ($j->keterangan)
                                        <small>{{ $j->keterangan }}</small>
                                    @endif
                                </div>
                                <div class="so-jj-body">
                                    <div class="so-avatar">
                                        <i class="fa-solid {{ $j->ikon ?: 'fa-user-tie' }}"></i>
                                        @if ($fotoJenjang)
                                            <img src="{{ $fotoJenjang }}" alt="{{ $j->nama }}" loading="lazy">
                                        @endif
                                    </div>
                                    <h3>{{ $j->nama }}</h3>
                                    <span class="so-jj-tag">Ketua {{ $j->kode }}</span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ============ BIDANG & SEKSI ============ --}}
        @if ($bidang->isNotEmpty())
            <section class="so-sec" id="bidang">
                <div class="so-wrap">
                    <div class="so-sec-head">
                        <div class="so-eyebrow">Bidang &amp; Seksi</div>
                        <h2>Bidang pelayanan pesantren</h2>
                        <p>Setiap bidang memiliki peran penting dalam menunjang kegiatan belajar dan kehidupan santri.</p>
                    </div>

                    <div class="so-bidang">
                        @foreach ($bidang as $b)
                            <article class="so-bidang-item">
                                <span class="so-bidang-no" aria-hidden="true"></span>
                                <div class="so-bidang-ico"><i class="fa-solid {{ $b->ikon ?: 'fa-circle-check' }}"></i></div>
                                <div>
                                    <h3>{{ $b->nama }}</h3>
                                    @if ($b->keterangan)
                                        <p>{{ $b->keterangan }}</p>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ============ CTA ============ --}}
        <section class="so-cta-sec" id="kontak">
            <div class="so-wrap">
                <div class="so-cta">
                    <div>
                        <h2>Ada yang ingin ditanyakan kepada pengurus?</h2>
                        <p>Hubungi kami untuk informasi pendaftaran, kunjungan santri, atau kerja sama.</p>
                    </div>
                    <div class="so-cta-actions">
                        <a href="{{ route('kontak') }}" class="so-btn so-btn-primary">
                            Hubungi kami <i class="fa-solid fa-arrow-right"></i>
                        </a>
                        <a href="{{ route('pendaftaran.index') }}" class="so-btn so-btn-ghost">
                            Info Pendaftaran
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
