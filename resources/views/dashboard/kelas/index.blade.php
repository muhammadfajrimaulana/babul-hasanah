@extends('layouts.admin')

@section('title', 'Kelola Kelas - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $cardCls = 'rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
    @endphp

    @include('dashboard._grafik-admin')

    <script>
        window.kelasPageData = {
            kelas: {{ \Illuminate\Support\Js::from($kelasData) }},
            jenjang: {{ \Illuminate\Support\Js::from($daftarJenjang) }},
            guru: {{ \Illuminate\Support\Js::from($gurus) }},
            tahunAjaran: {{ \Illuminate\Support\Js::from($tahunAjaran) }},
            jenjangAdmin: {{ \Illuminate\Support\Js::from($jenjangAdmin) }},
            filterJenjang: {{ \Illuminate\Support\Js::from($filterJenjang) }},
            bolehUbah: {{ \Illuminate\Support\Js::from((bool) $bolehUbah) }},
            galatMuat: {{ \Illuminate\Support\Js::from($galatMuat) }},
            old: {{ \Illuminate\Support\Js::from(old()) }},
            errors: {{ \Illuminate\Support\Js::from($errors->toArray()) }},
            urls: {
                store: {{ \Illuminate\Support\Js::from(route('admin.kelas.store')) }}
            }
        };

        function kelolaKelas(sumber) {
            return {
                sumber,
                memuat: true,
                galatMuat: sumber.galatMuat || '',
                semuaKelas: sumber.kelas || [],
                jenjangList: sumber.jenjang || [],
                guruList: sumber.guru || [],
                jenjangDipilih: sumber.filterJenjang || '',
                waliDipilih: '',
                cari: '',
                statusDipilih: '',
                filterLanjut: false,
                batasTampil: 9,
                menuId: null,
                modalTerbuka: false,
                mode: 'tambah',
                menyimpan: false,
                hapusTerbuka: false,
                hapusMemuat: false,
                hapusItem: null,
                errors: sumber.errors || {},
                form: {
                    id: null,
                    jenjang: '',
                    nama: '',
                    tingkat: '',
                    tahun_ajaran: sumber.tahunAjaran || '',
                    wali_kelas_id: '',
                    update_url: ''
                },

                mulai() {
                    setTimeout(() => {
                        this.memuat = false;
                        this.$nextTick(() => this.perbaruiGrafik());
                    }, 320);

                    ['jenjangDipilih', 'waliDipilih', 'cari', 'statusDipilih'].forEach((k) => {
                        this.$watch(k, () => this.$nextTick(() => this.perbaruiGrafik()));
                    });

                    const old = sumber.old || {};
                    if (old._form === 'kelas-edit') {
                        this.mode = 'edit';
                        this.form = {
                            id: old.id || null,
                            jenjang: old.jenjang || '',
                            nama: old.nama || '',
                            tingkat: old.tingkat || '',
                            tahun_ajaran: old.tahun_ajaran || sumber.tahunAjaran || '',
                            wali_kelas_id: old.wali_kelas_id || '',
                            update_url: old.update_url || ''
                        };
                        this.modalTerbuka = true;
                    } else if (old._form === 'kelas-tambah') {
                        this.mode = 'tambah';
                        this.form = {
                            id: null,
                            jenjang: old.jenjang || sumber.jenjangAdmin || '',
                            nama: old.nama || '',
                            tingkat: old.tingkat || '',
                            tahun_ajaran: old.tahun_ajaran || sumber.tahunAjaran || '',
                            wali_kelas_id: old.wali_kelas_id || '',
                            update_url: ''
                        };
                        this.modalTerbuka = true;
                    }
                },

                cocokDasar(k, pakaiJenjang = true) {
                    if (pakaiJenjang && this.jenjangDipilih && k.jenjang !== this.jenjangDipilih) {
                        return false;
                    }

                    if (this.waliDipilih && String(k.wali_kelas_id) !== String(this.waliDipilih)) {
                        return false;
                    }

                    const q = this.cari.trim().toLowerCase();
                    if (q !== '') {
                        const teks = [
                            k.nama,
                            k.jenjang_label,
                            k.jenjang_kode,
                            k.wali_nama,
                            k.ruang,
                            k.tahun_ajaran
                        ].join(' ').toLowerCase();
                        if (!teks.includes(q)) return false;
                    }

                    if (this.statusDipilih === '') {
                        if (!k.aktif) return false;
                    } else if (this.statusDipilih === 'semua') {
                        // tampilkan semua termasuk arsip
                    } else if (this.statusDipilih === 'tersedia') {
                        if (!k.aktif || k.penuh) return false;
                    } else if (this.statusDipilih === 'penuh') {
                        if (!k.aktif || !k.penuh) return false;
                    } else if (this.statusDipilih === 'arsip') {
                        if (k.aktif) return false;
                    }

                    return true;
                },

                get terfilter() {
                    return this.semuaKelas.filter((k) => this.cocokDasar(k));
                },

                get kelasTampil() {
                    return this.terfilter.slice(0, this.batasTampil);
                },

                get sisaKelas() {
                    return Math.max(0, this.terfilter.length - this.batasTampil);
                },

                get statistik() {
                    const data = this.terfilter;
                    const totalKelas = data.length;
                    const totalSantri = data.reduce((jumlah, k) => jumlah + Number(k.santri_count || 0), 0);
                    const kelasPenuh = data.filter((k) => k.penuh).length;
                    const rata = totalKelas > 0 ? totalSantri / totalKelas : 0;
                    const rataTeks = totalKelas > 0
                        ? (Number.isInteger(rata) ? String(rata) : rata.toFixed(1).replace('.', ','))
                        : '0';

                    return { totalKelas, totalSantri, kelasPenuh, rataTeks };
                },

                get ringkasanJenjang() {
                    return this.jenjangList.map((j) => {
                        const baris = this.semuaKelas.filter((k) => k.jenjang === j.slug && this.cocokDasar(k, false));
                        const aktif = baris.filter((k) => k.aktif).length;
                        const totalSantri = baris.reduce((jumlah, k) => jumlah + Number(k.santri_count || 0), 0);

                        return {
                            ...j,
                            jumlah_kelas: baris.length,
                            jumlah_santri: totalSantri,
                            rombel_aktif: aktif,
                            terpilih: this.jenjangDipilih === j.slug
                        };
                    });
                },

                perbaruiGrafik() {
                    if (this.memuat || !window.GrafikAdmin) return;

                    const jenjang = this.ringkasanJenjang
                        .filter((j) => !this.jenjangDipilih || j.slug === this.jenjangDipilih)
                        .map((j) => ({
                            label: j.kode,
                            nama: j.nama,
                            santri: Number(j.jumlah_santri || 0),
                            kelas: Number(j.jumlah_kelas || 0),
                            warna: j.warna || '#12a67a',
                        }));

                    const data = this.terfilter;
                    const status = [
                        data.filter((k) => k.aktif && !k.penuh).length,
                        data.filter((k) => k.aktif && k.penuh).length,
                        data.filter((k) => !k.aktif).length,
                    ];

                    GrafikAdmin.gambar('kelasJenjang', document.getElementById('chartKelasJenjang'), (t) => ({
                        type: 'bar',
                        data: {
                            labels: jenjang.map((j) => j.label),
                            datasets: [{
                                label: 'Santri',
                                data: jenjang.map((j) => j.santri),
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
                                        label: (ctx) => ctx.parsed.x + ' santri',
                                        afterLabel: (ctx) => jenjang[ctx.dataIndex].kelas + ' kelas',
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

                    GrafikAdmin.gambar('kelasStatus', document.getElementById('chartKelasStatus'), (t) => ({
                        type: 'doughnut',
                        data: {
                            labels: ['Tersedia', 'Penuh', 'Diarsipkan'],
                            datasets: [{
                                data: status,
                                backgroundColor: [
                                    GrafikAdmin.warna('#12a67a', t.gelap),
                                    GrafikAdmin.warna('#e11d48', t.gelap),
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
                                        label: (ctx) => ctx.label + ': ' + ctx.parsed + ' kelas',
                                    },
                                }),
                            },
                        },
                    }));
                },

                pilihJenjang(slug) {
                    this.jenjangDipilih = this.jenjangDipilih === slug ? '' : slug;
                    this.batasTampil = 9;
                },

                ubahFilter() {
                    this.batasTampil = 9;
                },

                resetFilter() {
                    if (!this.sumber.jenjangAdmin) {
                        this.jenjangDipilih = '';
                    }
                    this.waliDipilih = '';
                    this.cari = '';
                    this.statusDipilih = '';
                    this.batasTampil = 9;
                },

                bukaTambah() {
                    this.errors = {};
                    this.mode = 'tambah';
                    this.menuId = null;
                    this.menyimpan = false;
                    this.form = {
                        id: null,
                        jenjang: this.sumber.jenjangAdmin || (this.jenjangList[0] ? this.jenjangList[0].slug : ''),
                        nama: '',
                        tingkat: '',
                        tahun_ajaran: this.sumber.tahunAjaran || '',
                        wali_kelas_id: '',
                        update_url: ''
                    };
                    this.modalTerbuka = true;
                    this.$nextTick(() => {
                        if (this.$refs.inputNama) this.$refs.inputNama.focus();
                    });
                },

                bukaEdit(k) {
                    this.errors = {};
                    this.mode = 'edit';
                    this.menuId = null;
                    this.menyimpan = false;
                    this.form = {
                        id: k.id,
                        jenjang: k.jenjang,
                        nama: k.nama,
                        tingkat: k.tingkat ?? '',
                        tahun_ajaran: k.tahun_ajaran,
                        wali_kelas_id: k.wali_kelas_id === '__none__' ? '' : k.wali_kelas_id,
                        update_url: k.update_url
                    };
                    this.modalTerbuka = true;
                    this.$nextTick(() => {
                        if (this.$refs.inputNama) this.$refs.inputNama.focus();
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

                konfirmasiHapus(k) {
                    this.hapusItem = k;
                    this.hapusMemuat = false;
                    this.hapusTerbuka = true;
                    this.menuId = null;
                },

                jalankanHapus() {
                    if (this.hapusMemuat) return;
                    this.hapusMemuat = true;
                    this.$refs.formHapus.submit();
                }
            };
        }
    </script>

    <div class="space-y-6 pb-8" x-data="kelolaKelas(window.kelasPageData)" x-init="mulai()">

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
                <i class="fa-solid fa-chalkboard"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-chalkboard"></i>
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
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-bold text-white/90">
                                TA {{ $tahunAjaran }}
                            </span>
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">
                            Kelola Kelas
                        </h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Kelola semua kelas di {{ count($daftarJenjang) }} jenjang. Atur wali kelas, tingkat, dan
                            kapasitas rombongan belajar untuk tahun ajaran aktif.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-door-open"></i> {{ count($kelasData) }} kelas
                    </span>
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-layer-group"></i> {{ count($daftarJenjang) }} jenjang
                    </span>

                    {{-- Pilihan Tahun Ajaran (mengikuti session global) --}}
                    <form method="POST" action="{{ route('admin.tahun-ajaran') }}" class="relative w-full sm:w-auto">
                        @csrf
                        <label for="tahun-ajaran-kelas" class="sr-only">Tahun Ajaran</label>
                        <i class="fa-regular fa-calendar pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-emerald-100"></i>
                        <select id="tahun-ajaran-kelas" name="tahun_ajaran"
                            onchange="try { localStorage.setItem('tahunAjaran', this.value); } catch (e) {} this.form.submit();"
                            class="h-11 w-full cursor-pointer appearance-none rounded-xl border border-white/20 bg-white/10 pl-9 pr-9 text-xs font-black text-white backdrop-blur transition hover:bg-white/20 focus:border-white/40 focus:outline-none focus:ring-4 focus:ring-white/10 sm:min-w-44">
                            @foreach ($tahunPilihan as $tahun)
                                <option value="{{ $tahun }}" class="text-slate-900" @selected($tahun === $tahunAjaran)>TA {{ $tahun }}</option>
                            @endforeach
                        </select>
                        <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-emerald-100"></i>
                    </form>

                    @if ($bolehUbah)
                        <button type="button" @click="bukaTambah()"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                            <i class="fa-solid fa-plus"></i> Tambah Kelas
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
            <div class="flex gap-3 overflow-hidden">
                @for ($i = 0; $i < 4; $i++)
                    <div class="h-32 min-w-[15rem] flex-1 animate-pulse rounded-2xl bg-slate-200 dark:bg-slate-800"></div>
                @endfor
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @for ($i = 0; $i < 6; $i++)
                    <div class="h-64 animate-pulse rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"></div>
                @endfor
            </div>
        </div>

        {{-- PESAN ERROR MUAT --}}
        <div x-show="!memuat && galatMuat" x-cloak role="alert"
            class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
            <i class="fa-solid fa-triangle-exclamation mt-0.5 text-sm"></i>
            <div>
                <p class="font-black">Gagal memuat data kelas</p>
                <p class="mt-0.5 font-medium" x-text="galatMuat"></p>
            </div>
        </div>

        {{-- KONTEN UTAMA --}}
        <div x-show="!memuat && !galatMuat" x-cloak class="space-y-6">

            {{-- BARIS 1: GRAFIK RINGKASAN (KOTAK HIJAU) --}}
            <section aria-label="Grafik data kelas" class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="overflow-hidden rounded-2xl border border-emerald-200/80 bg-emerald-50/70 shadow-sm dark:border-emerald-500/25 dark:bg-emerald-500/10">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-100 px-5 py-4 dark:border-emerald-500/20">
                        <div>
                            <h3 class="text-sm font-black text-emerald-950 dark:text-emerald-50">Santri per Jenjang</h3>
                            <p class="mt-0.5 text-[11px] text-emerald-700/70 dark:text-emerald-200/70">Jumlah santri pada kelas yang sesuai filter aktif.</p>
                        </div>
                        <span class="rounded-full bg-emerald-600 px-2.5 py-1 text-[10px] font-black text-white shadow-sm dark:bg-emerald-500 dark:text-emerald-950"
                            x-text="statistik.totalSantri + ' santri'"></span>
                    </div>
                    <div class="p-4 sm:p-5">
                        <div x-show="terfilter.length > 0" class="h-72 w-full">
                            <canvas id="chartKelasJenjang"></canvas>
                        </div>
                        <div x-show="terfilter.length === 0" x-cloak
                            class="grid h-72 place-items-center rounded-2xl border border-dashed border-emerald-300/70 bg-white/60 text-center text-xs font-semibold text-emerald-700/70 dark:border-emerald-500/30 dark:bg-slate-900/40 dark:text-emerald-200/70">
                            Belum ada data kelas untuk filter ini.
                        </div>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-emerald-200/80 bg-emerald-50/70 shadow-sm dark:border-emerald-500/25 dark:bg-emerald-500/10">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-100 px-5 py-4 dark:border-emerald-500/20">
                        <div>
                            <h3 class="text-sm font-black text-emerald-950 dark:text-emerald-50">Status Kelas</h3>
                            <p class="mt-0.5 text-[11px] text-emerald-700/70 dark:text-emerald-200/70">Sebaran kelas tersedia, penuh, dan diarsipkan.</p>
                        </div>
                        <span class="rounded-full bg-emerald-600 px-2.5 py-1 text-[10px] font-black text-white shadow-sm dark:bg-emerald-500 dark:text-emerald-950"
                            x-text="statistik.totalKelas + ' kelas'"></span>
                    </div>
                    <div class="p-4 sm:p-5">
                        <div x-show="terfilter.length > 0" class="h-72 w-full">
                            <canvas id="chartKelasStatus"></canvas>
                        </div>
                        <div x-show="terfilter.length === 0" x-cloak
                            class="grid h-72 place-items-center rounded-2xl border border-dashed border-emerald-300/70 bg-white/60 text-center text-xs font-semibold text-emerald-700/70 dark:border-emerald-500/30 dark:bg-slate-900/40 dark:text-emerald-200/70">
                            Belum ada data status kelas untuk filter ini.
                        </div>
                    </div>
                </div>
            </section>

            {{-- BARIS 1: 4 KARTU STATISTIK --}}
            <section aria-label="Statistik kelas" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-chalkboard text-sm"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total Kelas</p>
                        <p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white" x-text="statistik.totalKelas"></p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400">
                        <i class="fa-solid fa-users text-sm"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total Santri</p>
                        <p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white" x-text="statistik.totalSantri"></p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                        <i class="fa-solid fa-user-group text-sm"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Kelas Penuh</p>
                        <p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white" x-text="statistik.kelasPenuh"></p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <i class="fa-solid fa-scale-balanced text-sm"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Rata-rata per Kelas</p>
                        <p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white">
                            <span x-text="statistik.rataTeks"></span>
                            <span class="text-[10px] font-bold text-slate-400">santri</span>
                        </p>
                    </div>
                </div>
            </section>

            {{-- BARIS 2: FILTER --}}
            <section class="{{ $cardCls }} p-4">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
                    <div class="md:col-span-3">
                        <label for="filter-jenjang-kelas" class="sr-only">Filter jenjang</label>
                        <div class="relative">
                            <i class="fa-solid fa-layer-group pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                            <select id="filter-jenjang-kelas" x-model="jenjangDipilih" @change="ubahFilter()"
                                @disabled($jenjangAdmin)
                                class="h-11 w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white pl-9 pr-9 text-xs font-bold text-slate-700 shadow-sm transition hover:border-emerald-300 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 disabled:cursor-not-allowed disabled:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                @unless ($jenjangAdmin)
                                    <option value="">Semua Jenjang</option>
                                @endunless
                                @foreach ($daftarJenjang as $j)
                                    <option value="{{ $j['slug'] }}">{{ $j['kode'] }} — {{ $j['nama'] }}</option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-400"></i>
                        </div>
                    </div>

                    <div class="md:col-span-3">
                        <label for="filter-wali-kelas" class="sr-only">Filter wali kelas</label>
                        <div class="relative">
                            <i class="fa-solid fa-user-tie pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                            <select id="filter-wali-kelas" x-model="waliDipilih" @change="ubahFilter()"
                                class="h-11 w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white pl-9 pr-9 text-xs font-bold text-slate-700 shadow-sm transition hover:border-emerald-300 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                <option value="">Semua Wali Kelas</option>
                                <option value="__none__">Belum ditentukan</option>
                                @foreach ($gurus as $g)
                                    <option value="{{ $g['id'] }}">{{ $g['nama'] }}</option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-400"></i>
                        </div>
                    </div>

                    <div class="md:col-span-4">
                        <label for="cari-kelas" class="sr-only">Cari kelas</label>
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                            <input id="cari-kelas" type="search" x-model="cari" @input="ubahFilter()"
                                placeholder="Cari kelas..." autocomplete="off"
                                class="h-11 w-full rounded-xl border border-slate-200 bg-white pl-9 pr-3 text-xs font-semibold text-slate-700 shadow-sm transition placeholder:text-slate-400 hover:border-emerald-300 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                        </div>
                    </div>

                    <div class="flex justify-end md:col-span-2">
                        <button type="button" @click="filterLanjut = !filterLanjut"
                            :aria-expanded="filterLanjut" aria-controls="filter-lanjutan-kelas"
                            class="relative inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl border px-3.5 text-xs font-black transition focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/20 md:w-auto"
                            :class="filterLanjut || statusDipilih !== '' ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-500/40 dark:bg-emerald-500/10 dark:text-emerald-300' : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300'"
                            title="Filter lanjutan">
                            <i class="fa-solid fa-sliders text-[11px]"></i>
                            Filter
                            <span x-show="statusDipilih !== ''" class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        </button>
                    </div>
                </div>

                <div id="filter-lanjutan-kelas" x-show="filterLanjut" x-cloak
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 -translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    class="mt-4 flex flex-col gap-3 border-t border-slate-100 pt-4 dark:border-slate-800 sm:flex-row sm:items-end sm:justify-between">
                    <div class="w-full sm:max-w-xs">
                        <label for="status-kelas" class="{{ $labelCls }}">Status kelas</label>
                        <select id="status-kelas" x-model="statusDipilih" @change="ubahFilter()"
                            class="h-10 w-full cursor-pointer rounded-xl border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                            <option value="">Kelas aktif</option>
                            <option value="semua">Semua status</option>
                            <option value="tersedia">Masih tersedia</option>
                            <option value="penuh">Penuh</option>
                            <option value="arsip">Diarsipkan</option>
                        </select>
                    </div>
                    <button type="button" @click="resetFilter()"
                        class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-[11px] font-black text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-rose-500/30 dark:hover:bg-rose-500/10 dark:hover:text-rose-300">
                        <i class="fa-solid fa-rotate-left text-[10px]"></i> Reset Filter
                    </button>
                </div>
            </section>

            {{-- BARIS 3: KARTU RINGKASAN JENJANG --}}
            <section aria-label="Ringkasan per jenjang">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Ringkasan Jenjang</h2>
                    <span class="text-[10px] font-bold text-slate-400">Geser untuk melihat jenjang lain</span>
                </div>
                <div class="custom-scrollbar mt-2 flex snap-x gap-3 overflow-x-auto pb-2">
                    <template x-for="j in ringkasanJenjang" :key="j.slug">
                        <button type="button" @click="pilihJenjang(j.slug)" :aria-pressed="j.terpilih"
                            class="group relative min-w-[15.5rem] flex-1 snap-start rounded-2xl border p-4 text-left shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/20"
                            :class="j.terpilih ? 'border-emerald-500 bg-emerald-50 dark:border-emerald-400/70 dark:bg-emerald-500/10' : 'border-slate-200/80 bg-white hover:border-emerald-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-500/40'">
                            <span x-show="j.terpilih" x-cloak
                                class="absolute right-3 top-3 rounded-full bg-emerald-600 px-2 py-0.5 text-[9px] font-black text-white">Aktif</span>
                            <div class="flex items-start gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-sm"
                                    :style="'background-color:' + j.warna + '1f; color:' + j.warna">
                                    <i class="fa-solid" :class="j.ikon"></i>
                                </span>
                                <div class="min-w-0 pr-10">
                                    <p class="truncate text-sm font-black text-slate-900 dark:text-white" x-text="j.kode"></p>
                                    <p x-show="j.nama !== j.kode" class="mt-0.5 truncate text-[10px] font-semibold text-slate-400 dark:text-slate-500" x-text="j.nama"></p>
                                </div>
                            </div>
                            <div class="mt-3 flex items-center justify-between gap-2 text-[11px]">
                                <div class="min-w-0">
                                    <p class="font-black text-slate-700 dark:text-slate-200">
                                        <span x-text="j.jumlah_kelas"></span> kelas
                                    </p>
                                    <p class="mt-0.5 text-[10px] font-semibold text-slate-400 dark:text-slate-500">
                                        <span x-text="j.jumlah_santri"></span> santri &middot;
                                        <span x-text="j.rombel_aktif + ' rombel aktif'"></span>
                                    </p>
                                </div>
                                <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-emerald-500 dark:text-slate-600"></i>
                            </div>
                        </button>
                    </template>
                </div>
            </section>

            {{-- BARIS 4: GRID KARTU KELAS --}}
            <section aria-label="Daftar kelas" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500">
                        Menampilkan <span class="text-slate-700 dark:text-slate-200" x-text="kelasTampil.length"></span>
                        dari <span class="text-slate-700 dark:text-slate-200" x-text="terfilter.length"></span> kelas
                    </p>
                    <button type="button" x-show="jenjangDipilih !== '' || waliDipilih !== '' || cari !== '' || statusDipilih !== ''"
                        x-cloak @click="resetFilter()"
                        class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-[10px] font-black text-emerald-700 transition hover:bg-emerald-50 dark:text-emerald-300 dark:hover:bg-emerald-500/10">
                        <i class="fa-solid fa-xmark text-[9px]"></i> Hapus semua filter
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <template x-for="k in kelasTampil" :key="k.id">
                        <article class="group relative flex flex-col rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-slate-800 dark:bg-slate-900"
                            :class="!k.aktif && 'opacity-75'">

                            {{-- Kepala kartu --}}
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="truncate text-2xl font-black leading-none text-emerald-700 dark:text-emerald-400" x-text="k.nama"></h3>
                                        <span x-show="!k.aktif" x-cloak
                                            class="rounded-full bg-slate-200 px-2 py-0.5 text-[9px] font-black text-slate-600 dark:bg-slate-700 dark:text-slate-300">Diarsipkan</span>
                                    </div>
                                    <p class="mt-1 truncate text-[11px] font-bold text-slate-500 dark:text-slate-400" x-text="k.jenjang_label"></p>
                                </div>

                                <div class="flex shrink-0 items-start gap-1.5">
                                    <span x-show="k.penuh"
                                        class="rounded-full bg-rose-100 px-2.5 py-1 text-[10px] font-black text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">Penuh</span>
                                    <span x-show="!k.penuh"
                                        class="max-w-[7.5rem] truncate rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300" x-text="k.jenjang_kode"></span>

                                    {{-- Menu titik tiga --}}
                                    <div class="relative" @click.away="menuId = null">
                                        <button type="button" @click="menuId = menuId === k.id ? null : k.id"
                                            :aria-expanded="menuId === k.id" aria-haspopup="true"
                                            :aria-label="'Menu aksi kelas ' + k.nama"
                                            class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                                            <i class="fa-solid fa-ellipsis-vertical text-xs"></i>
                                        </button>

                                        <div x-show="menuId === k.id" x-cloak
                                            x-transition:enter="transition ease-out duration-100"
                                            x-transition:enter-start="opacity-0 scale-95"
                                            x-transition:enter-end="opacity-100 scale-100"
                                            class="absolute right-0 z-30 mt-1 w-48 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl shadow-slate-900/10 dark:border-slate-700 dark:bg-slate-900 dark:shadow-black/30">
                                            @if ($bolehUbah)
                                                <button type="button" @click="bukaEdit(k)"
                                                    class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-[11px] font-bold text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700 dark:text-slate-300 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                                                    <i class="fa-solid fa-pen w-3.5 text-center text-[10px]"></i> Edit
                                                </button>
                                                <form method="POST" :action="k.duplikat_url">
                                                    @csrf
                                                    <button type="submit"
                                                        class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-[11px] font-bold text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700 dark:text-slate-300 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                                                        <i class="fa-regular fa-copy w-3.5 text-center text-[10px]"></i> Duplikat
                                                    </button>
                                                </form>
                                                <form method="POST" :action="k.arsip_url">
                                                    @csrf
                                                    <button type="submit"
                                                        class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-[11px] font-bold text-slate-600 transition hover:bg-amber-50 hover:text-amber-700 dark:text-slate-300 dark:hover:bg-amber-500/10 dark:hover:text-amber-300">
                                                        <i class="fa-solid fa-box-archive w-3.5 text-center text-[10px]"></i>
                                                        <span x-text="k.aktif ? 'Arsipkan' : 'Aktifkan Kembali'"></span>
                                                    </button>
                                                </form>
                                                <div class="my-1 h-px bg-slate-100 dark:bg-slate-800"></div>
                                                <button type="button" @click="konfirmasiHapus(k)"
                                                    class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-[11px] font-bold text-rose-600 transition hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10">
                                                    <i class="fa-regular fa-trash-can w-3.5 text-center text-[10px]"></i> Hapus
                                                </button>
                                            @else
                                                <a :href="k.rekap_url"
                                                    class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-[11px] font-bold text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700 dark:text-slate-300 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                                                    <i class="fa-solid fa-print w-3.5 text-center text-[10px]"></i> Rekap Kelas
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Info kelas --}}
                            <div class="mt-4 space-y-2 text-[11px]">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="flex min-w-0 items-center gap-1.5 text-slate-500 dark:text-slate-400">
                                        <i class="fa-solid fa-user-tie mt-0.5 shrink-0 text-emerald-500"></i>
                                        <span class="min-w-0 truncate">Wali Kelas: <b class="text-slate-700 dark:text-slate-200" x-text="k.wali_nama"></b></span>
                                    </p>
                                    <p class="flex shrink-0 items-center gap-1 text-slate-500 dark:text-slate-400">
                                        <i class="fa-solid fa-users text-emerald-500"></i>
                                        <span><b class="text-slate-700 dark:text-slate-200" x-text="k.santri_count"></b> santri</span>
                                        <span class="text-slate-300 dark:text-slate-600">&middot;</span>
                                        <span>Kapasitas <b class="text-slate-700 dark:text-slate-200" x-text="k.kapasitas"></b></span>
                                    </p>
                                </div>
                                <div class="flex items-center justify-between gap-2 text-slate-500 dark:text-slate-400">
                                    <p class="flex min-w-0 items-center gap-1.5">
                                        <i class="fa-solid fa-door-open shrink-0 text-emerald-500"></i>
                                        <span class="truncate" x-text="k.ruang"></span>
                                    </p>
                                    <p class="flex shrink-0 items-center gap-1">
                                        <i class="fa-regular fa-calendar text-emerald-500"></i>
                                        <span>TA <span x-text="k.tahun_ajaran"></span></span>
                                    </p>
                                </div>
                            </div>

                            {{-- Progress keterisian --}}
                            <div class="mt-4">
                                <div class="flex items-center justify-between text-[10px] font-black">
                                    <span class="uppercase tracking-wider text-slate-400">Keterisian</span>
                                    <span :class="k.persen >= 100 ? 'text-rose-600 dark:text-rose-300' : (k.persen >= 90 ? 'text-emerald-800 dark:text-emerald-300' : 'text-emerald-600 dark:text-emerald-400')"
                                        x-text="k.persen + '%'"></span>
                                </div>
                                <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                    <div class="h-full rounded-full transition-all duration-500"
                                        :class="k.persen >= 100 ? 'bg-gradient-to-r from-rose-500 to-orange-500' : (k.persen >= 90 ? 'bg-emerald-800 dark:bg-emerald-500' : 'bg-emerald-500')"
                                        :style="'width:' + Math.min(100, k.persen) + '%'"></div>
                                </div>
                            </div>

                            {{-- Tombol aksi --}}
                            <div class="mt-4 grid gap-2 {{ $bolehUbah ? 'grid-cols-1 sm:grid-cols-3' : 'grid-cols-1 sm:grid-cols-2' }}">
                                <a :href="k.santri_url"
                                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-2 text-[11px] font-black text-emerald-700 transition hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:hover:bg-emerald-500/20">
                                    <i class="fa-solid fa-users text-[10px]"></i> Lihat Santri
                                </a>
                                <a :href="k.jadwal_url"
                                    class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-black text-slate-600 transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-emerald-500/40 dark:hover:text-emerald-300">
                                    <i class="fa-regular fa-calendar-days text-[10px]"></i> Lihat Jadwal
                                </a>
                                @if ($bolehUbah)
                                    <button type="button" @click="bukaEdit(k)"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/25">
                                        <i class="fa-solid fa-pen text-[10px]"></i> Edit
                                    </button>
                                @endif
                            </div>
                        </article>
                    </template>
                </div>

                {{-- KONDISI KOSONG --}}
                <div x-show="terfilter.length === 0" x-cloak
                    class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center shadow-sm dark:border-slate-700 dark:bg-slate-900">
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-chalkboard text-xl"></i>
                    </span>
                    <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-200"
                        x-text="semuaKelas.length === 0 ? 'Belum ada kelas, klik Tambah Kelas' : 'Tidak ada kelas yang cocok dengan filter'"></p>
                    <p class="mt-1 text-[11px] font-medium text-slate-400 dark:text-slate-500"
                        x-text="semuaKelas.length === 0 ? 'Tambahkan kelas baru untuk tahun ajaran ' + sumber.tahunAjaran + '.' : 'Coba ubah filter atau kata pencarian Anda.'"></p>
                    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                        @if ($bolehUbah)
                            <button type="button" x-show="semuaKelas.length === 0" @click="bukaTambah()"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-700">
                                <i class="fa-solid fa-plus text-[10px]"></i> Tambah Kelas
                            </button>
                        @endif
                        <button type="button" x-show="semuaKelas.length > 0" @click="resetFilter()"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-black text-slate-600 transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            <i class="fa-solid fa-rotate-left text-[10px]"></i> Reset Filter
                        </button>
                    </div>
                </div>

                {{-- MUAT LEBIH BANYAK --}}
                <div x-show="sisaKelas > 0" x-cloak class="flex flex-col items-center gap-2 pt-2">
                    <button type="button" @click="batasTampil += 9"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-black text-emerald-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-emerald-300 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10">
                        <i class="fa-solid fa-angles-down text-[10px]"></i>
                        Muat Lebih Banyak (<span x-text="sisaKelas"></span> kelas lagi)
                    </button>
                </div>
            </section>

        </div>

        {{-- MODAL TAMBAH / EDIT KELAS --}}
        <div x-show="modalTerbuka" x-cloak
            class="fixed inset-0 z-[80] flex items-center justify-center overflow-y-auto bg-slate-950/70 p-4 backdrop-blur-sm"
            @keydown.escape.window="tutupModal()" @click.self="tutupModal()"
            role="dialog" aria-modal="true" aria-labelledby="judul-modal-kelas">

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
                            <i class="fa-solid" :class="mode === 'edit' ? 'fa-pen-to-square' : 'fa-plus'"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[10px] font-black uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">
                                Sistem Akademik
                            </p>
                            <h3 id="judul-modal-kelas" class="mt-0.5 text-base font-black text-slate-900 dark:text-white"
                                x-text="mode === 'edit' ? 'Edit Kelas' : 'Tambah Kelas'"></h3>
                            <p class="mt-0.5 text-[11px] font-medium text-slate-400 dark:text-slate-500"
                                x-text="mode === 'edit' ? 'Perbarui data kelas lalu simpan perubahan.' : 'Isi data kelas baru pada tahun ajaran terpilih.'"></p>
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
                    <input type="hidden" name="_form" :value="mode === 'edit' ? 'kelas-edit' : 'kelas-tambah'">
                    <input type="hidden" name="id" :value="mode === 'edit' ? form.id : ''">
                    <input type="hidden" name="update_url" :value="mode === 'edit' ? form.update_url : ''">

                    <div x-show="Object.keys(errors).length > 0" x-cloak role="alert"
                        class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-[11px] font-bold text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                        <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                        <span x-text="Object.values(errors)[0] || 'Periksa kembali data kelas.'"></span>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="modal-kelas-jenjang" class="{{ $labelCls }}">Jenjang <span class="text-rose-500">*</span></label>
                            @if ($jenjangAdmin)
                                <input type="hidden" name="jenjang" value="{{ $jenjangAdmin }}">
                                <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-black text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                    <i class="fa-solid fa-lock text-[10px]"></i>
                                    {{ \App\Support\Jenjang::label($jenjangAdmin) }}
                                </div>
                            @else
                                <select id="modal-kelas-jenjang" name="jenjang" x-model="form.jenjang" required class="{{ $inputCls }}">
                                    <option value="">— Pilih jenjang —</option>
                                    @foreach ($daftarJenjang as $j)
                                        <option value="{{ $j['slug'] }}">{{ $j['kode'] }} — {{ $j['nama'] }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        <div>
                            <label for="modal-kelas-nama" class="{{ $labelCls }}">Nama Kelas <span class="text-rose-500">*</span></label>
                            <input id="modal-kelas-nama" x-ref="inputNama" type="text" name="nama" x-model="form.nama"
                                required maxlength="50" class="{{ $inputCls }}" placeholder="Contoh: 8A">
                        </div>

                        <div>
                            <label for="modal-kelas-tingkat" class="{{ $labelCls }}">Tingkat</label>
                            <input id="modal-kelas-tingkat" type="number" name="tingkat" x-model="form.tingkat"
                                min="1" max="12" class="{{ $inputCls }}" placeholder="Contoh: 8">
                        </div>

                        <div>
                            <label for="modal-kelas-tahun" class="{{ $labelCls }}">Tahun Ajaran <span class="text-rose-500">*</span></label>
                            <input id="modal-kelas-tahun" type="text" name="tahun_ajaran" x-model="form.tahun_ajaran"
                                required pattern="\d{4}/\d{4}" class="{{ $inputCls }}" placeholder="2026/2027">
                        </div>

                        <div>
                            <label for="modal-kelas-wali" class="{{ $labelCls }}">Wali Kelas</label>
                            <select id="modal-kelas-wali" name="wali_kelas_id" x-model="form.wali_kelas_id" class="{{ $inputCls }}">
                                <option value="">— Belum ditentukan —</option>
                                @foreach ($gurus as $g)
                                    <option value="{{ $g['id'] }}">{{ $g['nama'] }}</option>
                                @endforeach
                            </select>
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
                            <span x-text="menyimpan ? 'Menyimpan...' : (mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Kelas')"></span>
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
            role="dialog" aria-modal="true" aria-labelledby="judul-modal-hapus-kelas">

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
                            <h3 id="judul-modal-hapus-kelas" class="mt-0.5 text-base font-black text-slate-900 dark:text-white">Hapus kelas ini?</h3>
                            <p class="mt-1.5 text-[11px] font-medium leading-relaxed text-slate-500 dark:text-slate-400">
                                Kelas <b class="text-slate-700 dark:text-slate-200" x-text="hapusItem ? hapusItem.nama : ''"></b>
                                akan dihapus permanen. Kelas yang masih memiliki santri tidak dapat dihapus.
                            </p>
                        </div>
                    </div>

                    <form method="POST" :action="hapusItem ? hapusItem.delete_url : ''" x-ref="formHapus"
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
                            <span x-text="hapusMemuat ? 'Menghapus...' : 'Hapus Kelas'"></span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
