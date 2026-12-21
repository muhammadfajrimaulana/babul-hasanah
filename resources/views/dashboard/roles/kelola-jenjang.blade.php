@extends('layouts.admin')

@section('title', 'Kelola Jenjang - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $pengguna = auth()->user();
        $peranPengguna = \App\Support\Akses::label($pengguna->role);
        $isGlobal = ! \App\Support\Akses::dibatasiJenjang($pengguna);
        $errorsAda = $errors->any();

        $semuaJenjang = $daftarJenjang;

        $jenjangTerpilih = $jenjangPilihan
            ? collect($semuaJenjang)->firstWhere('slug', $jenjangPilihan)
            : null;

        $jenjangTampil = $jenjangPilihan
            ? array_values(array_filter(
                $semuaJenjang,
                static fn (array $jenjang): bool => $jenjang['slug'] === $jenjangPilihan
            ))
            : $semuaJenjang;

        $jumlahAktif = count(array_filter(
            $semuaJenjang,
            static fn (array $jenjang): bool => ! empty($jenjang['aktif'])
        ));
        $jumlahNonaktif = max(0, $totalJenjang - $jumlahAktif);

        $jumlahBerKepala = count(array_filter(
            $semuaJenjang,
            static fn (array $jenjang): bool => ! empty($statistikJenjang[$jenjang['slug']]['kepala_nama'] ?? null)
        ));
        $persenBerKepala = $totalJenjang > 0
            ? (int) round(($jumlahBerKepala / $totalJenjang) * 100)
            : 0;
        $basisSantri = max(1, (int) $totalSantri);
    @endphp

    <div class="space-y-6" x-data="{
            memuat: true,
            hapusTerbuka: false,
            hapusSlug: '',
            hapusNama: '',
            hapusMemuat: false,
            konfirmasiHapus(slug, nama) {
                this.hapusSlug = slug;
                this.hapusNama = nama;
                this.hapusMemuat = false;
                this.hapusTerbuka = true;
            },
            kirimHapus() {
                this.hapusMemuat = true;
                this.$refs.formHapus.submit();
            }
        }" x-init="setTimeout(() => memuat = false, 320)">

        {{-- TOAST SUKSES / GAGAL --}}
        @if (session('success') || session('error') || $errorsAda)
            <div class="pointer-events-none fixed right-4 top-20 z-[80] w-[min(24rem,calc(100vw-2rem))] space-y-2"
                x-data="{ tampil: true }" x-init="setTimeout(() => tampil = false, 6500)">
                @if (session('success'))
                    <div x-show="tampil" x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 translate-y-2" x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-end="opacity-0 translate-y-2"
                        class="pointer-events-auto flex items-start gap-3 rounded-2xl border border-emerald-200 bg-white p-4 shadow-xl shadow-emerald-950/10 dark:border-emerald-500/30 dark:bg-slate-900"
                        role="status">
                        <span
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                            <i class="fa-solid fa-circle-check text-sm"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-black text-slate-900 dark:text-white">Berhasil</p>
                            <p class="mt-0.5 text-[11px] font-medium leading-relaxed text-slate-600 dark:text-slate-300">
                                {{ session('success') }}
                            </p>
                        </div>
                        <button type="button" @click="tampil = false" aria-label="Tutup notifikasi"
                            class="text-slate-400 transition hover:text-slate-600 dark:hover:text-slate-200">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    </div>
                @endif

                @if (session('error'))
                    <div x-show="tampil" x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 translate-y-2" x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-end="opacity-0 translate-y-2"
                        class="pointer-events-auto flex items-start gap-3 rounded-2xl border border-rose-200 bg-white p-4 shadow-xl shadow-rose-950/10 dark:border-rose-500/30 dark:bg-slate-900"
                        role="alert">
                        <span
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300">
                            <i class="fa-solid fa-circle-exclamation text-sm"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-black text-slate-900 dark:text-white">Gagal</p>
                            <p class="mt-0.5 text-[11px] font-medium leading-relaxed text-slate-600 dark:text-slate-300">
                                {{ session('error') }}
                            </p>
                        </div>
                        <button type="button" @click="tampil = false" aria-label="Tutup notifikasi"
                            class="text-slate-400 transition hover:text-slate-600 dark:hover:text-slate-200">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    </div>
                @endif

                @if ($errorsAda)
                    <div x-show="tampil" x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 translate-y-2" x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-end="opacity-0 translate-y-2"
                        class="pointer-events-auto flex items-start gap-3 rounded-2xl border border-amber-200 bg-white p-4 shadow-xl shadow-amber-950/10 dark:border-amber-500/30 dark:bg-slate-900"
                        role="alert">
                        <span
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                            <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-black text-slate-900 dark:text-white">Periksa kembali data jenjang</p>
                            <p class="mt-0.5 text-[11px] font-medium leading-relaxed text-slate-600 dark:text-slate-300">
                                {{ $errors->first() }}
                            </p>
                        </div>
                        <button type="button" @click="tampil = false" aria-label="Tutup notifikasi"
                            class="text-slate-400 transition hover:text-slate-600 dark:hover:text-slate-200">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    </div>
                @endif
            </div>
        @endif

        {{-- HERO --}}
        <section
            class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-950 p-6 text-white shadow-2xl shadow-emerald-950/25 sm:p-8">
            <div class="pointer-events-none absolute inset-0 opacity-20"
                style="background-image: radial-gradient(circle at 1px 1px, rgba(255,255,255,.85) 1px, transparent 0); background-size: 24px 24px;">
            </div>
            <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-emerald-400/20 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/3 h-64 w-64 rounded-full bg-teal-300/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -left-16 bottom-0 h-40 w-40 rounded-full border border-white/10"></div>

            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="min-w-0 space-y-3">
                    <span
                        class="inline-flex items-center gap-2 rounded-full border border-emerald-300/25 bg-emerald-400/10 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-emerald-200">
                        <span class="relative flex h-2 w-2">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-300 opacity-70"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-300"></span>
                        </span>
                        Manajemen Jenjang • {{ $peranPengguna }}
                    </span>

                    <h1 class="text-2xl font-black leading-tight tracking-tight sm:text-3xl lg:text-4xl">
                        Kelola Jenjang
                    </h1>
                    <p class="max-w-2xl text-xs leading-relaxed text-emerald-50/85 sm:text-sm">
                        Kelola {{ $totalJenjang }} jenjang pendidikan Yayasan Babul Hasanah
                    </p>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <span
                            class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-3 py-1.5 text-[11px] font-bold backdrop-blur">
                            <i class="fa-regular fa-calendar text-emerald-300"></i> Tahun Ajaran {{ $tahunAjaran }}
                        </span>
                        <span
                            class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-3 py-1.5 text-[11px] font-bold backdrop-blur">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                            {{ $jumlahAktif }} aktif &middot; {{ $jumlahNonaktif }} nonaktif
                        </span>
                        <span
                            class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-3 py-1.5 text-[11px] font-bold backdrop-blur">
                            <i class="fa-solid fa-user-shield text-emerald-300"></i> {{ $pengguna->name }}
                        </span>
                        @unless ($bolehKelola)
                            <span
                                class="inline-flex items-center gap-2 rounded-xl border border-amber-300/30 bg-amber-400/15 px-3 py-1.5 text-[11px] font-bold text-amber-100">
                                <i class="fa-solid fa-lock text-amber-200"></i> Mode Lihat
                            </span>
                        @endunless
                    </div>
                </div>

                <div class="flex w-full flex-col gap-2.5 lg:w-auto lg:items-end">
                    <div class="flex w-full flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center lg:justify-end">
                        <form method="GET" action="{{ route('admin.dashboard.jenjang') }}"
                            class="relative w-full sm:w-auto">
                            <label for="pilih-jenjang" class="sr-only">Pilih Jenjang</label>
                            <i
                                class="fa-solid fa-filter pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-emerald-200"></i>
                            <select id="pilih-jenjang" name="jenjang" onchange="this.form.submit()"
                                class="h-11 w-full cursor-pointer appearance-none rounded-xl border border-white/20 bg-white/10 pl-9 pr-9 text-xs font-bold text-white shadow-sm outline-none backdrop-blur transition hover:bg-white/15 focus:border-emerald-300 focus:ring-2 focus:ring-emerald-300/40 sm:min-w-60">
                                @if ($isGlobal)
                                    <option value="" class="text-slate-900" @selected(blank($jenjangPilihan))>Semua Jenjang</option>
                                @endif
                                @foreach ($semuaJenjang as $opsiJenjang)
                                    <option value="{{ $opsiJenjang['slug'] }}" class="text-slate-900"
                                        @selected($jenjangPilihan === $opsiJenjang['slug'])>
                                        {{ $opsiJenjang['nama'] }}
                                    </option>
                                @endforeach
                            </select>
                            <i
                                class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-emerald-200"></i>
                        </form>

                        @if ($bolehKelola)
                            <a href="{{ route('admin.jenjang.create') }}"
                                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-400 to-teal-400 px-4 text-xs font-black text-emerald-950 shadow-lg shadow-emerald-950/30 transition hover:brightness-110 active:scale-[0.98]">
                                <i class="fa-solid fa-plus"></i> Tambah Jenjang
                            </a>
                        @endif
                    </div>

                    {{-- Pilihan tahun ajaran untuk layar kecil (topbar menyembunyikannya di < sm) --}}
                    <form method="POST" action="{{ route('admin.tahun-ajaran') }}" class="relative w-full sm:hidden">
                        @csrf
                        <label for="tahun-ajaran-hero" class="sr-only">Tahun Ajaran</label>
                        <i
                            class="fa-regular fa-calendar pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-emerald-200"></i>
                        <select id="tahun-ajaran-hero" name="tahun_ajaran"
                            onchange="try { localStorage.setItem('tahunAjaran', this.value); } catch (e) {} this.form.submit();"
                            class="h-11 w-full cursor-pointer appearance-none rounded-xl border border-white/20 bg-white/10 pl-9 pr-9 text-xs font-bold text-white outline-none backdrop-blur transition hover:bg-white/15 focus:ring-2 focus:ring-emerald-300/40">
                            @foreach ($tahunPilihan as $tahunOpsi)
                                <option value="{{ $tahunOpsi }}" class="text-slate-900" @selected($tahunOpsi === $tahunAjaran)>
                                    Tahun Ajaran {{ $tahunOpsi }}
                                </option>
                            @endforeach
                        </select>
                        <i
                            class="fa-solid fa-chevron-down pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[9px] text-emerald-200"></i>
                    </form>

                    @if ($jenjangTerpilih)
                        <div class="flex flex-wrap items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-3 py-2 backdrop-blur">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-200">Filter aktif</span>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-black text-white">
                                @php $logoTerpilih = \App\Support\GambarPublik::dariStorage($jenjangTerpilih['logo'] ?? null); @endphp
                                @if ($logoTerpilih)
                                    <img src="{{ $logoTerpilih }}" alt="Logo {{ $jenjangTerpilih['nama'] }}"
                                        class="h-6 w-6 rounded-lg bg-white object-contain p-0.5">
                                @else
                                    <i class="fa-solid {{ $jenjangTerpilih['ikon'] }} text-emerald-300"></i>
                                @endif
                                {{ $jenjangTerpilih['nama'] }}
                            </span>
                            <a href="{{ route('admin.dashboard.jenjang') }}"
                                class="ml-1 inline-flex items-center gap-1 rounded-lg bg-white/15 px-2 py-1 text-[10px] font-bold text-white transition hover:bg-white/25">
                                <i class="fa-solid fa-xmark text-[9px]"></i> Reset
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- 4 KARTU STATISTIK --}}
        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-4">
            <div
                class="group relative overflow-hidden rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-emerald-900/5 dark:border-slate-800 dark:bg-slate-900">
                <div class="pointer-events-none absolute -right-10 -top-10 h-28 w-28 rounded-full bg-emerald-50 transition group-hover:scale-125 dark:bg-emerald-500/10"></div>
                <div class="relative flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-400 dark:text-slate-500">
                            Total Jenjang</p>
                        <p class="mt-2 text-3xl font-black leading-none tracking-tight text-slate-900 dark:text-white">
                            {{ number_format($totalJenjang, 0, ',', '.') }}</p>
                        <p class="mt-2 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                            {{ $jumlahAktif }} aktif dari {{ $totalJenjang }} jenjang
                        </p>
                    </div>
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-lg shadow-emerald-500/25">
                        <i class="fa-solid fa-layer-group text-lg"></i>
                    </span>
                </div>
                <div class="relative mt-4 h-1.5 overflow-hidden rounded-full bg-emerald-50 dark:bg-emerald-500/10">
                    <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-400"
                        style="width: {{ $totalJenjang > 0 ? (int) round(($jumlahAktif / $totalJenjang) * 100) : 0 }}%;"></div>
                </div>
            </div>

            <div
                class="group relative overflow-hidden rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-sky-900/5 dark:border-slate-800 dark:bg-slate-900">
                <div class="pointer-events-none absolute -right-10 -top-10 h-28 w-28 rounded-full bg-sky-50 transition group-hover:scale-125 dark:bg-sky-500/10"></div>
                <div class="relative flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-400 dark:text-slate-500">
                            Total Kelas</p>
                        <p class="mt-2 text-3xl font-black leading-none tracking-tight text-slate-900 dark:text-white">
                            {{ number_format($totalKelas, 0, ',', '.') }}</p>
                        <p class="mt-2 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                            Mengikuti periode tiap jenjang
                        </p>
                    </div>
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-lg shadow-sky-500/25">
                        <i class="fa-solid fa-chalkboard-user text-lg"></i>
                    </span>
                </div>
                <div class="relative mt-4 h-1.5 overflow-hidden rounded-full bg-sky-50 dark:bg-sky-500/10">
                    <div class="h-full w-full rounded-full bg-gradient-to-r from-sky-500 to-blue-400 opacity-80"></div>
                </div>
            </div>

            <div
                class="group relative overflow-hidden rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-amber-900/5 dark:border-slate-800 dark:bg-slate-900">
                <div class="pointer-events-none absolute -right-10 -top-10 h-28 w-28 rounded-full bg-amber-50 transition group-hover:scale-125 dark:bg-amber-500/10"></div>
                <div class="relative flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-400 dark:text-slate-500">
                            Total Santri</p>
                        <p class="mt-2 text-3xl font-black leading-none tracking-tight text-slate-900 dark:text-white">
                            {{ number_format($totalSantri, 0, ',', '.') }}</p>
                        <p class="mt-2 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                            Santri aktif tiap jenjang
                        </p>
                    </div>
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-lg shadow-amber-500/25">
                        <i class="fa-solid fa-user-graduate text-lg"></i>
                    </span>
                </div>
                <div class="relative mt-4 h-1.5 overflow-hidden rounded-full bg-amber-50 dark:bg-amber-500/10">
                    <div class="h-full w-full rounded-full bg-gradient-to-r from-amber-500 to-orange-400 opacity-80"></div>
                </div>
            </div>

            <div
                class="group relative overflow-hidden rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-violet-900/5 dark:border-slate-800 dark:bg-slate-900">
                <div class="pointer-events-none absolute -right-10 -top-10 h-28 w-28 rounded-full bg-violet-50 transition group-hover:scale-125 dark:bg-violet-500/10"></div>
                <div class="relative flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-400 dark:text-slate-500">
                            Total Guru</p>
                        <p class="mt-2 text-3xl font-black leading-none tracking-tight text-slate-900 dark:text-white">
                            {{ number_format($totalGuru, 0, ',', '.') }}</p>
                        <p class="mt-2 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                            Guru aktif mengajar
                        </p>
                    </div>
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-violet-500 to-purple-600 text-white shadow-lg shadow-violet-500/25">
                        <i class="fa-solid fa-user-tie text-lg"></i>
                    </span>
                </div>
                <div class="relative mt-4 h-1.5 overflow-hidden rounded-full bg-violet-50 dark:bg-violet-500/10">
                    <div class="h-full w-full rounded-full bg-gradient-to-r from-violet-500 to-purple-400 opacity-80"></div>
                </div>
            </div>
        </section>

        {{-- SEBARAN SANTRI & RINGKASAN STATUS --}}
        @if (count($semuaJenjang) > 0)
            <section class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <div
                    class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:col-span-2">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="flex items-center gap-2 text-sm font-black text-slate-900 dark:text-white">
                                <span
                                    class="grid h-8 w-8 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                                    <i class="fa-solid fa-chart-simple text-xs"></i>
                                </span>
                                Sebaran Santri per Jenjang
                            </h2>
                            <p class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                Persentase santri aktif terhadap total {{ number_format($totalSantri, 0, ',', '.') }} santri
                                sesuai periode masing-masing jenjang
                            </p>
                        </div>
                        <span
                            class="mt-1 inline-flex w-fit items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-300 sm:mt-0">
                            <i class="fa-solid fa-arrow-pointer text-[9px]"></i> Klik jenjang untuk memfilter
                        </span>
                    </div>

                    <div class="mt-4 space-y-1.5">
                        @foreach ($semuaJenjang as $jenjangBar)
                            @php
                                $warnaBar = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $jenjangBar['warna'])
                                    ? $jenjangBar['warna']
                                    : '#047857';
                                $santriBar = (int) ($statistikJenjang[$jenjangBar['slug']]['santri'] ?? 0);
                                $persenBar = (int) round(($santriBar / $basisSantri) * 100);
                                $barTerpilih = $jenjangPilihan === $jenjangBar['slug'];
                            @endphp
                            <a href="{{ route('admin.dashboard.jenjang', ['jenjang' => $jenjangBar['slug']]) }}"
                                class="group flex items-center gap-3 rounded-xl px-2.5 py-2 transition {{ $barTerpilih ? 'bg-emerald-50 ring-1 ring-emerald-200 dark:bg-emerald-500/10 dark:ring-emerald-500/30' : 'hover:bg-slate-50 dark:hover:bg-slate-800/50' }}">
                                <span
                                    class="grid h-8 w-8 shrink-0 place-items-center rounded-xl text-[11px] text-white shadow-sm"
                                    style="background-color: {{ $warnaBar }};">
                                    <i class="fa-solid {{ $jenjangBar['ikon'] ?: 'fa-graduation-cap' }}"></i>
                                </span>
                                <span
                                    class="w-20 shrink-0 truncate text-[11px] font-bold text-slate-700 dark:text-slate-200 sm:w-28"
                                    title="{{ $jenjangBar['nama'] }}">
                                    {{ $jenjangBar['nama'] }}
                                </span>
                                <span
                                    class="relative h-2 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                    <span class="absolute inset-y-0 left-0 rounded-full transition-all duration-500"
                                        style="width: {{ $santriBar > 0 ? max(3, $persenBar) : 0 }}%; background: linear-gradient(90deg, {{ $warnaBar }}, {{ $warnaBar }}b3);"></span>
                                </span>
                                <span
                                    class="w-20 shrink-0 text-right text-[11px] font-black text-slate-700 dark:text-slate-200 sm:w-24">
                                    {{ number_format($santriBar, 0, ',', '.') }}
                                    <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500">({{ $persenBar }}%)</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div
                    class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-emerald-950 to-emerald-900 p-5 text-white shadow-xl shadow-emerald-950/15">
                    <div class="pointer-events-none absolute -right-12 -top-12 h-40 w-40 rounded-full bg-emerald-400/10"></div>
                    <div class="pointer-events-none absolute -bottom-16 -left-10 h-36 w-36 rounded-full bg-teal-300/10"></div>

                    <div class="relative">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[9px] font-black uppercase tracking-[0.14em] text-emerald-200">
                            <i class="fa-solid fa-signal text-[8px]"></i> Ringkasan Status
                        </span>
                        <h3 class="mt-3 text-lg font-black leading-tight">Kesiapan Data Jenjang</h3>
                        <p class="mt-1 text-[11px] leading-relaxed text-emerald-50/70">
                            Pantau status aktif dan kelengkapan kepala jenjang sesuai periode masing-masing jenjang.
                        </p>

                        <div class="mt-4 grid grid-cols-2 gap-2.5">
                            <div class="rounded-2xl border border-white/10 bg-white/10 px-3.5 py-3 backdrop-blur">
                                <p class="text-[9px] font-black uppercase tracking-wider text-emerald-200">Aktif</p>
                                <p class="mt-1 text-2xl font-black leading-none">{{ $jumlahAktif }}</p>
                                <p class="mt-1 text-[10px] font-medium text-emerald-50/60">Jenjang beroperasi</p>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/10 px-3.5 py-3 backdrop-blur">
                                <p class="text-[9px] font-black uppercase tracking-wider text-slate-300">Nonaktif</p>
                                <p class="mt-1 text-2xl font-black leading-none">{{ $jumlahNonaktif }}</p>
                                <p class="mt-1 text-[10px] font-medium text-emerald-50/60">Disembunyikan</p>
                            </div>
                        </div>

                        <div class="mt-4 rounded-2xl border border-white/10 bg-white/5 px-3.5 py-3">
                            <div class="flex items-center justify-between gap-2 text-[11px] font-bold">
                                <span class="text-emerald-50/80">Kepala jenjang terisi</span>
                                <span class="font-black text-white">{{ $jumlahBerKepala }}/{{ $totalJenjang }}</span>
                            </div>
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white/10">
                                <div class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-300"
                                    style="width: {{ $persenBerKepala }}%;"></div>
                            </div>
                        </div>

                        <p class="mt-4 flex items-start gap-2 text-[10px] font-medium leading-relaxed text-emerald-50/70">
                            @if ($bolehKelola)
                                <i class="fa-solid fa-circle-info mt-0.5 text-emerald-300"></i>
                                <span>Sebagai Superadmin Anda dapat menambah, mengubah, menonaktifkan, dan menghapus jenjang
                                    kustom. Penghapusan diblokir bila jenjang masih memiliki kelas atau santri aktif.</span>
                            @else
                                <i class="fa-solid fa-lock mt-0.5 text-amber-300"></i>
                                <span>Mode lihat: data jenjang hanya dapat dipantau. Hubungi Superadmin untuk menambah atau
                                    mengubah jenjang.</span>
                            @endif
                        </p>
                    </div>
                </div>
            </section>
        @endif

        {{-- DAFTAR JENJANG --}}
        <section class="space-y-4">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-black text-slate-900 dark:text-white sm:text-lg">Daftar Jenjang</h2>
                    <span
                        class="inline-flex items-center rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                        {{ count($jenjangTampil) }} dari {{ $totalJenjang }} jenjang
                    </span>
                    @if ($jenjangTerpilih)
                        <span
                            class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            <i class="fa-solid fa-filter text-[9px]"></i> Terpilih: {{ $jenjangTerpilih['kode'] }}
                        </span>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                    <span><i class="fa-regular fa-calendar mr-1"></i>Statistik mengikuti periode masing-masing jenjang</span>
                </div>
            </div>

            {{-- FILTER CEPAT JENJANG --}}
            @if (count($semuaJenjang) > 0)
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1.5 custom-scrollbar">
                    @if ($isGlobal)
                        <a href="{{ route('admin.dashboard.jenjang') }}"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border px-3 py-2 text-[11px] font-bold transition {{ blank($jenjangPilihan) ? 'border-emerald-600 bg-emerald-600 text-white shadow-sm shadow-emerald-600/25' : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-emerald-500/40' }}">
                            <i class="fa-solid fa-layer-group text-[10px]"></i> Semua
                            <span
                                class="rounded-md px-1.5 py-0.5 text-[9px] font-black {{ blank($jenjangPilihan) ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">{{ $totalJenjang }}</span>
                        </a>
                    @endif
                    @foreach ($semuaJenjang as $chip)
                        @php
                            $warnaChip = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $chip['warna'])
                                ? $chip['warna']
                                : '#047857';
                            $chipTerpilih = $jenjangPilihan === $chip['slug'];
                        @endphp
                        <a href="{{ route('admin.dashboard.jenjang', ['jenjang' => $chip['slug']]) }}"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border px-3 py-2 text-[11px] font-bold transition {{ $chipTerpilih ? 'border-slate-900 bg-slate-900 text-white shadow-sm dark:border-emerald-500 dark:bg-emerald-600' : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-emerald-500/40' }}">
                            <span class="h-2 w-2 rounded-full" style="background-color: {{ $warnaChip }};"></span>
                            {{ $chip['kode'] }}
                            @unless (! empty($chip['aktif']))
                                <i class="fa-solid fa-ban text-[8px] opacity-60"></i>
                            @endunless
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- SKELETON LOADING --}}
            <div x-show="memuat" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-hidden="true">
                @for ($kartu = 0; $kartu < 8; $kartu++)
                    <div
                        class="animate-pulse overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="h-24 bg-slate-100 dark:bg-slate-800/70"></div>
                        <div class="p-5">
                            <div class="h-4 w-2/3 rounded bg-slate-200 dark:bg-slate-800"></div>
                            <div class="mt-2 h-3 w-1/2 rounded bg-slate-100 dark:bg-slate-800/70"></div>
                            <div class="mt-3 h-5 w-36 rounded-lg bg-slate-100 dark:bg-slate-800/70"></div>
                            <div class="mt-4 flex items-center gap-3 rounded-2xl bg-slate-50 p-2.5 dark:bg-slate-800/40">
                                <div class="h-9 w-9 rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                                <div class="space-y-1.5">
                                    <div class="h-3 w-28 rounded bg-slate-200 dark:bg-slate-800"></div>
                                    <div class="h-2.5 w-20 rounded bg-slate-100 dark:bg-slate-800/70"></div>
                                </div>
                            </div>
                            <div class="mt-4 grid grid-cols-3 gap-2">
                                @for ($kotak = 0; $kotak < 3; $kotak++)
                                    <div class="h-14 rounded-xl bg-slate-100 dark:bg-slate-800/70"></div>
                                @endfor
                            </div>
                            <div class="mt-4 grid grid-cols-2 gap-2">
                                <div class="h-9 rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                                <div class="h-9 rounded-xl bg-slate-100 dark:bg-slate-800/70"></div>
                            </div>
                            <div class="mt-2 h-9 rounded-xl bg-slate-100 dark:bg-slate-800/70"></div>
                        </div>
                    </div>
                @endfor
            </div>

            {{-- GRID KARTU JENJANG --}}
            <div x-show="!memuat" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @forelse ($jenjangTampil as $jenjang)
                    @php
                        $slugJenjang = $jenjang['slug'];
                        $warnaJenjang = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $jenjang['warna'])
                            ? $jenjang['warna']
                            : '#047857';
                        $ikonJenjang = preg_match('/^fa-[a-z0-9-]+$/', (string) $jenjang['ikon'])
                            ? $jenjang['ikon']
                            : 'fa-graduation-cap';
                        $aktifJenjang = ! empty($jenjang['aktif']);
                        $terpilih = $jenjangPilihan === $slugJenjang;
                        $urlPilih = route('admin.dashboard.jenjang', ['jenjang' => $slugJenjang]);
                        $stat = $statistikJenjang[$slugJenjang] ?? [
                            'santri' => 0,
                            'kelas' => 0,
                            'guru' => 0,
                            'kepala' => null,
                            'kepala_nama' => null,
                            'kepala_foto' => null,
                            'inisial' => '',
                        ];
                        $tahunJenjang = preg_match('/^\d{4}\/\d{4}$/', (string) ($jenjang['tahun_ajaran'] ?? ''))
                            ? $jenjang['tahun_ajaran']
                            : $tahunAjaran;
                        $batasKelas = \App\Support\Jenjang::batasKelas($slugJenjang);
                        $kapasitasKelas = \App\Support\Jenjang::kapasitasKelas($slugJenjang);
                        $sistemPenilaian = \App\Support\Jenjang::sistemPenilaian($slugJenjang);
                        $tampilBeranda = ! empty($jenjang['tampil_dashboard']);
                        $terimaBaru = ! empty($jenjang['terima_santri_baru']);
                        $logoJenjang = \App\Support\GambarPublik::dariStorage($jenjang['logo'] ?? null);
                    @endphp

                    <article @click="window.location.href = @js($urlPilih)"
                        class="group relative flex cursor-pointer flex-col overflow-hidden rounded-3xl border bg-white shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-900/10 dark:bg-slate-900 {{ $terpilih ? 'border-emerald-400 ring-2 ring-emerald-400/25 dark:border-emerald-500 dark:ring-emerald-500/20' : 'border-slate-200/80 dark:border-slate-800' }}">

                        {{-- Header pastel warna jenjang --}}
                        <div class="relative h-24 overflow-hidden px-5 pt-4"
                            style="background: linear-gradient(135deg, {{ $warnaJenjang }}45 0%, {{ $warnaJenjang }}18 55%, transparent 100%);">
                            <div class="pointer-events-none absolute -bottom-10 -right-3 h-28 w-28 rounded-full"
                                style="background: {{ $warnaJenjang }}1f;"></div>
                            <div class="pointer-events-none absolute right-16 top-3 h-10 w-10 rounded-full border"
                                style="border-color: {{ $warnaJenjang }}33;"></div>

                            <div class="relative flex items-start justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($aktifJenjang)
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full bg-white/90 px-2.5 py-1 text-[10px] font-black text-emerald-700 shadow-sm backdrop-blur dark:bg-slate-900/85 dark:text-emerald-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Status Aktif
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full bg-white/90 px-2.5 py-1 text-[10px] font-black text-slate-500 shadow-sm backdrop-blur dark:bg-slate-900/85 dark:text-slate-400">
                                            <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span> Nonaktif
                                        </span>
                                    @endif

                                    @if ($terpilih)
                                        <span
                                            class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-2.5 py-1 text-[10px] font-black text-white shadow-sm">
                                            <i class="fa-solid fa-check text-[8px]"></i> Terpilih
                                        </span>
                                    @endif
                                </div>

                                <span
                                    class="grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-2xl text-lg text-white shadow-md shadow-slate-950/15 transition duration-200 group-hover:scale-105"
                                    style="background-color: {{ $warnaJenjang }};">
                                    @if ($logoJenjang)
                                        <img src="{{ $logoJenjang }}" alt="Logo {{ $jenjang['nama'] }}" loading="lazy"
                                            class="h-full w-full bg-white object-contain p-1.5">
                                    @else
                                        <i class="fa-solid {{ $ikonJenjang }}"></i>
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-1 flex-col px-5 pb-5">
                            <p class="text-[10px] font-black uppercase tracking-[0.16em]" style="color: {{ $warnaJenjang }};">
                                {{ $jenjang['kode'] }}
                            </p>
                            <h3 class="mt-0.5 line-clamp-2 min-h-[2.75rem] text-base font-black leading-snug text-slate-900 dark:text-white"
                                title="{{ $jenjang['nama'] }}">
                                <a href="{{ $urlPilih }}" @click.stop
                                    class="transition hover:text-emerald-600 dark:hover:text-emerald-400">{{ $jenjang['nama'] }}</a>
                            </h3>

                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <span
                                    class="inline-flex w-fit items-center gap-1.5 rounded-lg bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    <i class="fa-regular fa-calendar text-[9px]"></i> Tahun Ajaran {{ $tahunJenjang }}
                                </span>
                                @unless (! empty($jenjang['kustom']))
                                    <span
                                        class="inline-flex w-fit items-center gap-1 rounded-lg bg-slate-50 px-2 py-1 text-[9px] font-bold text-slate-400 dark:bg-slate-800/60 dark:text-slate-500">
                                        <i class="fa-solid fa-lock text-[8px]"></i> Bawaan
                                    </span>
                                @endunless
                                @unless ($tampilBeranda)
                                    <span
                                        class="inline-flex w-fit items-center gap-1 rounded-lg bg-amber-50 px-2 py-1 text-[9px] font-bold text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                        <i class="fa-solid fa-eye-slash text-[8px]"></i> Tersembunyi di beranda
                                    </span>
                                @endunless
                                @unless ($terimaBaru)
                                    <span
                                        class="inline-flex w-fit items-center gap-1 rounded-lg bg-rose-50 px-2 py-1 text-[9px] font-bold text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                                        <i class="fa-solid fa-user-slash text-[8px]"></i> PPDB ditutup
                                    </span>
                                @endunless
                            </div>

                            {{-- Pengaturan akademik jenjang --}}
                            <div
                                class="mt-3 rounded-2xl border border-slate-100 bg-slate-50/70 p-2.5 dark:border-slate-800 dark:bg-slate-800/40">
                                <div class="flex flex-wrap items-center justify-between gap-1 text-[10px] font-bold text-slate-500 dark:text-slate-400">
                                    <span>
                                        <i class="fa-solid fa-chalkboard mr-1 text-emerald-500"></i>Kuota kelas
                                        <b class="text-slate-800 dark:text-slate-100">{{ (int) $stat['kelas'] }}/{{ $batasKelas }}</b>
                                    </span>
                                    <span>
                                        <i class="fa-solid fa-users mr-1 text-emerald-500"></i>Kapasitas
                                        <b class="text-slate-800 dark:text-slate-100">{{ $kapasitasKelas }}</b>/kelas
                                    </span>
                                </div>
                                <p class="mt-1.5 flex items-center gap-1.5 text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                                    <i class="fa-solid fa-clipboard-check text-emerald-500"></i>
                                    Sistem penilaian: <b class="text-slate-700 dark:text-slate-200">{{ $sistemPenilaian }}</b>
                                </p>
                            </div>

                            {{-- Kepala jenjang --}}
                            <div
                                class="mt-4 flex items-center gap-2.5 rounded-2xl border border-slate-100 bg-slate-50/80 p-2.5 dark:border-slate-800 dark:bg-slate-800/40">
                                @if (! empty($stat['kepala_foto']))
                                    <img src="{{ $stat['kepala_foto'] }}" alt="Kepala {{ $jenjang['nama'] }}"
                                        loading="lazy"
                                        class="h-9 w-9 shrink-0 rounded-xl object-cover ring-2 ring-white dark:ring-slate-700">
                                @elseif (! empty($stat['inisial']))
                                    <span
                                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-[11px] font-black text-white ring-2 ring-white dark:ring-slate-700"
                                        style="background-color: {{ $warnaJenjang }};">
                                        {{ $stat['inisial'] }}
                                    </span>
                                @else
                                    <span
                                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-slate-200 text-slate-500 dark:bg-slate-700 dark:text-slate-300">
                                        <i class="fa-solid fa-user-tie text-xs"></i>
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <p class="truncate text-[11px] font-bold text-slate-700 dark:text-slate-200"
                                        title="{{ $stat['kepala_nama'] ?: 'Belum ditentukan' }}">
                                        {{ $stat['kepala_nama'] ?: 'Belum ditentukan' }}
                                    </p>
                                    <p class="text-[9px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                        Kepala Jenjang</p>
                                </div>
                            </div>

                            {{-- Statistik jenjang --}}
                            <div class="mt-3 grid grid-cols-3 gap-2">
                                <div
                                    class="rounded-xl border border-slate-100 bg-white px-1.5 py-2 text-center dark:border-slate-800 dark:bg-slate-900/60">
                                    <p class="text-sm font-black leading-none text-slate-900 dark:text-white">
                                        {{ number_format((int) $stat['santri'], 0, ',', '.') }}
                                    </p>
                                    <p class="mt-1 text-[9px] font-bold uppercase tracking-wider text-slate-400">Santri</p>
                                </div>
                                <div
                                    class="rounded-xl border border-slate-100 bg-white px-1.5 py-2 text-center dark:border-slate-800 dark:bg-slate-900/60">
                                    <p class="text-sm font-black leading-none text-slate-900 dark:text-white">
                                        {{ number_format((int) $stat['kelas'], 0, ',', '.') }}
                                    </p>
                                    <p class="mt-1 text-[9px] font-bold uppercase tracking-wider text-slate-400">Kelas</p>
                                </div>
                                <div
                                    class="rounded-xl border border-slate-100 bg-white px-1.5 py-2 text-center dark:border-slate-800 dark:bg-slate-900/60">
                                    <p class="text-sm font-black leading-none text-slate-900 dark:text-white">
                                        {{ number_format((int) $stat['guru'], 0, ',', '.') }}
                                    </p>
                                    <p class="mt-1 text-[9px] font-bold uppercase tracking-wider text-slate-400">Guru</p>
                                </div>
                            </div>

                            {{-- Aksi --}}
                            <div class="mt-4 flex flex-wrap items-center gap-2 pt-1">
                                <a href="{{ route('admin.kelas.index', ['jenjang' => $slugJenjang]) }}" @click.stop
                                    class="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 text-[11px] font-black text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700 active:scale-[0.98]">
                                    <i class="fa-solid fa-chalkboard-user text-[10px]"></i> Kelola Kelas
                                </a>
                                <a href="{{ route('admin.santri.index', ['jenjang' => $slugJenjang]) }}" @click.stop
                                    class="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-[11px] font-bold text-slate-700 transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:border-emerald-500/40 dark:hover:text-emerald-300">
                                    <i class="fa-solid fa-users text-[10px]"></i> Lihat Santri
                                </a>

                                @if ($bolehKelola)
                                    <a href="{{ route('admin.jenjang.edit', $slugJenjang) }}" @click.stop
                                        class="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 text-[11px] font-bold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                                        <i class="fa-solid fa-pen-to-square text-[10px]"></i> Edit Jenjang
                                    </a>

                                    @if (! empty($jenjang['kustom']))
                                        <button type="button"
                                            @click.stop="konfirmasiHapus(@js($slugJenjang), @js($jenjang['nama']))"
                                            title="Hapus jenjang" aria-label="Hapus jenjang {{ $jenjang['nama'] }}"
                                            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-rose-200 bg-rose-50 text-rose-600 transition hover:bg-rose-100 active:scale-95 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20">
                                            <i class="fa-solid fa-trash-can text-[11px]"></i>
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div
                        class="flex flex-col items-center justify-center gap-4 rounded-3xl border-2 border-dashed border-slate-300 bg-white/70 px-6 py-14 text-center dark:border-slate-700 dark:bg-slate-900/50 sm:col-span-2 xl:col-span-4">
                        <span
                            class="grid h-16 w-16 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <i class="fa-solid fa-layer-group text-xl"></i>
                        </span>
                        <div class="space-y-1">
                            <h3 class="text-base font-black text-slate-900 dark:text-white">
                                {{ $bolehKelola ? 'Belum ada jenjang, klik Tambah Jenjang' : 'Belum ada jenjang yang dapat ditampilkan' }}
                            </h3>
                            <p class="mx-auto max-w-md text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                @if ($bolehKelola)
                                    Tambahkan jenjang pendidikan baru agar data kelas, santri, dan guru dapat dikelompokkan per
                                    jenjang.
                                @else
                                    Akun Anda belum ditautkan ke jenjang mana pun. Hubungi Superadmin untuk pengaturan akses
                                    jenjang.
                                @endif
                            </p>
                        </div>
                        @if ($bolehKelola)
                            <a href="{{ route('admin.jenjang.create') }}"
                                class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 text-xs font-black text-white shadow-lg shadow-emerald-600/20 transition hover:bg-emerald-700 active:scale-[0.98]">
                                <i class="fa-solid fa-plus"></i> Tambah Jenjang
                            </a>
                        @endif
                    </div>
                @endforelse

                @if ($bolehKelola && count($jenjangTampil) > 0)
                    <a href="{{ route('admin.jenjang.create') }}"
                        class="group relative flex min-h-[19rem] flex-col items-center justify-center gap-3 overflow-hidden rounded-3xl border-2 border-dashed border-emerald-300 bg-gradient-to-br from-emerald-50/70 to-teal-50/40 p-6 text-center transition duration-200 hover:-translate-y-1 hover:border-emerald-500 hover:shadow-lg hover:shadow-emerald-900/5 dark:border-emerald-500/30 dark:from-emerald-500/5 dark:to-teal-500/5 dark:hover:border-emerald-400 dark:hover:bg-emerald-500/10">
                        <span
                            class="grid h-14 w-14 place-items-center rounded-2xl bg-emerald-100 text-emerald-700 shadow-sm transition duration-200 group-hover:scale-110 group-hover:bg-emerald-600 group-hover:text-white dark:bg-emerald-500/15 dark:text-emerald-300">
                            <i class="fa-solid fa-plus text-lg"></i>
                        </span>
                        <span class="text-sm font-black text-emerald-800 dark:text-emerald-200">Tambah Jenjang Baru</span>
                        <span
                            class="max-w-[13rem] text-[11px] font-medium leading-relaxed text-emerald-700/70 dark:text-emerald-300/70">
                            Daftarkan jenjang pendidikan baru untuk Yayasan Babul Hasanah
                        </span>
                        <span
                            class="mt-1 inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-white/80 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:border-emerald-500/30 dark:bg-slate-900/50 dark:text-emerald-300">
                            <i class="fa-solid fa-wand-magic-sparkles text-[9px]"></i> Atur nama, warna, ikon & kepala
                        </span>
                    </a>
                @endif
            </div>
        </section>

        {{-- MODAL KONFIRMASI HAPUS --}}
        <div x-show="hapusTerbuka" x-cloak
            class="fixed inset-0 z-[75] flex items-center justify-center overflow-y-auto bg-slate-950/70 p-4 backdrop-blur-sm"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            @keydown.escape.window="!hapusMemuat && (hapusTerbuka = false)"
            @click.self="!hapusMemuat && (hapusTerbuka = false)" role="dialog" aria-modal="true"
            aria-labelledby="judul-modal-hapus">

            <div class="w-full max-w-md overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl shadow-slate-950/20 dark:border-slate-800 dark:bg-slate-900"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-3 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100">
                <div class="h-1 w-full bg-gradient-to-r from-rose-500 to-orange-400"></div>
                <div class="flex items-start gap-3 border-b border-slate-100 px-6 py-5 dark:border-slate-800">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300">
                        <i class="fa-solid fa-trash-can text-lg"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.16em] text-rose-600 dark:text-rose-400">
                            Konfirmasi Hapus</p>
                        <h3 id="judul-modal-hapus" class="mt-0.5 text-lg font-black text-slate-900 dark:text-white">
                            Hapus Jenjang?</h3>
                    </div>
                </div>

                <div class="space-y-3 px-6 py-5">
                    <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                        Jenjang <b x-text="hapusNama" class="font-black text-slate-900 dark:text-white"></b> akan dihapus
                        permanen. Tindakan ini tidak dapat dibatalkan.
                    </p>
                    <div
                        class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-semibold leading-relaxed text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                        Penghapusan diblokir sistem bila jenjang masih memiliki kelas atau santri aktif. Nonaktifkan jenjang
                        bila masih ingin menyimpan datanya.
                    </div>
                </div>

                <div
                    class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 dark:border-slate-800 sm:flex-row sm:justify-end">
                    <button type="button" @click="!hapusMemuat && (hapusTerbuka = false)" :disabled="hapusMemuat"
                        class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-xs font-bold text-slate-600 transition hover:bg-slate-100 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                        Batal
                    </button>
                    <button type="button" @click="kirimHapus()" :disabled="hapusMemuat"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 text-xs font-black text-white shadow-lg shadow-rose-600/20 transition hover:bg-rose-700 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-70">
                        <i class="fa-solid fa-spinner fa-spin" x-show="hapusMemuat" x-cloak></i>
                        <i class="fa-solid fa-trash-can" x-show="!hapusMemuat" x-cloak></i>
                        <span x-text="hapusMemuat ? 'Menghapus...' : 'Hapus Jenjang'"></span>
                    </button>
                </div>
            </div>
        </div>

        <form method="POST" x-ref="formHapus"
            :action="'{{ url('admin/jenjang') }}/' + encodeURIComponent(hapusSlug)" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </div>
@endsection
