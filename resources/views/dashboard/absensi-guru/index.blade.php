@extends('layouts.admin')

@section('title', 'Cek Absensi Guru - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6';
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';

        $statusBadge = [
            'hadir' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300',
            'terlambat' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300',
            'izin' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-500/20 dark:bg-sky-500/10 dark:text-sky-300',
            'sakit' => 'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-500/20 dark:bg-violet-500/10 dark:text-violet-300',
            'alpa' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300',
        ];
        $verifBadge = [
            'menunggu' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300',
            'disetujui' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300',
            'ditolak' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300',
        ];
    @endphp

    <div class="space-y-6 pb-8">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-10 bottom-4 text-[150px] leading-none text-white/5">
                <i class="fa-solid fa-chalkboard-user"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-chalkboard-user"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                Akademik
                            </span>
                            <span
                                class="rounded-full border border-amber-300/20 bg-amber-300/10 px-3 py-1 text-[10px] font-black text-amber-100">
                                <i class="fa-solid fa-hourglass-half mr-1"></i> Menunggu: {{ $stats['menunggu'] }}
                            </span>
                            @unless ($bisaVerifikasi)
                                <span
                                    class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-bold text-white/90">
                                    <i class="fa-solid fa-eye mr-1"></i> Mode monitoring
                                </span>
                            @endunless
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Cek Absensi Guru</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Verifikasi absensi mengajar berbasis bukti. Periksa foto bukti, durasi mengajar, materi, dan
                            jumlah santri hadir. Absensi yang buktinya belum lengkap tidak dapat disetujui &mdash; tolak
                            dengan catatan agar guru memperbaiki.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($jenjangAdmin)
                        <span
                            class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-[11px] font-bold text-white">
                            <i class="fa-solid fa-layer-group"></i> {{ \App\Support\Jenjang::label($jenjangAdmin) }}
                        </span>
                    @endif
                    <a href="{{ route('admin.absensi-guru.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                        <i class="fa-solid fa-rotate"></i> Reset Filter
                    </a>
                </div>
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

        {{-- PANDUAN VERIFIKASI --}}
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="flex items-start gap-2.5 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300">
                    <i class="fa-solid fa-image"></i>
                </span>
                <div>
                    <p class="text-[11px] font-black text-slate-800 dark:text-slate-100">1. Periksa Foto Bukti</p>
                    <p class="mt-0.5 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">Pastikan foto benar-benar kegiatan mengajar di kelas/ruang sesuai jadwal.</p>
                </div>
            </div>
            <div class="flex items-start gap-2.5 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                    <i class="fa-solid fa-list-check"></i>
                </span>
                <div>
                    <p class="text-[11px] font-black text-slate-800 dark:text-slate-100">2. Cek Kelengkapan Laporan</p>
                    <p class="mt-0.5 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">Durasi minimum, absen selesai, materi, dan jumlah santri hadir harus terisi.</p>
                </div>
            </div>
            <div class="flex items-start gap-2.5 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                    <i class="fa-solid fa-user-check"></i>
                </span>
                <div>
                    <p class="text-[11px] font-black text-slate-800 dark:text-slate-100">3. Setujui / Tolak</p>
                    <p class="mt-0.5 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">Setujui bila bukti lengkap. Tolak dengan alasan jelas agar guru dapat mengajukan perbaikan.</p>
                </div>
            </div>
        </div>

        {{-- STATISTIK --}}
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Total Rekap</p>
                        <p class="mt-2 text-3xl font-black tracking-tight text-slate-900 dark:text-white">
                            {{ number_format($stats['total'], 0, ',', '.') }}</p>
                    </div>
                    <span
                        class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid fa-clipboard-list"></i>
                    </span>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Hari Ini</p>
                        <p class="mt-2 text-3xl font-black tracking-tight text-sky-700 dark:text-sky-300">
                            {{ number_format($stats['hari_ini'], 0, ',', '.') }}</p>
                    </div>
                    <span
                        class="grid h-10 w-10 place-items-center rounded-2xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300">
                        <i class="fa-regular fa-calendar"></i>
                    </span>
                </div>
            </div>
            <div class="rounded-2xl border border-amber-100 bg-white p-4 shadow-sm dark:border-amber-500/10 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Menunggu</p>
                        <p class="mt-2 text-3xl font-black tracking-tight text-amber-600 dark:text-amber-300">
                            {{ number_format($stats['menunggu'], 0, ',', '.') }}</p>
                    </div>
                    <span
                        class="grid h-10 w-10 place-items-center rounded-2xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </span>
                </div>
            </div>
            <div class="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm dark:border-emerald-500/10 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Disetujui</p>
                        <p class="mt-2 text-3xl font-black tracking-tight text-emerald-700 dark:text-emerald-300">
                            {{ number_format($stats['disetujui'], 0, ',', '.') }}</p>
                    </div>
                    <span
                        class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid fa-circle-check"></i>
                    </span>
                </div>
            </div>
            <div class="rounded-2xl border border-rose-100 bg-white p-4 shadow-sm dark:border-rose-500/10 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Ditolak</p>
                        <p class="mt-2 text-3xl font-black tracking-tight text-rose-600 dark:text-rose-300">
                            {{ number_format($stats['ditolak'], 0, ',', '.') }}</p>
                    </div>
                    <span
                        class="grid h-10 w-10 place-items-center rounded-2xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </span>
                </div>
            </div>
            <div class="rounded-2xl border border-orange-100 bg-white p-4 shadow-sm dark:border-orange-500/10 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Bukti Kurang</p>
                        <p class="mt-2 text-3xl font-black tracking-tight text-orange-600 dark:text-orange-300">
                            {{ number_format($stats['belum_lengkap'] ?? 0, 0, ',', '.') }}</p>
                    </div>
                    <span
                        class="grid h-10 w-10 place-items-center rounded-2xl bg-orange-50 text-orange-600 dark:bg-orange-500/10 dark:text-orange-300">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </span>
                </div>
            </div>
        </div>

        {{-- FILTER --}}
        <section class="{{ $card }}">
            <div class="mb-4 flex items-start gap-3">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-filter"></i>
                </span>
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Filter Absensi</h2>
                    <p class="mt-0.5 text-[10px] text-slate-400">Saring berdasarkan guru/mapel, status kehadiran,
                        verifikasi, jenjang, dan rentang tanggal.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.absensi-guru.index') }}"
                class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-6 xl:items-end">
                <div class="xl:col-span-2">
                    <label for="filter-q" class="{{ $labelCls }}">Cari</label>
                    <div class="relative">
                        <i
                            class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                        <input id="filter-q" type="text" name="q" value="{{ $filter['q'] }}" maxlength="100"
                            placeholder="Nama guru, mapel, catatan..." class="{{ $inputCls }} pl-9">
                    </div>
                </div>

                @unless ($jenjangAdmin)
                    <div>
                        <label for="filter-jenjang" class="{{ $labelCls }}">Jenjang</label>
                        <select id="filter-jenjang" name="jenjang" class="{{ $inputCls }}">
                            <option value="">Semua Jenjang</option>
                            @foreach ($daftarJenjang as $j)
                                <option value="{{ $j['slug'] }}" @selected($filter['jenjang'] === $j['slug'])>
                                    {{ $j['kode'] }} — {{ $j['nama'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endunless

                <div>
                    <label for="filter-verifikasi" class="{{ $labelCls }}">Verifikasi</label>
                    <select id="filter-verifikasi" name="status_verifikasi" class="{{ $inputCls }}">
                        <option value="">Semua Verifikasi</option>
                        @foreach ($statusVerifikasiList as $kunci => $label)
                            <option value="{{ $kunci }}" @selected($filter['status_verifikasi'] === $kunci)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-status" class="{{ $labelCls }}">Kehadiran</label>
                    <select id="filter-status" name="status" class="{{ $inputCls }}">
                        <option value="">Semua Kehadiran</option>
                        @foreach ($statusList as $kunci => $label)
                            <option value="{{ $kunci }}" @selected($filter['status'] === $kunci)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-dari" class="{{ $labelCls }}">Dari Tanggal</label>
                    <input id="filter-dari" type="date" name="dari" value="{{ $filter['dari'] }}"
                        class="{{ $inputCls }}">
                </div>

                <div>
                    <label for="filter-sampai" class="{{ $labelCls }}">Sampai Tanggal</label>
                    <input id="filter-sampai" type="date" name="sampai" value="{{ $filter['sampai'] }}"
                        class="{{ $inputCls }}">
                </div>

                <div class="flex items-center gap-2 sm:col-span-2 xl:col-span-6">
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-800">
                        <i class="fa-solid fa-filter"></i> Terapkan Filter
                    </button>
                    <a href="{{ route('admin.absensi-guru.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                        <i class="fa-solid fa-rotate-left"></i> Reset
                    </a>
                </div>
            </form>
        </section>

        {{-- DAFTAR ABSENSI --}}
        <div class="space-y-4">
            @forelse ($absensis as $item)
                @php
                    $jadwal = $item->jadwalPelajaran;
                    $mapel = $jadwal?->mataPelajaran;
                    $jenjangItem = $item->guru?->jenjang ?: $jadwal?->jenjang;
                    $kelasStatus = $statusBadge[$item->status] ?? $statusBadge['alpa'];
                    $kelasVerif = $verifBadge[$item->status_verifikasi] ?? $verifBadge['menunggu'];
                    $bisaAksi = $bisaVerifikasi && $item->status_verifikasi === 'menunggu';
                    $alasanKurang = $item->alasanBelumLengkap();
                    $buktiUrl = $item->buktiUrl();
                    $perluBukti = in_array($item->status, ['hadir', 'terlambat'], true);
                    $bolehSetujui = $bisaAksi && $alasanKurang === [];
                @endphp
                <article class="{{ $card }}" x-data="{ tolak: false }">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-lg border px-2.5 py-1 text-[10px] font-black uppercase tracking-wider {{ $kelasStatus }}">
                                    <i
                                        class="fa-solid {{ $item->status === 'hadir' ? 'fa-circle-check' : ($item->status === 'terlambat' ? 'fa-clock' : 'fa-file-lines') }} mr-1"></i>
                                    {{ $item->labelStatus() }}
                                </span>
                                <span
                                    class="rounded-lg border px-2.5 py-1 text-[10px] font-black uppercase tracking-wider {{ $kelasVerif }}">
                                    Verifikasi: {{ $item->labelVerifikasi() }}
                                </span>
                                <span class="text-[10px] font-semibold text-slate-400">
                                    <i class="fa-regular fa-calendar mr-1"></i>
                                    {{ $item->tanggal?->translatedFormat('d M Y') }}
                                </span>
                            </div>

                            <div class="mt-3 flex items-start gap-3">
                                <span
                                    class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                    <i class="fa-solid fa-user-tie"></i>
                                </span>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-black text-slate-900 dark:text-white">
                                        {{ $item->guru?->nama ?? 'Guru' }}
                                        <span class="text-[11px] font-semibold text-slate-400">
                                            · {{ \App\Support\Jenjang::label($jenjangItem) }}
                                        </span>
                                    </h3>
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        <i class="fa-solid fa-book mr-1 text-emerald-500"></i>
                                        {{ $mapel?->nama ?? 'Mata pelajaran' }}
                                        @if ($mapel?->kode)
                                            <span class="text-slate-400">({{ $mapel->kode }})</span>
                                        @endif
                                        &nbsp;·&nbsp;
                                        <i class="fa-solid fa-users mr-1 text-emerald-500"></i>
                                        Kelas {{ $jadwal?->kelas ?? '-' }}
                                    </p>
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        <i class="fa-regular fa-clock mr-1 text-emerald-500"></i>
                                        {{ $jadwal?->hari ?? '-' }} · {{ $jadwal?->labelWaktu() ?? '-' }}
                                        @if ($jadwal?->ruang)
                                            · Ruang {{ $jadwal->ruang }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div
                                class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                <span><i class="fa-solid fa-right-to-bracket mr-1 text-emerald-500"></i> Masuk:
                                    {{ $item->jamMasukLabel() }}</span>
                                <span><i class="fa-solid fa-right-from-bracket mr-1 text-sky-500"></i> Selesai:
                                    {{ $item->jamSelesaiLabel() }}</span>
                                @if ($item->durasi_menit !== null || filled($item->jam_selesai))
                                    <span><i class="fa-solid fa-stopwatch mr-1 text-violet-500"></i> Durasi:
                                        {{ $item->labelDurasi() }}</span>
                                @endif
                                @if ($item->menit_terlambat)
                                    <span class="text-amber-600 dark:text-amber-300">
                                        <i class="fa-solid fa-clock mr-1"></i> Terlambat {{ $item->menit_terlambat }} menit
                                    </span>
                                @endif
                            </div>

                            {{-- BUKTI MENGAJAR --}}
                            <div class="mt-3 rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">
                                        <i class="fa-solid fa-camera mr-1"></i>Bukti Mengajar
                                    </p>
                                    @if (! $perluBukti)
                                        <span class="rounded-lg border border-sky-200 bg-sky-50 px-2 py-0.5 text-[9.5px] font-black text-sky-700 dark:border-sky-500/20 dark:bg-sky-500/10 dark:text-sky-300">
                                            Tidak memerlukan bukti mengajar
                                        </span>
                                    @elseif ($alasanKurang === [])
                                        <span class="rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[9.5px] font-black text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            <i class="fa-solid fa-circle-check mr-1"></i>Bukti lengkap
                                        </span>
                                    @else
                                        <span class="rounded-lg border border-orange-200 bg-orange-50 px-2 py-0.5 text-[9.5px] font-black text-orange-700 dark:border-orange-500/20 dark:bg-orange-500/10 dark:text-orange-300">
                                            <i class="fa-solid fa-triangle-exclamation mr-1"></i>Belum lengkap
                                        </span>
                                    @endif
                                </div>

                                @if ($perluBukti)
                                    <div class="mt-2.5 flex items-start gap-3.5">
                                        @if ($buktiUrl)
                                            <a href="{{ $buktiUrl }}" target="_blank" rel="noopener"
                                                class="group relative block h-24 w-24 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900"
                                                title="Buka foto bukti mengajar">
                                                <img src="{{ $buktiUrl }}" alt="Foto bukti mengajar {{ $item->guru?->nama }}"
                                                    class="h-full w-full object-cover transition group-hover:scale-105">
                                                <span class="absolute bottom-1 right-1 rounded bg-black/60 px-1 py-0.5 text-[8px] text-white">
                                                    <i class="fa-solid fa-expand"></i>
                                                </span>
                                            </a>
                                        @else
                                            <span class="grid h-24 w-24 shrink-0 place-items-center rounded-xl border border-dashed border-slate-200 text-slate-300 dark:border-slate-700 dark:text-slate-600">
                                                <i class="fa-solid fa-image text-lg"></i>
                                            </span>
                                        @endif

                                        <div class="min-w-0 flex-1 space-y-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                            <div class="grid gap-1.5 sm:grid-cols-2">
                                                <p>
                                                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Materi</span><br>
                                                    @if (filled($item->materi))
                                                        <span class="text-slate-700 dark:text-slate-200">{{ $item->materi }}</span>
                                                    @else
                                                        <span class="text-orange-600 dark:text-orange-300">Belum diisi</span>
                                                    @endif
                                                </p>
                                                <p>
                                                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Santri Hadir</span><br>
                                                    @if ($item->jumlah_santri_hadir !== null)
                                                        <span class="text-slate-700 dark:text-slate-200">{{ $item->jumlah_santri_hadir }} orang</span>
                                                    @else
                                                        <span class="text-orange-600 dark:text-orange-300">Belum diisi</span>
                                                    @endif
                                                </p>
                                            </div>

                                            @if ($alasanKurang !== [])
                                                <div class="rounded-xl border border-orange-200 bg-orange-50 px-3 py-2 text-[10.5px] leading-relaxed text-orange-700 dark:border-orange-500/20 dark:bg-orange-500/10 dark:text-orange-300">
                                                    <p class="font-black">Yang perlu dilengkapi:</p>
                                                    <ul class="mt-0.5 list-disc pl-4">
                                                        @foreach ($alasanKurang as $alasan)
                                                            <li>{{ $alasan }}</li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>

                            @if (filled($item->catatan))
                                <p
                                    class="mt-3 rounded-2xl bg-slate-50 px-3.5 py-2.5 text-[11px] leading-relaxed text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">
                                    <b>Catatan guru:</b> {{ $item->catatan }}
                                </p>
                            @endif

                            @if (filled($item->catatan_verifikasi))
                                <p
                                    class="mt-3 rounded-2xl border px-3.5 py-2.5 text-[11px] leading-relaxed {{ $item->status_verifikasi === 'ditolak' ? 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300' : 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300' }}">
                                    <b>Catatan verifikasi:</b> {{ $item->catatan_verifikasi }}
                                </p>
                            @endif

                            @if ($item->verifikator)
                                <p class="mt-2 text-[10px] text-slate-400">
                                    Diproses oleh {{ $item->verifikator->name }}{{ $item->diverifikasi_pada ? ' · '.$item->diverifikasi_pada->translatedFormat('d M Y H:i') : '' }}
                                </p>
                            @endif
                        </div>

                        @if ($bisaAksi)
                            <div
                                class="flex shrink-0 flex-col gap-2 lg:w-52 lg:border-l lg:border-slate-100 lg:pl-4 dark:lg:border-slate-800">
                                @if ($bolehSetujui)
                                    <form method="POST" action="{{ route('admin.absensi-guru.setujui', $item) }}"
                                        class="space-y-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="catatan_verifikasi" maxlength="500"
                                            placeholder="Catatan (opsional)"
                                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                        <button type="submit"
                                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3.5 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                                            <i class="fa-solid fa-check"></i> Setujui
                                        </button>
                                    </form>
                                @else
                                    <span
                                        class="inline-flex w-full items-start justify-center gap-1.5 rounded-xl bg-orange-50 px-3.5 py-2.5 text-center text-[10.5px] font-black leading-relaxed text-orange-700 dark:bg-orange-500/10 dark:text-orange-300">
                                        <i class="fa-solid fa-lock mt-0.5"></i>
                                        <span>Belum bisa disetujui &mdash; lengkapi bukti atau tolak agar guru memperbaiki.</span>
                                    </span>
                                @endif
                                <button type="button" @click="tolak = !tolak"
                                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-rose-50 px-3.5 py-2.5 text-[11px] font-black text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20">
                                    <i class="fa-solid fa-xmark"></i> Tolak
                                </button>
                            </div>
                        @endif
                    </div>

                    @if ($bisaAksi)
                        <form x-show="tolak" x-cloak x-transition method="POST"
                            action="{{ route('admin.absensi-guru.tolak', $item) }}"
                            class="mt-4 space-y-2 rounded-2xl border border-rose-200 bg-rose-50/60 p-4 dark:border-rose-500/20 dark:bg-rose-500/10">
                            @csrf
                            @method('PATCH')
                            <label class="block text-[11px] font-black text-rose-700 dark:text-rose-300">
                                Alasan Penolakan <span class="text-rose-500">*</span>
                                <span class="font-normal">(terlihat oleh guru)</span>
                            </label>
                            <textarea name="catatan_verifikasi" rows="2" required maxlength="500"
                                class="w-full rounded-xl border border-rose-200 bg-white px-4 py-2.5 text-xs text-slate-700 placeholder:text-slate-400 focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/20 dark:border-rose-500/30 dark:bg-slate-900 dark:text-slate-200"
                                placeholder="Contoh: Foto bukti tidak sesuai / materi belum sesuai."></textarea>
                            <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2.5 text-[11px] font-black text-white transition hover:bg-rose-700">
                                <i class="fa-solid fa-paper-plane"></i> Kirim Penolakan
                            </button>
                        </form>
                    @endif
                </article>
            @empty
                <div
                    class="rounded-3xl border border-dashed border-slate-200 bg-white px-6 py-12 text-center text-xs text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                    <i class="fa-solid fa-clipboard-check mb-2 block text-2xl text-emerald-300 dark:text-emerald-500/50"></i>
                    Belum ada rekap absensi guru pada filter ini.
                </div>
            @endforelse
        </div>

        <div>{{ $absensis->links() }}</div>
    </div>
@endsection
