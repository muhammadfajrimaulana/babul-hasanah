@extends('layouts.admin')

@php
    $bolehSemua = \App\Support\Akses::superAdmin(auth()->user());
    $kembali = route('super.pengguna.index', $bolehSemua ? [] : ['kategori' => 'wali_santri']);
@endphp

@section('title', ($bolehSemua ? 'Tambah Pengguna' : 'Tambah Wali Santri').' - Pondok Pesantren Babul Hasanah')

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
                        <i class="fa-solid fa-user-plus"></i>
                    </span>
                    <div class="min-w-0">
                        <a href="{{ $kembali }}"
                            class="inline-flex items-center gap-1.5 text-[10px] font-bold text-emerald-200 transition hover:text-white">
                            <i class="fa-solid fa-arrow-left"></i>
                            {{ $bolehSemua ? 'Kembali ke daftar pengguna' : 'Kembali ke daftar wali santri' }}
                        </a>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">
                            {{ $bolehSemua ? 'Tambah Pengguna' : 'Tambah Wali Santri' }}
                        </h1>
                        <p class="mt-2 max-w-xl text-xs leading-relaxed text-emerald-50/80">
                            {{ $bolehSemua
                                ? 'Buat akun baru untuk masuk ke panel sesuai perannya.'
                                : 'Buat akun wali santri dan tautkan ke santri yang akan dipantau.' }}
                        </p>
                    </div>
                </div>

                <span
                    class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                    <i class="fa-solid fa-shield-halved"></i>
                    {{ $bolehSemua ? 'Semua peran' : 'Peran terkunci' }}
                </span>
            </div>
        </section>

        <form action="{{ route('super.pengguna.store') }}" method="POST"
            class="space-y-5 rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
            @csrf
            @include('dashboard.pengguna._form', ['pengguna' => null])

            <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-5 dark:border-slate-800">
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan
                </button>
                <a href="{{ $kembali }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-500 transition hover:text-slate-700 dark:border-slate-700 dark:text-slate-400">
                    <i class="fa-solid fa-rotate-left"></i> Batal
                </a>
            </div>
        </form>
    </div>
@endsection
