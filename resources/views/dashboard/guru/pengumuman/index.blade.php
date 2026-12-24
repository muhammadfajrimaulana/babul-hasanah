@extends('layouts.guru')

@section('title', 'Pengumuman Guru - Pondok Pesantren Babul Hasanah')

@use('App\Support\Jenjang')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6';
        $kodeJenjang = $jenjangInfo['kode'] ?? strtoupper((string) $jenjangSlug);
        $namaJenjang = $jenjangInfo['nama'] ?? Jenjang::label($jenjangSlug);
    @endphp

    <div class="space-y-6 pb-8">
        {{-- HERO --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-10 bottom-4 text-[150px] leading-none text-white/5">
                <i class="fa-solid fa-bullhorn"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-bullhorn"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                Modul Guru
                            </span>
                            <span
                                class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                {{ $pengumuman->total() }} pengumuman
                            </span>
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Pengumuman</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Informasi dan pemberitahuan dari admin untuk guru pada jenjang {{ $kodeJenjang }}.
                        </p>
                    </div>
                </div>

                <span
                    class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-[11px] font-bold text-white lg:self-center">
                    <i class="fa-solid fa-building-columns"></i> {{ $kodeJenjang }} · {{ $namaJenjang }}
                </span>
            </div>
        </section>

        {{-- DAFTAR PENGUMUMAN --}}
        <section class="space-y-4">
            @forelse ($pengumuman as $item)
                <article class="{{ $card }}">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                        <span
                            class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                            <i class="fa-solid fa-bullhorn"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                    <i class="fa-solid fa-user-tie mr-1"></i>{{ $item->labelPenerima() }}
                                </span>
                                <span
                                    class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                                    @if ($item->target_jenjang)
                                        {{ Jenjang::label($item->target_jenjang) }}
                                    @else
                                        Semua Jenjang
                                    @endif
                                </span>
                                <span class="text-[10px] font-semibold text-slate-400">
                                    <i class="fa-regular fa-calendar mr-1"></i>{{ $item->tanggal?->translatedFormat('d F Y') }}
                                </span>
                            </div>

                            <h2 class="mt-2 text-base font-black text-slate-900 dark:text-white">{{ $item->judul }}</h2>
                            <div class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                                {!! nl2br(e($item->isi ?? '')) !!}
                            </div>
                            <p class="mt-3 text-[10px] text-slate-400">
                                <i class="fa-regular fa-user mr-1"></i>
                                {{ $item->pembuat?->name ?? 'Admin' }}
                                @if ($item->created_at)
                                    · {{ $item->created_at->translatedFormat('d M Y H:i') }}
                                @endif
                            </p>
                        </div>
                    </div>
                </article>
            @empty
                <div class="{{ $card }} text-center">
                    <i class="fa-regular fa-bell-slash mb-2 block text-2xl text-emerald-200 dark:text-emerald-500/30"></i>
                    <p class="text-xs font-bold text-slate-500 dark:text-slate-400">Belum ada pengumuman untuk guru.</p>
                    <p class="mt-1 text-[10px] text-slate-400">Pengumuman dari admin akan tampil di halaman ini.</p>
                </div>
            @endforelse

            <div>{{ $pengumuman->links() }}</div>
        </section>
    </div>
@endsection
