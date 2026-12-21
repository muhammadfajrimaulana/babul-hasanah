@extends('layouts.admin')

@section('title', $judul . ' - Akademik')

@section('content')
    <div class="space-y-5 pb-8">
        <section
            class="rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="flex items-center gap-3">
                <span
                    class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-white/10 text-base ring-1 ring-white/20">
                    <i class="fa-solid {{ $ikon }}"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-[10px] font-black uppercase tracking-wider text-emerald-200/80">
                        Akademik &amp; Prestasi
                    </p>
                    <h1 class="mt-0.5 text-xl font-black tracking-tight sm:text-2xl">{{ $judul }}</h1>
                </div>
            </div>
        </section>

        <section
            class="rounded-3xl border border-slate-200 bg-white p-10 text-center shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <span
                class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-screwdriver-wrench"></i>
            </span>
            <h2 class="mt-4 text-sm font-black text-slate-900 dark:text-white">Halaman belum tersedia</h2>
            <p class="mx-auto mt-1.5 max-w-md text-xs text-slate-500 dark:text-slate-400">
                Menu {{ $judul }} masih kosong dan akan dirombak pada tahap berikutnya.
            </p>
        </section>
    </div>
@endsection
