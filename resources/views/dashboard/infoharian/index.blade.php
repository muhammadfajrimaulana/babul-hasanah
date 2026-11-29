@extends('layouts.admin')

@use('Illuminate\Support\Str')

@section('title', 'Info Harian - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $adalahJadwal = $jenis === 'jadwal';
        $labelJenis = ['info' => 'Info & Pengumuman', 'jadwal' => 'Jadwal Harian'];
        $ikonJenis = $adalahJadwal ? 'fa-calendar-day' : 'fa-bullhorn';

        $statusInfo = function ($it) use ($adalahJadwal) {
            if (! $it->aktif) {
                return ['label' => 'Nonaktif', 'kunci' => 'nonaktif', 'ikon' => 'fa-eye-slash',
                    'kelas' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'];
            }
            if ($it->kedaluwarsa) {
                return ['label' => 'Kedaluwarsa', 'kunci' => 'kedaluwarsa', 'ikon' => 'fa-clock-rotate-left',
                    'kelas' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300'];
            }
            if (! $adalahJadwal && $it->tanggal && $it->tanggal->isFuture()) {
                return ['label' => 'Terjadwal', 'kunci' => 'terjadwal', 'ikon' => 'fa-hourglass-half',
                    'kelas' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300'];
            }

            return ['label' => 'Tayang', 'kunci' => 'tayang', 'ikon' => 'fa-circle-check',
                'kelas' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300'];
        };

        $statusCount = [
            'semua' => $items->count(),
            'tayang' => 0,
            'terjadwal' => 0,
            'kedaluwarsa' => 0,
            'nonaktif' => 0,
        ];
        foreach ($items as $it) {
            $statusCount[$statusInfo($it)['kunci']]++;
        }
        $statusCount['perlu'] = $statusCount['kedaluwarsa'] + $statusCount['nonaktif'];
    @endphp

    <div class="space-y-6 pb-8" x-data="{ statusAktif: 'semua' }">
        <span id="statusInfoAktif" x-text="statusAktif" class="hidden"></span>

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid {{ $ikonJenis }}"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-200">Beranda website</p>
                        <h1 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">
                            {{ $adalahJadwal ? 'Jadwal Harian' : 'Info Harian' }}
                        </h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Kelola {{ $adalahJadwal ? 'jadwal kegiatan harian' : 'info dan pengumuman' }} yang tampil di
                            bagian atas beranda. Data nonaktif tetap tersimpan tanpa menghilang dari publik.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-list-check"></i> {{ $statusCount['semua'] }} data
                    </span>
                    <a href="{{ route('info-harian.index') }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                        <i class="fa-solid fa-up-right-from-square"></i> Lihat Publik
                    </a>
                    <a href="{{ route('admin.info.create', ['jenis' => $jenis]) }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                        <i class="fa-solid fa-plus"></i> Tambah {{ $adalahJadwal ? 'Jadwal' : 'Info' }}
                    </a>
                </div>
            </div>
        </section>

        {{-- TAB JENIS --}}
        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach ($labelJenis as $k => $label)
                <a href="{{ route('admin.info.index', ['jenis' => $k]) }}"
                    @class([
                        'flex items-center justify-between gap-3 rounded-2xl border px-5 py-4 transition',
                        'border-emerald-500 bg-emerald-600 text-white shadow-sm' => $jenis === $k,
                        'border-slate-100 bg-white text-slate-600 hover:border-emerald-200 hover:bg-emerald-50/50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300' => $jenis !== $k,
                    ])>
                    <span class="flex items-center gap-3">
                        <span @class([
                            'grid h-9 w-9 place-items-center rounded-xl',
                            'bg-white/15 text-white' => $jenis === $k,
                            'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400' => $jenis !== $k,
                        ])>
                            <i class="fa-solid {{ $k === 'jadwal' ? 'fa-calendar-day' : 'fa-bullhorn' }}"></i>
                        </span>
                        <span>
                            <span class="block text-sm font-black">{{ $label }}</span>
                            <span @class([
                                'text-[10px]',
                                'text-emerald-100' => $jenis === $k,
                                'text-slate-400' => $jenis !== $k,
                            ])>{{ $jenis === $k ? 'Sedang dibuka' : 'Klik untuk membuka' }}</span>
                        </span>
                    </span>
                    <span @class([
                        'rounded-lg px-2.5 py-1 text-[11px] font-black',
                        'bg-white/15 text-white' => $jenis === $k,
                        'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' => $jenis !== $k,
                    ])>{{ (int) ($jumlah[$k] ?? 0) }}</span>
                </a>
            @endforeach
        </section>

        {{-- RINGKASAN --}}
        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total data</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $statusCount['semua'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Sesuai jenis terpilih</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid {{ $ikonJenis }}"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Sedang tayang</p>
                        <p class="mt-1 text-2xl font-black text-emerald-700 dark:text-emerald-400">{{ $statusCount['tayang'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Terlihat di beranda</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-circle-check"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Terjadwal</p>
                        <p class="mt-1 text-2xl font-black text-amber-700 dark:text-amber-400">{{ $statusCount['terjadwal'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Menunggu tanggal tayang</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Perlu perhatian</p>
                        <p class="mt-1 text-2xl font-black text-rose-700 dark:text-rose-400">{{ $statusCount['perlu'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Nonaktif / kedaluwarsa</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </span>
                </div>
            </div>
        </section>

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div
                class="flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check text-sm text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div
                class="flex items-center gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-triangle-exclamation text-sm text-rose-600 dark:text-rose-400"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- PENCARIAN & FILTER --}}
        <section
            class="rounded-3xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Cari data</h2>
                    <p class="text-[10px] text-slate-400">Cari judul/kegiatan, kategori, keterangan, atau jam.</p>
                </div>
                <span
                    class="rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    Menampilkan <span id="jumlah-terlihat">{{ $statusCount['semua'] }}</span> dari
                    {{ $statusCount['semua'] }}
                </span>
            </div>

            <div class="relative">
                <i
                    class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                <input id="liveSearchInput" type="text" onkeyup="filterInfoData()" placeholder="Ketik kata kunci..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-3 text-xs text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-1.5">
                <button type="button" @click="statusAktif = 'semua'; $nextTick(() => filterInfoData())"
                    :class="statusAktif === 'semua'
                        ? 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900'
                        : 'bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400'"
                    class="rounded-xl px-3 py-2 text-[11px] font-bold transition">
                    Semua
                </button>
                <button type="button" @click="statusAktif = 'tayang'; $nextTick(() => filterInfoData())"
                    :class="statusAktif === 'tayang'
                        ? 'bg-emerald-600 text-white'
                        : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300'"
                    class="rounded-xl px-3 py-2 text-[11px] font-bold transition">
                    Tayang <span class="opacity-70">{{ $statusCount['tayang'] }}</span>
                </button>
                <button type="button" @click="statusAktif = 'terjadwal'; $nextTick(() => filterInfoData())"
                    :class="statusAktif === 'terjadwal'
                        ? 'bg-amber-500 text-white'
                        : 'bg-amber-50 text-amber-700 hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300'"
                    class="rounded-xl px-3 py-2 text-[11px] font-bold transition">
                    Terjadwal <span class="opacity-70">{{ $statusCount['terjadwal'] }}</span>
                </button>
                <button type="button" @click="statusAktif = 'kedaluwarsa'; $nextTick(() => filterInfoData())"
                    :class="statusAktif === 'kedaluwarsa'
                        ? 'bg-rose-600 text-white'
                        : 'bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300'"
                    class="rounded-xl px-3 py-2 text-[11px] font-bold transition">
                    Kedaluwarsa <span class="opacity-70">{{ $statusCount['kedaluwarsa'] }}</span>
                </button>
                <button type="button" @click="statusAktif = 'nonaktif'; $nextTick(() => filterInfoData())"
                    :class="statusAktif === 'nonaktif'
                        ? 'bg-slate-700 text-white dark:bg-slate-200 dark:text-slate-900'
                        : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300'"
                    class="rounded-xl px-3 py-2 text-[11px] font-bold transition">
                    Nonaktif <span class="opacity-70">{{ $statusCount['nonaktif'] }}</span>
                </button>
                <button type="button"
                    @click="statusAktif = 'semua'; document.getElementById('liveSearchInput').value = ''; $nextTick(() => filterInfoData())"
                    title="Reset pencarian dan filter"
                    class="grid h-8 w-8 place-items-center rounded-xl border border-slate-200 text-slate-400 transition hover:text-slate-700 dark:border-slate-700 dark:hover:text-slate-200">
                    <i class="fa-solid fa-rotate-left text-xs"></i>
                </button>
            </div>
        </section>

        {{-- DAFTAR DATA --}}
        <section
            class="overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div
                class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span
                        class="grid h-9 w-9 place-items-center rounded-xl bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                        <i class="fa-solid fa-table-list"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">
                            Daftar {{ $adalahJadwal ? 'jadwal' : 'info' }}
                        </h2>
                        <p class="text-[10px] text-slate-400">Status dihitung otomatis dari aktif, tanggal, dan masa berlaku.</p>
                    </div>
                </div>
                <span
                    class="self-start rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300 sm:self-center">
                    {{ $statusCount['semua'] }} data tersimpan
                </span>
            </div>

            {{-- MOBILE: KARTU --}}
            <div class="space-y-3 p-4 sm:hidden">
                @forelse ($items as $it)
                    @php
                        $info = $statusInfo($it);
                        $keyword = implode(' ', array_filter([
                            $it->judul, $it->kategori, $it->isi, $it->jam, $it->urutan,
                        ]));
                    @endphp
                    <div class="rounded-2xl border border-slate-200/70 bg-slate-50/80 p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-800/50 info-search-row"
                        data-id="{{ $it->id }}" data-status="{{ $info['kunci'] }}"
                        data-keyword="{{ strtolower($keyword) }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-start gap-3">
                                <span
                                    class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                    <i class="fa-solid {{ $adalahJadwal ? 'fa-clock' : $it->ikon }}"></i>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-black leading-snug text-slate-900 dark:text-white">{{ $it->judul }}</p>
                                    <p class="mt-0.5 text-[10px] text-slate-400">
                                        @if ($adalahJadwal)
                                            {{ $it->jam }} · Urutan {{ $it->urutan }}
                                        @else
                                            {{ $it->kategori }} · {{ $it->tanggal?->translatedFormat('d M Y') ?? '-' }}
                                        @endif
                                    </p>
                                    @if (! $adalahJadwal && $it->penting)
                                        <span
                                            class="mt-1 inline-block rounded-md bg-amber-100 px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wide text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                            Penting
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <span
                                class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $info['kelas'] }}">
                                <i class="fa-solid {{ $info['ikon'] }} text-[9px]"></i> {{ $info['label'] }}
                            </span>
                        </div>

                        @if (! $adalahJadwal && filled($it->isi))
                            <p class="mt-3 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                                {{ Str::limit($it->isi, 120) }}
                            </p>
                        @endif

                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            <a href="{{ route('admin.info.edit', $it) }}"
                                class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1.5 text-[10px] font-bold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300">
                                <i class="fa-solid fa-pen"></i> Ubah
                            </a>
                            <form action="{{ route('admin.info.destroy', $it) }}" method="POST"
                                onsubmit="return confirm('Hapus data ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                    <i class="fa-solid fa-trash"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center text-xs italic text-slate-400 dark:text-slate-500">
                        Belum ada data. Klik “Tambah” untuk membuat yang pertama.
                    </div>
                @endforelse
            </div>

            {{-- DESKTOP: TABEL --}}
            <div class="hidden overflow-x-auto custom-scrollbar sm:block">
                <table class="w-full min-w-[760px] border-collapse text-left text-xs">
                    <thead
                        class="bg-slate-50/90 text-[10px] uppercase tracking-wider text-slate-400 backdrop-blur dark:bg-slate-800/60">
                        <tr class="border-b border-slate-100 dark:border-slate-800">
                            @if ($adalahJadwal)
                                <th class="w-28 px-4 py-3 font-extrabold">Jam</th>
                                <th class="px-4 py-3 font-extrabold">Kegiatan</th>
                                <th class="w-24 px-4 py-3 text-center font-extrabold">Urutan</th>
                            @else
                                <th class="px-4 py-3 font-extrabold">Judul &amp; keterangan</th>
                                <th class="w-44 px-4 py-3 font-extrabold">Kategori</th>
                                <th class="w-44 px-4 py-3 font-extrabold">Tayang</th>
                            @endif
                            <th class="w-36 px-4 py-3 text-center font-extrabold">Status</th>
                            <th class="w-32 px-4 py-3 text-right font-extrabold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-slate-800 dark:text-slate-300">
                        @forelse ($items as $it)
                            @php
                                $info = $statusInfo($it);
                                $keyword = implode(' ', array_filter([
                                    $it->judul, $it->kategori, $it->isi, $it->jam, $it->urutan,
                                ]));
                            @endphp
                            <tr class="transition hover:bg-emerald-50/40 dark:hover:bg-slate-800/40 info-search-row"
                                data-id="{{ $it->id }}" data-status="{{ $info['kunci'] }}"
                                data-keyword="{{ strtolower($keyword) }}">
                                @if ($adalahJadwal)
                                    <td class="px-4 py-3.5 font-mono text-sm font-black text-emerald-700 dark:text-emerald-400">
                                        {{ $it->jam }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <span
                                                class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                                <i class="fa-solid fa-clock"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <p class="max-w-[320px] truncate font-black text-slate-900 dark:text-white"
                                                    title="{{ $it->judul }}">{{ $it->judul }}</p>
                                                <p class="mt-0.5 text-[10px] text-slate-400">Jadwal harian beranda</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-center font-mono font-bold">{{ $it->urutan }}</td>
                                @else
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <span
                                                class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                                <i class="fa-solid {{ $it->ikon }}"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <p class="flex max-w-[320px] items-center gap-1.5 truncate font-black text-slate-900 dark:text-white"
                                                    title="{{ $it->judul }}">
                                                    {{ $it->judul }}
                                                    @if ($it->penting)
                                                        <span
                                                            class="rounded bg-amber-100 px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wide text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                                            Penting
                                                        </span>
                                                    @endif
                                                </p>
                                                <p class="mt-0.5 max-w-[360px] truncate text-[10px] text-slate-400"
                                                    title="{{ $it->isi }}">
                                                    {{ filled($it->isi) ? Str::limit($it->isi, 90) : 'Tanpa keterangan' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span
                                            class="inline-block rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            <i class="fa-solid {{ $it->ikon }} mr-1 text-amber-600 dark:text-amber-400"></i>
                                            {{ $it->kategori }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <p class="font-semibold">{{ $it->tanggal?->translatedFormat('d M Y') ?? '-' }}</p>
                                        @if ($it->berlaku_sampai)
                                            <p class="mt-0.5 text-[10px] text-slate-400">
                                                s/d {{ $it->berlaku_sampai->translatedFormat('d M Y') }}
                                            </p>
                                        @endif
                                    </td>
                                @endif

                                <td class="px-4 py-3.5 text-center">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $info['kelas'] }}">
                                        <i class="fa-solid {{ $info['ikon'] }} text-[9px]"></i> {{ $info['label'] }}
                                    </span>
                                </td>

                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.info.edit', $it) }}"
                                            class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1.5 text-[10px] font-bold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300">
                                            <i class="fa-solid fa-pen"></i> Ubah
                                        </a>
                                        <form action="{{ route('admin.info.destroy', $it) }}" method="POST"
                                            class="inline-block" onsubmit="return confirm('Hapus data ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                                <i class="fa-solid fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-14 text-center">
                                    <span
                                        class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                        <i class="fa-regular fa-folder-open text-lg"></i>
                                    </span>
                                    <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">Belum ada data</p>
                                    <p class="mt-1 text-[11px] text-slate-400">Klik “Tambah” untuk membuat yang pertama.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PESAN KOSONG HASIL PENCARIAN --}}
            <div id="noInfoResult"
                class="hidden border-t border-slate-100 px-5 py-12 text-center text-xs text-slate-400 dark:border-slate-800 dark:text-slate-500">
                <i class="fa-regular fa-face-frown mb-2 block text-2xl text-slate-300 dark:text-slate-600"></i>
                <p class="font-bold">Data yang dicari tidak ditemukan.</p>
                <p class="mt-1">Coba kata kunci lain atau ubah filter status.</p>
            </div>
        </section>
    </div>

    <script>
        function filterInfoData() {
            const input = document.getElementById('liveSearchInput').value.toLowerCase().trim();
            const penanda = document.getElementById('statusInfoAktif');
            const status = penanda ? penanda.textContent.trim() : 'semua';
            const items = document.querySelectorAll('.info-search-row');
            const ditemukan = new Set();

            items.forEach(function (item) {
                const keyword = (item.getAttribute('data-keyword') || '').toLowerCase();
                const statusItem = item.getAttribute('data-status') || 'tayang';
                const cocok = keyword.includes(input) && (status === 'semua' || statusItem === status);

                item.style.display = cocok ? '' : 'none';
                if (cocok) {
                    ditemukan.add(item.getAttribute('data-id'));
                }
            });

            const jumlah = document.getElementById('jumlah-terlihat');
            if (jumlah) {
                jumlah.textContent = ditemukan.size;
            }

            const kosong = document.getElementById('noInfoResult');
            if (kosong) {
                if (ditemukan.size === 0 && items.length > 0) {
                    kosong.classList.remove('hidden');
                } else {
                    kosong.classList.add('hidden');
                }
            }
        }
    </script>
@endsection
