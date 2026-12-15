@extends('layouts.app')

@section('title', 'Struktur Organisasi - Pondok Pesantren Babul Hasanah')

@section('content')

{{-- Data dikelola admin: Dashboard > Struktur Organisasi (controller: Public\StrukturOrganisasiController) --}}

<style>
    /* Token & container disamakan dengan halaman jenjang/profil (Poppins + .pd-wrap). */
    .sj-page { --g900:#073a26; --g800:var(--green); --g700:var(--green-2); --g600:var(--emerald-d); --g500:var(--emerald);
        --g50:var(--paper); --gold:#b7791f; --gold-text:#955f0f; --gold-soft:#fdf4e0; --gold-light:#f3d9a0;
        color: var(--ink); font-family: 'Poppins', system-ui, -apple-system, sans-serif; font-size: 15px; line-height: 1.6; }
    .sj-page *, .sj-page *::before, .sj-page *::after { box-sizing: border-box; }
    .sj-wrap { width: min(1200px, 90%); margin-inline: auto; }
    .sj-page section[id] { scroll-margin-top: 90px; }

    .sj-eyebrow { display: inline-flex; align-items: center; gap: 10px; font-size: 12px; letter-spacing: .14em; text-transform: uppercase; font-weight: 700; color: var(--gold-text); margin-bottom: 14px; }
    .sj-eyebrow::before { content: ""; width: 28px; height: 2px; background: var(--gold); }
    .sj-eyebrow.light { color: var(--gold-light); }
    .sj-eyebrow.light::before { background: var(--gold-light); }

    /* ====== Hero ====== */
    .sj-hero { position: relative; overflow: hidden; color: #fff; padding: 38px 0 58px; background: var(--g800); }
    .sj-hero .sj-wrap { position: relative; z-index: 1; }
    .sj-crumb { font-size: 14px; color: rgba(255,255,255,.75); margin-bottom: 30px; }
    .sj-crumb a { color: #fff; text-decoration: none; }
    .sj-crumb a:hover { text-decoration: underline; }
    .sj-hero h1 { margin: 0 0 18px; max-width: 680px; font-size: clamp(1.75rem, 4vw, 2.9rem); font-weight: 800; letter-spacing: -.02em; line-height: 1.18; color: #fff; }
    .sj-hero h1 span { color: var(--gold-light); }
    .sj-hero p { margin: 0 0 30px; max-width: 680px; font-size: 1rem; line-height: 1.8; color: rgba(255,255,255,.85); }
    .sj-nav { display: flex; flex-wrap: wrap; gap: 10px; }
    .sj-nav a { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border-radius: 999px; font-weight: 600; font-size: .95rem; text-decoration: none;
        color: #fff; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.25); transition: all .25s ease; }
    .sj-nav a:hover { background: #fff; color: var(--g800); }
    .sj-nav a:focus-visible { outline: 3px solid var(--gold-light); outline-offset: 2px; }

    /* ====== Section umum ====== */
    .sj-sec { padding: 64px 0; }
    .sj-sec.alt { background: var(--cream); }
    .sj-head { max-width: 680px; margin: 0 0 30px; }
    .sj-head h2 { font-size: clamp(1.5rem, 2.6vw, 2.05rem); font-weight: 800; letter-spacing: -.015em; line-height: 1.3; margin: 0 0 10px; color: var(--g800); }
    .sj-head p { margin: 0; color: var(--muted); line-height: 1.75; font-size: .98rem; }

    /* ====== Bagan: level bertumpuk (mengacu pada struktur manajemen) ====== */
    .org-tree { display: flex; flex-direction: column; align-items: center; gap: 30px; width: 100%; margin: 0 auto; position: relative; }
    .tree-level { position: relative; display: flex; flex-wrap: wrap; justify-content: center; align-items: stretch; gap: 30px 22px; width: 100%; }
    /* Level berisi banyak kartu: rapatkan baris agar terbaca sebagai satu kelompok */
    .tree-level.is-grid { gap: 22px; }

    .person { position: relative; z-index: 2; display: flex; flex-direction: column; align-items: center; width: 220px;
        background: #fff; padding: 22px 18px 20px; border-radius: 20px; border: 1px solid rgba(6,78,59,.12);
        box-shadow: 0 10px 28px -18px rgba(20,83,45,.35); text-align: center;
        transition: transform .3s ease, box-shadow .3s ease, border-color .3s ease; }
    .person:hover { transform: translateY(-6px); border-color: var(--g500); box-shadow: 0 18px 36px -18px rgba(20,83,45,.45); }

    .avatar { position: relative; width: 88px; height: 88px; border-radius: 50%; margin: 0 auto 14px; overflow: hidden;
        display: flex; align-items: center; justify-content: center; font-size: 32px; color: #fff;
        background: linear-gradient(135deg, var(--emerald), #0f5132); border: 4px solid #fff; box-shadow: 0 6px 16px rgba(20,83,45,.18); }
    .avatar img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }

    .person span { display: block; font-size: 10.5px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase;
        color: var(--g700); line-height: 1.45; margin-bottom: 7px; min-height: 30px; }
    .person h3 { margin: 0; font-size: .98rem; font-weight: 800; line-height: 1.35; color: var(--ink); overflow-wrap: anywhere; }

    /* Pimpinan puncak */
    .person.top { width: 270px; padding: 28px 20px 24px; overflow: hidden; border: 0;
        background: linear-gradient(140deg, var(--green), var(--emerald-d)); box-shadow: 0 24px 46px -22px rgba(20,83,45,.7); }
    .person.top > * { position: relative; z-index: 1; }
    .person.top .avatar { width: 96px; height: 96px; border-color: rgba(255,255,255,.35); background: linear-gradient(135deg, #d99a2b, #b7791f); }
    .person.top span { color: var(--gold-light); }
    .person.top h3 { color: #fff; font-size: 1.1rem; }

    /* Garis penghubung (desktop) */
    @media (min-width: 769px) {
        .tree-level:not(:last-child)::after { content: ""; position: absolute; bottom: -20px; left: 50%; width: 2px; height: 20px; background: var(--line); }
        .tree-level.multi-items::before { content: ""; position: absolute; top: -20px; left: 12%; right: 12%; height: 2px; background: var(--line); }
        .person::before { content: ""; position: absolute; top: -20px; left: 50%; width: 2px; height: 20px; background: var(--line); }
        .tree-level:first-child .person::before { display: none; }

        /* Level dengan banyak kartu (wrap 2 baris): cukup satu rel penghubung */
        .tree-level.is-grid::before { left: 8%; right: 8%; }
        .tree-level.is-grid .person::before { display: none; }
    }

    .tree-empty { text-align: center; color: var(--muted); padding: 40px 0; }
    .tree-empty i { display: block; font-size: 32px; color: #a7d8bd; margin-bottom: 12px; }

    /* ====== Ketua jenjang ====== */
    .jenjang { display: grid; grid-template-columns: repeat(4, 1fr); gap: 22px; }
    .jj { background: #fff; border-radius: 22px; overflow: hidden; border: 1px solid rgba(6,78,59,.14); text-align: center; box-shadow: 0 12px 28px -18px rgba(20,83,45,.35); transition: transform .3s ease, box-shadow .3s ease; }
    .jj:hover { transform: translateY(-5px); box-shadow: 0 24px 38px -18px rgba(20,83,45,.45); }
    .jj-head { position: relative; overflow: hidden; background: linear-gradient(140deg, var(--green), var(--emerald-d)); color: #fff; padding: 24px 16px 56px; }
    .jj:nth-child(even) .jj-head { background: linear-gradient(140deg, var(--gold-text), var(--gold)); }
    .jj-head b { position: relative; display: block; font-size: 1.5rem; line-height: 1.2; }
    .jj-head small { position: relative; display: block; margin-top: 6px; font-size: .85rem; line-height: 1.4; color: rgba(255,255,255,.85); }
    .jj-body { padding: 0 16px 24px; }
    .jj .avatar { width: 88px; height: 88px; margin: -44px auto 12px; border-color: #fff; box-shadow: 0 8px 18px rgba(20,83,45,.22); }
    .jj h3 { margin: 0 0 8px; font-size: 1.02rem; line-height: 1.35; color: var(--ink); overflow-wrap: anywhere; }
    .jj span { display: inline-block; font-size: 13px; font-weight: 600; color: var(--g700); background: var(--g50); padding: 5px 14px; border-radius: 999px; }
    .jj:nth-child(even) span { color: var(--gold-text); background: var(--gold-soft); }

    /* ====== Bidang & Seksi ====== */
    #bidang { position: relative; overflow: hidden; }
    #bidang::before { content: ""; position: absolute; top: -160px; right: -140px; width: 460px; height: 460px; border-radius: 50%;
        background: radial-gradient(circle, rgba(18,184,134,.12), transparent 70%); pointer-events: none; }
    #bidang .sj-wrap { position: relative; z-index: 1; }

    .bidang { counter-reset: bidang; display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
    .bidang-cell { display: flex; }
    .bidang-cell > .bidang-item { flex: 1; }
    .bidang-item { counter-increment: bidang; position: relative; overflow: hidden; padding: 28px 26px 26px; background: #fff;
        border: 1px solid rgba(6,78,59,.1); border-radius: 24px; display: grid; grid-template-columns: 58px 1fr; gap: 18px; align-items: start;
        box-shadow: 0 12px 30px -24px rgba(6,78,59,.5); transition: transform .35s ease, box-shadow .35s ease, border-color .35s ease; }
    .bidang-item::before { content: ""; position: absolute; inset: 0 0 auto; height: 4px;
        background: linear-gradient(90deg, var(--g600), var(--emerald-l)); transform: scaleX(0); transform-origin: left; transition: transform .35s ease; }
    .bidang-cell:nth-child(even) .bidang-item::before { background: linear-gradient(90deg, var(--gold), var(--gold-light)); }
    .bidang-item::after { content: ""; position: absolute; right: -54px; bottom: -54px; width: 150px; height: 150px; border-radius: 50%;
        background: radial-gradient(circle, rgba(18,184,134,.14), transparent 70%); opacity: 0; transition: opacity .35s ease; pointer-events: none; }
    .bidang-cell:nth-child(even) .bidang-item::after { background: radial-gradient(circle, rgba(183,121,31,.14), transparent 70%); }
    .bidang-item:hover { transform: translateY(-6px); border-color: rgba(14,159,115,.42); box-shadow: 0 26px 46px -26px rgba(20,83,45,.55); }
    .bidang-item:hover::before { transform: scaleX(1); }
    .bidang-item:hover::after { opacity: 1; }

    .bidang-no { position: absolute; top: 16px; right: 20px; font-size: 1.7rem; font-weight: 800; line-height: 1;
        letter-spacing: -.05em; color: rgba(6,78,59,.08); pointer-events: none; transition: color .35s ease; }
    .bidang-no::before { content: counter(bidang, decimal-leading-zero); }
    .bidang-item:hover .bidang-no { color: rgba(14,159,115,.22); }
    .bidang-cell:nth-child(even) .bidang-item:hover .bidang-no { color: rgba(183,121,31,.24); }

    .bidang-ico { width: 58px; height: 58px; border-radius: 18px; display: flex; align-items: center; justify-content: center;
        background: linear-gradient(140deg, #eafcf3, #d3f3e4); color: var(--g700); font-size: 22px;
        border: 1px solid rgba(18,184,134,.18); box-shadow: inset 0 1px 0 #fff;
        transition: transform .35s ease, background .35s ease, color .35s ease, box-shadow .35s ease; }
    .bidang-cell:nth-child(even) .bidang-ico { background: linear-gradient(140deg, #fdf8ec, var(--gold-soft)); color: var(--gold-text); border-color: rgba(183,121,31,.2); }
    .bidang-item:hover .bidang-ico { transform: translateY(-3px) rotate(-5deg); background: linear-gradient(140deg, var(--g600), var(--g800)); color: #fff; box-shadow: 0 12px 22px -12px rgba(14,159,115,.75); }
    .bidang-cell:nth-child(even) .bidang-item:hover .bidang-ico { background: linear-gradient(140deg, var(--gold), #8f5c14); color: #fff; box-shadow: 0 12px 22px -12px rgba(183,121,31,.75); }

    .bidang-item h3 { margin: 3px 0 7px; font-size: 1.08rem; line-height: 1.35; letter-spacing: -.01em; color: var(--g800); overflow-wrap: anywhere; }
    .bidang-item p { margin: 0; color: var(--muted); line-height: 1.7; font-size: .95rem; }

    /* ====== CTA: kotak ajakan sama seperti halaman jenjang/alumni ====== */
    .sj-cta { background: linear-gradient(135deg, var(--green), var(--green-2)); color: #fff; border-radius: 32px; padding: 50px; display: flex; justify-content: space-between; align-items: center; gap: 30px; flex-wrap: wrap; box-shadow: var(--shadow-lg); }
    .sj-cta h2 { margin: 0 0 8px; color: #fff; font-size: clamp(22px, 3vw, 32px); font-weight: 800; letter-spacing: -.01em; }
    .sj-cta p { margin: 0; max-width: 520px; color: rgba(255,255,255,.82); line-height: 1.7; }
    .sj-btn { display: inline-flex; align-items: center; gap: 10px; background: var(--cream); color: var(--green); font-weight: 600; font-size: 13.5px; padding: 14px 28px; border-radius: 999px; text-decoration: none; white-space: nowrap; transition: all .25s ease; }
    .sj-page .sj-btn:hover { background: #fff; color: var(--green); transform: translateY(-2px); box-shadow: 0 10px 22px rgba(0,0,0,.18); }
    .sj-btn:focus-visible { outline: 3px solid var(--gold-light); outline-offset: 3px; }

    /* ====== Animasi muncul ====== */
    .sj-rv { opacity: 0; transform: translateY(22px); transition: opacity .7s ease, transform .7s cubic-bezier(.2,.7,.2,1); }
    .sj-rv.in { opacity: 1; transform: none; }

    /* ====== Responsif ====== */
    @media (max-width: 1080px) { .jenjang { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 960px) { .bidang { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 860px) { .person { width: 190px; padding: 18px 14px; } .avatar { width: 74px; height: 74px; font-size: 26px; } }
    @media (max-width: 760px) { .jenjang { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 640px) {
        .sj-sec { padding: 60px 0; }
        .sj-hero { padding: 40px 0 56px; }
        .sj-nav a { padding: 8px 14px; font-size: .85rem; }
        .bidang { grid-template-columns: 1fr; }
        .sj-cta { padding: 30px 22px; border-radius: 22px; }
        .sj-btn { width: 100%; justify-content: center; }

        /* Bagan: satu kolom, kartu menyesuaikan layar */
        .org-tree { gap: 26px; }
        .tree-level { flex-direction: column; align-items: center; flex-wrap: nowrap; gap: 14px; }
        .person, .person.top { width: 100%; max-width: 340px; padding: 18px 16px; }
        .avatar { width: 72px; height: 72px; font-size: 26px; margin-bottom: 12px; }
        .person.top .avatar { width: 84px; height: 84px; }
        .person span { min-height: 0; font-size: 10px; }
        .person h3 { font-size: .95rem; }
    }
    @media (max-width: 480px) {
        .jenjang { grid-template-columns: 1fr; }
        .sj-crumb { flex-wrap: wrap; }
        .bidang-item { padding: 22px 18px 20px; grid-template-columns: 46px 1fr; gap: 13px; }
        .bidang-ico { width: 46px; height: 46px; font-size: 18px; border-radius: 15px; }
        .bidang-no { top: 12px; right: 14px; font-size: 1.35rem; }
        .person span, .jj-head small, .bidang-item h3, .bidang-item p,
        .sj-head h2, .sj-head p { overflow-wrap: anywhere; }
        .sj-cta h2 { font-size: 20px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .person, .jj, .bidang-item, .bidang-ico, .bidang-no { transition: none; }
        .bidang-item::before, .bidang-item::after { transition: none; }
        .person:hover, .jj:hover, .bidang-item:hover { transform: none; }
        .sj-rv { opacity: 1 !important; transform: none !important; transition: none !important; }
    }
</style>

<div class="sj-page">

    {{-- ============ HERO ============ --}}
    <header class="sj-hero">
        <div class="sj-wrap">
            <div class="sj-crumb">
                <a href="{{ route('home') }}">Beranda</a> <i class="fa-solid fa-chevron-right" style="font-size:10px"></i>
                Profil <i class="fa-solid fa-chevron-right" style="font-size:10px"></i> Struktur Organisasi
            </div>
            <div class="sj-eyebrow light">Pondok Pesantren Babul Hasanah</div>
            <h1>Berkhidmat dengan <span>penuh amanah.</span></h1>
            <p>Para pengasuh dan pengurus yang berkhidmat menjaga, membimbing, dan mengelola pesantren dengan penuh amanah.</p>
            <nav class="sj-nav" aria-label="Isi halaman">
                <a href="#bagan"><i class="fa-solid fa-sitemap"></i> Pengurus</a>
                @if ($jenjang->isNotEmpty())
                    <a href="#jenjang"><i class="fa-solid fa-graduation-cap"></i> Jenjang</a>
                @endif
                @if ($bidang->isNotEmpty())
                    <a href="#bidang"><i class="fa-solid fa-people-group"></i> Bidang</a>
                @endif
                <a href="#kontak"><i class="fa-solid fa-envelope"></i> Kontak</a>
            </nav>
        </div>
    </header>

    {{-- ============ BAGAN KEPENGURUSAN ============ --}}
    <section class="sj-sec alt" id="bagan">
        <div class="sj-wrap">
            <div class="sj-head">
                <div class="sj-eyebrow">Kepengurusan</div>
                <h2>Susunan pengurus pesantren</h2>
            </div>

            @if ($bagan->isNotEmpty())
                @php
                    // Ratakan bagan per kedudukan (level) agar bisa ditampilkan
                    // bertumpuk ke bawah seperti bagan struktur manajemen.
                    $levelBagan = [];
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
                @endphp

                <div class="org-tree">
                    @foreach ($levelBagan as $depth => $nodes)
                        <div class="tree-level {{ count($nodes) > 1 ? 'multi-items' : '' }} {{ count($nodes) > 4 ? 'is-grid' : '' }}">
                            @foreach ($nodes as $node)
                                <article class="person {{ $depth === 0 ? 'top' : '' }}">
                                    <div class="avatar">
                                        <i class="fa-solid {{ $node->ikon ?: ($depth === 0 ? 'fa-user-tie' : 'fa-user') }}"></i>
                                        @if ($node->foto_url)
                                            <img src="{{ $node->foto_url }}" alt="{{ $node->nama }}" @if ($depth > 1) loading="lazy" @endif>
                                        @endif
                                    </div>
                                    <span>{{ $node->jabatan }}</span>
                                    <h3>{{ $node->nama }}</h3>
                                </article>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @else
                <div class="tree-empty"><i class="fa-solid fa-sitemap"></i>Susunan pengurus belum diisi.</div>
            @endif
        </div>
    </section>

    {{-- ============ KETUA TIAP JENJANG ============ --}}
    @if ($jenjang->isNotEmpty())
        <section class="sj-sec" id="jenjang">
            <div class="sj-wrap">
                <div class="sj-head">
                    <div class="sj-eyebrow">Jenjang Pendidikan</div>
                    <h2>Ketua jenjang pendidikan</h2>
                    <p>{{ $jenjang->count() }} jenjang dan program pendidikan di bawah naungan Yayasan Pondok Pesantren Babul Hasanah (PPBH), masing-masing dipimpin seorang ketua.</p>
                </div>

                <div class="jenjang">
                    @foreach ($jenjang as $j)
                        <article class="jj sj-rv">
                            <div class="jj-head">
                                <b>{{ $j->kode }}</b>
                                <small>{{ $j->keterangan }}</small>
                            </div>
                            <div class="jj-body">
                                <div class="avatar">
                                    <i class="fa-solid {{ $j->ikon ?: 'fa-user-tie' }}"></i>
                                    @php($fotoJenjang = $j->foto_profil_url ?: $j->foto_url)
                                    @if ($fotoJenjang)
                                        <img src="{{ $fotoJenjang }}" alt="{{ $j->nama }}" loading="lazy">
                                    @endif
                                </div>
                                <h3>{{ $j->nama }}</h3>
                                <span>Ketua {{ $j->kode }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============ BIDANG & SEKSI ============ --}}
    @if ($bidang->isNotEmpty())
        <section class="sj-sec alt" id="bidang">
            <div class="sj-wrap">
                <div class="sj-head">
                    <div class="sj-eyebrow">Bidang &amp; Seksi</div>
                    <h2>Bidang pelayanan pesantren</h2>
                    <p>Setiap bidang memiliki peran penting dalam menunjang kegiatan belajar dan kehidupan santri.</p>
                </div>

                <div class="bidang">
                    @foreach ($bidang as $b)
                        <div class="bidang-cell sj-rv">
                            <article class="bidang-item">
                                <span class="bidang-no" aria-hidden="true"></span>
                                <div class="bidang-ico"><i class="fa-solid {{ $b->ikon ?: 'fa-circle-check' }}"></i></div>
                                <div class="bidang-body">
                                    <h3>{{ $b->nama }}</h3>
                                    @if ($b->keterangan)
                                        <p>{{ $b->keterangan }}</p>
                                    @endif
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============ CTA ============ --}}
    <section class="sj-sec" id="kontak">
        <div class="sj-wrap">
            <div class="sj-cta">
                <div>
                    <h2>Ada yang ingin ditanyakan kepada pengurus?</h2>
                    <p>Hubungi kami untuk informasi pendaftaran, kunjungan santri, atau kerja sama.</p>
                </div>
                <a href="{{ route('kontak') }}" class="sj-btn">Hubungi kami <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        </div>
    </section>
</div>

<script>
    (function () {
        var els = document.querySelectorAll('.sj-rv');
        if (!('IntersectionObserver' in window)) {
            els.forEach(function (el) { el.classList.add('in'); });
            return;
        }
        var obs = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) { en.target.classList.add('in'); obs.unobserve(en.target); }
            });
        }, { threshold: 0.12 });
        els.forEach(function (el, i) {
            el.style.transitionDelay = ((i % 4) * 70) + 'ms';
            obs.observe(el);
        });
    })();
</script>
@endsection