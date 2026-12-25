@extends('layouts.admin')

@section('title', 'Kelola Guru - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $cardCls = 'rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
    @endphp

    @include('dashboard._grafik-admin')

    <script>
        window.guruPageData = {
            guru: {{ \Illuminate\Support\Js::from($guruData) }},
            jenjang: {{ \Illuminate\Support\Js::from($daftarJenjang) }},
            jenjangAdmin: {{ \Illuminate\Support\Js::from($jenjangAdmin) }},
            bolehUbah: {{ \Illuminate\Support\Js::from((bool) $bolehUbah) }},
            galatMuat: {{ \Illuminate\Support\Js::from($galatMuat) }},
            old: {{ \Illuminate\Support\Js::from(old()) }},
            errors: {{ \Illuminate\Support\Js::from($errors->toArray()) }},
            urls: {
                store: {{ \Illuminate\Support\Js::from(route('admin.guru.store')) }}
            }
        };

        function kelolaGuru(sumber) {
            return {
                sumber,
                memuat: true,
                galatMuat: sumber.galatMuat || '',
                semuaGuru: sumber.guru || [],
                jenjangList: sumber.jenjang || [],
                cari: '',
                statusDipilih: '',
                modalTerbuka: false,
                mode: 'tambah',
                menyimpan: false,
                hapusTerbuka: false,
                hapusMemuat: false,
                hapusItem: null,
                errors: sumber.errors || {},
                form: {
                    id: null,
                    nama: '',
                    nip: '',
                    jenis_kelamin: '',
                    jenjang: '',
                    aktif: true,
                    update_url: ''
                },

                mulai() {
                    setTimeout(() => {
                        this.memuat = false;
                        this.$nextTick(() => this.perbaruiGrafik());
                    }, 280);

                    ['cari', 'statusDipilih'].forEach((k) => {
                        this.$watch(k, () => this.$nextTick(() => this.perbaruiGrafik()));
                    });

                    const old = sumber.old || {};
                    if (old._form === 'guru-edit' || old._form === 'guru-tambah') {
                        const aktifMentah = old.aktif;
                        const aktifMati = aktifMentah === '0' || aktifMentah === 0
                            || aktifMentah === false || aktifMentah === 'false';

                        this.mode = old._form === 'guru-edit' ? 'edit' : 'tambah';
                        this.form = {
                            id: old.id || null,
                            nama: old.nama || '',
                            nip: old.nip || '',
                            jenis_kelamin: old.jenis_kelamin || '',
                            jenjang: old.jenjang || (old._form === 'guru-tambah' ? (sumber.jenjangAdmin || '') : ''),
                            aktif: !aktifMati,
                            update_url: old.update_url || ''
                        };
                        this.modalTerbuka = true;
                    }
                },

                labelJenjang(slug) {
                    const item = this.jenjangList.find((j) => j.slug === slug);
                    return item ? item.kode : slug;
                },

                cocok(g) {
                    if (this.statusDipilih === 'aktif' && !g.aktif) return false;
                    if (this.statusDipilih === 'nonaktif' && g.aktif) return false;

                    const q = this.cari.trim().toLowerCase();
                    if (q !== '') {
                        const teks = [
                            g.nama,
                            g.nip,
                            ...(g.jenjang_tampil || []).map((s) => this.labelJenjang(s)),
                            ...(g.wali_kelas || []).map((w) => w.nama)
                        ].join(' ').toLowerCase();
                        if (!teks.includes(q)) return false;
                    }

                    return true;
                },

                get terfilter() {
                    return this.semuaGuru.filter((g) => this.cocok(g));
                },

                get statistik() {
                    const data = this.terfilter;
                    return {
                        total: data.length,
                        aktif: data.filter((g) => g.aktif).length,
                        nonaktif: data.filter((g) => !g.aktif).length,
                        wali: data.filter((g) => (g.wali_kelas || []).length > 0).length
                    };
                },

                get kolomJenjang() {
                    const ter = this.terfilter;
                    const kolom = this.jenjangList.map((j) => ({
                        ...j,
                        tanpa: false,
                        guru: ter.filter((g) => (g.jenjang_tampil || []).includes(j.slug))
                    }));

                    const tanpa = ter.filter((g) => (g.jenjang_tampil || []).length === 0);
                    if (!this.sumber.jenjangAdmin && tanpa.length > 0) {
                        kolom.push({
                            slug: '__tanpa__',
                            kode: 'Belum Ditentukan',
                            nama: 'Guru belum memiliki jenjang',
                            ikon: 'fa-circle-question',
                            warna: '#64748b',
                            tanpa: true,
                            guru: tanpa
                        });
                    }

                    return kolom;
                },

                perbaruiGrafik() {
                    if (this.memuat || !window.GrafikAdmin) return;

                    const jenjang = this.kolomJenjang.map((j) => ({
                        label: j.kode,
                        nama: j.nama,
                        jumlah: j.guru.length,
                        warna: j.warna || '#12a67a',
                    }));
                    const status = [this.statistik.aktif, this.statistik.nonaktif];

                    GrafikAdmin.gambar('guruJenjang', document.getElementById('chartGuruJenjang'), (t) => ({
                        type: 'bar',
                        data: {
                            labels: jenjang.map((j) => j.label),
                            datasets: [{
                                label: 'Guru',
                                data: jenjang.map((j) => j.jumlah),
                                backgroundColor: jenjang.map((j) => GrafikAdmin.warna(j.warna, t.gelap)),
                                borderRadius: 5,
                                maxBarThickness: 22,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            indexAxis: 'y',
                            plugins: {
                                legend: { display: false },
                                tooltip: GrafikAdmin.tooltip({
                                    displayColors: false,
                                    callbacks: {
                                        title: (items) => {
                                            const j = jenjang[items[0].dataIndex];
                                            return j.nama && j.nama !== j.label ? j.label + ' — ' + j.nama : j.label;
                                        },
                                        label: (ctx) => ctx.parsed.x + ' guru',
                                    },
                                }),
                            },
                            scales: {
                                x: {
                                    beginAtZero: true,
                                    ticks: { precision: 0, font: { size: 10 }, color: t.tick },
                                    grid: { color: t.grid },
                                },
                                y: {
                                    ticks: { font: { size: 9.5 }, color: t.tick, autoSkip: false },
                                    grid: { display: false },
                                },
                            },
                        },
                    }));

                    GrafikAdmin.gambar('guruStatus', document.getElementById('chartGuruStatus'), (t) => ({
                        type: 'doughnut',
                        data: {
                            labels: ['Aktif', 'Nonaktif'],
                            datasets: [{
                                data: status,
                                backgroundColor: [
                                    GrafikAdmin.warna('#12a67a', t.gelap),
                                    GrafikAdmin.warna('#94a3b8', t.gelap),
                                ],
                                borderWidth: 0,
                                hoverOffset: 14,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '68%',
                            plugins: {
                                legend: GrafikAdmin.legend(t),
                                tooltip: GrafikAdmin.tooltip({
                                    displayColors: false,
                                    callbacks: {
                                        label: (ctx) => ctx.label + ': ' + ctx.parsed + ' guru',
                                    },
                                }),
                            },
                        },
                    }));
                },

                inisial(nama) {
                    const bagian = String(nama || '').trim().split(/\s+/).filter(Boolean);
                    if (bagian.length === 0) return '?';
                    const huruf = bagian[0].charAt(0) + (bagian[1] ? bagian[1].charAt(0) : '');
                    return huruf.toUpperCase();
                },

                resetFilter() {
                    this.cari = '';
                    this.statusDipilih = '';
                },

                bukaTambah(slug) {
                    this.errors = {};
                    this.mode = 'tambah';
                    this.menyimpan = false;
                    this.form = {
                        id: null,
                        nama: '',
                        nip: '',
                        jenis_kelamin: '',
                        jenjang: this.sumber.jenjangAdmin || slug || '',
                        aktif: true,
                        update_url: ''
                    };
                    this.modalTerbuka = true;
                    this.$nextTick(() => {
                        if (this.$refs.inputNamaGuru) this.$refs.inputNamaGuru.focus();
                    });
                },

                bukaEdit(g) {
                    this.errors = {};
                    this.mode = 'edit';
                    this.menyimpan = false;
                    this.form = {
                        id: g.id,
                        nama: g.nama,
                        nip: g.nip || '',
                        jenis_kelamin: g.jenis_kelamin || '',
                        jenjang: g.jenjang || (g.jenjang_tampil && g.jenjang_tampil[0]) || '',
                        aktif: !!g.aktif,
                        update_url: g.update_url
                    };
                    this.modalTerbuka = true;
                    this.$nextTick(() => {
                        if (this.$refs.inputNamaGuru) this.$refs.inputNamaGuru.focus();
                    });
                },

                tutupModal() {
                    if (!this.menyimpan) {
                        this.modalTerbuka = false;
                    }
                },

                kirimModal(event) {
                    if (this.menyimpan) {
                        event.preventDefault();
                        return;
                    }
                    this.menyimpan = true;
                },

                konfirmasiHapus(g) {
                    this.hapusItem = g;
                    this.hapusMemuat = false;
                    this.hapusTerbuka = true;
                },

                jalankanHapus() {
                    if (this.hapusMemuat) return;
                    this.hapusMemuat = true;
                    this.$refs.formHapusGuru.submit();
                }
            };
        }
    </script>

    <div class="space-y-6 pb-8" x-data="kelolaGuru(window.guruPageData)" x-init="mulai()">

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div role="status"
                class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mt-0.5 shrink-0 text-emerald-600 dark:text-emerald-400"></i>
                <span class="flex-1">{{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi"
                    class="shrink-0 text-emerald-500 transition hover:text-emerald-700 dark:hover:text-emerald-200">
                    <i class="fa-solid fa-xmark text-[11px]"></i>
                </button>
            </div>
        @endif
        @if (session('error'))
            <div role="alert"
                class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0 text-rose-600 dark:text-rose-400"></i>
                <span class="flex-1">{{ session('error') }}</span>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi"
                    class="shrink-0 text-rose-500 transition hover:text-rose-700 dark:hover:text-rose-200">
                    <i class="fa-solid fa-xmark text-[11px]"></i>
                </button>
            </div>
        @endif

        {{-- HEADER HALAMAN --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-10 bottom-4 text-[150px] leading-none text-white/5">
                <i class="fa-solid fa-user-tie"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-user-tie"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                Akademik
                            </span>
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-bold text-white/90">
                                {{ $peranLabel }}
                            </span>
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">
                            Kelola Guru
                        </h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Kelola data guru dan wali kelas di {{ count($daftarJenjang) }} jenjang. Atur profil, status
                            aktif, serta penugasan wali kelas dan mata pelajaran.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-users"></i> {{ count($guruData) }} guru
                    </span>
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-layer-group"></i> {{ count($daftarJenjang) }} jenjang
                    </span>
                    @if ($bolehUbah)
                        <button type="button" @click="bukaTambah('')"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                            <i class="fa-solid fa-plus"></i> Tambah Guru
                        </button>
                    @else
                        <span
                            class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-[11px] font-bold text-white/90 backdrop-blur">
                            <i class="fa-solid fa-eye"></i> Mode monitoring — hanya baca
                        </span>
                    @endif
                </div>
            </div>
        </section>

        {{-- SKELETON LOADING --}}
        <div x-show="memuat" class="space-y-6" aria-hidden="true">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                @for ($i = 0; $i < 2; $i++)
                    <div class="h-80 animate-pulse rounded-2xl border border-emerald-200/60 bg-emerald-50/50 dark:border-emerald-500/20 dark:bg-emerald-500/10"></div>
                @endfor
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @for ($i = 0; $i < 4; $i++)
                    <div class="flex animate-pulse items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="h-11 w-11 shrink-0 rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="h-2.5 w-24 rounded bg-slate-200 dark:bg-slate-800"></div>
                            <div class="h-6 w-14 rounded bg-slate-200 dark:bg-slate-800"></div>
                        </div>
                    </div>
                @endfor
            </div>
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="grid animate-pulse grid-cols-1 gap-3 md:grid-cols-4">
                    @for ($i = 0; $i < 4; $i++)
                        <div class="h-11 rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                    @endfor
                </div>
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @for ($i = 0; $i < 6; $i++)
                    <div class="h-72 animate-pulse rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"></div>
                @endfor
            </div>
        </div>

        {{-- PESAN ERROR MUAT --}}
        <div x-show="!memuat && galatMuat" x-cloak role="alert"
            class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
            <i class="fa-solid fa-triangle-exclamation mt-0.5 text-sm"></i>
            <div>
                <p class="font-black">Gagal memuat data guru</p>
                <p class="mt-0.5 font-medium" x-text="galatMuat"></p>
            </div>
        </div>

        {{-- KONTEN UTAMA --}}
        <div x-show="!memuat && !galatMuat" x-cloak class="space-y-6">

            @if (! $adaKolomJenjang)
                <div role="note"
                    class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200">
                    <i class="fa-solid fa-database mt-0.5 text-sm"></i>
                    <div>
                        <p class="font-black">Kolom jenjang guru belum tersedia di database</p>
                        <p class="mt-0.5 font-medium">
                            Jalankan migrasi terbaru agar guru dapat dikelompokkan per jenjang. Sementara ini pengelompokan
                            memakai penugasan wali kelas dan mata pelajaran.
                        </p>
                    </div>
                </div>
            @endif

            {{-- GRAFIK RINGKASAN (KOTAK HIJAU) --}}
            <section aria-label="Grafik data guru" class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="overflow-hidden rounded-2xl border border-emerald-200/80 bg-emerald-50/70 shadow-sm dark:border-emerald-500/25 dark:bg-emerald-500/10">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-100 px-5 py-4 dark:border-emerald-500/20">
                        <div>
                            <h3 class="text-sm font-black text-emerald-950 dark:text-emerald-50">Guru per Jenjang</h3>
                            <p class="mt-0.5 text-[11px] text-emerald-700/70 dark:text-emerald-200/70">Sebaran jumlah guru berdasarkan jenjang pada filter aktif.</p>
                        </div>
                        <span class="rounded-full bg-emerald-600 px-2.5 py-1 text-[10px] font-black text-white shadow-sm dark:bg-emerald-500 dark:text-emerald-950"
                            x-text="kolomJenjang.length + ' jenjang'"></span>
                    </div>
                    <div class="p-4 sm:p-5">
                        <div x-show="terfilter.length > 0" class="h-72 w-full">
                            <canvas id="chartGuruJenjang"></canvas>
                        </div>
                        <div x-show="terfilter.length === 0" x-cloak
                            class="grid h-72 place-items-center rounded-2xl border border-dashed border-emerald-300/70 bg-white/60 text-center text-xs font-semibold text-emerald-700/70 dark:border-emerald-500/30 dark:bg-slate-900/40 dark:text-emerald-200/70">
                            Belum ada data guru untuk filter ini.
                        </div>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-emerald-200/80 bg-emerald-50/70 shadow-sm dark:border-emerald-500/25 dark:bg-emerald-500/10">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-100 px-5 py-4 dark:border-emerald-500/20">
                        <div>
                            <h3 class="text-sm font-black text-emerald-950 dark:text-emerald-50">Status Guru</h3>
                            <p class="mt-0.5 text-[11px] text-emerald-700/70 dark:text-emerald-200/70">Perbandingan guru aktif dan nonaktif.</p>
                        </div>
                        <span class="rounded-full bg-emerald-600 px-2.5 py-1 text-[10px] font-black text-white shadow-sm dark:bg-emerald-500 dark:text-emerald-950"
                            x-text="statistik.total + ' guru'"></span>
                    </div>
                    <div class="p-4 sm:p-5">
                        <div x-show="statistik.total > 0" class="h-72 w-full">
                            <canvas id="chartGuruStatus"></canvas>
                        </div>
                        <div x-show="statistik.total === 0" x-cloak
                            class="grid h-72 place-items-center rounded-2xl border border-dashed border-emerald-300/70 bg-white/60 text-center text-xs font-semibold text-emerald-700/70 dark:border-emerald-500/30 dark:bg-slate-900/40 dark:text-emerald-200/70">
                            Belum ada data status guru untuk filter ini.
                        </div>
                    </div>
                </div>
            </section>

            {{-- 4 KARTU STATISTIK --}}
            <section aria-label="Statistik guru" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-user-tie text-sm"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total Guru</p>
                        <p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white" x-text="statistik.total"></p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400">
                        <i class="fa-solid fa-user-check text-sm"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Guru Aktif</p>
                        <p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white" x-text="statistik.aktif"></p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                        <i class="fa-solid fa-user-slash text-sm"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Guru Nonaktif</p>
                        <p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white" x-text="statistik.nonaktif"></p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <i class="fa-solid fa-chalkboard-user text-sm"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Wali Kelas</p>
                        <p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white" x-text="statistik.wali"></p>
                    </div>
                </div>
            </section>

            {{-- FILTER & PENCARIAN --}}
            <section class="{{ $cardCls }} p-4">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
                    <div class="md:col-span-5">
                        <label for="cari-guru" class="sr-only">Cari guru</label>
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                            <input id="cari-guru" type="search" x-model="cari" placeholder="Cari nama guru, NIP, atau wali kelas..."
                                autocomplete="off"
                                class="h-11 w-full rounded-xl border border-slate-200 bg-white pl-9 pr-3 text-xs font-semibold text-slate-700 shadow-sm transition placeholder:text-slate-400 hover:border-emerald-300 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                        </div>
                    </div>

                    <div class="md:col-span-4">
                        <label for="status-guru" class="sr-only">Status guru</label>
                        <div class="relative">
                            <i class="fa-solid fa-filter pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                            <select id="status-guru" x-model="statusDipilih"
                                class="h-11 w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white pl-9 pr-9 text-xs font-bold text-slate-700 shadow-sm transition hover:border-emerald-300 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                <option value="">Semua Status</option>
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-400"></i>
                        </div>
                    </div>

                    <div class="flex justify-end md:col-span-3">
                        <button type="button" @click="resetFilter()"
                            x-show="cari !== '' || statusDipilih !== ''" x-cloak
                            class="inline-flex h-11 w-full items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-[11px] font-black text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-rose-500/30 dark:hover:bg-rose-500/10 dark:hover:text-rose-300 md:w-auto">
                            <i class="fa-solid fa-rotate-left text-[10px]"></i> Reset Filter
                        </button>
                    </div>
                </div>
            </section>

            {{-- KONDISI KOSONG TOTAL --}}
            <div x-show="semuaGuru.length === 0" x-cloak
                class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-10 text-center shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-user-tie text-xl"></i>
                </span>
                <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-200">
                    Belum ada data guru, klik Tambah Guru
                </p>
                <p class="mt-1 text-[11px] font-medium text-slate-400 dark:text-slate-500">
                    Tambahkan guru untuk setiap jenjang agar dapat dipilih sebagai wali kelas dan pengampu mata pelajaran.
                </p>
                @if ($bolehUbah)
                    <button type="button" @click="bukaTambah('')"
                        class="mt-4 inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-700">
                        <i class="fa-solid fa-plus text-[10px]"></i> Tambah Guru
                    </button>
                @endif
            </div>

            {{-- KOLOM DATA GURU PER JENJANG --}}
            <section aria-label="Data guru per jenjang" class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Data Guru per Jenjang</h2>
                        <p class="mt-0.5 text-[10px] font-medium text-slate-400 dark:text-slate-500">
                            Guru tampil pada jenjang utama serta jenjang tempat ia menjadi wali kelas atau mengampu mata pelajaran.
                        </p>
                    </div>
                    <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500">
                        <span class="text-slate-700 dark:text-slate-200" x-text="terfilter.length"></span> guru
                        &middot;
                        <span class="text-slate-700 dark:text-slate-200" x-text="kolomJenjang.length"></span> kolom jenjang
                    </p>
                </div>

                <div x-show="semuaGuru.length > 0 && terfilter.length === 0" x-cloak
                    class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-8 text-center shadow-sm dark:border-slate-700 dark:bg-slate-900">
                    <p class="text-xs font-black text-slate-600 dark:text-slate-300">Tidak ada guru yang cocok dengan pencarian atau filter.</p>
                    <button type="button" @click="resetFilter()"
                        class="mt-3 inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-[11px] font-black text-slate-600 transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                        <i class="fa-solid fa-rotate-left text-[10px]"></i> Reset Filter
                    </button>
                </div>

                <div class="grid grid-cols-1 items-start gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <template x-for="j in kolomJenjang" :key="j.slug">
                        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            {{-- Kepala kolom jenjang --}}
                            <div class="flex items-start justify-between gap-3 border-b border-slate-100 p-4 dark:border-slate-800">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-sm"
                                        :style="'background-color:' + (j.warna || '#059669') + '1f; color:' + (j.warna || '#059669')">
                                        <i class="fa-solid" :class="j.ikon"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-black text-slate-900 dark:text-white" x-text="j.kode"></p>
                                        <p class="mt-0.5 truncate text-[10px] font-semibold text-slate-400 dark:text-slate-500" x-text="j.nama"></p>
                                        <p class="mt-1 inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-black text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            <span x-text="j.guru.length"></span> guru
                                        </p>
                                    </div>
                                </div>
                                @if ($bolehUbah)
                                    <button type="button" @click="bukaTambah(j.tanpa ? '' : j.slug)"
                                        class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[10px] font-black text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300 dark:hover:bg-emerald-500/20"
                                        :title="'Tambah guru di ' + j.kode">
                                        <i class="fa-solid fa-plus text-[9px]"></i> Tambah
                                    </button>
                                @endif
                            </div>

                            {{-- Daftar guru pada kolom --}}
                            <div class="space-y-2.5 p-4">
                                <template x-for="g in j.guru" :key="j.slug + '-' + g.id">
                                    <article class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-800/40"
                                        :class="!g.aktif && 'opacity-75'">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="flex min-w-0 items-start gap-2.5">
                                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-[11px] font-black"
                                                    :style="'background-color:' + (j.warna || '#059669') + '1f; color:' + (j.warna || '#059669')"
                                                    x-text="inisial(g.nama)"></span>
                                                <div class="min-w-0">
                                                    <p class="truncate text-[12px] font-black text-slate-800 dark:text-slate-100" x-text="g.nama"></p>
                                                    <p class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[10px] text-slate-400 dark:text-slate-500">
                                                        <span x-show="g.nip" class="font-mono">NIP <span x-text="g.nip"></span></span>
                                                        <span x-show="g.jenis_kelamin === 'L'" class="inline-flex items-center gap-1">
                                                            <i class="fa-solid fa-mars text-[9px]"></i> Laki-laki
                                                        </span>
                                                        <span x-show="g.jenis_kelamin === 'P'" class="inline-flex items-center gap-1">
                                                            <i class="fa-solid fa-venus text-[9px]"></i> Perempuan
                                                        </span>
                                                    </p>
                                                </div>
                                            </div>
                                            <span x-show="!g.aktif" x-cloak
                                                class="shrink-0 rounded-full bg-slate-200 px-2 py-0.5 text-[9px] font-black text-slate-600 dark:bg-slate-700 dark:text-slate-300">Nonaktif</span>
                                        </div>

                                        <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                            <template x-for="w in g.wali_kelas" :key="g.id + '-wali-' + w.nama + '-' + w.tahun_ajaran">
                                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[9px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                                    <i class="fa-solid fa-chalkboard-user text-[8px]"></i>
                                                    Wali Kelas <span x-text="w.nama"></span>
                                                </span>
                                            </template>
                                            <span x-show="g.mapel_count > 0"
                                                class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-[9px] font-black text-sky-700 dark:bg-sky-500/10 dark:text-sky-300">
                                                <i class="fa-solid fa-book-open text-[8px]"></i>
                                                <span x-text="g.mapel_count"></span> mapel
                                            </span>
                                            <span x-show="(g.wali_kelas || []).length === 0 && g.mapel_count === 0"
                                                class="text-[9px] font-semibold text-slate-400 dark:text-slate-500">
                                                Belum ada penugasan kelas atau mapel
                                            </span>
                                        </div>

                                        @if ($bolehUbah)
                                            <div class="mt-3 flex items-center justify-end gap-2 border-t border-slate-200/70 pt-2.5 dark:border-slate-700/70">
                                                <button type="button" @click="bukaEdit(g)"
                                                    class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1.5 text-[10px] font-black text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20">
                                                    <i class="fa-solid fa-pen text-[9px]"></i> Edit
                                                </button>
                                                <button type="button" @click="konfirmasiHapus(g)"
                                                    class="inline-flex items-center gap-1.5 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-black text-rose-600 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20">
                                                    <i class="fa-regular fa-trash-can text-[9px]"></i> Hapus
                                                </button>
                                            </div>
                                        @endif
                                    </article>
                                </template>

                                <template x-if="j.guru.length === 0">
                                    <div class="rounded-xl border border-dashed border-slate-200 px-4 py-7 text-center text-[11px] font-semibold text-slate-400 dark:border-slate-700 dark:text-slate-500"
                                        x-text="semuaGuru.length === 0 || cari !== '' || statusDipilih !== ''
                                            ? (cari !== '' || statusDipilih !== '' ? 'Tidak ada guru yang cocok dengan filter.' : 'Belum ada guru di jenjang ini.')
                                            : 'Belum ada guru di jenjang ini.'">
                                    </div>
                                </template>
                            </div>
                        </section>
                    </template>
                </div>
            </section>
        </div>

        {{-- MODAL TAMBAH / EDIT GURU --}}
        <div x-show="modalTerbuka" x-cloak
            class="fixed inset-0 z-[80] flex items-center justify-center overflow-y-auto bg-slate-950/70 p-4 backdrop-blur-sm"
            @keydown.escape.window="tutupModal()" @click.self="tutupModal()"
            role="dialog" aria-modal="true" aria-labelledby="judul-modal-guru">

            <div x-show="modalTerbuka"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-3 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-3 scale-95"
                class="my-auto w-full max-w-2xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl shadow-slate-950/20 dark:border-slate-800 dark:bg-slate-900">

                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <i class="fa-solid" :class="mode === 'edit' ? 'fa-pen-to-square' : 'fa-user-plus'"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[10px] font-black uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">
                                Sistem Akademik
                            </p>
                            <h3 id="judul-modal-guru" class="mt-0.5 text-base font-black text-slate-900 dark:text-white"
                                x-text="mode === 'edit' ? 'Edit Data Guru' : 'Tambah Data Guru'"></h3>
                            <p class="mt-0.5 text-[11px] font-medium text-slate-400 dark:text-slate-500"
                                x-text="mode === 'edit' ? 'Perbarui data guru lalu simpan perubahan.' : 'Isi data guru baru dan pilih jenjang utamanya.'"></p>
                        </div>
                    </div>
                    <button type="button" @click="tutupModal()" aria-label="Tutup"
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <form method="POST" :action="mode === 'edit' ? form.update_url : sumber.urls.store"
                    @submit="kirimModal($event)" class="space-y-4 px-5 py-5 sm:px-6">
                    @csrf
                    <input type="hidden" name="_method" :value="mode === 'edit' ? 'PUT' : ''">
                    <input type="hidden" name="_form" :value="mode === 'edit' ? 'guru-edit' : 'guru-tambah'">
                    <input type="hidden" name="id" :value="mode === 'edit' ? form.id : ''">
                    <input type="hidden" name="update_url" :value="mode === 'edit' ? form.update_url : ''">

                    <div x-show="Object.keys(errors).length > 0" x-cloak role="alert"
                        class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-[11px] font-bold text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                        <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                        <span x-text="Object.values(errors)[0] || 'Periksa kembali data guru.'"></span>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="modal-guru-nama" class="{{ $labelCls }}">Nama Guru <span class="text-rose-500">*</span></label>
                            <input id="modal-guru-nama" x-ref="inputNamaGuru" type="text" name="nama" x-model="form.nama"
                                required maxlength="150" class="{{ $inputCls }}" placeholder="Contoh: Ust. Ahmad Fauzi">
                        </div>

                        <div>
                            <label for="modal-guru-nip" class="{{ $labelCls }}">NIP</label>
                            <input id="modal-guru-nip" type="text" name="nip" x-model="form.nip"
                                maxlength="50" class="{{ $inputCls }}" placeholder="Opsional">
                        </div>

                        <div>
                            <label for="modal-guru-jk" class="{{ $labelCls }}">Jenis Kelamin</label>
                            <select id="modal-guru-jk" name="jenis_kelamin" x-model="form.jenis_kelamin" class="{{ $inputCls }}">
                                <option value="">— Belum ditentukan —</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="modal-guru-jenjang" class="{{ $labelCls }}">Jenjang Utama</label>
                            @if ($jenjangAdmin)
                                <input type="hidden" name="jenjang" value="{{ $jenjangAdmin }}">
                                <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-black text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                    <i class="fa-solid fa-lock text-[10px]"></i>
                                    {{ \App\Support\Jenjang::label($jenjangAdmin) }}
                                </div>
                            @else
                                <select id="modal-guru-jenjang" name="jenjang" x-model="form.jenjang" class="{{ $inputCls }}">
                                    <option value="">— Belum ditentukan —</option>
                                    @foreach ($daftarJenjang as $j)
                                        <option value="{{ $j['slug'] }}">{{ $j['kode'] }} — {{ $j['nama'] }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1.5 text-[10px] font-medium text-slate-400 dark:text-slate-500">
                                    Jenjang utama menentukan kolom jenjang guru. Guru tetap tampil di jenjang lain tempat ia mengajar.
                                </p>
                            @endif
                        </div>

                        <div class="sm:col-span-2">
                            <input type="hidden" name="aktif" value="0">
                            <label class="inline-flex cursor-pointer items-center gap-2 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                                <input type="checkbox" name="aktif" value="1" x-model="form.aktif"
                                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                Guru aktif (dapat dipilih sebagai wali kelas dan pengampu mapel)
                            </label>
                        </div>
                    </div>

                    <div class="-mx-5 flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-4 dark:border-slate-800 dark:bg-slate-900/50 sm:-mx-6 sm:flex-row sm:items-center sm:justify-end sm:px-6">
                        <button type="button" @click="tutupModal()" :disabled="menyimpan"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-black text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                            Batal
                        </button>
                        <button type="submit" :disabled="menyimpan"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/25 disabled:cursor-not-allowed disabled:opacity-70">
                            <i class="fa-solid" :class="menyimpan ? 'fa-spinner fa-spin' : 'fa-floppy-disk'"></i>
                            <span x-text="menyimpan ? 'Menyimpan...' : (mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Guru')"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL KONFIRMASI HAPUS --}}
        <div x-show="hapusTerbuka" x-cloak
            class="fixed inset-0 z-[85] flex items-center justify-center bg-slate-950/70 p-4 backdrop-blur-sm"
            @keydown.escape.window="!hapusMemuat && (hapusTerbuka = false)"
            @click.self="!hapusMemuat && (hapusTerbuka = false)"
            role="dialog" aria-modal="true" aria-labelledby="judul-modal-hapus-guru">

            <div x-show="hapusTerbuka"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-3 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-3 scale-95"
                class="w-full max-w-md overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">

                <div class="p-5 sm:p-6">
                    <div class="flex items-start gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[10px] font-black uppercase tracking-[0.14em] text-rose-600 dark:text-rose-400">Konfirmasi</p>
                            <h3 id="judul-modal-hapus-guru" class="mt-0.5 text-base font-black text-slate-900 dark:text-white">Hapus data guru ini?</h3>
                            <p class="mt-1.5 text-[11px] font-medium leading-relaxed text-slate-500 dark:text-slate-400">
                                Guru <b class="text-slate-700 dark:text-slate-200" x-text="hapusItem ? hapusItem.nama : ''"></b>
                                akan dihapus permanen. Guru yang masih menjadi wali kelas tidak dapat dihapus.
                            </p>
                        </div>
                    </div>

                    <form method="POST" :action="hapusItem ? hapusItem.delete_url : ''" x-ref="formHapusGuru"
                        class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        @csrf
                        @method('DELETE')
                        <button type="button" @click="hapusTerbuka = false" :disabled="hapusMemuat"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-black text-slate-600 transition hover:bg-slate-100 disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                            Batal
                        </button>
                        <button type="submit" @click.prevent="jalankanHapus()" :disabled="hapusMemuat"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-70">
                            <i class="fa-solid" :class="hapusMemuat ? 'fa-spinner fa-spin' : 'fa-trash-can'"></i>
                            <span x-text="hapusMemuat ? 'Menghapus...' : 'Hapus Guru'"></span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
