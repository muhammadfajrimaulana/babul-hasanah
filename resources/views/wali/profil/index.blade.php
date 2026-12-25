@extends('layouts.wali')

@use('App\Support\Avatar')
@use('App\Support\Wali')

@section('title', 'Profil - Portal Wali Santri')

@section('header')
    @include('wali.partials.header', [
        'judul' => 'Profil',
        'subjudul' => 'Akun wali santri',
        'kembali' => route('wali.beranda'),
    ])
@endsection

@section('content')
    @php
        $foto = Avatar::url($user);
        $inisial = Wali::inisial($user->name);
    @endphp

    <div class="space-y-4 px-4 pt-4">
        @include('wali.partials.galat')

        {{-- KARTU PROFIL --}}
        <section class="rounded-3xl border border-emerald-900/5 bg-white p-5 text-center shadow-sm">
            <div class="mx-auto flex h-20 w-20 items-center justify-center overflow-hidden rounded-full border-4 border-emerald-100 bg-emerald-700 text-2xl font-extrabold text-white shadow-sm">
                @if ($foto)
                    <img src="{{ $foto }}" alt="Foto {{ $user->name }}" class="h-full w-full object-cover">
                @else
                    {{ $inisial }}
                @endif
            </div>
            <h2 class="mt-3 text-lg font-extrabold leading-tight text-slate-800">{{ $user->name }}</h2>
            <span
                class="mt-1.5 inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                Wali Santri
            </span>

            <div class="mt-4 space-y-2 text-left">
                <div class="flex items-center gap-3 rounded-2xl bg-slate-50 px-3.5 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-emerald-600">
                        <i class="fa-solid fa-phone text-sm"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs text-slate-400">Nomor HP</p>
                        <p class="truncate text-sm font-semibold text-slate-700">{{ $user->phone ?: 'Belum diisi' }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 rounded-2xl bg-slate-50 px-3.5 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-emerald-600">
                        <i class="fa-solid fa-envelope text-sm"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs text-slate-400">Email</p>
                        <p class="truncate text-sm font-semibold text-slate-700">{{ $user->email ?: 'Belum diisi' }}</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- DAFTAR ANAK & HUBUNGAN --}}
        <section class="rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm">
            <h3 class="text-base font-bold text-emerald-900">Anak Saya</h3>

            @if ($anakList->isEmpty())
                <p class="mt-3 rounded-2xl bg-slate-50 px-4 py-4 text-center text-sm text-slate-400">
                    Belum ada data anak yang tertaut ke akun ini.
                </p>
            @else
                <div class="mt-2 divide-y divide-slate-100">
                    @foreach ($anakList as $anak)
                        <a href="{{ route('wali.anak.show', ['santri' => $anak->id]) }}"
                            class="flex min-h-11 items-center gap-3 py-3 transition active:scale-[0.99]">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border-2 border-emerald-400 bg-emerald-50 text-xs font-bold text-emerald-800">
                                {{ Wali::inisial($anak->nama_lengkap) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-700">{{ $anak->nama_lengkap }}</p>
                                <p class="truncate text-xs text-slate-400">
                                    {{ Wali::labelJenjangKelas($anak) }} • Hubungan: {{ $hubunganAnak[$anak->id] ?? 'Wali Santri' }}
                                </p>
                            </div>
                            <i class="fa-solid fa-chevron-right text-xs text-slate-300"></i>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- PENGATURAN AKUN --}}
        <section id="pengaturan" class="scroll-mt-4 rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm">
            <h3 class="text-base font-bold text-emerald-900">Pengaturan Akun</h3>

            <div class="mt-2 divide-y divide-slate-100">
                <a href="{{ route('wali.profil.kata-sandi') }}"
                    class="flex min-h-[52px] items-center gap-3 py-3 transition active:scale-[0.99]">
                    <span
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                        <i class="fa-solid fa-lock text-sm"></i>
                    </span>
                    <span class="flex-1 text-sm font-semibold text-slate-700">Ubah Kata Sandi</span>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-300"></i>
                </a>

                <a href="{{ route('wali.bantuan') }}"
                    class="flex min-h-[52px] items-center gap-3 py-3 transition active:scale-[0.99]">
                    <span
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sky-50 text-sky-600">
                        <i class="fa-solid fa-circle-question text-sm"></i>
                    </span>
                    <span class="flex-1 text-sm font-semibold text-slate-700">Pusat Bantuan</span>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-300"></i>
                </a>

                <a href="{{ route('wali.tentang') }}"
                    class="flex min-h-[52px] items-center gap-3 py-3 transition active:scale-[0.99]">
                    <span
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-violet-50 text-violet-600">
                        <i class="fa-solid fa-circle-info text-sm"></i>
                    </span>
                    <span class="flex-1 text-sm font-semibold text-slate-700">Tentang Aplikasi</span>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-300"></i>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="flex min-h-[52px] w-full items-center gap-3 py-3 text-left transition active:scale-[0.99]">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                            <i class="fa-solid fa-right-from-bracket text-sm"></i>
                        </span>
                        <span class="flex-1 text-sm font-semibold text-rose-600">Keluar</span>
                    </button>
                </form>
            </div>
        </section>

        <p class="pb-2 text-center text-xs text-slate-400">Portal Wali Santri • Tahun Ajaran {{ $tahun }}</p>
    </div>
@endsection
