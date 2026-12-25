@extends('layouts.wali')

@use('App\Support\MenuWali')
@use('App\Support\NotifikasiWali')
@use('App\Support\Avatar')
@use('App\Support\Wali')

@section('title', 'Beranda - Portal Wali Santri')

@section('main_attrs') data-pull="true" @endsection

@section('content')
    @php
        $notif = NotifikasiWali::ringkasan($user);
        $belumDibaca = (int) ($notif['belum_dibaca'] ?? 0);
        $fotoWali = Avatar::url($user);
        $inisialWali = Wali::inisial($user->name);
        $namaWali = Wali::namaDenganSapaan($user, $anak);
        $menu = MenuWali::beranda();
    @endphp

    {{-- HEADER HIJAU MELENGKUNG --}}
    <header
        class="relative overflow-hidden rounded-b-[2.1rem] bg-gradient-to-br from-[#083a2a] via-[#0f5c43] to-[#186f55] px-5 pb-16 pt-5 text-white shadow-[0_10px_30px_rgba(15,92,67,0.25)]">
        <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-28 w-full opacity-25" viewBox="0 0 480 120"
            preserveAspectRatio="none" aria-hidden="true">
            <path d="M0,62 C90,12 170,110 260,60 C350,10 410,90 480,45 L480,120 L0,120 Z" fill="rgba(255,255,255,0.32)">
            </path>
            <path d="M0,88 C110,42 190,122 300,82 C380,52 430,96 480,72 L480,120 L0,120 Z"
                fill="rgba(255,255,255,0.2)"></path>
        </svg>

        <div class="relative flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span
                    class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-full bg-white p-1.5 shadow-md">
                    <img src="{{ asset('assets/img/logo/logo.png') }}" alt="Logo Yayasan Babul Hasanah"
                        class="h-full w-full object-contain">
                </span>
                <div class="min-w-0">
                    <p class="text-[17px] font-extrabold leading-tight tracking-tight">Portal Wali Santri</p>
                    <p class="mt-0.5 text-[11px] font-medium text-emerald-50/80">Sistem Informasi Akademik</p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <a href="{{ route('wali.notifikasi.index') }}" aria-label="Notifikasi"
                    class="relative flex h-11 w-11 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur transition active:scale-95">
                    <i class="fa-regular fa-bell text-[18px]"></i>
                    @if ($belumDibaca > 0)
                        <span
                            class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full border-2 border-[#0f5c43] bg-rose-500 px-1 text-[9px] font-bold leading-none text-white">{{ $belumDibaca > 99 ? '99+' : $belumDibaca }}</span>
                    @endif
                </a>
                <a href="{{ route('wali.profil.index') }}" aria-label="Profil"
                    class="flex h-10 w-10 items-center justify-center overflow-hidden rounded-full border-2 border-white/60 bg-emerald-100 text-sm font-extrabold text-emerald-800 transition active:scale-95">
                    @if ($fotoWali)
                        <img src="{{ $fotoWali }}" alt="Foto {{ $user->name }}" class="h-full w-full object-cover">
                    @else
                        {{ $inisialWali }}
                    @endif
                </a>
            </div>
        </div>
    </header>

    <div class="relative z-10 -mt-10 space-y-4 px-4 pb-4">

        {{-- KARTU SAMBUTAN --}}
        <section
            class="space-y-3 rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-[0_12px_35px_rgba(15,92,67,0.12)]">
            <div>
                <p class="text-sm text-slate-500">Selamat Datang,</p>
                <p class="mt-0.5 text-lg font-extrabold uppercase leading-tight tracking-wide text-emerald-900">
                    {{ $namaWali }}
                </p>
            </div>

            @if ($anak)
                <div class="flex items-center gap-2 text-sm">
                    <span class="shrink-0 text-slate-500">Wali dari</span>

                    @if ($anakList->count() > 1)
                        <div class="relative min-w-0" x-data="{ open: false }" @click.outside="open = false">
                            <button type="button" @click="open = !open"
                                class="flex min-h-11 max-w-full items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-800 transition active:scale-[0.98]">
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                    <i class="fa-solid fa-user text-[11px]"></i>
                                </span>
                                <span class="truncate">{{ $anak->nama_lengkap }}</span>
                                <i class="fa-solid fa-chevron-down text-[10px]"></i>
                            </button>

                            <div x-show="open" x-cloak x-transition
                                class="absolute left-0 top-full z-30 mt-1 w-64 max-w-[75vw] overflow-hidden rounded-2xl border border-slate-100 bg-white py-1 shadow-xl">
                                @foreach ($anakList as $pilihan)
                                    <a href="{{ request()->fullUrlWithQuery(['anak' => $pilihan->id]) }}"
                                        class="flex min-h-11 items-center justify-between gap-2 px-3 py-2 text-sm transition active:bg-slate-50 {{ $pilihan->id === $anak->id ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600' }}">
                                        <span class="truncate">{{ $pilihan->nama_lengkap }}</span>
                                        @if ($pilihan->id === $anak->id)
                                            <i class="fa-solid fa-check text-xs"></i>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <span
                            class="inline-flex min-h-9 max-w-full items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-800">
                            <span
                                class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                <i class="fa-solid fa-user text-[11px]"></i>
                            </span>
                            <span class="truncate">{{ $anak->nama_lengkap }}</span>
                        </span>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-id-card w-4 text-center text-emerald-600"></i>
                        NIS {{ $anak->nomor_induk ?: '-' }}
                    </span>
                    <span class="h-4 w-px bg-slate-200"></span>
                    <span class="font-medium text-slate-700">{{ Wali::labelJenjangKelas($anak) }}</span>
                </div>

                <div class="flex items-center gap-1.5 text-sm text-slate-600">
                    <i class="fa-regular fa-calendar w-4 text-center text-emerald-600"></i>
                    <span>Tahun Ajaran {{ $tahun }}</span>
                </div>
            @endif
        </section>

        @include('wali.partials.galat')

        {{-- MENU GRID 5 KOLOM --}}
        <section class="rounded-3xl border border-emerald-900/5 bg-white p-3 shadow-sm">
            <div class="grid grid-cols-5 gap-x-1 gap-y-4">
                @foreach ($menu as $item)
                    @if (($item['aksi'] ?? null) === 'sheet')
                        <button type="button" @click="sheet = true"
                            class="group flex min-h-[76px] min-w-0 flex-col items-center gap-1.5 px-0.5 py-1 text-center transition active:scale-95">
                            <span
                                class="flex h-11 w-11 items-center justify-center rounded-full {{ $item['warna'] }} text-[18px]">
                                <i class="fa-solid {{ $item['ikon'] }}"></i>
                            </span>
                            <span
                                class="line-clamp-2 text-[11px] font-medium leading-tight text-slate-600">{{ $item['label'] }}</span>
                        </button>
                    @else
                        <a href="{{ route($item['route']) }}"
                            class="group flex min-h-[76px] min-w-0 flex-col items-center gap-1.5 px-0.5 py-1 text-center transition active:scale-95">
                            <span
                                class="flex h-11 w-11 items-center justify-center rounded-full {{ $item['warna'] }} text-[18px]">
                                <i class="fa-solid {{ $item['ikon'] }}"></i>
                            </span>
                            <span
                                class="line-clamp-2 text-[11px] font-medium leading-tight text-slate-600">{{ $item['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            </div>
        </section>

        {{-- ANAK SAYA --}}
        <section class="space-y-3">
            <div class="flex items-center justify-between px-1">
                <h2 class="text-base font-bold text-emerald-900">Anak Saya</h2>
                <a href="{{ route('wali.anak.index') }}"
                    class="inline-flex min-h-9 items-center gap-1 px-1 text-sm font-semibold text-emerald-700 transition active:scale-95">
                    Lihat Semua <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </a>
            </div>

            @if ($anak)
                @include('wali.partials.kartu-anak', [
                    'anak' => $anak,
                    'ringkasan' => $ringkasan,
                    'kehadiran' => $kehadiran,
                    'tampilTombolDetail' => true,
                ])
            @else
                @include('wali.partials.kosong', [
                    'ikon' => 'fa-user-group',
                    'judul' => 'Belum ada data anak',
                    'pesan' => 'Akun Anda belum tertaut ke data santri. Silakan hubungi admin sekolah.',
                ])
            @endif
        </section>

        {{-- DUA KARTU BERDAMPINGAN --}}
        <div class="grid grid-cols-2 items-stretch gap-3 max-[359px]:grid-cols-1">

            {{-- CATATAN TERBARU --}}
            <article class="flex min-h-[210px] flex-col rounded-3xl border border-emerald-900/5 bg-white p-3 shadow-sm">
                <div class="flex items-start justify-between gap-1">
                    <div class="flex min-w-0 items-center gap-2">
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                            <i class="fa-solid fa-quote-left text-xs"></i>
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold leading-tight text-slate-800">Catatan Terbaru</h3>
                            @if ($catatanTerbaru)
                                <p class="truncate text-[11px] text-slate-400">
                                    dari {{ $catatanTerbaru->guru?->nama ?? 'Guru' }}</p>
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('wali.catatan.index') }}"
                        class="shrink-0 py-1 text-[11px] font-semibold text-emerald-700">Lihat Semua <i
                            class="fa-solid fa-chevron-right text-[8px]"></i></a>
                </div>

                @if ($catatanTerbaru)
                    <div class="mt-3 flex flex-1 flex-col">
                        <div class="rounded-2xl bg-emerald-50/80 p-2.5">
                            <p class="line-clamp-4 text-sm leading-relaxed text-slate-600">{{ $catatanTerbaru->isi }}
                            </p>
                        </div>
                        <div class="mt-auto flex items-center gap-2 pt-3">
                            <span
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[11px] font-bold text-emerald-800">
                                {{ Wali::inisial($catatanTerbaru->guru?->nama ?? 'G') }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-slate-700">
                                    {{ $catatanTerbaru->guru?->nama ?? 'Guru' }}</p>
                                <p class="truncate text-[10px] text-slate-400">
                                    {{ Wali::jabatanGuru($catatanTerbaru->guru, $anak) }}</p>
                            </div>
                            <span class="flex shrink-0 items-center gap-1 text-[10px] text-slate-400">
                                <i class="fa-regular fa-clock"></i>
                                {{ Wali::waktuRelatif($catatanTerbaru->tanggal) }}
                            </span>
                        </div>
                    </div>
                @else
                    <div class="flex flex-1 flex-col items-center justify-center py-6 text-center">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-50 text-slate-300">
                            <i class="fa-regular fa-comment-dots"></i>
                        </span>
                        <p class="mt-2 text-sm text-slate-400">Belum ada catatan dari guru.</p>
                    </div>
                @endif
            </article>

            {{-- NILAI TERBARU --}}
            <article class="flex min-h-[210px] flex-col rounded-3xl border border-emerald-900/5 bg-white p-3 shadow-sm">
                <div class="flex items-start justify-between gap-1">
                    <div class="flex min-w-0 items-center gap-2">
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-violet-50 text-violet-600">
                            <i class="fa-solid fa-chart-column text-xs"></i>
                        </span>
                        <h3 class="min-w-0 truncate text-sm font-bold leading-tight text-slate-800">Nilai Terbaru</h3>
                    </div>
                    <a href="{{ route('wali.nilai.index') }}"
                        class="shrink-0 py-1 text-[11px] font-semibold text-emerald-700">Lihat Semua <i
                            class="fa-solid fa-chevron-right text-[8px]"></i></a>
                </div>

                @if ($nilaiTerbaru->isNotEmpty())
                    <div class="mt-3 flex flex-1 flex-col gap-2">
                        @foreach ($nilaiTerbaru as $nilai)
                            <div class="flex items-center gap-2 rounded-2xl bg-slate-50/80 p-2">
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                                    <i class="fa-solid fa-book-open text-xs"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="line-clamp-2 text-xs font-semibold leading-tight text-slate-700">
                                        {{ $nilai['mapel'] }}</p>
                                    <p class="truncate text-[10px] text-slate-400">{{ $nilai['nama'] }}</p>
                                </div>
                                <div class="flex shrink-0 flex-col items-end">
                                    <span
                                        class="text-lg font-extrabold leading-none text-slate-800">{{ $nilai['nilai_label'] }}</span>
                                    <span
                                        class="mt-1 inline-flex min-w-5 items-center justify-center rounded-md bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold leading-none text-emerald-700">{{ $nilai['predikat'] }}</span>
                                </div>
                            </div>
                        @endforeach

                        <a href="{{ route('wali.nilai.index') }}"
                            class="mt-auto inline-flex items-center gap-1 pt-1 text-[11px] font-semibold text-emerald-700">
                            Lihat Semua Nilai <i class="fa-solid fa-chevron-right text-[8px]"></i>
                        </a>
                    </div>
                @else
                    <div class="flex flex-1 flex-col items-center justify-center py-6 text-center">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-50 text-slate-300">
                            <i class="fa-solid fa-chart-column"></i>
                        </span>
                        <p class="mt-2 text-sm text-slate-400">Belum ada nilai terbaru.</p>
                    </div>
                @endif
            </article>
        </div>
    </div>
@endsection
