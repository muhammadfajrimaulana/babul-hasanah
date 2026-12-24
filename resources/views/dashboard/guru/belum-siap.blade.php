@extends('layouts.guru')

@section('title', ($judul ?? 'Modul Guru').' - Pondok Pesantren Babul Hasanah')

@section('content')
    <div class="mx-auto max-w-2xl space-y-4 rounded-3xl border border-amber-200 bg-white p-6 shadow-sm dark:border-amber-500/30 dark:bg-slate-900 sm:p-8">
        <div
            class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-xl text-amber-600 dark:bg-amber-500/20 dark:text-amber-300">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <div class="space-y-1">
            <h1 class="text-lg font-black text-slate-900 dark:text-white">{{ $judul ?? 'Modul belum siap' }}</h1>
            <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                {{ $keterangan ?? 'Modul ini belum dapat digunakan karena data pendukung belum tersedia.' }}
            </p>
        </div>
        <div
            class="space-y-1 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
            <p class="font-bold text-slate-800 dark:text-white">Tindakan oleh pengelola sistem:</p>
            <p>Pastikan seluruh migrasi database sudah dijalankan, lalu muat ulang halaman ini.</p>
        </div>
        <a href="{{ route('guru.dashboard') }}"
            class="inline-flex items-center gap-2 text-xs font-bold text-emerald-700 hover:underline dark:text-emerald-400">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard Guru
        </a>
    </div>
@endsection
