@extends('layouts.admin')

@section('title', 'Kurikulum - Akademik')

@use('App\Support\Akademik')
@use('App\Support\Jenjang')

@section('content')
    @php
        $slugAdmin = auth()->user()->jenjangSlug();
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $totalTerbit = $kurikulum->where('status', 'published')->count();
        $totalDraft = $kurikulum->where('status', '!=', 'published')->count();
    @endphp

    <div class="w-full space-y-5">
        {{-- HERO --}}
        <div class="relative w-full overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 px-6 py-6 text-white shadow-lg sm:px-8 sm:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>
            <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-book-open"></i>
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-graduation-cap"></i> Akademik
                        </span>
                        <h2 class="mt-2 text-xl font-black tracking-tight sm:text-2xl">Kurikulum</h2>
                        <p class="mt-1 max-w-2xl text-[11px] leading-relaxed text-emerald-100/80">
                            Susun kurikulum per jenjang dan semester. Kurikulum berstatus draft belum tampil di portal wali.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/20 px-3 py-1.5 text-[10px] font-black text-emerald-100 ring-1 ring-emerald-300/30">
                        <i class="fa-solid fa-circle-check"></i> {{ $totalTerbit }} terbit
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-400/20 px-3 py-1.5 text-[10px] font-black text-amber-100 ring-1 ring-amber-300/30">
                        <i class="fa-solid fa-pen-ruler"></i> {{ $totalDraft }} draft
                    </span>
                    @if ($bisaUbah)
                        <a href="{{ route('admin.akademik.kurikulum.create', ['jenjang' => $filter['jenjang']]) }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-800 shadow-sm transition hover:bg-emerald-50">
                            <i class="fa-solid fa-plus"></i> Tambah Kurikulum
                        </a>
                    @endif
                </div>
            </div>
        </div>

        @include('dashboard.akademik._peringatan-jenjang')

        @if (session('success'))
            <div class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mt-0.5"></i>{{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>{{ session('error') }}
            </div>
        @endif

        {{-- FILTER --}}
        <form method="GET" action="{{ route('admin.akademik.kurikulum.index') }}"
            class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
            <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 {{ $slugAdmin ? 'xl:grid-cols-3' : 'xl:grid-cols-4' }}">
                @if ($slugAdmin)
                    <input type="hidden" name="jenjang" value="{{ $slugAdmin }}">
                @else
                    <div class="space-y-1.5">
                        <label for="filter-kurikulum-jenjang" class="{{ $labelCls }}">Jenjang</label>
                        <select id="filter-kurikulum-jenjang" name="jenjang" class="{{ $inputCls }}">
                            <option value="">Semua jenjang</option>
                            @foreach ($daftarJenjang as $j)
                                <option value="{{ $j['slug'] }}" @selected($filter['jenjang'] === $j['slug'])>
                                    {{ $j['kode'] }} — {{ $j['nama'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="space-y-1.5">
                    <label for="filter-kurikulum-tahun" class="{{ $labelCls }}">Tahun Ajaran</label>
                    <select id="filter-kurikulum-tahun" name="tahun_ajaran" class="{{ $inputCls }}">
                        @foreach (Akademik::tahunAjaranPilihan() as $tahun)
                            <option value="{{ $tahun }}" @selected($filter['tahun'] === $tahun)>{{ $tahun }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label for="filter-kurikulum-semester" class="{{ $labelCls }}">Semester</label>
                    <select id="filter-kurikulum-semester" name="semester" class="{{ $inputCls }}">
                        @foreach (Akademik::SEMESTER as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['semester'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.akademik.kurikulum.index') }}"
                        class="flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-center text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        Reset
                    </a>
                    <button type="submit"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-800">
                        <i class="fa-solid fa-filter"></i> Terapkan
                    </button>
                </div>
            </div>
        </form>

        {{-- DAFTAR KURIKULUM --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($kurikulum as $row)
                <div class="flex flex-col rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-200 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-500/30">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="text-sm font-black leading-snug text-slate-900 dark:text-white">{{ $row->nama }}</h3>
                            <p class="mt-0.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                {{ Jenjang::label($row->jenjang) }} · {{ $row->tahun_ajaran }} · {{ Akademik::labelSemester($row->semester) }}
                            </p>
                        </div>
                        @if ($row->status === 'published')
                            <span class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">Terbit</span>
                        @else
                            <span class="shrink-0 rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-black text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">Draft</span>
                        @endif
                    </div>
                    <p class="mt-3 line-clamp-2 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                        {{ $row->deskripsi ?: 'Belum ada deskripsi.' }}
                    </p>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Item Mapel</p>
                            <p class="mt-0.5 text-xs font-black text-slate-700 dark:text-slate-200">
                                <i class="fa-solid fa-list-check mr-1 text-emerald-600"></i>{{ $row->item_count }} mapel
                            </p>
                        </div>
                        <div class="rounded-xl px-3 py-2 {{ $row->punyaBerkas() ? 'bg-emerald-50 dark:bg-emerald-500/10' : 'bg-slate-50 dark:bg-slate-800/60' }}">
                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Dokumen PDF</p>
                            <p class="mt-0.5 text-xs font-black {{ $row->punyaBerkas() ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-400' }}">
                                <i class="fa-solid fa-file-pdf mr-1"></i>
                                {{ $row->punyaBerkas() ? $row->ukuranBerkasManusia() : 'Belum ada' }}
                            </p>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                        <a href="{{ route('admin.akademik.kurikulum.show', $row) }}"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 px-3 py-1.5 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:text-emerald-300 dark:hover:bg-emerald-500/10">
                            <i class="fa-solid fa-list-check text-[9px]"></i> Kelola Item
                        </a>
                        @if (($bisaTerbit ?? false) && $row->status !== 'published' && $row->item_count > 0)
                            <form method="POST" action="{{ route('admin.akademik.kurikulum.terbitkan', $row) }}"
                                onsubmit="return confirm('Kirim kurikulum ini ke portal wali santri?')">
                                @csrf
                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-3 py-1.5 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                    <i class="fa-solid fa-paper-plane text-[9px]"></i> Kirim ke Wali
                                </button>
                            </form>
                        @endif
                        @if ($bisaUbah)
                            <a href="{{ route('admin.akademik.kurikulum.edit', $row) }}"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-[10px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300">
                                <i class="fa-solid fa-pen text-[9px]"></i> Edit
                            </a>
                            <form method="POST" action="{{ route('admin.akademik.kurikulum.destroy', $row) }}"
                                onsubmit="return confirm('Hapus kurikulum ini beserta seluruh itemnya?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 px-3 py-1.5 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-500/30 dark:text-rose-300">
                                    <i class="fa-solid fa-trash text-[9px]"></i> Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="space-y-2 rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center dark:border-slate-700 dark:bg-slate-900 md:col-span-2 xl:col-span-3">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                        <i class="fa-solid fa-book-open text-lg"></i>
                    </span>
                    <p class="text-xs font-bold text-slate-500 dark:text-slate-400">Belum ada kurikulum untuk konteks ini.</p>
                    @if ($bisaUbah)
                        <a href="{{ route('admin.akademik.kurikulum.create', ['jenjang' => $filter['jenjang']]) }}"
                            class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 hover:underline dark:text-emerald-400">
                            <i class="fa-solid fa-plus"></i> Tambah kurikulum pertama
                        </a>
                    @endif
                </div>
            @endforelse
        </div>
    </div>
@endsection
