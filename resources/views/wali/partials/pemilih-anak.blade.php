@if (($anakList ?? collect())->count() > 1)
    <div class="wali-scroll -mx-4 flex gap-2 overflow-x-auto px-4 pb-1">
        @foreach ($anakList as $pilihan)
            <a href="{{ request()->fullUrlWithQuery(['anak' => $pilihan->id]) }}"
                class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-2 text-sm font-semibold transition active:scale-95 {{ ($anak ?? null) && $anak->id === $pilihan->id ? 'border-emerald-700 bg-emerald-700 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-500' }}">
                <i class="fa-solid fa-user text-[11px]"></i>
                <span>{{ $pilihan->nama_lengkap }}</span>
            </a>
        @endforeach
    </div>
@endif
