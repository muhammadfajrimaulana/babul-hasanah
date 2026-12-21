@extends('layouts.admin')

@section('title', $mode === 'edit'
    ? 'Form Edit Jenjang - '.$jenjang['singkatan'].' - Pondok Pesantren Babul Hasanah'
    : 'Form Tambah Jenjang - Pondok Pesantren Babul Hasanah')

@section('content')
    @include('partials.toast')

    @php
        $errorForm = collect($errors->messages())
            ->map(static fn ($pesan): string => (string) (is_array($pesan) ? ($pesan[0] ?? '') : $pesan))
            ->all();

        $tahunDefault = in_array(\App\Support\Akademik::tahunAjaranAktif(), ['2024/2025', '2025/2026', '2026/2027'], true)
            ? \App\Support\Akademik::tahunAjaranAktif()
            : '2026/2027';

        $formDasar = $mode === 'edit' && is_array($jenjang)
            ? [
                'kode' => strtoupper((string) ($jenjang['kode'] ?? '')),
                'nama' => (string) ($jenjang['nama'] ?? ''),
                'singkatan' => (string) ($jenjang['singkatan'] ?? ''),
                'deskripsi' => (string) ($jenjang['deskripsi'] ?? ''),
                'kepala_id' => (string) ($jenjang['kepala_id'] ?? ''),
                'aktif' => ! empty($jenjang['aktif']) ? '1' : '0',
                'tahun_ajaran' => (string) ($jenjang['tahun_ajaran'] ?? $tahunDefault),
                'jumlah_kelas_maksimal' => (string) (int) ($jenjang['jumlah_kelas_maksimal'] ?? 10),
                'kapasitas_kelas' => (string) (int) ($jenjang['kapasitas_kelas'] ?? 30),
                'sistem_penilaian' => (string) ($jenjang['sistem_penilaian'] ?? 'Kurikulum Merdeka'),
                'tampil_dashboard' => (bool) ($jenjang['tampil_dashboard'] ?? true),
                'terima_santri_baru' => (bool) ($jenjang['terima_santri_baru'] ?? true),
                'warna' => (string) ($jenjang['warna'] ?? '#16A34A'),
                'ikon' => (string) ($jenjang['ikon'] ?? 'fa-graduation-cap'),
            ]
            : [
                'kode' => '',
                'nama' => '',
                'singkatan' => '',
                'deskripsi' => '',
                'kepala_id' => '',
                'aktif' => '1',
                'tahun_ajaran' => $tahunDefault,
                'jumlah_kelas_maksimal' => '10',
                'kapasitas_kelas' => '30',
                'sistem_penilaian' => 'Kurikulum Merdeka',
                'tampil_dashboard' => true,
                'terima_santri_baru' => true,
                'warna' => '#16A34A',
                'ikon' => 'fa-graduation-cap',
            ];

        $judulForm = $mode === 'edit'
            ? 'Form Edit Jenjang - '.$jenjang['singkatan']
            : 'Form Tambah Jenjang Baru';
        $subjudulForm = $mode === 'edit'
            ? $jenjang['nama']
            : 'Lengkapi identitas, pengaturan akademik, dan tampilan jenjang pendidikan baru.';
        $kelasDasar = 'h-11 w-full rounded-xl border bg-white px-3.5 text-sm font-semibold outline-none transition placeholder:font-normal placeholder:text-slate-400 focus:ring-2 dark:bg-slate-800 dark:text-white dark:placeholder:text-slate-500';
        $kelasSelect = 'h-11 w-full cursor-pointer appearance-none rounded-xl border bg-white pr-9 text-sm font-semibold outline-none transition focus:ring-2 dark:bg-slate-800 dark:text-white';
    @endphp

    <div class="space-y-6" x-data="{
            memuat: true,
            mode: @js($mode),
            form: @js($formAwal),
            formDasar: @js($formDasar),
            errors: @js((object) $errorForm),
            guruMap: @js((object) $guruMapJs),
            nipKepala: @js($nipKepalaAwal),
            previewLogo: @js($logoUrl),
            logoAwal: @js($logoAwal),
            hapusLogo: @js((bool) filter_var(old('hapus_logo', false), FILTER_VALIDATE_BOOLEAN)),
            logoObjectUrl: null,
            logoNama: '',
            logoSeret: false,
            memprosesLogo: false,
            menyimpan: false,
            dirty: false,
            izinkanKeluar: false,
            snapshot: '',
            snapshotLogo: @js($logoAwal),
            snapshotHapus: false,
            _sebelumTutup: null,
            init() {
                this.snapshot = this.nilaiBanding(this.formDasar);
                this.cekDirty();
                this._sebelumTutup = (e) => {
                    if (this.dirty && !this.menyimpan && !this.izinkanKeluar) {
                        e.preventDefault();
                        e.returnValue = '';
                    }
                };
                window.addEventListener('beforeunload', this._sebelumTutup);
                setTimeout(() => {
                    this.memuat = false;
                    if (Object.keys(this.errors).some((k) => this.errors[k])) {
                        this.$nextTick(() => this.gulirKeErrorPertama(false));
                    }
                }, 280);
            },
            destroy() {
                if (this._sebelumTutup) window.removeEventListener('beforeunload', this._sebelumTutup);
                if (this.logoObjectUrl) URL.revokeObjectURL(this.logoObjectUrl);
            },
            nilaiBanding(data) {
                const f = data || this.form;
                return JSON.stringify({
                    kode: String(f.kode ?? ''),
                    nama: String(f.nama ?? ''),
                    singkatan: String(f.singkatan ?? ''),
                    deskripsi: String(f.deskripsi ?? ''),
                    kepala_id: String(f.kepala_id ?? ''),
                    aktif: String(f.aktif ?? ''),
                    tahun_ajaran: String(f.tahun_ajaran ?? ''),
                    jumlah_kelas_maksimal: String(f.jumlah_kelas_maksimal ?? ''),
                    kapasitas_kelas: String(f.kapasitas_kelas ?? ''),
                    sistem_penilaian: String(f.sistem_penilaian ?? ''),
                    tampil_dashboard: f.tampil_dashboard ? '1' : '0',
                    terima_santri_baru: f.terima_santri_baru ? '1' : '0',
                    warna: String(f.warna ?? '').toLowerCase(),
                    ikon: String(f.ikon ?? ''),
                });
            },
            cekDirty() {
                this.dirty = this.nilaiBanding() !== this.snapshot
                    || this.previewLogo !== this.snapshotLogo
                    || this.hapusLogo !== this.snapshotHapus;
            },
            pesanUntuk(field) {
                const val = this.form[field];
                const teks = val === null || val === undefined ? '' : String(val);
                if (field === 'kode') {
                    if (this.mode !== 'tambah') return '';
                    if (teks.trim() === '') return 'Kode jenjang wajib diisi.';
                    if (teks.trim().length > 30) return 'Kode jenjang maksimal 30 karakter.';
                    return '';
                }
                if (field === 'nama') {
                    if (teks.trim() === '') return 'Nama jenjang wajib diisi.';
                    if (teks.length > 150) return 'Nama jenjang maksimal 150 karakter.';
                    return '';
                }
                if (field === 'singkatan') {
                    if (teks.trim() === '') return 'Singkatan jenjang wajib diisi.';
                    if (teks.length > 10) return 'Singkatan maksimal 10 karakter.';
                    return '';
                }
                if (field === 'deskripsi') {
                    return teks.length > 2000 ? 'Deskripsi maksimal 2000 karakter.' : '';
                }
                if (field === 'tahun_ajaran') return teks === '' ? 'Tahun ajaran wajib dipilih.' : '';
                if (field === 'sistem_penilaian') return teks === '' ? 'Sistem penilaian wajib dipilih.' : '';
                if (field === 'jumlah_kelas_maksimal') {
                    if (teks.trim() === '') return 'Jumlah kelas maksimal wajib diisi.';
                    const angka = Number(teks);
                    if (!Number.isInteger(angka)) return 'Jumlah kelas maksimal harus berupa angka.';
                    if (angka < 1) return 'Jumlah kelas maksimal minimal 1.';
                    if (angka > 999) return 'Jumlah kelas maksimal maksimal 999.';
                    return '';
                }
                if (field === 'kapasitas_kelas') {
                    if (teks.trim() === '') return 'Kapasitas per kelas wajib diisi.';
                    const angka = Number(teks);
                    if (!Number.isInteger(angka)) return 'Kapasitas per kelas harus berupa angka.';
                    if (angka < 1) return 'Kapasitas per kelas minimal 1.';
                    if (angka > 1000) return 'Kapasitas per kelas maksimal 1000.';
                    return '';
                }
                if (field === 'aktif') return teks === '1' || teks === '0' ? '' : 'Status jenjang wajib dipilih.';
                if (field === 'warna') return /^#[0-9a-fA-F]{6}$/.test(teks) ? '' : 'Warna kartu wajib dipilih.';
                if (field === 'ikon') return /^fa-[a-z0-9-]+$/.test(teks) ? '' : 'Ikon jenjang wajib dipilih.';
                return '';
            },
            cekField(field) {
                this.errors[field] = this.pesanUntuk(field);
            },
            validasiSemua() {
                let valid = true;
                ['kode', 'nama', 'singkatan', 'deskripsi', 'aktif', 'tahun_ajaran', 'jumlah_kelas_maksimal', 'kapasitas_kelas', 'sistem_penilaian', 'warna', 'ikon'].forEach((field) => {
                    const pesan = this.pesanUntuk(field);
                    this.errors[field] = pesan;
                    if (pesan) valid = false;
                });
                this.errors.logo_file = '';
                return valid;
            },
            gulirKeErrorPertama(fokus = true) {
                const urutan = ['kode', 'nama', 'singkatan', 'deskripsi', 'kepala_id', 'aktif', 'tahun_ajaran', 'jumlah_kelas_maksimal', 'kapasitas_kelas', 'sistem_penilaian', 'warna', 'ikon', 'logo_file'];
                const field = urutan.find((f) => this.errors[f]);
                if (!field) return;
                const idPeta = { warna: 'grup-warna', ikon: 'grup-ikon' };
                const el = document.getElementById(idPeta[field] || field);
                if (!el) return;
                const target = el.closest('[data-field]') || el;
                try {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });
                } catch (e) {
                    target.scrollIntoView();
                }
                if (fokus) {
                    if (el.matches('input, select, textarea, button')) {
                        try {
                            el.focus({ preventScroll: true });
                        } catch (e) {
                            el.focus();
                        }
                    } else {
                        const tombol = el.querySelector('button');
                        if (tombol) tombol.focus({ preventScroll: true });
                    }
                }
            },
            kirimForm() {
                if (this.menyimpan || this.memprosesLogo) return;
                if (this.mode === 'edit' && !this.dirty) return;
                if (!this.validasiSemua()) {
                    this.$nextTick(() => this.gulirKeErrorPertama(true));
                    return;
                }
                this.menyimpan = true;
                this.izinkanKeluar = true;
                setTimeout(() => this.$refs.formKirim.submit(), 40);
            },
            kembali(event, url) {
                if (this.menyimpan) {
                    if (event) event.preventDefault();
                    return;
                }
                if (this.dirty && !window.confirm('Perubahan belum disimpan. Yakin ingin meninggalkan halaman?')) {
                    if (event) event.preventDefault();
                    return;
                }
                this.izinkanKeluar = true;
                if (event) {
                    event.preventDefault();
                    window.location.href = url;
                }
            },
            setWarna(nilai) {
                this.form.warna = nilai;
                this.cekField('warna');
                this.cekDirty();
            },
            setIkon(nilai) {
                this.form.ikon = nilai;
                this.cekField('ikon');
                this.cekDirty();
            },
            pilihKepala(event) {
                const id = String(event && event.target ? event.target.value : (this.form.kepala_id || ''));
                this.form.kepala_id = id;
                const guru = this.guruMap[id];
                this.nipKepala = guru ? String(guru.nip || '') : '';
                this.errors.kepala_id = '';
                this.cekDirty();
            },
            pilihLogoDari(event) {
                const sumber = event && event.target ? event.target : null;
                const file = sumber && sumber.files && sumber.files[0];
                if (!file) return;
                if (sumber && sumber !== this.$refs.inputLogo) {
                    // Kosongkan input sumber agar memilih file yang sama lagi tetap memicu perubahan.
                    sumber.value = '';
                }
                this.prosesLogo(file);
            },
            dropLogo(event) {
                this.logoSeret = false;
                const files = event.dataTransfer && event.dataTransfer.files;
                if (!files || !files.length) return;
                this.prosesLogo(files[0]);
            },
            bersihkanInputLogo() {
                ['inputLogo', 'inputKamera', 'inputDrive'].forEach((ref) => {
                    if (this.$refs[ref]) this.$refs[ref].value = '';
                });
            },
            async prosesLogo(file) {
                const tipe = String(file.type || '').toLowerCase();
                const nama = String(file.name || '').toLowerCase();
                const tampakGambar = tipe.startsWith('image/')
                    || /\.(png|jpe?g|webp|bmp|gif|heic|heif)$/.test(nama);
                if (!tampakGambar) {
                    this.batalkanFileBaru();
                    this.errors.logo_file = 'Logo harus berupa gambar PNG atau JPG.';
                    this.$nextTick(() => this.gulirKeErrorPertama(true));
                    return;
                }
                this.memprosesLogo = true;
                this.errors.logo_file = '';
                try {
                    // Foto kamera/dokumen sering berukuran besar; perkecil dulu agar
                    // pratinjau ringan dan tidak melampaui batas upload server.
                    const hasil = await this.optimalkanLogo(file);
                    if (hasil.size > 2 * 1024 * 1024) {
                        throw new Error('ukuran');
                    }
                    try {
                        const dt = new DataTransfer();
                        dt.items.add(hasil);
                        this.$refs.inputLogo.files = dt.files;
                    } catch (e) {
                        // Browser lama: input utama tetap memakai file asli bila tersedia.
                    }
                    if (this.$refs.inputKamera) this.$refs.inputKamera.value = '';
                    if (this.$refs.inputDrive) this.$refs.inputDrive.value = '';
                    if (this.logoObjectUrl) URL.revokeObjectURL(this.logoObjectUrl);
                    this.logoObjectUrl = URL.createObjectURL(hasil);
                    this.previewLogo = this.logoObjectUrl;
                    this.logoNama = String(hasil.name || file.name || 'Logo terpilih');
                    this.hapusLogo = false;
                    this.cekDirty();
                } catch (e) {
                    this.batalkanFileBaru();
                    this.errors.logo_file = e && e.message === 'ukuran'
                        ? 'Ukuran logo maksimal 2MB.'
                        : 'Gambar tidak dapat dibaca. Gunakan PNG atau JPG.';
                    this.$nextTick(() => this.gulirKeErrorPertama(true));
                } finally {
                    this.memprosesLogo = false;
                }
            },
            optimalkanLogo(file) {
                return new Promise((resolve, reject) => {
                    const urlAsal = URL.createObjectURL(file);
                    const gambar = new Image();
                    gambar.onload = () => {
                        URL.revokeObjectURL(urlAsal);
                        try {
                            const sisiMaks = 640;
                            const lebarAsal = gambar.naturalWidth || gambar.width || 1;
                            const tinggiAsal = gambar.naturalHeight || gambar.height || 1;
                            const skala = Math.min(1, sisiMaks / Math.max(lebarAsal, tinggiAsal));
                            const lebar = Math.max(1, Math.round(lebarAsal * skala));
                            const tinggi = Math.max(1, Math.round(tinggiAsal * skala));
                            const kanvas = document.createElement('canvas');
                            kanvas.width = lebar;
                            kanvas.height = tinggi;
                            const ctx = kanvas.getContext('2d');
                            if (!ctx) throw new Error('kanvas');
                            ctx.drawImage(gambar, 0, 0, lebar, tinggi);
                            const pakaiPng = /png/i.test(String(file.type || ''))
                                || /\.png$/i.test(String(file.name || ''));
                            const mime = pakaiPng ? 'image/png' : 'image/jpeg';
                            kanvas.toBlob((blob) => {
                                if (!blob) {
                                    reject(new Error('gagal'));
                                    return;
                                }
                                const dasar = String(file.name || 'logo').replace(/\.[^.]+$/, '').slice(0, 80) || 'logo';
                                const ext = pakaiPng ? 'png' : 'jpg';
                                resolve(new File([blob], dasar + '.' + ext, { type: mime }));
                            }, mime, 0.9);
                        } catch (e) {
                            reject(e);
                        }
                    };
                    gambar.onerror = () => {
                        URL.revokeObjectURL(urlAsal);
                        reject(new Error('decode'));
                    };
                    gambar.src = urlAsal;
                });
            },
            batalkanFileBaru() {
                if (this.logoObjectUrl) {
                    URL.revokeObjectURL(this.logoObjectUrl);
                    this.logoObjectUrl = null;
                }
                this.bersihkanInputLogo();
                this.logoNama = '';
                this.previewLogo = this.hapusLogo ? null : this.logoAwal;
                this.cekDirty();
            },
            hapusLogoFile() {
                if (this.logoObjectUrl) {
                    URL.revokeObjectURL(this.logoObjectUrl);
                    this.logoObjectUrl = null;
                }
                this.bersihkanInputLogo();
                this.previewLogo = null;
                this.logoNama = '';
                this.hapusLogo = this.logoAwal ? true : false;
                this.errors.logo_file = '';
                this.cekDirty();
            }
        }" @keydown.window="if (($event.ctrlKey || $event.metaKey) && $event.key && $event.key.toLowerCase() === 's') { $event.preventDefault(); if (!menyimpan) kirimForm(); }">

        {{-- BREADCRUMB --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-[11px] font-bold text-slate-500 dark:text-slate-400">
                <a href="{{ route('admin.dashboard.jenjang') }}" @click="kembali($event, $el.href)"
                    class="inline-flex items-center gap-1.5 transition hover:text-emerald-700 dark:hover:text-emerald-300">
                    <i class="fa-solid fa-layer-group text-[10px]"></i> Kelola Jenjang
                </a>
                <i class="fa-solid fa-chevron-right text-[8px] text-slate-300 dark:text-slate-600" aria-hidden="true"></i>
                <span class="text-emerald-700 dark:text-emerald-400">{{ $mode === 'edit' ? 'Edit '.$jenjang['singkatan'] : 'Tambah Jenjang' }}</span>
            </nav>

            <a href="{{ route('admin.dashboard.jenjang') }}" @click="kembali($event, $el.href)"
                class="inline-flex h-10 shrink-0 items-center justify-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-4 text-xs font-bold text-slate-600 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300 dark:focus-visible:ring-offset-slate-950 sm:self-auto">
                <i class="fa-solid fa-arrow-left text-[10px]"></i> Kembali
            </a>
        </div>

        {{-- SKELETON LOADING --}}
        <div x-show="memuat" class="space-y-4" aria-hidden="true">
            <div class="animate-pulse overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="h-28 bg-slate-200/80 dark:bg-slate-800"></div>
                <div class="space-y-5 p-5 sm:p-6">
                    <div class="flex items-center gap-3">
                        <div class="h-8 w-8 rounded-full bg-slate-200 dark:bg-slate-800"></div>
                        <div class="space-y-1.5">
                            <div class="h-3.5 w-44 rounded bg-slate-200 dark:bg-slate-800"></div>
                            <div class="h-2.5 w-56 rounded bg-slate-100 dark:bg-slate-800/70"></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @for ($i = 0; $i < 6; $i++)
                            <div class="space-y-2">
                                <div class="h-2.5 w-24 rounded bg-slate-200 dark:bg-slate-800"></div>
                                <div class="h-11 rounded-xl bg-slate-100 dark:bg-slate-800/70"></div>
                            </div>
                        @endfor
                    </div>
                    <div class="h-24 rounded-2xl bg-slate-100 dark:bg-slate-800/70"></div>
                </div>
            </div>
            <div class="h-16 animate-pulse rounded-2xl border border-slate-200/80 bg-white dark:border-slate-800 dark:bg-slate-900"></div>
        </div>

        <div x-show="!memuat" x-cloak class="space-y-5">
            <form id="form-jenjang" x-ref="formKirim" method="POST"
                action="{{ $mode === 'edit' ? route('admin.jenjang.update', $jenjang['slug']) : route('admin.jenjang.store') }}"
                enctype="multipart/form-data" @submit.prevent="kirimForm" novalidate
                class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                @csrf
                @if ($mode === 'edit')
                    @method('PUT')
                @endif
                <input type="hidden" name="hapus_logo" :value="hapusLogo ? '1' : '0'">

                {{-- HEADER KARTU --}}
                <div class="relative overflow-hidden bg-gradient-to-r from-emerald-900 via-emerald-800 to-emerald-700 p-5 text-white sm:p-6">
                    <div class="pointer-events-none absolute inset-0"
                        style="background:
                            radial-gradient(38rem 18rem at 15% -5%, rgba(16, 185, 129, .28), transparent 60%),
                            radial-gradient(28rem 16rem at 110% 105%, rgba(5, 150, 105, .22), transparent 65%);">
                    </div>
                    <div class="pointer-events-none absolute -right-10 -top-16 h-44 w-44 rounded-full bg-white/5"></div>
                    <div class="pointer-events-none absolute -bottom-20 left-1/3 h-40 w-40 rounded-full bg-white/5"></div>
                    <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex min-w-0 items-center gap-4">
                            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-white/15 text-2xl shadow-inner ring-1 ring-white/25 backdrop-blur">
                                <i class="fa-solid" :class="form.ikon"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-black uppercase tracking-[0.18em] text-emerald-100/90">Kelola Jenjang</p>
                                <h1 class="mt-1 break-words text-lg font-black leading-tight tracking-tight sm:text-2xl">{{ $judulForm }}</h1>
                                <p class="mt-1 line-clamp-2 text-[11px] font-medium leading-relaxed text-emerald-50/90 sm:text-xs">{{ $subjudulForm }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 lg:shrink-0">
                            @if ($mode === 'edit')
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1.5 text-[10px] font-black text-white ring-1 ring-inset ring-white/25 backdrop-blur">
                                    <i class="fa-solid fa-hashtag text-[9px] text-emerald-100/80" aria-hidden="true"></i>
                                    {{ $jenjang['kode'] }}
                                </span>
                            @endif
                            <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[10px] font-black ring-1 ring-inset backdrop-blur transition"
                                :class="form.aktif === '1' ? 'bg-emerald-950/25 text-white ring-white/25' : 'bg-slate-950/25 text-slate-100 ring-white/20'">
                                <span class="h-1.5 w-1.5 rounded-full" :class="form.aktif === '1' ? 'bg-emerald-300' : 'bg-slate-300'"></span>
                                <span x-text="form.aktif === '1' ? 'Aktif' : 'Nonaktif'">{{ $formAwal['aktif'] === '1' ? 'Aktif' : 'Nonaktif' }}</span>
                            </span>
                        </div>
                    </div>
                </div>

                <div :class="menyimpan ? 'pointer-events-none opacity-70' : ''"
                    class="space-y-8 p-5 transition-opacity sm:p-6 lg:p-7">
                    {{-- SECTION 1 --}}
                    <section class="space-y-5" aria-labelledby="judul-bagian-1">
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-3 dark:border-slate-800">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                <i class="fa-solid fa-id-card-clip text-[11px]"></i>
                            </span>
                            <div class="min-w-0">
                                <h2 id="judul-bagian-1" class="text-sm font-black text-slate-900 dark:text-white">Informasi Dasar Jenjang</h2>
                                <p class="text-[10px] font-medium text-slate-400 dark:text-slate-500">Identitas utama dan penanggung jawab jenjang.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            {{-- Kode --}}
                            <div data-field="kode">
                                <label for="kode" class="mb-1.5 flex items-center justify-between gap-2 text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <span>Kode Jenjang @if ($mode === 'tambah')<span class="text-rose-500">*</span>@endif</span>
                                    @if ($mode === 'edit')
                                        <span class="inline-flex items-center gap-1 text-[9px] font-bold normal-case tracking-normal text-slate-400 dark:text-slate-500">
                                            <i class="fa-solid fa-lock text-[8px]"></i> Terkunci
                                        </span>
                                    @endif
                                </label>
                                <div class="relative">
                                    <input id="kode" type="text" name="kode" x-model="form.kode"
                                        maxlength="30" autocomplete="off" placeholder="Contoh: SMP"
                                        @if ($mode === 'edit')
                                            readonly aria-readonly="true"
                                            class="h-11 w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-50 pl-3.5 pr-10 text-sm font-semibold text-slate-500 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-400"
                                        @else
                                            class="h-11 w-full rounded-xl border bg-white pl-3.5 pr-3.5 text-sm font-semibold text-slate-900 outline-none transition placeholder:font-normal placeholder:text-slate-400 focus:ring-2 dark:bg-slate-800 dark:text-white dark:placeholder:text-slate-500"
                                            @input="form.kode = form.kode.toUpperCase(); cekField('kode'); cekDirty()" @blur="cekField('kode')"
                                            :class="errors.kode ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-emerald-500 focus:ring-emerald-500/20 dark:border-slate-700'"
                                        @endif
                                        :aria-invalid="errors.kode ? 'true' : 'false'" aria-describedby="bantuan-kode error-kode">
                                    @if ($mode === 'edit')
                                        <i class="fa-solid fa-lock pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[10px] text-slate-400" aria-hidden="true"></i>
                                    @endif
                                </div>
                                <p id="bantuan-kode" class="mt-1.5 text-[10px] font-medium text-slate-400 dark:text-slate-500">
                                    @if ($mode === 'edit')
                                        Kode tidak dapat diubah.
                                    @else
                                        Huruf kapital otomatis, harus unik, dan tidak dapat diubah setelah disimpan.
                                    @endif
                                </p>
                                <p id="error-kode" x-show="errors.kode" x-text="errors.kode" x-cloak role="alert" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-300"></p>
                            </div>

                            {{-- Nama --}}
                            <div data-field="nama">
                                <label for="nama" class="mb-1.5 block text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Nama Jenjang <span class="text-rose-500">*</span>
                                </label>
                                <input id="nama" type="text" name="nama" x-model="form.nama" maxlength="150" autocomplete="off"
                                    placeholder="Contoh: Sekolah Menengah Pertama"
                                    @input="cekField('nama'); cekDirty()" @blur="cekField('nama')"
                                    :class="errors.nama ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-emerald-500 focus:ring-emerald-500/20 dark:border-slate-700'"
                                    class="{{ $kelasDasar }}" :aria-invalid="errors.nama ? 'true' : 'false'" aria-describedby="bantuan-nama error-nama">
                                <p id="bantuan-nama" class="mt-1.5 text-[10px] font-medium text-slate-400 dark:text-slate-500">Nama resmi jenjang pendidikan.</p>
                                <p id="error-nama" x-show="errors.nama" x-text="errors.nama" x-cloak role="alert" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-300"></p>
                            </div>

                            {{-- Singkatan --}}
                            <div data-field="singkatan">
                                <label for="singkatan" class="mb-1.5 flex items-center justify-between gap-2 text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <span>Singkatan <span class="text-rose-500">*</span></span>
                                    <span class="text-[10px] font-bold normal-case tracking-normal text-slate-400" x-text="String(form.singkatan || '').length + '/10'"></span>
                                </label>
                                <input id="singkatan" type="text" name="singkatan" x-model="form.singkatan" maxlength="10" autocomplete="off"
                                    placeholder="Contoh: SMP"
                                    @input="cekField('singkatan'); cekDirty()" @blur="cekField('singkatan')"
                                    :class="errors.singkatan ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-emerald-500 focus:ring-emerald-500/20 dark:border-slate-700'"
                                    class="{{ $kelasDasar }}" :aria-invalid="errors.singkatan ? 'true' : 'false'" aria-describedby="bantuan-singkatan error-singkatan">
                                <p id="bantuan-singkatan" class="mt-1.5 text-[10px] font-medium text-slate-400 dark:text-slate-500">Maksimal 10 karakter, tampil pada badge dan judul.</p>
                                <p id="error-singkatan" x-show="errors.singkatan" x-text="errors.singkatan" x-cloak role="alert" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-300"></p>
                            </div>

                            {{-- Deskripsi --}}
                            <div data-field="deskripsi">
                                <label for="deskripsi" class="mb-1.5 flex items-center justify-between gap-2 text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <span>Deskripsi</span>
                                    <span class="text-[10px] font-bold normal-case tracking-normal text-slate-400" x-text="String(form.deskripsi || '').length + '/2000'"></span>
                                </label>
                                <textarea id="deskripsi" name="deskripsi" x-model="form.deskripsi" rows="3" maxlength="2000"
                                    placeholder="Tuliskan deskripsi singkat jenjang ini..."
                                    @input="cekField('deskripsi'); cekDirty()" @blur="cekField('deskripsi')"
                                    :class="errors.deskripsi ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-emerald-500 focus:ring-emerald-500/20 dark:border-slate-700'"
                                    class="min-h-[5.5rem] w-full resize-y rounded-xl border bg-white px-3.5 py-2.5 text-sm font-semibold leading-relaxed outline-none transition placeholder:font-normal placeholder:text-slate-400 focus:ring-2 dark:bg-slate-800 dark:text-white dark:placeholder:text-slate-500"
                                    :aria-invalid="errors.deskripsi ? 'true' : 'false'" aria-describedby="error-deskripsi"></textarea>
                                <p id="error-deskripsi" x-show="errors.deskripsi" x-text="errors.deskripsi" x-cloak role="alert" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-300"></p>
                            </div>

                            {{-- Kepala Jenjang --}}
                            <div data-field="kepala_id">
                                <label for="kepala_id" class="mb-1.5 block text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Kepala Jenjang</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute left-3.5 top-1/2 grid h-7 w-7 -translate-y-1/2 place-items-center overflow-hidden rounded-full" aria-hidden="true">
                                        <template x-if="guruMap[form.kepala_id]">
                                            <span class="grid h-7 w-7 place-items-center rounded-full bg-emerald-600 text-[9px] font-black text-white" x-text="guruMap[form.kepala_id].inisial"></span>
                                        </template>
                                        <template x-if="!guruMap[form.kepala_id]">
                                            <span class="grid h-7 w-7 place-items-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-700 dark:text-slate-300">
                                                <i class="fa-solid fa-user-tie text-[10px]"></i>
                                            </span>
                                        </template>
                                    </span>
                                    <select id="kepala_id" name="kepala_id" x-model="form.kepala_id"
                                        @change="pilihKepala($event)"
                                        :class="errors.kepala_id ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-emerald-500 focus:ring-emerald-500/20 dark:border-slate-700'"
                                        class="{{ $kelasSelect }} pl-12"
                                        :aria-invalid="errors.kepala_id ? 'true' : 'false'" aria-describedby="bantuan-kepala error-kepala">
                                        <option value="">— Belum ditentukan —</option>
                                        @foreach ($guruPilihan as $guru)
                                            <option value="{{ $guru->id }}">
                                                {{ $guru->nama }}{{ $guru->nip ? ' — NIP '.$guru->nip : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-400" aria-hidden="true"></i>
                                </div>
                                <p id="bantuan-kepala" class="mt-1.5 text-[10px] font-medium text-slate-400 dark:text-slate-500">
                                    @if ($guruPilihan->isEmpty())
                                        Belum ada data guru. Pastikan data guru tersedia terlebih dahulu.
                                    @else
                                        Pilih guru yang bertanggung jawab sebagai kepala jenjang.
                                    @endif
                                </p>
                                <p id="error-kepala" x-show="errors.kepala_id" x-text="errors.kepala_id" x-cloak role="alert" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-300"></p>
                            </div>

                            {{-- NIP Kepala --}}
                            <div data-field="nip_kepala">
                                <label for="nip_kepala" class="mb-1.5 block text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">NIP Kepala</label>
                                <div class="relative">
                                    <input id="nip_kepala" type="text" :value="nipKepala" readonly aria-readonly="true"
                                        placeholder="Terisi otomatis saat kepala dipilih"
                                        class="h-11 w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-50 pl-3.5 pr-10 text-sm font-semibold text-slate-500 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-400">
                                    <i class="fa-solid fa-lock pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[10px] text-slate-400" aria-hidden="true"></i>
                                </div>
                                <p class="mt-1.5 text-[10px] font-medium text-slate-400 dark:text-slate-500">Terisi otomatis dari data guru yang dipilih.</p>
                            </div>

                            {{-- Status --}}
                            <div data-field="aktif" class="md:col-span-2">
                                <label for="aktif" class="mb-1.5 block text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Status Jenjang <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative max-w-md">
                                    <span class="pointer-events-none absolute left-3.5 top-1/2 flex h-3 w-3 -translate-y-1/2 items-center justify-center" aria-hidden="true">
                                        <span class="h-2 w-2 rounded-full transition" :class="form.aktif === '1' ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                    </span>
                                    <select id="aktif" name="aktif" x-model="form.aktif"
                                        @change="cekField('aktif'); cekDirty()"
                                        :class="errors.aktif ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-emerald-500 focus:ring-emerald-500/20 dark:border-slate-700'"
                                        class="{{ $kelasSelect }} pl-9"
                                        :aria-invalid="errors.aktif ? 'true' : 'false'" aria-describedby="bantuan-aktif error-aktif">
                                        <option value="1">Aktif</option>
                                        <option value="0">Nonaktif</option>
                                    </select>
                                    <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-400" aria-hidden="true"></i>
                                </div>
                                <p id="bantuan-aktif" class="mt-1.5 text-[10px] font-medium text-slate-400 dark:text-slate-500">Jenjang aktif tampil pada pilihan jenjang dan dashboard.</p>
                                <p id="error-aktif" x-show="errors.aktif" x-text="errors.aktif" x-cloak role="alert" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-300"></p>
                            </div>
                        </div>
                    </section>

                    {{-- SECTION 2 --}}
                    <section class="space-y-5" aria-labelledby="judul-bagian-2">
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-3 dark:border-slate-800">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                <i class="fa-solid fa-calendar-check text-[11px]"></i>
                            </span>
                            <div class="min-w-0">
                                <h2 id="judul-bagian-2" class="text-sm font-black text-slate-900 dark:text-white">Pengaturan Akademik</h2>
                                <p class="text-[10px] font-medium text-slate-400 dark:text-slate-500">Periode, kapasitas, dan sistem penilaian jenjang.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            {{-- Tahun Ajaran --}}
                            <div data-field="tahun_ajaran">
                                <label for="tahun_ajaran" class="mb-1.5 block text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Tahun Ajaran <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <select id="tahun_ajaran" name="tahun_ajaran" x-model="form.tahun_ajaran"
                                        @change="cekField('tahun_ajaran'); cekDirty()"
                                        :class="errors.tahun_ajaran ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-emerald-500 focus:ring-emerald-500/20 dark:border-slate-700'"
                                        class="{{ $kelasSelect }} pl-3.5"
                                        :aria-invalid="errors.tahun_ajaran ? 'true' : 'false'" aria-describedby="error-tahun_ajaran">
                                        @foreach ($tahunPilihan as $tahunOpsi)
                                            <option value="{{ $tahunOpsi }}">{{ $tahunOpsi }}</option>
                                        @endforeach
                                    </select>
                                    <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-400" aria-hidden="true"></i>
                                </div>
                                <p id="error-tahun_ajaran" x-show="errors.tahun_ajaran" x-text="errors.tahun_ajaran" x-cloak role="alert" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-300"></p>
                            </div>

                            {{-- Sistem Penilaian --}}
                            <div data-field="sistem_penilaian">
                                <label for="sistem_penilaian" class="mb-1.5 block text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Sistem Penilaian <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <select id="sistem_penilaian" name="sistem_penilaian" x-model="form.sistem_penilaian"
                                        @change="cekField('sistem_penilaian'); cekDirty()"
                                        :class="errors.sistem_penilaian ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-emerald-500 focus:ring-emerald-500/20 dark:border-slate-700'"
                                        class="{{ $kelasSelect }} pl-3.5"
                                        :aria-invalid="errors.sistem_penilaian ? 'true' : 'false'" aria-describedby="error-sistem_penilaian">
                                        @foreach ($sistemPenilaian as $sistem)
                                            <option value="{{ $sistem }}">{{ $sistem }}</option>
                                        @endforeach
                                    </select>
                                    <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-400" aria-hidden="true"></i>
                                </div>
                                <p id="error-sistem_penilaian" x-show="errors.sistem_penilaian" x-text="errors.sistem_penilaian" x-cloak role="alert" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-300"></p>
                            </div>

                            {{-- Jumlah Kelas Maksimal --}}
                            <div data-field="jumlah_kelas_maksimal">
                                <label for="jumlah_kelas_maksimal" class="mb-1.5 block text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Jumlah Kelas Maksimal <span class="text-rose-500">*</span>
                                </label>
                                <input id="jumlah_kelas_maksimal" type="number" name="jumlah_kelas_maksimal" min="1" max="999" step="1"
                                    x-model="form.jumlah_kelas_maksimal" inputmode="numeric"
                                    @input="cekField('jumlah_kelas_maksimal'); cekDirty()" @blur="cekField('jumlah_kelas_maksimal')"
                                    :class="errors.jumlah_kelas_maksimal ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-emerald-500 focus:ring-emerald-500/20 dark:border-slate-700'"
                                    class="{{ $kelasDasar }}" :aria-invalid="errors.jumlah_kelas_maksimal ? 'true' : 'false'" aria-describedby="bantuan-jumlah-kelas error-jumlah_kelas_maksimal">
                                <p id="bantuan-jumlah-kelas" class="mt-1.5 text-[10px] font-medium text-slate-400 dark:text-slate-500">Minimal 1 kelas. Batas kelas yang dapat dibuka untuk jenjang ini.</p>
                                <p id="error-jumlah_kelas_maksimal" x-show="errors.jumlah_kelas_maksimal" x-text="errors.jumlah_kelas_maksimal" x-cloak role="alert" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-300"></p>
                            </div>

                            {{-- Kapasitas per Kelas --}}
                            <div data-field="kapasitas_kelas">
                                <label for="kapasitas_kelas" class="mb-1.5 block text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Kapasitas per Kelas <span class="text-rose-500">*</span>
                                </label>
                                <input id="kapasitas_kelas" type="number" name="kapasitas_kelas" min="1" max="1000" step="1"
                                    x-model="form.kapasitas_kelas" inputmode="numeric"
                                    @input="cekField('kapasitas_kelas'); cekDirty()" @blur="cekField('kapasitas_kelas')"
                                    :class="errors.kapasitas_kelas ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-emerald-500 focus:ring-emerald-500/20 dark:border-slate-700'"
                                    class="{{ $kelasDasar }}" :aria-invalid="errors.kapasitas_kelas ? 'true' : 'false'" aria-describedby="bantuan-kapasitas error-kapasitas_kelas">
                                <p id="bantuan-kapasitas" class="mt-1.5 text-[10px] font-medium text-slate-400 dark:text-slate-500">Minimal 1 santri. Perkiraan daya tampung tiap kelas.</p>
                                <p id="error-kapasitas_kelas" x-show="errors.kapasitas_kelas" x-text="errors.kapasitas_kelas" x-cloak role="alert" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-300"></p>
                            </div>

                            {{-- Dua toggle --}}
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:col-span-2">
                                <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-3.5 transition hover:border-emerald-200 dark:border-emerald-500/20 dark:bg-emerald-500/5 dark:hover:border-emerald-500/35">
                                    <input type="hidden" name="tampil_dashboard" :value="form.tampil_dashboard ? '1' : '0'">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex min-w-0 items-start gap-3">
                                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white text-emerald-600 shadow-sm ring-1 ring-emerald-100 dark:bg-slate-800 dark:text-emerald-300 dark:ring-emerald-500/20">
                                                <i class="fa-solid fa-gauge-high text-xs" aria-hidden="true"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <label for="tampil_dashboard" class="block cursor-pointer text-xs font-black text-slate-900 dark:text-white">Tampilkan di Dashboard</label>
                                                <p id="bantuan-tampil-dashboard" class="mt-0.5 text-[10px] font-medium leading-relaxed text-slate-500 dark:text-slate-400">Tampilkan jenjang ini pada halaman utama</p>
                                            </div>
                                        </div>
                                        <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                                            <input id="tampil_dashboard" type="checkbox" x-model="form.tampil_dashboard" @change="cekDirty()" class="peer sr-only" aria-describedby="bantuan-tampil-dashboard">
                                            <span class="h-6 w-11 rounded-full bg-slate-300 transition peer-checked:bg-emerald-600 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500 peer-focus-visible:ring-offset-2 dark:bg-slate-700 dark:peer-focus-visible:ring-offset-slate-900"></span>
                                            <span class="pointer-events-none absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform" :class="form.tampil_dashboard ? 'translate-x-5' : 'translate-x-0'"></span>
                                        </label>
                                    </div>
                                </div>

                                <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-3.5 transition hover:border-emerald-200 dark:border-emerald-500/20 dark:bg-emerald-500/5 dark:hover:border-emerald-500/35">
                                    <input type="hidden" name="terima_santri_baru" :value="form.terima_santri_baru ? '1' : '0'">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex min-w-0 items-start gap-3">
                                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white text-emerald-600 shadow-sm ring-1 ring-emerald-100 dark:bg-slate-800 dark:text-emerald-300 dark:ring-emerald-500/20">
                                                <i class="fa-solid fa-user-plus text-xs" aria-hidden="true"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <label for="terima_santri_baru" class="block cursor-pointer text-xs font-black text-slate-900 dark:text-white">Terima Santri Baru</label>
                                                <p id="bantuan-terima-santri-baru" class="mt-0.5 text-[10px] font-medium leading-relaxed text-slate-500 dark:text-slate-400">Buka pendaftaran santri baru untuk jenjang ini</p>
                                            </div>
                                        </div>
                                        <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                                            <input id="terima_santri_baru" type="checkbox" x-model="form.terima_santri_baru" @change="cekDirty()" class="peer sr-only" aria-describedby="bantuan-terima-santri-baru">
                                            <span class="h-6 w-11 rounded-full bg-slate-300 transition peer-checked:bg-emerald-600 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500 peer-focus-visible:ring-offset-2 dark:bg-slate-700 dark:peer-focus-visible:ring-offset-slate-900"></span>
                                            <span class="pointer-events-none absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform" :class="form.terima_santri_baru ? 'translate-x-5' : 'translate-x-0'"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                    {{-- SECTION 3 --}}
                    @php
                        $warnaStandar = array_slice($warnaPilihan, 0, 5);
                        $warnaTambahan = array_slice($warnaPilihan, 5);
                        $ikonStandar = array_slice($ikonPilihan, 0, 4);
                        $ikonTambahan = array_slice($ikonPilihan, 4);
                    @endphp
                    <section class="space-y-5" aria-labelledby="judul-bagian-3">
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-3 dark:border-slate-800">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                <i class="fa-solid fa-palette text-[11px]"></i>
                            </span>
                            <div class="min-w-0">
                                <h2 id="judul-bagian-3" class="text-sm font-black text-slate-900 dark:text-white">Tampilan</h2>
                                <p class="text-[10px] font-medium text-slate-400 dark:text-slate-500">Warna kartu, ikon, dan logo jenjang.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 lg:gap-0 lg:divide-x lg:divide-slate-100 dark:lg:divide-slate-800">
                            {{-- Warna Kartu --}}
                            <div data-field="warna" class="min-w-0 lg:pr-6">
                                <input type="hidden" name="warna" :value="form.warna">
                                <div class="flex items-center justify-between gap-2">
                                    <p id="label-warna" class="text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Warna Kartu <span class="text-rose-500">*</span></p>
                                    <span class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[9px] font-bold uppercase text-slate-500 dark:bg-slate-800 dark:text-slate-400" x-text="form.warna"></span>
                                </div>
                                <div id="grup-warna" role="group" aria-labelledby="label-warna" class="mt-3 flex flex-wrap items-center gap-2.5">
                                    @foreach ($warnaStandar as $warna)
                                        @php
                                            $nilaiWarna = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $warna['nilai'])
                                                ? $warna['nilai']
                                                : '#16A34A';
                                        @endphp
                                        <button type="button" @click="setWarna(@js($nilaiWarna))"
                                            :aria-pressed="form.warna.toLowerCase() === @js(strtolower($nilaiWarna)) ? 'true' : 'false'"
                                            :title="'Warna ' + @js($warna['nama'])"
                                            :aria-label="'Pilih warna ' + @js($warna['nama']) + (form.warna.toLowerCase() === @js(strtolower($nilaiWarna)) ? ' (dipilih)' : '')"
                                            class="relative grid h-9 w-9 place-items-center rounded-full shadow-sm ring-2 ring-offset-2 ring-offset-white transition focus:outline-none focus-visible:ring-emerald-500 dark:ring-offset-slate-900"
                                            :class="form.warna.toLowerCase() === @js(strtolower($nilaiWarna)) ? 'scale-105 ring-emerald-500' : 'ring-transparent hover:scale-105'"
                                            style="background-color: {{ $nilaiWarna }};">
                                            <i class="fa-solid fa-check text-[10px] text-white drop-shadow" x-show="form.warna.toLowerCase() === @js(strtolower($nilaiWarna))" x-cloak></i>
                                        </button>
                                    @endforeach
                                </div>

                                @if (count($warnaTambahan) > 0)
                                    <div class="mt-3 flex flex-wrap items-center gap-2.5 rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-3 py-2 dark:border-slate-700 dark:bg-slate-800/40">
                                        <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400">Warna tersimpan</span>
                                        @foreach ($warnaTambahan as $warna)
                                            @php
                                                $nilaiWarna = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $warna['nilai'])
                                                    ? $warna['nilai']
                                                    : '#16A34A';
                                            @endphp
                                            <button type="button" @click="setWarna(@js($nilaiWarna))"
                                                :aria-pressed="form.warna.toLowerCase() === @js(strtolower($nilaiWarna)) ? 'true' : 'false'"
                                                :title="'Warna ' + @js($warna['nama'])"
                                                :aria-label="'Pilih warna ' + @js($warna['nama']) + (form.warna.toLowerCase() === @js(strtolower($nilaiWarna)) ? ' (dipilih)' : '')"
                                                class="relative grid h-8 w-8 place-items-center rounded-full shadow-sm ring-2 ring-offset-2 ring-offset-white transition focus:outline-none focus-visible:ring-emerald-500 dark:ring-offset-slate-900"
                                                :class="form.warna.toLowerCase() === @js(strtolower($nilaiWarna)) ? 'scale-105 ring-emerald-500' : 'ring-transparent hover:scale-105'"
                                                style="background-color: {{ $nilaiWarna }};">
                                                <i class="fa-solid fa-check text-[9px] text-white drop-shadow" x-show="form.warna.toLowerCase() === @js(strtolower($nilaiWarna))" x-cloak></i>
                                            </button>
                                            <span class="text-[10px] font-semibold text-slate-400 dark:text-slate-500">{{ $warna['nama'] }}</span>
                                        @endforeach
                                    </div>
                                @endif

                                <p class="mt-2.5 text-[10px] font-medium leading-relaxed text-slate-400 dark:text-slate-500">Warna dipakai pada kartu jenjang, badge, dan ikon di tabel serta dashboard.</p>
                                <p x-show="errors.warna" x-text="errors.warna" x-cloak role="alert" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-300"></p>
                            </div>

                            {{-- Pilih Ikon --}}
                            <div data-field="ikon" class="min-w-0 lg:px-6">
                                <input type="hidden" name="ikon" :value="form.ikon">
                                <p id="label-ikon" class="text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Pilih Ikon <span class="text-rose-500">*</span></p>
                                <div id="grup-ikon" role="group" aria-labelledby="label-ikon" class="mt-3 grid grid-cols-2 gap-2.5">
                                    @foreach ($ikonStandar as $ikon)
                                        @php
                                            $nilaiIkon = preg_match('/^fa-[a-z0-9-]+$/', (string) $ikon['nilai'])
                                                ? $ikon['nilai']
                                                : 'fa-graduation-cap';
                                        @endphp
                                        <button type="button" @click="setIkon(@js($nilaiIkon))"
                                            :aria-pressed="form.ikon === @js($nilaiIkon) ? 'true' : 'false'"
                                            :aria-label="'Pilih ikon ' + @js($ikon['label'])"
                                            class="flex flex-col items-center justify-center gap-1.5 rounded-xl border px-2 py-3 text-center transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900"
                                            :class="form.ikon === @js($nilaiIkon) ? 'border-emerald-500 bg-emerald-50 text-emerald-700 shadow-sm dark:border-emerald-400 dark:bg-emerald-500/10 dark:text-emerald-300' : 'border-slate-200 bg-white text-slate-500 hover:border-emerald-300 hover:bg-emerald-50/50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:hover:border-emerald-500/40'">
                                            <i class="fa-solid {{ $nilaiIkon }} text-base"></i>
                                            <span class="text-[10px] font-bold leading-tight">{{ $ikon['label'] }}</span>
                                        </button>
                                    @endforeach
                                </div>

                                @if (count($ikonTambahan) > 0)
                                    <div class="mt-2.5">
                                        <p class="text-[9px] font-black uppercase tracking-wider text-slate-400 dark:text-slate-500">Ikon tersimpan</p>
                                        <div class="mt-1.5 grid gap-2">
                                            @foreach ($ikonTambahan as $ikon)
                                                @php
                                                    $nilaiIkon = preg_match('/^fa-[a-z0-9-]+$/', (string) $ikon['nilai'])
                                                        ? $ikon['nilai']
                                                        : 'fa-graduation-cap';
                                                @endphp
                                                <button type="button" @click="setIkon(@js($nilaiIkon))"
                                                    :aria-pressed="form.ikon === @js($nilaiIkon) ? 'true' : 'false'"
                                                    :aria-label="'Pilih ikon ' + @js($ikon['label'])"
                                                    class="flex w-full items-center gap-2 rounded-xl border px-3 py-2 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900"
                                                    :class="form.ikon === @js($nilaiIkon) ? 'border-emerald-500 bg-emerald-50 text-emerald-700 shadow-sm dark:border-emerald-400 dark:bg-emerald-500/10 dark:text-emerald-300' : 'border-slate-200 bg-white text-slate-500 hover:border-emerald-300 hover:bg-emerald-50/50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:hover:border-emerald-500/40'">
                                                    <i class="fa-solid {{ $nilaiIkon }} text-sm"></i>
                                                    <span class="text-[10px] font-bold">{{ $ikon['label'] }}</span>
                                                    <span class="ml-auto text-[9px] font-black" x-show="form.ikon === @js($nilaiIkon)" x-cloak>Dipilih</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <p class="mt-2.5 text-[10px] font-medium leading-relaxed text-slate-400 dark:text-slate-500">Ikon tampil di samping nama jenjang pada kartu dan tabel.</p>
                                <p x-show="errors.ikon" x-text="errors.ikon" x-cloak role="alert" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-300"></p>
                            </div>

                            {{-- Upload Logo --}}
                            <div data-field="logo_file" class="min-w-0 lg:pl-6">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Upload Logo Jenjang</p>
                                    <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500">Opsional</span>
                                </div>

                                <div class="mt-3 rounded-2xl border-2 border-dashed p-3 transition"
                                    :class="logoSeret ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-500/10' : (errors.logo_file ? 'border-rose-400 bg-rose-50/40 dark:border-rose-500 dark:bg-rose-500/5' : 'border-slate-300 bg-slate-50/60 dark:border-slate-600 dark:bg-slate-800/40')"
                                    @dragenter.prevent="logoSeret = true" @dragover.prevent="logoSeret = true"
                                    @dragleave.prevent="logoSeret = false" @drop.prevent="dropLogo($event)">

                                    <input id="logo_file" x-ref="inputLogo" type="file" name="logo_file" accept="image/*"
                                        class="sr-only" tabindex="-1" aria-label="Pilih logo dari galeri"
                                        @change="pilihLogoDari($event)" aria-describedby="bantuan-logo error-logo">
                                    <input x-ref="inputKamera" type="file" accept="image/*" capture="environment"
                                        class="sr-only" tabindex="-1" aria-hidden="true" @change="pilihLogoDari($event)">
                                    <input x-ref="inputDrive" type="file"
                                        class="sr-only" tabindex="-1" aria-hidden="true" @change="pilihLogoDari($event)">

                                    {{-- Pratinjau + status --}}
                                    <div class="flex items-center gap-3">
                                        <div class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
                                            <div x-show="previewLogo && !memprosesLogo" x-cloak role="img"
                                                :aria-label="'Pratinjau logo ' + (logoNama || 'jenjang')"
                                                class="h-full w-full bg-contain bg-center bg-no-repeat"
                                                :style="previewLogo ? 'background-image: url(&quot;' + previewLogo + '&quot;)' : ''"></div>
                                            <span x-show="!previewLogo || memprosesLogo" x-cloak
                                                class="grid h-full w-full place-items-center text-slate-300 dark:text-slate-600"
                                                aria-hidden="true">
                                                <i class="fa-solid fa-spinner fa-spin text-base" x-show="memprosesLogo"></i>
                                                <i class="fa-regular fa-image text-lg" x-show="!memprosesLogo"></i>
                                            </span>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400 dark:text-slate-500">Pratinjau Logo</p>
                                            <p class="mt-0.5 h-4 w-full min-w-0 max-w-full truncate text-[11px] font-bold text-slate-600 dark:text-slate-300"
                                                x-text="memprosesLogo ? 'Memproses gambar...' : (previewLogo ? (logoNama || 'Logo tersimpan') : 'Belum ada logo')"
                                                :title="memprosesLogo ? 'Memproses gambar...' : (previewLogo ? (logoNama || 'Logo tersimpan') : 'Belum ada logo')"></p>
                                            <button type="button" @click="hapusLogoFile()" aria-label="Hapus logo jenjang"
                                                :disabled="!previewLogo || memprosesLogo"
                                                :class="previewLogo && !memprosesLogo ? '' : 'pointer-events-none opacity-40'"
                                                class="mt-1 inline-flex h-6 items-center gap-1 rounded-lg px-2 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400 disabled:cursor-not-allowed dark:text-rose-300 dark:hover:bg-rose-500/10">
                                                <i class="fa-regular fa-trash-can text-[9px]" aria-hidden="true"></i> Hapus Logo
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Pilih sumber foto --}}
                                    <p class="mt-3 border-t border-slate-200/80 pt-3 text-[9px] font-black uppercase tracking-wider text-slate-400 dark:border-slate-700 dark:text-slate-500">
                                        Pilih sumber foto
                                    </p>
                                    <div class="mt-2 grid grid-cols-3 gap-2">
                                        <button type="button" @click="$refs.inputLogo.click()" :disabled="memprosesLogo"
                                            title="Pilih foto dari galeri / album perangkat"
                                            class="group flex min-w-0 flex-col items-center justify-center gap-1 rounded-xl border border-slate-200 bg-white px-1.5 py-2.5 text-center transition hover:-translate-y-0.5 hover:border-emerald-400 hover:bg-emerald-50/70 hover:shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800 dark:hover:border-emerald-500/50 dark:hover:bg-emerald-500/10 dark:focus-visible:ring-offset-slate-900">
                                            <span class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-100 text-emerald-700 transition group-hover:bg-emerald-200/70 dark:bg-emerald-500/15 dark:text-emerald-300" aria-hidden="true">
                                                <i class="fa-solid fa-images text-xs"></i>
                                            </span>
                                            <span class="text-[10px] font-black text-slate-700 dark:text-slate-200">Galeri</span>
                                            <span class="text-[9px] font-semibold leading-tight text-slate-400 dark:text-slate-500">Album foto</span>
                                        </button>

                                        <button type="button" @click="$refs.inputKamera.click()" :disabled="memprosesLogo"
                                            title="Ambil foto langsung dengan kamera"
                                            class="group flex min-w-0 flex-col items-center justify-center gap-1 rounded-xl border border-slate-200 bg-white px-1.5 py-2.5 text-center transition hover:-translate-y-0.5 hover:border-emerald-400 hover:bg-emerald-50/70 hover:shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800 dark:hover:border-emerald-500/50 dark:hover:bg-emerald-500/10 dark:focus-visible:ring-offset-slate-900">
                                            <span class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-100 text-emerald-700 transition group-hover:bg-emerald-200/70 dark:bg-emerald-500/15 dark:text-emerald-300" aria-hidden="true">
                                                <i class="fa-solid fa-camera text-xs"></i>
                                            </span>
                                            <span class="text-[10px] font-black text-slate-700 dark:text-slate-200">Kamera</span>
                                            <span class="text-[9px] font-semibold leading-tight text-slate-400 dark:text-slate-500">Ambil foto</span>
                                        </button>

                                        <button type="button" @click="$refs.inputDrive.click()" :disabled="memprosesLogo"
                                            title="Pilih foto dari Google Drive atau file di perangkat"
                                            class="group flex min-w-0 flex-col items-center justify-center gap-1 rounded-xl border border-slate-200 bg-white px-1.5 py-2.5 text-center transition hover:-translate-y-0.5 hover:border-emerald-400 hover:bg-emerald-50/70 hover:shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800 dark:hover:border-emerald-500/50 dark:hover:bg-emerald-500/10 dark:focus-visible:ring-offset-slate-900">
                                            <span class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-100 text-emerald-700 transition group-hover:bg-emerald-200/70 dark:bg-emerald-500/15 dark:text-emerald-300" aria-hidden="true">
                                                <i class="fa-brands fa-google-drive text-xs"></i>
                                            </span>
                                            <span class="text-[10px] font-black text-slate-700 dark:text-slate-200">Drive</span>
                                            <span class="text-[9px] font-semibold leading-tight text-slate-400 dark:text-slate-500">File / Drive</span>
                                        </button>
                                    </div>
                                    <p class="mt-2 text-center text-[9px] font-medium leading-relaxed text-slate-400 dark:text-slate-500">
                                        Atau seret &amp; lepas foto ke area ini
                                    </p>
                                </div>

                                <p id="bantuan-logo" class="mt-2 text-[10px] font-medium leading-relaxed text-slate-400 dark:text-slate-500">
                                    Format PNG, JPG, atau WEBP. Foto besar otomatis diperkecil (maks. 2MB).
                                    Tombol <span class="font-bold">Drive</span> membuka pemilih file/dokumen perangkat — pilih sumber Google Drive di dalamnya.
                                </p>
                                <p id="error-logo" x-show="errors.logo_file" x-text="errors.logo_file" x-cloak role="alert" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-300"></p>
                            </div>
                        </div>
                    </section>
                </div>

                {{-- FOOTER AKSI & RIWAYAT — menyatu di dalam kartu form --}}
                <div class="border-t border-slate-100 bg-slate-50/70 px-5 py-4 dark:border-slate-800 dark:bg-slate-900/50 sm:px-6 lg:px-7">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <div class="min-w-0 flex-1 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                            @if ($mode === 'edit')
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3">
                                    <p class="flex items-start gap-2 leading-relaxed sm:items-center">
                                        <i class="fa-regular fa-clock mt-0.5 shrink-0 text-emerald-600 dark:text-emerald-400 sm:mt-0" aria-hidden="true"></i>
                                        @if ($auditTerakhir)
                                            <span>
                                                Terakhir diubah <span class="font-bold text-slate-700 dark:text-slate-200">{{ $auditTerakhir['tanggal'] }}</span>
                                                oleh <span class="font-bold text-slate-700 dark:text-slate-200">{{ $auditTerakhir['oleh'] }}</span>
                                            </span>
                                        @else
                                            <span>Belum ada riwayat perubahan</span>
                                        @endif
                                    </p>
                                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-black ring-1 ring-inset transition"
                                        :class="menyimpan ? 'bg-sky-50 text-sky-700 ring-sky-200 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-500/30' : (dirty ? 'bg-amber-50 text-amber-700 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30' : 'bg-slate-50 text-slate-600 ring-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-700')"
                                        role="status" aria-live="polite">
                                        <span class="h-1.5 w-1.5 rounded-full"
                                            :class="menyimpan ? 'animate-pulse bg-sky-500' : (dirty ? 'bg-amber-500' : 'bg-slate-400')"></span>
                                        <span x-text="menyimpan ? 'Menyimpan...' : (dirty ? 'Perubahan belum disimpan' : 'Tidak ada perubahan')">{{ $mode === 'edit' ? 'Tidak ada perubahan' : '' }}</span>
                                    </span>
                                </div>
                            @else
                                <p class="flex items-center gap-2 text-[10px] font-medium text-slate-400 dark:text-slate-500">
                                    <i class="fa-solid fa-shield-halved text-emerald-500" aria-hidden="true"></i>
                                    Data jenjang akan tampil setelah berhasil disimpan.
                                </p>
                            @endif
                        </div>

                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-end">
                            <p class="hidden items-center gap-1 text-[10px] font-medium text-slate-400 dark:text-slate-500 xl:flex">
                                <kbd class="rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-sans text-[9px] font-bold text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">Ctrl</kbd>
                                <span>+</span>
                                <kbd class="rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-sans text-[9px] font-bold text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">S</kbd>
                                <span class="ml-1">untuk menyimpan</span>
                            </p>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.dashboard.jenjang') }}" @click="kembali($event, $el.href)"
                                    :class="menyimpan ? 'pointer-events-none opacity-60' : ''"
                                    :tabindex="menyimpan ? -1 : 0" :aria-disabled="menyimpan ? 'true' : 'false'"
                                    class="inline-flex h-11 flex-1 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-xs font-bold text-slate-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300 dark:focus-visible:ring-offset-slate-900 sm:flex-none">
                                    Batal
                                </a>
                                <button type="submit" form="form-jenjang" :disabled="menyimpan || memprosesLogo || (mode === 'edit' && !dirty)"
                                    :title="memprosesLogo ? 'Sedang memproses gambar...' : (mode === 'edit' && !dirty ? 'Belum ada perubahan untuk disimpan' : '')"
                                    class="inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 text-xs font-black text-white shadow-lg shadow-emerald-900/25 transition hover:bg-emerald-800 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:bg-emerald-700 disabled:active:scale-100 dark:focus-visible:ring-offset-slate-900 sm:flex-none">
                                    <i class="fa-solid fa-spinner fa-spin" x-show="menyimpan" x-cloak aria-hidden="true"></i>
                                    <i class="fa-solid fa-check" x-show="!menyimpan" x-cloak aria-hidden="true"></i>
                                    <span x-text="menyimpan ? 'Menyimpan...' : (mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Jenjang')">{{ $mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Jenjang' }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
