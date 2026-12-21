@extends('layouts.admin')

@section('title', 'Data Santri - Pondok Pesantren Babul Hasanah')

@use('App\Support\Akademik')
@use('App\Support\Akses')
@use('App\Support\Jenjang')

@section('content')
    @php
        $user = auth()->user();
        $bisaUbah = $user->bisa('santri.ubah');
        $bisaTambah = $bisaUbah || $user->bisa('santri.tambah');
        $bisaAkses = $bisaUbah || $bisaTambah;
        $bisaSampah = Akses::superAdmin($user);
        $filterAktif = filled($cari ?? null)
            || filled($filterKelas ?? null)
            || (($bisaFilterJenjang ?? false) && filled($filterJenjang ?? null));
        $labelJenjang = ! ($bisaFilterJenjang ?? false)
            ? ($namaJenjangAdmin ?? 'Jenjang saya')
            : (filled($filterJenjang ?? null)
                ? (collect($daftarJenjang)->firstWhere('slug', $filterJenjang)['kode'] ?? $filterJenjang)
                : 'Semua jenjang');
        $labelPeran = Akses::superAdmin($user) ? 'Superadmin Yayasan' : Akses::label($user->role);
        $tahunAjaran = Akademik::tahunAjaranSekarang();
    @endphp

    <div class="w-full space-y-5">

        {{-- HERO --}}
        <section class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6 lg:px-8 lg:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex items-start gap-4">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-people-group"></i>
                    </span>
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-graduation-cap"></i> Data Santri
                        </span>
                        <h1 class="mt-2 text-xl font-black leading-tight tracking-tight sm:text-2xl lg:text-3xl">Data Santri Semua Jenjang</h1>
                        <p class="mt-1.5 max-w-2xl text-[11px] leading-relaxed text-emerald-100/80 sm:text-xs">
                            Kelola data santri aktif dari seluruh jenjang. Santri yang ditandai lulus otomatis masuk ke Data Alumni.
                        </p>
                    </div>
                </div>

                <div class="flex flex-col gap-3 xl:items-end">
                    <div class="flex flex-wrap items-stretch gap-2">
                        <span class="inline-flex max-w-full items-center gap-2 rounded-xl bg-white/10 px-3.5 py-2 text-[11px] font-bold text-white ring-1 ring-white/20">
                            <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-white/10 text-emerald-100">
                                <i class="fa-solid fa-user-shield text-[10px]"></i>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-[9px] font-black uppercase tracking-wider text-emerald-200/70">Akun</span>
                                <span class="block break-words">{{ $labelPeran }} — {{ $user->name }}</span>
                            </span>
                        </span>
                        <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3.5 py-2 text-[11px] font-bold text-white ring-1 ring-white/20">
                            <i class="fa-solid fa-calendar-days text-emerald-200"></i>
                            <span>
                                <span class="block text-[9px] font-black uppercase tracking-wider text-emerald-200/70">Periode</span>
                                Tahun Ajaran {{ $tahunAjaran }}
                            </span>
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap sm:items-center">
                        @if ($bisaTambah)
                            <a href="{{ route('admin.santri.create') }}"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-4 focus:ring-white/20">
                                <i class="fa-solid fa-plus"></i> Tambah Santri
                            </a>
                        @endif
                        @if ($bisaUbah)
                            <button type="button" @click="importModalOpen = true"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-xs font-bold text-white ring-1 ring-white/20 transition hover:bg-white/20 focus:outline-none focus:ring-4 focus:ring-white/20">
                                <i class="fa-solid fa-file-csv"></i> Import CSV
                            </button>
                        @endif
                        @if ($bisaUbah && $bisaSampah)
                            <a href="{{ route('admin.santri.terhapus') }}"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-xs font-bold text-white ring-1 ring-white/20 transition hover:bg-white/20 focus:outline-none focus:ring-4 focus:ring-white/20">
                                <i class="fa-solid fa-trash-arrow-up"></i> Tempat Sampah
                            </a>
                        @endif
                        @unless ($bisaAkses)
                            <span class="inline-flex items-center justify-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-[11px] font-bold text-white ring-1 ring-white/20">
                                <i class="fa-solid fa-eye"></i> Mode monitoring — hanya baca
                            </span>
                        @endunless
                    </div>
                </div>
            </div>
        </section>

        @include('dashboard.akademik._peringatan-jenjang')

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div class="flex flex-col gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300 sm:flex-row sm:items-center sm:justify-between">
                <span class="flex items-center gap-2.5">
                    <i class="fa-solid fa-circle-check text-sm text-emerald-600 dark:text-emerald-400"></i>
                    {{ session('success') }}
                </span>
                @if (session('wa_link'))
                    <a href="{{ session('wa_link') }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-1.5 self-start rounded-xl bg-emerald-600 px-3.5 py-2 text-[11px] font-bold text-white transition hover:bg-emerald-700 sm:self-center">
                        <i class="fa-brands fa-whatsapp"></i> Kirim akun ke wali {{ session('nama_santri') }}
                    </a>
                @endif
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-center gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-triangle-exclamation text-sm text-rose-600 dark:text-rose-400"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if (session('import_errors'))
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2 font-black">
                    <i class="fa-solid fa-list-check"></i> Baris yang dilewati saat import:
                </p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach (session('import_errors') as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- KARTU JENJANG --}}
        <section class="space-y-3">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="flex items-center gap-2 text-sm font-black text-slate-900 dark:text-white">
                        <i class="fa-solid fa-layer-group text-emerald-600 dark:text-emerald-400"></i>
                        Ringkasan Santri per Jenjang
                    </h2>
                    <p class="mt-0.5 text-[10px] text-slate-400">Klik kartu jenjang untuk memfilter tabel secara cepat.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[10px] font-black text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                    <i class="fa-solid fa-users text-[9px]"></i>
                    Total {{ number_format($totalJenjang, 0, ',', '.') }} santri aktif
                </span>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($ringkasanJenjang as $j)
                    <a href="{{ route('admin.santri.index', array_filter(['jenjang' => $j['slug'], 'q' => $cari])) }}"
                        class="group relative overflow-hidden rounded-2xl border bg-white p-3.5 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md dark:bg-slate-900 sm:p-4 {{ $j['aktif'] ? 'border-emerald-500 ring-2 ring-emerald-500/20 dark:border-emerald-500 dark:ring-emerald-500/20' : 'border-slate-200 dark:border-slate-800' }}">
                        <div class="flex items-start justify-between gap-2">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-sm text-emerald-700 ring-1 ring-emerald-100 transition group-hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                <i class="fa-solid {{ $j['ikon'] }}"></i>
                            </span>
                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[9px] font-black uppercase tracking-wider text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">{{ $j['kode'] }}</span>
                        </div>
                        <p class="mt-3 truncate text-[11px] font-bold text-slate-500 dark:text-slate-400" title="{{ $j['nama'] }}">{{ $j['nama'] }}</p>
                        <p class="mt-0.5 text-xl font-black text-slate-900 dark:text-white sm:text-2xl">
                            {{ number_format($j['jumlah'], 0, ',', '.') }}
                            <span class="text-[10px] font-bold text-slate-400">Santri</span>
                        </p>
                        @if ($j['aktif'])
                            <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-emerald-600 px-2 py-0.5 text-[9px] font-black text-white">
                                <i class="fa-solid fa-circle-check"></i> Filter aktif
                            </span>
                        @else
                            <span class="mt-2 inline-flex items-center gap-1 text-[9px] font-bold text-emerald-600 opacity-0 transition group-hover:opacity-100 dark:text-emerald-400">
                                <i class="fa-solid fa-arrow-right text-[8px]"></i> Lihat jenjang
                            </span>
                        @endif
                    </a>
                @endforeach

                <div class="relative overflow-hidden rounded-2xl border border-emerald-800/20 bg-gradient-to-br from-emerald-800 via-emerald-900 to-slate-900 p-3.5 text-white shadow-sm sm:p-4">
                    <div class="pointer-events-none absolute -right-10 -top-10 h-28 w-28 rounded-full bg-emerald-300/20 blur-2xl"></div>
                    <div class="relative flex items-start justify-between gap-2">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white/10 text-sm ring-1 ring-white/20">
                            <i class="fa-solid fa-users"></i>
                        </span>
                        <span class="rounded-full bg-white/10 px-2 py-0.5 text-[9px] font-black uppercase tracking-wider text-emerald-100 ring-1 ring-white/15">Semua</span>
                    </div>
                    <p class="relative mt-3 text-[11px] font-bold text-emerald-100/80">Total Santri Aktif</p>
                    <p class="relative mt-0.5 text-xl font-black sm:text-2xl">
                        {{ number_format($totalJenjang, 0, ',', '.') }}
                        <span class="text-[10px] font-bold text-emerald-200/80">Santri</span>
                    </p>
                    <span class="relative mt-2 inline-flex items-center gap-1 text-[9px] font-bold text-emerald-200/80">
                        <i class="fa-solid fa-building-columns text-[8px]"></i> Seluruh jenjang
                    </span>
                </div>
            </div>
        </section>

        {{-- FILTER (ringkas) --}}
        <form method="GET" action="{{ route('admin.santri.index') }}"
            class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-2 lg:flex-row lg:items-center">
                <div class="relative min-w-0 flex-1">
                    <label for="q" class="sr-only">Cari Santri</label>
                    <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-400"></i>
                    <input id="q" type="text" name="q" value="{{ $cari ?? '' }}"
                        placeholder="Cari nama, NIS, kelas, wali..."
                        class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-8 pr-3 text-[11px] font-semibold text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                </div>

                @if ($bisaFilterJenjang ?? false)
                    <div class="relative w-full lg:w-48 lg:shrink-0">
                        <label for="jenjang" class="sr-only">Jenjang</label>
                        <i class="fa-solid fa-layer-group pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-400"></i>
                        <select id="jenjang" name="jenjang"
                            class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-8 pr-7 text-[11px] font-semibold text-slate-700 transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                            <option value="">Semua Jenjang</option>
                            @foreach ($daftarJenjang as $j)
                                <option value="{{ $j['slug'] }}" @selected(($filterJenjang ?? '') === $j['slug'])>
                                    {{ $j['kode'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="jenjang" value="{{ $filterJenjang }}">
                    <div class="flex h-10 w-full items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 text-[11px] font-bold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300 lg:w-48 lg:shrink-0">
                        <i class="fa-solid fa-lock text-[10px]"></i>
                        <span class="truncate">{{ $namaJenjangAdmin }}</span>
                    </div>
                @endif

                <div class="relative w-full lg:w-36 lg:shrink-0">
                    <label for="kelas" class="sr-only">Kelas</label>
                    <i class="fa-solid fa-users pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-400"></i>
                    <select id="kelas" name="kelas"
                        class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-8 pr-7 text-[11px] font-semibold text-slate-700 transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                        <option value="">Semua Kelas</option>
                        @foreach ($daftarKelas as $kelas)
                            <option value="{{ $kelas }}" @selected(($filterKelas ?? '') === $kelas)>{{ $kelas }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2 lg:shrink-0">
                    <a href="{{ route('admin.santri.index') }}" title="Reset filter" aria-label="Reset filter"
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-slate-200 text-slate-500 transition hover:border-emerald-300 hover:bg-emerald-50/50 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                        <i class="fa-solid fa-rotate-left text-[11px]"></i>
                    </a>
                    <button type="submit"
                        class="inline-flex h-10 flex-1 items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-4 text-[11px] font-black text-white transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-500/20 lg:flex-none">
                        <i class="fa-solid fa-filter text-[10px]"></i> Terapkan
                    </button>
                </div>
            </div>

            @if ($filterAktif)
                <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 border-t border-slate-100 pt-2 text-[10px] font-bold text-slate-500 dark:border-slate-800 dark:text-slate-400">
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid fa-filter text-[8px]"></i> Filter aktif
                    </span>
                    <span>Jenjang: <b class="text-slate-700 dark:text-slate-200">{{ $labelJenjang }}</b></span>
                    @if (filled($filterKelas ?? null))
                        <span>· Kelas: <b class="text-slate-700 dark:text-slate-200">{{ $filterKelas }}</b></span>
                    @endif
                    @if (filled($cari ?? null))
                        <span>· Kata kunci: <b class="text-slate-700 dark:text-slate-200">{{ $cari }}</b></span>
                    @endif
                </div>
            @endif
        </form>

        {{-- LULUSKAN MASSAL --}}
        @if ($kelulusanSiap && $bisaUbah)
            <form id="form-luluskan-massal" action="{{ route('admin.santri.luluskan-massal') }}" method="POST" class="hidden">
                @csrf
                <input type="hidden" name="tahun_lulus" id="lulus-massal-tahun">
                <div id="lulus-massal-ids"></div>
            </form>
            <details class="rounded-3xl border border-emerald-200/80 bg-gradient-to-r from-emerald-50 via-white to-emerald-50/60 p-4 shadow-sm dark:border-emerald-500/20 dark:from-emerald-500/10 dark:via-slate-900 dark:to-emerald-500/10 sm:p-5">
                <summary class="flex cursor-pointer list-none flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <span class="flex items-start gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200/70 dark:bg-emerald-500/20 dark:text-emerald-300 dark:ring-emerald-500/20">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-[11px] font-black uppercase tracking-wider text-emerald-800 dark:text-emerald-300">Luluskan Massal</span>
                            <span class="mt-0.5 block text-[11px] leading-relaxed text-emerald-900/70 dark:text-emerald-200/70">
                                Centang santri pada kolom NIS, lalu tentukan tahun lulus. Data alumni dibuat otomatis.
                            </span>
                        </span>
                    </span>
                    <span class="inline-flex shrink-0 items-center self-start rounded-xl border border-emerald-200 bg-white px-3 py-1.5 text-[10px] font-black text-emerald-700 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300 sm:self-center">
                        Terpilih: <span id="jumlah-dipilih" class="ml-1 font-black">0</span>
                    </span>
                </summary>
                <div class="mt-4 flex flex-col gap-2 border-t border-emerald-100 pt-4 dark:border-emerald-500/20 sm:flex-row sm:flex-wrap sm:items-center">
                    <label for="tahun-lulus-massal" class="text-[10px] font-bold text-emerald-800 dark:text-emerald-300">Tahun lulus</label>
                    <input id="tahun-lulus-massal" type="number" min="1998" max="{{ now()->year + 1 }}"
                        value="{{ now()->year }}"
                        class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2.5 text-base font-bold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-white sm:w-28 sm:py-2 sm:text-xs">
                    <button type="button" onclick="luluskanMassal()"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-[11px] font-black text-white transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 sm:w-auto">
                        <i class="fa-solid fa-graduation-cap"></i> Proses yang Dipilih
                    </button>
                    <p class="text-[10px] text-emerald-700/70 dark:text-emerald-300/70">Terpilih: <span id="jumlah-dipilih-mobile" class="font-black">0</span> santri</p>
                </div>
            </details>
        @endif

        {{-- TABEL DATA SANTRI --}}
        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                        <i class="fa-solid fa-table-list"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">Data Santri</h3>
                        <p class="text-[10px] text-slate-400">
                            {{ $labelJenjang }}
                            @if (filled($filterKelas ?? null))
                                · Kelas {{ $filterKelas }}
                            @endif
                        </p>
                    </div>
                </div>
                <span class="self-start rounded-full bg-emerald-50 px-3 py-1 text-[10px] font-black text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20 sm:self-center">
                    Menampilkan {{ $santris->count() }} dari {{ $santris->total() }} data
                </span>
            </div>

            {{-- TABEL DESKTOP --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="w-full min-w-[1040px] border-collapse text-left text-xs">
                    <thead class="bg-slate-50/90 text-[10px] uppercase tracking-wider text-slate-400 dark:bg-slate-800/60">
                        <tr class="border-b border-slate-100 dark:border-slate-800">
                            <th class="px-4 py-3 font-extrabold">NIS</th>
                            <th class="px-4 py-3 font-extrabold">Nama Santri</th>
                            <th class="px-4 py-3 font-extrabold">Jenjang</th>
                            <th class="px-4 py-3 font-extrabold">Kelas</th>
                            <th class="px-4 py-3 font-extrabold">Jenis Kelamin</th>
                            <th class="px-4 py-3 font-extrabold">Wali Santri</th>
                            <th class="px-4 py-3 text-center font-extrabold">Status</th>
                            <th class="px-4 py-3 text-right font-extrabold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-slate-800 dark:text-slate-300">
                        @forelse ($santris as $santri)
                            @php
                                $p = $santri->pendaftaranOnline ?? null;
                                $jenjangInfo = Jenjang::cari(Jenjang::normalisasi($santri->jenjang_pendidikan));
                                $kodeJenjang = $jenjangInfo['kode'] ?? ($santri->jenjang_pendidikan ?: '-');
                                $namaWali = $santri->nama_wali ?: ($p->nama_ortu_wali ?? ($santri->user->name ?? '-'));
                                $statusKeluar = $santri->status_kelulusan;
                                $inisantri = mb_strtoupper(mb_substr($santri->nama_lengkap ?? '?', 0, 1));
                            @endphp
                            <tr class="transition hover:bg-emerald-50/50 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2">
                                        @if ($kelulusanSiap && ! $santri->sudah_lulus && $bisaUbah)
                                            <input type="checkbox" name="pilih_santri[]" value="{{ $santri->id }}"
                                                onchange="hitungDipilih()" aria-label="Pilih {{ $santri->nama_lengkap }}"
                                                class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                        @endif
                                        <span class="font-mono text-[11px] font-bold text-slate-700 dark:text-slate-200">{{ $santri->nomor_induk ?: '-' }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                            {{ $inisantri }}
                                        </span>
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.santri.detail', $santri->id) }}"
                                                class="block max-w-[220px] truncate text-xs font-black text-slate-900 hover:text-emerald-700 hover:underline dark:text-white dark:hover:text-emerald-300">
                                                {{ $santri->nama_lengkap ?: '-' }}
                                            </a>
                                            <p class="mt-0.5 font-mono text-[10px] text-slate-400">{{ $santri->nomor_induk ?: 'Tanpa NIS' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-black text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                        {{ $kodeJenjang }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-xs font-bold text-slate-700 dark:text-slate-200">{{ $santri->kelas ?: '-' }}</td>
                                <td class="px-4 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                                    {{ $santri->jenis_kelamin ? $santri->labelJenisKelamin() : '-' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="max-w-[200px] truncate text-xs font-semibold text-slate-700 dark:text-slate-200" title="{{ $namaWali }}">{{ $namaWali }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if ($kelulusanSiap && $santri->sudah_lulus)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-2.5 py-1 text-[10px] font-black text-white">
                                            <i class="fa-solid fa-graduation-cap text-[9px]"></i> Lulus
                                        </span>
                                    @elseif ($statusKeluar === \App\Models\Santri::STATUS_KELUAR)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-black text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                            <i class="fa-solid fa-user-slash text-[9px]"></i> Keluar
                                        </span>
                                    @elseif ($statusKeluar === \App\Models\Santri::STATUS_ARSIP)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-black text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            <i class="fa-solid fa-box-archive text-[9px]"></i> Arsip
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                            <i class="fa-solid fa-circle-check text-[9px]"></i> Aktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <button type="button" data-tombol-aksi onclick="toggleMenuAksi(event, '{{ $santri->id }}')"
                                        aria-haspopup="true" aria-label="Buka menu aksi {{ $santri->nama_lengkap }}"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[10px] font-black text-slate-600 shadow-sm transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-emerald-500/40 dark:hover:text-emerald-300">
                                        Aksi <i class="fa-solid fa-chevron-down text-[8px]"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-14 text-center">
                                    <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                        <i class="fa-solid fa-user-slash text-lg"></i>
                                    </span>
                                    <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">Belum ada santri ditampilkan</p>
                                    <p class="mt-1 text-[11px] text-slate-400">
                                        {{ $filterAktif ? 'Coba ubah filter jenjang, kelas, atau kata kunci.' : 'Data santri belum tersimpan di database.' }}
                                    </p>
                                    @if ($filterAktif)
                                        <a href="{{ route('admin.santri.index') }}"
                                            class="mt-4 inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-800">
                                            <i class="fa-solid fa-rotate-left"></i> Reset filter
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- KARTU MOBILE --}}
            <div class="lg:hidden">
                @if ($kelulusanSiap && $bisaUbah)
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 dark:border-slate-800">
                        <label class="inline-flex min-h-11 items-center gap-2 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            <input type="checkbox" onclick="pilihSemuaSantri(this)"
                                class="pilih-semua-santri h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            Pilih semua
                        </label>
                        <span class="text-[10px] font-bold text-slate-400">
                            Terpilih: <span id="jumlah-dipilih-mobile-2" class="font-black text-emerald-600 dark:text-emerald-400">0</span>
                        </span>
                    </div>
                @endif

                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($santris as $santri)
                        @php
                            $p = $santri->pendaftaranOnline ?? null;
                            $jenjangInfo = Jenjang::cari(Jenjang::normalisasi($santri->jenjang_pendidikan));
                            $kodeJenjang = $jenjangInfo['kode'] ?? ($santri->jenjang_pendidikan ?: '-');
                            $namaWali = $santri->nama_wali ?: ($p->nama_ortu_wali ?? ($santri->user->name ?? '-'));
                            $statusKeluar = $santri->status_kelulusan;
                            $inisantri = mb_strtoupper(mb_substr($santri->nama_lengkap ?? '?', 0, 1));
                        @endphp
                        <article class="space-y-3 p-4 sm:p-5">
                            <div class="flex items-start gap-3">
                                @if ($kelulusanSiap && ! $santri->sudah_lulus && $bisaUbah)
                                    <input type="checkbox" name="pilih_santri[]" value="{{ $santri->id }}"
                                        onchange="hitungDipilih()" aria-label="Pilih {{ $santri->nama_lengkap }}"
                                        class="mt-2 h-4 w-4 shrink-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                @endif
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                    {{ $inisantri }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('admin.santri.detail', $santri->id) }}"
                                        class="block truncate text-sm font-black text-slate-900 hover:text-emerald-700 hover:underline dark:text-white dark:hover:text-emerald-300">
                                        {{ $santri->nama_lengkap ?: '-' }}
                                    </a>
                                    <p class="mt-0.5 font-mono text-[10px] text-slate-400">{{ $santri->nomor_induk ?: 'Tanpa NIS' }}</p>
                                </div>
                                @if ($kelulusanSiap && $santri->sudah_lulus)
                                    <span class="shrink-0 rounded-full bg-emerald-600 px-2.5 py-1 text-[10px] font-black text-white">Lulus</span>
                                @elseif ($statusKeluar === \App\Models\Santri::STATUS_KELUAR)
                                    <span class="shrink-0 rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-black text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">Keluar</span>
                                @elseif ($statusKeluar === \App\Models\Santri::STATUS_ARSIP)
                                    <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-black text-slate-600 dark:bg-slate-800 dark:text-slate-300">Arsip</span>
                                @else
                                    <span class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">Aktif</span>
                                @endif
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-[10px]">
                                <div class="rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3 py-2 dark:border-emerald-500/15 dark:bg-emerald-500/5">
                                    <p class="font-black uppercase tracking-wider text-emerald-700/80 dark:text-emerald-400/80">Jenjang</p>
                                    <p class="mt-0.5 font-bold text-slate-800 dark:text-slate-100">{{ $kodeJenjang }}</p>
                                </div>
                                <div class="rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3 py-2 dark:border-emerald-500/15 dark:bg-emerald-500/5">
                                    <p class="font-black uppercase tracking-wider text-emerald-700/80 dark:text-emerald-400/80">Kelas</p>
                                    <p class="mt-0.5 font-bold text-slate-800 dark:text-slate-100">{{ $santri->kelas ?: '-' }}</p>
                                </div>
                                <div class="rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3 py-2 dark:border-emerald-500/15 dark:bg-emerald-500/5">
                                    <p class="font-black uppercase tracking-wider text-emerald-700/80 dark:text-emerald-400/80">Jenis Kelamin</p>
                                    <p class="mt-0.5 font-bold text-slate-800 dark:text-slate-100">{{ $santri->jenis_kelamin ? $santri->labelJenisKelamin() : '-' }}</p>
                                </div>
                                <div class="rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3 py-2 dark:border-emerald-500/15 dark:bg-emerald-500/5">
                                    <p class="font-black uppercase tracking-wider text-emerald-700/80 dark:text-emerald-400/80">Wali Santri</p>
                                    <p class="mt-0.5 truncate font-bold text-slate-800 dark:text-slate-100">{{ $namaWali }}</p>
                                </div>
                            </div>

                            <button type="button" data-tombol-aksi onclick="toggleMenuAksi(event, '{{ $santri->id }}')"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-black text-slate-600 shadow-sm transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-emerald-500/40 dark:hover:text-emerald-300">
                                <i class="fa-solid fa-ellipsis"></i> Aksi
                            </button>
                        </article>
                    @empty
                        <div class="px-5 py-14 text-center">
                            <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                <i class="fa-solid fa-user-slash text-lg"></i>
                            </span>
                            <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">Belum ada santri ditampilkan</p>
                            <p class="mt-1 text-[11px] text-slate-400">
                                {{ $filterAktif ? 'Coba ubah filter jenjang, kelas, atau kata kunci.' : 'Data santri belum tersimpan di database.' }}
                            </p>
                            @if ($filterAktif)
                                <a href="{{ route('admin.santri.index') }}"
                                    class="mt-4 inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-800">
                                    <i class="fa-solid fa-rotate-left"></i> Reset filter
                                </a>
                            @endif
                        </div>
                    @endforelse
                </div>
            </div>

            @if (method_exists($santris, 'links'))
                <div class="custom-scrollbar overflow-x-auto border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                    {{ $santris->links() }}
                </div>
            @endif
        </section>

        {{-- MODAL IMPORT CSV --}}
        <div x-show="importModalOpen" x-cloak
            class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/70 p-4 backdrop-blur-sm"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            @keydown.escape.window="importModalOpen = false" @click.self="importModalOpen = false"
            role="dialog" aria-modal="true" aria-labelledby="judul-import">

            <div class="custom-scrollbar relative max-h-[90vh] w-full max-w-md overflow-y-auto rounded-3xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="translate-y-3 scale-95 opacity-0"
                x-transition:enter-end="translate-y-0 scale-100 opacity-100" @click.away="importModalOpen = false">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-file-csv text-lg"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 id="judul-import" class="text-sm font-black text-slate-900 dark:text-white">Import Data Santri</h3>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400">Unggah file .csv maksimal 5 MB.</p>
                    </div>
                    <button type="button" @click="importModalOpen = false" aria-label="Tutup"
                        class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form action="{{ route('admin.santri.import') }}" method="POST" enctype="multipart/form-data"
                    class="space-y-4 px-5 py-5 sm:px-6">
                    @csrf
                    <div class="space-y-2">
                        <label for="file-import" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Pilih berkas CSV</label>
                        <input id="file-import" type="file" name="file_excel" accept=".csv, .txt, text/csv" required
                            class="w-full rounded-xl border border-slate-200 text-base text-slate-500 file:mr-4 file:rounded-xl file:border-0 file:bg-emerald-50 file:px-4 file:py-2.5 file:text-xs file:font-bold file:text-emerald-700 hover:file:bg-emerald-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:file:bg-emerald-950/50 dark:file:text-emerald-400 sm:text-xs">
                        <p class="text-[10px] leading-relaxed text-slate-400">
                            Baris yang tidak valid dilewati dan akan dilaporkan setelah proses selesai.
                        </p>
                    </div>

                    <div class="flex items-center justify-between gap-3 rounded-2xl bg-slate-50 px-3 py-3 text-xs dark:bg-slate-800/50">
                        <span class="text-slate-600 dark:text-slate-400">Butuh format acuan?</span>
                        <a href="{{ route('admin.santri.template') }}"
                            class="inline-flex items-center gap-1.5 font-bold text-emerald-700 hover:underline dark:text-emerald-400">
                            <i class="fa-solid fa-download"></i> Unduh template
                        </a>
                    </div>

                    <div class="flex gap-2 pt-1">
                        <button type="button" @click="importModalOpen = false"
                            class="flex-1 rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                            Batal
                        </button>
                        <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white shadow-lg shadow-emerald-700/20 transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                            <i class="fa-solid fa-upload"></i> Proses Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MENU AKSI FLOATING (SATU PER SANTRI) --}}
    @foreach ($santris as $santri)
        @php
            $statusKeluar = $santri->status_kelulusan;
            $aktifkanArsip = $kelulusanSiap
                && ! $santri->sudah_lulus
                && $statusKeluar !== \App\Models\Santri::STATUS_KELUAR
                && $statusKeluar !== \App\Models\Santri::STATUS_ARSIP;
        @endphp
        <div id="aksi-menu-{{ $santri->id }}" data-menu-aksi role="menu" aria-label="Aksi {{ $santri->nama_lengkap }}"
            class="fixed z-[90] hidden w-56 overflow-hidden rounded-2xl border border-slate-200 bg-white py-1.5 shadow-2xl shadow-slate-900/20 dark:border-slate-700 dark:bg-slate-900">
            <p class="truncate border-b border-slate-100 px-3.5 py-2 text-[10px] font-black uppercase tracking-wider text-slate-400 dark:border-slate-800">
                {{ $santri->nama_lengkap ?: 'Santri' }}
            </p>
            <a href="{{ route('admin.santri.detail', $santri->id) }}" role="menuitem"
                class="flex items-center gap-2.5 px-3.5 py-2 text-[11px] font-bold text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700 dark:text-slate-300 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                <i class="fa-solid fa-eye w-4 text-center text-[10px] text-emerald-600"></i> Lihat Detail
            </a>
            @if ($bisaUbah)
                <a href="{{ route('admin.santri.edit', $santri->id) }}" role="menuitem"
                    class="flex items-center gap-2.5 px-3.5 py-2 text-[11px] font-bold text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700 dark:text-slate-300 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                    <i class="fa-solid fa-pen-to-square w-4 text-center text-[10px] text-emerald-600"></i> Edit Data
                </a>
                <a href="{{ route('admin.santri.edit', $santri->id) }}#kelas" role="menuitem"
                    class="flex items-center gap-2.5 px-3.5 py-2 text-[11px] font-bold text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700 dark:text-slate-300 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                    <i class="fa-solid fa-right-left w-4 text-center text-[10px] text-emerald-600"></i> Pindah Kelas
                </a>
            @else
                <span class="flex cursor-not-allowed items-center gap-2.5 px-3.5 py-2 text-[11px] font-bold text-slate-300 dark:text-slate-600">
                    <i class="fa-solid fa-pen-to-square w-4 text-center text-[10px]"></i> Edit Data
                </span>
                <span class="flex cursor-not-allowed items-center gap-2.5 px-3.5 py-2 text-[11px] font-bold text-slate-300 dark:text-slate-600">
                    <i class="fa-solid fa-right-left w-4 text-center text-[10px]"></i> Pindah Kelas
                </span>
            @endif
            <a href="{{ route('admin.akademik.nilai.detail', ['santri' => $santri]) }}" role="menuitem"
                class="flex items-center gap-2.5 px-3.5 py-2 text-[11px] font-bold text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700 dark:text-slate-300 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                <i class="fa-solid fa-book-open-reader w-4 text-center text-[10px] text-emerald-600"></i> Lihat Nilai
            </a>
            <a href="{{ route('admin.akademik.transkrip.show', ['santri' => $santri]) }}" role="menuitem"
                class="flex items-center gap-2.5 px-3.5 py-2 text-[11px] font-bold text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700 dark:text-slate-300 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                <i class="fa-solid fa-file-lines w-4 text-center text-[10px] text-emerald-600"></i> Lihat Transkrip
            </a>
            @if ($bisaUbah)
                <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                @if ($aktifkanArsip)
                    <form method="POST" action="{{ route('admin.santri.arsipkan', $santri->id) }}"
                        onsubmit="return confirm('Nonaktifkan santri {{ $santri->nama_lengkap }}? Status akan ditandai Keluar / Berhenti dan riwayat tetap tersimpan.')">
                        @csrf
                        <input type="hidden" name="status" value="keluar">
                        <input type="hidden" name="alasan" value="Dinonaktifkan dari halaman Data Santri.">
                        <button type="submit" role="menuitem"
                            class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-[11px] font-bold text-slate-600 transition hover:bg-amber-50 hover:text-amber-700 dark:text-slate-300 dark:hover:bg-amber-500/10 dark:hover:text-amber-300">
                            <i class="fa-solid fa-user-slash w-4 text-center text-[10px] text-amber-600"></i> Nonaktifkan
                        </button>
                    </form>
                @endif
                <form method="POST" action="{{ route('admin.santri.destroy', $santri->id) }}"
                    onsubmit="return confirm('Pindahkan data santri ini ke Tempat Sampah? Riwayat tetap tersimpan dan dapat dipulihkan Superadmin.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-[11px] font-bold text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10">
                        <i class="fa-solid fa-trash-can w-4 text-center text-[10px]"></i> Hapus
                    </button>
                </form>
            @endif
        </div>
    @endforeach

    <script>
        function tutupSemuaMenuAksi() {
            document.querySelectorAll('[data-menu-aksi]').forEach(function (menu) {
                menu.classList.add('hidden');
            });
        }

        function toggleMenuAksi(event, id) {
            event.stopPropagation();
            const menu = document.getElementById('aksi-menu-' + id);
            if (!menu) return;

            const sudahBuka = !menu.classList.contains('hidden');
            tutupSemuaMenuAksi();
            if (sudahBuka) return;

            menu.classList.remove('hidden');

            const lebar = menu.offsetWidth || 224;
            const tinggi = menu.offsetHeight || 300;
            const rect = event.currentTarget.getBoundingClientRect();

            let kiri = rect.right - lebar;
            if (kiri < 8) kiri = 8;
            if (kiri + lebar > window.innerWidth - 8) kiri = window.innerWidth - lebar - 8;

            let atas = rect.bottom + 6;
            if (atas + tinggi > window.innerHeight - 8) {
                atas = Math.max(8, rect.top - tinggi - 6);
            }

            menu.style.left = kiri + 'px';
            menu.style.top = atas + 'px';
        }

        document.addEventListener('click', function (event) {
            if (event.target.closest('[data-menu-aksi]')) return;
            if (event.target.closest('[data-tombol-aksi]')) return;
            tutupSemuaMenuAksi();
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') tutupSemuaMenuAksi();
        });

        document.addEventListener('scroll', function (event) {
            if (!event.target.closest || !event.target.closest('[data-menu-aksi]')) {
                tutupSemuaMenuAksi();
            }
        }, true);

        window.addEventListener('resize', tutupSemuaMenuAksi);

        @if ($kelulusanSiap && $bisaUbah)
            function checkboxTerlihat() {
                return Array.from(document.querySelectorAll('input[name="pilih_santri[]"]')).filter(function (cb) {
                    return cb.offsetParent !== null;
                });
            }

            function hitungDipilih() {
                const semua = checkboxTerlihat();
                const jumlah = semua.filter(function (cb) {
                    return cb.checked;
                }).length;

                ['jumlah-dipilih', 'jumlah-dipilih-mobile', 'jumlah-dipilih-mobile-2'].forEach(function (id) {
                    const penanda = document.getElementById(id);
                    if (penanda) penanda.textContent = jumlah;
                });

                document.querySelectorAll('.pilih-semua-santri').forEach(function (cb) {
                    cb.checked = semua.length > 0 && jumlah === semua.length;
                });
            }

            function pilihSemuaSantri(checkbox) {
                checkboxTerlihat().forEach(function (cb) {
                    cb.checked = checkbox.checked;
                });
                hitungDipilih();
            }

            function luluskanMassal() {
                const terpilih = checkboxTerlihat()
                    .filter(function (cb) {
                        return cb.checked;
                    })
                    .map(function (cb) {
                        return cb.value;
                    });

                if (terpilih.length === 0) {
                    alert('Pilih minimal satu santri yang belum lulus.');
                    return;
                }

                const tahun = document.getElementById('tahun-lulus-massal').value.trim();
                if (!/^\d{4}$/.test(tahun) || Number(tahun) < 1998 || Number(tahun) > {{ now()->year + 1 }}) {
                    alert('Tahun lulus tidak valid.');
                    return;
                }

                const wadah = document.getElementById('lulus-massal-ids');
                wadah.innerHTML = '';
                terpilih.forEach(function (id) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = id;
                    wadah.appendChild(input);
                });

                document.getElementById('lulus-massal-tahun').value = tahun;

                if (confirm('Tandai ' + terpilih.length + ' santri sebagai LULUS dan buat akun alumni mereka?')) {
                    document.getElementById('form-luluskan-massal').submit();
                }
            }
        @endif
    </script>
@endsection
