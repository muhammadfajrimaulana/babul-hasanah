<!DOCTYPE html>
<html lang="id" x-data="{ drawer: false }">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>@yield('title', 'Portal Wali Santri - Pondok Pesantren Babul Hasanah')</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] {
            display: none !important;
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

<body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased" :class="{ 'overflow-hidden': drawer }">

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

    {{-- ================= DRAWER MOBILE ================= --}}
    <div x-show="drawer" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="drawer = false"></div>
        <aside class="absolute inset-y-0 left-0 flex w-[86%] max-w-sm flex-col bg-gradient-to-b from-emerald-950 via-emerald-900 to-slate-950 text-white shadow-2xl"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full">
            <div class="flex items-center justify-between gap-3 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-white/10 text-base ring-1 ring-white/20">
                        <i class="fa-solid fa-house-user"></i>
                    </span>
                    <div>
                        <p class="text-sm font-black">Portal Wali Santri</p>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-emerald-200/70">
                            {{ $namaWali }}
                        </p>
                    </div>
                </div>
                <button type="button" @click="drawer = false" aria-label="Tutup menu"
                    class="grid h-9 w-9 place-items-center rounded-xl bg-white/10 text-white">
                    <i class="fa-solid fa-xmark"></i>
                </button>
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
                                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-bold transition {{ $aktif ? 'bg-white text-emerald-900' : 'text-emerald-50/80 hover:bg-white/10' }}">
                                    <span
                                        class="grid h-8 w-8 shrink-0 place-items-center rounded-lg {{ $aktif ? 'bg-emerald-100 text-emerald-700' : 'bg-white/5 text-emerald-200' }}">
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
                        <i class="fa-solid fa-right-from-bracket"></i> Keluar
                    </button>
                </form>
            </div>
        </aside>
    </div>

    {{-- ================= KONTEN UTAMA ================= --}}
    <div class="flex min-h-screen flex-col lg:pl-72">
        <header
            class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-slate-200/80 bg-white/90 px-4 backdrop-blur sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" @click="drawer = true" aria-label="Buka menu"
                    class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700 lg:hidden">
                    <i class="fa-solid fa-bars-staggered"></i>
                </button>
                <div class="hidden h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700 lg:grid">
                    <i class="fa-solid fa-house-user"></i>
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-black text-slate-900">Portal Wali Santri</p>
                    <p class="truncate text-[10px] font-semibold uppercase tracking-wider text-emerald-600">
                        Pondok Pesantren Babul Hasanah
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <span class="hidden text-[11px] font-bold text-slate-500 sm:inline">
                    Halo, {{ $namaWali }}
                </span>
                <form action="{{ route('logout') }}" method="POST" class="hidden sm:block">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-600 transition hover:bg-rose-600 hover:text-white">
                        <i class="fa-solid fa-right-from-bracket"></i> Keluar
                    </button>
                </form>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 pb-28 pt-4 sm:px-6 sm:pt-6 lg:px-8 lg:pb-10">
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

    {{-- ================= BOTTOM NAV MOBILE ================= --}}
    <nav
        class="fixed bottom-0 left-0 right-0 z-30 grid grid-cols-5 border-t border-slate-200 bg-white/95 backdrop-blur lg:hidden"
        style="padding-bottom: env(safe-area-inset-bottom);">
        @foreach ($bawahWali as $item)
            @php $aktif = request()->routeIs($item['aktif']); @endphp
            <a href="{{ route($item['route']) }}"
                class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-1.5 text-center transition {{ $aktif ? 'text-emerald-700' : 'text-slate-400' }}">
                <span class="grid h-8 w-8 place-items-center rounded-xl {{ $aktif ? 'bg-emerald-100' : '' }}">
                    <i class="fa-solid {{ $item['ikon'] }} text-sm"></i>
                </span>
                <span class="max-w-full truncate text-[10px] font-black">{{ $item['label'] }}</span>
            </a>
        @endforeach
        <button type="button" @click="drawer = true"
            class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-1.5 text-center text-slate-400 transition">
            <span class="grid h-8 w-8 place-items-center rounded-xl">
                <i class="fa-solid fa-bars text-sm"></i>
            </span>
            <span class="max-w-full truncate text-[10px] font-black">Menu</span>
        </button>
    </nav>

</body>

</html>
