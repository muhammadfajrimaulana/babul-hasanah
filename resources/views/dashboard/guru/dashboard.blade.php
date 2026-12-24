@extends('layouts.guru')

@section('title', 'Dashboard Guru')

@use('App\Support\Jenjang')
@use('Illuminate\Support\Str')

@section('content')
    @php
        $kodeJenjang = $jenjangInfo['kode'] ?? strtoupper((string) $jenjangSlug);
        $namaJenjang = $jenjangInfo['nama'] ?? Jenjang::label($jenjangSlug);
        $ikonJenjang = $jenjangInfo['ikon'] ?? 'fa-graduation-cap';

        $menuCepat = [
            [
                'label' => 'Absensi Mengajar',
                'desc' => 'Absen masuk & selesai mengajar',
                'route' => 'guru.absensi.index',
                'ikon' => 'fa-clipboard-check',
                'warna' => 'emerald',
            ],
            [
                'label' => 'Nilai Santri',
                'desc' => 'Input & impor nilai',
                'route' => 'guru.nilai.index',
                'ikon' => 'fa-pen-to-square',
                'warna' => 'sky',
            ],
            [
                'label' => 'Catatan Orang Tua',
                'desc' => 'Kirim catatan untuk wali',
                'route' => 'guru.catatan.index',
                'ikon' => 'fa-comment-dots',
                'warna' => 'rose',
            ],
            [
                'label' => 'Transkrip Nilai',
                'desc' => 'Unggah & cetak rapor',
                'route' => 'guru.transkrip.index',
                'ikon' => 'fa-file-pdf',
                'warna' => 'violet',
            ],
            [
                'label' => 'Jadwal Kelas',
                'desc' => 'Atur jadwal mengajar',
                'route' => 'guru.jadwal.index',
                'ikon' => 'fa-calendar-days',
                'warna' => 'amber',
            ],
            [
                'label' => 'Kelola Kelas',
                'desc' => 'Kelas pada jenjang Anda',
                'route' => 'guru.kelas.index',
                'ikon' => 'fa-school',
                'warna' => 'teal',
            ],
            [
                'label' => 'Prestasi Santri',
                'desc' => 'Catat capaian santri',
                'route' => 'guru.prestasi.index',
                'ikon' => 'fa-trophy',
                'warna' => 'orange',
            ],
            [
                'label' => 'Data Alumni',
                'desc' => 'Alumni jenjang Anda',
                'route' => 'guru.alumni.index',
                'ikon' => 'fa-user-graduate',
                'warna' => 'indigo',
            ],
        ];

        $warnaKelas = [
            'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300',
            'sky' => 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300',
            'rose' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300',
            'violet' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300',
            'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300',
            'teal' => 'bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-300',
            'orange' => 'bg-orange-50 text-orange-600 dark:bg-orange-500/10 dark:text-orange-300',
            'indigo' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300',
        ];
    @endphp

    <div class="space-y-5 sm:space-y-6">
        {{-- HERO --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-6 bottom-0 text-[130px] leading-none text-white/5">
                <i class="fa-solid fa-chalkboard-user"></i>
            </div>

            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-start gap-3.5">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-chalkboard-user"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-2.5 py-1 text-[9px] font-black uppercase tracking-wider text-emerald-100">
                                {{ $hari }}, {{ now()->translatedFormat('d M Y') }}
                            </span>
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full border border-emerald-300/20 bg-emerald-300/10 px-2.5 py-1 text-[9px] font-black text-emerald-100">
                                <i class="fa-solid {{ $ikonJenjang }}"></i> {{ $kodeJenjang }} · {{ $namaJenjang }}
                            </span>
                        </div>
                        <h1 class="mt-2 text-xl font-black leading-tight tracking-tight sm:text-2xl">
                            Assalamu'alaikum, {{ $guru->nama }}
                        </h1>
                        <p class="mt-1.5 max-w-2xl text-[11px] leading-relaxed text-emerald-50/80 sm:text-xs">
                            Kelola absensi mengajar, nilai &amp; transkrip, catatan orang tua, jadwal, kelas, prestasi
                            santri, serta data alumni pada jenjang {{ $namaJenjang }}.
                        </p>
                    </div>
                </div>

                <a href="{{ route('guru.absensi.index') }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-xl bg-white px-4 py-2.5 text-[11px] font-black text-emerald-900 shadow-sm transition hover:bg-emerald-50 sm:self-center">
                    <i class="fa-solid fa-clipboard-check"></i> Absen Sekarang
                </a>
            </div>
        </section>

        {{-- STATISTIK --}}
        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 xl:grid-cols-6">
            @php
                $kartuStat = [
                    ['label' => 'Mata Pelajaran', 'nilai' => $stats['mapel'] ?? 0, 'ikon' => 'fa-book-open', 'warna' => 'emerald'],
                    ['label' => 'Kelas Diampu', 'nilai' => $stats['kelas'] ?? 0, 'ikon' => 'fa-school', 'warna' => 'sky'],
                    ['label' => 'Santri Jenjang', 'nilai' => $stats['santri'] ?? 0, 'ikon' => 'fa-users', 'warna' => 'violet'],
                    ['label' => 'Prestasi Santri', 'nilai' => $stats['prestasi'] ?? 0, 'ikon' => 'fa-trophy', 'warna' => 'amber'],
                    ['label' => 'Catatan Terkirim', 'nilai' => $stats['catatan'] ?? 0, 'ikon' => 'fa-comment-dots', 'warna' => 'rose'],
                    ['label' => 'Alumni Jenjang', 'nilai' => $stats['alumni'] ?? 0, 'ikon' => 'fa-user-graduate', 'warna' => 'teal'],
                ];
            @endphp
            @foreach ($kartuStat as $kartu)
                <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate text-[10px] font-bold text-slate-500 dark:text-slate-400">{{ $kartu['label'] }}</p>
                            <p class="mt-1.5 text-2xl font-black tracking-tight text-slate-900 dark:text-white">
                                {{ number_format((int) $kartu['nilai'], 0, ',', '.') }}
                            </p>
                        </div>
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl text-xs {{ $warnaKelas[$kartu['warna']] }}">
                            <i class="fa-solid {{ $kartu['ikon'] }}"></i>
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- MENU CEPAT 8 FITUR --}}
        <section class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
            <div class="mb-4 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Menu Cepat Guru</h2>
                    <p class="mt-0.5 text-[10px] text-slate-400">Semua kebutuhan mengajar dalam satu layar.</p>
                </div>
                <span class="hidden rounded-full bg-emerald-50 px-2.5 py-1 text-[9px] font-black uppercase tracking-wider text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300 sm:inline-flex">
                    {{ $kodeJenjang }}
                </span>
            </div>

            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                @foreach ($menuCepat as $menu)
                    <a href="{{ route($menu['route']) }}"
                        class="group flex flex-col gap-2.5 rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5 transition hover:-translate-y-0.5 hover:border-emerald-200 hover:bg-white hover:shadow-md dark:border-slate-800 dark:bg-slate-800/40 dark:hover:border-emerald-500/30 dark:hover:bg-slate-900">
                        <span
                            class="grid h-10 w-10 place-items-center rounded-xl text-sm transition {{ $warnaKelas[$menu['warna']] }}">
                            <i class="fa-solid {{ $menu['ikon'] }}"></i>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-[11px] font-black leading-tight text-slate-900 dark:text-white">{{ $menu['label'] }}</span>
                            <span class="mt-0.5 block text-[9px] leading-relaxed text-slate-400">{{ $menu['desc'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>

            <div class="mt-3 grid grid-cols-2 gap-2.5">
                <a href="{{ route('guru.santri.index') }}"
                    class="flex items-center gap-2.5 rounded-2xl border border-slate-100 bg-white px-3.5 py-3 text-[11px] font-black text-slate-700 transition hover:border-emerald-200 hover:text-emerald-700 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-200">
                    <i class="fa-solid fa-users text-emerald-500"></i> Data Santri
                    <i class="fa-solid fa-arrow-right ml-auto text-[9px] text-slate-300"></i>
                </a>
                <a href="{{ route('guru.pengumuman.index') }}"
                    class="flex items-center gap-2.5 rounded-2xl border border-slate-100 bg-white px-3.5 py-3 text-[11px] font-black text-slate-700 transition hover:border-emerald-200 hover:text-emerald-700 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-200">
                    <i class="fa-solid fa-bullhorn text-amber-500"></i> Pengumuman
                    <i class="fa-solid fa-arrow-right ml-auto text-[9px] text-slate-300"></i>
                </a>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
            {{-- JADWAL HARI INI --}}
            <section class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5 xl:col-span-2">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <i class="fa-solid fa-calendar-day"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Jadwal Mengajar {{ $hari }}</h2>
                            <p class="mt-0.5 text-[10px] text-slate-400">
                                {{ now()->translatedFormat('d F Y') }} · {{ \App\Support\Akademik::tahunAjaranSekarang() }}
                                semester {{ \App\Support\Akademik::semesterSekarang() }}
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('guru.jadwal.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[10px] font-black text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid fa-calendar-days"></i> Atur Jadwal
                    </a>
                </div>

                @if ($jadwalHariIni->isEmpty())
                    <div
                        class="rounded-2xl border border-dashed border-slate-200 px-5 py-10 text-center text-xs text-slate-400 dark:border-slate-700">
                        <i class="fa-regular fa-calendar-xmark mb-2 block text-2xl text-emerald-200 dark:text-emerald-500/30"></i>
                        Tidak ada jadwal mengajar pada hari ini.
                        <a href="{{ route('guru.jadwal.index') }}" class="mt-2 block font-bold text-emerald-600 hover:underline">Kelola jadwal kelas</a>
                    </div>
                @else
                    <div class="space-y-2.5">
                        @foreach ($jadwalHariIni as $jadwal)
                            @php
                                $absensi = $absensiHariIni->get($jadwal->id);
                                $mapel = $jadwal->mataPelajaran;
                            @endphp
                            <div
                                class="flex flex-col gap-3 rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5 dark:border-slate-800 dark:bg-slate-800/40 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span
                                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white text-emerald-600 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:text-emerald-300 dark:ring-slate-700">
                                        <i class="fa-solid fa-book"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-black text-slate-900 dark:text-white">
                                            {{ $mapel?->nama ?? 'Mata pelajaran' }}
                                            <span class="font-semibold text-slate-400">· Kelas {{ $jadwal->kelas }}</span>
                                        </p>
                                        <p class="mt-1 text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                                            <i class="fa-regular fa-clock mr-1 text-emerald-500"></i>{{ $jadwal->labelWaktu() }}
                                            @if ($jadwal->ruang)
                                                <span class="mx-1 text-slate-300">·</span>
                                                <i class="fa-solid fa-door-open mr-1 text-emerald-500"></i>{{ $jadwal->ruang }}
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                                    @if ($absensi)
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-black text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            <i class="fa-solid fa-circle-check"></i> {{ $absensi->labelStatus() }}
                                        </span>
                                        <span
                                            class="rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-bold text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                                            {{ $absensi->labelVerifikasi() }}
                                        </span>
                                    @else
                                        <span
                                            class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[10px] font-black text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                                            Belum diabsen
                                        </span>
                                        <a href="{{ route('guru.absensi.index') }}"
                                            class="rounded-xl bg-emerald-700 px-3 py-1.5 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                            Absen sekarang
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- RINGKASAN & PENGUMUMAN --}}
            <div class="space-y-4">
                <section class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
                    <div class="mb-3 flex items-start gap-3">
                        <span
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400">
                            <i class="fa-solid fa-chart-simple"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Ringkasan Absensi</h2>
                            <p class="mt-0.5 text-[10px] text-slate-400">Verifikasi absensi mengajar Anda.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="rounded-2xl bg-slate-50 p-3 dark:bg-slate-800/50">
                            <p class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Total</p>
                            <p class="mt-0.5 text-xl font-black text-slate-900 dark:text-white">{{ $absensiStats['total'] ?? 0 }}</p>
                        </div>
                        <div class="rounded-2xl bg-amber-50 p-3 dark:bg-amber-500/10">
                            <p class="text-[10px] font-semibold text-amber-700 dark:text-amber-300">Menunggu</p>
                            <p class="mt-0.5 text-xl font-black text-amber-700 dark:text-amber-300">{{ $absensiStats['menunggu'] ?? 0 }}</p>
                        </div>
                        <div class="rounded-2xl bg-emerald-50 p-3 dark:bg-emerald-500/10">
                            <p class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">Disetujui</p>
                            <p class="mt-0.5 text-xl font-black text-emerald-700 dark:text-emerald-300">{{ $absensiStats['disetujui'] ?? 0 }}</p>
                        </div>
                        <div class="rounded-2xl bg-rose-50 p-3 dark:bg-rose-500/10">
                            <p class="text-[10px] font-semibold text-rose-700 dark:text-rose-300">Ditolak</p>
                            <p class="mt-0.5 text-xl font-black text-rose-700 dark:text-rose-300">{{ $absensiStats['ditolak'] ?? 0 }}</p>
                        </div>
                    </div>
                    <a href="{{ route('guru.absensi.index') }}"
                        class="mt-3 inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2.5 text-[11px] font-black text-white transition hover:bg-emerald-800">
                        <i class="fa-solid fa-clipboard-check"></i> Buka Absensi Mengajar
                    </a>
                </section>

                <section class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
                    <div class="mb-3 flex items-start gap-3">
                        <span
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                            <i class="fa-solid fa-bullhorn"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Pengumuman Terbaru</h2>
                            <p class="mt-0.5 text-[10px] text-slate-400">Informasi untuk guru {{ $kodeJenjang }}.</p>
                        </div>
                    </div>

                    @if ($pengumumanTerbaru->isEmpty())
                        <p class="rounded-2xl border border-dashed border-slate-200 px-4 py-6 text-center text-[11px] text-slate-400 dark:border-slate-700">
                            Belum ada pengumuman.
                        </p>
                    @else
                        <div class="space-y-2">
                            @foreach ($pengumumanTerbaru as $item)
                                <a href="{{ route('guru.pengumuman.index') }}"
                                    class="block rounded-2xl border border-slate-100 bg-slate-50/60 p-3 transition hover:border-emerald-200 hover:bg-emerald-50/50 dark:border-slate-800 dark:bg-slate-800/40">
                                    <p class="line-clamp-1 text-[11px] font-black text-slate-900 dark:text-white">{{ $item->judul }}</p>
                                    <p class="mt-0.5 line-clamp-2 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                                        {{ Str::limit(strip_tags((string) $item->isi), 90) }}
                                    </p>
                                    <p class="mt-1.5 text-[9px] font-semibold text-slate-400">
                                        <i class="fa-regular fa-calendar mr-1"></i>{{ $item->tanggal?->translatedFormat('d M Y') }}
                                    </p>
                                </a>
                            @endforeach
                        </div>
                        <a href="{{ route('guru.pengumuman.index') }}"
                            class="mt-3 inline-flex items-center gap-1.5 text-[11px] font-black text-emerald-700 hover:underline dark:text-emerald-400">
                            Lihat semua pengumuman <i class="fa-solid fa-arrow-right text-[9px]"></i>
                        </a>
                    @endif
                </section>
            </div>
        </div>
    </div>
@endsection
