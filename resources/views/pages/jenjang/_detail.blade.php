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
        color: var(--ink); font-family: 'Poppins', system-ui, -apple-system, sans-serif; font-size: 15px; line-height: 1.65;
        background:
            radial-gradient(900px 480px at 100% 0%, rgba(183, 121, 31, .06), transparent 60%),
            var(--paper); }
    .jd-page *, .jd-page *::before, .jd-page *::after { box-sizing: border-box; }
    .jd-page h1, .jd-page h2, .jd-page h3 { margin: 0; }
    .jd-wrap { width: min(1200px, 90%); margin-inline: auto; }
    .jd-sec { padding: 68px 0; }
    .jd-sec.alt { background: var(--cream); }

    .jd-eyebrow { display: inline-flex; align-items: center; gap: 9px; font-size: .72rem; font-weight: 800;
        letter-spacing: .16em; text-transform: uppercase; color: var(--gold-light); margin-bottom: 12px; }
    .jd-eyebrow.dark { color: var(--gold-text); }
    .jd-head { max-width: 700px; margin: 0 0 32px; }
    .jd-head.center { margin-inline: auto; text-align: center; }
    .jd-head h2 { margin: 0 0 10px; font-size: clamp(1.5rem, 2.7vw, 2.1rem); font-weight: 800;
        line-height: 1.28; letter-spacing: -.015em; color: var(--g800); overflow-wrap: anywhere; }
    .jd-head p { margin: 0; color: var(--muted); line-height: 1.8; font-size: .97rem; overflow-wrap: anywhere; }

    /* ====== HERO ====== */
    .jd-hero { position: relative; overflow: hidden; color: #fff; padding: 40px 0 64px;
        background: radial-gradient(700px 360px at 80% 10%, rgba(243, 217, 160, .12), transparent 65%),
            linear-gradient(135deg, var(--green) 0%, var(--green-2) 58%, #235b41 100%); }
    .jd-hero::before { content: ""; position: absolute; right: -120px; top: -140px; width: 380px; height: 380px;
        border-radius: 50%; border: 58px solid rgba(255, 255, 255, .045); }
    .jd-hero::after { content: ""; position: absolute; left: -100px; bottom: -180px; width: 340px; height: 340px;
        border-radius: 50%; background: rgba(18, 184, 134, .16); filter: blur(46px); }
    .jd-slash { position: absolute; top: -25%; width: 150px; height: 150%; pointer-events: none;
        transform: rotate(24deg); background: linear-gradient(180deg, rgba(243, 217, 160, .13), rgba(255, 255, 255, .02));
        border-left: 1px solid rgba(255, 255, 255, .08); }
    .jd-slash.one { right: 4%; }
    .jd-slash.two { right: 22%; width: 44px; opacity: .7; background: rgba(255, 255, 255, .05); }
    .jd-hero .jd-wrap { position: relative; z-index: 1; }
    .jd-hero-grid { display: grid; grid-template-columns: minmax(0, 1.08fr) minmax(290px, .82fr);
        gap: clamp(28px, 4.4vw, 58px); align-items: center; }

    .jd-crumb { font-size: 13px; line-height: 1.6; color: rgba(255, 255, 255, .72); margin-bottom: 24px;
        overflow-wrap: anywhere; }
    .jd-crumb a { color: #fff; text-decoration: none; }
    .jd-crumb a:hover { color: var(--gold-light); text-decoration: underline; }
    .jd-crumb i { font-size: 9px; margin: 0 7px; opacity: .7; }
    .jd-hero-brand { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 16px; }
    .jd-kode { display: inline-flex; align-items: center; gap: 9px; background: rgba(255, 255, 255, .1);
        border: 1px solid rgba(255, 255, 255, .24); color: var(--gold-light); font-weight: 700; font-size: .76rem;
        letter-spacing: .13em; text-transform: uppercase; padding: 8px 15px; border-radius: 999px; }
    .jd-hero-logo { width: 52px; height: 52px; flex: none; display: grid; place-items: center; padding: 6px;
        border-radius: 15px; background: rgba(255, 255, 255, .95); box-shadow: 0 14px 30px -18px rgba(0, 0, 0, .55); }
    .jd-hero-logo img { width: 100%; height: 100%; object-fit: contain; display: block; }
    .jd-hero h1 { margin: 0 0 14px; font-size: clamp(1.9rem, 4.3vw, 3.15rem); font-weight: 800; line-height: 1.14;
        letter-spacing: -.02em; color: #fff; overflow-wrap: anywhere; max-width: 820px; }
    .jd-hero-copy > p { margin: 0; max-width: 640px; color: rgba(255, 255, 255, .86); line-height: 1.8;
        font-size: 1.02rem; overflow-wrap: anywhere; }
    .jd-anchors { display: flex; flex-wrap: wrap; gap: 9px; margin-top: 26px; }
    .jd-anchors a { display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; border-radius: 999px;
        background: rgba(255, 255, 255, .09); border: 1px solid rgba(255, 255, 255, .22); color: #fff;
        font-size: .8rem; font-weight: 600; text-decoration: none; transition: all .22s ease; }
    .jd-anchors a:hover { background: var(--gold-light); border-color: var(--gold-light); color: var(--green);
        transform: translateY(-2px); }

    /* Banner visual di kanan hero */
    .jd-hero-visual { position: relative; margin: 0; border-radius: 26px; overflow: hidden;
        aspect-ratio: 4 / 3; border: 1px solid rgba(255, 255, 255, .22);
        box-shadow: 0 34px 60px -34px rgba(0, 0, 0, .65); background: rgba(255, 255, 255, .08); }
    .jd-hero-visual img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; display: block; }
    .jd-hero-visual::after { content: ""; position: absolute; inset: 0;
        background: linear-gradient(to top, rgba(15, 46, 34, .78) 0%, rgba(15, 46, 34, .08) 58%, transparent 100%); }
    .jd-hero-visual figcaption { position: absolute; left: 16px; right: 16px; bottom: 16px; z-index: 1;
        display: flex; align-items: center; gap: 11px; padding: 10px 14px 10px 11px; border-radius: 16px;
        background: rgba(15, 46, 34, .55); border: 1px solid rgba(255, 255, 255, .18); backdrop-filter: blur(8px); }
    .jd-hero-visual-ic { width: 38px; height: 38px; flex: none; display: grid; place-items: center;
        border-radius: 11px; background: var(--gold-light); color: var(--green); font-size: 15px; }
    .jd-hero-visual figcaption small { display: block; font-size: .62rem; font-weight: 800;
        letter-spacing: .16em; text-transform: uppercase; color: rgba(255, 255, 255, .68); line-height: 1.3; }
    .jd-hero-visual figcaption b { display: block; font-size: .92rem; font-weight: 800; color: #fff;
        line-height: 1.35; overflow-wrap: anywhere; }

    /* ====== PROFIL: gambar + kartu info + teks ====== */
    .jd-profile { display: grid; grid-template-columns: 350px minmax(0, 1fr); gap: 44px; align-items: start; }
    .jd-profile.solo { grid-template-columns: minmax(0, 1fr); max-width: 820px; }
    .jd-profile.solo.media-only { max-width: 460px; }
    .jd-media { display: flex; flex-direction: column; gap: 18px; }
    .jd-info { background: #fff; border: 1px solid var(--line); border-radius: 22px; padding: 20px 20px 6px;
        box-shadow: 0 18px 40px -30px rgba(23, 64, 47, .35); }
    .jd-info-head { display: flex; align-items: center; gap: 10px; font-size: .78rem; font-weight: 800;
        letter-spacing: .07em; text-transform: uppercase; color: var(--g800); padding-bottom: 13px;
        border-bottom: 1px solid var(--line); }
    .jd-info-head i { color: var(--gold-text); }
    .jd-info ul { list-style: none; margin: 0; padding: 0; }
    .jd-info li { display: flex; align-items: center; gap: 12px; padding: 12px 0; border-bottom: 1px solid var(--line); }
    .jd-info li:last-child { border-bottom: 0; }
    .jd-info-ic { width: 36px; height: 36px; flex: none; border-radius: 11px; display: grid; place-items: center;
        background: var(--gold-soft); color: var(--gold-text); font-size: 13px; }
    .jd-info li > span:last-child { min-width: 0; }
    .jd-info li small { display: block; font-size: .7rem; color: var(--muted); line-height: 1.3; }
    .jd-info li b { display: block; font-size: .9rem; color: var(--g800); line-height: 1.4; overflow-wrap: anywhere; }

    .jd-profile-body { background: #fff; border: 1px solid var(--line); border-radius: 26px; padding: 34px 34px 32px;
        box-shadow: 0 22px 46px -36px rgba(23, 64, 47, .34); }
    .jd-profile-body h2 { margin: 0 0 16px; font-size: clamp(1.45rem, 2.5vw, 1.95rem); font-weight: 800;
        line-height: 1.28; color: var(--g800); overflow-wrap: anywhere; }
    .jd-prose-wrap.is-collapsible:not(.is-open) .jd-extra { display: none; }
    .jd-prose p { margin: 0 0 14px; font-size: 1rem; line-height: 1.88; color: var(--ink); overflow-wrap: anywhere; }
    .jd-prose p:last-child { margin-bottom: 0; }
    .jd-prose p:first-child { color: #234438; font-size: 1.03rem; }
    .jd-more { display: inline-flex; align-items: center; gap: 8px; margin-top: 20px; border: 1px solid var(--line);
        background: var(--paper); color: var(--g800); font: inherit; font-size: .82rem; font-weight: 700;
        padding: 10px 18px; border-radius: 999px; cursor: pointer; transition: all .22s ease; }
    .jd-more:hover { border-color: var(--g500); color: var(--emerald-d); background: #fff; }
    .jd-more i { font-size: 10px; transition: transform .25s ease; }

    /* ====== TAB VISI / TUJUAN / STRATEGI ====== */
    .jd-tabs { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin-bottom: 26px; }
    .jd-tab { display: inline-flex; align-items: center; gap: 9px; border: 1px solid var(--line); background: #fff;
        color: var(--g800); font: inherit; font-size: .86rem; font-weight: 700; padding: 12px 22px; border-radius: 999px;
        cursor: pointer; transition: all .22s ease; }
    .jd-tab i { color: var(--gold-text); font-size: .9em; }
    .jd-tab:hover { border-color: var(--g500); transform: translateY(-1px); }
    .jd-tab[aria-selected="true"] { background: var(--g800); border-color: var(--g800); color: #fff;
        box-shadow: 0 14px 26px -18px rgba(23, 64, 47, .65); }
    .jd-tab[aria-selected="true"] i { color: var(--gold-light); }
    .jd-panel { background: #fff; border: 1px solid var(--line); border-radius: 26px; padding: 36px;
        box-shadow: 0 22px 48px -36px rgba(23, 64, 47, .35); }
    .jd-panel[hidden] { display: none; }
    .jd-visi { display: grid; grid-template-columns: .92fr 1.08fr; gap: 34px; align-items: start; }
    .jd-visi-card { position: relative; overflow: hidden; background: linear-gradient(150deg, var(--green), var(--green-2));
        color: #fff; border-radius: 22px; padding: 30px 28px; }
    .jd-visi-card::after { content: ""; position: absolute; right: -56px; top: -56px; width: 170px; height: 170px;
        border-radius: 50%; border: 34px solid rgba(255, 255, 255, .06); }
    .jd-visi-ic { width: 48px; height: 48px; border-radius: 14px; display: grid; place-items: center;
        background: rgba(255, 255, 255, .14); color: var(--gold-light); font-size: 18px; margin-bottom: 16px; }
    .jd-visi-card h3 { margin: 0 0 10px; font-size: 1.08rem; color: #fff; letter-spacing: .02em; position: relative; z-index: 1; }
    .jd-visi-card p { margin: 0; color: rgba(255, 255, 255, .9); line-height: 1.8; font-size: .96rem;
        overflow-wrap: anywhere; position: relative; z-index: 1; }
    .jd-misi h3 { margin: 0 0 12px; font-size: 1.08rem; color: var(--g800); display: flex; align-items: center; gap: 10px; }
    .jd-misi h3 i { color: var(--gold-text); }
    .jd-check { list-style: none; margin: 0; padding: 0; }
    .jd-check li { display: grid; grid-template-columns: 22px 1fr; gap: 11px; padding: 9px 0; line-height: 1.72; color: var(--ink); }
    .jd-check li span { min-width: 0; overflow-wrap: anywhere; }
    .jd-check i { color: var(--g600); margin-top: 5px; font-size: .9em; }
    .jd-check.big li { padding: 13px 0; border-bottom: 1px solid var(--line); }
    .jd-check.big li:last-child { border-bottom: 0; }
    .jd-grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
    .jd-goal { display: flex; gap: 14px; align-items: flex-start; background: var(--paper); border: 1px solid var(--line);
        border-radius: 18px; padding: 20px; }
    .jd-num { flex: none; font-size: 1.05rem; font-weight: 800; color: var(--gold-text); line-height: 1.1; padding-top: 3px; }
    .jd-goal p { margin: 0; line-height: 1.7; color: var(--ink); font-size: .94rem; overflow-wrap: anywhere; }

    /* ====== KEUNGGULAN ====== */
    .jd-features { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
    .jd-feature { position: relative; overflow: hidden; background: #fff; border: 1px solid var(--line); border-radius: 22px;
        padding: 28px 26px; box-shadow: 0 16px 36px -28px rgba(23, 64, 47, .35);
        transition: transform .3s ease, box-shadow .3s ease; }
    .jd-feature::before { content: ""; position: absolute; left: 0; top: 0; width: 100%; height: 4px;
        background: linear-gradient(90deg, var(--gold), var(--gold-light)); transform: scaleX(0); transform-origin: left;
        transition: transform .35s ease; }
    .jd-feature:hover { transform: translateY(-5px); box-shadow: 0 28px 50px -30px rgba(23, 64, 47, .45); }
    .jd-feature:hover::before { transform: scaleX(1); }
    .jd-feature-ic { width: 52px; height: 52px; border-radius: 15px; display: grid; place-items: center;
        background: #e7f6ee; color: var(--emerald-d); font-size: 20px; margin-bottom: 18px; }
    .jd-feature:nth-child(even) .jd-feature-ic { background: var(--gold-soft); color: var(--gold-text); }
    .jd-feature h3 { margin: 0 0 9px; font-size: 1.04rem; line-height: 1.42; color: var(--g800); overflow-wrap: anywhere; }
    .jd-feature p { margin: 0; color: var(--muted); line-height: 1.75; font-size: .92rem; overflow-wrap: anywhere; }

    /* ====== KURIKULUM ====== */
    .jd-cur { display: grid; grid-template-columns: repeat(2, 1fr); gap: 18px; }
    .jd-cur-card { background: #fff; border: 1px solid var(--line); border-radius: 22px; padding: 26px 24px;
        box-shadow: 0 14px 32px -26px rgba(23, 64, 47, .35); }
    .jd-cur-ic { width: 46px; height: 46px; border-radius: 13px; display: grid; place-items: center;
        background: #e7f6ee; color: var(--emerald-d); font-size: 17px; margin-bottom: 14px; }
    .jd-cur-card:nth-child(even) .jd-cur-ic { background: var(--gold-soft); color: var(--gold-text); }
    .jd-cur-card h3 { margin: 0 0 14px; font-size: 1.06rem; color: var(--g800); overflow-wrap: anywhere; }
    .jd-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .jd-chips span { font-weight: 600; font-size: .84rem; color: var(--g800); background: var(--paper);
        border: 1px solid var(--line); padding: 7px 13px; border-radius: 999px; max-width: 100%; overflow-wrap: anywhere; }

    /* ====== CAPAIAN & KEGIATAN ====== */
    .jd-two { display: grid; grid-template-columns: 1.08fr .92fr; gap: 38px; align-items: start; }
    .jd-two.solo { grid-template-columns: minmax(0, 1fr); max-width: 900px; }
    .jd-h2 { margin: 0 0 18px; font-size: clamp(1.38rem, 2.4vw, 1.85rem); font-weight: 800; line-height: 1.3;
        color: var(--g800); overflow-wrap: anywhere; }
    .jd-activity { position: relative; overflow: hidden; background: linear-gradient(140deg, var(--green), var(--green-2));
        color: #fff; border-radius: 26px; padding: 30px 28px; }
    .jd-activity::after { content: ""; position: absolute; right: -60px; top: -60px; width: 190px; height: 190px;
        border-radius: 50%; border: 38px solid rgba(255, 255, 255, .05); }
    .jd-activity h2 { margin: 0 0 12px; font-size: 1.14rem; color: #fff; display: flex; align-items: center; gap: 10px;
        overflow-wrap: anywhere; position: relative; z-index: 1; }
    .jd-activity h2 i { color: var(--gold-light); font-size: .9em; }
    .jd-activity ul { list-style: none; margin: 0; padding: 0; position: relative; z-index: 1; }
    .jd-activity li { position: relative; padding: 11px 0 11px 22px; line-height: 1.65; color: rgba(255, 255, 255, .93);
        border-bottom: 1px solid rgba(255, 255, 255, .14); overflow-wrap: anywhere; font-size: .94rem; }
    .jd-activity li:last-child { border-bottom: 0; }
    .jd-activity li::before { content: ""; position: absolute; left: 0; top: 20px; width: 8px; height: 8px;
        border-radius: 50%; background: var(--gold-light); }

    /* ====== SAMBUTAN ====== */
    .jd-sambutan { background: #fff; border: 1px solid var(--line); border-radius: 22px; padding: 22px 20px;
        box-shadow: 0 20px 44px -34px rgba(23, 64, 47, .4); text-align: center; }
    .jd-sambutan-photo { position: relative; overflow: hidden; width: 88px; height: 88px; border-radius: 50%;
        margin: 0 auto 14px; background: linear-gradient(145deg, var(--green), var(--green-2));
        box-shadow: 0 0 0 4px #fff, 0 0 0 6px var(--gold-soft); }
    .jd-sambutan-photo img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: center top; }
    .jd-sambutan h3 { margin: 0 0 8px; font-size: .98rem; line-height: 1.4; color: var(--g800); overflow-wrap: anywhere; }
    .jd-sambutan .jd-role { margin-bottom: 12px; }
    .jd-sambutan blockquote { margin: 0; padding-left: 13px; border-left: 3px solid var(--gold); color: var(--ink);
        line-height: 1.72; font-size: .88rem; text-align: left; overflow-wrap: anywhere; }
    .jd-role { display: inline-block; font-weight: 700; font-size: .76rem; color: var(--gold-text);
        background: var(--gold-soft); padding: 5px 13px; border-radius: 999px; margin-bottom: 14px; }

    /* ====== CTA ====== */
    .jd-cta { position: relative; overflow: hidden; display: flex; flex-wrap: wrap; align-items: center;
        justify-content: space-between; gap: 28px; background: linear-gradient(135deg, var(--green), var(--green-2) 70%, #2a6a4d);
        border-radius: 28px; padding: 42px 46px; color: #fff; box-shadow: var(--shadow-lg); }
    .jd-cta::before { content: ""; position: absolute; right: -70px; top: -70px; width: 260px; height: 260px;
        border-radius: 50%; border: 42px solid rgba(255, 255, 255, .05); }
    .jd-cta::after { content: ""; position: absolute; right: 18%; top: -30%; width: 90px; height: 170%;
        transform: rotate(24deg); background: rgba(255, 255, 255, .045); }
    .jd-cta-text { position: relative; z-index: 1; max-width: 560px; }
    .jd-cta-eyebrow { display: inline-block; font-size: .7rem; font-weight: 800; letter-spacing: .16em;
        text-transform: uppercase; color: var(--gold-light); margin-bottom: 9px; }
    .jd-cta h2 { margin: 0 0 9px; color: #fff; font-size: clamp(1.35rem, 2.5vw, 1.9rem); font-weight: 800;
        line-height: 1.28; overflow-wrap: anywhere; }
    .jd-cta p { margin: 0; color: rgba(255, 255, 255, .84); line-height: 1.75; font-size: .94rem; overflow-wrap: anywhere; }
    .jd-cta-actions { position: relative; z-index: 1; display: flex; flex-wrap: wrap; gap: 11px; }
    .jd-btn { display: inline-flex; align-items: center; gap: 9px; font-weight: 700; font-size: .86rem;
        padding: 13px 24px; border-radius: 999px; text-decoration: none; transition: all .24s ease; white-space: nowrap; }
    .jd-btn.solid { background: var(--gold-light); color: var(--green); }
    .jd-btn.solid:hover { background: #fff; transform: translateY(-2px); box-shadow: 0 12px 24px rgba(0, 0, 0, .18); }
    .jd-btn.outline { border: 1px solid rgba(255, 255, 255, .42); color: #fff; }
    .jd-btn.outline:hover { background: rgba(255, 255, 255, .12); border-color: #fff; transform: translateY(-2px); }

    /* ====== PROSPEK ====== */
    .jd-careers { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
    .jd-career { background: #fff; border: 1px solid var(--line); border-radius: 22px; padding: 24px 20px;
        text-align: center; transition: transform .3s ease, box-shadow .3s ease; }
    .jd-career:hover { transform: translateY(-5px); box-shadow: 0 22px 40px -30px rgba(23, 64, 47, .4); }
    .jd-career-ic { width: 50px; height: 50px; margin: 0 auto 14px; border-radius: 15px; display: grid; place-items: center;
        background: #e7f6ee; color: var(--emerald-d); font-size: 18px; }
    .jd-career:nth-child(even) .jd-career-ic { background: var(--gold-soft); color: var(--gold-text); }
    .jd-career h3 { margin: 0 0 7px; font-size: .94rem; line-height: 1.42; color: var(--g800); overflow-wrap: anywhere; }
    .jd-career p { margin: 0; color: var(--muted); line-height: 1.65; font-size: .84rem; overflow-wrap: anywhere; }

    /* ====== Responsif ====== */
    @media (max-width: 1024px) {
        .jd-hero-grid { grid-template-columns: minmax(0, 1.15fr) minmax(240px, .85fr); gap: 30px; }
        .jd-profile { grid-template-columns: 310px minmax(0, 1fr); gap: 30px; }
        .jd-careers { grid-template-columns: repeat(2, 1fr); }
        .jd-panel { padding: 30px 26px; }
    }
    @media (max-width: 860px) {
        .jd-hero-grid { grid-template-columns: 1fr; }
        .jd-hero-visual { max-width: 560px; aspect-ratio: 16 / 9; }
        .jd-profile { grid-template-columns: 1fr; }
        .jd-profile-body { order: -1; }
        .jd-media { position: static; }
        .jd-visi { grid-template-columns: 1fr; gap: 22px; }
        .jd-features { grid-template-columns: repeat(2, 1fr); }
        .jd-cur { grid-template-columns: 1fr; }
        .jd-two { grid-template-columns: 1fr; gap: 28px; }
    }
    @media (max-width: 640px) {
        .jd-wrap { width: min(1200px, 92%); }
        .jd-sec { padding: 50px 0; }
        .jd-hero { padding: 30px 0 46px; }
        .jd-hero h1 { font-size: clamp(1.6rem, 8vw, 2.1rem); }
        .jd-hero-copy > p { font-size: .95rem; line-height: 1.7; }
        .jd-crumb { margin-bottom: 18px; font-size: 12px; }
        .jd-hero-logo { width: 44px; height: 44px; border-radius: 13px; }
        .jd-anchors { margin-top: 20px; }
        .jd-anchors a { font-size: .74rem; padding: 8px 13px; }
        .jd-hero-visual { border-radius: 22px; }
        .jd-profile-body { padding: 24px 20px; border-radius: 22px; }
        .jd-features { grid-template-columns: 1fr; }
        .jd-grid-2 { grid-template-columns: 1fr; }
        .jd-careers { grid-template-columns: 1fr; }
        .jd-panel { padding: 24px 18px; border-radius: 22px; }
        .jd-cta { padding: 30px 22px; border-radius: 24px; }
        .jd-btn { width: 100%; justify-content: center; }
        .jd-cta-actions { width: 100%; }
        .jd-tab { padding: 10px 16px; font-size: .8rem; }
        .jd-head h2 { font-size: 1.42rem; }
        .jd-feature { padding: 24px 22px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .jd-page *, .jd-page *::before, .jd-page *::after { transition: none !important; animation: none !important; }
    }
</style>

<div class="jd-page">

    {{-- ============ HERO ============ --}}
    <section class="jd-hero">
        <span class="jd-slash one" aria-hidden="true"></span>
        <span class="jd-slash two" aria-hidden="true"></span>
        <div class="jd-wrap">
            <div class="jd-hero-grid">
                <div class="jd-hero-copy">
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

                <figure class="jd-hero-visual">
                    <img src="{{ $p['banner_url'] }}" alt="Suasana {{ $p['nama'] }}" loading="eager">
                    <figcaption>
                        <span class="jd-hero-visual-ic"><i class="fa-solid {{ $p['ikon'] }}"></i></span>
                        <span>
                            <small>Jenjang Pendidikan</small>
                            <b>{{ $p['kode'] }} · {{ $p['nama'] }}</b>
                        </span>
                    </figcaption>
                </figure>
            </div>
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
