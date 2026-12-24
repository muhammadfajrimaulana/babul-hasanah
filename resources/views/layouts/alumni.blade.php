<!DOCTYPE html>
<html lang="id" x-data="{ drawer: false }">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>@yield('title', 'Portal Alumni') - Pondok Pesantren Babul Hasanah</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        /* Token global yang sama dengan halaman publik, dipakai seluruh portal alumni. */
        :root {
            --green: #17402f;
            --green-2: #1d4d3a;
            --cream: #f1eee6;
            --paper: #fbfaf6;
            --gold: #b7791f;
            --ink: #1f2a24;
            --muted: #6b756f;
            --line: #e4e0d4;
            --emerald: #12b886;
            --emerald-d: #0e9f73;
        }

        [x-cloak] {
            display: none !important;
        }

        body {
            font-family: 'Poppins', system-ui, -apple-system, sans-serif;
            font-size: 15px;
            line-height: 1.6;
            background: var(--paper);
            color: var(--ink);
        }

        .alumni-wrap {
            width: min(1200px, 100%);
            margin-inline: auto;
        }

        .alumni-scroll {
            scrollbar-width: thin;
            scrollbar-color: rgba(241, 238, 230, .25) transparent;
        }

        .alumni-scroll::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }

        .alumni-scroll::-webkit-scrollbar-thumb {
            background: rgba(241, 238, 230, .22);
            border-radius: 999px;
        }
    </style>
</head>

@php
    $u = Auth::user();
    $namaAlumni = $u?->name ?? 'Alumni';
    $inisialAlumni = collect(preg_split('/\s+/', trim((string) $namaAlumni)))
        ->filter()
        ->take(2)
        ->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))
        ->implode('');

    $menuAlumni = [
        [
            'grup' => 'Utama',
            'items' => [
                ['label' => 'Beranda', 'desc' => 'Ringkasan profil & akademik', 'route' => 'alumni.dashboard', 'ikon' => 'fa-house', 'aktif' => 'alumni.dashboard'],
            ],
        ],
        [
            'grup' => 'Data & Riwayat',
            'items' => [
                ['label' => 'Profil & Tracer', 'desc' => 'Perbarui kontak, karier & testimoni', 'route' => 'alumni.profil', 'ikon' => 'fa-id-card', 'aktif' => 'alumni.profil*'],
                ['label' => 'Nilai & Riwayat', 'desc' => 'Riwayat nilai terkunci', 'route' => 'alumni.nilai', 'ikon' => 'fa-book-open', 'aktif' => 'alumni.nilai*'],
            ],
        ],
        [
            'grup' => 'Layanan',
            'items' => [
                ['label' => 'Dokumen', 'desc' => 'Ijazah, SKL & transkrip', 'route' => 'alumni.dokumen', 'ikon' => 'fa-folder-open', 'aktif' => 'alumni.dokumen*'],
                ['label' => 'Legalisir', 'desc' => 'Ajukan legalisir online', 'route' => 'alumni.legalisir', 'ikon' => 'fa-stamp', 'aktif' => 'alumni.legalisir*'],
                ['label' => 'Pengumuman', 'desc' => 'Informasi untuk alumni', 'route' => 'alumni.pengumuman', 'ikon' => 'fa-bullhorn', 'aktif' => 'alumni.pengumuman*'],
            ],
        ],
    ];

    $bawahAlumni = [
        ['label' => 'Beranda', 'route' => 'alumni.dashboard', 'ikon' => 'fa-house', 'aktif' => 'alumni.dashboard'],
        ['label' => 'Profil', 'route' => 'alumni.profil', 'ikon' => 'fa-id-card', 'aktif' => 'alumni.profil*'],
        ['label' => 'Nilai', 'route' => 'alumni.nilai', 'ikon' => 'fa-book-open', 'aktif' => 'alumni.nilai*'],
        ['label' => 'Dokumen', 'route' => 'alumni.dokumen', 'ikon' => 'fa-folder-open', 'aktif' => 'alumni.dokumen*'],
    ];
