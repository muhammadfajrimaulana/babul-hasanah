@if (session('success') || session('error') || $errors->any())
    <div class="pointer-events-none fixed right-4 top-20 z-[80] w-[min(24rem,calc(100vw-2rem))] space-y-2"
        x-data="{ tampil: true }" x-init="setTimeout(() => tampil = false, 6500)">
        @if (session('success'))
            <div x-show="tampil" x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2" x-transition:leave="transition ease-in duration-150"
                x-transition:leave-end="opacity-0 translate-y-2"
                class="pointer-events-auto flex items-start gap-3 rounded-2xl border border-emerald-200 bg-white p-4 shadow-xl shadow-emerald-950/10 dark:border-emerald-500/30 dark:bg-slate-900"
                role="status">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                    <i class="fa-solid fa-circle-check text-sm"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-black text-slate-900 dark:text-white">Berhasil</p>
                    <p class="mt-0.5 text-[11px] font-medium leading-relaxed text-slate-600 dark:text-slate-300">
                        {{ session('success') }}
                    </p>
                </div>
                <button type="button" @click="tampil = false" aria-label="Tutup notifikasi"
                    class="text-slate-400 transition hover:text-slate-600 dark:hover:text-slate-200">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
        @endif

        @if (session('error'))
            <div x-show="tampil" x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2" x-transition:leave="transition ease-in duration-150"
                x-transition:leave-end="opacity-0 translate-y-2"
                class="pointer-events-auto flex items-start gap-3 rounded-2xl border border-rose-200 bg-white p-4 shadow-xl shadow-rose-950/10 dark:border-rose-500/30 dark:bg-slate-900"
                role="alert">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300">
                    <i class="fa-solid fa-circle-exclamation text-sm"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-black text-slate-900 dark:text-white">Gagal</p>
                    <p class="mt-0.5 text-[11px] font-medium leading-relaxed text-slate-600 dark:text-slate-300">
                        {{ session('error') }}
                    </p>
                </div>
                <button type="button" @click="tampil = false" aria-label="Tutup notifikasi"
                    class="text-slate-400 transition hover:text-slate-600 dark:hover:text-slate-200">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
        @endif

        @if ($errors->any())
            <div x-show="tampil" x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2" x-transition:leave="transition ease-in duration-150"
                x-transition:leave-end="opacity-0 translate-y-2"
                class="pointer-events-auto flex items-start gap-3 rounded-2xl border border-rose-200 bg-white p-4 shadow-xl shadow-rose-950/10 dark:border-rose-500/30 dark:bg-slate-900"
                role="alert">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300">
                    <i class="fa-solid fa-circle-exclamation text-sm"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-black text-slate-900 dark:text-white">Data belum dapat disimpan</p>
                    <p class="mt-0.5 text-[11px] font-medium leading-relaxed text-slate-600 dark:text-slate-300">
                        {{ $errors->first() }}
                    </p>
                </div>
                <button type="button" @click="tampil = false" aria-label="Tutup notifikasi"
                    class="text-slate-400 transition hover:text-slate-600 dark:hover:text-slate-200">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
        @endif
    </div>
@endif
