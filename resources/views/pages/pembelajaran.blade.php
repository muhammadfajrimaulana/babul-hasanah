@extends('layouts.app')

@section('title', 'Pembelajaran - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        // $konten disiapkan di Public\ProfilController@pembelajaran.
        $kv = fn (string $key, string $default = '') => $konten[$key] ?? $default;

        $baris = function (string $key, int $parts = 2) use ($kv): array {
            $raw = (string) $kv($key);
            $hasil = [];

            foreach (preg_split('/\R+/', $raw) ?: [] as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }

                $cells = array_map('trim', explode('|', $line, $parts));
                $hasil[] = array_pad($cells, $parts, '');
            }

            return $hasil;
        };

        $heroEyebrow = $kv('pembelajaran_hero_eyebrow', 'Pondok Pesantren Babul Hasanah');
        $heroTitle = $kv('pembelajaran_hero_title', 'Belajar bertahap,');
        $heroAccent = $kv('pembelajaran_hero_title_accent', 'dari kitab hingga akhlak.');
        $heroDesc = $kv('pembelajaran_hero_desc', 'Kurikulum terpadu yang memadukan tradisi keilmuan salaf, pembinaan akhlak, dan kegiatan penunjang untuk membentuk santri berilmu dan beradab.');

        // ===== Jalur belajar =====
        $jalurHeading = $kv('pembelajaran_jalur_heading', 'Pembelajaran dan kajian kitab kuning');
        $jalurDesc = $kv('pembelajaran_jalur_desc');
        $jalurIkon = ['fa-book-open', 'fa-school', 'fa-hand-holding-heart'];
        $jalur = [];

        foreach ($baris('pembelajaran_jalur', 2) as $i => $row) {
            $jalur[] = [
                'ikon' => $jalurIkon[$i % count($jalurIkon)],
                'judul' => $row[0],
                'ket' => $row[1],
            ];
        }

        // ===== Kajian & kitab =====
        $kajianHeading = $kv('pembelajaran_kajian_heading', 'Ilmu yang dipelajari santri');
        $kajianDesc = $kv('pembelajaran_kajian_desc');
        $kajianIkon = ['fa-spell-check', 'fa-scale-balanced', 'fa-star-and-crescent', 'fa-heart-pulse', 'fa-scroll', 'fa-book-quran'];
        $kajian = [];

        foreach ($baris('pembelajaran_kajian', 3) as $i => $row) {
            $kajian[] = [
                'ikon' => $kajianIkon[$i % count($kajianIkon)],
                'judul' => $row[0],
                'ket' => $row[1],
                'kitab' => array_values(array_filter(array_map('trim', explode(',', $row[2])))),
            ];
        }

        // ===== Metode =====
        $metodeHeading = $kv('pembelajaran_metode_heading', 'Cara santri belajar');
        $metodeDesc = $kv('pembelajaran_metode_desc');
        $metodeIkon = ['fa-user-group', 'fa-chalkboard-user', 'fa-brain', 'fa-comments'];
        $metode = [];

        foreach ($baris('pembelajaran_metode', 2) as $i => $row) {
            $metode[] = [
                'ikon' => $metodeIkon[$i % count($metodeIkon)],
                'judul' => $row[0],
                'ket' => $row[1],
            ];
        }

        // ===== CTA =====
        $ctaTitle = $kv('pembelajaran_cta_title', 'Siap belajar bersama kami?');
        $ctaDesc = $kv('pembelajaran_cta_desc', 'Mulai langkah pertama menuju ilmu yang bermanfaat dan akhlak yang mulia.');
        $ctaButton = $kv('pembelajaran_cta_button', 'Daftar online');
        $ctaUrl = $kv('pembelajaran_cta_url', '/pendaftaran');
        $ctaHref = str_starts_with($ctaUrl, 'http') ? $ctaUrl : url($ctaUrl);
    @endphp

    <style>
        .pm-page {
            --pm-green: #17402f;
            --pm-green-2: #1d4d3a;
            --pm-green-3: #25684d;
            --pm-gold: #b7791f;
            --pm-gold-light: #f3d9a0;
            --pm-cream: #f3f1ea;
            --pm-paper: #fbfaf6;
            --pm-ink: #1f2a24;
            --pm-muted: #66716b;
            --pm-line: #e4e0d4;
            color: var(--pm-ink);
            font-family: 'Poppins', system-ui, sans-serif;
            background: linear-gradient(180deg, var(--pm-cream) 0%, var(--pm-paper) 42%, var(--pm-cream) 100%);
            padding-bottom: 56px;
        }
        .pm-page *, .pm-page *::before, .pm-page *::after { box-sizing: border-box; }
        /* Lebar konten mengikuti halaman Sejarah & Visi-Misi: desktop 90%, mobile 92%. */
        .pm-wrap { width: min(1200px, 90%); margin-inline: auto; }

        /* ====== Hero ====== */
        .pm-hero {
            position: relative;
            overflow: hidden;
            padding: 40px 0 78px;
            color: #fff;
            background: linear-gradient(135deg, #143a2a 0%, var(--pm-green) 45%, var(--pm-green-3) 100%);
        }
        .pm-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, .12) 1px, transparent 1px);
            background-size: 24px 24px;
            opacity: .45;
            -webkit-mask-image: radial-gradient(ellipse at 50% 20%, #000, transparent 78%);
            mask-image: radial-gradient(ellipse at 50% 20%, #000, transparent 78%);
        }
        .pm-hero::after {
            content: "";
            position: absolute;
            right: -120px;
            top: -150px;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(243, 217, 160, .18), transparent 70%);
        }
        .pm-hero .pm-wrap { position: relative; z-index: 1; }
        .pm-crumb {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-bottom: 26px;
            font-size: 12.5px;
            color: rgba(255, 255, 255, .7);
        }
        .pm-crumb a { color: #fff; text-decoration: none; }
        .pm-crumb a:hover { color: var(--pm-gold-light); }
        .pm-crumb i { font-size: 9px; opacity: .6; }

        .pm-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: var(--pm-gold-light);
        }
        .pm-eyebrow::before { content: ""; width: 24px; height: 2px; background: currentColor; }
        .pm-eyebrow.dark { color: var(--pm-green-3); }

        .pm-hero h1 {
            margin: 0 0 14px;
            max-width: 720px;
            font-size: clamp(1.65rem, 3.6vw, 2.55rem);
            font-weight: 800;
            line-height: 1.22;
            letter-spacing: -.02em;
            color: #fff;
        }
        .pm-hero h1 span { color: var(--pm-gold-light); }
        .pm-hero p {
            margin: 0;
            max-width: 58ch;
            font-size: .95rem;
            line-height: 1.8;
            color: rgba(255, 255, 255, .82);
        }

        /* ====== Isi utama ====== */
        .pm-main { position: relative; margin-top: -42px; z-index: 2; }
        .pm-stack { display: flex; flex-direction: column; gap: 28px; }

        .pm-card {
            position: relative;
            overflow: hidden;
            padding: clamp(22px, 4vw, 42px);
            border: 1px solid var(--pm-line);
            border-radius: 26px;
            background: #fff;
            box-shadow: 0 26px 60px -38px rgba(23, 64, 47, .45);
        }
        .pm-card::before {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            top: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--pm-green), var(--pm-green-3), var(--pm-gold));
        }

        .pm-head { max-width: 680px; margin-bottom: 24px; }
        .pm-head h2 {
            margin: 0 0 8px;
            font-size: clamp(1.25rem, 2.4vw, 1.65rem);
            font-weight: 800;
            line-height: 1.35;
            letter-spacing: -.01em;
            color: var(--pm-ink);
        }
        .pm-head p {
            margin: 0;
            font-size: .88rem;
            line-height: 1.85;
            color: var(--pm-muted);
        }

        /* ====== Jalur belajar ====== */
        .pm-jalur-grid {
            display: grid;
            gap: 18px;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        }
        .pm-jalur-item {
            position: relative;
            padding: 24px 22px;
            border-radius: 20px;
            border: 1px solid var(--pm-line);
            background: var(--pm-paper);
            transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
        }
        .pm-jalur-item:hover {
            transform: translateY(-3px);
            border-color: #cfe0d6;
            box-shadow: 0 16px 30px -24px rgba(23, 64, 47, .5);
        }
        .pm-ico {
            display: grid;
            place-items: center;
            width: 46px;
            height: 46px;
            margin-bottom: 14px;
            border-radius: 14px;
            background: #eef6f1;
            color: var(--pm-green-3);
            font-size: 1.05rem;
        }
        .pm-no {
            position: absolute;
            right: 18px;
            top: 10px;
            font-size: 2.5rem;
            font-weight: 800;
            line-height: 1;
            color: rgba(23, 64, 47, .08);
        }
        .pm-jalur-item h3,
        .pm-metode-item h3,
        .pm-kajian-item h3 {
            margin: 0 0 6px;
            font-size: .98rem;
            font-weight: 800;
            line-height: 1.4;
            color: var(--pm-ink);
        }
        .pm-jalur-item p,
        .pm-metode-item p,
        .pm-kajian-item p {
            margin: 0;
            font-size: .82rem;
            line-height: 1.75;
            color: var(--pm-muted);
        }

        /* ====== Kajian & kitab ====== */
        .pm-kajian-grid {
            display: grid;
            gap: 18px;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        }
        .pm-kajian-item {
            padding: 22px 20px;
            border-radius: 20px;
            border: 1px solid var(--pm-line);
            background: #fff;
            transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
        }
        .pm-kajian-item:hover {
            transform: translateY(-3px);
            border-color: #cfe0d6;
            box-shadow: 0 16px 30px -24px rgba(23, 64, 47, .5);
        }
        .pm-kajian-top { display: flex; align-items: center; gap: 12px; margin-bottom: 10px; }
        .pm-kajian-top .pm-ico { margin-bottom: 0; flex: 0 0 42px; width: 42px; height: 42px; }
        .pm-kajian-top h3 { margin: 0; }
        .pm-kitab { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .pm-kitab span {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 999px;
            background: #eef6f1;
            color: var(--pm-green);
            font-size: .72rem;
            font-weight: 600;
            line-height: 1.4;
        }

        /* ====== Metode ====== */
        .pm-metode-grid {
            display: grid;
            gap: 18px;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        }
        .pm-metode-item {
            position: relative;
            padding: 22px 20px;
            border-radius: 20px;
            border: 1px solid var(--pm-line);
            background: var(--pm-paper);
            transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
        }
        .pm-metode-item:hover {
            transform: translateY(-3px);
            border-color: #cfe0d6;
            box-shadow: 0 16px 30px -24px rgba(23, 64, 47, .5);
        }
        .pm-metode-no {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 34px;
            height: 26px;
            margin-bottom: 12px;
            padding: 0 8px;
            border-radius: 9px;
            background: linear-gradient(135deg, var(--pm-green), var(--pm-green-3));
            color: var(--pm-gold-light);
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .04em;
        }

        /* ====== CTA ====== */
        .pm-cta {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: clamp(24px, 4vw, 40px);
            border-radius: 26px;
            color: #fff;
            background: linear-gradient(135deg, var(--pm-green), var(--pm-green-2));
            box-shadow: 0 24px 50px -30px rgba(23, 64, 47, .6);
        }
        .pm-cta::after {
            content: "";
            position: absolute;
            right: -70px;
            bottom: -100px;
            width: 250px;
            height: 250px;
            border-radius: 50%;
            border: 38px solid rgba(255, 255, 255, .05);
        }
        .pm-cta > * { position: relative; z-index: 1; }
        .pm-cta h2 {
            margin: 0 0 6px;
            max-width: 28ch;
            font-size: clamp(1.15rem, 2.4vw, 1.5rem);
            font-weight: 800;
            line-height: 1.35;
            color: #fff;
        }
        .pm-cta p {
            margin: 0;
            max-width: 52ch;
            font-size: .82rem;
            line-height: 1.7;
            color: rgba(255, 255, 255, .82);
        }
        .pm-cta-btn {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 12px 22px;
            border-radius: 999px;
            background: var(--pm-gold-light);
            color: var(--pm-green);
            font-size: .82rem;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: transform .2s ease, box-shadow .2s ease, background .2s ease;
        }
        .pm-cta-btn i { font-size: .75rem; transition: transform .2s ease; }
        .pm-cta-btn:hover {
            background: #fff;
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, .18);
        }
        .pm-cta-btn:hover i { transform: translateX(3px); }

        @media (max-width: 640px) {
            .pm-wrap { width: min(1200px, 92%); }
            .pm-hero { padding: 30px 0 64px; }
            .pm-main { margin-top: -34px; }
            .pm-stack { gap: 22px; }
            .pm-card { padding: 22px 18px; border-radius: 20px; }
            .pm-cta { padding: 24px 18px; border-radius: 20px; }
            .pm-jalur-grid,
            .pm-kajian-grid,
            .pm-metode-grid { grid-template-columns: 1fr; }
            .pm-cta-btn { width: 100%; justify-content: center; }
        }
    </style>

    <div class="pm-page">
        <header class="pm-hero">
            <div class="pm-wrap">
                <nav class="pm-crumb" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Profil</span>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Pembelajaran</span>
                </nav>

                <div class="pm-eyebrow">{{ $heroEyebrow }}</div>
                <h1>{{ $heroTitle }} <span>{{ $heroAccent }}</span></h1>
                <p>{{ $heroDesc }}</p>
            </div>
        </header>

        <main class="pm-main">
            <div class="pm-wrap">
                <div class="pm-stack">

                    {{-- ============ JALUR BELAJAR ============ --}}
                    @if (count($jalur) > 0 || $jalurDesc !== '')
                        <section class="pm-card" id="jalur" aria-labelledby="jalur-title">
                            <div class="pm-head">
                                <div class="pm-eyebrow dark">Sistem Pembelajaran</div>
                                <h2 id="jalur-title">{{ $jalurHeading }}</h2>
                                @if ($jalurDesc !== '')
                                    <p>{{ $jalurDesc }}</p>
                                @endif
                            </div>

                            @if (count($jalur) > 0)
                                <div class="pm-jalur-grid">
                                    @foreach ($jalur as $j)
                                        <article class="pm-jalur-item">
                                            <span class="pm-no">{{ sprintf('%02d', $loop->iteration) }}</span>
                                            <span class="pm-ico"><i class="fa-solid {{ $j['ikon'] }}"></i></span>
                                            <h3>{{ $j['judul'] }}</h3>
                                            @if ($j['ket'] !== '')
                                                <p>{{ $j['ket'] }}</p>
                                            @endif
                                        </article>
                                    @endforeach
                                </div>
                            @endif
                        </section>
                    @endif

                    {{-- ============ KAJIAN & KITAB ============ --}}
                    @if (count($kajian) > 0)
                        <section class="pm-card" id="kajian" aria-labelledby="kajian-title">
                            <div class="pm-head">
                                <div class="pm-eyebrow dark">Kajian &amp; Kitab</div>
                                <h2 id="kajian-title">{{ $kajianHeading }}</h2>
                                @if ($kajianDesc !== '')
                                    <p>{{ $kajianDesc }}</p>
                                @endif
                            </div>

                            <div class="pm-kajian-grid">
                                @foreach ($kajian as $k)
                                    <article class="pm-kajian-item">
                                        <div class="pm-kajian-top">
                                            <span class="pm-ico"><i class="fa-solid {{ $k['ikon'] }}"></i></span>
                                            <h3>{{ $k['judul'] }}</h3>
                                        </div>
                                        @if ($k['ket'] !== '')
                                            <p>{{ $k['ket'] }}</p>
                                        @endif
                                        @if (count($k['kitab']) > 0)
                                            <div class="pm-kitab">
                                                @foreach ($k['kitab'] as $kitab)
                                                    <span><i class="fa-solid fa-book-open-reader" style="margin-right:5px;font-size:.62rem"></i>{{ $kitab }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    {{-- ============ METODE ============ --}}
                    @if (count($metode) > 0)
                        <section class="pm-card" id="metode" aria-labelledby="metode-title">
                            <div class="pm-head">
                                <div class="pm-eyebrow dark">Metode Pembelajaran</div>
                                <h2 id="metode-title">{{ $metodeHeading }}</h2>
                                @if ($metodeDesc !== '')
                                    <p>{{ $metodeDesc }}</p>
                                @endif
                            </div>

                            <div class="pm-metode-grid">
                                @foreach ($metode as $m)
                                    <article class="pm-metode-item">
                                        <span class="pm-metode-no">{{ sprintf('%02d', $loop->iteration) }}</span>
                                        <h3>{{ $m['judul'] }}</h3>
                                        @if ($m['ket'] !== '')
                                            <p>{{ $m['ket'] }}</p>
                                        @endif
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    {{-- ============ CTA ============ --}}
                    <section class="pm-cta" aria-label="Pendaftaran Santri Baru">
                        <div>
                            <h2>{{ $ctaTitle }}</h2>
                            @if ($ctaDesc !== '')
                                <p>{{ $ctaDesc }}</p>
                            @endif
                        </div>
                        <a href="{{ $ctaHref }}" class="pm-cta-btn">
                            {{ $ctaButton }} <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </section>

                </div>
            </div>
        </main>
    </div>
@endsection
