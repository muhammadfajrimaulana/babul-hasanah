@php
    $kembali = $kembali ?? route('wali.beranda');
    $judul = $judul ?? 'Portal Wali Santri';
@endphp

<header
    class="relative overflow-hidden rounded-b-[1.9rem] bg-gradient-to-br from-[#0a3f2e] via-[#0f5c43] to-[#176e54] px-4 pb-6 pt-4 text-white shadow-[0_10px_28px_rgba(15,92,67,0.20)]">
    <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-20 w-full opacity-20" viewBox="0 0 480 100"
        preserveAspectRatio="none" aria-hidden="true">
        <path d="M0,55 C90,10 175,95 265,55 C350,15 415,75 480,40 L480,100 L0,100 Z" fill="rgba(255,255,255,0.35)">
        </path>
        <path d="M0,78 C110,38 190,105 300,72 C380,48 430,82 480,64 L480,100 L0,100 Z" fill="rgba(255,255,255,0.22)">
        </path>
    </svg>

    <div class="relative flex items-center gap-3">
        <a href="{{ $kembali }}" aria-label="Kembali"
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur transition active:scale-95">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div class="min-w-0 flex-1">
            <h1 class="truncate text-[19px] font-extrabold leading-tight tracking-tight">{{ $judul }}</h1>
            @if (!empty($subjudul))
                <p class="mt-0.5 truncate text-xs text-emerald-50/80">{{ $subjudul }}</p>
            @endif
        </div>
    </div>
</header>
