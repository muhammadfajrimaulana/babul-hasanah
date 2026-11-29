@extends('layouts.admin')

@php
    $bolehSemua = \App\Support\Akses::superAdmin(auth()->user());
    $kembali = route('super.pengguna.index', $bolehSemua ? [] : ['kategori' => 'wali_santri']);
@endphp

@section('title', ($bolehSemua ? 'Ubah Pengguna' : 'Ubah Wali Santri').' - Pondok Pesantren Babul Hasanah')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6 pb-8">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-user-pen"></i>
                    </span>
                    <div class="min-w-0">
                        <a href="{{ $kembali }}"
                            class="inline-flex items-center gap-1.5 text-[10px] font-bold text-emerald-200 transition hover:text-white">
                            <i class="fa-solid fa-arrow-left"></i>
                            {{ $bolehSemua ? 'Kembali ke daftar pengguna' : 'Kembali ke daftar wali santri' }}
                        </a>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">
                            {{ $bolehSemua ? 'Ubah Pengguna' : 'Ubah Wali Santri' }}
                        </h1>
                        <p class="mt-2 max-w-xl text-xs leading-relaxed text-emerald-50/80">
                            Perbarui data akun
                            <b class="text-white">{{ $pengguna->name }}</b>.
                            Kolom kata sandi boleh dikosongkan bila tidak diubah.
                        </p>
                    </div>
                </div>

                <span
                    class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                    <i class="fa-solid fa-circle-info"></i>
                    {{ $roles[$pengguna->role] ?? $pengguna->role }}
                </span>
            </div>
        </section>

        <form action="{{ route('super.pengguna.update', $pengguna) }}" method="POST"
            class="space-y-5 rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
            @csrf
            @method('PUT')

            <div
                class="flex items-center gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                <span
                    class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-emerald-100 text-xs font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                    {{ mb_strtoupper(mb_substr($pengguna->name, 0, 1)) }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-black text-emerald-900 dark:text-emerald-200">{{ $pengguna->name }}</p>
                    <p class="mt-0.5 truncate text-[10px] text-emerald-800/70 dark:text-emerald-200/70">{{ $pengguna->email }}</p>
                </div>
            </div>

            @include('dashboard.pengguna._form', ['pengguna' => $pengguna])

            <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-5 dark:border-slate-800">
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                </button>
                <a href="{{ $kembali }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-500 transition hover:text-slate-700 dark:border-slate-700 dark:text-slate-400">
                    <i class="fa-solid fa-rotate-left"></i> Batal
                </a>
            </div>
        </form>
    </div>
@endsection
