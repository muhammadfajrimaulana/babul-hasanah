@extends('layouts.admin')

@section('title', 'Notifikasi - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-100 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
    @endphp

    <div class="space-y-6 pb-8" x-data="{ filter: 'semua' }">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-10 bottom-4 text-[150px] leading-none text-white/5">
                <i class="fa-solid fa-bell"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-bell"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                Pusat Informasi
                            </span>
                            @if ($belumDibaca > 0)
                                <span
                                    class="rounded-full border border-rose-300/30 bg-rose-400/20 px-3 py-1 text-[10px] font-black text-rose-50">
                                    <i class="fa-solid fa-circle mr-1 text-[7px]"></i> {{ $belumDibaca }} baru
                                </span>
                            @else
                                <span
                                    class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                    <i class="fa-solid fa-check mr-1"></i> Semua terbaca
                                </span>
                            @endif
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Notifikasi</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Pantau aktivitas terbaru dari pendaftaran, berita, info harian, pengumuman, akademik, prestasi, dan izin pulang.
                            Klik notifikasi untuk membuka modul terkait.
                        </p>
                    </div>
                </div>

                @if ($belumDibaca > 0)
                    <form method="POST" action="{{ route('admin.notifikasi.dibaca') }}">
                        @csrf
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50">
                            <i class="fa-solid fa-check-double"></i> Tandai semua dibaca
                        </button>
                    </form>
                @endif
            </div>
        </section>

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mt-0.5 shrink-0 text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- RINGKASAN PER JENIS --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
            <button type="button" @click="filter = 'semua'"
                class="rounded-2xl border p-3 text-left transition"
                :class="filter === 'semua'
                    ? 'border-emerald-400 bg-emerald-50 ring-2 ring-emerald-400/30 dark:border-emerald-500/50 dark:bg-emerald-500/10'
                    : 'border-slate-100 bg-white hover:border-emerald-200 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-500/30'">
                <div class="flex items-center gap-1.5 text-slate-400 dark:text-slate-500">
                    <i class="fa-solid fa-layer-group text-[10px]"></i>
                    <span class="truncate text-[9px] font-black uppercase tracking-wider">Semua</span>
                </div>
                <p class="mt-1 text-lg font-black text-slate-900 dark:text-white">{{ $daftar->count() }}</p>
            </button>

            @foreach ($perJenis as $jenis)
                <button type="button" @click="filter = '{{ $jenis['jenis'] }}'"
                    class="rounded-2xl border p-3 text-left transition"
                    :class="filter === '{{ $jenis['jenis'] }}'
                        ? 'border-emerald-400 bg-emerald-50 ring-2 ring-emerald-400/30 dark:border-emerald-500/50 dark:bg-emerald-500/10'
                        : 'border-slate-100 bg-white hover:border-emerald-200 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-500/30'">
                    <div class="flex items-center gap-1.5 text-slate-400 dark:text-slate-500">
                        <i class="fa-solid {{ $jenis['ikon'] }} text-[10px]"></i>
                        <span class="truncate text-[9px] font-black uppercase tracking-wider">{{ $jenis['label'] }}</span>
                    </div>
                    <p class="mt-1 flex items-baseline gap-1.5 text-lg font-black text-slate-900 dark:text-white">
                        {{ $jenis['jumlah'] }}
                        @if ($jenis['baru'] > 0)
                            <span class="text-[9px] font-bold text-rose-500">{{ $jenis['baru'] }} baru</span>
                        @endif
                    </p>
                </button>
            @endforeach
        </div>

        {{-- DAFTAR --}}
        <section class="{{ $card }} overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3.5 dark:border-slate-800 sm:px-5">
                <div class="flex items-center gap-2.5">
                    <span
                        class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-clock-rotate-left text-xs"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Aktivitas Terbaru</h2>
                        <p class="text-[10px] text-slate-400">Terakhir dibaca:
                            {{ $dibacaPada->locale('id')->diffForHumans() }}
                        </p>
                    </div>
                </div>
                <button type="button" @click="filter = 'semua'" x-show="filter !== 'semua'" x-cloak
                    class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-[10px] font-bold text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                    Tampilkan semua
                </button>
            </div>

            @forelse ($daftar as $item)
                <a href="{{ $item['url'] }}" x-show="filter === 'semua' || filter === '{{ $item['jenis'] }}'"
                    class="flex items-start gap-3 border-b border-slate-100 px-4 py-3.5 transition last:border-b-0 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/60 sm:px-5">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl {{ $item['warna'] }}">
                        <i class="fa-solid {{ $item['ikon'] }} text-xs"></i>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-black text-slate-900 dark:text-white">{{ $item['judul'] }}</span>
                            @if ($item['baru'])
                                <span
                                    class="rounded-full bg-rose-50 px-2 py-0.5 text-[9px] font-black uppercase tracking-wider text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                                    Baru
                                </span>
                            @endif
                        </span>
                        <span class="mt-0.5 block text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                            {{ $item['label'] }} &middot; {{ $item['waktu_label'] }}
                        </span>
                        @if ($item['keterangan'] !== '')
                            <span class="mt-0.5 block text-[10px] text-slate-400 dark:text-slate-500">
                                {{ $item['keterangan'] }}
                            </span>
                        @endif
                    </span>
                    <i class="fa-solid fa-chevron-right mt-2 shrink-0 text-[10px] text-slate-300 dark:text-slate-600"></i>
                </a>
            @empty
                <div class="px-4 py-16 text-center">
                    <div
                        class="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-slate-50 text-slate-300 dark:bg-slate-800 dark:text-slate-600">
                        <i class="fa-regular fa-bell text-2xl"></i>
                    </div>
                    <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-200">Belum ada notifikasi</p>
                    <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">
                        Notifikasi akan muncul saat ada pendaftaran, berita, info harian, pengumuman, nilai akademik, prestasi, atau izin pulang baru.
                    </p>
                </div>
            @endforelse
        </section>
    </div>
@endsection
