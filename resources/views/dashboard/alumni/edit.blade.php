@extends('layouts.admin')

@section('title', 'Edit Alumni - ' . $alumni->nama)

@section('content')
    @php
        $kataNama = array_values(array_filter(
            preg_split('/\s+/u', trim((string) ($alumni->nama ?? ''))) ?: [],
            fn ($k) => $k !== ''
        ));
        $inisial = '?';
        if ($kataNama !== []) {
            $inisial = mb_strtoupper(mb_substr($kataNama[0], 0, 1));
            if (count($kataNama) > 1) {
                $inisial .= mb_strtoupper(mb_substr($kataNama[1], 0, 1));
            }
        }
        $tautanSiap = \App\Support\Kelulusan::siapTautan();
    @endphp

    <div class="w-full space-y-5 pb-8">

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="font-black"><i class="fa-solid fa-circle-exclamation mr-1"></i> Data belum bisa disimpan:</p>
                <ul class="mt-1.5 list-disc space-y-0.5 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- HERO --}}
        <section class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6 lg:px-8 lg:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex min-w-0 items-start gap-4">
                    @if ($alumni->foto_url)
                        <img src="{{ $alumni->foto_url }}" alt="Foto {{ $alumni->nama }}"
                            class="h-16 w-16 shrink-0 rounded-2xl object-cover ring-2 ring-white/25 sm:h-20 sm:w-20">
                    @else
                        <span class="relative grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-white/10 text-xl font-black tracking-wide ring-1 ring-white/25 sm:h-20 sm:w-20 sm:text-2xl">
                            {{ $inisial }}
                        </span>
                    @endif
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-pen-to-square"></i> Edit Data Alumni
                        </span>
                        <h1 class="mt-2 break-words text-xl font-black leading-tight tracking-tight sm:text-2xl lg:text-3xl">{{ $alumni->nama }}</h1>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            @include('dashboard.alumni._status', ['alumni' => $alumni, 'tautanSiap' => $tautanSiap])
                            <span class="text-[11px] font-semibold text-emerald-50/90">
                                {{ $alumni->jenjang ?: '-' }} &bull; Angkatan {{ $alumni->tahun_lulus ?: '-' }}
                                @if ($alumni->nisn)
                                    &bull; NISN {{ $alumni->nisn }}
                                @endif
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                    <a href="{{ route('admin.alumni.show', $alumni) }}"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-4 focus:ring-white/20 sm:flex-none">
                        <i class="fa-solid fa-eye"></i> Lihat Detail
                    </a>
                    <a href="{{ route('admin.alumni.index') }}"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-xs font-bold text-white ring-1 ring-white/20 transition hover:bg-white/20 focus:outline-none focus:ring-4 focus:ring-white/20 sm:flex-none">
                        <i class="fa-solid fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </section>

        <form action="{{ route('admin.alumni.update', $alumni) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            @include('dashboard.alumni._form')

            {{-- FOOTER AKSI --}}
            <div class="flex flex-col-reverse gap-2 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
                <p class="flex items-center gap-2 text-[10px] font-semibold text-slate-400">
                    <i class="fa-solid fa-shield-halved text-emerald-600 dark:text-emerald-400"></i>
                    Perubahan langsung tampil di halaman detail alumni setelah disimpan.
                </p>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <a href="{{ route('admin.alumni.show', $alumni) }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-5 py-2.5 text-xs font-bold text-slate-600 transition hover:border-emerald-300 hover:bg-emerald-50/50 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                        <i class="fa-solid fa-xmark text-[10px]"></i> Batal
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-6 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-500/20 active:scale-95">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection
