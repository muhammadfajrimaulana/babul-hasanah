@extends('layouts.guru')

@section('title', 'Transkrip Nilai - Guru - Pondok Pesantren Babul Hasanah')

@use('App\Support\Akademik')
@use('App\Support\Jenjang')
@use('Illuminate\Support\Facades\Storage')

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
                <i class="fa-solid fa-file-lines"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-file-lines"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                Modul Guru
                            </span>
                            <span
                                class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                {{ $filter['tahun'] }} · {{ Akademik::labelSemester($filter['semester']) }}
                            </span>
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Transkrip Nilai</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Unggah rapor PDF per santri dan cetak transkrip nilai yang sudah terbit. Rapor PDF yang
                            diunggah langsung berstatus terbit sehingga dapat dilihat wali santri.
                        </p>
                    </div>
                </div>

                <span
                    class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-[11px] font-bold text-white lg:self-center">
                    <i class="fa-solid fa-building-columns"></i> {{ $kodeJenjang }} · {{ $namaJenjang }}
                </span>
            </div>
        </section>

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mt-0.5 shrink-0 text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0 text-rose-600 dark:text-rose-400"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div
                class="space-y-1 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                @foreach ($errors->all() as $error)
                    <p class="flex items-start gap-2">
                        <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                        <span>{{ $error }}</span>
                    </p>
                @endforeach
            </div>
        @endif

        {{-- FILTER --}}
        <section class="{{ $card }}">
            <div class="mb-4 flex items-start gap-3">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-filter"></i>
                </span>
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Filter Periode &amp; Kelas</h2>
                    <p class="mt-0.5 text-[10px] text-slate-400">
                        Pilih kelas, tahun ajaran, dan semester sebelum mengunggah atau mencetak transkrip.
                    </p>
                </div>
            </div>

            <form method="GET" action="{{ route('guru.transkrip.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4 xl:items-end">
                <div>
                    <label for="filter-kelas" class="{{ $labelCls }}">Kelas</label>
                    <select id="filter-kelas" name="kelas" class="{{ $inputCls }}">
                        <option value="">Semua Kelas</option>
                        @foreach ($daftarKelas as $kelas)
                            <option value="{{ $kelas }}" @selected($filter['kelas'] === $kelas)>{{ $kelas }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-tahun" class="{{ $labelCls }}">Tahun Ajaran</label>
                    <select id="filter-tahun" name="tahun_ajaran" class="{{ $inputCls }}">
                        @foreach ($tahunPilihan as $tahun)
                            <option value="{{ $tahun }}" @selected($filter['tahun'] === $tahun)>{{ $tahun }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-semester" class="{{ $labelCls }}">Semester</label>
                    <select id="filter-semester" name="semester" class="{{ $inputCls }}">
                        @foreach (Akademik::SEMESTER as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['semester'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-800">
                        <i class="fa-solid fa-filter"></i> Terapkan
                    </button>
                    <a href="{{ route('guru.transkrip.index') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                        Reset
                    </a>
                </div>
            </form>

            <div class="mt-4 flex items-start gap-2.5 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-[11px] leading-relaxed text-sky-800 dark:border-sky-500/20 dark:bg-sky-500/10 dark:text-sky-300">
                <i class="fa-solid fa-circle-info mt-0.5 shrink-0"></i>
                <span>
                    Hanya berkas PDF maksimal <b>{{ $batasUnggah }}</b>. Cetak transkrip memuat nilai berstatus
                    <b>Terbit</b> saja; nilai draft belum disertakan.
                </span>
            </div>
        </section>

        {{-- DAFTAR SANTRI --}}
        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Daftar Santri</h2>
                    <p class="mt-0.5 text-[10px] text-slate-400">
                        {{ $kodeJenjang }} · {{ $namaJenjang }} · {{ $santris->total() }} santri
                    </p>
                </div>
            </div>

            @forelse ($santris as $sri)
                @php
                    $dok = $dokumen->get($sri->id);
                    $urlPdf = $dok && filled($dok->file_path) ? Storage::disk('public')->url($dok->file_path) : null;
                @endphp
                <article class="{{ $card }}" x-data="{ open: {{ $dok ? 'false' : 'true' }} }">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start gap-3">
                                <span
                                    class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                    <i class="fa-solid fa-user-graduate"></i>
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-sm font-black text-slate-900 dark:text-white">{{ $sri->nama_lengkap }}</h3>
                                        @if ($dok)
                                            <span
                                                class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                                <i class="fa-solid fa-circle-check mr-1"></i>{{ Akademik::labelStatus($dok->status) }}
                                            </span>
                                        @else
                                            <span
                                                class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                                                Belum ada PDF
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                        NIS {{ $sri->nomor_induk ?? '-' }}
                                        <span class="mx-1 text-slate-300">·</span>
                                        Kelas {{ $sri->kelas ?? '-' }}
                                        <span class="mx-1 text-slate-300">·</span>
                                        {{ Jenjang::label($sri->jenjang_pendidikan) }}
                                    </p>
                                </div>
                            </div>

                            @if ($dok)
                                <div class="mt-3 rounded-2xl border border-slate-100 bg-slate-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                                    <p class="truncate text-[11px] font-black text-slate-800 dark:text-slate-100" title="{{ $dok->judul }}">
                                        <i class="fa-solid fa-file-pdf mr-1.5 text-rose-500"></i>{{ $dok->judul }}
                                    </p>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[10px] text-slate-400">
                                        <span class="max-w-[240px] truncate" title="{{ $dok->file_name }}">{{ $dok->file_name }}</span>
                                        <span>·</span>
                                        <span>{{ $dok->ukuranManusia() }}</span>
                                        <span>·</span>
                                        <span>{{ $dok->pengunggah?->name ? 'oleh '.$dok->pengunggah->name : 'Guru' }}</span>
                                        @if ($dok->published_at)
                                            <span>·</span>
                                            <span>{{ $dok->published_at->translatedFormat('d M Y') }}</span>
                                        @endif
                                    </p>
                                    @if ($urlPdf)
                                        <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                            <a href="{{ $urlPdf }}" target="_blank" rel="noopener"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                                <i class="fa-solid fa-up-right-from-square text-[9px]"></i> Buka
                                            </a>
                                            <a href="{{ $urlPdf }}" download
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-2.5 py-1.5 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                                <i class="fa-solid fa-download text-[9px]"></i> Unduh PDF
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="flex shrink-0 flex-col gap-2 sm:flex-row lg:w-52 lg:flex-col">
                            <a href="{{ route('guru.transkrip.cetak', ['santri' => $sri, 'tahun_ajaran' => $filter['tahun'], 'semester' => $filter['semester']]) }}"
                                target="_blank" rel="noopener"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3.5 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                                <i class="fa-solid fa-print"></i> Cetak Transkrip
                            </a>
                            <button type="button" @click="open = !open"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-[11px] font-black text-slate-600 transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                <i class="fa-solid fa-cloud-arrow-up"></i> {{ $dok ? 'Ganti PDF Rapor' : 'Unggah PDF Rapor' }}
                            </button>
                        </div>
                    </div>

                    <form x-show="open" x-cloak x-transition method="POST" action="{{ route('guru.transkrip.unggah') }}"
                        enctype="multipart/form-data"
                        class="mt-4 space-y-3 rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                        @csrf
                        <input type="hidden" name="santri_id" value="{{ $sri->id }}">
                        <input type="hidden" name="kelas" value="{{ $filter['kelas'] }}">
                        <input type="hidden" name="tahun_ajaran" value="{{ $filter['tahun'] }}">
                        <input type="hidden" name="semester" value="{{ $filter['semester'] }}">
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                            <div class="md:col-span-2">
                                <label for="judul-rapor-{{ $sri->id }}" class="{{ $labelCls }}">
                                    Judul Rapor <span class="font-normal text-slate-400">(opsional)</span>
                                </label>
                                <input id="judul-rapor-{{ $sri->id }}" type="text" name="judul" maxlength="150"
                                    value="{{ $dok?->judul }}" placeholder="Contoh: Rapor Semester Ganjil {{ $filter['tahun'] }}"
                                    class="{{ $inputCls }}">
                            </div>
                            <div>
                                <label for="file-rapor-{{ $sri->id }}" class="{{ $labelCls }}">
                                    Berkas PDF <span class="text-rose-500">*</span>
                                </label>
                                <input id="file-rapor-{{ $sri->id }}" type="file" name="file" accept=".pdf,application/pdf" required
                                    class="block w-full cursor-pointer rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-semibold text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-700 file:px-3 file:py-1.5 file:text-[10px] file:font-black file:text-white hover:file:bg-emerald-800 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                                <i class="fa-solid fa-upload"></i> Simpan &amp; Terbitkan
                            </button>
                            <span class="text-[10px] text-slate-400">Maksimal {{ $batasUnggah }} · PDF</span>
                        </div>
                    </form>
                </article>
            @empty
                <div class="{{ $card }} text-center">
                    <i class="fa-solid fa-user-graduate mb-2 block text-2xl text-emerald-200 dark:text-emerald-500/30"></i>
                    <p class="text-xs font-bold text-slate-500 dark:text-slate-400">Belum ada santri pada filter ini.</p>
                </div>
            @endforelse

            <div>{{ $santris->links() }}</div>
        </section>
    </div>
@endsection
