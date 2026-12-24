@extends('layouts.admin')

@section('title', 'Absensi Guru Belum Siap - Pondok Pesantren Babul Hasanah')

@section('content')
    <div
        class="mx-auto max-w-2xl space-y-4 rounded-3xl border border-amber-200 bg-white p-6 shadow-sm dark:border-amber-500/30 dark:bg-slate-900 sm:p-8">
        <div
            class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-xl text-amber-600 dark:bg-amber-500/20 dark:text-amber-300">
            <i class="fa-solid fa-database"></i>
        </div>
        <div class="space-y-1">
            <h2 class="text-lg font-black text-slate-900 dark:text-white">Tabel absensi guru belum tersedia</h2>
            <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                Halaman ini membutuhkan tabel <code class="font-mono">absensi_mengajar_guru</code> dan role
                <code class="font-mono">guru</code> pada tabel <code class="font-mono">users</code>. Migrasi sudah
                disiapkan di folder <code class="font-mono">database/migrations</code>, tetapi belum dijalankan.
            </p>
        </div>
        <div
            class="space-y-1 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
            <p class="font-bold text-slate-800 dark:text-white">Dijalankan oleh manusia (bukan AI):</p>
            <p class="font-mono">php artisan migrate</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Setelah migrasi selesai, muat ulang halaman ini.</p>
        </div>
        <a href="{{ route(\App\Support\Akses::dashboardRoute(auth()->user())) }}"
            class="inline-flex items-center gap-2 text-xs font-bold text-emerald-700 hover:underline dark:text-emerald-400">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>
@endsection
