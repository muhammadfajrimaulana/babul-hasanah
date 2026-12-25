@php
    $ikon = $ikon ?? 'fa-inbox';
    $judul = $judul ?? 'Belum ada data';
    $pesan = $pesan ?? null;
@endphp

<div class="flex flex-col items-center rounded-3xl border border-emerald-900/5 bg-white px-5 py-8 text-center shadow-sm">
    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-lg text-emerald-500">
        <i class="fa-solid {{ $ikon }}"></i>
    </span>
    <p class="mt-3 text-sm font-semibold text-slate-700">{{ $judul }}</p>
    @if (!empty($pesan))
        <p class="mt-1 max-w-xs text-sm leading-relaxed text-slate-400">{{ $pesan }}</p>
    @endif
</div>
