@extends('layouts.app')

@section('title', 'Visi & Misi - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        // $konten disiapkan di Public\ProfilController@visiMisi.
        $kv = fn (string $key, string $default = '') => $konten[$key] ?? $default;

        $baris = function (string $key, string $default = '') use ($kv): array {
            $raw = (string) $kv($key, $default);
            $hasil = [];

            foreach (preg_split('/\R+/', $raw) ?: [] as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }

                $bagian = array_map('trim', explode('|', $line, 2));
                $hasil[] = [$bagian[0], $bagian[1] ?? ''];
            }

            return $hasil;
        };

        $heroEyebrow = $kv('visi_page_hero_eyebrow', 'Pondok Pesantren Babul Hasanah');
        $heroTitle = $kv('visi_page_hero_title', 'Cita-cita yang jelas,');
        $heroAccent = $kv('visi_page_hero_title_accent', 'langkah yang nyata.');
        $heroDesc = $kv('visi_page_hero_desc', 'Landasan kami dalam membangun generasi unggul, berilmu, dan berakhlak mulia: dari visi, misi, hingga nilai yang kami tanamkan setiap hari.');

        $visiHeading = $kv('visi_page_visi_heading', 'Arah yang kami tuju bersama');
        $visiDesc = $kv('visi_page_visi_desc', 'Visi menjadi kompas seluruh kegiatan pendidikan, pembinaan, dan pengabdian di Babul Hasanah.');
        $visi = $kv('visi_page_visi', 'Membangun Generasi Unggul dalam Penguasaan Kitab Kuning, Berakhlak Mulia, dan Berwawasan Luas.');

        $misiHeading = $kv('visi_page_misi_heading', 'Misi pondok pesantren');
        $misiDesc = $kv('visi_page_misi_desc', 'Untuk mewujudkan visi tersebut, kami menjalankan misi berikut dengan penuh komitmen.');
        $misi = $baris('visi_page_misi');

        $nilaiHeading = $kv('visi_page_nilai_heading', 'Nilai-nilai utama');
        $nilaiDesc = $kv('visi_page_nilai_desc', 'Pegangan yang kami tanamkan dalam keseharian santri.');
        $nilaiIkon = ['fa-book-quran', 'fa-heart', 'fa-hands-holding-circle', 'fa-people-group'];
        $nilai = [];

        foreach ($baris('visi_page_nilai') as $i => $row) {
            $nilai[] = [$nilaiIkon[$i] ?? 'fa-circle-dot', $row[0], $row[1]];
        }

        $bab5Body = $kv('visi_page_bab5_body');
        $bab5Paras = array_values(array_filter(array_map('trim', preg_split('/\R+/', $bab5Body) ?: [])));

        $mottoLabel = $kv('visi_page_motto_label', 'Motto Pesantren');
        $motto = $kv('visi_page_motto', '“Berilmu, Beramal,');
        $mottoAccent = $kv('visi_page_motto_accent', 'Berakhlak Mulia”');
    @endphp

    <style>
        .vm-page {
            --vm-green: #17402f;
            --vm-green-2: #1d4d3a;
            --vm-green-3: #25684d;
            --vm-gold: #b7791f;
            --vm-gold-light: #f3d9a0;
            --vm-cream: #f3f1ea;
            --vm-paper: #fbfaf6;
            --vm-ink: #1f2a24;
            --vm-muted: #66716b;
            --vm-line: #e4e0d4;
            color: var(--vm-ink);
            font-family: 'Poppins', system-ui, sans-serif;
            background: linear-gradient(180deg, var(--vm-cream) 0%, var(--vm-paper) 42%, var(--vm-cream) 100%);
            padding-bottom: 56px;
        }
        .vm-page *, .vm-page *::before, .vm-page *::after { box-sizing: border-box; }
        /* Lebar konten mengikuti halaman Sejarah: desktop 90%, mobile 92%. */
        .vm-wrap { width: min(1200px, 90%); margin-inline: auto; }

        /* ====== Hero ====== */
        .vm-hero {
            position: relative;
            overflow: hidden;
            padding: 40px 0 78px;
            color: #fff;
            background: linear-gradient(135deg, #143a2a 0%, var(--vm-green) 45%, var(--vm-green-3) 100%);
        }
        .vm-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, .12) 1px, transparent 1px);
            background-size: 24px 24px;
            opacity: .45;
            -webkit-mask-image: radial-gradient(ellipse at 50% 20%, #000, transparent 78%);
            mask-image: radial-gradient(ellipse at 50% 20%, #000, transparent 78%);
        }
        .vm-hero::after {
            content: "";
            position: absolute;
            right: -120px;
            top: -150px;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(243, 217, 160, .18), transparent 70%);
        }
        .vm-hero .vm-wrap { position: relative; z-index: 1; }
        .vm-crumb {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-bottom: 26px;
            font-size: 12.5px;
            color: rgba(255, 255, 255, .7);
        }
        .vm-crumb a { color: #fff; text-decoration: none; }
        .vm-crumb a:hover { color: var(--vm-gold-light); }
        .vm-crumb i { font-size: 9px; opacity: .6; }

        .vm-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: var(--vm-gold-light);
        }
        .vm-eyebrow::before { content: ""; width: 24px; height: 2px; background: currentColor; }
        .vm-eyebrow.dark { color: var(--vm-green-3); }

        .vm-hero h1 {
            margin: 0 0 14px;
            max-width: 720px;
            font-size: clamp(1.65rem, 3.6vw, 2.55rem);
            font-weight: 800;
            line-height: 1.22;
            letter-spacing: -.02em;
            color: #fff;
        }
        .vm-hero h1 span { color: var(--vm-gold-light); }
        .vm-hero p {
            margin: 0;
            max-width: 58ch;
            font-size: .95rem;
            line-height: 1.8;
            color: rgba(255, 255, 255, .82);
        }

        /* ====== Isi utama ====== */
        .vm-main { position: relative; margin-top: -42px; z-index: 2; }
        .vm-stack { display: flex; flex-direction: column; gap: 34px; }

        .vm-card {
            position: relative;
            overflow: hidden;
            padding: clamp(22px, 4vw, 46px);
            border: 1px solid var(--vm-line);
            border-radius: 26px;
            background: #fff;
            box-shadow: 0 26px 60px -38px rgba(23, 64, 47, .45);
        }
        .vm-card::before {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            top: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--vm-green), var(--vm-green-3), var(--vm-gold));
        }

        .vm-head { max-width: 640px; margin-bottom: 26px; }
        .vm-head h2 {
            margin: 0 0 8px;
            font-size: clamp(1.25rem, 2.4vw, 1.65rem);
            font-weight: 800;
            line-height: 1.35;
            letter-spacing: -.01em;
            color: var(--vm-ink);
        }
        .vm-head p {
            margin: 0;
            font-size: .88rem;
            line-height: 1.8;
            color: var(--vm-muted);
        }

        /* Visi */
        .vm-visi {
            display: grid;
            grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr);
            gap: clamp(22px, 4vw, 48px);
            align-items: center;
        }
        .vm-visi .vm-head { margin-bottom: 0; }
        .vm-quote {
            position: relative;
            padding: clamp(22px, 3vw, 34px);
            border-radius: 22px;
            border: 1px solid #dfe9e3;
            background: linear-gradient(160deg, #f7fbf8, #eef6f1);
        }
        .vm-quote i {
            display: block;
            margin-bottom: 12px;
            font-size: 1.15rem;
            color: var(--vm-green-3);
            opacity: .65;
        }
        .vm-quote p {
            margin: 0;
            font-size: clamp(1rem, 4.4vw, 1.2rem);
            font-weight: 700;
            line-height: 1.7;
            color: var(--vm-green);
        }

        /* Misi */
        .vm-grid {
            display: grid;
            gap: 18px;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        }
        .vm-misi-item {
            display: flex;
            gap: 14px;
            padding: 20px;
            border-radius: 18px;
            border: 1px solid var(--vm-line);
            background: var(--vm-paper);
            transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
        }
        .vm-misi-item:hover {
            transform: translateY(-3px);
            border-color: #cfe0d6;
            box-shadow: 0 16px 30px -24px rgba(23, 64, 47, .5);
        }
        .vm-num {
            display: grid;
            place-items: center;
            flex: 0 0 36px;
            height: 36px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--vm-green), var(--vm-green-3));
            color: var(--vm-gold-light);
            font-size: .78rem;
            font-weight: 800;
            letter-spacing: .04em;
        }
        .vm-misi-item h3,
        .vm-nilai-item h3 {
            margin: 0 0 5px;
            font-size: .92rem;
            font-weight: 800;
            line-height: 1.4;
            color: var(--vm-ink);
        }
        .vm-misi-item p,
        .vm-nilai-item p {
            margin: 0;
            font-size: .8rem;
            line-height: 1.75;
            color: var(--vm-muted);
        }

        /* Nilai */
        .vm-nilai-grid {
            display: grid;
            gap: 18px;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        }
        .vm-nilai-item {
            padding: 22px 20px;
            border-radius: 18px;
            border: 1px solid var(--vm-line);
            background: #fff;
            text-align: center;
            transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
        }
        .vm-nilai-item:hover {
            transform: translateY(-3px);
            border-color: #cfe0d6;
            box-shadow: 0 16px 30px -24px rgba(23, 64, 47, .5);
        }
        .vm-nilai-ico {
            display: grid;
            place-items: center;
            width: 48px;
            height: 48px;
            margin: 0 auto 14px;
            border-radius: 14px;
            background: #eef6f1;
            color: var(--vm-green-3);
            font-size: 1.05rem;
        }

        /* Harapan */
        .vm-harapan-card { padding: clamp(22px, 4vw, 46px); }
        .vm-prose { max-width: 880px; }
        .vm-prose p {
            margin: 0;
            font-size: .93rem;
            line-height: 1.95;
            color: #3d4a43;
        }
        .vm-prose p + p { margin-top: 1.15em; }
        .vm-prose p:first-child::first-letter {
            float: left;
            margin: .08em .12em 0 0;
            font-size: 3.1em;
            font-weight: 800;
            line-height: .86;
            color: var(--vm-green);
        }

        /* Motto */
        .vm-motto {
            position: relative;
            overflow: hidden;
            padding: clamp(28px, 5vw, 46px);
            border-radius: 26px;
            text-align: center;
            color: #fff;
            background: linear-gradient(135deg, var(--vm-green), var(--vm-green-2));
            box-shadow: 0 24px 50px -30px rgba(23, 64, 47, .6);
        }
        .vm-motto::after {
            content: "";
            position: absolute;
            right: -70px;
            bottom: -100px;
            width: 250px;
            height: 250px;
            border-radius: 50%;
            border: 38px solid rgba(255, 255, 255, .05);
        }
        .vm-motto > * { position: relative; z-index: 1; }
        .vm-motto .vm-eyebrow {
            justify-content: center;
            margin-bottom: 10px;
        }
        .vm-motto .vm-eyebrow::after { content: ""; width: 24px; height: 2px; background: currentColor; }
        .vm-motto h2 {
            margin: 0;
            font-size: clamp(1.45rem, 4vw, 2.2rem);
            font-weight: 800;
            line-height: 1.4;
            color: #fff;
        }
        .vm-motto h2 span { color: var(--vm-gold-light); }

        @media (max-width: 860px) {
            .vm-visi { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .vm-wrap { width: min(1200px, 92%); }
            .vm-hero { padding: 30px 0 64px; }
            .vm-main { margin-top: -34px; }
            .vm-stack { gap: 24px; }
            .vm-card { padding: 22px 18px; border-radius: 20px; }
            .vm-harapan-card { padding: 22px 18px; }
            .vm-motto { padding: 28px 18px; border-radius: 20px; }
            .vm-prose p { font-size: .88rem; line-height: 1.85; }
            .vm-prose p:first-child::first-letter { font-size: 2.6em; }
            .vm-grid, .vm-nilai-grid { grid-template-columns: 1fr; }
        }
    </style>

    <div class="vm-page">
        <header class="vm-hero">
            <div class="vm-wrap">
                <nav class="vm-crumb" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Profil</span>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Visi &amp; Misi</span>
                </nav>

                <div class="vm-eyebrow">{{ $heroEyebrow }}</div>
                <h1>{{ $heroTitle }} <span>{{ $heroAccent }}</span></h1>
                <p>{{ $heroDesc }}</p>
            </div>
        </header>

        <main class="vm-main">
            <div class="vm-wrap">
                <div class="vm-stack">

                    {{-- ============ VISI ============ --}}
                    <section class="vm-card" id="visi" aria-labelledby="visi-title">
                        <div class="vm-visi">
                            <div class="vm-head">
                                <div class="vm-eyebrow dark">Visi Pesantren</div>
                                <h2 id="visi-title">{{ $visiHeading }}</h2>
                                <p>{{ $visiDesc }}</p>
                            </div>

                            <div class="vm-quote">
                                <i class="fa-solid fa-quote-left"></i>
                                <p>{{ $visi }}</p>
                            </div>
                        </div>
                    </section>

                    {{-- ============ MISI ============ --}}
                    @if (count($misi) > 0)
                        <section class="vm-card" id="misi" aria-labelledby="misi-title">
                            <div class="vm-head">
                                <div class="vm-eyebrow dark">Misi Pesantren</div>
                                <h2 id="misi-title">{{ $misiHeading }}</h2>
                                <p>{{ $misiDesc }}</p>
                            </div>

                            <div class="vm-grid">
                                @foreach ($misi as $m)
                                    <article class="vm-misi-item">
                                        <span class="vm-num">{{ sprintf('%02d', $loop->iteration) }}</span>
                                        <div class="min-w-0">
                                            <h3>{{ $m[0] }}</h3>
                                            @if ($m[1] !== '')
                                                <p>{{ $m[1] }}</p>
                                            @endif
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    {{-- ============ NILAI ============ --}}
                    @if (count($nilai) > 0)
                        <section class="vm-card" id="nilai" aria-labelledby="nilai-title">
                            <div class="vm-head">
                                <div class="vm-eyebrow dark">Nilai Utama</div>
                                <h2 id="nilai-title">{{ $nilaiHeading }}</h2>
                                <p>{{ $nilaiDesc }}</p>
                            </div>

                            <div class="vm-nilai-grid">
                                @foreach ($nilai as $n)
                                    <article class="vm-nilai-item">
                                        <span class="vm-nilai-ico"><i class="fa-solid {{ $n[0] }}"></i></span>
                                        <h3>{{ $n[1] }}</h3>
                                        @if ($n[2] !== '')
                                            <p>{{ $n[2] }}</p>
                                        @endif
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    {{-- ============ HARAPAN & KEBERLANJUTAN ============ --}}
                    @if (count($bab5Paras) > 0)
                        <section class="vm-card vm-harapan-card" id="harapan" aria-labelledby="harapan-title">
                            <div class="vm-head">
                                <div class="vm-eyebrow dark">Harapan &amp; Keberlanjutan</div>
                                <h2 id="harapan-title">Melanjutkan cita-cita, menjaga keberlanjutan</h2>
                            </div>

                            <div class="vm-prose">
                                @foreach ($bab5Paras as $paragraf)
                                    <p>{{ $paragraf }}</p>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    {{-- ============ MOTTO ============ --}}
                    <section class="vm-motto" id="motto" aria-label="Motto Pesantren">
                        <div class="vm-eyebrow light">{{ $mottoLabel }}</div>
                        <h2>{{ $motto }} <span>{{ $mottoAccent }}</span></h2>
                    </section>

                </div>
            </div>
        </main>
    </div>
@endsection
