@extends('layouts.admin')

@section('title', 'Detail Transkrip - ' . $santri->nama_lengkap)

@use('App\Support\Akademik')
@use('Illuminate\Support\Facades\Storage')

@section('content')
    @php
        $user = auth()->user();
        $bisaUbah = $user->bisa('akademik.ubah');
        $queryCetak = [
            'tahun_ajaran' => $filter['tahun'],
            'semester' => $filter['semester'],
        ];
        $adaDraft = collect($baris)->contains(fn ($r) => $r['ada_draft']);
        $dokumenLainnya = $dokumenTranskrip
            ->reject(fn ($dok) => $dokumenPeriode && $dok->id === $dokumenPeriode->id)
            ->values();
    @endphp

    <div class="w-full space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.akademik.transkrip.index', ['jenjang' => $filter['jenjang'], 'kelas' => $santri->kelas, 'tahun_ajaran' => $filter['tahun'], 'semester' => $filter['semester']]) }}"
                class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-500 shadow-sm transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                <i class="fa-solid fa-arrow-left text-[10px]"></i> Kembali ke daftar transkrip
            </a>
            <a href="{{ route('admin.akademik.transkrip.cetak', [$santri] + $queryCetak) }}" target="_blank"
                class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 transition hover:text-emerald-800 dark:text-emerald-400">
                <i class="fa-solid fa-print"></i> Cetak Rincian
            </a>
        </div>

        {{-- HERO --}}
        <div class="relative w-full overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 px-6 py-6 text-white shadow-lg sm:px-8 sm:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-file-lines"></i>
                    </div>
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-graduation-cap"></i> Akademik
                        </span>
                        <h2 class="mt-2 break-words text-xl font-black tracking-tight sm:text-2xl">Detail Transkrip Nilai</h2>
                        <p class="mt-1 text-[11px] leading-relaxed text-emerald-100/80">
                            {{ $santri->nama_lengkap }} · {{ $santri->nomor_induk }} · {{ $santri->jenjang_pendidikan ?: '—' }} — Kelas {{ $santri->kelas ?: '—' }}
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.akademik.transkrip.cetak', [$santri] + $queryCetak) }}" target="_blank"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-800 shadow-sm transition hover:bg-emerald-50">
                    <i class="fa-solid fa-print"></i> Cetak Rincian
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mt-0.5"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="space-y-1 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                @foreach ($errors->all() as $error)
                    <p class="flex items-start gap-2"><i class="fa-solid fa-triangle-exclamation mt-0.5"></i> {{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if ($adaDraft)
            <div class="rounded-2xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 px-4 py-3.5 text-xs font-bold text-amber-800 dark:text-amber-300 flex items-start gap-2.5">
                <i class="fa-solid fa-clock mt-0.5"></i>
                <span>Beberapa nilai pada periode ini masih berstatus Draft dan belum terlihat oleh wali santri. Cetak rincian hanya memuat nilai yang sudah terbit.</span>
            </div>
        @endif

        {{-- FILTER PERIODE --}}
        <form method="GET" action="{{ route('admin.akademik.transkrip.show', $santri) }}"
            class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm p-5">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300">Tahun Ajaran</label>
                    <select name="tahun_ajaran" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200">
                        @foreach ($tahunPilihan as $tahun)
                            <option value="{{ $tahun }}" @selected($filter['tahun'] === $tahun)>{{ $tahun }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300">Semester</label>
                    <select name="semester" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200">
                        @foreach (Akademik::SEMESTER as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['semester'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit"
                    class="rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white px-4 py-2.5 text-xs font-bold transition inline-flex items-center justify-center gap-2">
                    <i class="fa-solid fa-filter"></i> Tampilkan Periode
                </button>
            </div>
        </form>

        {{-- RINGKASAN --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            @php
                $kartu = [
                    ['label' => 'Rata-rata', 'nilai' => Akademik::formatNilai($ringkasan['rata']), 'ikon' => 'fa-chart-simple', 'warna' => 'text-emerald-700 dark:text-emerald-300'],
                    ['label' => 'Predikat', 'nilai' => $ringkasan['predikat'], 'ikon' => 'fa-award', 'warna' => 'text-emerald-700 dark:text-emerald-300'],
                    ['label' => 'Mata Pelajaran', 'nilai' => $ringkasan['mapel'], 'ikon' => 'fa-book', 'warna' => 'text-emerald-700 dark:text-emerald-300'],
                    ['label' => 'Mencapai KKM', 'nilai' => $ringkasan['kkm'], 'ikon' => 'fa-circle-check', 'warna' => 'text-amber-700 dark:text-amber-300'],
                ];
            @endphp
            @foreach ($kartu as $k)
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $k['label'] }}</span>
                        <i class="fa-solid {{ $k['ikon'] }} text-xs text-slate-300"></i>
                    </div>
                    <p class="mt-2 text-xl font-black {{ $k['warna'] }}">{{ $k['nilai'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- DOKUMEN TRANSKRIP PDF --}}
        @if ($bisaUbah || $dokumenTranskrip->isNotEmpty())
            <section id="dokumen-transkrip"
                class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm scroll-mt-24 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <div>
                        <h3 class="flex items-center gap-2.5 text-sm font-black text-slate-900 dark:text-white">
                            <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-100 text-emerald-700"><i class="fa-solid fa-file-pdf"></i></span>
                            Dokumen Transkrip PDF
                        </h3>
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            PDF transkrip diunggah <span class="font-bold">per kelas</span> di halaman Transkrip Nilai. PDF yang sudah dikirim tampil dan bisa diunduh wali di portal.
                        </p>
                    </div>
                    @if ($dokumenPeriode)
                        @if ($dokumenPeriode->status === 'published')
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-black text-emerald-700">
                                <i class="fa-solid fa-circle-check"></i> Sudah dikirim ke wali
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-3 py-1 text-[10px] font-black text-amber-700">
                                <i class="fa-solid fa-clock"></i> Draft — belum dikirim
                            </span>
                        @endif
                    @else
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-3 py-1 text-[10px] font-black text-amber-700">
                            <i class="fa-solid fa-clock"></i> Belum ada PDF
                        </span>
                    @endif
                </div>

                <div class="space-y-4 p-5">
                    <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400">
                        Periode aktif:
                        <span class="text-slate-700 dark:text-slate-200">{{ $filter['tahun'] }} · Semester {{ Akademik::labelSemester($filter['semester']) }}</span>
                    </p>

                    @if ($dokumenPeriode)
                        @php
                            $urlPdf = Storage::disk('public')->url($dokumenPeriode->file_path);
                        @endphp
                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-600 text-white">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-black text-slate-800 dark:text-slate-100">{{ $dokumenPeriode->judul }}</p>
                                        <p class="mt-0.5 truncate text-[10px] text-slate-500 dark:text-slate-400">{{ $dokumenPeriode->file_name }}</p>
                                        <p class="mt-0.5 text-[10px] text-slate-400">
                                            {{ $dokumenPeriode->ukuranManusia() }}
                                            · diunggah {{ $dokumenPeriode->created_at?->translatedFormat('d M Y') }}
                                            @if ($dokumenPeriode->pengunggah)
                                                · oleh {{ $dokumenPeriode->pengunggah->name }}
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                                    <a href="{{ $urlPdf }}" target="_blank" rel="noopener"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[10px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                        <i class="fa-solid fa-up-right-from-square"></i> Buka
                                    </a>
                                    <a href="{{ $urlPdf }}" download
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                        <i class="fa-solid fa-download"></i> Unduh
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($dokumenPeriode && $dokumenPeriode->status !== 'published' && $bisaUbah)
                        <div class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 px-4 py-3 text-[11px] font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300 sm:flex-row sm:items-center sm:justify-between">
                            <span class="flex items-start gap-2">
                                <i class="fa-solid fa-circle-info mt-0.5"></i>
                                PDF ini masih draft dan belum terlihat wali santri. Buka halaman Transkrip Nilai untuk mengirimkannya ke wali.
                            </span>
                            <a href="{{ route('admin.akademik.transkrip.index', ['jenjang' => $filter['jenjang'], 'tahun_ajaran' => $filter['tahun'], 'semester' => $filter['semester']]) }}#transkrip-kelas"
                                class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3.5 py-2 text-[11px] font-black text-white transition hover:bg-emerald-800">
                                <i class="fa-solid fa-paper-plane"></i> Kelola Transkrip Kelas
                            </a>
                        </div>
                    @elseif (! $dokumenPeriode)
                        <div class="flex flex-col gap-3 rounded-2xl border border-dashed border-slate-300 bg-slate-50/70 px-4 py-4 text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-800/40 dark:text-slate-400 sm:flex-row sm:items-center sm:justify-between">
                            <span class="flex items-start gap-2 font-bold">
                                <i class="fa-solid fa-file-circle-plus mt-0.5 text-slate-400"></i>
                                Belum ada PDF transkrip untuk kelas ini pada periode aktif. Unggah dilakukan per kelas di halaman Transkrip Nilai.
                            </span>
                            @if ($bisaUbah)
                                <a href="{{ route('admin.akademik.transkrip.index', ['jenjang' => $filter['jenjang'], 'tahun_ajaran' => $filter['tahun'], 'semester' => $filter['semester']]) }}#transkrip-kelas"
                                    class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3.5 py-2 text-[11px] font-black text-white transition hover:bg-emerald-800">
                                    <i class="fa-solid fa-cloud-arrow-up"></i> Unggah PDF per Kelas
                                </a>
                            @endif
                        </div>
                    @endif

                    @if ($dokumenLainnya->isNotEmpty())
                        <div class="space-y-2">
                            <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">PDF transkrip periode lain</p>
                            @foreach ($dokumenLainnya as $dok)
                                <div class="flex flex-col gap-2 rounded-xl border border-slate-200 px-3 py-2.5 sm:flex-row sm:items-center sm:justify-between dark:border-slate-700">
                                    <div class="min-w-0">
                                        <p class="truncate text-[11px] font-bold text-slate-700 dark:text-slate-200">{{ $dok->judul }}</p>
                                        <p class="text-[10px] text-slate-400">
                                            {{ $dok->tahun_ajaran }} · Semester {{ Akademik::labelSemester($dok->semester) }} · {{ $dok->ukuranManusia() }}
                                            @if ($dok->status !== 'published')
                                                · <span class="font-bold text-amber-600 dark:text-amber-400">Draft</span>
                                            @endif
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.akademik.transkrip.show', ['santri' => $santri, 'tahun_ajaran' => $dok->tahun_ajaran, 'semester' => $dok->semester]) }}#dokumen-transkrip"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                            <i class="fa-solid fa-eye"></i> Lihat
                                        </a>
                                        <a href="{{ Storage::disk('public')->url($dok->file_path) }}" download
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-2.5 py-1.5 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                            <i class="fa-solid fa-download"></i> Unduh
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- RINCIAN MAPEL --}}
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800">
                <h3 class="text-sm font-black text-slate-900 dark:text-white">
                    {{ $filter['tahun'] }} · Semester {{ Akademik::labelSemester($filter['semester']) }}
                </h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Rincian nilai per mata pelajaran beserta rata-rata dan predikat.</p>
            </div>

            {{-- KARTU MOBILE --}}
            <div class="md:hidden p-4 space-y-3">
                @forelse ($baris as $row)
                    <div class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $row['mapel']?->nama ?? 'Mata pelajaran terhapus' }}</p>
                                <p class="mt-0.5 text-[10px] text-slate-400">
                                    {{ $row['mapel']?->kode ?? '—' }}
                                    @if ($row['mapel']?->guru)
                                        · Guru: {{ $row['mapel']->guru->nama }}
                                    @endif
                                </p>
                            </div>
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-500/20 text-[11px] font-black text-emerald-700 dark:text-emerald-300">
                                {{ $row['predikat'] }}
                            </span>
                        </div>
                        @if ($row['ada_draft'])
                            <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-amber-100 dark:bg-amber-500/20 px-2 py-0.5 text-[9px] font-black text-amber-700 dark:text-amber-300">
                                <i class="fa-solid fa-clock"></i> ada draft
                            </span>
                        @endif
                        <div class="mt-3 grid grid-cols-4 gap-2">
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 px-2 py-2 text-center">
                                <p class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Tugas</p>
                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ Akademik::formatNilai($row['tugas']) }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 px-2 py-2 text-center">
                                <p class="text-[9px] font-bold uppercase tracking-wider text-slate-400">UTS</p>
                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ Akademik::formatNilai($row['uts']) }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 px-2 py-2 text-center">
                                <p class="text-[9px] font-bold uppercase tracking-wider text-slate-400">UAS</p>
                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ Akademik::formatNilai($row['uas']) }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 px-2 py-2 text-center">
                                <p class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Hafalan</p>
                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ Akademik::formatNilai($row['hafalan']) }}</p>
                            </div>
                        </div>
                        <div class="mt-2 flex items-center justify-between gap-3 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 px-3 py-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Nilai Akhir</span>
                            <span class="text-sm font-black text-emerald-800 dark:text-emerald-200">{{ Akademik::formatNilai($row['akhir']) }}</span>
                        </div>
                        <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                            <span class="font-bold text-slate-400">Catatan:</span> {{ $row['catatan'] ?: '—' }}
                        </p>
                    </div>
                @empty
                    <div class="py-12 text-center">
                        <i class="fa-solid fa-folder-open text-2xl text-slate-300"></i>
                        <p class="mt-2 text-xs font-bold text-slate-500 dark:text-slate-400">Belum ada nilai pada periode ini.</p>
                    </div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[820px] text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/60">
                        <tr>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Mata Pelajaran</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-center">Tugas</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-center">UTS</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-center">UAS</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-center">Hafalan</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-center">Akhir</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-center">Predikat</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($baris as $row)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3">
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $row['mapel']?->nama ?? 'Mata pelajaran terhapus' }}</p>
                                    <p class="text-[10px] text-slate-400">
                                        {{ $row['mapel']?->kode ?? '—' }}
                                        @if ($row['mapel']?->guru)
                                            · Guru: {{ $row['mapel']->guru->nama }}
                                        @endif
                                        @if ($row['ada_draft'])
                                            <span class="ml-1 inline-flex items-center gap-1 rounded-full bg-amber-100 dark:bg-amber-500/20 px-2 py-0.5 text-[9px] font-black text-amber-700 dark:text-amber-300">
                                                <i class="fa-solid fa-clock"></i> ada draft
                                            </span>
                                        @endif
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-center text-xs font-semibold text-slate-700 dark:text-slate-200">{{ Akademik::formatNilai($row['tugas']) }}</td>
                                <td class="px-4 py-3 text-center text-xs font-semibold text-slate-700 dark:text-slate-200">{{ Akademik::formatNilai($row['uts']) }}</td>
                                <td class="px-4 py-3 text-center text-xs font-semibold text-slate-700 dark:text-slate-200">{{ Akademik::formatNilai($row['uas']) }}</td>
                                <td class="px-4 py-3 text-center text-xs font-semibold text-slate-700 dark:text-slate-200">{{ Akademik::formatNilai($row['hafalan']) }}</td>
                                <td class="px-4 py-3 text-center text-xs font-black text-slate-900 dark:text-white">{{ Akademik::formatNilai($row['akhir']) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-500/20 text-[11px] font-black text-emerald-700 dark:text-emerald-300">
                                        {{ $row['predikat'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-[11px] text-slate-500 dark:text-slate-400">{{ $row['catatan'] ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-12 text-center">
                                    <i class="fa-solid fa-folder-open text-2xl text-slate-300"></i>
                                    <p class="mt-2 text-xs font-bold text-slate-500 dark:text-slate-400">Belum ada nilai pada periode ini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
