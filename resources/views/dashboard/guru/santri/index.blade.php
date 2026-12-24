@extends('layouts.guru')

@section('title', 'Data Santri - Guru - Pondok Pesantren Babul Hasanah')

@use('App\Support\Jenjang')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6';
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $kodeJenjang = $jenjangInfo['kode'] ?? strtoupper((string) $jenjangSlug);
        $namaJenjang = $jenjangInfo['nama'] ?? Jenjang::label($jenjangSlug);
    @endphp

    <div class="space-y-6 pb-8">
        {{-- HERO --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-10 bottom-4 text-[150px] leading-none text-white/5">
                <i class="fa-solid fa-users"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-users"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                Modul Guru
                            </span>
                            <span
                                class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                {{ $stats['total'] }} santri
                            </span>
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Data Santri</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Daftar santri pada jenjang yang Anda tangani. Gunakan pencarian atau filter kelas untuk
                            menemukan data santri.
                        </p>
                    </div>
                </div>

                <span
                    class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-[11px] font-bold text-white lg:self-center">
                    <i class="fa-solid fa-building-columns"></i> {{ $kodeJenjang }} · {{ $namaJenjang }}
                </span>
            </div>
        </section>

        {{-- STATISTIK --}}
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Total Santri</p>
                        <p class="mt-2 text-2xl font-black tracking-tight text-slate-900 dark:text-white">{{ $stats['total'] }}</p>
                    </div>
                    <span
                        class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid fa-users"></i>
                    </span>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Laki-laki</p>
                        <p class="mt-2 text-2xl font-black tracking-tight text-sky-700 dark:text-sky-300">{{ $stats['laki'] }}</p>
                    </div>
                    <span
                        class="grid h-10 w-10 place-items-center rounded-2xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300">
                        <i class="fa-solid fa-user"></i>
                    </span>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Perempuan</p>
                        <p class="mt-2 text-2xl font-black tracking-tight text-rose-700 dark:text-rose-300">{{ $stats['perempuan'] }}</p>
                    </div>
                    <span
                        class="grid h-10 w-10 place-items-center rounded-2xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                        <i class="fa-solid fa-user"></i>
                    </span>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Jumlah Kelas</p>
                        <p class="mt-2 text-2xl font-black tracking-tight text-violet-700 dark:text-violet-300">{{ $stats['kelas'] }}</p>
                    </div>
                    <span
                        class="grid h-10 w-10 place-items-center rounded-2xl bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300">
                        <i class="fa-solid fa-school"></i>
                    </span>
                </div>
            </div>
        </div>

        {{-- FILTER --}}
        <section class="{{ $card }}">
            <form method="GET" action="{{ route('guru.santri.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4 xl:items-end">
                <div class="xl:col-span-2">
                    <label for="filter-q" class="{{ $labelCls }}">Cari Santri</label>
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                        <input id="filter-q" type="text" name="q" value="{{ $filter['q'] }}" maxlength="100"
                            placeholder="Nama lengkap atau NIS..." class="{{ $inputCls }} pl-9">
                    </div>
                </div>
                <div>
                    <label for="filter-kelas" class="{{ $labelCls }}">Kelas</label>
                    <select id="filter-kelas" name="kelas" class="{{ $inputCls }}">
                        <option value="">Semua Kelas</option>
                        @foreach ($daftarKelas as $kelas)
                            <option value="{{ $kelas }}" @selected($filter['kelas'] === $kelas)>{{ $kelas }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-800">
                        <i class="fa-solid fa-filter"></i> Cari
                    </button>
                    <a href="{{ route('guru.santri.index') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                        Reset
                    </a>
                </div>
            </form>
        </section>

        {{-- DAFTAR SANTRI --}}
        <section class="{{ $card }}">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Daftar Santri {{ $kodeJenjang }}</h2>
                    <p class="mt-0.5 text-[10px] text-slate-400">{{ $namaJenjang }} · {{ $santris->total() }} data ditemukan</p>
                </div>
            </div>

            @if ($santris->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-200 px-5 py-10 text-center text-xs text-slate-400 dark:border-slate-700">
                    <i class="fa-solid fa-user-slash mb-2 block text-2xl text-emerald-200 dark:text-emerald-500/30"></i>
                    Tidak ada santri yang sesuai dengan filter.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 text-[10px] font-black uppercase tracking-wider text-slate-400 dark:border-slate-800">
                                <th class="px-3 py-3">Santri</th>
                                <th class="px-3 py-3">NIS</th>
                                <th class="px-3 py-3">Kelas</th>
                                <th class="px-3 py-3">Jenis Kelamin</th>
                                <th class="px-3 py-3">Jenjang</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($santris as $sri)
                                <tr class="align-middle">
                                    <td class="px-3 py-3">
                                        <div class="flex items-center gap-3">
                                            <span
                                                class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                                {{ strtoupper(mb_substr((string) $sri->nama_lengkap, 0, 1)) }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate font-black text-slate-900 dark:text-white">{{ $sri->nama_lengkap }}</p>
                                                @if ($sri->nama_wali)
                                                    <p class="mt-0.5 truncate text-[10px] text-slate-400">
                                                        Wali: {{ $sri->nama_wali }}
                                                    </p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 font-semibold text-slate-500 dark:text-slate-400">{{ $sri->nomor_induk ?? '-' }}</td>
                                    <td class="px-3 py-3">
                                        <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            {{ $sri->kelas ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 font-semibold text-slate-500 dark:text-slate-400">
                                        {{ $sri->labelJenisKelamin() }}
                                    </td>
                                    <td class="px-3 py-3 font-semibold text-slate-500 dark:text-slate-400">
                                        {{ Jenjang::label($sri->jenjang_pendidikan) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">{{ $santris->links() }}</div>
            @endif
        </section>
    </div>
@endsection
