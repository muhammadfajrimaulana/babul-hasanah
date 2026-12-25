@php
    $galat = $galat ?? null;
@endphp

@if (!empty($galat))
    <div class="rounded-3xl border border-rose-100 bg-white p-5 text-center shadow-sm">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-500">
            <i class="fa-solid fa-triangle-exclamation text-lg"></i>
        </span>
        <p class="mt-3 text-sm font-semibold text-slate-700">Gagal memuat data</p>
        <p class="mt-1 text-sm leading-relaxed text-slate-500">{{ $galat }}</p>
        <a href="{{ request()->fullUrl() }}"
            class="mt-4 inline-flex min-h-11 items-center justify-center gap-2 rounded-2xl bg-[#0f5c43] px-5 py-2.5 text-sm font-semibold text-white transition active:scale-95">
            <i class="fa-solid fa-rotate-right text-xs"></i> Coba lagi
        </a>
    </div>
@endif
