<!DOCTYPE html>
<html lang="id" x-data="{
    darkMode: window.bacaDarkMode(),
    drawer: false,
    toggleDarkMode() {
        this.darkMode = !this.darkMode;
        try {
            localStorage.setItem('darkMode', String(this.darkMode));
        } catch (e) {
            /* Penyimpanan browser bisa diblokir; tema tetap berganti untuk sesi ini. */
        }
        window.dispatchEvent(new CustomEvent('tema-diubah', { detail: this.darkMode }));
    }
}" :class="{ 'dark': darkMode }">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <script>
        // Pasang kelas dark sebelum CSS/Alpine dimuat supaya tidak berkedip (FOUC).
        window.bacaDarkMode = function () {
            try {
                return localStorage.getItem('darkMode') === 'true';
            } catch (e) {
                return false;
            }
        };
        if (window.bacaDarkMode()) document.documentElement.classList.add('dark');
    </script>
    <title>@yield('title', 'Portal Guru - Pondok Pesantren Babul Hasanah')</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] {
            display: none !important;
        }

        .guru-scroll {
            scrollbar-width: thin;
            scrollbar-color: rgba(52, 211, 153, .35) transparent;
        }

        .guru-scroll::-webkit-scrollbar {
            width: 5px;
        }

        .guru-scroll::-webkit-scrollbar-thumb {
            background: rgba(52, 211, 153, .3);
            border-radius: 999px;
        }
    </style>
</head>

@php
    $u = auth()->user();
    $guruTerhubung = \App\Support\Akses::guruTerhubung($u);
    $infoJenjang = \App\Support\Akses::jenjangInfo($u);
    $slugJenjang = \App\Support\Akses::jenjangSlug($u);
    $kodeJenjang = $infoJenjang['kode'] ?? strtoupper((string) $slugJenjang);
    $namaJenjang = $infoJenjang['nama'] ?? \App\Support\Jenjang::label($slugJenjang);
    $ikonJenjang = $infoJenjang['ikon'] ?? 'fa-graduation-cap';
    $namaGuru = $guruTerhubung?->nama ?? $u?->name ?? 'Guru';

    $grupMenu = [
        'Utama' => [
            ['label' => 'Dashboard', 'desc' => 'Ringkasan aktivitas mengajar', 'route' => 'guru.dashboard', 'ikon' => 'fa-chart-pie', 'aktif' => 'guru.dashboard'],
        ],
        'Pembelajaran' => [
            ['label' => 'Absensi Mengajar', 'desc' => 'Absen masuk, bukti & laporan', 'route' => 'guru.absensi.index', 'ikon' => 'fa-clipboard-check', 'aktif' => 'guru.absensi.*'],
            ['label' => 'Nilai Santri', 'desc' => 'Input & impor nilai', 'route' => 'guru.nilai.index', 'ikon' => 'fa-pen-to-square', 'aktif' => 'guru.nilai.*'],
            ['label' => 'Transkrip Nilai', 'desc' => 'Unggah rapor & cetak', 'route' => 'guru.transkrip.index', 'ikon' => 'fa-file-pdf', 'aktif' => 'guru.transkrip.*'],
            ['label' => 'Catatan Orang Tua', 'desc' => 'Kirim catatan ke wali', 'route' => 'guru.catatan.index', 'ikon' => 'fa-comment-dots', 'aktif' => 'guru.catatan.*'],
        ],
        'Kelas & Santri' => [
            ['label' => 'Jadwal Kelas', 'desc' => 'Atur jadwal mengajar', 'route' => 'guru.jadwal.index', 'ikon' => 'fa-calendar-days', 'aktif' => 'guru.jadwal.*'],
            ['label' => 'Kelola Kelas', 'desc' => 'Kelas pada jenjang Anda', 'route' => 'guru.kelas.index', 'ikon' => 'fa-school', 'aktif' => 'guru.kelas.*'],
            ['label' => 'Data Santri', 'desc' => 'Santri jenjang Anda', 'route' => 'guru.santri.index', 'ikon' => 'fa-users', 'aktif' => 'guru.santri.*'],
            ['label' => 'Prestasi Santri', 'desc' => 'Catat capaian santri', 'route' => 'guru.prestasi.index', 'ikon' => 'fa-trophy', 'aktif' => 'guru.prestasi.*'],
            ['label' => 'Data Alumni', 'desc' => 'Alumni jenjang Anda', 'route' => 'guru.alumni.index', 'ikon' => 'fa-user-graduate', 'aktif' => 'guru.alumni.*'],
        ],
        'Informasi' => [
            ['label' => 'Pengumuman', 'desc' => 'Informasi untuk guru', 'route' => 'guru.pengumuman.index', 'ikon' => 'fa-bullhorn', 'aktif' => 'guru.pengumuman.*'],
        ],
    ];
