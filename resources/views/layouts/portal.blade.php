<!DOCTYPE html>
<html lang="id" x-data="{ drawer: false }">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#064e3b">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>@yield('title', 'Portal Wali Santri - Pondok Pesantren Babul Hasanah')</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] {
            display: none !important;
        }

        html {
            -webkit-tap-highlight-color: transparent;
            scroll-behavior: smooth;
        }

        .portal-scroll {
            scrollbar-width: thin;
            scrollbar-color: rgba(52, 211, 153, .35) transparent;
        }

        .portal-scroll::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }

        .portal-scroll::-webkit-scrollbar-thumb {
            background: rgba(52, 211, 153, .3);
            border-radius: 999px;
        }

        .portal-app-bg {
            background:
                radial-gradient(1200px 480px at 100% -10%, rgba(16, 185, 129, .16), transparent 60%),
                radial-gradient(900px 420px at -10% 10%, rgba(20, 184, 166, .12), transparent 55%),
                #f8fafc;
        }

        .portal-dock {
            box-shadow: 0 18px 40px -18px rgba(15, 23, 42, .35);
        }

        .portal-tap {
            touch-action: manipulation;
        }

        @supports (padding-bottom: env(safe-area-inset-bottom)) {
            .portal-safe-bottom {
                padding-bottom: env(safe-area-inset-bottom);
            }
        }
    </style>
</head>

@php
    $u = Auth::user();
    $namaWali = $u?->name ?? 'Wali Santri';
    $inisialWali = collect(preg_split('/\s+/', trim((string) $namaWali)))
        ->filter()
        ->take(2)
        ->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))
        ->implode('');

    $menuWali = [
        [
            'grup' => 'Utama',
            'items' => [
                ['label' => 'Beranda', 'desc' => 'Ringkasan anak & notifikasi', 'route' => 'portal.dashboard', 'ikon' => 'fa-house', 'aktif' => 'portal.dashboard'],
            ],
        ],
        [
            'grup' => 'Perkembangan Anak',
            'items' => [
                ['label' => 'Nilai Santri', 'desc' => 'Nilai, rapor & tugas', 'route' => 'portal.nilai', 'ikon' => 'fa-book-open', 'aktif' => 'portal.nilai*'],
                ['label' => 'Kegiatan Anak', 'desc' => 'Agenda & kegiatan harian', 'route' => 'portal.kegiatan.index', 'ikon' => 'fa-person-running', 'aktif' => 'portal.kegiatan*'],
                ['label' => 'Prestasi', 'desc' => 'Capaian & penghargaan', 'route' => 'portal.prestasi', 'ikon' => 'fa-trophy', 'aktif' => 'portal.prestasi*'],
                ['label' => 'Presensi & Riwayat', 'desc' => 'Detail anak hanya baca', 'route' => 'portal.dashboard', 'ikon' => 'fa-clock-rotate-left', 'aktif' => 'portal.anak.*'],
            ],
        ],
        [
            'grup' => 'Layanan & Informasi',
            'items' => [
                ['label' => 'Pengumuman', 'desc' => 'Informasi pesantren', 'route' => 'portal.pengumuman.index', 'ikon' => 'fa-bullhorn', 'aktif' => 'portal.pengumuman*'],
                ['label' => 'Izin Pulang', 'desc' => 'Ajukan izin pulang santri', 'route' => 'portal.izin.index', 'ikon' => 'fa-plane-departure', 'aktif' => 'portal.izin*'],
                ['label' => 'Ajukan Perubahan', 'desc' => 'Usulan perbaikan data anak', 'route' => 'portal.pengajuan.index', 'ikon' => 'fa-pen-to-square', 'aktif' => 'portal.pengajuan*'],
                ['label' => 'Dokumen', 'desc' => 'Ijazah, SKL & transkrip', 'route' => 'portal.dokumen.index', 'ikon' => 'fa-folder-open', 'aktif' => 'portal.dokumen*'],
            ],
        ],
    ];

    $bawahWali = [
        ['label' => 'Beranda', 'route' => 'portal.dashboard', 'ikon' => 'fa-house', 'aktif' => 'portal.dashboard'],
        ['label' => 'Nilai', 'route' => 'portal.nilai', 'ikon' => 'fa-book-open', 'aktif' => 'portal.nilai*'],
        ['label' => 'Kegiatan', 'route' => 'portal.kegiatan.index', 'ikon' => 'fa-person-running', 'aktif' => 'portal.kegiatan*'],
        ['label' => 'Prestasi', 'route' => 'portal.prestasi', 'ikon' => 'fa-trophy', 'aktif' => 'portal.prestasi*'],
    ];
@endphp

