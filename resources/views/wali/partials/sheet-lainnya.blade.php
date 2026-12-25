@use('App\Support\MenuWali')

<div x-show="sheet" x-cloak class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-label="Menu lainnya">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-[2px]" @click="sheet = false"></div>
    <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-[480px] rounded-t-[1.75rem] bg-white px-3 pt-3 shadow-2xl"
        x-show="sheet" x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-y-6 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="translate-y-6 opacity-0"
        style="padding-bottom: calc(1rem + env(safe-area-inset-bottom));">
        <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-slate-200"></div>
        <h2 class="px-2 pb-2 text-base font-bold text-slate-800">Lainnya</h2>
        <div class="divide-y divide-slate-100">
            @foreach (MenuWali::lainnya() as $item)
                @if ($item['jenis'] === 'logout')
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="flex min-h-[52px] w-full items-center gap-3 px-2 py-3 text-left text-sm font-semibold text-rose-600 transition active:scale-[0.99] active:bg-rose-50">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[15px] {{ $item['warna'] }}">
                                <i class="fa-solid {{ $item['ikon'] }}"></i>
                            </span>
                            <span>{{ $item['label'] }}</span>
                        </button>
                    </form>
                @else
                    @php
                        if (!empty($item['route'])) {
                            $tautan = route($item['route']);
                        } else {
                            $tautan = route($item['url']) . ($item['anchor'] ?? '');
                        }
                    @endphp
                    <a href="{{ $tautan }}"
                        class="flex min-h-[52px] items-center gap-3 px-2 py-3 text-sm font-semibold text-slate-700 transition active:scale-[0.99] active:bg-slate-50">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[15px] {{ $item['warna'] }}">
                            <i class="fa-solid {{ $item['ikon'] }}"></i>
                        </span>
                        <span class="flex-1">{{ $item['label'] }}</span>
                        <i class="fa-solid fa-chevron-right text-[11px] text-slate-300"></i>
                    </a>
                @endif
            @endforeach
        </div>
    </div>
</div>
