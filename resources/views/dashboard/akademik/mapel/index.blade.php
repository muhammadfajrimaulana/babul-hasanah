@extends('layouts.admin')

@section('title', 'Mata Pelajaran - Akademik')

@section('content')
    @php
        $user = auth()->user();
        $slugAdmin = $user->jenjangSlug();
        $namaJenjang = fn (?string $slug) => \App\Support\Jenjang::cari($slug)['nama'] ?? $slug;
    @endphp

    <div class="w-full space-y-5">
        {{-- HERO --}}
        <div class="relative w-full overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 px-6 py-6 text-white shadow-lg sm:px-8 sm:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>
            <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-book-open-reader"></i>
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-graduation-cap"></i> Akademik
                        </span>
                        <h2 class="mt-2 text-xl font-black tracking-tight sm:text-2xl">Master Mata Pelajaran</h2>
                        <p class="mt-1 max-w-2xl text-[11px] leading-relaxed text-emerald-100/80">
                            Daftar mata pelajaran per jenjang beserta KKM. Mata pelajaran dipakai saat input nilai dan transkrip.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($slugAdmin)
                        <span class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-white/10 px-3.5 py-2 text-[11px] font-bold text-white ring-1 ring-white/20">
                            <i class="fa-solid fa-building-columns"></i> {{ $user->namaJenjang() }}
                        </span>
                    @endif
                    @if ($bisaUbah)
                        <a href="{{ route('admin.akademik.mapel.create', $jenjang ? ['jenjang' => $jenjang] : []) }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-800 shadow-sm transition hover:bg-emerald-50">
                            <i class="fa-solid fa-plus"></i> Tambah Mata Pelajaran
                        </a>
                    @endif
                </div>
            </div>
        </div>


        @include('dashboard.akademik._peringatan-jenjang')

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/10 px-4 py-3.5 text-xs font-bold text-emerald-800 dark:text-emerald-300 flex items-start gap-2.5">
                <i class="fa-solid fa-circle-check mt-0.5"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-2xl border border-rose-200 dark:border-rose-500/30 bg-rose-50 dark:bg-rose-500/10 px-4 py-3.5 text-xs font-bold text-rose-800 dark:text-rose-300 flex items-start gap-2.5">
                <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- FILTER JENJANG --}}
        <form method="GET" action="{{ route('admin.akademik.mapel.index') }}"
            class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm p-5">
            <div class="flex flex-col sm:flex-row sm:items-end gap-3">
                <div class="space-y-1.5 flex-1">
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300">Jenjang</label>
                    @if ($slugAdmin)
                        <input type="hidden" name="jenjang" value="{{ $slugAdmin }}">
                        <div class="rounded-xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/10 px-3 py-2.5 text-xs font-bold text-emerald-800 dark:text-emerald-300">
                            {{ $user->namaJenjang() }}
                        </div>
                    @else
                        <select name="jenjang" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200">
                            <option value="">Semua jenjang</option>
                            @foreach ($daftarJenjang as $j)
                                <option value="{{ $j['slug'] }}" @selected($jenjang === $j['slug'])>{{ $j['kode'] }} — {{ $j['nama'] }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.akademik.mapel.index') }}"
                        class="rounded-xl border border-slate-200 dark:border-slate-700 px-4 py-2.5 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        Reset
                    </a>
                    <button type="submit"
                        class="rounded-xl bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white px-4 py-2.5 text-xs font-bold transition inline-flex items-center gap-2">
                        <i class="fa-solid fa-filter"></i> Terapkan
                    </button>
                </div>
            </div>
        </form>

        {{-- DAFTAR MAPEL --}}
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-black text-slate-900 dark:text-white">Daftar Mata Pelajaran</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $mapel->count() }} mata pelajaran</p>
                </div>
            </div>

            {{-- KARTU MOBILE --}}
            <div class="divide-y divide-slate-100 dark:divide-slate-800 lg:hidden">
                @forelse ($mapel as $item)
                    <div class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-black text-slate-800 dark:text-slate-100">{{ $item->nama }}</p>
                                <p class="mt-0.5 text-[10px] text-slate-400">
                                    <span class="font-mono font-bold text-slate-500 dark:text-slate-400">{{ $item->kode }}</span>
                                    · {{ $namaJenjang($item->jenjang) }}
                                    @if ($item->kelompok)
                                        · {{ $item->kelompok }}
                                    @endif
                                </p>
                            </div>
                            @if ($item->aktif)
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                    <i class="fa-solid fa-circle-check"></i> Aktif
                                </span>
                            @else
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                    <i class="fa-solid fa-circle-pause"></i> Nonaktif
                                </span>
                            @endif
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                                <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">KKM</p>
                                <p class="mt-0.5 text-xs font-black text-slate-800 dark:text-slate-100">{{ $item->kkm }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                                <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Guru Pengampu</p>
                                <p class="mt-0.5 truncate text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                    {{ $item->guru?->nama ?? 'Belum ditentukan' }}
                                </p>
                            </div>
                        </div>
                        @if ($bisaUbah)
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.akademik.mapel.edit', $item) }}"
                                    class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2 text-[10px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300">
                                    <i class="fa-solid fa-pen"></i> Edit
                                </a>
                                <form method="POST" action="{{ route('admin.akademik.mapel.destroy', $item) }}"
                                    onsubmit="return confirm('Hapus mata pelajaran {{ $item->nama }}? Tindakan ini tidak dapat dibatalkan.')" class="flex-1">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-rose-200 px-3 py-2 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-500/30 dark:text-rose-400">
                                        <i class="fa-solid fa-trash"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="px-5 py-12 text-center">
                        <i class="fa-solid fa-book text-2xl text-slate-300"></i>
                        <p class="mt-2 text-xs font-bold text-slate-500 dark:text-slate-400">Belum ada mata pelajaran pada jenjang ini.</p>
                        @if ($bisaUbah)
                            <a href="{{ route('admin.akademik.mapel.create', $jenjang ? ['jenjang' => $jenjang] : []) }}"
                                class="mt-3 inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400 hover:underline">
                                <i class="fa-solid fa-plus"></i> Tambah mata pelajaran pertama
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto lg:block">
                <table class="w-full min-w-[820px] text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/60">
                        <tr>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">No</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Jenjang</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Kode</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Nama Mata Pelajaran</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Guru Pengampu</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Kelompok</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-center">KKM</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-center">Status</th>
                            @if ($bisaUbah)
                                <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($mapel as $item)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 text-xs text-slate-400">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-lg bg-slate-100 dark:bg-slate-800 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:text-slate-300">
                                        {{ $namaJenjang($item->jenjang) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-[11px] font-mono font-bold text-slate-600 dark:text-slate-300">{{ $item->kode }}</td>
                                <td class="px-4 py-3 text-xs font-bold text-slate-800 dark:text-slate-100">{{ $item->nama }}</td>
                                <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                                    @if ($item->guru)
                                        <span class="inline-flex items-center gap-1.5">
                                            <i class="fa-solid fa-chalkboard-user text-[10px] text-emerald-600"></i>
                                            {{ $item->guru->nama }}
                                        </span>
                                    @else
                                        <span class="text-[10px] font-bold uppercase text-slate-400">Belum ditentukan</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">{{ $item->kelompok ?: '—' }}</td>
                                <td class="px-4 py-3 text-center text-xs font-black text-slate-900 dark:text-white">{{ $item->kkm }}</td>
                                <td class="px-4 py-3 text-center">
                                    @if ($item->aktif)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 dark:bg-emerald-500/20 px-2.5 py-1 text-[10px] font-black text-emerald-700 dark:text-emerald-300">
                                            <i class="fa-solid fa-circle-check"></i> Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-1 text-[10px] font-black text-slate-500 dark:text-slate-400">
                                            <i class="fa-solid fa-circle-pause"></i> Nonaktif
                                        </span>
                                    @endif
                                </td>
                                @if ($bisaUbah)
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <a href="{{ route('admin.akademik.mapel.edit', $item) }}"
                                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 dark:border-slate-700 px-2.5 py-1.5 text-[10px] font-bold text-slate-600 dark:text-slate-300 hover:border-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 transition">
                                                <i class="fa-solid fa-pen"></i> Edit
                                            </a>
                                            <form method="POST" action="{{ route('admin.akademik.mapel.destroy', $item) }}"
                                                onsubmit="return confirm('Hapus mata pelajaran {{ $item->nama }}? Tindakan ini tidak dapat dibatalkan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="inline-flex items-center gap-1 rounded-lg border border-rose-200 dark:border-rose-500/30 px-2.5 py-1.5 text-[10px] font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition">
                                                    <i class="fa-solid fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $bisaUbah ? 9 : 8 }}" class="px-4 py-12 text-center">
                                    <i class="fa-solid fa-book text-2xl text-slate-300"></i>
                                    <p class="mt-2 text-xs font-bold text-slate-500 dark:text-slate-400">Belum ada mata pelajaran pada jenjang ini.</p>
                                    @if ($bisaUbah)
                                        <a href="{{ route('admin.akademik.mapel.create', $jenjang ? ['jenjang' => $jenjang] : []) }}"
                                            class="mt-3 inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400 hover:underline">
                                            <i class="fa-solid fa-plus"></i> Tambah mata pelajaran pertama
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
