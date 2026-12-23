@extends('layouts.app')

@section('title', 'Pendaftaran Santri Baru - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $jenjangList = \App\Http\Controllers\Public\PendaftaranOnlineController::pilihanJenjang();
        $pendaftaranDitutup = count($jenjangList) === 0;
        $jenisKelaminList = \App\Models\Santri::JENIS_KELAMIN;
    @endphp

    <style>
        .da-page {
            --da-green: #17402f;
            --da-green-2: #1d4d3a;
            --da-green-3: #25684d;
            --da-gold: #b7791f;
            --da-gold-light: #f3d9a0;
            --da-cream: #f3f1ea;
            --da-paper: #fbfaf6;
            --da-ink: #1f2a24;
            --da-muted: #66716b;
            --da-line: #e4e0d4;
            color: var(--da-ink);
            font-family: 'Poppins', system-ui, sans-serif;
            background: linear-gradient(180deg, var(--da-cream) 0%, var(--da-paper) 42%, var(--da-cream) 100%);
            padding-bottom: 56px;
        }
        .da-page *, .da-page *::before, .da-page *::after { box-sizing: border-box; }
        /* Lebar konten mengikuti halaman profil: desktop 90%, mobile 92%. */
        .da-wrap { width: min(1200px, 90%); margin-inline: auto; }

        /* ====== Hero ====== */
        .da-hero {
            position: relative;
            overflow: hidden;
            padding: 40px 0 78px;
            color: #fff;
            background: linear-gradient(135deg, #143a2a 0%, var(--da-green) 45%, var(--da-green-3) 100%);
        }
        .da-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, .12) 1px, transparent 1px);
            background-size: 24px 24px;
            opacity: .45;
            -webkit-mask-image: radial-gradient(ellipse at 50% 20%, #000, transparent 78%);
            mask-image: radial-gradient(ellipse at 50% 20%, #000, transparent 78%);
        }
        .da-hero::after {
            content: "";
            position: absolute;
            right: -120px;
            top: -150px;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(243, 217, 160, .18), transparent 70%);
        }
        .da-hero .da-wrap { position: relative; z-index: 1; }
        .da-crumb {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-bottom: 26px;
            font-size: 12.5px;
            color: rgba(255, 255, 255, .7);
        }
        .da-crumb a { color: #fff; text-decoration: none; }
        .da-crumb a:hover { color: var(--da-gold-light); }
        .da-crumb i { font-size: 9px; opacity: .6; }
        .da-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: var(--da-gold-light);
        }
        .da-eyebrow::before { content: ""; width: 24px; height: 2px; background: currentColor; }
        .da-hero h1 {
            margin: 0 0 14px;
            max-width: 720px;
            font-size: clamp(1.65rem, 3.6vw, 2.55rem);
            font-weight: 800;
            line-height: 1.22;
            letter-spacing: -.02em;
            color: #fff;
        }
        .da-hero h1 span { color: var(--da-gold-light); }
        .da-hero p {
            margin: 0;
            max-width: 60ch;
            font-size: .95rem;
            line-height: 1.8;
            color: rgba(255, 255, 255, .82);
        }

        /* ====== Isi utama ====== */
        .da-main { position: relative; margin-top: -42px; z-index: 2; }
        .da-alerts { display: flex; flex-direction: column; gap: 14px; margin-bottom: 20px; }
        .da-alert {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 16px 18px;
            border-radius: 18px;
            border: 1px solid;
            font-size: .8rem;
            line-height: 1.65;
            box-shadow: 0 14px 30px -24px rgba(23, 64, 47, .5);
        }
        .da-alert i { margin-top: 2px; font-size: .95rem; }
        .da-alert strong { display: block; margin-bottom: 2px; font-size: .85rem; font-weight: 800; }
        .da-alert.ok { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
        .da-alert.err { background: #fff1f2; border-color: #fecdd3; color: #9f1239; }
        .da-alert.warn { background: #fffbeb; border-color: #fde68a; color: #92400e; }
        .da-alert ul { margin: 6px 0 0; padding-left: 18px; }
        .da-alert li + li { margin-top: 3px; }

        .da-layout {
            display: grid;
            grid-template-columns: 310px minmax(0, 1fr);
            gap: 24px;
            align-items: start;
        }

        /* ====== Panel samping ====== */
        .da-side { display: flex; flex-direction: column; gap: 18px; }
        .da-side-card {
            padding: 22px;
            border: 1px solid var(--da-line);
            border-radius: 22px;
            background: #fff;
            box-shadow: 0 20px 44px -34px rgba(23, 64, 47, .45);
        }
        .da-side-card h3 {
            margin: 0 0 14px;
            font-size: .86rem;
            font-weight: 800;
            color: var(--da-green);
        }
        .da-steps { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 14px; }
        .da-steps li { display: flex; gap: 12px; }
        .da-steps .n {
            display: grid;
            place-items: center;
            flex: 0 0 28px;
            height: 28px;
            border-radius: 9px;
            background: #eef6f1;
            color: var(--da-green-3);
            font-size: .72rem;
            font-weight: 800;
        }
        .da-steps strong { display: block; font-size: .78rem; font-weight: 700; color: var(--da-ink); }
        .da-steps span { display: block; margin-top: 2px; font-size: .72rem; line-height: 1.65; color: var(--da-muted); }
        .da-side-card.note { background: linear-gradient(160deg, #f7fbf8, #eef6f1); }
        .da-side-card.note ul { margin: 0; padding-left: 16px; font-size: .74rem; line-height: 1.8; color: #46554d; }
        .da-side-card.note li + li { margin-top: 6px; }

        /* ====== Kartu formulir ====== */
        .da-form-card {
            position: relative;
            overflow: hidden;
            padding: clamp(22px, 3.4vw, 38px);
            border: 1px solid var(--da-line);
            border-radius: 26px;
            background: #fff;
            box-shadow: 0 26px 60px -38px rgba(23, 64, 47, .45);
        }
        .da-form-card::before {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            top: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--da-green), var(--da-green-3), var(--da-gold));
        }
        .da-form { display: flex; flex-direction: column; gap: 26px; }
        .da-hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }

        .da-section { display: flex; flex-direction: column; gap: 16px; }
        .da-section + .da-section { padding-top: 24px; border-top: 1px solid var(--da-line); }
        .da-sec-head { display: flex; align-items: center; gap: 12px; }
        .da-sec-no {
            display: grid;
            place-items: center;
            flex: 0 0 34px;
            height: 34px;
            border-radius: 11px;
            background: linear-gradient(135deg, var(--da-green), var(--da-green-3));
            color: var(--da-gold-light);
            font-size: .78rem;
            font-weight: 800;
        }
        .da-sec-head h2 {
            margin: 0;
            font-size: .92rem;
            font-weight: 800;
            color: var(--da-ink);
        }
        .da-sec-head p {
            margin: 2px 0 0;
            font-size: .72rem;
            line-height: 1.55;
            color: var(--da-muted);
        }

        .da-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }
        .da-full { grid-column: 1 / -1; }
        .da-field label {
            display: block;
            margin-bottom: 6px;
            font-size: .74rem;
            font-weight: 700;
            color: #33443b;
        }
        .da-field label .req { color: #e11d48; }
        .da-input {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid #d6d3c8;
            border-radius: 12px;
            background: #fff;
            color: var(--da-ink);
            font: inherit;
            font-size: .82rem;
            line-height: 1.55;
            box-shadow: 0 1px 2px rgba(23, 64, 47, .04);
            transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
        }
        .da-input::placeholder { color: #9aa39d; }
        .da-input:focus {
            outline: none;
            border-color: var(--da-green-3);
            box-shadow: 0 0 0 4px rgba(37, 104, 77, .12);
        }
        textarea.da-input { resize: vertical; min-height: 92px; }
        select.da-input { cursor: pointer; }
        .da-input:disabled { cursor: not-allowed; opacity: .6; background: #f5f4ef; }
        .da-help { margin: 6px 0 0; font-size: .7rem; line-height: 1.65; color: var(--da-muted); }
        .da-error { margin: 5px 0 0; font-size: .7rem; font-weight: 600; color: #be123c; }

        .da-submit {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding-top: 22px;
            border-top: 1px solid var(--da-line);
        }
        .da-submit p {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            font-size: .72rem;
            font-weight: 600;
            color: var(--da-muted);
        }
        .da-submit p i { color: var(--da-green-3); }
        .da-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 13px 26px;
            border: 0;
            border-radius: 999px;
            background: linear-gradient(135deg, var(--da-green), var(--da-green-3));
            color: #fff;
            font: inherit;
            font-size: .82rem;
            font-weight: 700;
            letter-spacing: .02em;
            cursor: pointer;
            box-shadow: 0 14px 26px -16px rgba(23, 64, 47, .7);
            transition: transform .2s ease, box-shadow .2s ease, opacity .2s ease;
        }
        .da-btn:hover { transform: translateY(-2px); box-shadow: 0 18px 30px -16px rgba(23, 64, 47, .7); }
        .da-btn:disabled { cursor: not-allowed; opacity: .5; transform: none; box-shadow: none; }

        @media (max-width: 960px) {
            .da-layout { grid-template-columns: 1fr; }
            .da-side { order: 2; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 640px) {
            .da-wrap { width: min(1200px, 92%); }
            .da-hero { padding: 30px 0 64px; }
            .da-main { margin-top: -34px; }
            .da-form-card { padding: 22px 18px; border-radius: 20px; }
            .da-side { grid-template-columns: 1fr; }
            .da-grid { grid-template-columns: 1fr; }
            .da-btn { width: 100%; }
        }
    </style>

    <div class="da-page">
        <header class="da-hero">
            <div class="da-wrap">
                <nav class="da-crumb" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Beranda</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Pendaftaran</span>
                </nav>

                <div class="da-eyebrow">PPDB 2026/2027</div>
                <h1>Pendaftaran <span>Santri Baru</span></h1>
                <p>
                    Isi data calon santri dengan benar. Gunakan email orang tua/wali yang aktif — email tersebut
                    menjadi akun login Portal Wali Santri setelah pendaftaran diverifikasi admin.
                </p>
            </div>
        </header>

        <main class="da-main">
            <div class="da-wrap">

                {{-- ALERT --}}
                @if (session('success') || $pendaftaranDitutup || $errors->any())
                    <div class="da-alerts">
                        @if (session('success'))
                            <div class="da-alert ok">
                                <i class="fa-solid fa-circle-check"></i>
                                <div>
                                    <strong>Alhamdulillah, Pendaftaran Berhasil!</strong>
                                    {{ session('success') }}
                                </div>
                            </div>
                        @endif

                        @if ($pendaftaranDitutup)
                            <div class="da-alert warn">
                                <i class="fa-solid fa-lock"></i>
                                <div>
                                    <strong>Pendaftaran Santri Baru Sedang Ditutup</strong>
                                    Belum ada jenjang yang membuka pendaftaran saat ini. Silakan hubungi admin pesantren
                                    untuk informasi gelombang pendaftaran berikutnya.
                                </div>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="da-alert err">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                <div>
                                    <strong>Terjadi Kesalahan Pengisian Formulir</strong>
                                    <ul>
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                <div class="da-layout">

                    {{-- ===== PANEL INFORMASI ===== --}}
                    <aside class="da-side">
                        <div class="da-side-card">
                            <h3>Alur Pendaftaran</h3>
                            <ol class="da-steps">
                                <li>
                                    <span class="n">1</span>
                                    <div>
                                        <strong>Isi formulir</strong>
                                        <span>Lengkapi data calon santri, orang tua/wali, dan sekolah asal.</span>
                                    </div>
                                </li>
                                <li>
                                    <span class="n">2</span>
                                    <div>
                                        <strong>Verifikasi admin</strong>
                                        <span>Admin jenjang memeriksa dan memverifikasi data pendaftaran Anda.</span>
                                    </div>
                                </li>
                                <li>
                                    <span class="n">3</span>
                                    <div>
                                        <strong>Akun wali dibuat</strong>
                                        <span>Setelah diterima, akun Portal Wali Santri dikirim ke email wali.</span>
                                    </div>
                                </li>
                            </ol>
                        </div>

                        <div class="da-side-card note">
                            <h3>Catatan Penting</h3>
                            <ul>
                                <li>Email <b>orang tua/wali</b> menjadi akun login Portal Wali Santri.</li>
                                <li>Email <b>santri</b> harus berbeda dan dipakai untuk akun alumni saat lulus.</li>
                                <li>NISN boleh dikosongkan jika belum memilikinya.</li>
                                <li>Simpan nomor pendaftaran yang muncul setelah formulir dikirim.</li>
                            </ul>
                        </div>
                    </aside>

                    {{-- ===== FORMULIR ===== --}}
                    <div class="da-form-card">
                        <form action="{{ route('pendaftaran.store') }}" method="POST" class="da-form">
                            @csrf

                            {{-- Honeypot: tersembunyi dari pengguna, bot biasanya mengisinya. --}}
                            <div class="da-hp" aria-hidden="true">
                                <label for="website">Jangan isi kolom ini</label>
                                <input id="website" type="text" name="website" value="{{ old('website') }}"
                                    tabindex="-1" autocomplete="off">
                            </div>

                            {{-- ============ 1. DATA CALON SANTRI ============ --}}
                            <section class="da-section">
                                <div class="da-sec-head">
                                    <span class="da-sec-no">1</span>
                                    <div>
                                        <h2>Data Calon Santri</h2>
                                        <p>Identitas pokok calon santri.</p>
                                    </div>
                                </div>

                                <div class="da-grid">
                                    <div class="da-field da-full">
                                        <label for="nama_lengkap">Nama Lengkap <span class="req">*</span></label>
                                        <input id="nama_lengkap" type="text" name="nama_lengkap"
                                            value="{{ old('nama_lengkap') }}" required maxlength="255"
                                            class="da-input" placeholder="Contoh: Ahmad Zaky Al-Fatih">
                                        @error('nama_lengkap') <p class="da-error">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="da-field">
                                        <label for="jenis_kelamin">Jenis Kelamin <span class="req">*</span></label>
                                        <select id="jenis_kelamin" name="jenis_kelamin" required class="da-input">
                                            <option value="">— Pilih Jenis Kelamin —</option>
                                            @foreach ($jenisKelaminList as $kode => $label)
                                                <option value="{{ $kode }}" @selected(old('jenis_kelamin') === $kode)>
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('jenis_kelamin') <p class="da-error">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="da-field">
                                        <label for="tempat_tanggal_lahir">Tempat, Tanggal Lahir <span class="req">*</span></label>
                                        <input id="tempat_tanggal_lahir" type="text" name="tempat_tanggal_lahir"
                                            value="{{ old('tempat_tanggal_lahir') }}" required maxlength="255"
                                            class="da-input" placeholder="Contoh: Padang Lawas, 12 Januari 2012">
                                        @error('tempat_tanggal_lahir') <p class="da-error">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="da-field">
                                        <label for="no_hp_aktif">Nomor Handphone Aktif (WA) <span class="req">*</span></label>
                                        <input id="no_hp_aktif" type="text" name="no_hp_aktif"
                                            value="{{ old('no_hp_aktif') }}" required maxlength="16"
                                            class="da-input" placeholder="Contoh: 081234567890" inputmode="tel">
                                        @error('no_hp_aktif') <p class="da-error">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="da-field">
                                        <label for="email_santri">Email Santri <span class="req">*</span></label>
                                        <input id="email_santri" type="email" name="email_santri"
                                            value="{{ old('email_santri') }}" required maxlength="255"
                                            class="da-input" placeholder="email.santri@gmail.com" autocomplete="email">
                                        <p class="da-help">
                                            Harus berbeda dari email wali. Menjadi username Portal Alumni dan tempat
                                            pengiriman kredensial saat lulus.
                                        </p>
                                        @error('email_santri') <p class="da-error">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="da-field da-full">
                                        <label for="jenjang_tujuan">Pilihan Jenjang <span class="req">*</span></label>
                                        <select id="jenjang_tujuan" name="jenjang_tujuan" required class="da-input"
                                            @disabled($pendaftaranDitutup)>
                                            <option value="">— Pilih Jenjang —</option>
                                            @foreach ($jenjangList as $jenjang)
                                                <option value="{{ $jenjang }}" @selected(old('jenjang_tujuan') === $jenjang)>
                                                    {{ $jenjang }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @if ($pendaftaranDitutup)
                                            <p class="da-help">Pendaftaran ditutup untuk seluruh jenjang.</p>
                                        @endif
                                        @error('jenjang_tujuan') <p class="da-error">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="da-field da-full">
                                        <label for="alamat_domisili">Alamat Tinggal (Domisili) <span class="req">*</span></label>
                                        <textarea id="alamat_domisili" name="alamat_domisili" rows="3" required
                                            maxlength="1000" class="da-input"
                                            placeholder="Contoh: Jl. Lintas Pinarik, Desa Manggis, Kec. Batang Lubu Sutam">{{ old('alamat_domisili') }}</textarea>
                                        @error('alamat_domisili') <p class="da-error">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </section>

                            {{-- ============ 2. DATA ORANG TUA / WALI ============ --}}
                            <section class="da-section">
                                <div class="da-sec-head">
                                    <span class="da-sec-no">2</span>
                                    <div>
                                        <h2>Data Orang Tua / Wali</h2>
                                        <p>Wali yang terdaftar dan akan menerima akun Portal Wali Santri.</p>
                                    </div>
                                </div>

                                <div class="da-grid">
                                    <div class="da-field">
                                        <label for="nama_ortu_wali">Nama Orang Tua (Wali) <span class="req">*</span></label>
                                        <input id="nama_ortu_wali" type="text" name="nama_ortu_wali"
                                            value="{{ old('nama_ortu_wali') }}" required maxlength="255"
                                            class="da-input" placeholder="Contoh: Budi Santoso">
                                        @error('nama_ortu_wali') <p class="da-error">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="da-field">
                                        <label for="no_hp_ortu">Nomor Handphone Orang Tua <span class="req">*</span></label>
                                        <input id="no_hp_ortu" type="text" name="no_hp_ortu"
                                            value="{{ old('no_hp_ortu') }}" required maxlength="16"
                                            class="da-input" placeholder="Contoh: 081234567890" inputmode="tel">
                                        @error('no_hp_ortu') <p class="da-error">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="da-field da-full">
                                        <label for="email">Email Orang Tua / Wali <span class="req">*</span></label>
                                        <input id="email" type="email" name="email" value="{{ old('email') }}"
                                            required maxlength="255" class="da-input"
                                            placeholder="email.orangtua@gmail.com" autocomplete="email">
                                        <p class="da-help">
                                            Email milik orang tua/wali. Setelah pendaftaran diterima, username dan kata
                                            sandi Portal Wali Santri dikirim ke email ini.
                                        </p>
                                        @error('email') <p class="da-error">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </section>

                            {{-- ============ 3. SEKOLAH ASAL ============ --}}
                            <section class="da-section">
                                <div class="da-sec-head">
                                    <span class="da-sec-no">3</span>
                                    <div>
                                        <h2>Sekolah Asal</h2>
                                        <p>Riwayat pendidikan terakhir calon santri.</p>
                                    </div>
                                </div>

                                <div class="da-grid">
                                    <div class="da-field da-full">
                                        <label for="asal_sekolah">Sekolah Asal <span class="req">*</span></label>
                                        <input id="asal_sekolah" type="text" name="asal_sekolah"
                                            value="{{ old('asal_sekolah') }}" required maxlength="255"
                                            class="da-input" placeholder="Contoh: SD Negeri 01 Manggis">
                                        @error('asal_sekolah') <p class="da-error">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="da-field da-full">
                                        <label for="alamat_sekolah">Alamat Sekolah Asal <span class="req">*</span></label>
                                        <textarea id="alamat_sekolah" name="alamat_sekolah" rows="3" required
                                            maxlength="1000" class="da-input"
                                            placeholder="Alamat lengkap sekolah asal">{{ old('alamat_sekolah') }}</textarea>
                                        @error('alamat_sekolah') <p class="da-error">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="da-field">
                                        <label for="tahun_lulus">Tahun Lulus <span class="req">*</span></label>
                                        <input id="tahun_lulus" type="text" name="tahun_lulus"
                                            value="{{ old('tahun_lulus') }}" required inputmode="numeric"
                                            maxlength="4" pattern="[0-9]{4}" class="da-input"
                                            placeholder="Contoh: 2026">
                                        @error('tahun_lulus') <p class="da-error">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="da-field">
                                        <label for="nisn">NISN</label>
                                        <input id="nisn" type="text" name="nisn" value="{{ old('nisn') }}"
                                            maxlength="20" inputmode="numeric" class="da-input"
                                            placeholder="Contoh: 1234567890">
                                        <p class="da-help">Opsional jika belum memiliki NISN.</p>
                                        @error('nisn') <p class="da-error">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </section>

                            <div class="da-submit">
                                <p>
                                    <i class="fa-solid fa-circle-info"></i>
                                    Pastikan seluruh data sudah benar sebelum dikirim.
                                </p>
                                <button type="submit" class="da-btn" @disabled($pendaftaranDitutup)>
                                    <i class="fa-solid fa-paper-plane"></i> Kirim Pendaftaran
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </main>
    </div>
@endsection
