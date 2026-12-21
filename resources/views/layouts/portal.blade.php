<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>@yield('title', 'Portal Wali Santri - Pondok Pesantren Babul Hasanah')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>

<body class="bg-slate-100 text-slate-900 font-sans antialiased">

    <div class="min-h-screen flex flex-col justify-between">
        <!-- Top Navbar Portal -->
        <div class="sticky top-0 z-20">
        <header
            class="bg-white border-b border-slate-200 py-3 px-4 sm:py-4 sm:px-6 lg:px-10 flex items-center justify-between gap-3 shadow-sm">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-9 h-9 sm:w-10 sm:h-10 shrink-0 rounded-xl bg-emerald-500 text-slate-900 flex items-center justify-center font-black">
                    <i class="fa-solid fa-house-user"></i>
                </div>
                <div class="min-w-0">
                    <h1 class="font-black text-slate-900 text-sm sm:text-base truncate">Portal Wali Santri</h1>
                    <p class="text-[10px] text-emerald-600 font-semibold uppercase tracking-wider truncate">Pondok Pesantren
                        Babul Hasanah</p>
                </div>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <span class="text-xs font-bold text-slate-700 hidden sm:inline">Halo, {{ Auth::user()->name }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="bg-red-50 text-red-600 hover:bg-red-600 hover:text-white px-3 sm:px-4 py-2 rounded-xl text-xs font-bold transition duration-300 whitespace-nowrap">
                        <i class="fa-solid fa-right-from-bracket sm:mr-1.5"></i><span class="hidden sm:inline">Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <!-- Menu Navigasi Portal -->
        <nav class="bg-white border-b border-slate-200">
            <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-10">
                <div class="nav-scroll flex items-center gap-1.5 overflow-x-auto py-2">
                    @php
                        $navClass = fn (bool $aktif) => 'inline-flex shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-[11px] font-bold transition '
                            .($aktif
                                ? 'bg-emerald-700 text-white shadow-sm'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-emerald-700');
                    @endphp

                    <a href="{{ route('portal.dashboard') }}" class="{{ $navClass(request()->routeIs('portal.dashboard')) }}">
                        <i class="fa-solid fa-house"></i> Beranda
                    </a>
                    <a href="{{ route('portal.nilai') }}" class="{{ $navClass(request()->routeIs('portal.nilai*')) }}">
                        <i class="fa-solid fa-book-open"></i> Nilai Santri
                    </a>
                    <a href="{{ route('portal.kegiatan.index') }}" class="{{ $navClass(request()->routeIs('portal.kegiatan*')) }}">
                        <i class="fa-solid fa-person-running"></i> Kegiatan Anak
                    </a>
                    <a href="{{ route('portal.prestasi') }}" class="{{ $navClass(request()->routeIs('portal.prestasi*')) }}">
                        <i class="fa-solid fa-trophy"></i> Prestasi
                    </a>
                    <a href="{{ route('portal.pengumuman.index') }}" class="{{ $navClass(request()->routeIs('portal.pengumuman*')) }}">
                        <i class="fa-solid fa-bullhorn"></i> Pengumuman
                    </a>
                    <a href="{{ route('portal.izin.index') }}" class="{{ $navClass(request()->routeIs('portal.izin*')) }}">
                        <i class="fa-solid fa-plane-departure"></i> Izin Pulang
                    </a>
                    <a href="{{ route('portal.pengajuan.index') }}" class="{{ $navClass(request()->routeIs('portal.pengajuan*')) }}">
                        <i class="fa-solid fa-pen-to-square"></i> Ajukan Perubahan
                    </a>
                    <a href="{{ route('portal.dokumen.index') }}" class="{{ $navClass(request()->routeIs('portal.dokumen*')) }}">
                        <i class="fa-solid fa-folder-open"></i> Dokumen
                    </a>
                </div>
            </div>
        </nav>
        </div>

        <!-- Main Content (Tempat yield masuk) -->
        <main class="flex-1 max-w-7xl w-full mx-auto p-4 sm:p-6 lg:p-8">
            @if (session('success'))
                <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-700">
                    <i class="fa-solid fa-circle-check mr-1"></i> {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">
                    <i class="fa-solid fa-circle-exclamation mr-1"></i> {{ session('error') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">
                    <i class="fa-solid fa-circle-exclamation mr-1"></i> Periksa kembali isian yang ditandai merah.
                </div>
            @endif
            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-slate-200 py-4 px-4 text-center text-[11px] sm:text-xs text-slate-400">
            &copy; 2026 Pondok Pesantren Babul Hasanah. All rights reserved.
        </footer>
    </div>

</body>

</html>