@endphp

<body class="antialiased" :class="{ 'overflow-hidden': drawer }">

    {{-- ================= SIDEBAR DESKTOP ================= --}}
    <aside class="fixed inset-y-0 left-0 z-40 hidden w-72 flex-col overflow-hidden bg-gradient-to-b from-[#17402f] via-[#1d4d3a] to-[#0f2018] text-white lg:flex">
        <div class="flex items-center gap-3 px-6 py-5">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white/10 text-lg text-[#f1eee6] ring-1 ring-white/20">
                <i class="fa-solid fa-user-graduate"></i>
            </span>
            <div class="min-w-0">
                <p class="truncate text-sm font-extrabold tracking-tight">Portal Alumni</p>
                <p class="truncate text-[10px] font-bold uppercase tracking-[0.14em] text-[#d9b06a]">
                    Babul Hasanah
                </p>
            </div>
        </div>

        <div class="mx-4 mb-3 rounded-2xl border border-white/10 bg-white/5 p-3">
            <div class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[#b7791f]/30 text-xs font-black text-[#f6e3bd]">
                    {{ $inisialAlumni ?: 'A' }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-[11px] font-black text-white">{{ $namaAlumni }}</p>
                    <p class="truncate text-[9px] font-semibold uppercase tracking-wider text-[#f1eee6]/55">
                        Alumni
                    </p>
                </div>
            </div>
        </div>

        <nav class="alumni-scroll flex-1 space-y-4 overflow-y-auto px-4 pb-5">
            @foreach ($menuAlumni as $grup)
                <div>
                    <p class="mb-1.5 px-2 text-[9px] font-black uppercase tracking-[0.18em] text-[#f1eee6]/40">
                        {{ $grup['grup'] }}
                    </p>
                    <div class="space-y-1">
                        @foreach ($grup['items'] as $item)
                            @php $aktif = request()->routeIs($item['aktif']); @endphp
                            <a href="{{ route($item['route']) }}"
                                class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-bold transition {{ $aktif ? 'bg-[#f1eee6] text-[#17402f] shadow-lg shadow-black/20' : 'text-[#f1eee6]/75 hover:bg-white/10 hover:text-white' }}">
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-[12px] {{ $aktif ? 'bg-[#e4dfd0] text-[#17402f]' : 'bg-white/5 text-[#f1eee6]/70' }}">
                                    <i class="fa-solid {{ $item['ikon'] }}"></i>
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate">{{ $item['label'] }}</span>
                                    <span class="mt-0.5 block truncate text-[9px] font-medium {{ $aktif ? 'text-[#17402f]/65' : 'text-[#f1eee6]/40' }}">{{ $item['desc'] }}</span>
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
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" @click="drawer = false"></div>
        <aside class="absolute inset-y-0 left-0 flex w-[86%] max-w-sm flex-col bg-gradient-to-b from-[#17402f] via-[#1d4d3a] to-[#0f2018] text-white shadow-2xl"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full">
            <div class="flex items-center justify-between gap-3 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-white/10 text-base ring-1 ring-white/20">
                        <i class="fa-solid fa-user-graduate"></i>
                    </span>
                    <div>
                        <p class="text-sm font-black">Portal Alumni</p>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-[#d9b06a]">
                            {{ $namaAlumni }}
                        </p>
                    </div>
                </div>
                <button type="button" @click="drawer = false" aria-label="Tutup menu"
                    class="grid h-9 w-9 place-items-center rounded-xl bg-white/10 text-white">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <nav class="alumni-scroll flex-1 space-y-4 overflow-y-auto px-4 pb-5">
                @foreach ($menuAlumni as $grup)
                    <div>
                        <p class="mb-1.5 px-2 text-[9px] font-black uppercase tracking-[0.18em] text-[#f1eee6]/40">
                            {{ $grup['grup'] }}
                        </p>
                        <div class="space-y-1">
                            @foreach ($grup['items'] as $item)
                                @php $aktif = request()->routeIs($item['aktif']); @endphp
                                <a href="{{ route($item['route']) }}"
                                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-bold transition {{ $aktif ? 'bg-[#f1eee6] text-[#17402f]' : 'text-[#f1eee6]/80 hover:bg-white/10' }}">
                                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg {{ $aktif ? 'bg-[#e4dfd0] text-[#17402f]' : 'bg-white/5 text-[#f1eee6]/70' }}">
                                        <i class="fa-solid {{ $item['ikon'] }}"></i>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block truncate">{{ $item['label'] }}</span>
                                        <span class="mt-0.5 block truncate text-[9px] font-medium {{ $aktif ? 'text-[#17402f]/65' : 'text-[#f1eee6]/40' }}">{{ $item['desc'] }}</span>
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
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-[#e4e0d4] bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" @click="drawer = true" aria-label="Buka menu"
                    class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#f1eee6] text-[#17402f] lg:hidden">
                    <i class="fa-solid fa-bars-staggered"></i>
                </button>
                <div class="hidden h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#f1eee6] text-[#17402f] lg:grid">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-extrabold text-[#17402f]">Portal Alumni</p>
                    <p class="truncate text-[10px] font-bold uppercase tracking-wider text-[#b7791f]">
                        Pondok Pesantren Babul Hasanah
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <span class="hidden text-[11px] font-bold text-[#1f2a24] sm:inline">Halo, {{ $namaAlumni }}</span>
                <form action="{{ route('logout') }}" method="POST" class="hidden sm:block">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-600 transition hover:bg-rose-600 hover:text-white">
                        <i class="fa-solid fa-right-from-bracket"></i> Keluar
                    </button>
                </form>
            </div>
        </header>

        <main class="flex-1 px-4 pb-28 pt-5 sm:px-6 sm:pt-6 lg:px-8 lg:pb-10">
            <div class="alumni-wrap">
                @if (session('success'))
                    <div class="mb-5 flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-700">
                        <i class="fa-solid fa-circle-check mt-0.5"></i> {{ session('success') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-5 flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">
                        <i class="fa-solid fa-circle-exclamation mt-0.5"></i> {{ session('error') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="mb-5 flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">
                        <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                        <span>Periksa kembali isian yang ditandai merah. {{ $errors->first() }}</span>
                    </div>
                @endif

                @yield('content')
            </div>

            <footer class="alumni-wrap mt-8 flex flex-col gap-1 border-t border-[#e4e0d4] pt-4 text-[10px] font-semibold text-[#6b756f] sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ now()->year }} Pondok Pesantren Babul Hasanah · Portal Alumni</p>
                <p>Ikatan Alumni Babul Hasanah</p>
            </footer>
        </main>
    </div>

    {{-- ================= BOTTOM NAV MOBILE ================= --}}
    <nav class="fixed bottom-0 left-0 right-0 z-30 grid grid-cols-5 border-t border-[#e4e0d4] bg-white/95 backdrop-blur lg:hidden"
        style="padding-bottom: env(safe-area-inset-bottom);">
        @foreach ($bawahAlumni as $item)
            @php $aktif = request()->routeIs($item['aktif']); @endphp
            <a href="{{ route($item['route']) }}"
                class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-1.5 text-center transition {{ $aktif ? 'text-[#17402f]' : 'text-[#9aa39d]' }}">
                <span class="grid h-8 w-8 place-items-center rounded-xl {{ $aktif ? 'bg-[#f1eee6]' : '' }}">
                    <i class="fa-solid {{ $item['ikon'] }} text-sm"></i>
                </span>
                <span class="max-w-full truncate text-[10px] font-black">{{ $item['label'] }}</span>
            </a>
        @endforeach
        <button type="button" @click="drawer = true"
            class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-1.5 text-center text-[#9aa39d] transition">
            <span class="grid h-8 w-8 place-items-center rounded-xl">
                <i class="fa-solid fa-bars text-sm"></i>
            </span>
            <span class="max-w-full truncate text-[10px] font-black">Menu</span>
        </button>
    </nav>

</body>

</html>
