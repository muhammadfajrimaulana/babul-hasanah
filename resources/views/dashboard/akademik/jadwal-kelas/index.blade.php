@extends('layouts.admin')

@section('title', 'Jadwal Kelas - Akademik')

@section('content')
    @php
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $cardCls = 'rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
    @endphp

    @include('dashboard._grafik-admin')

    <script>
        window.jadwalKelasPageData = {
            jadwal: @js($jadwalData),
            jenjang: @js($daftarJenjang),
            kelasOptions: @js($kelasOptions),
            semesterOptions: @js($semesterOptions),
            tahunAjaran: @js($tahunAjaran),
            tahunPilihan: @js($tahunPilihan),
            semesterAktif: @js($semesterAktif),
            jenjangAdmin: @js($jenjangAdmin),
            filters: @js($filters),
            bolehUbah: @js((bool) $bolehUbah),
            galatMuat: @js($galatMuat),
            batasKb: @js((int) $batasKb),
            batasLabel: @js($batasLabel),
            old: @js(old()),
            errors: @js($errors->toArray()),
            urls: {
                index: @js(route('admin.akademik.jadwal-kelas.index')),
                store: @js(route('admin.akademik.jadwal-kelas.store'))
            }
        };

        function jadwalKelasPage(sumber) {
            return {
                sumber,
                memuat: true,
                galatMuat: sumber.galatMuat || '',
                semua: sumber.jadwal || [],
                jenjangList: sumber.jenjang || [],
                kelasOptions: sumber.kelasOptions || [],
                semesterList: sumber.semesterOptions || {},
                tahunPilihan: sumber.tahunPilihan || [],

                filterJenjang: (sumber.filters && sumber.filters.jenjang) || sumber.jenjangAdmin || '',
                filterKelas: (sumber.filters && sumber.filters.kelas) || '',
                filterTahun: (sumber.filters && sumber.filters.tahun_ajaran) || '',
                filterSemester: (sumber.filters && sumber.filters.semester) || '',
                cari: (sumber.filters && sumber.filters.q) || '',

                sortKey: 'diperbarui_ts',
                sortDir: 'desc',
                perPage: 8,
                page: 1,

                modalUpload: false,
                modalGanti: false,
                modalHapus: false,
                menyimpan: false,
                menghapus: false,
                itemGanti: null,
                itemHapus: null,
                errors: sumber.errors || {},

                formUpload: {
                    jenjang: '', kelas: '', judul: '', tahun_ajaran: '', semester: '',
                    namaFile: '', ukuranFile: 0, dragOver: false, errorFile: ''
                },
                formGanti: {
                    judul: '', namaFile: '', ukuranFile: 0, dragOver: false, errorFile: ''
                },

                mulai() {
                    setTimeout(() => {
                        this.memuat = false;
                        this.$nextTick(() => this.perbaruiGrafik());
                    }, 280);
                    this.resetFormUpload();

                    const old = this.sumber.old || {};
                    if (old._form === 'jadwal-upload') {
                        this.formUpload.jenjang = old.jenjang || this.formUpload.jenjang;
                        this.formUpload.kelas = old.kelas || '';
                        this.formUpload.judul = old.judul || '';
                        this.formUpload.tahun_ajaran = old.tahun_ajaran || this.formUpload.tahun_ajaran;
                        this.formUpload.semester = old.semester || this.formUpload.semester;
                        this.modalUpload = true;
                    } else if (old._form === 'jadwal-ganti') {
                        const item = this.semua.find((j) => String(j.id) === String(old.id));
                        if (item) {
                            this.bukaGanti(item, typeof old.judul === 'string' ? old.judul : null);
                        }
                    }

                    this.$watch('filterJenjang', () => {
                        this.filterKelas = '';
                        this.page = 1;
                    });
                    ['filterKelas', 'filterTahun', 'filterSemester', 'cari'].forEach((k) => {
                        this.$watch(k, () => { this.page = 1; });
                    });
                    ['filterJenjang', 'filterKelas', 'filterTahun', 'filterSemester', 'cari'].forEach((k) => {
                        this.$watch(k, () => this.$nextTick(() => this.perbaruiGrafik()));
                    });
                },

                resetFormUpload() {
                    this.formUpload = {
                        jenjang: this.sumber.jenjangAdmin || (this.jenjangList[0] ? this.jenjangList[0].slug : ''),
                        kelas: '',
                        judul: '',
                        tahun_ajaran: this.sumber.tahunAjaran || '',
                        semester: this.sumber.semesterAktif || 'ganjil',
                        namaFile: '',
                        ukuranFile: 0,
                        dragOver: false,
                        errorFile: ''
                    };
                    if (this.$refs.fileUpload) {
                        this.$refs.fileUpload.value = '';
                    }
                },

                // ---------- pilihan & filter ----------
                get kelasFilterOptions() {
                    const set = new Set();
                    this.semua.forEach((j) => {
                        if (!this.filterJenjang || j.jenjang === this.filterJenjang) {
                            set.add(j.kelas);
                        }
                    });
                    return [...set].sort((a, b) => String(a).localeCompare(String(b), 'id', { numeric: true }));
                },

                get kelasFormUploadOptions() {
                    const slug = this.formUpload.jenjang;
                    const set = new Set();
                    this.kelasOptions.forEach((k) => {
                        if (k.jenjang === slug) set.add(k.nama);
                    });
                    return [...set].sort((a, b) => String(a).localeCompare(String(b), 'id', { numeric: true }));
                },

                cocokDasar(j, pakaiJenjang = true) {
                    if (pakaiJenjang && this.filterJenjang && j.jenjang !== this.filterJenjang) return false;
                    if (this.filterKelas && j.kelas !== this.filterKelas) return false;
                    if (this.filterTahun && j.tahun_ajaran !== this.filterTahun) return false;
                    if (this.filterSemester && j.semester !== this.filterSemester) return false;

                    const q = this.cari.trim().toLowerCase();
                    if (q !== '') {
                        const teks = [
                            j.judul, j.kelas, j.jenjang_label, j.jenjang_kode,
                            j.tahun_ajaran, j.semester_label, j.file_name, j.pengunggah_nama
                        ].join(' ').toLowerCase();
                        if (!teks.includes(q)) return false;
                    }

                    return true;
                },

                get tersaring() {
                    const list = this.semua.filter((j) => this.cocokDasar(j));
                    const key = this.sortKey;
                    list.sort((a, b) => {
                        const va = a[key] ?? '';
                        const vb = b[key] ?? '';
                        let cmp;
                        if (typeof va === 'number' && typeof vb === 'number') {
                            cmp = va - vb;
                        } else {
                            cmp = String(va).localeCompare(String(vb), 'id', { numeric: true });
                        }
                        return this.sortDir === 'asc' ? cmp : -cmp;
                    });
                    return list;
                },

                get totalHalaman() {
                    return Math.max(1, Math.ceil(this.tersaring.length / this.perPage));
                },
                get halamanAktif() {
                    return Math.min(this.page, this.totalHalaman);
                },
                get tampil() {
                    const start = (this.halamanAktif - 1) * this.perPage;
                    return this.tersaring.slice(start, start + this.perPage);
                },
                get dari() {
                    return this.tersaring.length ? ((this.halamanAktif - 1) * this.perPage) + 1 : 0;
                },
                get sampai() {
                    return Math.min(this.halamanAktif * this.perPage, this.tersaring.length);
                },
                get halamanList() {
                    const total = this.totalHalaman;
                    const cur = this.halamanAktif;
                    const start = Math.max(1, Math.min(cur - 2, total - 4));
                    const end = Math.min(total, start + 4);
                    const arr = [];
                    for (let i = start; i <= end; i++) arr.push(i);
                    return arr;
                },

                get stats() {
                    const list = this.tersaring;
                    const kelasUnik = new Set(list.map((j) => j.jenjang + '|' + j.kelas));
                    const totalUnduh = list.reduce((n, j) => n + Number(j.jumlah_unduh || 0), 0);
                    const totalLihat = list.reduce((n, j) => n + Number(j.jumlah_lihat || 0), 0);
                    const totalUkuran = list.reduce((n, j) => n + Number(j.file_size || 0), 0);

                    return {
                        total: list.length,
                        kelas: kelasUnik.size,
                        unduhan: totalUnduh,
                        lihatan: totalLihat,
                        ukuran: this.formatUkuran(totalUkuran)
                    };
                },

                get ringkasanJenjang() {
                    return this.jenjangList.map((j) => {
                        const baris = this.semua.filter((k) => k.jenjang === j.slug && this.cocokDasar(k, false));
                        const kelasUnik = new Set(baris.map((k) => k.kelas));
                        return {
                            ...j,
                            jumlah: baris.length,
                            jumlahKelas: kelasUnik.size,
                            unduhan: baris.reduce((n, k) => n + Number(k.jumlah_unduh || 0), 0),
                            terpilih: this.filterJenjang === j.slug
                        };
                    });
                },

                perbaruiGrafik() {
                    if (this.memuat || !window.GrafikAdmin) return;

                    const baris = this.jenjangList.map((j) => {
                        const data = this.tersaring.filter((k) => k.jenjang === j.slug);
                        return {
                            label: j.kode,
                            jumlah: data.length,
                            unduhan: data.reduce((n, k) => n + Number(k.jumlah_unduh || 0), 0),
                            lihatan: data.reduce((n, k) => n + Number(k.jumlah_lihat || 0), 0),
                        };
                    }).filter((j) => j.jumlah > 0);

                    const interaksi = [this.stats.unduhan, this.stats.lihatan];

                    GrafikAdmin.gambar('jadwalJenjang', document.getElementById('chartJadwalJenjang'), (t) => ({
                        type: 'bar',
                        data: {
                            labels: baris.map((j) => j.label),
                            datasets: [
                                {
                                    label: 'Diunduh',
                                    data: baris.map((j) => j.unduhan),
                                    backgroundColor: GrafikAdmin.warna('#12a67a', t.gelap),
                                    borderRadius: 5,
                                    maxBarThickness: 20,
                                },
                                {
                                    label: 'Dilihat',
                                    data: baris.map((j) => j.lihatan),
                                    backgroundColor: GrafikAdmin.warna('#2563eb', t.gelap),
                                    borderRadius: 5,
                                    maxBarThickness: 20,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            indexAxis: 'y',
                            plugins: {
                                legend: GrafikAdmin.legend(t, {
                                    labels: { boxWidth: 8, padding: 10, font: { size: 9 }, color: t.legend },
                                }),
                                tooltip: GrafikAdmin.tooltip(),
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

                    GrafikAdmin.gambar('jadwalInteraksi', document.getElementById('chartJadwalInteraksi'), (t) => ({
                        type: 'doughnut',
                        data: {
                            labels: ['Diunduh', 'Dilihat'],
                            datasets: [{
                                data: interaksi,
                                backgroundColor: [
                                    GrafikAdmin.warna('#12a67a', t.gelap),
                                    GrafikAdmin.warna('#2563eb', t.gelap),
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
                                        label: (ctx) => ctx.label + ': ' + new Intl.NumberFormat('id-ID').format(ctx.parsed) + ' kali',
                                    },
                                }),
                            },
                        },
                    }));
                },

                get adaFilter() {
                    const jenjangAwal = this.sumber.jenjangAdmin || '';
                    return this.filterJenjang !== jenjangAwal
                        || this.filterKelas !== ''
                        || this.filterTahun !== ''
                        || this.filterSemester !== ''
                        || this.cari.trim() !== '';
                },

                ubahFilter() {
                    this.page = 1;
                },

                resetFilter() {
                    if (!this.sumber.jenjangAdmin) {
                        this.filterJenjang = '';
                    }
                    this.filterKelas = '';
                    this.filterTahun = '';
                    this.filterSemester = '';
                    this.cari = '';
                    this.page = 1;
                },

                pilihJenjang(slug) {
                    if (this.sumber.jenjangAdmin) return;
                    this.filterJenjang = this.filterJenjang === slug ? '' : slug;
                    this.page = 1;
                },

                setSort(key) {
                    if (this.sortKey === key) {
                        this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
                    } else {
                        this.sortKey = key;
                        this.sortDir = ['judul', 'kelas', 'jenjang_label', 'tahun_ajaran'].includes(key) ? 'asc' : 'desc';
                    }
                    this.page = 1;
                },

                sortIcon(key) {
                    if (this.sortKey !== key) return 'fa-sort text-slate-300 dark:text-slate-600';
                    return this.sortDir === 'asc' ? 'fa-sort-up text-emerald-600' : 'fa-sort-down text-emerald-600';
                },

                // ---------- file & modal ----------
                pesanError(key) {
                    const e = this.errors ? this.errors[key] : null;
                    if (!e) return '';
                    return Array.isArray(e) ? (e[0] || '') : String(e);
                },

                formFile(kind) {
                    return kind === 'upload' ? this.formUpload : this.formGanti;
                },

                refFile(kind) {
                    return kind === 'upload' ? 'fileUpload' : 'fileGanti';
                },

                kosongkanFile(kind) {
                    const f = this.formFile(kind);
                    f.namaFile = '';
                    f.ukuranFile = 0;
                    const ref = this.refFile(kind);
                    if (this.$refs[ref]) this.$refs[ref].value = '';
                },

                setFile(kind, file) {
                    const f = this.formFile(kind);
                    f.errorFile = '';
                    if (!file) {
                        f.namaFile = '';
                        f.ukuranFile = 0;
                        return;
                    }

                    const nama = file.name || '';
                    const pdfOk = /\.pdf$/i.test(nama) || file.type === 'application/pdf';
                    if (!pdfOk) {
                        f.errorFile = 'Berkas harus berformat PDF (.pdf).';
                        this.kosongkanFile(kind);
                        return;
                    }

                    const batasByte = Number(this.sumber.batasKb || 10240) * 1024;
                    if (Number(file.size || 0) > batasByte) {
                        f.errorFile = 'Ukuran PDF maksimal ' + (this.sumber.batasLabel || '10 MB') + '.';
                        this.kosongkanFile(kind);
                        return;
                    }

                    f.namaFile = nama || 'jadwal.pdf';
                    f.ukuranFile = Number(file.size || 0);
                },

                pilihFile(kind, event) {
                    const file = event.target.files && event.target.files[0] ? event.target.files[0] : null;
                    this.setFile(kind, file);
                },

                seretFile(kind, event) {
                    const f = this.formFile(kind);
                    f.dragOver = false;
                    const file = event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files[0]
                        ? event.dataTransfer.files[0]
                        : null;
                    if (!file) return;

                    this.setFile(kind, file);
                    if (f.errorFile) return;

                    try {
                        const dt = new DataTransfer();
                        dt.items.add(file);
                        const ref = this.refFile(kind);
                        if (this.$refs[ref]) this.$refs[ref].files = dt.files;
                    } catch (e) {
                        f.errorFile = 'Silakan pilih berkas melalui tombol pemilih berkas.';
                        this.kosongkanFile(kind);
                    }
                },

                bukaUpload() {
                    if (!this.sumber.bolehUbah) return;
                    this.errors = {};
                    this.menyimpan = false;
                    this.resetFormUpload();
                    this.modalUpload = true;
                    this.$nextTick(() => {
                        if (this.$refs.inputKelasUpload) this.$refs.inputKelasUpload.focus();
                    });
                },

                tutupUpload() {
                    if (!this.menyimpan) this.modalUpload = false;
                },

                submitUpload(event) {
                    if (this.menyimpan) {
                        event.preventDefault();
                        return;
                    }
                    this.errors = {};

                    const galat = {};
                    if (!this.formUpload.jenjang) galat.jenjang = ['Jenjang wajib dipilih.'];
                    if (!String(this.formUpload.kelas || '').trim()) galat.kelas = ['Kelas wajib diisi.'];
                    if (!this.formUpload.tahun_ajaran) galat.tahun_ajaran = ['Tahun ajaran wajib dipilih.'];
                    if (!this.formUpload.semester) galat.semester = ['Semester wajib dipilih.'];

                    if (Object.keys(galat).length > 0) {
                        event.preventDefault();
                        this.errors = galat;
                        return;
                    }

                    if (this.formUpload.errorFile) {
                        event.preventDefault();
                        return;
                    }

                    if (!this.$refs.fileUpload || !this.$refs.fileUpload.files || this.$refs.fileUpload.files.length === 0) {
                        event.preventDefault();
                        this.formUpload.errorFile = 'Pilih berkas PDF jadwal kelas terlebih dahulu.';
                        return;
                    }

                    this.menyimpan = true;
                },

                bukaGanti(item, judulAwal = null) {
                    if (!this.sumber.bolehUbah) return;
                    this.errors = {};
                    this.menyimpan = false;
                    this.itemGanti = item;
                    this.formGanti = {
                        judul: judulAwal !== null ? judulAwal : (item.judul || ''),
                        namaFile: '',
                        ukuranFile: 0,
                        dragOver: false,
                        errorFile: ''
                    };
                    if (this.$refs.fileGanti) {
                        this.$refs.fileGanti.value = '';
                    }
                    this.modalGanti = true;
                },

                tutupGanti() {
                    if (!this.menyimpan) this.modalGanti = false;
                },

                submitGanti(event) {
                    if (this.menyimpan) {
                        event.preventDefault();
                        return;
                    }
                    this.errors = {};

                    if (this.formGanti.errorFile) {
                        event.preventDefault();
                        return;
                    }

                    if (!this.$refs.fileGanti || !this.$refs.fileGanti.files || this.$refs.fileGanti.files.length === 0) {
                        event.preventDefault();
                        this.formGanti.errorFile = 'Pilih berkas PDF pengganti terlebih dahulu.';
                        return;
                    }

                    this.menyimpan = true;
                },

                bukaHapus(item) {
                    if (!this.sumber.bolehUbah) return;
                    this.itemHapus = item;
                    this.menghapus = false;
                    this.modalHapus = true;
                },

                tutupHapus() {
                    if (!this.menghapus) this.modalHapus = false;
                },

                submitHapus() {
                    this.menghapus = true;
                },

                // ---------- tampilan ----------
                formatUkuran(bytes) {
                    const n = Number(bytes || 0);
                    if (n <= 0) return '0 KB';
                    if (n >= 1048576) {
                        return String(Math.round((n / 1048576) * 10) / 10).replace('.', ',') + ' MB';
                    }
                    if (n >= 1024) {
                        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.round(n / 1024)) + ' KB';
                    }
                    return new Intl.NumberFormat('id-ID').format(n) + ' B';
                },

                formatAngka(n) {
                    return new Intl.NumberFormat('id-ID').format(Number(n || 0));
                }
            };
        }
    </script>

    <div class="space-y-6 pb-8" x-data="jadwalKelasPage(window.jadwalKelasPageData)" x-init="mulai()">

        {{-- FLASH & VALIDASI --}}
        @if (session('success'))
            <div role="status" class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mt-0.5 shrink-0 text-emerald-600 dark:text-emerald-400"></i>
                <span class="flex-1">{{ session('success') }}</span>
            </div>
        @endif
        @if (session('warning'))
            <div role="status" class="flex items-start gap-2.5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-xs font-bold text-amber-800 shadow-sm dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                <i class="fa-solid fa-triangle-exclamation mt-0.5 shrink-0"></i>
                <span class="flex-1">{{ session('warning') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div role="alert" class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
                <span class="flex-1">{{ session('error') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="font-black">Periksa kembali isian Anda.</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 font-medium">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-10 bottom-4 text-[150px] leading-none text-white/5">
                <i class="fa-solid fa-calendar-days"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-calendar-days"></i>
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
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Jadwal Kelas</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Arsip jadwal pelajaran per jenjang dan kelas dalam format PDF. Pantau aktivitas unduhan
                            dan lihatan arsip pada setiap jenjang.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-file-pdf"></i> {{ count($jadwalData) }} jadwal
                    </span>
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-layer-group"></i> {{ count($daftarJenjang) }} jenjang
                    </span>
                    @if ($bolehUbah)
                        <button type="button" @click="bukaUpload()"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                            <i class="fa-solid fa-cloud-arrow-up"></i> Unggah Jadwal
                        </button>
                    @else
                        <span
                            class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-[11px] font-bold text-white/90 backdrop-blur">
                            <i class="fa-solid fa-lock text-[11px]"></i> Hanya Lihat
                        </span>
                    @endif
                </div>
            </div>
        </section>

        {{-- SKELETON --}}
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
            <div class="h-20 animate-pulse rounded-2xl border border-slate-200/80 bg-white dark:border-slate-800 dark:bg-slate-900"></div>
            <div class="h-72 animate-pulse rounded-2xl border border-slate-200/80 bg-white dark:border-slate-800 dark:bg-slate-900"></div>
        </div>

        {{-- GALAT MUAT --}}
        <div x-show="!memuat && galatMuat" x-cloak role="alert"
            class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
            <i class="fa-solid fa-triangle-exclamation mt-0.5 text-sm"></i>
            <div>
                <p class="font-black">Gagal memuat data jadwal kelas</p>
                <p class="mt-0.5 font-medium" x-text="galatMuat"></p>
            </div>
        </div>

        {{-- KONTEN UTAMA --}}
        <div x-show="!memuat && !galatMuat" x-cloak class="space-y-6">

            {{-- GRAFIK RINGKASAN (KOTAK HIJAU) --}}
            <section aria-label="Grafik jadwal kelas" class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="overflow-hidden rounded-2xl border border-emerald-200/80 bg-emerald-50/70 shadow-sm dark:border-emerald-500/25 dark:bg-emerald-500/10">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-100 px-5 py-4 dark:border-emerald-500/20">
                        <div>
                            <h3 class="text-sm font-black text-emerald-950 dark:text-emerald-50">Aktivitas per Jenjang</h3>
                            <p class="mt-0.5 text-[11px] text-emerald-700/70 dark:text-emerald-200/70">Jumlah unduhan dan lihatan arsip jadwal pada filter aktif.</p>
                        </div>
                        <span class="rounded-full bg-emerald-600 px-2.5 py-1 text-[10px] font-black text-white shadow-sm dark:bg-emerald-500 dark:text-emerald-950"
                            x-text="formatAngka(stats.total) + ' jadwal'"></span>
                    </div>
                    <div class="p-4 sm:p-5">
                        <div x-show="tersaring.length > 0" class="h-72 w-full">
                            <canvas id="chartJadwalJenjang"></canvas>
                        </div>
                        <div x-show="tersaring.length === 0" x-cloak
                            class="grid h-72 place-items-center rounded-2xl border border-dashed border-emerald-300/70 bg-white/60 text-center text-xs font-semibold text-emerald-700/70 dark:border-emerald-500/30 dark:bg-slate-900/40 dark:text-emerald-200/70">
                            Belum ada jadwal untuk filter ini.
                        </div>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-emerald-200/80 bg-emerald-50/70 shadow-sm dark:border-emerald-500/25 dark:bg-emerald-500/10">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-100 px-5 py-4 dark:border-emerald-500/20">
                        <div>
                            <h3 class="text-sm font-black text-emerald-950 dark:text-emerald-50">Interaksi Berkas</h3>
                            <p class="mt-0.5 text-[11px] text-emerald-700/70 dark:text-emerald-200/70">Perbandingan total unduhan dan lihatan pada jadwal terfilter.</p>
                        </div>
                        <span class="rounded-full bg-emerald-600 px-2.5 py-1 text-[10px] font-black text-white shadow-sm dark:bg-emerald-500 dark:text-emerald-950"
                            x-text="formatAngka(stats.unduhan + stats.lihatan) + ' interaksi'"></span>
                    </div>
                    <div class="p-4 sm:p-5">
                        <div x-show="stats.unduhan + stats.lihatan > 0" class="h-72 w-full">
                            <canvas id="chartJadwalInteraksi"></canvas>
                        </div>
                        <div x-show="stats.unduhan + stats.lihatan === 0" x-cloak
                            class="grid h-72 place-items-center rounded-2xl border border-dashed border-emerald-300/70 bg-white/60 text-center text-xs font-semibold text-emerald-700/70 dark:border-emerald-500/30 dark:bg-slate-900/40 dark:text-emerald-200/70">
                            Belum ada interaksi lihat atau unduh pada filter ini.
                        </div>
                    </div>
                </div>
            </section>

            {{-- STATISTIK --}}
            <section aria-label="Statistik jadwal kelas" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-calendar-days text-sm"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total Jadwal</p>
                        <p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white" x-text="formatAngka(stats.total)"></p>
                    </div>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400">
                        <i class="fa-solid fa-chalkboard-user text-sm"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Kelas Terjadwal</p>
                        <p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white" x-text="formatAngka(stats.kelas)"></p>
                    </div>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <i class="fa-solid fa-download text-sm"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total Unduhan</p>
                        <p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white" x-text="formatAngka(stats.unduhan)"></p>
                        <p class="mt-0.5 text-[10px] font-semibold text-slate-400" x-text="formatAngka(stats.lihatan) + ' kali dilihat'"></p>
                    </div>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400">
                        <i class="fa-solid fa-file-pdf text-sm"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total Ukuran Berkas</p>
                        <p class="mt-0.5 text-2xl font-black leading-none text-slate-900 dark:text-white" x-text="stats.ukuran"></p>
                    </div>
                </div>
            </section>

            {{-- FILTER --}}
            <section class="{{ $cardCls }} p-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                    <div class="lg:col-span-2">
                        <label for="filter-jenjang-jadwal" class="sr-only">Filter jenjang</label>
                        <div class="relative">
                            <i class="fa-solid fa-layer-group pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                            <select id="filter-jenjang-jadwal" x-model="filterJenjang" @change="ubahFilter()"
                                @disabled($jenjangAdmin)
                                class="h-11 w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white pl-9 pr-9 text-xs font-bold text-slate-700 shadow-sm transition hover:border-emerald-300 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 disabled:cursor-not-allowed disabled:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:disabled:bg-slate-800">
                                @unless ($jenjangAdmin)
                                    <option value="">Semua Jenjang</option>
                                @endunless
                                @foreach ($daftarJenjang as $j)
                                    <option value="{{ $j['slug'] }}">{{ $j['kode'] }}</option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-400"></i>
                        </div>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="filter-kelas-jadwal" class="sr-only">Filter kelas</label>
                        <div class="relative">
                            <i class="fa-solid fa-chalkboard pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                            <select id="filter-kelas-jadwal" x-model="filterKelas" @change="ubahFilter()"
                                class="h-11 w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white pl-9 pr-9 text-xs font-bold text-slate-700 shadow-sm transition hover:border-emerald-300 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                <option value="">Semua Kelas</option>
                                <template x-for="nama in kelasFilterOptions" :key="nama">
                                    <option :value="nama" x-text="nama"></option>
                                </template>
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-400"></i>
                        </div>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="filter-tahun-jadwal" class="sr-only">Filter tahun ajaran</label>
                        <div class="relative">
                            <i class="fa-regular fa-calendar pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                            <select id="filter-tahun-jadwal" x-model="filterTahun" @change="ubahFilter()"
                                class="h-11 w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white pl-9 pr-9 text-xs font-bold text-slate-700 shadow-sm transition hover:border-emerald-300 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                <option value="">Semua Tahun</option>
                                @foreach ($tahunPilihan as $tahun)
                                    <option value="{{ $tahun }}">TA {{ $tahun }}</option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-400"></i>
                        </div>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="filter-semester-jadwal" class="sr-only">Filter semester</label>
                        <div class="relative">
                            <i class="fa-solid fa-clock-rotate-left pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                            <select id="filter-semester-jadwal" x-model="filterSemester" @change="ubahFilter()"
                                class="h-11 w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white pl-9 pr-9 text-xs font-bold text-slate-700 shadow-sm transition hover:border-emerald-300 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                <option value="">Semua Semester</option>
                                @foreach ($semesterOptions as $nilai => $label)
                                    <option value="{{ $nilai }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-400"></i>
                        </div>
                    </div>

                    <div class="lg:col-span-3">
                        <label for="cari-jadwal" class="sr-only">Cari jadwal kelas</label>
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                            <input id="cari-jadwal" type="search" x-model="cari" @input="ubahFilter()"
                                placeholder="Cari jadwal, kelas, berkas..." autocomplete="off"
                                class="h-11 w-full rounded-xl border border-slate-200 bg-white pl-9 pr-3 text-xs font-semibold text-slate-700 shadow-sm transition placeholder:text-slate-400 hover:border-emerald-300 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                        </div>
                    </div>

                    <div class="lg:col-span-1">
                        <button type="button" @click="resetFilter()" title="Reset filter"
                            class="relative inline-flex h-11 w-full items-center justify-center gap-1.5 rounded-xl border px-2.5 text-[11px] font-black transition focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/20"
                            :class="adaFilter ? 'border-emerald-300 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-500/40 dark:bg-emerald-500/10 dark:text-emerald-300' : 'border-slate-200 bg-white text-slate-500 hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300'">
                            <i class="fa-solid fa-rotate-left text-[10px]"></i>
                            <span class="hidden xl:inline">Reset</span>
                            <span x-show="adaFilter" x-cloak class="absolute right-2 top-2 h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        </button>
                    </div>
                </div>
            </section>

            {{-- RINGKASAN JENJANG --}}
            <section aria-label="Ringkasan per jenjang">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Ringkasan Jenjang</h2>
                    <span class="text-[10px] font-bold text-slate-400">Geser untuk melihat jenjang lain</span>
                </div>

                <div x-show="jenjangList.length === 0" x-cloak
                    class="mt-2 rounded-2xl border border-dashed border-slate-300 bg-white p-5 text-center text-xs font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                    Belum ada jenjang yang dapat diakses untuk akun ini.
                </div>

                <div x-show="jenjangList.length > 0" class="custom-scrollbar mt-2 flex snap-x gap-3 overflow-x-auto pb-2">
                    <template x-for="j in ringkasanJenjang" :key="j.slug">
                        <button type="button" @click="pilihJenjang(j.slug)" :aria-pressed="j.terpilih"
                            class="group relative min-w-[15.5rem] flex-1 snap-start rounded-2xl border p-4 text-left shadow-sm transition focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/20"
                            :class="[j.terpilih ? 'border-emerald-500 bg-emerald-50 dark:border-emerald-400/70 dark:bg-emerald-500/10' : 'border-slate-200/80 bg-white hover:border-emerald-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-500/40', sumber.jenjangAdmin ? 'cursor-default' : 'hover:-translate-y-0.5 hover:shadow-md']">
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
                                        <span x-text="formatAngka(j.jumlah)"></span> jadwal
                                    </p>
                                    <p class="mt-0.5 text-[10px] font-semibold text-slate-400 dark:text-slate-500">
                                        <span x-text="formatAngka(j.jumlahKelas)"></span> kelas &middot;
                                        <span x-text="formatAngka(j.unduhan) + ' unduhan'"></span>
                                    </p>
                                </div>
                                <i x-show="!sumber.jenjangAdmin" class="fa-solid fa-chevron-right text-[10px] text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-emerald-500 dark:text-slate-600"></i>
                            </div>
                        </button>
                    </template>
                </div>
            </section>

            {{-- DAFTAR JADWAL --}}
            <section class="{{ $cardCls }} overflow-hidden" aria-label="Daftar jadwal kelas">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-4 dark:border-slate-800 sm:px-5">
                    <div class="min-w-0">
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Daftar Jadwal Kelas</h2>
                        <p class="mt-0.5 text-[11px] font-semibold text-slate-400 dark:text-slate-500">
                            Menampilkan <span class="text-slate-700 dark:text-slate-200" x-text="dari"></span>&ndash;<span class="text-slate-700 dark:text-slate-200" x-text="sampai"></span>
                            dari <span class="text-slate-700 dark:text-slate-200" x-text="formatAngka(tersaring.length)"></span> jadwal
                        </p>
                    </div>
                    <button type="button" x-show="adaFilter" x-cloak @click="resetFilter()"
                        class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-[10px] font-black text-emerald-700 transition hover:bg-emerald-50 dark:text-emerald-300 dark:hover:bg-emerald-500/10">
                        <i class="fa-solid fa-xmark text-[9px]"></i> Hapus semua filter
                    </button>
                </div>

                {{-- TABEL DESKTOP --}}
                <div x-show="tersaring.length > 0" class="hidden overflow-x-auto lg:block">
                    <table class="min-w-full divide-y divide-slate-100 text-left dark:divide-slate-800">
                        <thead class="bg-slate-50/80 dark:bg-slate-950/40">
                            <tr class="text-[10px] font-black uppercase tracking-wider text-slate-400">
                                <th scope="col" class="whitespace-nowrap px-4 py-3">
                                    <button type="button" @click="setSort('jenjang_label')" class="inline-flex items-center gap-1.5 uppercase tracking-wider text-slate-400 transition hover:text-emerald-600">
                                        Jenjang <i class="fa-solid" :class="sortIcon('jenjang_label')"></i>
                                    </button>
                                </th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">
                                    <button type="button" @click="setSort('kelas')" class="inline-flex items-center gap-1.5 uppercase tracking-wider text-slate-400 transition hover:text-emerald-600">
                                        Kelas <i class="fa-solid" :class="sortIcon('kelas')"></i>
                                    </button>
                                </th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">
                                    <button type="button" @click="setSort('judul')" class="inline-flex items-center gap-1.5 uppercase tracking-wider text-slate-400 transition hover:text-emerald-600">
                                        Jadwal &amp; Berkas <i class="fa-solid" :class="sortIcon('judul')"></i>
                                    </button>
                                </th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">
                                    <button type="button" @click="setSort('tahun_ajaran')" class="inline-flex items-center gap-1.5 uppercase tracking-wider text-slate-400 transition hover:text-emerald-600">
                                        Periode <i class="fa-solid" :class="sortIcon('tahun_ajaran')"></i>
                                    </button>
                                </th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">
                                    <button type="button" @click="setSort('jumlah_unduh')" class="inline-flex items-center gap-1.5 uppercase tracking-wider text-slate-400 transition hover:text-emerald-600">
                                        Statistik <i class="fa-solid" :class="sortIcon('jumlah_unduh')"></i>
                                    </button>
                                </th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">
                                    <button type="button" @click="setSort('diperbarui_ts')" class="inline-flex items-center gap-1.5 uppercase tracking-wider text-slate-400 transition hover:text-emerald-600">
                                        Diperbarui <i class="fa-solid" :class="sortIcon('diperbarui_ts')"></i>
                                    </button>
                                </th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <template x-for="j in tampil" :key="j.id">
                                <tr class="group transition hover:bg-emerald-50/40 dark:hover:bg-emerald-500/5">
                                    <td class="whitespace-nowrap px-4 py-3.5 align-top">
                                        <span class="inline-flex items-center gap-2 rounded-xl px-2.5 py-1.5 text-[10px] font-black"
                                            :style="'background-color:' + j.jenjang_warna + '1a; color:' + j.jenjang_warna">
                                            <i class="fa-solid" :class="j.jenjang_ikon"></i>
                                            <span x-text="j.jenjang_kode"></span>
                                        </span>
                                    </td>
                                    <td class="align-top px-4 py-3.5">
                                        <p class="text-sm font-black leading-tight text-slate-900 dark:text-white" x-text="j.kelas"></p>
                                        <p class="mt-0.5 max-w-[9rem] truncate text-[10px] font-semibold text-slate-400" x-text="j.jenjang_label"></p>
                                    </td>
                                    <td class="align-top px-4 py-3.5">
                                        <p class="max-w-[16rem] text-[11px] font-black leading-snug text-slate-700 dark:text-slate-200" x-text="j.judul"></p>
                                        <p class="mt-1 flex max-w-[16rem] items-center gap-1.5 text-[10px] font-semibold text-slate-400">
                                            <i class="fa-solid fa-file-pdf shrink-0 text-rose-400"></i>
                                            <span class="truncate" x-text="j.file_name"></span>
                                            <span class="shrink-0 text-slate-300 dark:text-slate-600">&middot;</span>
                                            <span class="shrink-0" x-text="j.file_size_label"></span>
                                        </p>
                                    </td>
                                    <td class="whitespace-nowrap align-top px-4 py-3.5">
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300" x-text="j.semester_label"></span>
                                        <p class="mt-1 text-[10px] font-bold text-slate-500 dark:text-slate-400" x-text="'TA ' + j.tahun_ajaran"></p>
                                    </td>
                                    <td class="whitespace-nowrap align-top px-4 py-3.5">
                                        <p class="flex items-center gap-1.5 text-[11px] font-black text-slate-700 dark:text-slate-200">
                                            <i class="fa-solid fa-download text-[10px] text-amber-500"></i>
                                            <span x-text="formatAngka(j.jumlah_unduh)"></span>
                                            <span class="text-[10px] font-semibold text-slate-400">unduh</span>
                                        </p>
                                        <p class="mt-1 flex items-center gap-1.5 text-[10px] font-bold text-slate-400">
                                            <i class="fa-regular fa-eye text-[10px] text-sky-500"></i>
                                            <span x-text="formatAngka(j.jumlah_lihat) + ' lihat'"></span>
                                        </p>
                                    </td>
                                    <td class="align-top px-4 py-3.5">
                                        <p class="whitespace-nowrap text-[11px] font-bold text-slate-600 dark:text-slate-300" x-text="j.diperbarui_label"></p>
                                        <p class="mt-0.5 max-w-[9.5rem] truncate text-[10px] font-semibold text-slate-400" x-text="'oleh ' + j.pengubah_nama"></p>
                                    </td>
                                    <td class="align-top px-4 py-3.5">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            <a :href="j.lihat_url" target="_blank" rel="noopener"
                                                class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 text-[10px] font-black text-slate-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300"
                                                title="Lihat PDF di tab baru">
                                                <i class="fa-regular fa-eye"></i> Lihat
                                            </a>
                                            <a :href="j.unduh_url"
                                                class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-emerald-600 px-2.5 text-[10px] font-black text-white transition hover:bg-emerald-700"
                                                title="Unduh berkas PDF">
                                                <i class="fa-solid fa-download"></i> Unduh
                                            </a>
                                            @if ($bolehUbah)
                                                <button type="button" @click="bukaGanti(j)"
                                                    class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-2.5 text-[10px] font-black text-amber-700 transition hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20"
                                                    title="Ganti berkas PDF">
                                                    <i class="fa-solid fa-rotate"></i> Ganti
                                                </button>
                                                <button type="button" @click="bukaHapus(j)"
                                                    class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 text-[10px] font-black text-rose-600 transition hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20"
                                                    title="Hapus jadwal">
                                                    <i class="fa-regular fa-trash-can"></i> Hapus
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- KARTU MOBILE / TABLET --}}
                <div x-show="tersaring.length > 0" class="divide-y divide-slate-100 dark:divide-slate-800 lg:hidden">
                    <template x-for="j in tampil" :key="j.id">
                        <article class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-[10px] font-black"
                                            :style="'background-color:' + j.jenjang_warna + '1a; color:' + j.jenjang_warna">
                                            <i class="fa-solid" :class="j.jenjang_ikon"></i>
                                            <span x-text="j.jenjang_kode"></span>
                                        </span>
                                        <span class="text-base font-black leading-none text-emerald-700 dark:text-emerald-400" x-text="j.kelas"></span>
                                    </div>
                                    <p class="mt-1.5 text-[11px] font-black leading-snug text-slate-700 dark:text-slate-200" x-text="j.judul"></p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300" x-text="j.semester_label"></span>
                                    <p class="mt-1 text-[10px] font-bold text-slate-400" x-text="j.tahun_ajaran"></p>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2 text-[10px] font-semibold text-slate-500 dark:border-slate-800 dark:bg-slate-950/40 dark:text-slate-400">
                                <span class="flex min-w-0 items-center gap-1.5">
                                    <i class="fa-solid fa-file-pdf shrink-0 text-rose-400"></i>
                                    <span class="truncate" x-text="j.file_name"></span>
                                    <span class="shrink-0 text-slate-300 dark:text-slate-600">&middot;</span>
                                    <span class="shrink-0" x-text="j.file_size_label"></span>
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-[10px]">
                                <div class="rounded-xl border border-slate-100 px-3 py-2 dark:border-slate-800">
                                    <p class="font-black uppercase tracking-wider text-slate-400">Statistik</p>
                                    <p class="mt-1 flex items-center gap-1.5 font-bold text-slate-600 dark:text-slate-300">
                                        <i class="fa-solid fa-download text-amber-500"></i>
                                        <span x-text="formatAngka(j.jumlah_unduh) + ' unduh'"></span>
                                        <span class="text-slate-300 dark:text-slate-600">&middot;</span>
                                        <i class="fa-regular fa-eye text-sky-500"></i>
                                        <span x-text="formatAngka(j.jumlah_lihat)"></span>
                                    </p>
                                </div>
                                <div class="rounded-xl border border-slate-100 px-3 py-2 dark:border-slate-800">
                                    <p class="font-black uppercase tracking-wider text-slate-400">Diperbarui</p>
                                    <p class="mt-1 truncate font-bold text-slate-600 dark:text-slate-300" x-text="j.diperbarui_label"></p>
                                    <p class="mt-0.5 truncate text-slate-400" x-text="'oleh ' + j.pengubah_nama"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <a :href="j.lihat_url" target="_blank" rel="noopener"
                                    class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-[11px] font-black text-slate-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                    <i class="fa-regular fa-eye"></i> Lihat
                                </a>
                                <a :href="j.unduh_url"
                                    class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-3 text-[11px] font-black text-white transition hover:bg-emerald-700">
                                    <i class="fa-solid fa-download"></i> Unduh
                                </a>
                                @if ($bolehUbah)
                                    <button type="button" @click="bukaGanti(j)"
                                        class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 text-[11px] font-black text-amber-700 transition hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                                        <i class="fa-solid fa-rotate"></i> Ganti
                                    </button>
                                    <button type="button" @click="bukaHapus(j)"
                                        class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3 text-[11px] font-black text-rose-600 transition hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                                        <i class="fa-regular fa-trash-can"></i> Hapus
                                    </button>
                                @endif
                            </div>
                        </article>
                    </template>
                </div>

                {{-- KOSONG --}}
                <div x-show="tersaring.length === 0" x-cloak class="px-5 py-14 text-center">
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                        <i class="fa-solid fa-file-pdf text-xl"></i>
                    </span>
                    <template x-if="semua.length === 0">
                        <div>
                            <h3 class="mt-3 text-sm font-black text-slate-800 dark:text-slate-100">Belum ada jadwal kelas</h3>
                            <p class="mx-auto mt-1 max-w-md text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                Unggah berkas PDF jadwal pelajaran pertama untuk setiap jenjang dan kelas. Jadwal dapat dilihat dan diunduh sesuai hak akses.
                            </p>
                            @if ($bolehUbah)
                                <button type="button" @click="bukaUpload()"
                                    class="mt-4 inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 text-xs font-black text-white shadow-sm transition hover:bg-emerald-700">
                                    <i class="fa-solid fa-cloud-arrow-up"></i> Unggah Jadwal
                                </button>
                            @endif
                        </div>
                    </template>
                    <template x-if="semua.length > 0">
                        <div>
                            <h3 class="mt-3 text-sm font-black text-slate-800 dark:text-slate-100">Jadwal tidak ditemukan</h3>
                            <p class="mx-auto mt-1 max-w-md text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                Tidak ada jadwal yang sesuai dengan filter saat ini. Coba ubah kata kunci atau reset filter.
                            </p>
                            <button type="button" @click="resetFilter()"
                                class="mt-4 inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-black text-slate-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                <i class="fa-solid fa-rotate-left text-[11px]"></i> Reset Filter
                            </button>
                        </div>
                    </template>
                </div>

                {{-- PAGINATION --}}
                <div x-show="tersaring.length > 0"
                    class="flex flex-col gap-3 border-t border-slate-100 px-4 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                    <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500">
                        Menampilkan <span class="text-slate-700 dark:text-slate-200" x-text="dari"></span>&ndash;<span class="text-slate-700 dark:text-slate-200" x-text="sampai"></span>
                        dari <span class="text-slate-700 dark:text-slate-200" x-text="formatAngka(tersaring.length)"></span> jadwal
                    </p>
                    <nav aria-label="Navigasi halaman jadwal" class="flex items-center justify-center gap-1.5">
                        <button type="button" @click="page = Math.max(1, halamanAktif - 1)" :disabled="halamanAktif <= 1"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-[11px] font-black text-slate-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            <i class="fa-solid fa-chevron-left text-[9px]"></i>
                        </button>
                        <template x-for="n in halamanList" :key="n">
                            <button type="button" @click="page = n" x-text="n"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border text-[11px] font-black transition"
                                :class="n === halamanAktif ? 'border-emerald-600 bg-emerald-600 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300'"></button>
                        </template>
                        <button type="button" @click="page = Math.min(totalHalaman, halamanAktif + 1)" :disabled="halamanAktif >= totalHalaman"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-[11px] font-black text-slate-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            <i class="fa-solid fa-chevron-right text-[9px]"></i>
                        </button>
                    </nav>
                </div>
            </section>

        </div>

        {{-- MODAL UNGGAH JADWAL --}}
        <div x-show="modalUpload" x-cloak
            class="fixed inset-0 z-[80] flex items-stretch justify-center bg-slate-950/70 backdrop-blur-sm sm:items-center sm:p-4"
            @keydown.escape.window="tutupUpload()" @click.self="tutupUpload()"
            role="dialog" aria-modal="true" aria-labelledby="judul-modal-upload-jadwal">

            <div x-show="modalUpload"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-3 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-3 sm:scale-95"
                class="relative flex h-full w-full flex-col overflow-hidden bg-white shadow-2xl dark:bg-slate-900 sm:h-auto sm:max-h-[92vh] sm:max-w-xl sm:rounded-3xl sm:border sm:border-slate-200 sm:dark:border-slate-800">

                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[10px] font-black uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">Sistem Akademik</p>
                            <h3 id="judul-modal-upload-jadwal" class="mt-0.5 text-base font-black text-slate-900 dark:text-white">Unggah Jadwal Kelas</h3>
                            <p class="mt-0.5 text-[11px] font-medium text-slate-400 dark:text-slate-500">Satu jadwal PDF untuk satu kelas dan satu periode.</p>
                        </div>
                    </div>
                    <button type="button" @click="tutupUpload()" aria-label="Tutup modal"
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.akademik.jadwal-kelas.store') }}"
                    enctype="multipart/form-data" @submit="submitUpload($event)"
                    class="flex min-h-0 flex-1 flex-col">
                    @csrf
                    <input type="hidden" name="_form" value="jadwal-upload">
                    <input type="hidden" name="filter_jenjang" :value="filterJenjang">
                    <input type="hidden" name="filter_kelas" :value="filterKelas">
                    <input type="hidden" name="filter_tahun" :value="filterTahun">
                    <input type="hidden" name="filter_semester" :value="filterSemester">
                    <input type="hidden" name="filter_q" :value="cari">

                    <div class="custom-scrollbar min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
                        <div x-show="Object.keys(errors).length > 0" x-cloak role="alert"
                            class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-[11px] font-bold text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                            <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                            <span>Periksa kembali isian jadwal kelas.</span>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="upload-jenjang" class="{{ $labelCls }}">Jenjang <span class="text-rose-500">*</span></label>
                                @if ($jenjangAdmin)
                                    <input type="hidden" name="jenjang" :value="formUpload.jenjang">
                                    <div class="flex h-[42px] items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 text-xs font-black text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                        <i class="fa-solid fa-lock text-[10px]"></i>
                                        {{ \App\Support\Jenjang::label($jenjangAdmin) }}
                                    </div>
                                @else
                                    <select id="upload-jenjang" name="jenjang" x-model.fill="formUpload.jenjang" class="{{ $inputCls }} cursor-pointer">
                                        <option value="">&mdash; Pilih jenjang &mdash;</option>
                                        @foreach ($daftarJenjang as $j)
                                            <option value="{{ $j['slug'] }}">{{ $j['kode'] }} &mdash; {{ $j['nama'] }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                <p x-show="pesanError('jenjang')" x-text="pesanError('jenjang')" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-400"></p>
                            </div>

                            <div>
                                <label for="upload-kelas" class="{{ $labelCls }}">Kelas <span class="text-rose-500">*</span></label>
                                <input id="upload-kelas" x-ref="inputKelasUpload" type="text" name="kelas"
                                    x-model.fill="formUpload.kelas" list="daftar-kelas-jadwal" maxlength="120"
                                    autocomplete="off" placeholder="Contoh: 7A" class="{{ $inputCls }}">
                                <datalist id="daftar-kelas-jadwal">
                                    <template x-for="nama in kelasFormUploadOptions" :key="nama">
                                        <option :value="nama"></option>
                                    </template>
                                </datalist>
                                <p x-show="kelasFormUploadOptions.length > 0" class="mt-1 text-[10px] font-medium text-slate-400 dark:text-slate-500">Pilih dari daftar atau ketik nama kelas.</p>
                                <p x-show="pesanError('kelas')" x-text="pesanError('kelas')" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-400"></p>
                            </div>

                            <div>
                                <label for="upload-tahun" class="{{ $labelCls }}">Tahun Ajaran <span class="text-rose-500">*</span></label>
                                <select id="upload-tahun" name="tahun_ajaran" x-model.fill="formUpload.tahun_ajaran" class="{{ $inputCls }} cursor-pointer">
                                    @foreach ($tahunPilihan as $tahun)
                                        <option value="{{ $tahun }}">TA {{ $tahun }}</option>
                                    @endforeach
                                </select>
                                <p x-show="pesanError('tahun_ajaran')" x-text="pesanError('tahun_ajaran')" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-400"></p>
                            </div>

                            <div>
                                <label for="upload-semester" class="{{ $labelCls }}">Semester <span class="text-rose-500">*</span></label>
                                <select id="upload-semester" name="semester" x-model.fill="formUpload.semester" class="{{ $inputCls }} cursor-pointer">
                                    @foreach ($semesterOptions as $nilai => $label)
                                        <option value="{{ $nilai }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <p x-show="pesanError('semester')" x-text="pesanError('semester')" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-400"></p>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="upload-judul" class="{{ $labelCls }}">Judul Jadwal <span class="font-medium text-slate-400">(opsional)</span></label>
                                <input id="upload-judul" type="text" name="judul" x-model.fill="formUpload.judul"
                                    maxlength="180" placeholder="Otomatis jika dikosongkan" class="{{ $inputCls }}">
                                <p class="mt-1 text-[10px] font-medium text-slate-400 dark:text-slate-500">Contoh: Jadwal Pelajaran 7A Ganjil 2026/2027.</p>
                                <p x-show="pesanError('judul')" x-text="pesanError('judul')" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-400"></p>
                            </div>

                            <div class="sm:col-span-2">
                                <label class="{{ $labelCls }}">Berkas PDF <span class="text-rose-500">*</span></label>
                                <input type="file" name="file" x-ref="fileUpload" accept="application/pdf,.pdf" class="hidden"
                                    @change="pilihFile('upload', $event)">
                                <div class="relative rounded-2xl border-2 border-dashed p-4 text-center transition"
                                    :class="[formUpload.dragOver ? 'border-emerald-500 bg-emerald-50/70 dark:border-emerald-400 dark:bg-emerald-500/10' : 'border-slate-300 bg-slate-50/60 hover:border-emerald-400 dark:border-slate-700 dark:bg-slate-950/40', formUpload.namaFile ? 'cursor-default' : 'cursor-pointer']"
                                    @dragover.prevent="formUpload.dragOver = true"
                                    @dragleave.prevent="formUpload.dragOver = false"
                                    @drop.prevent="seretFile('upload', $event)"
                                    @click="if (!formUpload.namaFile) $refs.fileUpload.click()">
                                    <template x-if="!formUpload.namaFile">
                                        <div class="pointer-events-none flex flex-col items-center gap-1.5">
                                            <span class="grid h-10 w-10 place-items-center rounded-xl bg-rose-50 text-rose-500 dark:bg-rose-500/10 dark:text-rose-400">
                                                <i class="fa-solid fa-file-pdf text-sm"></i>
                                            </span>
                                            <p class="text-[11px] font-black text-slate-700 dark:text-slate-200">Tarik PDF ke sini atau <span class="text-emerald-600 dark:text-emerald-400">pilih berkas</span></p>
                                            <p class="text-[10px] font-semibold text-slate-400">Hanya PDF, maksimal <span x-text="sumber.batasLabel"></span></p>
                                        </div>
                                    </template>
                                    <template x-if="formUpload.namaFile">
                                        <div class="flex items-center gap-3 text-left">
                                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                                <i class="fa-solid fa-file-pdf text-sm"></i>
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-[11px] font-black text-slate-800 dark:text-slate-100" x-text="formUpload.namaFile"></p>
                                                <p class="mt-0.5 text-[10px] font-bold text-slate-400" x-text="formatUkuran(formUpload.ukuranFile) + ' • siap diunggah'"></p>
                                            </div>
                                            <button type="button" @click.stop="kosongkanFile('upload')"
                                                class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10"
                                                title="Hapus berkas dipilih" aria-label="Hapus berkas dipilih">
                                                <i class="fa-solid fa-xmark text-xs"></i>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                                <p x-show="formUpload.errorFile" x-text="formUpload.errorFile" class="mt-1.5 text-[10px] font-bold text-rose-600 dark:text-rose-400"></p>
                                <p x-show="pesanError('file')" x-text="pesanError('file')" class="mt-1.5 text-[10px] font-bold text-rose-600 dark:text-rose-400"></p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-4 dark:border-slate-800 dark:bg-slate-950/30 sm:flex-row sm:justify-end sm:px-6">
                        <button type="button" @click="tutupUpload()" :disabled="menyimpan"
                            class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-xs font-black text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                            Batal
                        </button>
                        <button type="submit" :disabled="menyimpan"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 text-xs font-black text-white shadow-lg shadow-emerald-950/15 transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/25 disabled:cursor-not-allowed disabled:opacity-70">
                            <i class="fa-solid" :class="menyimpan ? 'fa-spinner fa-spin' : 'fa-cloud-arrow-up'"></i>
                            <span x-text="menyimpan ? 'Mengunggah...' : 'Unggah Jadwal'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL GANTI BERKAS --}}
        <div x-show="modalGanti" x-cloak
            class="fixed inset-0 z-[80] flex items-stretch justify-center bg-slate-950/70 backdrop-blur-sm sm:items-center sm:p-4"
            @keydown.escape.window="tutupGanti()" @click.self="tutupGanti()"
            role="dialog" aria-modal="true" aria-labelledby="judul-modal-ganti-jadwal">

            <div x-show="modalGanti"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-3 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-3 sm:scale-95"
                class="relative flex h-full w-full flex-col overflow-hidden bg-white shadow-2xl dark:bg-slate-900 sm:h-auto sm:max-h-[92vh] sm:max-w-lg sm:rounded-3xl sm:border sm:border-slate-200 sm:dark:border-slate-800">

                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                            <i class="fa-solid fa-rotate"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[10px] font-black uppercase tracking-[0.14em] text-amber-700 dark:text-amber-400">Perbarui Berkas</p>
                            <h3 id="judul-modal-ganti-jadwal" class="mt-0.5 text-base font-black text-slate-900 dark:text-white">Ganti Berkas Jadwal</h3>
                            <p class="mt-0.5 text-[11px] font-medium text-slate-400 dark:text-slate-500">Berkas lama akan dihapus, statistik unduhan tetap dipertahankan.</p>
                        </div>
                    </div>
                    <button type="button" @click="tutupGanti()" aria-label="Tutup modal"
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <form method="POST" :action="itemGanti ? itemGanti.update_url : '#'"
                    enctype="multipart/form-data" @submit="submitGanti($event)"
                    class="flex min-h-0 flex-1 flex-col">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form" value="jadwal-ganti">
                    <input type="hidden" name="id" :value="itemGanti ? itemGanti.id : ''">
                    <input type="hidden" name="filter_jenjang" :value="filterJenjang">
                    <input type="hidden" name="filter_kelas" :value="filterKelas">
                    <input type="hidden" name="filter_tahun" :value="filterTahun">
                    <input type="hidden" name="filter_semester" :value="filterSemester">
                    <input type="hidden" name="filter_q" :value="cari">

                    <div class="custom-scrollbar min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
                        <div x-show="Object.keys(errors).length > 0" x-cloak role="alert"
                            class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-[11px] font-bold text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                            <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                            <span>Periksa kembali berkas pengganti.</span>
                        </div>

                        <div x-show="itemGanti" class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-[10px] font-black"
                                    :style="itemGanti ? ('background-color:' + itemGanti.jenjang_warna + '1a; color:' + itemGanti.jenjang_warna) : ''">
                                    <i class="fa-solid" :class="itemGanti ? itemGanti.jenjang_ikon : ''"></i>
                                    <span x-text="itemGanti ? itemGanti.jenjang_kode : ''"></span>
                                </span>
                                <span class="text-sm font-black text-slate-900 dark:text-white" x-text="itemGanti ? itemGanti.kelas : ''"></span>
                                <span class="text-[10px] font-bold text-slate-400" x-text="itemGanti ? (itemGanti.semester_label + ' • TA ' + itemGanti.tahun_ajaran) : ''"></span>
                            </div>
                            <p class="mt-2 text-[11px] font-black text-slate-700 dark:text-slate-200" x-text="itemGanti ? itemGanti.judul : ''"></p>
                            <p class="mt-1 flex items-center gap-1.5 text-[10px] font-semibold text-slate-400">
                                <i class="fa-solid fa-file-pdf text-rose-400"></i>
                                <span class="truncate" x-text="itemGanti ? (itemGanti.file_name + ' • ' + itemGanti.file_size_label) : ''"></span>
                            </p>
                        </div>

                        <div>
                            <label for="ganti-judul" class="{{ $labelCls }}">Judul Jadwal <span class="font-medium text-slate-400">(opsional)</span></label>
                            <input id="ganti-judul" type="text" name="judul" x-model.fill="formGanti.judul"
                                maxlength="180" placeholder="Otomatis jika dikosongkan" class="{{ $inputCls }}">
                            <p x-show="pesanError('judul')" x-text="pesanError('judul')" class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-400"></p>
                        </div>

                        <div>
                            <label class="{{ $labelCls }}">Berkas PDF Pengganti <span class="text-rose-500">*</span></label>
                            <input type="file" name="file" x-ref="fileGanti" accept="application/pdf,.pdf" class="hidden"
                                @change="pilihFile('ganti', $event)">
                            <div class="relative rounded-2xl border-2 border-dashed p-4 text-center transition"
                                :class="[formGanti.dragOver ? 'border-emerald-500 bg-emerald-50/70 dark:border-emerald-400 dark:bg-emerald-500/10' : 'border-slate-300 bg-slate-50/60 hover:border-emerald-400 dark:border-slate-700 dark:bg-slate-950/40', formGanti.namaFile ? 'cursor-default' : 'cursor-pointer']"
                                @dragover.prevent="formGanti.dragOver = true"
                                @dragleave.prevent="formGanti.dragOver = false"
                                @drop.prevent="seretFile('ganti', $event)"
                                @click="if (!formGanti.namaFile) $refs.fileGanti.click()">
                                <template x-if="!formGanti.namaFile">
                                    <div class="pointer-events-none flex flex-col items-center gap-1.5">
                                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-rose-50 text-rose-500 dark:bg-rose-500/10 dark:text-rose-400">
                                            <i class="fa-solid fa-file-pdf text-sm"></i>
                                        </span>
                                        <p class="text-[11px] font-black text-slate-700 dark:text-slate-200">Tarik PDF pengganti ke sini atau <span class="text-emerald-600 dark:text-emerald-400">pilih berkas</span></p>
                                        <p class="text-[10px] font-semibold text-slate-400">Hanya PDF, maksimal <span x-text="sumber.batasLabel"></span></p>
                                    </div>
                                </template>
                                <template x-if="formGanti.namaFile">
                                    <div class="flex items-center gap-3 text-left">
                                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                            <i class="fa-solid fa-file-pdf text-sm"></i>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-[11px] font-black text-slate-800 dark:text-slate-100" x-text="formGanti.namaFile"></p>
                                            <p class="mt-0.5 text-[10px] font-bold text-slate-400" x-text="formatUkuran(formGanti.ukuranFile) + ' • siap diunggah'"></p>
                                        </div>
                                        <button type="button" @click.stop="kosongkanFile('ganti')"
                                            class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10"
                                            title="Hapus berkas dipilih" aria-label="Hapus berkas dipilih">
                                            <i class="fa-solid fa-xmark text-xs"></i>
                                        </button>
                                    </div>
                                </template>
                            </div>
                            <p x-show="formGanti.errorFile" x-text="formGanti.errorFile" class="mt-1.5 text-[10px] font-bold text-rose-600 dark:text-rose-400"></p>
                            <p x-show="pesanError('file')" x-text="pesanError('file')" class="mt-1.5 text-[10px] font-bold text-rose-600 dark:text-rose-400"></p>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-4 dark:border-slate-800 dark:bg-slate-950/30 sm:flex-row sm:justify-end sm:px-6">
                        <button type="button" @click="tutupGanti()" :disabled="menyimpan"
                            class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-xs font-black text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                            Batal
                        </button>
                        <button type="submit" :disabled="menyimpan"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 text-xs font-black text-white shadow-lg shadow-emerald-950/15 transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/25 disabled:cursor-not-allowed disabled:opacity-70">
                            <i class="fa-solid" :class="menyimpan ? 'fa-spinner fa-spin' : 'fa-rotate'"></i>
                            <span x-text="menyimpan ? 'Mengganti...' : 'Ganti Berkas'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL HAPUS --}}
        <div x-show="modalHapus" x-cloak
            class="fixed inset-0 z-[85] flex items-center justify-center bg-slate-950/70 p-4 backdrop-blur-sm"
            @keydown.escape.window="tutupHapus()" @click.self="tutupHapus()"
            role="dialog" aria-modal="true" aria-labelledby="judul-modal-hapus-jadwal">

            <div x-show="modalHapus"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-3 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-3 scale-95"
                class="w-full max-w-md overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl shadow-slate-950/20 dark:border-slate-800 dark:bg-slate-900">

                <div class="p-5 sm:p-6">
                    <div class="flex items-start gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                            <i class="fa-regular fa-trash-can"></i>
                        </span>
                        <div class="min-w-0">
                            <h3 id="judul-modal-hapus-jadwal" class="text-base font-black text-slate-900 dark:text-white">Hapus Jadwal Kelas?</h3>
                            <p class="mt-1 text-[11px] font-medium leading-relaxed text-slate-500 dark:text-slate-400">
                                Berkas PDF dan data jadwal berikut akan dihapus permanen. Statistik unduhan dan lihat juga akan hilang.
                            </p>
                        </div>
                    </div>

                    <div x-show="itemHapus" class="mt-4 rounded-2xl border border-rose-100 bg-rose-50/60 p-4 dark:border-rose-500/20 dark:bg-rose-500/5">
                        <p class="text-[11px] font-black text-slate-800 dark:text-slate-100" x-text="itemHapus ? itemHapus.judul : ''"></p>
                        <p class="mt-1 text-[10px] font-bold text-slate-500 dark:text-slate-400"
                            x-text="itemHapus ? (itemHapus.jenjang_kode + ' • Kelas ' + itemHapus.kelas + ' • ' + itemHapus.semester_label + ' ' + itemHapus.tahun_ajaran) : ''"></p>
                        <p class="mt-1 flex items-center gap-1.5 text-[10px] font-semibold text-slate-400">
                            <i class="fa-solid fa-file-pdf text-rose-400"></i>
                            <span class="truncate" x-text="itemHapus ? (itemHapus.file_name + ' • ' + itemHapus.file_size_label) : ''"></span>
                        </p>
                    </div>
                </div>

                <form method="POST" :action="itemHapus ? itemHapus.delete_url : '#'" @submit="submitHapus()">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="filter_jenjang" :value="filterJenjang">
                    <input type="hidden" name="filter_kelas" :value="filterKelas">
                    <input type="hidden" name="filter_tahun" :value="filterTahun">
                    <input type="hidden" name="filter_semester" :value="filterSemester">
                    <input type="hidden" name="filter_q" :value="cari">

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-4 dark:border-slate-800 dark:bg-slate-950/30 sm:flex-row sm:justify-end sm:px-6">
                        <button type="button" @click="tutupHapus()" :disabled="menghapus"
                            class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-xs font-black text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                            Batal
                        </button>
                        <button type="submit" :disabled="menghapus"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 text-xs font-black text-white shadow-lg shadow-rose-950/15 transition hover:bg-rose-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/25 disabled:cursor-not-allowed disabled:opacity-70">
                            <i class="fa-solid" :class="menghapus ? 'fa-spinner fa-spin' : 'fa-trash-can'"></i>
                            <span x-text="menghapus ? 'Menghapus...' : 'Hapus Jadwal'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection
