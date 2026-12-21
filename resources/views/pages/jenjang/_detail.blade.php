{{--
    TEMPLATE BERSAMA untuk semua halaman jenjang.
    Dipanggil dari mdta.blade.php, mts.blade.php, dst. dengan @include('pages.jenjang._detail', ['p' => $p]).
    Isi ($p) disiapkan di Public\JenjangController@show dari App\Support\KontenJenjang,
    yang menggabungkan nilai bawaan DataJenjang dengan isian admin (tabel `konten`).
--}}
@php
    $teksDeskripsi = implode(' ', $p['deskripsi']);
    $perluBaca = count($p['deskripsi']) > 1 && mb_strlen($teksDeskripsi) > 320;
    $punyaKurikulum = count($p['kurikulum']) > 0;

    // Status tampil tiap section (diatur dari dashboard).
    $tampil = $p['tampil'];
    $adaSambutan = ($tampil['sambutan'] ?? true) && trim((string) $p['ketua']['nama']) !== '';
    $adaFakta = ($tampil['fakta'] ?? true) && count($p['fakta']) > 0;
    $adaMedia = $adaSambutan || $adaFakta;
    $adaProfil = $tampil['profil'] ?? true;
    $adaVisi = ($tampil['visi'] ?? true)
        && (trim((string) $p['visi']) !== '' || count($p['misi']) || count($p['tujuan']) || count($p['strategi']));
    $adaKeunggulan = ($tampil['keunggulan'] ?? true) && count($p['keunggulan']) > 0;
    $adaKurikulum = ($tampil['kurikulum'] ?? true) && $punyaKurikulum;
    $adaCapaian = ($tampil['capaian'] ?? true) && count($p['capaian']) > 0;
    $adaKegiatan = ($tampil['capaian'] ?? true) && count($p['kegiatan']) > 0;
    $adaProspek = ($tampil['prospek'] ?? true) && count($p['prospek']) > 0;
    $adaCta = $tampil['cta'] ?? true;
@endphp