<body
    class="portal-app-bg min-h-screen font-sans text-slate-900 antialiased"
    :class="{ 'overflow-hidden': drawer }">

    {{-- ================= SIDEBAR DESKTOP ================= --}}
    <aside
        class="fixed inset-y-0 left-0 z-40 hidden w-72 flex-col overflow-hidden bg-gradient-to-b from-emerald-950 via-emerald-900 to-slate-950 text-white lg:flex">
        <div class="flex items-center gap-3 px-6 py-5">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                <i class="fa-solid fa-house-user"></i>
            </span>
            <div class="min-w-0">
                <p class="truncate text-sm font-black tracking-tight">Portal Wali Santri</p>
                <p class="truncate text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-200/70">
                    Babul Hasanah
                </p>
            </div>
        </div>

        <div class="mx-4 mb-3 rounded-2xl border border-white/10 bg-white/5 p-3">
            <div class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-400/20 text-xs font-black text-emerald-100">
                    {{ $inisialWali ?: 'W' }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-[11px] font-black text-white">{{ $namaWali }}</p>
                    <p class="truncate text-[9px] font-semibold uppercase tracking-wider text-emerald-200/60">
                        Wali Santri
                    </p>
                </div>
            </div>
        </div>

        <nav class="portal-scroll flex-1 space-y-4 overflow-y-auto px-4 pb-5">
            @foreach ($menuWali as $grup)
                <div>
                    <p class="mb-1.5 px-2 text-[9px] font-black uppercase tracking-[0.18em] text-emerald-200/45">
                        {{ $grup['grup'] }}
                    </p>
                    <div class="space-y-1">
                        @foreach ($grup['items'] as $item)
                            @php $aktif = request()->routeIs($item['aktif']); @endphp
                            <a href="{{ route($item['route']) }}"
                                class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-bold transition {{ $aktif ? 'bg-white text-emerald-900 shadow-lg shadow-black/20' : 'text-emerald-50/75 hover:bg-white/10 hover:text-white' }}">
                                <span
                                    class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-[12px] {{ $aktif ? 'bg-emerald-100 text-emerald-700' : 'bg-white/5 text-emerald-200' }}">
                                    <i class="fa-solid {{ $item['ikon'] }}"></i>
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate">{{ $item['label'] }}</span>
                                    <span
                                        class="mt-0.5 block truncate text-[9px] font-medium {{ $aktif ? 'text-emerald-700/70' : 'text-emerald-100/40' }}">{{ $item['desc'] }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        <div class="border-t border-white/10 p-4">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-rose-500/20 px-4 py-2.5 text-[11px] font-black text-rose-100 transition hover:bg-rose-500 hover:text-white">
                    <i class="fa-solid fa-right-from-bracket"></i> Keluar dari Portal
                </button>
            </form>
        </div>
    </aside>

    {{-- ================= DRAWER MOBILE (IKON SAJA) ================= --}}
    <div x-show="drawer" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true"
        aria-label="Menu Portal Wali Santri">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="drawer = false"></div>
        <aside class="portal-safe-bottom absolute inset-y-0 left-0 flex w-[88%] max-w-sm flex-col overflow-hidden rounded-r-[2rem] bg-gradient-to-b from-emerald-950 via-emerald-900 to-slate-950 text-white shadow-2xl"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full">
            <div class="flex items-center justify-between gap-3 px-5 pb-4 pt-5">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white/10 text-base ring-1 ring-white/20">
                        <i class="fa-solid fa-house-user"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-black">Menu Portal</p>
                        <p class="truncate text-[10px] font-semibold uppercase tracking-wider text-emerald-200/70">
                            {{ $namaWali }}
                        </p>
                    </div>
                </div>
                <button type="button" @click="drawer = false" aria-label="Tutup menu"
                    class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-white/10 text-white transition active:scale-95">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <nav class="portal-scroll flex-1 space-y-5 overflow-y-auto px-4 pb-5">
                @foreach ($menuWali as $grup)
                    <div>
                        <p class="mb-2 px-1 text-[9px] font-black uppercase tracking-[0.2em] text-emerald-200/45">
                            {{ $grup['grup'] }}
                        </p>
                        <div class="grid grid-cols-4 gap-2.5">
                            @foreach ($grup['items'] as $item)
                                @php $aktif = request()->routeIs($item['aktif']); @endphp
                                <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}"
                                    aria-label="{{ $item['label'] }}"
                                    class="portal-tap relative grid aspect-square place-items-center rounded-2xl border transition active:scale-95 {{ $aktif ? 'border-emerald-300/60 bg-white text-emerald-900 shadow-lg shadow-black/25' : 'border-white/10 bg-white/5 text-emerald-100 hover:bg-white/10' }}">
                                    <i class="fa-solid {{ $item['ikon'] }} text-[17px]"></i>
                                    <span class="sr-only">{{ $item['label'] }}</span>
                                    @if ($aktif)
                                        <span class="absolute bottom-2 h-1 w-1 rounded-full bg-emerald-600"></span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            <div class="border-t border-white/10 px-4 pb-4 pt-3">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-2xl bg-rose-500/20 px-4 py-3 text-[11px] font-black text-rose-100 transition hover:bg-rose-500 hover:text-white active:scale-[.98]">
                        <i class="fa-solid fa-right-from-bracket"></i> Keluar dari Portal
                    </button>
                </form>
            </div>
        </aside>
    </div>

    {{-- ================= KONTEN UTAMA ================= --}}
    <div class="flex min-h-screen flex-col lg:pl-72">
        <header
            class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/85 backdrop-blur-xl supports-[backdrop-filter]:bg-white/75">
            <div class="flex h-14 items-center justify-between gap-2 px-3 sm:h-16 sm:gap-3 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-2.5 sm:gap-3">
                    <button type="button" @click="drawer = true" aria-label="Buka menu" title="Menu"
                        class="portal-tap grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-emerald-700 text-white shadow-sm shadow-emerald-900/20 transition active:scale-95 lg:hidden">
                        <i class="fa-solid fa-bars-staggered text-sm"></i>
                    </button>
                    <span
                        class="hidden h-10 w-10 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-sm lg:grid">
                        <i class="fa-solid fa-house-user"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-[13px] font-black tracking-tight text-slate-900 sm:text-sm">Portal Wali Santri</p>
                        <p class="truncate text-[9px] font-bold uppercase tracking-[0.14em] text-emerald-600 sm:text-[10px]">
                            Pondok Pesantren Babul Hasanah
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                    <span
                        class="hidden h-9 w-9 place-items-center rounded-2xl bg-emerald-50 text-xs font-black text-emerald-700 ring-1 ring-emerald-200/70 sm:grid"
                        title="{{ $namaWali }}">
                        {{ $inisialWali ?: 'W' }}
                    </span>
                    <span class="hidden text-[11px] font-bold text-slate-500 md:inline">
                        Halo, {{ $namaWali }}
                    </span>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" aria-label="Keluar dari Portal" title="Keluar"
                            class="portal-tap inline-flex h-10 items-center justify-center gap-1.5 rounded-2xl bg-rose-50 px-3 text-[11px] font-bold text-rose-600 transition hover:bg-rose-600 hover:text-white active:scale-95 sm:px-3.5">
                            <i class="fa-solid fa-right-from-bracket"></i>
                            <span class="hidden md:inline">Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main
            class="mx-auto w-full max-w-7xl flex-1 px-3 pb-32 pt-4 sm:px-6 sm:pt-6 lg:px-8 lg:pb-10">
            @if (session('success'))
                <div
                    class="mb-5 flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-700">
                    <i class="fa-solid fa-circle-check mt-0.5"></i> {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div
                    class="mb-5 flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i> {{ session('error') }}
                </div>
            @endif
            @if ($errors->any())
                <div
                    class="mb-5 flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <span>Periksa kembali isian yang ditandai merah. {{ $errors->first() }}</span>
                </div>
            @endif

            @yield('content')

            <footer
                class="mt-8 flex flex-col gap-1 border-t border-slate-200/80 pt-4 text-[10px] font-semibold text-slate-400 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ now()->year }} Pondok Pesantren Babul Hasanah · Portal Wali Santri</p>
                <p>Sistem Informasi Akademik</p>
            </footer>
        </main>
    </div>

    {{-- ================= BOTTOM NAV MOBILE (IKON SAJA) ================= --}}
    <nav class="portal-safe-bottom fixed inset-x-3 bottom-3 z-40 lg:hidden" aria-label="Navigasi utama Portal Wali">
        <div
            class="portal-dock mx-auto grid max-w-md grid-cols-5 items-center gap-1 rounded-[1.6rem] border border-slate-200/80 bg-white/95 p-1.5 backdrop-blur-xl">
            @foreach ($bawahWali as $item)
                @php $aktif = request()->routeIs($item['aktif']); @endphp
                <a href="{{ route($item['route']) }}" aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}"
                    class="portal-tap relative grid h-12 place-items-center rounded-2xl transition active:scale-95 {{ $aktif ? 'bg-gradient-to-br from-emerald-700 to-teal-700 text-white shadow-lg shadow-emerald-900/25' : 'text-slate-500 hover:bg-slate-100 hover:text-emerald-700' }}">
                    <i class="fa-solid {{ $item['ikon'] }} text-[17px]"></i>
                    <span class="sr-only">{{ $item['label'] }}</span>
                </a>
            @endforeach
            <button type="button" @click="drawer = true" aria-label="Buka semua menu" title="Menu"
                class="portal-tap grid h-12 place-items-center rounded-2xl text-slate-500 transition hover:bg-slate-100 hover:text-emerald-700 active:scale-95">
                <i class="fa-solid fa-grip text-[17px]"></i>
                <span class="sr-only">Menu</span>
            </button>
        </div>
    </nav>

</body>

</html>
