@extends('layouts.guru')

@section('title', 'Prestasi Santri')

@use('App\Support\Jenjang')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5';
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $kodeJenjang = $jenjangInfo['kode'] ?? strtoupper((string) $jenjangSlug);
        $namaJenjang = $jenjangInfo['nama'] ?? Jenjang::label($jenjangSlug);

        $warnaTingkat = [
            'Kecamatan' => 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-200',
            'Kabupaten' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300',
            'Provinsi' => 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300',
            'Nasional' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
            'Internasional' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
        ];
    @endphp

    <div class="space-y-5">
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-12 -top-16 h-48 w-48 rounded-full bg-white/5 blur-2xl"></div>
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3.5">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-trophy"></i>
                    </span>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider text-emerald-200/80">{{ $kodeJenjang }} · {{ $namaJenjang }}</p>
                        <h1 class="mt-0.5 text-xl font-black sm:text-2xl">Prestasi Santri</h1>
                        <p class="mt-1 max-w-xl text-[11px] leading-relaxed text-emerald-50/80">
                            Catat prestasi dan capaian santri jenjang Anda. Prestasi akan tampil di portal wali santri.
                        </p>
                    </div>
                </div>
                <a href="{{ route('guru.prestasi.create') }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-[11px] font-black text-emerald-900 shadow-sm transition hover:bg-emerald-50">
                    <i class="fa-solid fa-plus"></i> Catat Prestasi
                </a>
            </div>
        </section>

        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
            @php
                $kartu = [
                    ['label' => 'Total Prestasi', 'nilai' => $stats['total'], 'ikon' => 'fa-trophy', 'warna' => 'emerald'],
                    ['label' => 'Juara', 'nilai' => $stats['juara'], 'ikon' => 'fa-medal', 'warna' => 'amber'],
                    ['label' => 'Nasional/Internasional', 'nilai' => $stats['tinggi'], 'ikon' => 'fa-globe', 'warna' => 'rose'],
                    ['label' => 'Tahun Ini', 'nilai' => $stats['tahun_ini'], 'ikon' => 'fa-calendar', 'warna' => 'sky'],
                ];
                $warna = [
                    'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300',
                    'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300',
                    'rose' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300',
                    'sky' => 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300',
                ];
            @endphp
            @foreach ($kartu as $k)
                <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold leading-tight text-slate-500 dark:text-slate-400">{{ $k['label'] }}</p>
                            <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ number_format((int) $k['nilai'], 0, ',', '.') }}</p>
                        </div>
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl text-xs {{ $warna[$k['warna']] }}">
                            <i class="fa-solid {{ $k['ikon'] }}"></i>
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        <form method="GET" action="{{ route('guru.prestasi.index') }}"
            class="grid grid-cols-1 gap-2.5 rounded-3xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <input type="text" name="q" value="{{ $filter['q'] }}" placeholder="Cari judul, santri, kelas, kategori..."
                    class="{{ $inputCls }}">
            </div>
            <div>
                <select name="tingkat" class="{{ $inputCls }}">
                    <option value="">Semua tingkat</option>
                    @foreach ($daftarTingkat as $t)
                        <option value="{{ $t }}" @selected($filter['tingkat'] === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white hover:bg-emerald-800">
                <i class="fa-solid fa-magnifying-glass"></i> Cari
            </button>
        </form>

        @if ($daftarPrestasi->isEmpty())
            <div class="{{ $card }} text-center">
                <i class="fa-solid fa-trophy mb-2 block text-3xl text-amber-200 dark:text-amber-500/30"></i>
                <p class="text-sm font-black text-slate-900 dark:text-white">Belum ada prestasi tercatat</p>
                <p class="mx-auto mt-1 max-w-md text-[11px] text-slate-500 dark:text-slate-400">
                    Catat capaian santri pada jenjang {{ $namaJenjang }} agar terlihat di portal orang tua.
                </p>
                <a href="{{ route('guru.prestasi.create') }}"
                    class="mt-4 inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white hover:bg-emerald-800">
                    <i class="fa-solid fa-plus"></i> Catat Prestasi
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                @foreach ($daftarPrestasi as $item)
                    <article class="{{ $card }}">
                        <div class="flex items-start gap-3">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                                <i class="fa-solid fa-trophy"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-black leading-snug text-slate-900 dark:text-white">{{ $item->judul }}</h3>
                                        <p class="mt-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-300">
                                            {{ $item->nama }}
                                            <span class="font-medium text-slate-400">· Kelas {{ $item->kelas ?: '-' }}</span>
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1">
                                        <a href="{{ route('guru.prestasi.edit', $item) }}" aria-label="Ubah prestasi"
                                            class="grid h-8 w-8 place-items-center rounded-lg bg-sky-50 text-sky-600 transition hover:bg-sky-600 hover:text-white dark:bg-sky-500/10 dark:text-sky-300">
                                            <i class="fa-solid fa-pen text-[11px]"></i>
                                        </a>
                                        <form action="{{ route('guru.prestasi.destroy', $item) }}" method="POST"
                                            onsubmit="return confirm('Hapus prestasi ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="Hapus prestasi"
                                                class="grid h-8 w-8 place-items-center rounded-lg bg-rose-50 text-rose-600 transition hover:bg-rose-600 hover:text-white dark:bg-rose-500/10 dark:text-rose-300">
                                                <i class="fa-solid fa-trash-can text-[11px]"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[9px] font-black text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                        {{ $item->label }}
                                    </span>
                                    <span class="rounded-full px-2.5 py-0.5 text-[9px] font-black {{ $warnaTingkat[$item->tingkat] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ $item->tingkat }}
                                    </span>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[9px] font-bold text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                                        {{ $item->kategori }}
                                    </span>
                                    <span class="text-[9px] font-semibold text-slate-400">
                                        <i class="fa-regular fa-calendar mr-0.5"></i>{{ $item->tahun }}
                                        @if ($item->wilayah) · {{ $item->wilayah }} @endif
                                    </span>
                                </div>

                                @if ($item->deskripsi)
                                    <p class="mt-2 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">{{ $item->deskripsi }}</p>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <div>{{ $daftarPrestasi->links() }}</div>
        @endif
    </div>
@endsection
