@extends('layouts.admin')

@section('title', 'Nilai Tugas - Akademik')

@use('App\Support\Akademik')
@use('App\Support\Jenjang')
@use('Illuminate\Support\Facades\Storage')

@section('content')
    @php
        $user = auth()->user();
        $bisaUbah = $user->bisa('akademik.ubah');
        $bisaTerbit = $user->bisa('akademik.terbit');
        $slugAdmin = $user->jenjangSlug();
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $allRowsJson = $allRows->values();
        $detailJson = $detail;
        $kelasOptions = $daftarKelas->values();
        $mapelOptions = $daftarMapel->map(fn ($m) => [
            'id' => $m->id,
            'nama' => $m->nama,
            'kode' => $m->kode,
            'jenjang' => $m->jenjang,
        ])->values();
    @endphp

    @include('dashboard._grafik-admin')

    <div class="space-y-6 pb-8" x-data="nilaiSantriPage(@js($allRowsJson), @js($detailJson), @js($filter), @js($kelasOptions), @js($mapelOptions), @js($bobotTugas), @js($bobotUts), @js($stats))" @nilai-tugas-diperbarui.window="muatUlangData()">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-10 bottom-4 text-[150px] leading-none text-white/5">
                <i class="fa-solid fa-clipboard-list"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-clipboard-list"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                Akademik
                            </span>
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-bold text-white/90">
                                <i class="fa-regular fa-calendar mr-1"></i>{{ $filter['tahun'] }}
                            </span>
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-bold text-white/90">
                                Semester {{ Akademik::labelSemester($filter['semester']) }}
                            </span>
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-bold text-white/90">
                                <i class="fa-solid fa-building-columns mr-1"></i>{{ $user->namaJenjang() }}
                            </span>
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Nilai Tugas</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Input dan kelola nilai tugas/UTS santri per kelas dan mata pelajaran. Pantau sebaran
                            predikat dan rata-rata nilai pada filter aktif.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-list-check"></i> {{ number_format(count($allRows), 0, ',', '.') }} baris
                    </span>
                    @if ($bisaUbah)
                        <a href="{{ route('admin.akademik.nilai-tugas.upload', array_filter(['tahun_ajaran' => $filter['tahun'], 'semester' => $filter['semester'], 'jenjang' => $filter['jenjang'] ?? '', 'kelas' => $filter['kelas'] ?? '', 'mata_pelajaran_id' => $filter['mapel_id'] ?? ''], fn ($v) => $v !== '' && $v !== null)) }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                            <i class="fa-solid fa-cloud-arrow-up"></i> Upload Nilai Tugas
                        </a>
                    @endif
                    <a :href="exportUrl()"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/30">
                        <i class="fa-solid fa-file-excel"></i> Export Excel
                    </a>
                </div>
            </div>
        </section>

        {{-- GRAFIK RINGKASAN (KOTAK HIJAU) --}}
        <section aria-label="Grafik nilai" class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <div class="overflow-hidden rounded-2xl border border-emerald-200/80 bg-emerald-50/70 shadow-sm dark:border-emerald-500/25 dark:bg-emerald-500/10">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-100 px-5 py-4 dark:border-emerald-500/20">
                    <div>
                        <h3 class="text-sm font-black text-emerald-950 dark:text-emerald-50">Sebaran Predikat</h3>
                        <p class="mt-0.5 text-[11px] text-emerald-700/70 dark:text-emerald-200/70">Komposisi predikat nilai pada data yang sedang ditampilkan.</p>
                    </div>
                    <span class="rounded-full bg-emerald-600 px-2.5 py-1 text-[10px] font-black text-white shadow-sm dark:bg-emerald-500 dark:text-emerald-950"
                        x-text="formatRibu(filteredRows.length) + ' baris'"></span>
                </div>
                <div class="p-4 sm:p-5">
                    <div x-show="grafikPredikat.length > 0" class="h-72 w-full">
                        <canvas id="chartNilaiPredikat"></canvas>
                    </div>
                    <div x-show="grafikPredikat.length === 0" x-cloak
                        class="grid h-72 place-items-center rounded-2xl border border-dashed border-emerald-300/70 bg-white/60 text-center text-xs font-semibold text-emerald-700/70 dark:border-emerald-500/30 dark:bg-slate-900/40 dark:text-emerald-200/70">
                        Belum ada data nilai untuk filter ini.
                    </div>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-emerald-200/80 bg-emerald-50/70 shadow-sm dark:border-emerald-500/25 dark:bg-emerald-500/10">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-100 px-5 py-4 dark:border-emerald-500/20">
                    <div>
                        <h3 class="text-sm font-black text-emerald-950 dark:text-emerald-50">Rata-rata Nilai per Mapel</h3>
                        <p class="mt-0.5 text-[11px] text-emerald-700/70 dark:text-emerald-200/70">Nilai akhir rata-rata tiap mata pelajaran (maksimal 8 mapel tertinggi).</p>
                    </div>
                    <span class="rounded-full bg-emerald-600 px-2.5 py-1 text-[10px] font-black text-white shadow-sm dark:bg-emerald-500 dark:text-emerald-950"
                        x-text="grafikMapel.length + ' mapel'"></span>
                </div>
                <div class="p-4 sm:p-5">
                    <div x-show="grafikMapel.length > 0" class="h-72 w-full">
                        <canvas id="chartNilaiMapel"></canvas>
                    </div>
                    <div x-show="grafikMapel.length === 0" x-cloak
                        class="grid h-72 place-items-center rounded-2xl border border-dashed border-emerald-300/70 bg-white/60 text-center text-xs font-semibold text-emerald-700/70 dark:border-emerald-500/30 dark:bg-slate-900/40 dark:text-emerald-200/70">
                        Belum ada nilai akhir untuk dihitung.
                    </div>
                </div>
            </div>
        </section>

        {{-- PANDUAN SINGKAT --}}
        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4 dark:border-emerald-500/10 dark:bg-emerald-500/5">
                <div class="flex items-start gap-3">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-[#0F5C43] text-xs font-black text-white">1</span>
                    <div>
                        <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Pilih konteks</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">Tentukan jenjang, kelas, semester, dan mata pelajaran yang ingin dinilai.</p>
                    </div>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start gap-3">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-emerald-100 text-xs font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">2</span>
                    <div>
                        <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Upload nilai</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">Klik <span class="font-semibold text-slate-700 dark:text-slate-200">Upload Nilai Tugas</span>, lalu pilih <span class="font-semibold text-slate-700 dark:text-slate-200">Upload File per Kelas</span> (Excel/PDF) atau <span class="font-semibold text-slate-700 dark:text-slate-200">Upload PDF/Excel per Santri</span>.</p>
                    </div>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start gap-3">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-emerald-100 text-xs font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">3</span>
                    <div>
                        <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Cek & finalkan</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">Periksa hasil di tabel, edit jika perlu, lalu finalkan nilai yang sudah benar.</p>
                    </div>
                </div>
            </div>
        </div>

        @include('dashboard.akademik._peringatan-jenjang')

        @foreach (['success', 'error', 'info'] as $jenisPesan)
            @if (session($jenisPesan))
                @php
                    $flashCls = match ($jenisPesan) {
                        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300',
                        'error' => 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300',
                        default => 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-300',
                    };
                    $flashIkon = match ($jenisPesan) {
                        'success' => 'fa-circle-check',
                        'error' => 'fa-triangle-exclamation',
                        default => 'fa-circle-info',
                    };
                @endphp
                <div class="flex items-start gap-2.5 rounded-2xl border px-4 py-3.5 text-xs font-bold {{ $flashCls }}">
                    <i class="fa-solid {{ $flashIkon }} mt-0.5"></i>
                    <span>{{ session($jenisPesan) }}</span>
                </div>
            @endif
        @endforeach

        {{-- STATS --}}
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <div class="group rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Total Santri</p>
                        <p class="mt-2 text-3xl font-black tracking-tight text-slate-900 dark:text-white" x-text="formatRibu(stats.total_santri)">{{ number_format($stats['total_santri'], 0, ',', '.') }}</p>
                        <p class="mt-2 text-[10px] font-medium text-slate-400">Dalam konteks filter aktif</p>
                    </div>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300"><i class="fa-solid fa-users"></i></span>
                </div>
            </div>
            <div class="group rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-emerald-500/10 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Sudah Dinilai</p>
                        <p class="mt-2 text-3xl font-black tracking-tight text-emerald-700 dark:text-emerald-300" x-text="formatRibu(stats.sudah_dinilai)">{{ number_format($stats['sudah_dinilai'], 0, ',', '.') }}</p>
                        <p class="mt-2 text-[10px] font-medium text-emerald-600/80 dark:text-emerald-400/80">Nilai tugas/UTS sudah masuk</p>
                    </div>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"><i class="fa-solid fa-circle-check"></i></span>
                </div>
            </div>
            <div class="group rounded-2xl border border-amber-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-amber-500/10 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Belum Dinilai</p>
                        <p class="mt-2 text-3xl font-black tracking-tight text-amber-600 dark:text-amber-300" x-text="formatRibu(stats.belum_dinilai)">{{ number_format($stats['belum_dinilai'], 0, ',', '.') }}</p>
                        <p class="mt-2 text-[10px] font-medium text-amber-600/80 dark:text-amber-400/80">Masih perlu dilengkapi</p>
                    </div>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300"><i class="fa-regular fa-clock"></i></span>
                </div>
            </div>
            <div class="group rounded-2xl border border-violet-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-violet-500/10 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Rata-rata Nilai</p>
                        <p class="mt-2 text-3xl font-black tracking-tight text-slate-900 dark:text-white" x-text="stats.rata_rata !== null && stats.rata_rata !== undefined ? fmt(stats.rata_rata) : '-'">{{ $stats['rata_rata'] !== null ? Akademik::formatNilai($stats['rata_rata']) : '-' }}</p>
                        <p class="mt-2 text-[10px] font-medium text-violet-600/80 dark:text-violet-400/80">Semester {{ Akademik::labelSemester($filter['semester']) }}</p>
                    </div>
                    <span class="grid h-10 w-10 place-items-center rounded-2xl bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300"><i class="fa-solid fa-chart-simple"></i></span>
                </div>
            </div>
        </div>

        {{-- FILTER + TABLE WRAPPER --}}
        <div class="rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-100 p-4 dark:border-slate-800 sm:p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Filter Nilai</h2>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Sesuaikan konteks, lalu kelola nilai pada tabel di bawah.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <span class="mr-1.5 h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            <span x-text="formatRibu(allRows.length) + ' baris data'">{{ number_format(count($allRows), 0, ',', '.') }} baris data</span>
                        </span>
                    </div>
                </div>

                <form method="GET" action="{{ route('admin.akademik.nilai-tugas.index') }}" class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-12 xl:items-end">
                    @if ($slugAdmin)
                        <input type="hidden" name="jenjang" value="{{ $slugAdmin }}">
                    @else
                        <div class="xl:col-span-2">
                            <label class="{{ $labelCls }}">Jenjang</label>
                            <select name="jenjang" class="{{ $inputCls }}" @change="$el.form.submit()">
                                <option value="">Semua Jenjang</option>
                                @foreach ($daftarJenjang as $j)
                                    <option value="{{ $j['slug'] }}" @selected($filter['jenjang'] === $j['slug'])>{{ $j['kode'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="{{ $slugAdmin ? 'xl:col-span-2' : 'xl:col-span-2' }}">
                        <label class="{{ $labelCls }}">Kelas</label>
                        <select name="kelas" class="{{ $inputCls }}" @change="$el.form.submit()">
                            <option value="">Semua Kelas</option>
                            @foreach ($daftarKelas as $k)
                                <option value="{{ $k['nama'] }}" @selected($filter['kelas'] === $k['nama'])>{{ $k['jenjang_kode'] }} - {{ $k['nama'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="xl:col-span-2">
                        <label class="{{ $labelCls }}">Semester</label>
                        <select name="semester" class="{{ $inputCls }}" @change="$el.form.submit()">
                            @foreach (Akademik::SEMESTER as $kode => $label)
                                <option value="{{ $kode }}" @selected($filter['semester'] === $kode)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="{{ $slugAdmin ? 'xl:col-span-3' : 'xl:col-span-2' }}">
                        <label class="{{ $labelCls }}">Mata Pelajaran</label>
                        <select name="mata_pelajaran_id" class="{{ $inputCls }}" @change="$el.form.submit()">
                            <option value="">Semua Mata Pelajaran</option>
                            @foreach ($daftarMapel as $mapel)
                                <option value="{{ $mapel->id }}" @selected((int) $filter['mapel_id'] === (int) $mapel->id)>{{ $mapel->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="{{ $slugAdmin ? 'xl:col-span-4' : 'xl:col-span-3' }}">
                        <label class="{{ $labelCls }}">Cari santri</label>
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                            <input type="text" x-model="q" placeholder="Cari nama atau NIS..." class="{{ $inputCls }} pl-9">
                        </div>
                    </div>
                    <div class="xl:col-span-1 flex gap-2">
                        <button type="button" @click="showFilterLanjutan = !showFilterLanjutan"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl border px-3 py-2.5 text-xs font-bold transition"
                            :class="showFilterLanjutan ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300' : 'border-slate-200 text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800'">
                            <i class="fa-solid fa-sliders"></i>
                            <span class="xl:hidden">Filter Lanjutan</span>
                        </button>
                    </div>

                    <div x-show="showFilterLanjutan" x-cloak class="md:col-span-2 xl:col-span-12 grid grid-cols-1 gap-3 rounded-2xl border border-slate-100 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-800/30 sm:grid-cols-3">
                        <div>
                            <label class="{{ $labelCls }}">Status Nilai</label>
                            <select x-model="statusFilter" class="{{ $inputCls }}">
                                <option value="">Semua Status</option>
                                <option value="final">Final</option>
                                <option value="draft">Draft</option>
                            </select>
                        </div>
                        <div>
                            <label class="{{ $labelCls }}">Predikat</label>
                            <select x-model="predikatFilter" class="{{ $inputCls }}">
                                <option value="">Semua Predikat</option>
                                @foreach (['A+','A','B','C','D'] as $p)
                                    <option value="{{ $p }}">{{ $p }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="button" @click="resetLocalFilter()" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">Reset Filter Lanjutan</button>
                        </div>
                    </div>
                </form>
            </div>

            {{-- TABLE HEADER --}}
            <div class="flex flex-col gap-3 border-b border-slate-100 px-4 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div>
                    <h3 class="text-sm font-black text-slate-900 dark:text-white">Daftar Nilai</h3>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Klik baris untuk melihat detail santri. Satu baris = satu santri per mata pelajaran.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('admin.akademik.nilai-tugas.finalkan') }}" id="form-finalkan-massal">
                        @csrf
                        <input type="hidden" name="tahun_ajaran" value="{{ $filter['tahun'] }}">
                        <input type="hidden" name="semester" value="{{ $filter['semester'] }}">
                        <input type="hidden" name="jenjang" value="{{ $filter['jenjang'] ?? '' }}">
                        <input type="hidden" name="kelas" value="{{ $filter['kelas'] ?? '' }}">
                        <input type="hidden" name="mata_pelajaran_id" value="{{ $filter['mapel_id'] ?? '' }}">
                        <template x-for="k in selectedKeys" :key="'fin-'+k">
                            <input type="hidden" name="selected[]" :value="k">
                        </template>
                        <button type="submit" @if(! $bisaTerbit) disabled @endif
                            class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-50 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <i class="fa-solid fa-check-double"></i> Finalkan Terpilih
                            <span class="rounded-md bg-white/70 px-1.5 py-0.5 text-[10px] dark:bg-slate-900/40" x-text="selectedKeys.length"></span>
                        </button>
                    </form>
                    <a :href="exportSelectedUrl()" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-[11px] font-bold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                        <i class="fa-solid fa-file-export text-emerald-600"></i> Ekspor Terpilih
                    </a>
                </div>
            </div>

            {{-- DESKTOP TABLE --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full text-left">
                    <thead class="bg-slate-50/90 dark:bg-slate-800/60">
                        <tr class="text-[10px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-4 py-3.5 w-10">
                                <input type="checkbox" @change="toggleAll($event)" :checked="pagedRows.length && pagedRows.every(r => selectedKeys.includes(r.key))" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            </th>
                            <th class="px-4 py-3.5 cursor-pointer select-none" @click="setSort('nama')">
                                <span class="inline-flex items-center gap-1.5">Santri <i class="fa-solid fa-sort text-[9px] opacity-60"></i></span>
                            </th>
                            <th class="px-4 py-3.5 cursor-pointer select-none" @click="setSort('nis')">
                                <span class="inline-flex items-center gap-1.5">NIS <i class="fa-solid fa-sort text-[9px] opacity-60"></i></span>
                            </th>
                            <th class="px-4 py-3.5">Kelas</th>
                            <th class="px-4 py-3.5 cursor-pointer select-none" @click="setSort('mapel')">
                                <span class="inline-flex items-center gap-1.5">Mata Pelajaran <i class="fa-solid fa-sort text-[9px] opacity-60"></i></span>
                            </th>
                            <th class="px-4 py-3.5 text-center cursor-pointer select-none" @click="setSort('tugas')">Tugas</th>
                            <th class="px-4 py-3.5 text-center cursor-pointer select-none" @click="setSort('uts')">UTS</th>
                            <th class="px-4 py-3.5 text-center cursor-pointer select-none" @click="setSort('akhir')">Nilai Akhir</th>
                            <th class="px-4 py-3.5 text-center">Predikat</th>
                            <th class="px-4 py-3.5 text-center">Status</th>
                            <th class="px-4 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <template x-if="pagedRows.length === 0">
                            <tr>
                                <td colspan="11" class="px-4 py-16 text-center">
                                    <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800"><i class="fa-solid fa-folder-open text-lg"></i></div>
                                    <p class="mt-4 text-sm font-bold text-slate-700 dark:text-slate-200">Belum ada nilai untuk filter ini</p>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Ubah filter atau unggah nilai untuk konteks yang dipilih.</p>
                                </td>
                            </tr>
                        </template>
                        <template x-for="(row, idx) in pagedRows" :key="row.key">
                            <tr class="group cursor-pointer transition hover:bg-emerald-50/40 dark:hover:bg-slate-800/40"
                                :class="selectedKey === row.key ? 'bg-emerald-50/70 dark:bg-emerald-500/10' : ''"
                                @click="selectRow(row)">
                                <td class="px-4 py-3" @click.stop>
                                    <input type="checkbox" :value="row.key" x-model="selectedKeys" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <template x-if="row.foto_url">
                                            <img :src="row.foto_url" alt="" class="h-9 w-9 rounded-full object-cover ring-2 ring-white shadow-sm dark:ring-slate-800">
                                        </template>
                                        <template x-if="!row.foto_url">
                                            <div class="grid h-9 w-9 place-items-center rounded-full bg-gradient-to-br from-emerald-100 to-emerald-200 text-[11px] font-black text-emerald-700 dark:from-emerald-500/20 dark:to-emerald-500/10 dark:text-emerald-300" x-text="initials(row.nama)"></div>
                                        </template>
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-100" x-text="row.nama"></p>
                                            <p class="mt-0.5 text-[10px] text-slate-400 lg:hidden" x-text="row.nis || '-'"></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-300" x-text="row.nis || '-'"></td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20" x-text="row.kelas_label || row.kelas || '-'"></span>
                                </td>
                                <td class="px-4 py-3 text-xs font-semibold text-slate-700 dark:text-slate-200" x-text="row.mapel"></td>
                                <td class="px-4 py-3 text-center text-xs font-medium text-slate-700 dark:text-slate-200" x-text="fmt(row.tugas)"></td>
                                <td class="px-4 py-3 text-center text-xs font-medium text-slate-700 dark:text-slate-200" x-text="fmt(row.uts)"></td>
                                <td class="px-4 py-3 text-center">
                                    <span class="text-xs font-black text-slate-900 dark:text-white" x-text="fmt(row.akhir)"></span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex min-w-[2rem] items-center justify-center rounded-full px-2 py-1 text-[10px] font-black" :class="predikatClass(row.predikat)" x-text="row.predikat || '-'"></span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold"
                                        :class="row.status === 'final' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300'">
                                        <span class="h-1.5 w-1.5 rounded-full" :class="row.status === 'final' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                                        <span x-text="row.status === 'final' ? 'Final' : 'Draft'"></span>
                                    </span>
                                </td>
                                <td class="px-4 py-3" @click.stop>
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button" @click="selectRow(row); scrollToDetail()" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-[10px] font-bold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                                            <i class="fa-regular fa-eye"></i> Lihat
                                        </button>
                                        @if ($bisaUbah)
                                            <button type="button" @click="openEdit(row)"
                                                class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50/50 px-2.5 py-1.5 text-[10px] font-bold text-emerald-700 hover:bg-emerald-50 dark:border-emerald-500/20 dark:bg-transparent dark:text-emerald-300"
                                                x-show="row.status !== 'final' || {{ $bisaTerbit ? 'true' : 'false' }}">
                                                <i class="fa-solid fa-pen"></i> Edit
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- MOBILE CARDS --}}
            <div class="divide-y divide-slate-100 dark:divide-slate-800 lg:hidden">
                <template x-if="pagedRows.length === 0">
                    <div class="px-4 py-14 text-center">
                        <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800"><i class="fa-solid fa-folder-open"></i></div>
                        <p class="mt-3 text-sm font-bold text-slate-700 dark:text-slate-200">Belum ada nilai untuk filter ini</p>
                        <p class="mt-1 text-xs text-slate-500">Ubah filter atau unggah data nilai.</p>
                    </div>
                </template>
                <template x-for="row in pagedRows" :key="'m-'+row.key">
                    <div class="p-4 transition" :class="selectedKey === row.key ? 'bg-emerald-50/70 dark:bg-emerald-500/10' : ''" @click="selectRow(row)">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-start gap-3">
                                <input type="checkbox" :value="row.key" x-model="selectedKeys" @click.stop class="mt-1 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-slate-800 dark:text-slate-100" x-text="row.nama"></p>
                                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400" x-text="(row.nis || '-') + ' • ' + (row.mapel || '-')"></p>
                                </div>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold"
                                :class="row.status === 'final' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300'">
                                <span class="h-1.5 w-1.5 rounded-full" :class="row.status === 'final' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                                <span x-text="row.status === 'final' ? 'Final' : 'Draft'"></span>
                            </span>
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                                <p class="text-[9px] font-semibold uppercase tracking-wide text-slate-400">Kelas</p>
                                <p class="mt-0.5 text-[11px] font-bold text-slate-700 dark:text-slate-200" x-text="row.kelas_label || row.kelas || '-'"></p>
                            </div>
                            <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                                <p class="text-[9px] font-semibold uppercase tracking-wide text-slate-400">Nilai Akhir</p>
                                <p class="mt-0.5 text-[11px] font-black text-slate-800 dark:text-slate-100"><span x-text="fmt(row.akhir)"></span> <span class="ml-1 inline-flex rounded-full px-1.5 py-0.5 text-[9px]" :class="predikatClass(row.predikat)" x-text="row.predikat || '-'"></span></p>
                            </div>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-2 text-[10px]">
                            <span class="rounded-full bg-white px-2.5 py-1 font-semibold text-slate-600 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:ring-slate-700">Tugas: <b x-text="fmt(row.tugas)"></b></span>
                            <span class="rounded-full bg-white px-2.5 py-1 font-semibold text-slate-600 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:ring-slate-700">UTS: <b x-text="fmt(row.uts)"></b></span>
                        </div>
                        <div class="mt-3 flex gap-2">
                            <button type="button" @click.stop="selectRow(row); scrollToDetail()" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-[11px] font-bold text-slate-700 dark:border-slate-700 dark:text-slate-200"><i class="fa-regular fa-eye"></i> Lihat</button>
                            @if ($bisaUbah)
                                <button type="button" @click.stop="openEdit(row)" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 px-3 py-2 text-[11px] font-bold text-emerald-700 dark:border-emerald-500/20 dark:text-emerald-300" x-show="row.status !== 'final' || {{ $bisaTerbit ? 'true' : 'false' }}"><i class="fa-solid fa-pen"></i> Edit</button>
                            @endif
                        </div>
                    </div>
                </template>
            </div>

            {{-- TABLE FOOTER --}}
            <div class="flex flex-col gap-3 border-t border-slate-100 px-4 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Menampilkan <span class="font-bold text-slate-700 dark:text-slate-200" x-text="displayRange()"></span>
                    dari <span class="font-bold text-slate-700 dark:text-slate-200" x-text="filteredRows.length"></span> nilai
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="text-[11px] text-slate-500 dark:text-slate-400">Baris</label>
                    <select x-model.number="perPage" @change="page=1" class="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                        <option :value="10">10</option>
                        <option :value="25">25</option>
                        <option :value="50">50</option>
                    </select>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="page = Math.max(1, page-1)" class="grid h-8 w-8 place-items-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"><i class="fa-solid fa-chevron-left text-[10px]"></i></button>
                        <template x-for="p in pageNumbers()" :key="'p-'+p">
                            <button type="button" @click="if(p!=='...') page=p"
                                :class="p===page ? 'bg-[#0F5C43] text-white border-[#0F5C43]' : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800'"
                                class="grid h-8 min-w-8 place-items-center rounded-lg border px-2 text-xs font-bold" x-text="p"></button>
                        </template>
                        <button type="button" @click="page = Math.min(totalPages(), page+1)" class="grid h-8 w-8 place-items-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"><i class="fa-solid fa-chevron-right text-[10px]"></i></button>
                    </div>
                </div>
            </div>
        </div>

        {{-- DETAIL SECTION --}}
        <div id="detail-panel" class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Detail Santri Terpilih</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Ringkasan nilai, grafik, dan edit cepat untuk santri yang dipilih.</p>
                </div>
                <span class="hidden rounded-full bg-slate-100 px-3 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300 sm:inline-flex" x-text="selectedRow ? selectedRow.nama : 'Belum dipilih'"></span>
            </div>

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-12">
                {{-- PROFIL + RINGKASAN --}}
                <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 xl:col-span-4">
                    <div class="flex items-start gap-4">
                        <template x-if="detail?.santri?.foto_url">
                            <img :src="detail.santri.foto_url" alt="" class="h-14 w-14 rounded-2xl object-cover ring-2 ring-emerald-100 dark:ring-emerald-500/20">
                        </template>
                        <template x-if="!detail?.santri?.foto_url">
                            <div class="grid h-14 w-14 place-items-center rounded-2xl bg-gradient-to-br from-emerald-100 to-emerald-200 text-sm font-black text-emerald-700 dark:from-emerald-500/20 dark:to-emerald-500/10 dark:text-emerald-300" x-text="detail?.santri?.inisial || 'S'"></div>
                        </template>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-base font-black text-slate-900 dark:text-white" x-text="detail?.santri?.nama || 'Belum ada santri dipilih'"></p>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400" x-text="detail?.santri ? ('NIS ' + (detail.santri.nis || '-')) : 'Pilih baris pada tabel untuk melihat detail.'"></p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                    <i class="fa-solid fa-chalkboard-user"></i>
                                    <span x-text="detail?.santri?.kelas_label || '-'"></span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-3">
                        <div class="rounded-2xl bg-slate-50 p-3 dark:bg-slate-800/50">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Rata-rata</p>
                            <p class="mt-1 text-2xl font-black text-emerald-700 dark:text-emerald-300" x-text="fmt(detail?.ringkasan?.rata_rata)"></p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 p-3 dark:bg-slate-800/50">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Predikat</p>
                            <div class="mt-2">
                                <span class="inline-flex min-w-[2.25rem] items-center justify-center rounded-full px-2.5 py-1 text-xs font-black" :class="predikatClass(detail?.ringkasan?.predikat)" x-text="detail?.ringkasan?.predikat || '-'"></span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 space-y-0 text-xs">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-2.5 dark:border-slate-800">
                            <span class="text-slate-500 dark:text-slate-400">Wali Kelas</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-100 text-right" x-text="detail?.santri?.wali_kelas || '-'"></span>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-2.5 dark:border-slate-800">
                            <span class="text-slate-500 dark:text-slate-400">Status Nilai</span>
                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold"
                                :class="detail?.ringkasan?.status === 'final' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300'">
                                <span class="h-1.5 w-1.5 rounded-full" :class="detail?.ringkasan?.status === 'final' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                                <span x-text="detail?.ringkasan?.status === 'final' ? 'Final' : 'Draft'"></span>
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-3 pt-2.5">
                            <span class="text-slate-500 dark:text-slate-400">Mata Pelajaran Dinilai</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-100" x-text="(detail?.nilai?.length || 0) + ' mapel'"></span>
                        </div>
                    </div>
                </div>

                {{-- GRAFIK --}}
                <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 xl:col-span-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-black text-slate-900 dark:text-white">Grafik Nilai</h3>
                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Nilai akhir per mata pelajaran santri terpilih.</p>
                        </div>
                        <span class="rounded-lg bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">0-100</span>
                    </div>

                    <div class="mt-5 overflow-x-auto">
                        <template x-if="detail && detail.nilai && detail.nilai.length">
                            <div class="min-w-[320px]">
                                <div class="relative flex h-56 items-end gap-3 rounded-2xl border border-slate-100 bg-slate-50/60 px-3 pb-0 pt-6 dark:border-slate-800 dark:bg-slate-800/30">
                                    <div class="pointer-events-none absolute inset-x-3 top-6 border-t border-dashed border-slate-200 dark:border-slate-700"></div>
                                    <div class="pointer-events-none absolute inset-x-3 top-[52%] border-t border-dashed border-slate-200 dark:border-slate-700"></div>
                                    <template x-for="n in detail.nilai" :key="'chart-'+n.mata_pelajaran_id">
                                        <div class="relative z-10 flex flex-1 flex-col items-center justify-end gap-1.5">
                                            <span class="rounded-md bg-white px-1.5 py-0.5 text-[10px] font-bold text-slate-700 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:text-slate-200 dark:ring-slate-700" x-text="fmt(n.akhir)"></span>
                                            <div class="w-full max-w-[44px] rounded-t-xl transition-all duration-300"
                                                :class="n.akhir !== null && n.akhir === maxNilai() ? 'bg-[#0F5C43]' : 'bg-emerald-300 dark:bg-emerald-500/50'"
                                                :style="'height:' + Math.max(6, (Number(n.akhir||0) / 100) * 170) + 'px'"
                                                :title="n.mapel + ': ' + fmt(n.akhir)"></div>
                                        </div>
                                    </template>
                                </div>
                                <div class="mt-2 flex gap-3 px-3 min-w-[320px]">
                                    <template x-for="n in detail.nilai" :key="'lbl-'+n.mata_pelajaran_id">
                                        <div class="flex-1 text-center text-[9px] leading-tight text-slate-500 dark:text-slate-400 line-clamp-2" x-text="n.mapel"></div>
                                    </template>
                                </div>
                            </div>
                        </template>
                        <template x-if="!detail || !detail.nilai || !detail.nilai.length">
                            <div class="flex h-56 flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 text-center dark:border-slate-700 dark:bg-slate-800/20">
                                <div class="grid h-10 w-10 place-items-center rounded-xl bg-white text-slate-400 shadow-sm dark:bg-slate-800"><i class="fa-solid fa-chart-column"></i></div>
                                <p class="mt-3 text-xs font-medium text-slate-500 dark:text-slate-400">Belum ada data nilai untuk ditampilkan.</p>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- DAFTAR NILAI + EDIT CEPAT --}}
                <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 xl:col-span-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-black text-slate-900 dark:text-white">Daftar Nilai Lengkap</h3>
                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Semua mata pelajaran santri terpilih.</p>
                        </div>
                    </div>

                    <div class="mt-4 overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700">
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-left text-[11px]">
                                <thead class="bg-slate-50 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                    <tr>
                                        <th class="px-3 py-2.5 font-bold">Mapel</th>
                                        <th class="px-3 py-2.5 text-center font-bold">Tugas</th>
                                        <th class="px-3 py-2.5 text-center font-bold">UTS</th>
                                        <th class="px-3 py-2.5 text-center font-bold">Akhir</th>
                                        <th class="px-3 py-2.5 text-center font-bold">Pred.</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    <template x-if="detail && detail.nilai && detail.nilai.length">
                                        <template x-for="n in detail.nilai" :key="'dn-'+n.mata_pelajaran_id">
                                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                                                <td class="px-3 py-2.5 font-medium text-slate-700 dark:text-slate-200" x-text="n.mapel"></td>
                                                <td class="px-3 py-2.5 text-center text-slate-600 dark:text-slate-300" x-text="fmt(n.tugas)"></td>
                                                <td class="px-3 py-2.5 text-center text-slate-600 dark:text-slate-300" x-text="fmt(n.uts)"></td>
                                                <td class="px-3 py-2.5 text-center font-bold text-slate-800 dark:text-slate-100" x-text="fmt(n.akhir)"></td>
                                                <td class="px-3 py-2.5 text-center">
                                                    <span class="inline-flex min-w-[1.75rem] items-center justify-center rounded-full px-2 py-0.5 text-[10px] font-black" :class="predikatClass(n.predikat)" x-text="n.predikat || '-' "></span>
                                                </td>
                                            </tr>
                                        </template>
                                    </template>
                                    <template x-if="!detail || !detail.nilai || !detail.nilai.length">
                                        <tr><td colspan="5" class="px-3 py-8 text-center text-slate-400">Belum ada nilai.</td></tr>
                                    </template>
                                    <tr class="bg-emerald-50/70 font-bold text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">
                                        <td class="px-3 py-2.5">Rata-rata</td>
                                        <td class="px-3 py-2.5 text-center" x-text="fmt(avg(detail?.nilai,'tugas'))"></td>
                                        <td class="px-3 py-2.5 text-center" x-text="fmt(avg(detail?.nilai,'uts'))"></td>
                                        <td class="px-3 py-2.5 text-center" x-text="fmt(detail?.ringkasan?.rata_rata)"></td>
                                        <td class="px-3 py-2.5 text-center">
                                            <span class="inline-flex min-w-[1.75rem] items-center justify-center rounded-full bg-[#0F5C43] px-2 py-0.5 text-[10px] font-black text-white" x-text="detail?.ringkasan?.predikat || '-' "></span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- QUICK EDIT --}}
                    <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-800/40">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-black text-slate-800 dark:text-slate-100">Edit Cepat</p>
                                <p class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400" x-text="selectedRow ? (selectedRow.nama + ' • ' + selectedRow.mapel) : 'Pilih baris nilai untuk mengubah nilai.'"></p>
                            </div>
                            <span class="rounded-lg bg-white px-2 py-1 text-[10px] font-bold text-slate-500 ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-700" x-show="selectedRow" x-text="selectedRow?.status === 'final' ? 'Final' : 'Draft'"></span>
                        </div>

                        <div class="mt-3 grid grid-cols-2 gap-3">
                            <div>
                                <label class="{{ $labelCls }}">Nilai Tugas</label>
                                <input type="number" min="0" max="100" step="0.01" x-model="editForm.tugas" @input="dirty=true" class="{{ $inputCls }}" placeholder="0-100">
                            </div>
                            <div>
                                <label class="{{ $labelCls }}">Nilai UTS</label>
                                <input type="number" min="0" max="100" step="0.01" x-model="editForm.uts" @input="dirty=true" class="{{ $inputCls }}" placeholder="0-100">
                            </div>
                        </div>

                        <div class="mt-3 flex items-center justify-between gap-3 rounded-xl bg-white px-3 py-2.5 text-[11px] ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-700">
                            <span class="text-slate-500 dark:text-slate-400">Nilai Akhir</span>
                            <div class="flex items-center gap-2">
                                <span class="font-black text-emerald-700 dark:text-emerald-300" x-text="fmt(calcAkhir(editForm.tugas, editForm.uts))"></span>
                                <span class="text-slate-300 dark:text-slate-600">•</span>
                                <span class="inline-flex min-w-[1.75rem] items-center justify-center rounded-full px-2 py-0.5 text-[10px] font-black" :class="predikatClass(predikat(calcAkhir(editForm.tugas, editForm.uts)))" x-text="predikat(calcAkhir(editForm.tugas, editForm.uts))"></span>
                            </div>
                        </div>

                        <div class="mt-4 flex gap-2">
                            <form method="POST" action="{{ route('admin.akademik.nilai-tugas.simpan') }}" class="flex-1" @submit="saving=true">
                                @csrf
                                <input type="hidden" name="santri_id" :value="selectedRow?.santri_id || ''">
                                <input type="hidden" name="mata_pelajaran_id" :value="selectedRow?.mata_pelajaran_id || ''">
                                <input type="hidden" name="jenjang" :value="selectedRow?.jenjang || @js($filter['jenjang'] ?? '')">
                                <input type="hidden" name="kelas" :value="selectedRow?.kelas || @js($filter['kelas'] ?? '')">
                                <input type="hidden" name="tahun_ajaran" value="{{ $filter['tahun'] }}">
                                <input type="hidden" name="semester" value="{{ $filter['semester'] }}">
                                <input type="hidden" name="nilai_tugas" :value="editForm.tugas">
                                <input type="hidden" name="nilai_uts" :value="editForm.uts">
                                <input type="hidden" name="catatan" :value="editForm.catatan">
                                <button type="submit" :disabled="!dirty || !selectedRow || saving" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#0F5C43] px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-50">
                                    <i class="fa-solid" :class="saving ? 'fa-spinner fa-spin' : 'fa-check'"></i> Simpan Nilai
                                </button>
                            </form>
                            <button type="button" @click="resetEdit()" :disabled="!dirty" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">Batal</button>
                        </div>
                        <p class="mt-2 text-[10px] text-slate-400">Bobot nilai akhir: Tugas {{ $bobotTugas }}% · UTS {{ $bobotUts }}%.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- MODAL EDIT --}}
        <div x-show="showEdit" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center p-4" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-[2px]" @click="showEdit=false"></div>
            <div class="relative w-full max-w-lg rounded-3xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-slate-900" @click.stop>
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"><i class="fa-solid fa-pen-to-square"></i></span>
                        <div>
                            <h3 class="text-lg font-black text-slate-900 dark:text-white">Edit Nilai</h3>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Perbarui nilai tugas dan UTS santri.</p>
                        </div>
                    </div>
                    <button type="button" @click="showEdit=false" class="grid h-9 w-9 place-items-center rounded-xl bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700"><i class="fa-solid fa-xmark"></i></button>
                </div>

                <form method="POST" action="{{ route('admin.akademik.nilai-tugas.simpan') }}" class="mt-5 space-y-4" @submit="saving=true">
                    @csrf
                    <input type="hidden" name="santri_id" :value="editForm.santri_id">
                    <input type="hidden" name="mata_pelajaran_id" :value="editForm.mata_pelajaran_id">
                    <input type="hidden" name="jenjang" :value="editForm.jenjang">
                    <input type="hidden" name="kelas" :value="editForm.kelas">
                    <input type="hidden" name="tahun_ajaran" value="{{ $filter['tahun'] }}">
                    <input type="hidden" name="semester" value="{{ $filter['semester'] }}">

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="{{ $labelCls }}">Santri</label>
                            <input type="text" :value="editForm.nama" readonly class="{{ $inputCls }} bg-slate-50 dark:bg-slate-800/70">
                        </div>
                        <div>
                            <label class="{{ $labelCls }}">Mata Pelajaran</label>
                            <input type="text" :value="editForm.mapel" readonly class="{{ $inputCls }} bg-slate-50 dark:bg-slate-800/70">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="{{ $labelCls }}">Nilai Tugas (0-100)</label>
                            <input type="number" min="0" max="100" step="0.01" name="nilai_tugas" x-model="editForm.tugas" class="{{ $inputCls }}" placeholder="Masukkan nilai tugas">
                        </div>
                        <div>
                            <label class="{{ $labelCls }}">Nilai UTS (0-100)</label>
                            <input type="number" min="0" max="100" step="0.01" name="nilai_uts" x-model="editForm.uts" class="{{ $inputCls }}" placeholder="Masukkan nilai UTS">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/50">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Nilai Akhir (otomatis)</p>
                            <p class="mt-1 text-xl font-black text-slate-900 dark:text-white" x-text="fmt(calcAkhir(editForm.tugas, editForm.uts))"></p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/50">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Predikat (otomatis)</p>
                            <div class="mt-2"><span class="inline-flex min-w-[2rem] items-center justify-center rounded-full px-2.5 py-1 text-xs font-black" :class="predikatClass(predikat(calcAkhir(editForm.tugas, editForm.uts)))" x-text="predikat(calcAkhir(editForm.tugas, editForm.uts))"></span></div>
                        </div>
                    </div>

                    <div>
                        <label class="{{ $labelCls }}">Catatan (opsional)</label>
                        <textarea name="catatan" x-model="editForm.catatan" rows="3" class="{{ $inputCls }}" placeholder="Catatan untuk nilai ini"></textarea>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-[10px] text-slate-400"><i class="fa-solid fa-circle-info mr-1 text-emerald-600"></i>Input nilai tercatat dalam riwayat aktivitas.</p>
                        <div class="flex gap-2">
                            <button type="button" @click="showEdit=false" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200">Batal</button>
                            <button type="submit" :disabled="saving" class="inline-flex items-center gap-2 rounded-xl bg-[#0F5C43] px-4 py-2.5 text-xs font-black text-white hover:bg-emerald-800 disabled:opacity-60">
                                <i class="fa-solid" :class="saving ? 'fa-spinner fa-spin' : 'fa-floppy-disk'"></i> Simpan Nilai
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function nilaiSantriPage(initialRows, initialDetail, filter, kelasOptions, mapelOptions, bobotTugas, bobotUts, statsAwal) {
            return {
                allRows: initialRows || [],
                stats: statsAwal || { total_santri: 0, sudah_dinilai: 0, belum_dinilai: 0, rata_rata: null },
                detail: initialDetail || null,
                filter: filter || {},
                kelasOptions: kelasOptions || [],
                mapelOptions: mapelOptions || [],
                bobotTugas: Number(bobotTugas || 60),
                bobotUts: Number(bobotUts || 40),
                q: '',
                statusFilter: '',
                predikatFilter: '',
                showFilterLanjutan: false,
                perPage: 10,
                page: 1,
                sortKey: 'nama',
                sortDir: 'asc',
                selectedKey: initialDetail?.santri?.id ? null : null,
                selectedRow: null,
                selectedKeys: [],
                showEdit: false,
                saving: false,
                dirty: false,
                editForm: { santri_id:'', mata_pelajaran_id:'', jenjang:'', kelas:'', nama:'', mapel:'', tugas:'', uts:'', catatan:'' },

                init() {
                    if (this.allRows.length) {
                        const first = this.allRows[0];
                        this.selectedKey = first.key;
                        this.selectedRow = first;
                        this.syncEditFromRow(first);
                    }
                    this.$watch('q', () => { this.page = 1; this.$nextTick(() => this.perbaruiGrafik()); });
                    this.$watch('statusFilter', () => { this.page = 1; this.$nextTick(() => this.perbaruiGrafik()); });
                    this.$watch('predikatFilter', () => { this.page = 1; this.$nextTick(() => this.perbaruiGrafik()); });
                    this.$nextTick(() => this.perbaruiGrafik());
                },
                get grafikPredikat() {
                    const hitung = { 'A+': 0, 'A': 0, 'B': 0, 'C': 0, 'D': 0, '-': 0 };
                    this.filteredRows.forEach((r) => {
                        const p = Object.prototype.hasOwnProperty.call(hitung, r.predikat) ? r.predikat : '-';
                        hitung[p] += 1;
                    });
                    const label = { 'A+': 'A+', 'A': 'A', 'B': 'B', 'C': 'C', 'D': 'D', '-': 'Belum dinilai' };
                    const warna = { 'A+': '#047857', 'A': '#12a67a', 'B': '#2563eb', 'C': '#b45309', 'D': '#e11d48', '-': '#94a3b8' };
                    return ['A+', 'A', 'B', 'C', 'D', '-']
                        .filter((k) => hitung[k] > 0)
                        .map((k) => ({ label: label[k], jumlah: hitung[k], warna: warna[k] }));
                },
                get grafikMapel() {
                    const peta = {};
                    this.filteredRows.forEach((r) => {
                        const akhir = r.akhir;
                        if (akhir === null || akhir === undefined || akhir === '' || isNaN(Number(akhir))) return;
                        const nama = r.mapel || 'Mata pelajaran';
                        if (!peta[nama]) peta[nama] = { total: 0, jumlah: 0 };
                        peta[nama].total += Number(akhir);
                        peta[nama].jumlah += 1;
                    });
                    return Object.keys(peta)
                        .map((nama) => ({
                            nama,
                            rata: Math.round((peta[nama].total / peta[nama].jumlah) * 10) / 10,
                            jumlah: peta[nama].jumlah,
                        }))
                        .sort((a, b) => b.rata - a.rata)
                        .slice(0, 8);
                },
                perbaruiGrafik() {
                    if (!window.GrafikAdmin) return;

                    const predikat = this.grafikPredikat;
                    const mapel = this.grafikMapel;
                    const pendek = (teks) => (teks.length > 24 ? teks.slice(0, 23).trimEnd() + '…' : teks);

                    GrafikAdmin.gambar('nilaiPredikat', document.getElementById('chartNilaiPredikat'), (t) => ({
                        type: 'doughnut',
                        data: {
                            labels: predikat.map((p) => p.label),
                            datasets: [{
                                data: predikat.map((p) => p.jumlah),
                                backgroundColor: predikat.map((p) => GrafikAdmin.warna(p.warna, t.gelap)),
                                borderWidth: 0,
                                hoverOffset: 14,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '68%',
                            plugins: {
                                legend: GrafikAdmin.legend(t),
                                tooltip: GrafikAdmin.tooltip({
                                    displayColors: false,
                                    callbacks: {
                                        label: (ctx) => ctx.label + ': ' + ctx.parsed + ' baris',
                                    },
                                }),
                            },
                        },
                    }));

                    GrafikAdmin.gambar('nilaiMapel', document.getElementById('chartNilaiMapel'), (t) => ({
                        type: 'bar',
                        data: {
                            labels: mapel.map((m) => pendek(m.nama)),
                            datasets: [{
                                label: 'Rata-rata',
                                data: mapel.map((m) => m.rata),
                                backgroundColor: GrafikAdmin.warna('#12a67a', t.gelap),
                                borderRadius: 5,
                                maxBarThickness: 22,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            indexAxis: 'y',
                            plugins: {
                                legend: { display: false },
                                tooltip: GrafikAdmin.tooltip({
                                    displayColors: false,
                                    callbacks: {
                                        title: (items) => mapel[items[0].dataIndex].nama,
                                        label: (ctx) => Number(ctx.parsed.x).toLocaleString('id-ID') + ' rata-rata',
                                        afterLabel: (ctx) => mapel[ctx.dataIndex].jumlah + ' baris',
                                    },
                                }),
                            },
                            scales: {
                                x: {
                                    beginAtZero: true,
                                    max: 100,
                                    ticks: { stepSize: 20, font: { size: 10 }, color: t.tick },
                                    grid: { color: t.grid },
                                },
                                y: {
                                    ticks: { font: { size: 9.5 }, color: t.tick, autoSkip: false },
                                    grid: { display: false },
                                },
                            },
                        },
                    }));
                },
                get filteredRows() {
                    let rows = [...this.allRows];
                    const q = this.q.trim().toLowerCase();
                    if (q) rows = rows.filter(r => (r.nama||'').toLowerCase().includes(q) || (r.nis||'').toLowerCase().includes(q));
                    if (this.statusFilter) rows = rows.filter(r => r.status === this.statusFilter);
                    if (this.predikatFilter) rows = rows.filter(r => (r.predikat||'') === this.predikatFilter);
                    rows.sort((a,b) => {
                        const va = (a[this.sortKey] ?? '');
                        const vb = (b[this.sortKey] ?? '');
                        let cmp = 0;
                        if (['tugas','uts','akhir'].includes(this.sortKey)) cmp = Number(va||-1) - Number(vb||-1);
                        else cmp = String(va).localeCompare(String(vb), 'id');
                        return this.sortDir === 'asc' ? cmp : -cmp;
                    });
                    return rows;
                },
                get pagedRows() {
                    const start = (this.page - 1) * this.perPage;
                    return this.filteredRows.slice(start, start + this.perPage);
                },
                totalPages() { return Math.max(1, Math.ceil(this.filteredRows.length / this.perPage)); },
                pageNumbers() {
                    const total = this.totalPages();
                    const current = this.page;
                    if (total <= 7) return Array.from({length: total}, (_,i)=>i+1);
                    const pages = [1];
                    let left = Math.max(2, current-1), right = Math.min(total-1, current+1);
                    if (left > 2) pages.push('...');
                    for (let i=left;i<=right;i++) pages.push(i);
                    if (right < total-1) pages.push('...');
                    pages.push(total);
                    return pages;
                },
                displayRange() {
                    if (!this.filteredRows.length) return '0 - 0';
                    const start = (this.page - 1) * this.perPage + 1;
                    const end = Math.min(this.page * this.perPage, this.filteredRows.length);
                    return start + ' - ' + end;
                },
                setSort(key) {
                    if (this.sortKey === key) this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
                    else { this.sortKey = key; this.sortDir = 'asc'; }
                },
                selectRow(row) {
                    this.selectedKey = row.key;
                    this.selectedRow = row;
                    this.syncEditFromRow(row);
                    this.loadDetail(row.santri_id);
                },
                syncEditFromRow(row) {
                    this.editForm = {
                        santri_id: row.santri_id,
                        mata_pelajaran_id: row.mata_pelajaran_id,
                        jenjang: row.jenjang || this.filter.jenjang || '',
                        kelas: row.kelas || this.filter.kelas || '',
                        nama: row.nama || '',
                        mapel: row.mapel || '',
                        tugas: row.tugas ?? '',
                        uts: row.uts ?? '',
                        catatan: row.catatan || '',
                    };
                    this.dirty = false;
                },
                resetEdit() { if (this.selectedRow) this.syncEditFromRow(this.selectedRow); },
                openEdit(row) {
                    this.selectRow(row);
                    this.showEdit = true;
                    this.dirty = true;
                },
                loadDetail(santriId) {
                    const params = new URLSearchParams({
                        santri_id: santriId,
                        tahun_ajaran: this.filter.tahun || '',
                        semester: this.filter.semester || '',
                        jenjang: this.filter.jenjang || '',
                        kelas: this.filter.kelas || '',
                    });
                    fetch(@js(route('admin.akademik.nilai-tugas.detail')) + '?' + params.toString(), { headers: { 'Accept': 'application/json' }})
                        .then(r => r.ok ? r.json() : null)
                        .then(data => { if (data) this.detail = data; })
                        .catch(() => {});
                },
                fmt(v) {
                    if (v === null || v === undefined || v === '') return '-';
                    const n = Number(v);
                    if (Number.isNaN(n)) return '-';
                    const fixed = (Math.round(n * 100) % 100 === 0) ? n.toFixed(0) : n.toFixed(2).replace(/\.?0+$/,'');
                    const parts = fixed.split('.');
                    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                    return parts.join(',');
                },
                initials(name) {
                    return (name || '').trim().split(/\s+/).slice(0,2).map(p => (p[0]||'').toUpperCase()).join('') || 'S';
                },
                predikatClass(p) {
                    const map = { 'A+':'bg-emerald-700 text-white', 'A':'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300', 'B':'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300', 'C':'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300', 'D':'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300' };
                    return map[p] || 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300';
                },
                predikat(nilai) {
                    if (nilai === null || nilai === undefined || nilai === '' || isNaN(Number(nilai))) return '-';
                    const n = Number(nilai);
                    if (n >= 90) return 'A';
                    if (n >= 80) return 'B';
                    if (n >= 70) return 'C';
                    return 'D';
                },
                calcAkhir(tugas, uts) {
                    const t = tugas === '' || tugas === null || tugas === undefined ? null : Number(tugas);
                    const u = uts === '' || uts === null || uts === undefined ? null : Number(uts);
                    if ((t === null || isNaN(t)) && (u === null || isNaN(u))) return null;
                    if (t === null || isNaN(t)) return u;
                    if (u === null || isNaN(u)) return t;
                    return ((t * this.bobotTugas) + (u * this.bobotUts)) / 100;
                },
                avg(list, field) {
                    const vals = (list||[]).map(x => x[field]).filter(v => v !== null && v !== undefined && v !== '' && !isNaN(Number(v))).map(Number);
                    if (!vals.length) return null;
                    return vals.reduce((a,b)=>a+b,0) / vals.length;
                },
                maxNilai() {
                    const vals = (this.detail?.nilai||[]).map(n => Number(n.akhir||0));
                    return vals.length ? Math.max(...vals) : 0;
                },
                toggleAll(e) {
                    if (e.target.checked) {
                        const keys = this.pagedRows.map(r => r.key);
                        this.selectedKeys = Array.from(new Set([...this.selectedKeys, ...keys]));
                    } else {
                        const keys = new Set(this.pagedRows.map(r => r.key));
                        this.selectedKeys = this.selectedKeys.filter(k => !keys.has(k));
                    }
                },
                exportUrl() {
                    const params = new URLSearchParams({
                        tahun_ajaran: this.filter.tahun || '',
                        semester: this.filter.semester || '',
                        jenjang: this.filter.jenjang || '',
                        kelas: this.filter.kelas || '',
                        mata_pelajaran_id: this.filter.mapel_id || '',
                        q: this.q || '',
                        status_nilai: this.statusFilter || '',
                        predikat: this.predikatFilter || '',
                    });
                    return @js(route('admin.akademik.nilai-tugas.ekspor')) + '?' + params.toString();
                },
                exportSelectedUrl() {
                    const params = new URLSearchParams({
                        tahun_ajaran: this.filter.tahun || '',
                        semester: this.filter.semester || '',
                        jenjang: this.filter.jenjang || '',
                        kelas: this.filter.kelas || '',
                        mata_pelajaran_id: this.filter.mapel_id || '',
                    });
                    this.selectedKeys.forEach(k => params.append('selected[]', k));
                    return @js(route('admin.akademik.nilai-tugas.ekspor')) + '?' + params.toString();
                },
                formatRibu(n) {
                    const num = Number(n || 0);
                    return Number.isFinite(num) ? num.toLocaleString('id-ID') : '0';
                },
                async muatUlangData() {
                    const params = new URLSearchParams({
                        tahun_ajaran: this.filter.tahun || '',
                        semester: this.filter.semester || '',
                        jenjang: this.filter.jenjang || '',
                        kelas: this.filter.kelas || '',
                        mata_pelajaran_id: this.filter.mapel_id || '',
                    });
                    try {
                        const res = await fetch(@js(route('admin.akademik.nilai-tugas.data')) + '?' + params.toString(), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        this.allRows = data.rows || [];
                        if (data.stats) this.stats = data.stats;
                        const keyLama = this.selectedRow ? this.selectedRow.key : null;
                        let row = keyLama ? this.allRows.find(r => r.key === keyLama) : null;
                        if (!row && this.allRows.length) row = this.allRows[0];
                        if (row) {
                            this.selectedKey = row.key;
                            this.selectedRow = row;
                            this.syncEditFromRow(row);
                            this.loadDetail(row.santri_id);
                        } else {
                            this.selectedKey = null;
                            this.selectedRow = null;
                        }
                        if (this.page > this.totalPages()) this.page = this.totalPages();
                        this.$nextTick(() => this.perbaruiGrafik());
                    } catch (e) { /* abaikan; tabel tetap memakai data sebelumnya */ }
                },
            }
        }
    </script>
@endsection

