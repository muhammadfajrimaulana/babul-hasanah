<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0F5C43">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Babul Hasanah">
    <meta name="application-name" content="Babul Hasanah">
    <title>@yield('title', 'Portal Wali Santri - Babul Hasanah')</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/img/pwa/icon-192.png') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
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

        .wali-scroll {
            scrollbar-width: none;
        }

        .wali-scroll::-webkit-scrollbar {
            display: none;
        }
    </style>
    @stack('styles')
</head>

<body class="min-h-dvh bg-[#e8eeeb] text-slate-800 antialiased selection:bg-emerald-200" x-data="{ sheet: false }">

    {{-- Overlay skeleton saat berpindah halaman --}}
    <div id="wali-skeleton" class="fixed inset-0 z-[90] hidden bg-[#f5f8f6]" aria-hidden="true">
        <div class="mx-auto flex min-h-dvh w-full max-w-[480px] flex-col bg-[#f5f8f6]">
            <div class="h-44 animate-pulse rounded-b-[2rem] bg-gradient-to-b from-emerald-800 to-emerald-600"></div>
            <div class="space-y-4 px-4 pt-4">
                <div class="animate-pulse rounded-3xl bg-white p-4 shadow-sm">
                    <div class="h-3 w-24 rounded-full bg-slate-200"></div>
                    <div class="mt-2 h-5 w-40 rounded-full bg-slate-200"></div>
                    <div class="mt-4 h-9 w-full rounded-full bg-emerald-50"></div>
                </div>
                <div class="animate-pulse rounded-3xl bg-white p-4 shadow-sm">
                    <div class="grid grid-cols-5 gap-3">
                        @for ($i = 0; $i < 10; $i++)
                            <div class="flex flex-col items-center gap-2">
                                <span class="h-11 w-11 rounded-full bg-slate-100"></span>
                                <span class="h-2 w-10 rounded-full bg-slate-100"></span>
                            </div>
                        @endfor
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="h-40 animate-pulse rounded-3xl bg-white shadow-sm"></div>
                    <div class="h-40 animate-pulse rounded-3xl bg-white shadow-sm"></div>
                </div>
            </div>
        </div>
    </div>

    <div id="wali-shell"
        class="relative mx-auto flex min-h-dvh w-full max-w-[480px] flex-col overflow-x-hidden bg-[#f5f8f6] shadow-[0_0_45px_rgba(15,92,67,0.10)]">

        {{-- Indikator tarik untuk memuat ulang (Beranda) --}}
        <div id="wali-pull"
            class="pointer-events-none absolute left-1/2 top-0 z-30 flex -translate-x-1/2 items-center gap-2 rounded-full bg-white px-4 py-2 text-xs font-semibold text-emerald-800 opacity-0 shadow-lg transition-transform duration-150"
            style="transform: translateY(-56px);" aria-hidden="true">
            <i class="fa-solid fa-rotate-right text-emerald-600"></i>
            <span data-pull-text>Tarik untuk memuat ulang</span>
        </div>

        @yield('header')

        <main id="wali-main" class="flex-1 pb-28" @yield('main_attrs')>
            @if (session('success'))
                <div id="wali-toast"
                    class="mx-4 mt-4 flex items-start gap-2 rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 shadow-sm">
                    <i class="fa-solid fa-circle-check mt-0.5 text-emerald-600"></i>
                    <span class="flex-1">{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div id="wali-toast"
                    class="mx-4 mt-4 flex items-start gap-2 rounded-2xl border border-rose-100 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700 shadow-sm">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <span class="flex-1">{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div id="wali-toast"
                    class="mx-4 mt-4 flex items-start gap-2 rounded-2xl border border-amber-100 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800 shadow-sm">
                    <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                    <span class="flex-1">Periksa kembali isian yang ditandai. {{ $errors->first() }}</span>
                </div>
            @endif

            @yield('content')
        </main>

        @include('wali.partials.bottom-nav')
        @include('wali.partials.sheet-lainnya')
    </div>

    <script>
        (function() {
            'use strict';

            var skeleton = document.getElementById('wali-skeleton');
            var shell = document.getElementById('wali-shell');

            function tampilkanSkeleton() {
                if (!skeleton) return;
                skeleton.classList.remove('hidden');
                skeleton.setAttribute('aria-hidden', 'false');
            }

            function sembunyikanSkeleton() {
                if (!skeleton) return;
                skeleton.classList.add('hidden');
                skeleton.setAttribute('aria-hidden', 'true');
            }

            window.addEventListener('pageshow', sembunyikanSkeleton);

            // Tampilkan skeleton singkat ketika berpindah halaman di dalam portal.
            if (shell) {
                shell.addEventListener('click', function(event) {
                    var anchor = event.target.closest ? event.target.closest('a') : null;
                    if (!anchor) return;
                    if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                    if (anchor.target === '_blank' || anchor.hasAttribute('download')) return;
                    if (anchor.hasAttribute('data-no-skeleton')) return;

                    var href = anchor.getAttribute('href') || '';
                    if (href === '' || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) return;
                    if (href.indexOf('mailto:') === 0 || href.indexOf('tel:') === 0) return;

                    var tujuan;
                    try {
                        tujuan = new URL(anchor.href, window.location.href);
                    } catch (e) {
                        return;
                    }

                    if (tujuan.origin !== window.location.origin) return;
                    if (tujuan.pathname.indexOf('/wali') !== 0) return;
                    if (tujuan.pathname === window.location.pathname && tujuan.search === window.location.search &&
                        tujuan.hash !== '') return;

                    window.setTimeout(function() {
                        if (!event.defaultPrevented) tampilkanSkeleton();
                    }, 160);
                });

                shell.addEventListener('submit', function(event) {
                    var form = event.target;
                    if (!form || form.method.toLowerCase() !== 'get') return;
                    if (form.hasAttribute('data-no-skeleton')) return;

                    window.setTimeout(function() {
                        if (!event.defaultPrevented) tampilkanSkeleton();
                    }, 160);
                });
            }

            // Sembunyikan toast otomatis.
            window.setTimeout(function() {
                var toast = document.getElementById('wali-toast');
                if (toast) {
                    toast.style.transition = 'opacity .3s ease';
                    toast.style.opacity = '0';
                    window.setTimeout(function() { toast.remove(); }, 320);
                }
            }, 4500);

            // Pull-to-refresh khusus Beranda (main[data-pull]).
            var main = document.getElementById('wali-main');
            var indikator = document.getElementById('wali-pull');

            if (main && indikator && main.hasAttribute('data-pull')) {
                var startY = 0;
                var jarak = 0;
                var aktif = false;
                var sibuk = false;
                var teks = indikator.querySelector('[data-pull-text]');

                function aturJarak(nilai) {
                    jarak = nilai;
                    indikator.style.transform = 'translateY(' + (nilai - 56) + 'px)';
                    indikator.style.opacity = nilai > 4 ? '1' : '0';
                    if (teks) {
                        teks.textContent = nilai >= 60 ? 'Lepaskan untuk memuat ulang' : 'Tarik untuk memuat ulang';
                    }
                }

                document.addEventListener('touchstart', function(event) {
                    if (sibuk || event.touches.length !== 1) return;
                    if ((window.scrollY || document.documentElement.scrollTop || 0) > 0) return;
                    startY = event.touches[0].clientY;
                    aktif = true;
                    jarak = 0;
                }, { passive: true });

                document.addEventListener('touchmove', function(event) {
                    if (!aktif) return;
                    var delta = event.touches[0].clientY - startY;
                    if (delta <= 0) {
                        aturJarak(0);
                        return;
                    }
                    if ((window.scrollY || document.documentElement.scrollTop || 0) > 0) {
                        aktif = false;
                        aturJarak(0);
                        return;
                    }
                    if (event.cancelable) event.preventDefault();
                    aturJarak(Math.min(delta * 0.5, 84));
                }, { passive: false });

                document.addEventListener('touchend', function() {
                    if (!aktif) return;
                    aktif = false;

                    if (jarak >= 60) {
                        sibuk = true;
                        if (teks) teks.textContent = 'Memuat ulang...';
                        indikator.style.transform = 'translateY(14px)';
                        window.location.reload();
                    } else {
                        aturJarak(0);
                    }
                }, { passive: true });
            }

            // Registrasi service worker PWA.
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function() {
                    navigator.serviceWorker.register('/sw.js').catch(function() {});
                });
            }
        })();
    </script>

    @stack('scripts')
</body>

</html>
