@php
    $penggunaAvatar = $user ?? auth()->user();
    $urlAvatar = \App\Support\Avatar::url($penggunaAvatar);
    $inisialAvatar = \App\Support\Avatar::inisial($penggunaAvatar);
    $warnaAvatar = \App\Support\Avatar::warna($penggunaAvatar);
    $kelasAvatar = $class ?? 'h-9 w-9 text-[11px]';
    $ringAvatar = $ring ?? 'ring-2 ring-white/80 dark:ring-slate-700';
@endphp
<span
    class="relative inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-gradient-to-br {{ $warnaAvatar }} font-black leading-none text-white {{ $ringAvatar }} {{ $kelasAvatar }}">
    <span data-inisial-avatar class="{{ $urlAvatar ? 'hidden' : '' }}">{{ $inisialAvatar }}</span>
    @if ($urlAvatar)
        <img src="{{ $urlAvatar }}" alt="Foto profil {{ $penggunaAvatar?->name }}" loading="lazy"
            class="absolute inset-0 h-full w-full object-cover object-center"
            onerror="this.style.display='none'; const i=this.parentElement.querySelector('[data-inisial-avatar]'); if(i){i.classList.remove('hidden');}">
    @endif
</span>