@endphp

<body class="min-h-screen bg-slate-100 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100" :class="{ 'overflow-hidden': drawer }">

    {{-- ================= SIDEBAR DESKTOP ================= --}}
    <aside
        class="fixed inset-y-0 left-0 z-40 hidden w-72 flex-col overflow-hidden bg-gradient-to-b from-emerald-950 via-emerald-900 to-slate-950 text-white lg:flex">
        <div class="flex items-center gap-3 px-6 py-5">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                <i class="fa-solid fa-chalkboard-user"></i>
            </span>
            <div class="min-w-0">
                <p class="truncate text-sm font-black tracking-tight">Portal Guru</p>
                <p class="truncate text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-200/70">
                    Babul Hasanah
                </p>
            </div>
        </div>

        <div class="mx-4 mb-3 rounded-2xl border border-white/10 bg-white/5 p-3">
            <div class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-400/20 text-emerald-200">
                    <i class="fa-solid {{ $ikonJenjang }}"></i>
                </span>
                <div class="min-w-0">
                    <p class="truncate text-[11px] font-black text-white">{{ $kodeJenjang }}</p>
                    <p class="truncate text-[9px] font-semibold uppercase tracking-wider text-emerald-200/60">
                        {{ $namaJenjang }}
                    </p>
                </div>
            </div>
        </div>

        <nav class="guru-scroll flex-1 space-y-4 overflow-y-auto px-4 pb-5">
            @foreach ($grupMenu as $judulGrup => $items)
                <div>
                    <p class="mb-1.5 px-2 text-[9px] font-black uppercase tracking-[0.18em] text-emerald-200/45">
                        {{ $judulGrup }}
                    </p>
                    <div class="space-y-1">
                        @foreach ($items as $item)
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
            <div class="flex items-center gap-3 rounded-2xl bg-white/5 p-3">
                @include('partials.avatar', [
                    'user' => $u,
                    'class' => 'h-9 w-9 text-xs',
                    'ring' => 'ring-2 ring-white/20',
                ])
                <div class="min-w-0 flex-1">
                    <p class="truncate text-[11px] font-black text-white">{{ $namaGuru }}</p>
                    <p class="truncate text-[9px] font-semibold uppercase tracking-wider text-emerald-200/60">Guru</p>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" title="Keluar"
                        class="grid h-8 w-8 place-items-center rounded-lg bg-rose-500/20 text-rose-200 transition hover:bg-rose-500 hover:text-white">
                        <i class="fa-solid fa-right-from-bracket text-xs"></i>
                    </button>
                </form>
            </div>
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
                        <i class="fa-solid fa-chalkboard-user"></i>
                    </span>
                    <div>
                        <p class="text-sm font-black">Portal Guru</p>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-emerald-200/70">
                            {{ $kodeJenjang }} · {{ $namaJenjang }}
                        </p>
                    </div>
                </div>
                <button type="button" @click="drawer = false" aria-label="Tutup menu"
                    class="grid h-9 w-9 place-items-center rounded-xl bg-white/10 text-white">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <nav class="guru-scroll flex-1 space-y-4 overflow-y-auto px-4 pb-5">
                @foreach ($grupMenu as $judulGrup => $items)
                    <div>
                        <p class="mb-1.5 px-2 text-[9px] font-black uppercase tracking-[0.18em] text-emerald-200/45">
                            {{ $judulGrup }}
                        </p>
                        <div class="space-y-1">
                            @foreach ($items as $item)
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
                <div class="flex items-center gap-3 rounded-2xl bg-white/5 p-3">
                    @include('partials.avatar', [
                        'user' => $u,
                        'class' => 'h-9 w-9 text-xs',
                        'ring' => 'ring-2 ring-white/20',
                    ])
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[11px] font-black text-white">{{ $namaGuru }}</p>
                        <p class="truncate text-[9px] font-semibold uppercase tracking-wider text-emerald-200/60">Guru</p>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="flex items-center gap-1.5 rounded-lg bg-rose-500/20 px-3 py-2 text-[10px] font-bold text-rose-200 hover:bg-rose-500 hover:text-white">
                            <i class="fa-solid fa-right-from-bracket"></i> Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>
    </div>

    {{-- ================= KONTEN UTAMA ================= --}}
    <div class="flex min-h-screen flex-col lg:pl-72">
        <header
            class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-slate-200/80 bg-white/90 px-4 backdrop-blur transition-colors dark:border-slate-800 dark:bg-slate-900/90 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" @click="drawer = true" aria-label="Buka menu"
                    class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300 lg:hidden">
                    <i class="fa-solid fa-bars-staggered"></i>
                </button>
                <div class="hidden h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300 lg:grid">
                    <i class="fa-solid {{ $ikonJenjang }}"></i>
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-black text-slate-900 dark:text-white">@yield('title', 'Portal Guru')</p>
                    <p class="truncate text-[10px] font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                        {{ $kodeJenjang }} · {{ $namaJenjang }}
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <span class="hidden text-[11px] font-bold text-slate-500 dark:text-slate-400 sm:inline">
                    Assalamu'alaikum, {{ $namaGuru }}
                </span>
                <button type="button" @click="toggleDarkMode()" aria-label="Ganti tema"
                    class="grid h-10 w-10 place-items-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-emerald-200 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:text-emerald-300">
                    <i class="fa-solid" :class="darkMode ? 'fa-sun' : 'fa-moon'"></i>
                </button>
            </div>
        </header>

        <main class="flex-1 px-4 pb-28 pt-4 sm:px-6 sm:pt-6 lg:px-8 lg:pb-10">
            @if (session('success'))
                <div
                    class="mb-5 flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                    <i class="fa-solid fa-circle-check mt-0.5"></i> {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div
                    class="mb-5 flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i> {{ session('error') }}
                </div>
            @endif
            @if ($errors->any())
                <div
                    class="mb-5 flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <span>Periksa kembali isian yang ditandai merah. {{ $errors->first() }}</span>
                </div>
            @endif

            @yield('content')

            <footer
                class="mt-8 flex flex-col gap-1 border-t border-slate-200/80 pt-4 text-[10px] font-semibold text-slate-400 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ now()->year }} Pondok Pesantren Babul Hasanah · Portal Guru</p>
                <p>Sistem Informasi Akademik</p>
            </footer>
        </main>
    </div>

    {{-- ================= BOTTOM NAV MOBILE ================= --}}
    <nav
        class="fixed bottom-0 left-0 right-0 z-30 grid grid-cols-5 border-t border-slate-200 bg-white/95 backdrop-blur dark:border-slate-800 dark:bg-slate-900/95 lg:hidden"
        style="padding-bottom: env(safe-area-inset-bottom);">
        @php
            $bawah = [
                ['label' => 'Beranda', 'route' => 'guru.dashboard', 'ikon' => 'fa-house', 'aktif' => 'guru.dashboard'],
                ['label' => 'Absensi', 'route' => 'guru.absensi.index', 'ikon' => 'fa-clipboard-check', 'aktif' => 'guru.absensi.*'],
                ['label' => 'Nilai', 'route' => 'guru.nilai.index', 'ikon' => 'fa-pen-to-square', 'aktif' => 'guru.nilai.*'],
                ['label' => 'Catatan', 'route' => 'guru.catatan.index', 'ikon' => 'fa-comment-dots', 'aktif' => 'guru.catatan.*'],
            ];
        @endphp
        @foreach ($bawah as $item)
            @php $aktif = request()->routeIs($item['aktif']); @endphp
            <a href="{{ route($item['route']) }}"
                class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-1.5 text-center transition {{ $aktif ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-400 dark:text-slate-500' }}">
                <span class="relative grid h-8 w-8 place-items-center rounded-xl {{ $aktif ? 'bg-emerald-100 dark:bg-emerald-500/15' : '' }}">
                    <i class="fa-solid {{ $item['ikon'] }} text-sm"></i>
                </span>
                <span class="max-w-full truncate text-[10px] font-black">{{ $item['label'] }}</span>
            </a>
        @endforeach
        <button type="button" @click="drawer = true"
            class="flex min-h-[56px] flex-col items-center justify-center gap-1 px-1 py-1.5 text-center text-slate-400 transition dark:text-slate-500">
            <span class="grid h-8 w-8 place-items-center rounded-xl">
                <i class="fa-solid fa-bars text-sm"></i>
            </span>
            <span class="max-w-full truncate text-[10px] font-black">Menu</span>
        </button>
    </nav>

</body>

</html>
