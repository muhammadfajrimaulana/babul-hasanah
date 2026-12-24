@extends('layouts.guru')

@section('title', 'Jadwal Kelas')

@use('App\Support\Jenjang')
@use('App\Support\Akademik')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5';
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $kodeJenjang = $jenjangInfo['kode'] ?? strtoupper((string) $jenjangSlug);
        $namaJenjang = $jenjangInfo['nama'] ?? Jenjang::label($jenjangSlug);
    @endphp

    <div class="space-y-5">
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-12 -top-16 h-48 w-48 rounded-full bg-white/5 blur-2xl"></div>
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3.5">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-calendar-days"></i>
                    </span>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider text-emerald-200/80">{{ $kodeJenjang }} · {{ $namaJenjang }}</p>
                        <h1 class="mt-0.5 text-xl font-black sm:text-2xl">Jadwal Kelas</h1>
                        <p class="mt-1 max-w-xl text-[11px] leading-relaxed text-emerald-50/80">
                            Atur jadwal mengajar Anda. Sistem otomatis mencegah bentrok jam kelas maupun bentrok jam mengajar.
                        </p>
                    </div>
                </div>
                <a href="{{ route('guru.jadwal.create', ['tahun_ajaran' => $filter['tahun'], 'semester' => $filter['semester']]) }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-[11px] font-black text-emerald-900 shadow-sm transition hover:bg-emerald-50">
                    <i class="fa-solid fa-plus"></i> Tambah Jadwal
                </a>
            </div>
        </section>

        <div class="grid grid-cols-3 gap-2.5">
            <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400">Jadwal Ditampilkan</p>
                <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $daftarJadwal->count() }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400">Kelas Tersedia</p>
                <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $jumlahKelas }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400">Semester</p>
                <p class="mt-1 text-lg font-black text-slate-900 dark:text-white">{{ Akademik::labelSemester($filter['semester']) }}</p>
                <p class="text-[10px] font-semibold text-slate-400">{{ $filter['tahun'] }}</p>
            </div>
        </div>

        {{-- FILTER --}}
        <form method="GET" action="{{ route('guru.jadwal.index') }}"
            class="grid grid-cols-1 gap-2.5 rounded-3xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:grid-cols-4">
            <div>
                <label class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">Tahun Ajaran</label>
                <select name="tahun_ajaran" class="{{ $inputCls }}">
                    @foreach ($filter['tahun_pilihan'] as $tahun)
                        <option value="{{ $tahun }}" @selected($filter['tahun'] === $tahun)>{{ $tahun }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">Semester</label>
                <select name="semester" class="{{ $inputCls }}">
                    @foreach (Akademik::SEMESTER as $kunci => $label)
                        <option value="{{ $kunci }}" @selected($filter['semester'] === $kunci)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">Hari</label>
                <select name="hari" class="{{ $inputCls }}">
                    <option value="">Semua hari</option>
                    @foreach ($daftarHari as $hari)
                        <option value="{{ $hari }}" @selected($filter['hari'] === $hari)>{{ $hari }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800">
                    <i class="fa-solid fa-filter"></i> Terapkan
                </button>
            </div>
        </form>

        @if ($daftarJadwal->isEmpty())
            <div class="{{ $card }} text-center">
                <i class="fa-regular fa-calendar-xmark mb-2 block text-3xl text-emerald-200 dark:text-emerald-500/30"></i>
                <p class="text-sm font-black text-slate-900 dark:text-white">Belum ada jadwal</p>
                <p class="mx-auto mt-1 max-w-md text-[11px] text-slate-500 dark:text-slate-400">
                    Tambahkan jadwal mengajar untuk periode {{ $filter['tahun'] }} semester {{ Akademik::labelSemester($filter['semester']) }}.
                </p>
                <a href="{{ route('guru.jadwal.create', ['tahun_ajaran' => $filter['tahun'], 'semester' => $filter['semester']]) }}"
                    class="mt-4 inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white hover:bg-emerald-800">
                    <i class="fa-solid fa-plus"></i> Tambah Jadwal Pertama
                </a>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($daftarHari as $hari)
                    @php $items = $perHari->get($hari) ?? collect(); @endphp
                    @continue($items->isEmpty())
                    <section class="{{ $card }}">
                        <div class="mb-3 flex items-center gap-2.5">
                            <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <i class="fa-solid fa-calendar-day"></i>
                            </span>
                            <div>
                                <h2 class="text-sm font-black text-slate-900 dark:text-white">{{ $hari }}</h2>
                                <p class="text-[10px] text-slate-400">{{ $items->count() }} jadwal mengajar</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-2.5 md:grid-cols-2">
                            @foreach ($items as $jadwal)
                                <div class="flex flex-col gap-3 rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex min-w-0 items-start gap-3">
                                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white text-emerald-600 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:text-emerald-300 dark:ring-slate-700">
                                                <i class="fa-solid fa-book"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate text-xs font-black text-slate-900 dark:text-white">{{ $jadwal->mataPelajaran?->nama ?? 'Mata pelajaran' }}</p>
                                                <p class="mt-0.5 text-[10px] font-bold text-emerald-700 dark:text-emerald-300">
                                                    Kelas {{ $jadwal->kelas }}
                                                    <span class="font-medium text-slate-400">· {{ $jadwal->mataPelajaran?->kode ?? '-' }}</span>
                                                </p>
                                            </div>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1">
                                            <a href="{{ route('guru.jadwal.edit', $jadwal) }}" aria-label="Ubah jadwal"
                                                class="grid h-8 w-8 place-items-center rounded-lg bg-white text-sky-600 shadow-sm ring-1 ring-slate-100 transition hover:bg-sky-600 hover:text-white dark:bg-slate-900 dark:text-sky-300 dark:ring-slate-700">
                                                <i class="fa-solid fa-pen text-[11px]"></i>
                                            </a>
                                            <form action="{{ route('guru.jadwal.destroy', $jadwal) }}" method="POST"
                                                onsubmit="return confirm('Hapus jadwal ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="Hapus jadwal"
                                                    class="grid h-8 w-8 place-items-center rounded-lg bg-white text-rose-600 shadow-sm ring-1 ring-slate-100 transition hover:bg-rose-600 hover:text-white dark:bg-slate-900 dark:text-rose-300 dark:ring-slate-700">
                                                    <i class="fa-solid fa-trash-can text-[11px]"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-1 ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-700">
                                            <i class="fa-regular fa-clock text-emerald-500"></i>{{ $jadwal->labelWaktu() }}
                                        </span>
                                        @if ($jadwal->ruang)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-1 ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-700">
                                                <i class="fa-solid fa-door-open text-emerald-500"></i>{{ $jadwal->ruang }}
                                            </span>
                                        @endif
                                        <span class="rounded-full bg-white px-2.5 py-1 ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-700">
                                            {{ Akademik::labelSemester($jadwal->semester) }} · {{ $jadwal->tahun_ajaran }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
@endsection