<style>
    /* ====== Dasar: token warna sama dengan halaman profil ====== */
    .jd-page { --g800:var(--green); --g700:var(--green-2); --g600:var(--emerald-d); --g500:var(--emerald);
        --gold:#b7791f; --gold-text:#955f0f; --gold-soft:#fdf4e0; --gold-light:#f3d9a0;
        color: var(--ink); font-family: 'Poppins', system-ui, -apple-system, sans-serif; font-size: 15px; line-height: 1.65; }
    .jd-page *, .jd-page *::before, .jd-page *::after { box-sizing: border-box; }
    .jd-wrap { width: min(1200px, 90%); margin-inline: auto; }
    .jd-sec { padding: 72px 0; }
    .jd-sec.alt { background: var(--cream); }

    .jd-eyebrow { display: inline-flex; align-items: center; gap: 9px; font-size: .72rem; font-weight: 800;
        letter-spacing: .16em; text-transform: uppercase; color: var(--gold-light); margin-bottom: 14px; }
    .jd-eyebrow.dark { color: var(--gold-text); }
    .jd-head { max-width: 720px; margin: 0 0 34px; }
    .jd-head.center { margin-inline: auto; text-align: center; }
    .jd-head h2 { margin: 0 0 10px; font-size: clamp(1.55rem, 2.8vw, 2.15rem); font-weight: 800;
        line-height: 1.28; letter-spacing: -.015em; color: var(--g800); overflow-wrap: anywhere; }
    .jd-head p { margin: 0; color: var(--muted); line-height: 1.8; font-size: .98rem; }

    /* ====== HERO ====== */
    .jd-hero { position: relative; overflow: hidden; background: linear-gradient(135deg, var(--green) 0%, var(--green-2) 62%, #2a6a4d 100%); color: #fff; padding: 44px 0 64px; }
    .jd-hero::before { content: ""; position: absolute; right: -120px; top: -120px; width: 380px; height: 380px; border-radius: 50%; border: 60px solid rgba(255,255,255,.045); }
    .jd-hero::after { content: ""; position: absolute; left: -90px; bottom: -160px; width: 320px; height: 320px; border-radius: 50%; background: rgba(18,184,134,.14); filter: blur(40px); }
    .jd-hero .jd-wrap { position: relative; z-index: 1; }
    .jd-crumb { font-size: 13px; line-height: 1.6; color: rgba(255,255,255,.72); margin-bottom: 26px; overflow-wrap: anywhere; }
    .jd-crumb a { color: #fff; text-decoration: none; }
    .jd-crumb a:hover { color: var(--gold-light); text-decoration: underline; }
    .jd-crumb i { font-size: 9px; margin: 0 7px; opacity: .7; }
    .jd-kode { display: inline-flex; align-items: center; gap: 10px; background: rgba(255,255,255,.1);
        border: 1px solid rgba(255,255,255,.24); color: var(--gold-light); font-weight: 700; font-size: .78rem;
        letter-spacing: .14em; text-transform: uppercase; padding: 8px 16px; border-radius: 999px; margin-bottom: 18px; }
    .jd-hero-brand { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 18px; }
    .jd-hero-brand .jd-kode { margin-bottom: 0; }
    .jd-hero-logo { width: 54px; height: 54px; flex: none; display: grid; place-items: center; padding: 6px;
        border-radius: 16px; background: rgba(255, 255, 255, .94); box-shadow: 0 14px 30px -18px rgba(0, 0, 0, .55); }
    .jd-hero-logo img { width: 100%; height: 100%; object-fit: contain; display: block; }
    .jd-hero h1 { margin: 0 0 16px; font-size: clamp(1.8rem, 4.2vw, 3rem); font-weight: 800; line-height: 1.16; letter-spacing: -.02em; color: #fff; overflow-wrap: anywhere; max-width: 900px; }
    .jd-hero > .jd-wrap > p { margin: 0; max-width: 700px; color: rgba(255,255,255,.86); line-height: 1.8; font-size: 1.02rem; overflow-wrap: anywhere; }
    .jd-anchors { display: flex; flex-wrap: wrap; gap: 9px; margin-top: 30px; }
    .jd-anchors a { display: inline-flex; align-items: center; gap: 8px; padding: 9px 17px; border-radius: 999px;
        background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.22); color: #fff; font-size: .82rem;
        font-weight: 600; text-decoration: none; transition: all .22s ease; }
    .jd-anchors a:hover { background: var(--gold-light); border-color: var(--gold-light); color: var(--green); }

    /* ====== PROFIL: gambar + kartu info + teks ====== */
    .jd-profile { display: grid; grid-template-columns: 380px 1fr; gap: 48px; align-items: start; }
    .jd-profile.solo { grid-template-columns: minmax(0, 1fr); max-width: 820px; }
    .jd-profile.solo.media-only { max-width: 460px; }
    .jd-two.solo { grid-template-columns: minmax(0, 1fr); max-width: 900px; }
    .jd-media { display: flex; flex-direction: column; gap: 20px; }
    .jd-info { background: #fff; border: 1px solid var(--line); border-radius: 22px; padding: 22px 22px 8px;
        box-shadow: 0 18px 40px -30px rgba(23,64,47,.35); }
    .jd-info-head { display: flex; align-items: center; gap: 10px; font-size: .82rem; font-weight: 800;
        letter-spacing: .06em; text-transform: uppercase; color: var(--g800); padding-bottom: 14px;
        border-bottom: 1px solid var(--line); }
    .jd-info-head i { color: var(--gold-text); }
    .jd-info ul { list-style: none; margin: 0; padding: 0; }
    .jd-info li { display: flex; align-items: center; gap: 13px; padding: 13px 0; border-bottom: 1px solid var(--line); }
    .jd-info li:last-child { border-bottom: 0; }
    .jd-info-ic { width: 38px; height: 38px; flex: none; border-radius: 12px; display: grid; place-items: center;
        background: var(--gold-soft); color: var(--gold-text); font-size: 14px; }
    .jd-info li small { display: block; font-size: .72rem; color: var(--muted); line-height: 1.3; }
    .jd-info li b { display: block; font-size: .92rem; color: var(--g800); line-height: 1.4; overflow-wrap: anywhere; }

    .jd-profile-body h2 { margin: 0 0 18px; font-size: clamp(1.5rem, 2.6vw, 2rem); font-weight: 800; line-height: 1.28; color: var(--g800); overflow-wrap: anywhere; }
    .jd-prose-wrap.is-collapsible:not(.is-open) .jd-extra { display: none; }
    .jd-prose p { margin: 0 0 15px; font-size: 1.02rem; line-height: 1.88; color: var(--ink); overflow-wrap: anywhere; }
    .jd-prose p:last-child { margin-bottom: 0; }
    .jd-more { display: inline-flex; align-items: center; gap: 8px; margin-top: 18px; border: 1px solid var(--line);
        background: #fff; color: var(--g800); font: inherit; font-size: .84rem; font-weight: 700; padding: 10px 18px;
        border-radius: 999px; cursor: pointer; transition: all .22s ease; }
    .jd-more:hover { border-color: var(--g500); color: var(--emerald-d); }
    .jd-more i { font-size: 10px; transition: transform .25s ease; }

    /* ====== TAB VISI / TUJUAN / STRATEGI ====== */
    .jd-tabs { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin-bottom: 30px; }
    .jd-tab { display: inline-flex; align-items: center; gap: 10px; border: 1px solid var(--line); background: #fff;
        color: var(--g800); font: inherit; font-size: .88rem; font-weight: 700; padding: 13px 24px; border-radius: 999px;
        cursor: pointer; transition: all .22s ease; }
    .jd-tab i { color: var(--gold-text); font-size: .9em; }
    .jd-tab:hover { border-color: var(--g500); }
    .jd-tab[aria-selected="true"] { background: var(--g800); border-color: var(--g800); color: #fff; box-shadow: 0 12px 24px -16px rgba(23,64,47,.6); }
    .jd-tab[aria-selected="true"] i { color: var(--gold-light); }
    .jd-panel { background: #fff; border: 1px solid var(--line); border-radius: 26px; padding: 40px;
        box-shadow: 0 22px 48px -36px rgba(23,64,47,.35); }
    .jd-visi { display: grid; grid-template-columns: .9fr 1.1fr; gap: 40px; align-items: start; }
    .jd-visi-card { background: linear-gradient(150deg, var(--green), var(--green-2)); color: #fff; border-radius: 22px; padding: 32px 30px; }
    .jd-visi-ic { width: 50px; height: 50px; border-radius: 15px; display: grid; place-items: center; background: rgba(255,255,255,.14); color: var(--gold-light); font-size: 19px; margin-bottom: 18px; }
    .jd-visi-card h3 { margin: 0 0 12px; font-size: 1.15rem; color: #fff; letter-spacing: .02em; }
    .jd-visi-card p { margin: 0; color: rgba(255,255,255,.9); line-height: 1.8; font-size: .98rem; overflow-wrap: anywhere; }
    .jd-misi h3 { margin: 0 0 16px; font-size: 1.15rem; color: var(--g800); display: flex; align-items: center; gap: 10px; }
    .jd-misi h3 i { color: var(--gold-text); }
    .jd-check { list-style: none; margin: 0; padding: 0; }
    .jd-check li { display: grid; grid-template-columns: 26px 1fr; gap: 11px; padding: 10px 0; line-height: 1.72; color: var(--ink); }
    .jd-check li span { min-width: 0; overflow-wrap: anywhere; }
    .jd-check i { color: var(--g600); margin-top: 5px; font-size: .92em; }
    .jd-check.big li { padding: 13px 0; border-bottom: 1px solid var(--line); }
    .jd-check.big li:last-child { border-bottom: 0; }
    .jd-grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 18px; }
    .jd-goal { display: flex; gap: 16px; align-items: flex-start; background: var(--paper); border: 1px solid var(--line);
        border-radius: 18px; padding: 22px 22px; }
    .jd-num { flex: none; font-size: 1.15rem; font-weight: 800; color: var(--gold-text); line-height: 1; padding-top: 3px; }
    .jd-goal p { margin: 0; line-height: 1.7; color: var(--ink); overflow-wrap: anywhere; }

    /* ====== KEUNGGULAN ====== */
    .jd-features { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; }
    .jd-feature { position: relative; overflow: hidden; background: #fff; border: 1px solid var(--line); border-radius: 24px;
        padding: 32px 28px; box-shadow: 0 16px 36px -28px rgba(23,64,47,.35); transition: transform .3s ease, box-shadow .3s ease; }
    .jd-feature::before { content: ""; position: absolute; left: 0; top: 0; width: 100%; height: 4px;
        background: linear-gradient(90deg, var(--gold), var(--gold-light)); transform: scaleX(0); transform-origin: left; transition: transform .35s ease; }
    .jd-feature:hover { transform: translateY(-6px); box-shadow: 0 28px 50px -30px rgba(23,64,47,.45); }
    .jd-feature:hover::before { transform: scaleX(1); }
    .jd-feature-ic { width: 54px; height: 54px; border-radius: 16px; display: grid; place-items: center;
        background: #e7f6ee; color: var(--emerald-d); font-size: 21px; margin-bottom: 20px; }
    .jd-feature:nth-child(even) .jd-feature-ic { background: var(--gold-soft); color: var(--gold-text); }
    .jd-feature h3 { margin: 0 0 10px; font-size: 1.08rem; line-height: 1.4; color: var(--g800); overflow-wrap: anywhere; }
    .jd-feature p { margin: 0; color: var(--muted); line-height: 1.75; font-size: .94rem; overflow-wrap: anywhere; }

    /* ====== KURIKULUM ====== */
    .jd-cur { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
    .jd-cur-card { background: #fff; border: 1px solid var(--line); border-radius: 22px; padding: 28px 26px;
        box-shadow: 0 14px 32px -26px rgba(23,64,47,.35); }
    .jd-cur-ic { width: 48px; height: 48px; border-radius: 14px; display: grid; place-items: center;
        background: #e7f6ee; color: var(--emerald-d); font-size: 18px; margin-bottom: 16px; }
    .jd-cur-card:nth-child(even) .jd-cur-ic { background: var(--gold-soft); color: var(--gold-text); }
    .jd-cur-card h3 { margin: 0 0 16px; font-size: 1.12rem; color: var(--g800); overflow-wrap: anywhere; }
    .jd-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .jd-chips span { font-weight: 600; font-size: .88rem; color: var(--g800); background: var(--paper);
        border: 1px solid var(--line); padding: 7px 14px; border-radius: 999px; max-width: 100%; overflow-wrap: anywhere; }

    /* ====== CAPAIAN & KEGIATAN ====== */
    .jd-two { display: grid; grid-template-columns: 1.1fr .9fr; gap: 40px; align-items: start; }
    .jd-h2 { margin: 0 0 20px; font-size: clamp(1.4rem, 2.5vw, 1.9rem); font-weight: 800; line-height: 1.3; color: var(--g800); overflow-wrap: anywhere; }
    .jd-activity { background: linear-gradient(140deg, var(--green), var(--green-2)); color: #fff; border-radius: 26px; padding: 32px 30px; }
    .jd-activity h2 { margin: 0 0 14px; font-size: 1.22rem; color: #fff; display: flex; align-items: center; gap: 10px; overflow-wrap: anywhere; }
    .jd-activity h2 i { color: var(--gold-light); font-size: .9em; }
    .jd-activity ul { list-style: none; margin: 0; padding: 0; }
    .jd-activity li { position: relative; padding: 11px 0 11px 24px; line-height: 1.6; color: rgba(255,255,255,.93);
        border-bottom: 1px solid rgba(255,255,255,.14); overflow-wrap: anywhere; }
    .jd-activity li:last-child { border-bottom: 0; }
    .jd-activity li::before { content: ""; position: absolute; left: 0; top: 20px; width: 9px; height: 9px; border-radius: 50%; background: var(--gold-light); }

    /* ====== SAMBUTAN (di atas Informasi Program) ====== */
    .jd-sambutan { background: #fff; border: 1px solid var(--line); border-radius: 22px; padding: 24px 22px;
        box-shadow: 0 20px 44px -34px rgba(23,64,47,.4); text-align: center; }
    .jd-sambutan-photo { position: relative; overflow: hidden; width: 96px; height: 96px; border-radius: 50%;
        margin: 0 auto 16px; background: linear-gradient(145deg, var(--green), var(--green-2)); }
    .jd-sambutan-photo img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: center top; }
    .jd-sambutan h3 { margin: 0 0 10px; font-size: 1.02rem; line-height: 1.35; color: var(--g800); overflow-wrap: anywhere; }
    .jd-sambutan .jd-role { margin-bottom: 14px; }
    .jd-sambutan blockquote { margin: 0; padding-left: 14px; border-left: 3px solid var(--gold); color: var(--ink);
        line-height: 1.75; font-size: .9rem; text-align: left; overflow-wrap: anywhere; }
    .jd-role { display: inline-block; font-weight: 700; font-size: .8rem; color: var(--gold-text);
        background: var(--gold-soft); padding: 6px 15px; border-radius: 999px; margin-bottom: 18px; }

    /* ====== CTA ====== */
    .jd-cta { position: relative; overflow: hidden; display: flex; flex-wrap: wrap; align-items: center;
        justify-content: space-between; gap: 30px; background: linear-gradient(135deg, var(--green), var(--green-2) 70%, #2a6a4d);
        border-radius: 30px; padding: 48px 50px; color: #fff; box-shadow: var(--shadow-lg); }
    .jd-cta::before { content: ""; position: absolute; right: -80px; top: -80px; width: 280px; height: 280px; border-radius: 50%; border: 46px solid rgba(255,255,255,.05); }
    .jd-cta-text { position: relative; z-index: 1; max-width: 560px; }
    .jd-cta-eyebrow { display: inline-block; font-size: .72rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; color: var(--gold-light); margin-bottom: 10px; }
    .jd-cta h2 { margin: 0 0 10px; color: #fff; font-size: clamp(1.4rem, 2.6vw, 2rem); font-weight: 800; line-height: 1.28; overflow-wrap: anywhere; }
    .jd-cta p { margin: 0; color: rgba(255,255,255,.84); line-height: 1.75; overflow-wrap: anywhere; }
    .jd-cta-actions { position: relative; z-index: 1; display: flex; flex-wrap: wrap; gap: 12px; }
    .jd-btn { display: inline-flex; align-items: center; gap: 10px; font-weight: 700; font-size: .88rem;
        padding: 14px 26px; border-radius: 999px; text-decoration: none; transition: all .24s ease; white-space: nowrap; }
    .jd-btn.solid { background: var(--gold-light); color: var(--green); }
    .jd-btn.solid:hover { background: #fff; transform: translateY(-2px); box-shadow: 0 12px 24px rgba(0,0,0,.18); }
    .jd-btn.outline { border: 1px solid rgba(255,255,255,.4); color: #fff; }
    .jd-btn.outline:hover { background: rgba(255,255,255,.12); border-color: #fff; transform: translateY(-2px); }

    /* ====== PROSPEK ====== */
    .jd-careers { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }
    .jd-career { background: #fff; border: 1px solid var(--line); border-radius: 22px; padding: 26px 22px;
        text-align: center; transition: transform .3s ease, box-shadow .3s ease; }
    .jd-career:hover { transform: translateY(-5px); box-shadow: 0 22px 40px -30px rgba(23,64,47,.4); }
    .jd-career-ic { width: 54px; height: 54px; margin: 0 auto 16px; border-radius: 16px; display: grid; place-items: center;
        background: #e7f6ee; color: var(--emerald-d); font-size: 20px; }
    .jd-career:nth-child(even) .jd-career-ic { background: var(--gold-soft); color: var(--gold-text); }
    .jd-career h3 { margin: 0 0 8px; font-size: .98rem; line-height: 1.4; color: var(--g800); overflow-wrap: anywhere; }
    .jd-career p { margin: 0; color: var(--muted); line-height: 1.65; font-size: .86rem; overflow-wrap: anywhere; }

    /* ====== Responsif ====== */
    @media (max-width: 1024px) {
        .jd-profile { grid-template-columns: 320px 1fr; gap: 32px; }
        .jd-careers { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 860px) {
        .jd-profile { grid-template-columns: 1fr; }
        .jd-media { position: static; }
        .jd-visi { grid-template-columns: 1fr; gap: 24px; }
        .jd-features { grid-template-columns: repeat(2, 1fr); }
        .jd-cur { grid-template-columns: 1fr; }
        .jd-two { grid-template-columns: 1fr; gap: 32px; }
        .jd-panel { padding: 30px 24px; }
    }
    @media (max-width: 640px) {
        .jd-sec { padding: 52px 0; }
        .jd-hero { padding: 34px 0 48px; }
        .jd-media { flex-direction: column; }
        .jd-features { grid-template-columns: 1fr; }
        .jd-grid-2 { grid-template-columns: 1fr; }
        .jd-careers { grid-template-columns: 1fr; }
        .jd-cta { padding: 32px 24px; border-radius: 24px; }
        .jd-btn { width: 100%; justify-content: center; }
        .jd-tab { padding: 11px 18px; font-size: .82rem; }
        .jd-head h2 { font-size: 1.45rem; }
        .jd-hero h1 { font-size: 1.55rem; }
        .jd-hero-logo { width: 46px; height: 46px; border-radius: 14px; }
    }
</style>

<div class="jd-page">

    {{-- ============ HERO ============ --}}
    <section class="jd-hero">
        <div class="jd-wrap">
            <nav class="jd-crumb" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Beranda</a><i class="fa-solid fa-chevron-right"></i>
                <a href="{{ route('jenjang.index') }}">Jenjang</a><i class="fa-solid fa-chevron-right"></i>
                <span>{{ $p['kode'] }}</span>
            </nav>
            <div class="jd-hero-brand">
                @if (! empty($p['logo_url']))
                    <span class="jd-hero-logo">
                        <img src="{{ $p['logo_url'] }}" alt="Logo {{ $p['nama'] }}">
                    </span>
                @endif
                <span class="jd-kode"><i class="fa-solid {{ $p['ikon'] }}"></i> {{ $p['kode'] }}</span>
            </div>
            <h1>{{ $p['nama'] }}</h1>
            <p>{{ $p['tagline'] }}</p>
            <nav class="jd-anchors" aria-label="Isi halaman">
                @if ($adaProfil || $adaMedia)
                    <a href="#profil"><i class="fa-solid fa-circle-info"></i> Profil</a>
                @endif
                @if ($adaVisi)
                    <a href="#visi"><i class="fa-solid fa-bullseye"></i> Visi &amp; Misi</a>
                @endif
                @if ($adaKurikulum)
                    <a href="#kurikulum"><i class="fa-solid fa-book-open"></i> Kurikulum</a>
                @endif
                @if ($adaProspek)
                    <a href="#prospek"><i class="fa-solid fa-briefcase"></i> Prospek</a>
                @endif
            </nav>
        </div>
    </section>

    {{-- ============ PROFIL ============ --}}
    @if ($adaProfil || $adaMedia)
        <section class="jd-sec" id="profil">
            <div
                class="jd-wrap jd-profile {{ ! $adaMedia || ! $adaProfil ? 'solo' : '' }} {{ ! $adaProfil ? 'media-only' : '' }}">
                @if ($adaMedia)
                    <aside class="jd-media">
                        @if ($adaSambutan)
                            <aside class="jd-sambutan">
                                <div class="jd-sambutan-photo">
                                    <img src="{{ $p['ketua']['foto_url'] }}" alt="{{ $p['ketua']['nama'] }}" loading="lazy">
                                </div>
                                <div class="jd-eyebrow dark">Sambutan</div>
                                <h3>{{ $p['ketua']['nama'] }}</h3>
                                <span class="jd-role">{{ $p['ketua']['jabatan'] }}</span>
                                <blockquote>{{ $p['ketua']['sambutan'] }}</blockquote>
                            </aside>
                        @endif

                        @if ($adaFakta)
                            <div class="jd-info">
                                <div class="jd-info-head"><i class="fa-solid fa-circle-info"></i> Informasi Program</div>
                                <ul>
                                    @foreach ($p['fakta'] as $f)
                                        <li>
                                            <span class="jd-info-ic"><i class="fa-solid {{ $f[0] ?: 'fa-circle-info' }}"></i></span>
                                            <span>
                                                <small>{{ $f[1] }}</small>
                                                <b>{{ $f[2] }}</b>
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </aside>
                @endif

                @if ($adaProfil)
                    <div class="jd-profile-body">
                        <div class="jd-eyebrow dark">Tentang program</div>
                        <h2>Mengenal {{ $p['kode'] }}</h2>

                        <div class="jd-prose-wrap {{ $perluBaca ? 'is-collapsible' : '' }}" id="jd-prose-wrap">
                            <div class="jd-prose" id="jd-prose">
                                @foreach ($p['deskripsi'] as $para)
                                    <p class="{{ $perluBaca && $loop->index > 0 ? 'jd-extra' : '' }}">{{ $para }}</p>
                                @endforeach
                            </div>
                        </div>

                        @if ($perluBaca)
                            <button type="button" class="jd-more" id="jd-more-btn" aria-expanded="false" aria-controls="jd-prose">
                                <span>Baca Selengkapnya</span> <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ============ VISI, MISI, TUJUAN, STRATEGI ============ --}}
    @if ($adaVisi)
    <section class="jd-sec alt" id="visi">
        <div class="jd-wrap">
            <div class="jd-head center">
                <div class="jd-eyebrow dark">Arah &amp; Tujuan</div>
                <h2>Visi, Misi, Tujuan &amp; Strategi</h2>
                <p>Landasan yang membimbing setiap kegiatan pembelajaran di {{ $p['kode'] }}.</p>
            </div>

            <div class="jd-tabs" role="tablist" aria-label="Arah dan tujuan program">
                <button type="button" class="jd-tab" role="tab" aria-selected="true" data-tab="visi">
                    <i class="fa-solid fa-bullseye"></i> Visi &amp; Misi
                </button>
                <button type="button" class="jd-tab" role="tab" aria-selected="false" data-tab="tujuan">
                    <i class="fa-solid fa-flag"></i> Tujuan
                </button>
                <button type="button" class="jd-tab" role="tab" aria-selected="false" data-tab="strategi">
                    <i class="fa-solid fa-route"></i> Strategi
                </button>
            </div>

            <div class="jd-panel" data-panel="visi">
                <div class="jd-visi">
                    <div class="jd-visi-card">
                        <span class="jd-visi-ic"><i class="fa-solid fa-eye"></i></span>
                        <h3>Visi</h3>
                        <p>{{ $p['visi'] }}</p>
                    </div>
                    <div class="jd-misi">
                        <h3><i class="fa-solid fa-list-check"></i> Misi</h3>
                        <ul class="jd-check">
                            @foreach ($p['misi'] as $m)
                                <li><i class="fa-solid fa-circle-check"></i><span>{{ $m }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <div class="jd-panel" data-panel="tujuan" hidden>
                <div class="jd-grid-2">
                    @foreach ($p['tujuan'] as $i => $t)
                        <article class="jd-goal">
                            <span class="jd-num">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <p>{{ $t }}</p>
                        </article>
                    @endforeach
                </div>
            </div>

            <div class="jd-panel" data-panel="strategi" hidden>
                <div class="jd-grid-2">
                    @foreach ($p['strategi'] as $i => $s)
                        <article class="jd-goal">
                            <span class="jd-num">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <p>{{ $s }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    @endif

    {{-- ============ KEUNGGULAN ============ --}}
    @if ($adaKeunggulan)
        <section class="jd-sec" id="keunggulan">
            <div class="jd-wrap">
                <div class="jd-head center">
                    <div class="jd-eyebrow dark">Keunggulan</div>
                    <h2>Kenapa memilih {{ $p['kode'] }}?</h2>
                    <p>Alasan santri dan orang tua memilih jenjang ini.</p>
                </div>
                <div class="jd-features">
                    @foreach ($p['keunggulan'] as $k)
                        <article class="jd-feature">
                            <span class="jd-feature-ic"><i class="fa-solid {{ $k[0] ?: 'fa-star' }}"></i></span>
                            <h3>{{ $k[1] }}</h3>
                            <p>{{ $k[2] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============ KURIKULUM ============ --}}
    @if ($adaKurikulum)
        <section class="jd-sec alt" id="kurikulum">
            <div class="jd-wrap">
                <div class="jd-head">
                    <div class="jd-eyebrow dark">Fokus Kurikulum</div>
                    <h2>Yang dipelajari di {{ $p['kode'] }}</h2>
                    <p>{{ $p['kurikulum_intro'] }}</p>
                </div>
                <div class="jd-cur">
                    @foreach ($p['kurikulum'] as $g)
                        <article class="jd-cur-card">
                            <span class="jd-cur-ic"><i class="fa-solid {{ $g['ikon'] ?: 'fa-book-open' }}"></i></span>
                            <h3>{{ $g['judul'] }}</h3>
                            @if (count($g['items']))
                                <div class="jd-chips">
                                    @foreach ($g['items'] as $it)
                                        <span>{{ $it }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============ CAPAIAN & KEGIATAN ============ --}}
    @if ($adaCapaian || $adaKegiatan)
        <section class="jd-sec">
            <div class="jd-wrap jd-two {{ ! $adaCapaian || ! $adaKegiatan ? 'solo' : '' }}">
                @if ($adaCapaian)
                    <div>
                        <div class="jd-eyebrow dark">Hasil belajar</div>
                        <h2 class="jd-h2">Capaian lulusan</h2>
                        <ul class="jd-check big">
                            @foreach ($p['capaian'] as $c)
                                <li><i class="fa-solid fa-circle-check"></i><span>{{ $c }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if ($adaKegiatan)
                    <div class="jd-activity">
                        <h2><i class="fa-solid fa-star"></i> Kegiatan khas</h2>
                        <ul>
                            @foreach ($p['kegiatan'] as $k)
                                <li>{{ $k }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ============ PROSPEK ============ --}}
    @if ($adaProspek)
        <section class="jd-sec alt" id="prospek">
            <div class="jd-wrap">
                <div class="jd-head center">
                    <div class="jd-eyebrow dark">Masa depan</div>
                    <h2>Prospek Karir Lulusan</h2>
                    <p>Bekal ilmu dan adab yang membuka jalan santri untuk melanjutkan studi maupun berkhidmat di masyarakat.</p>
                </div>
                <div class="jd-careers">
                    @foreach ($p['prospek'] as $c)
                        <article class="jd-career">
                            <span class="jd-career-ic"><i class="fa-solid {{ $c[0] ?: 'fa-briefcase' }}"></i></span>
                            <h3>{{ $c[1] }}</h3>
                            <p>{{ $c[2] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============ CTA ============ --}}
    @if ($adaCta)
    <section class="jd-sec">
        <div class="jd-wrap">
            <div class="jd-cta">
                <div class="jd-cta-text">
                    <span class="jd-cta-eyebrow">Pendaftaran Santri Baru</span>
                    <h2>Siap bergabung dengan {{ $p['kode'] }}?</h2>
                    <p>{{ $p['cta_note'] }}</p>
                </div>
                <div class="jd-cta-actions">
                    <a href="{{ route('pendaftaran.index') }}" class="jd-btn solid">
                        Daftar Sekarang <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <a href="{{ route('kontak') }}" class="jd-btn outline">
                        Hubungi Admin <i class="fa-solid fa-headset"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>
    @endif
</div>

<script>
    (function () {
        // Tab Visi & Misi / Tujuan / Strategi
        document.querySelectorAll('.jd-tabs').forEach(function (tabs) {
            var buttons = tabs.querySelectorAll('.jd-tab');
            var panels = tabs.parentElement.querySelectorAll('.jd-panel');

            buttons.forEach(function (button) {
                button.addEventListener('click', function () {
                    var target = button.getAttribute('data-tab');

                    buttons.forEach(function (b) {
                        b.setAttribute('aria-selected', b === button ? 'true' : 'false');
                    });

                    panels.forEach(function (panel) {
                        panel.hidden = panel.getAttribute('data-panel') !== target;
                    });
                });
            });
        });

        // Baca selengkapnya
        var moreBtn = document.getElementById('jd-more-btn');
        var proseWrap = document.getElementById('jd-prose-wrap');

        if (moreBtn && proseWrap) {
            moreBtn.addEventListener('click', function () {
                var open = proseWrap.classList.toggle('is-open');
                moreBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                moreBtn.querySelector('span').textContent = open ? 'Tampilkan Lebih Sedikit' : 'Baca Selengkapnya';
                moreBtn.querySelector('i').style.transform = open ? 'rotate(180deg)' : '';
            });
        }
    })();
</script>
