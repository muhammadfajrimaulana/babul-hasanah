@extends('layouts.admin')

@section('title', 'Profil Jenjang')

@section('content')
    @php
        $totalDiubah = array_sum(array_column($daftar, 'diubah'));
        $totalTersembunyi = array_sum(array_column($daftar, 'disembunyikan'));
    @endphp

    <div class="space-y-5 pb-8" x-data="{ cari: '' }">
        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <span class="pointer-events-none absolute -right-10 top-0 h-72 w-24 rotate-[24deg] bg-white/5"></span>
            <span class="pointer-events-none absolute -right-24 -top-24 h-64 w-64 rounded-full bg-emerald-400/10 blur-3xl"></span>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-200">Konten &amp; Informasi</p>
                        <h1 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">Profil Jenjang</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Ubah identitas, logo, banner, dan isi halaman tiap jenjang. Perubahan langsung tampil di
                            halaman publik dan kartu
                            <span class="font-bold text-white">“Jenjang Pendidikan”</span> di beranda.
                        </p>
                        <div class="mt-3 flex flex-wrap gap-2 text-[10px] font-bold">
                            <span class="rounded-full bg-white/10 px-3 py-1 text-emerald-50 ring-1 ring-white/15">
                                {{ count($daftar) }} jenjang
                            </span>
                            <span class="rounded-full bg-white/10 px-3 py-1 text-emerald-50 ring-1 ring-white/15">
                                {{ $totalDiubah }} isian disesuaikan
                            </span>
                            @if ($totalTersembunyi > 0)
                                <span class="rounded-full bg-amber-400/15 px-3 py-1 text-amber-100 ring-1 ring-amber-300/25">
                                    {{ $totalTersembunyi }} section disembunyikan
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('home') }}#jenjang" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                        <i class="fa-solid fa-house"></i> Lihat di Beranda
                    </a>
                    <a href="{{ route('jenjang.index') }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                        <i class="fa-solid fa-up-right-from-square"></i> Daftar Jenjang
                    </a>
                </div>
            </div>
        </section>

        @if (session('success'))
            <div
                class="flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check text-sm text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- PENCARIAN SEDERHANA --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative w-full sm:max-w-xs">
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                <input type="search" x-model="cari" placeholder="Cari jenjang atau kode..."
                    aria-label="Cari jenjang"
                    class="w-full rounded-2xl border border-slate-200 bg-white py-2.5 pl-9 pr-4 text-xs font-medium text-slate-700 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
            </div>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                <i class="fa-solid fa-circle-info mr-1 text-emerald-500"></i>
                Pilih kartu jenjang untuk mengubah konten dan mengunggah gambar.
            </p>
        </div>

        {{-- DAFTAR JENJANG --}}
        <section class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($daftar as $d)
                <article
                    data-cari="{{ strtolower($d['label'].' '.$d['nama'].' '.$d['kode'].' '.$d['slug']) }}"
                    x-show="cari === '' || $el.dataset.cari.includes(cari.toLowerCase())"
                    class="group flex flex-col overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg dark:border-slate-800 dark:bg-slate-900">
                    <div class="relative h-36 overflow-hidden bg-emerald-900">
                        <img src="{{ $d['banner_url'] }}" alt="{{ $d['nama'] }}" loading="lazy"
                            class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/85 via-emerald-950/15 to-emerald-950/10"></div>

                        <span
                            class="absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full bg-black/40 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-white backdrop-blur">
                            <i class="fa-solid {{ $d['ikon'] }}"></i> {{ $d['kode'] }}
                        </span>

                        @if ($d['diubah'] > 0)
                            <span
                                class="absolute right-3 top-3 inline-flex items-center gap-1.5 rounded-full bg-emerald-500/90 px-2.5 py-1 text-[10px] font-bold text-white backdrop-blur">
                                <i class="fa-solid fa-pen text-[9px]"></i> {{ $d['diubah'] }} diubah
                            </span>
                        @else
                            <span
                                class="absolute right-3 top-3 inline-flex items-center gap-1.5 rounded-full bg-white/20 px-2.5 py-1 text-[10px] font-bold text-white backdrop-blur">
                                Bawaan
                            </span>
                        @endif

                        <div class="absolute bottom-3 left-3 right-3 flex items-center gap-3">
                            <span
                                class="grid h-11 w-11 shrink-0 place-items-center overflow-hidden rounded-2xl bg-white/95 p-1.5 shadow-lg ring-1 ring-white/50">
                                @if (! empty($d['logo_url']))
                                    <img src="{{ $d['logo_url'] }}" alt="Logo {{ $d['nama'] }}"
                                        class="h-full w-full object-contain">
                                @else
                                    <i class="fa-solid {{ $d['ikon'] }} text-sm text-emerald-700"></i>
                                @endif
                            </span>
                            <h2 class="min-w-0 text-base font-black leading-tight text-white drop-shadow-sm">
                                {{ $d['nama'] }}
                            </h2>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col p-4 sm:p-5">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                            {{ $d['label'] }}
                        </p>
                        <p class="mt-1.5 line-clamp-2 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                            {{ $d['tagline'] }}
                        </p>

                        @if ($d['disembunyikan'] > 0)
                            <p
                                class="mt-2.5 inline-flex w-fit items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                <i class="fa-solid fa-eye-slash text-[9px]"></i>
                                {{ $d['disembunyikan'] }} section disembunyikan
                            </p>
                        @endif

                        <div class="mt-4 flex items-center gap-2 pt-1">
                            <a href="{{ route('admin.jenjang-profil.edit', $d['slug']) }}"
                                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-700">
                                <i class="fa-solid fa-pen"></i> Ubah Konten
                            </a>
                            <a href="{{ route('jenjang.show', $d['slug']) }}" target="_blank" rel="noopener"
                                title="Lihat halaman publik"
                                aria-label="Lihat halaman publik {{ $d['nama'] }}"
                                class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700 dark:bg-slate-800 dark:text-slate-300">
                                <i class="fa-solid fa-up-right-from-square text-xs"></i>
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <div
                    class="col-span-full rounded-3xl border border-dashed border-slate-200 bg-white p-10 text-center text-xs text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                    <i class="fa-solid fa-graduation-cap mb-3 block text-2xl text-emerald-500"></i>
                    Belum ada jenjang pendidikan yang bisa dikelola.
                </div>
            @endforelse
        </section>
    </div>
@endsection
