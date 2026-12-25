@use('App\Support\MenuWali')
@use('App\Support\NotifikasiWali')

@php
    $navItems = MenuWali::bawah();
    $notifRingkas = NotifikasiWali::ringkasan(auth()->user());
    $belumDibaca = (int) ($notifRingkas['belum_dibaca'] ?? 0);
@endphp

<nav aria-label="Navigasi utama"
    class="fixed bottom-0 left-1/2 z-40 w-full max-w-[480px] -translate-x-1/2 border-t border-slate-200/70 bg-white/95 shadow-[0_-6px_20px_rgba(15,23,42,0.06)] backdrop-blur"
    style="padding-bottom: env(safe-area-inset-bottom);">
    <div class="grid grid-cols-4">
        @foreach ($navItems as $item)
            @php
                $aktif = false;
                foreach ((array) $item['aktif'] as $pola) {
                    if (request()->routeIs($pola)) {
                        $aktif = true;
                        break;
                    }
                }
            @endphp
            <a href="{{ route($item['route']) }}"
                class="relative flex min-h-[60px] flex-col items-center justify-center gap-1 px-1 py-2 text-[11px] font-semibold transition active:scale-95 {{ $aktif ? 'text-emerald-800' : 'text-slate-400' }}"
                @if ($aktif) aria-current="page" @endif>
                @if ($aktif)
                    <span class="absolute left-1/2 top-0 h-1 w-9 -translate-x-1/2 rounded-b-full bg-emerald-700"></span>
                @endif
                <span class="relative text-[18px] leading-none">
                    <i class="fa-solid {{ $item['ikon'] }}"></i>
                    @if ($item['kunci'] === 'notifikasi' && $belumDibaca > 0)
                        <span
                            class="absolute -right-3 -top-2 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-bold leading-none text-white">{{ $belumDibaca > 99 ? '99+' : $belumDibaca }}</span>
                    @endif
                </span>
                <span class="leading-none">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
