@extends('layouts.app')

@section('title', 'Jenjang Pendidikan - Pondok Pesantren Babul Hasanah')

@section('content')

    <style>
        .jl-page {
            --gold: #b7791f; --gold-text: #955f0f; --gold-soft: #fdf4e0; --gold-light: #f3d9a0;
            font-family: 'Poppins', system-ui, -apple-system, sans-serif; color: var(--ink);
            font-size: 15px; line-height: 1.65;
            background:
                radial-gradient(900px 500px at 100% -5%, rgba(183, 121, 31, .07), transparent 60%),
                radial-gradient(800px 500px at -10% 30%, rgba(23, 64, 47, .05), transparent 60%),
                var(--paper);
        }
        .jl-page *, .jl-page *::before, .jl-page *::after { box-sizing: border-box; }
        .jl-page h1, .jl-page h2, .jl-page h3 { margin: 0; font-weight: 800; line-height: 1.3; color: var(--green); letter-spacing: -.015em; }
        .jl-page p { margin: 0; }
        .jl-wrap { width: min(1200px, 90%); margin-inline: auto; }

        /* ====== HERO ====== */
        .jl-hero { position: relative; overflow: hidden; color: #fff; padding: 44px 0 62px;
            background: linear-gradient(135deg, var(--green) 0%, var(--green-2) 62%, #2a6a4d 100%); }
        .jl-hero::before { content: ""; position: absolute; right: -120px; top: -120px; width: 380px; height: 380px;
            border-radius: 50%; border: 60px solid rgba(255, 255, 255, .045); }
        .jl-hero::after { content: ""; position: absolute; left: -90px; bottom: -160px; width: 320px; height: 320px;
            border-radius: 50%; background: rgba(18, 184, 134, .14); filter: blur(40px); }
        .jl-hero .jl-wrap { position: relative; z-index: 1; }
        .jl-crumb { font-size: 13px; color: rgba(255, 255, 255, .72); margin-bottom: 24px; overflow-wrap: anywhere; }
        .jl-crumb a { color: #fff; text-decoration: none; }
        .jl-crumb a:hover { color: var(--gold-light); text-decoration: underline; }
        .jl-crumb i { font-size: 9px; margin: 0 7px; opacity: .7; }
        .jl-eyebrow { display: inline-flex; align-items: center; gap: 9px; font-size: .72rem; font-weight: 800;
            letter-spacing: .16em; text-transform: uppercase; color: var(--gold-light); margin-bottom: 14px; }
        .jl-hero h1 { font-size: clamp(1.9rem, 4.4vw, 3rem); color: #fff; margin-bottom: 14px; max-width: 900px; }
        .jl-hero .jl-lead { max-width: 660px; color: rgba(255, 255, 255, .86); font-size: 1.02rem; line-height: 1.8; }
        .jl-hero-meta { display: flex; flex-wrap: wrap; gap: 9px; margin-top: 26px; }
        .jl-meta { display: inline-flex; align-items: center; gap: 8px; padding: 8px 15px; border-radius: 999px;
            background: rgba(255, 255, 255, .1); border: 1px solid rgba(255, 255, 255, .22);
            color: #fff; font-size: .8rem; font-weight: 600; }
        .jl-meta i { color: var(--gold-light); }

        /* ====== DAFTAR JENJANG ====== */
        .jl-main { padding: 64px 0 72px; }
        .jl-head { max-width: 720px; margin: 0 auto 34px; text-align: center; }
        .jl-head .jl-eyebrow { color: var(--gold-text); }
        .jl-head h2 { font-size: clamp(1.55rem, 2.8vw, 2.15rem); margin-bottom: 10px; }
        .jl-head p { color: var(--muted); font-size: .98rem; line-height: 1.8; }

        .jl-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 20px; }

        .jl-card { display: flex; flex-direction: column; overflow: hidden; text-decoration: none; color: inherit;
            background: #fff; border: 1px solid var(--line); border-radius: 22px;
            box-shadow: 0 16px 36px -30px rgba(23, 64, 47, .4);
            transition: transform .28s ease, box-shadow .28s ease, border-color .28s ease; }
        .jl-card:hover { transform: translateY(-6px); border-color: rgba(18, 184, 134, .45);
            box-shadow: 0 28px 48px -30px rgba(23, 64, 47, .5); }

        .jl-thumb { position: relative; aspect-ratio: 16 / 9; overflow: hidden; background: var(--green); }
        .jl-thumb img { width: 100%; height: 100%; object-fit: cover; display: block;
            transition: transform .5s ease; }
        .jl-card:hover .jl-thumb img { transform: scale(1.06); }
        .jl-thumb::after { content: ""; position: absolute; inset: 0;
            background: linear-gradient(to top, rgba(15, 46, 34, .78) 0%, rgba(15, 46, 34, .1) 55%, transparent 100%); }
        .jl-thumb-badge { position: absolute; left: 14px; top: 14px; z-index: 1; display: inline-flex;
            align-items: center; gap: 7px; padding: 6px 12px; border-radius: 999px;
            background: rgba(0, 0, 0, .45); backdrop-filter: blur(4px); color: #fff;
            font-size: .68rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
        .jl-thumb-title { position: absolute; left: 16px; right: 16px; bottom: 14px; z-index: 1;
            color: #fff; font-size: 1.05rem; font-weight: 800; line-height: 1.35; overflow-wrap: anywhere; }
        .jl-thumb-logo { position: absolute; right: 12px; top: 12px; z-index: 1; width: 44px; height: 44px;
            display: grid; place-items: center; padding: 5px; border-radius: 14px;
            background: rgba(255, 255, 255, .94); box-shadow: 0 10px 22px -12px rgba(15, 46, 34, .55);
            backdrop-filter: blur(4px); }
        .jl-thumb-logo img { width: 100%; height: 100%; object-fit: contain; display: block; transition: none; }
        .jl-card:hover .jl-thumb-logo img { transform: none; }

        .jl-body { display: flex; flex-direction: column; gap: 10px; flex: 1; padding: 20px; }
        .jl-body p { color: var(--muted); font-size: .9rem; line-height: 1.7; overflow-wrap: anywhere; }
        .jl-more { margin-top: auto; display: inline-flex; align-items: center; gap: 8px;
            color: var(--emerald-d); font-size: .85rem; font-weight: 700; }
        .jl-more i { transition: transform .25s ease; }
        .jl-card:hover .jl-more i { transform: translateX(4px); }

        /* ====== CTA ====== */
        .jl-cta-sec { padding: 0 0 76px; }
        .jl-cta { position: relative; overflow: hidden; display: flex; flex-wrap: wrap; align-items: center;
            justify-content: space-between; gap: 26px; padding: 40px 44px; border-radius: 28px; color: #fff;
            background: linear-gradient(135deg, var(--green), var(--green-2) 70%, #2a6a4d);
            box-shadow: 0 30px 60px -40px rgba(23, 64, 47, .8); }
        .jl-cta::before { content: ""; position: absolute; right: -70px; top: -70px; width: 240px; height: 240px;
            border-radius: 50%; border: 42px solid rgba(255, 255, 255, .05); }
        .jl-cta-text { position: relative; z-index: 1; max-width: 560px; }
        .jl-cta-text span { display: inline-block; font-size: .7rem; font-weight: 800; letter-spacing: .16em;
            text-transform: uppercase; color: var(--gold-light); margin-bottom: 10px; }
        .jl-cta h2 { color: #fff; font-size: clamp(1.35rem, 2.6vw, 1.9rem); margin-bottom: 10px; }
        .jl-cta p { color: rgba(255, 255, 255, .85); line-height: 1.75; }
        .jl-cta-actions { position: relative; z-index: 1; display: flex; flex-wrap: wrap; gap: 12px; }
        .jl-btn { display: inline-flex; align-items: center; gap: 10px; padding: 14px 26px; border-radius: 999px;
            font-size: .88rem; font-weight: 700; text-decoration: none; white-space: nowrap; transition: all .24s ease; }
        .jl-btn.solid { background: var(--gold-light); color: var(--green); }
        .jl-btn.solid:hover { background: #fff; transform: translateY(-2px); }
        .jl-btn.outline { border: 1px solid rgba(255, 255, 255, .4); color: #fff; }
        .jl-btn.outline:hover { background: rgba(255, 255, 255, .12); border-color: #fff; transform: translateY(-2px); }

        .jl-empty { text-align: center; padding: 50px 20px; border: 1px dashed var(--line);
            border-radius: 22px; background: #fff; color: var(--muted); }

        /* ====== RESPONSIF ====== */
        @media (max-width: 640px) {
            .jl-wrap { width: min(1200px, 92%); }
            .jl-hero { padding: 30px 0 48px; }
            .jl-hero h1 { font-size: clamp(1.6rem, 7vw, 2.1rem); }
            .jl-hero .jl-lead { font-size: .95rem; line-height: 1.7; }
            .jl-hero-meta { gap: 8px; margin-top: 18px; }
            .jl-meta { font-size: .72rem; padding: 7px 12px; }
            .jl-main { padding: 44px 0 52px; }
            .jl-head { margin-bottom: 26px; text-align: left; }
            .jl-grid { grid-template-columns: 1fr; gap: 16px; }
            .jl-body { padding: 18px; }
            .jl-cta-sec { padding-bottom: 56px; }
            .jl-cta { padding: 30px 22px; border-radius: 24px; }
            .jl-cta-actions { width: 100%; }
            .jl-btn { flex: 1 1 auto; justify-content: center; }
        }
        @media (max-width: 420px) {
            .jl-cta-actions { flex-direction: column; }
            .jl-btn { width: 100%; }
        }
    </style>

    <div class="jl-page">
        {{-- HERO --}}
        <section class="jl-hero">
            <div class="jl-wrap">
                <nav class="jl-crumb" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Jenjang</span>
                </nav>
                <div class="jl-eyebrow"><i class="fa-solid fa-graduation-cap"></i> Pendidikan</div>
                <h1>Jenjang Pendidikan</h1>
                <p class="jl-lead">
                    Pondok Pesantren Babul Hasanah menyelenggarakan pendidikan berjenjang, dari pengenalan
                    dasar ilmu agama hingga pendalaman kitab. Pilih jenjang untuk melihat profil lengkapnya.
                </p>
                <div class="jl-hero-meta">
                    <span class="jl-meta"><i class="fa-solid fa-layer-group"></i> {{ count($daftar) }} jenjang</span>
                    <span class="jl-meta"><i class="fa-solid fa-location-dot"></i> Padang Lawas, Sumatera Utara</span>
                </div>
            </div>
        </section>

        {{-- DAFTAR --}}
        <section class="jl-main">
            <div class="jl-wrap">
                <div class="jl-head">
                    <div class="jl-eyebrow"><i class="fa-solid fa-list"></i> Pilihan Program</div>
                    <h2>Pilih Jenjang yang Sesuai</h2>
                    <p>Setiap jenjang memiliki kurikulum, kegiatan, dan capaian lulusan yang disusun sesuai tingkatannya.</p>
                </div>

                @if (count($daftar) === 0)
                    <div class="jl-empty">Belum ada jenjang pendidikan yang ditambahkan.</div>
                @else
                    <div class="jl-grid">
                        @foreach ($daftar as $d)
                            <a href="{{ route('jenjang.show', $d['slug']) }}" class="jl-card">
                                <div class="jl-thumb">
                                    <img src="{{ $d['banner_url'] }}" alt="{{ $d['nama'] }}" loading="lazy">
                                    @if (! empty($d['logo_url']))
                                        <span class="jl-thumb-logo">
                                            <img src="{{ $d['logo_url'] }}" alt="Logo {{ $d['nama'] }}" loading="lazy">
                                        </span>
                                    @endif
                                    <span class="jl-thumb-badge" style="background: {{ $d['warna'] }}">
                                        <i class="fa-solid {{ $d['ikon'] ?: 'fa-graduation-cap' }}"></i>
                                        {{ $d['kode'] }}
                                    </span>
                                    <span class="jl-thumb-title">{{ $d['nama'] }}</span>
                                </div>
                                <div class="jl-body">
                                    <p>{{ \Illuminate\Support\Str::limit($d['tagline'], 120) }}</p>
                                    <span class="jl-more">Lihat profil <i class="fa-solid fa-arrow-right"></i></span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- CTA --}}
        <section class="jl-cta-sec">
            <div class="jl-wrap">
                <div class="jl-cta">
                    <div class="jl-cta-text">
                        <span>Pendaftaran Santri Baru</span>
                        <h2>Siap bergabung dengan Babul Hasanah?</h2>
                        <p>Daftarkan putra-putri Anda dan pilih jenjang yang paling sesuai dengan usia serta kebutuhannya.</p>
                    </div>
                    <div class="jl-cta-actions">
                        <a href="{{ route('pendaftaran.index') }}" class="jl-btn solid">
                            Daftar Sekarang <i class="fa-solid fa-arrow-right"></i>
                        </a>
                        <a href="{{ route('kontak') }}" class="jl-btn outline">
                            Hubungi Admin <i class="fa-solid fa-headset"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>

@endsection
