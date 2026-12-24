@extends('layouts.guru')

@section('title', 'Absensi Mengajar Guru - Pondok Pesantren Babul Hasanah')

@use('App\Support\Jenjang')
@use('App\Support\Akademik')
@use('App\Models\AbsensiMengajarGuru')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6';
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $kodeJenjang = $jenjangInfo['kode'] ?? strtoupper((string) $jenjangSlug);
        $namaJenjang = $jenjangInfo['nama'] ?? Jenjang::label($jenjangSlug);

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

        $langkahAlur = [
            [
                'no' => '1',
                'judul' => 'Absen Masuk + Foto Bukti',
                'desc' => 'Dibuka '.AbsensiMengajarGuru::JENDELA_AWAL_MENIT.' menit sebelum jadwal sampai jam pelajaran berakhir. Wajib unggah foto suasana kelas / selfie bersama santri.',
                'ikon' => 'fa-camera',
                'kelas' => 'bg-emerald-50 text-emerald-700 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20',
            ],
            [
                'no' => '2',
                'judul' => 'Mengajar',
                'desc' => 'Guru mengajar sesuai jadwal. Sistem menghitung durasi aktual sejak absen masuk.',
                'ikon' => 'fa-chalkboard-user',
                'kelas' => 'bg-sky-50 text-sky-700 ring-sky-100 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-500/20',
            ],
            [
                'no' => '3',
                'judul' => 'Absen Selesai + Laporan',
                'desc' => 'Baru bisa dilakukan setelah durasi minimum tercapai. Isi materi yang diajarkan dan jumlah santri hadir.',
                'ikon' => 'fa-file-signature',
                'kelas' => 'bg-amber-50 text-amber-700 ring-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20',
            ],
            [
                'no' => '4',
                'judul' => 'Verifikasi Admin Jenjang',
                'desc' => 'Admin memeriksa foto, durasi, materi, dan jumlah santri. Absensi tanpa bukti lengkap tidak dapat disetujui.',
                'ikon' => 'fa-user-shield',
                'kelas' => 'bg-violet-50 text-violet-700 ring-violet-100 dark:bg-violet-500/10 dark:text-violet-300 dark:ring-violet-500/20',
            ],
        ];
    @endphp

    <div class="space-y-6 pb-8">
        {{-- HERO --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-10 bottom-4 text-[150px] leading-none text-white/5">
                <i class="fa-solid fa-clipboard-check"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-clipboard-check"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                Modul Guru
                            </span>
                            <span
                                class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                {{ $hari }}, {{ $tanggal->translatedFormat('d F Y') }}
                            </span>
                            @if (($stats['menunggu'] ?? 0) > 0)
                                <span
                                    class="rounded-full border border-amber-300/20 bg-amber-300/10 px-3 py-1 text-[10px] font-black text-amber-100">
                                    <i class="fa-solid fa-hourglass-half mr-1"></i> Menunggu verifikasi: {{ $stats['menunggu'] }}
                                </span>
                            @endif
                            @if (($stats['ditolak'] ?? 0) > 0)
                                <span
                                    class="rounded-full border border-rose-300/20 bg-rose-300/10 px-3 py-1 text-[10px] font-black text-rose-100">
                                    <i class="fa-solid fa-circle-exclamation mr-1"></i> Perlu diperbaiki: {{ $stats['ditolak'] }}
                                </span>
                            @endif
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Absensi Mengajar</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Absensi berbasis bukti: absen masuk dengan foto bukti, mengajar dengan durasi minimum, lalu
                            absen selesai dengan laporan materi dan jumlah santri hadir. Admin jenjang memverifikasi
                            sebelum absensi disetujui.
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

        {{-- STATISTIK --}}
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Total Absensi</p>
                <p class="mt-2 text-2xl font-black tracking-tight text-slate-900 dark:text-white">{{ $stats['total'] }}</p>
            </div>
            <div class="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm dark:border-emerald-500/10 dark:bg-slate-900">
                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Hadir</p>
                <p class="mt-2 text-2xl font-black tracking-tight text-emerald-700 dark:text-emerald-300">{{ $stats['hadir'] }}</p>
            </div>
            <div class="rounded-2xl border border-amber-100 bg-white p-4 shadow-sm dark:border-amber-500/10 dark:bg-slate-900">
                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Terlambat</p>
                <p class="mt-2 text-2xl font-black tracking-tight text-amber-700 dark:text-amber-300">{{ $stats['terlambat'] }}</p>
            </div>
            <div class="rounded-2xl border border-sky-100 bg-white p-4 shadow-sm dark:border-sky-500/10 dark:bg-slate-900">
                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Izin / Sakit</p>
                <p class="mt-2 text-2xl font-black tracking-tight text-sky-700 dark:text-sky-300">{{ $stats['izin_sakit'] }}</p>
            </div>
            <div class="rounded-2xl border border-violet-100 bg-white p-4 shadow-sm dark:border-violet-500/10 dark:bg-slate-900">
                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Menunggu Verifikasi</p>
                <p class="mt-2 text-2xl font-black tracking-tight text-violet-700 dark:text-violet-300">{{ $stats['menunggu'] }}</p>
            </div>
            <div class="rounded-2xl border border-rose-100 bg-white p-4 shadow-sm dark:border-rose-500/10 dark:bg-slate-900">
                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Ditolak</p>
                <p class="mt-2 text-2xl font-black tracking-tight text-rose-700 dark:text-rose-300">{{ $stats['ditolak'] }}</p>
            </div>
        </div>

        {{-- PANDUAN ALUR --}}
        <section class="{{ $card }}">
            <div class="mb-4 flex items-start gap-3">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-route"></i>
                </span>
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Alur Absensi Mengajar</h2>
                    <p class="mt-0.5 text-[10px] text-slate-400">Empat langkah agar kehadiran guru benar-benar mencerminkan kegiatan mengajar.</p>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($langkahAlur as $langkah)
                    <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                        <div class="flex items-center gap-2.5">
                            <span
                                class="grid h-8 w-8 shrink-0 place-items-center rounded-xl text-[11px] font-black ring-1 {{ $langkah['kelas'] }}">
                                <i class="fa-solid {{ $langkah['ikon'] }}"></i>
                            </span>
                            <p class="text-[11px] font-black text-slate-800 dark:text-slate-100">
                                <span class="text-slate-400">{{ $langkah['no'] }}.</span> {{ $langkah['judul'] }}
                            </p>
                        </div>
                        <p class="mt-2 text-[10.5px] leading-relaxed text-slate-500 dark:text-slate-400">
                            {{ $langkah['desc'] }}
                        </p>
                    </div>
                @endforeach
            </div>

            @unless ($siapBukti)
                <p class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-semibold text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                    <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                    Kolom bukti mengajar belum tersedia di database. Jalankan migrasi terbaru agar foto, materi, dan
                    jumlah santri dapat disimpan. Sementara itu absensi tetap dapat dicatat tanpa bukti.
                </p>
            @endunless
        </section>

        {{-- JADWAL HARI INI --}}
        <section>
            <div class="mb-3 flex items-start gap-3">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-calendar-day"></i>
                </span>
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Jadwal Mengajar Hari Ini</h2>
                    <p class="mt-0.5 text-[10px] text-slate-400">
                        Periode {{ Akademik::tahunAjaranSekarang() }} · Semester {{ Akademik::labelSemester(Akademik::semesterSekarang()) }}
                    </p>
                </div>
            </div>

            @if ($jadwalHariIni->isEmpty())
                <div
                    class="rounded-3xl border border-dashed border-slate-200 bg-white px-6 py-12 text-center dark:border-slate-700 dark:bg-slate-900">
                    <i class="fa-regular fa-calendar-xmark mb-2 block text-2xl text-emerald-200 dark:text-emerald-500/30"></i>
                    <p class="text-xs font-bold text-slate-500 dark:text-slate-400">Tidak ada jadwal mengajar pada hari ini.</p>
                    <p class="mt-1 text-[10px] text-slate-400">Absensi hanya dapat dilakukan pada jadwal yang dijadwalkan hari ini.</p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($jadwalHariIni as $jadwal)
                        @php
                            $absensi = $absensiHariIni->get($jadwal->id);
                            $mapel = $jadwal->mataPelajaran;
                            $warnaStatus = $absensi ? ($statusBadge[$absensi->status] ?? $statusBadge['alpa']) : '';
                            $warnaVerif = $absensi ? ($verifBadge[$absensi->status_verifikasi] ?? $verifBadge['menunggu']) : '';

                            $info = $infoJadwal[$jadwal->id] ?? [];
                            $infoMasuk = $info['masuk'] ?? ['boleh' => true, 'pesan' => null, 'buka' => null, 'tutup' => null];
                            $infoSelesai = $info['selesai'] ?? null;
                            $durasiMinimal = $info['durasi_minimal'] ?? AbsensiMengajarGuru::DURASI_MINIMUM_MENIT;

                            $buktiUrl = $absensi?->buktiUrl();
                            $alasanKurang = $absensi ? $absensi->alasanBelumLengkap() : [];
                            $bisaSelesai = $absensi
                                && in_array($absensi->status, ['hadir', 'terlambat'], true)
                                && ! $absensi->jam_selesai;
                            $bisaPerbaiki = $absensi
                                && in_array($absensi->status, ['hadir', 'terlambat'], true)
                                && $absensi->status_verifikasi === 'ditolak';
                        @endphp

                        <article class="{{ $card }}"
                            x-data="{
                                panel: null,
                                preview: null,
                                pilihFoto(e) {
                                    const f = e.target.files && e.target.files[0];
                                    if (!f) { this.preview = null; return; }
                                    this.preview = URL.createObjectURL(f);
                                }
                            }">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span
                                            class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            <i class="fa-regular fa-clock mr-1"></i>{{ $jadwal->labelWaktu() }}
                                        </span>
                                        @if ($absensi)
                                            <span class="rounded-lg border px-2.5 py-1 text-[10px] font-black uppercase tracking-wider {{ $warnaStatus }}">
                                                {{ $absensi->labelStatus() }}
                                            </span>
                                            <span class="rounded-lg border px-2.5 py-1 text-[10px] font-black uppercase tracking-wider {{ $warnaVerif }}">
                                                Verifikasi: {{ $absensi->labelVerifikasi() }}
                                            </span>
                                        @else
                                            <span
                                                class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                                                Belum diabsen
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mt-3 flex items-start gap-3">
                                        <span
                                            class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                            <i class="fa-solid fa-book"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <h3 class="text-sm font-black text-slate-900 dark:text-white">
                                                {{ $mapel?->nama ?? 'Mata pelajaran' }}
                                                @if ($mapel?->kode)
                                                    <span class="text-[11px] font-semibold text-slate-400">({{ $mapel->kode }})</span>
                                                @endif
                                            </h3>
                                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                                <i class="fa-solid fa-users mr-1 text-emerald-500"></i>Kelas {{ $jadwal->kelas }}
                                                @if ($jadwal->ruang)
                                                    <span class="mx-1.5 text-slate-300">·</span>
                                                    <i class="fa-solid fa-door-open mr-1 text-emerald-500"></i>{{ $jadwal->ruang }}
                                                @endif
                                            </p>
                                            @if (! $absensi && ($infoMasuk['buka'] ?? null) && ($infoMasuk['tutup'] ?? null))
                                                <p class="mt-1 text-[10px] font-semibold text-slate-400">
                                                    <i class="fa-regular fa-clock mr-1"></i>Jendela absen masuk:
                                                    {{ $infoMasuk['buka']->format('H:i') }}–{{ $infoMasuk['tutup']->format('H:i') }}
                                                    · durasi minimum {{ $durasiMinimal }} menit
                                                </p>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($absensi)
                                        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                            <span><i class="fa-solid fa-right-to-bracket mr-1 text-emerald-500"></i>Masuk: {{ $absensi->jamMasukLabel() }}</span>
                                            <span><i class="fa-solid fa-right-from-bracket mr-1 text-sky-500"></i>Selesai: {{ $absensi->jamSelesaiLabel() }}</span>
                                            @if ($absensi->jam_selesai)
                                                <span><i class="fa-solid fa-stopwatch mr-1 text-violet-500"></i>Durasi: {{ $absensi->labelDurasi() }}</span>
                                            @endif
                                            @if ($absensi->menit_terlambat)
                                                <span class="text-amber-600 dark:text-amber-300">
                                                    <i class="fa-solid fa-clock mr-1"></i>Terlambat {{ $absensi->menit_terlambat }} menit
                                                </span>
                                            @endif
                                        </div>

                                        {{-- BUKTI MENGAJAR --}}
                                        <div class="mt-3 rounded-2xl border border-slate-100 bg-slate-50/60 p-3 dark:border-slate-800 dark:bg-slate-800/40">
                                            <p class="mb-2 text-[10px] font-black uppercase tracking-wider text-slate-400">
                                                <i class="fa-solid fa-camera mr-1"></i>Bukti Mengajar
                                            </p>
                                            <div class="flex items-start gap-3">
                                                @if ($buktiUrl)
                                                    <a href="{{ $buktiUrl }}" target="_blank" rel="noopener"
                                                        class="group relative block h-20 w-20 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
                                                        <img src="{{ $buktiUrl }}" alt="Foto bukti mengajar"
                                                            class="h-full w-full object-cover transition group-hover:scale-105">
                                                        <span class="absolute bottom-1 right-1 rounded bg-black/60 px-1 py-0.5 text-[8px] text-white">
                                                            <i class="fa-solid fa-expand"></i>
                                                        </span>
                                                    </a>
                                                @else
                                                    <span class="grid h-20 w-20 shrink-0 place-items-center rounded-xl border border-dashed border-slate-200 text-slate-300 dark:border-slate-700 dark:text-slate-600">
                                                        <i class="fa-solid fa-image text-lg"></i>
                                                    </span>
                                                @endif

                                                <div class="min-w-0 space-y-1 text-[10.5px] font-semibold leading-relaxed text-slate-500 dark:text-slate-400">
                                                    @if ($siapBukti && ! $buktiUrl)
                                                        <p class="text-rose-600 dark:text-rose-300">Foto bukti belum diunggah.</p>
                                                    @endif
                                                    @if (filled($absensi->materi))
                                                        <p><b class="text-slate-700 dark:text-slate-200">Materi:</b> {{ $absensi->materi }}</p>
                                                    @elseif ($absensi->jam_selesai && in_array($absensi->status, ['hadir', 'terlambat'], true))
                                                        <p class="text-amber-600 dark:text-amber-300">Materi belum diisi.</p>
                                                    @endif
                                                    @if ($absensi->jumlah_santri_hadir !== null)
                                                        <p><b class="text-slate-700 dark:text-slate-200">Santri hadir:</b> {{ $absensi->jumlah_santri_hadir }} orang</p>
                                                    @endif

                                                    @if ($absensi->jam_selesai && in_array($absensi->status, ['hadir', 'terlambat'], true))
                                                        @if ($alasanKurang === [])
                                                            <p class="text-emerald-600 dark:text-emerald-300">
                                                                <i class="fa-solid fa-circle-check mr-1"></i>Bukti lengkap
                                                            </p>
                                                        @else
                                                            <div class="rounded-xl border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                                                                <p class="font-black">Bukti belum lengkap:</p>
                                                                <ul class="mt-0.5 list-disc pl-4">
                                                                    @foreach ($alasanKurang as $alasan)
                                                                        <li>{{ $alasan }}</li>
                                                                    @endforeach
                                                                </ul>
                                                            </div>
                                                        @endif
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        @if (filled($absensi->catatan))
                                            <p class="mt-3 rounded-2xl bg-slate-50 px-3.5 py-2.5 text-[11px] leading-relaxed text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">
                                                <b>Catatan Anda:</b> {{ $absensi->catatan }}
                                            </p>
                                        @endif

                                        @if (filled($absensi->catatan_verifikasi))
                                            <p class="mt-3 rounded-2xl border px-3.5 py-2.5 text-[11px] leading-relaxed {{ $absensi->status_verifikasi === 'ditolak' ? 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300' : 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300' }}">
                                                <b>Catatan verifikasi:</b> {{ $absensi->catatan_verifikasi }}
                                            </p>
                                        @endif

                                        @if ($absensi->verifikator)
                                            <p class="mt-2 text-[10px] text-slate-400">
                                                Diproses oleh {{ $absensi->verifikator->name }}{{ $absensi->diverifikasi_pada ? ' · '.$absensi->diverifikasi_pada->translatedFormat('d M Y H:i') : '' }}
                                            </p>
                                        @endif
                                    @endif
                                </div>

                                {{-- AKSI --}}
                                <div class="flex shrink-0 flex-col gap-2 sm:flex-row lg:w-52 lg:flex-col lg:border-l lg:border-slate-100 lg:pl-4 dark:lg:border-slate-800">
                                    @if ($absensi)
                                        @if ($bisaSelesai)
                                            @if ($infoSelesai && $infoSelesai['boleh'])
                                                <button type="button" @click="panel = panel === 'selesai' ? null : 'selesai'"
                                                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-sky-700">
                                                    <i class="fa-solid fa-right-from-bracket"></i> Absen Selesai
                                                </button>
                                            @else
                                                <span
                                                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-amber-50 px-3.5 py-2.5 text-center text-[11px] font-black text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                                    <i class="fa-solid fa-hourglass-half"></i> Durasi minimum {{ $durasiMinimal }} menit
                                                </span>
                                            @endif
                                            @if ($bisaPerbaiki)
                                                <button type="button" @click="panel = panel === 'perbaiki' ? null : 'perbaiki'"
                                                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-rose-50 px-3.5 py-2.5 text-[11px] font-black text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20">
                                                    <i class="fa-solid fa-pen-to-square"></i> Perbaiki Bukti
                                                </button>
                                            @endif
                                        @elseif (in_array($absensi->status, ['hadir', 'terlambat'], true) && $absensi->jam_selesai)
                                            @if ($absensi->status_verifikasi === 'ditolak')
                                                <button type="button" @click="panel = panel === 'perbaiki' ? null : 'perbaiki'"
                                                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-rose-600 px-3.5 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-rose-700">
                                                    <i class="fa-solid fa-pen-to-square"></i> Perbaiki Bukti
                                                </button>
                                            @elseif ($absensi->status_verifikasi === 'disetujui')
                                                <span
                                                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-50 px-3.5 py-2.5 text-center text-[11px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                                    <i class="fa-solid fa-circle-check"></i> Disetujui Admin
                                                </span>
                                            @else
                                                <span
                                                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-amber-50 px-3.5 py-2.5 text-center text-[11px] font-black text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                                    <i class="fa-solid fa-hourglass-half"></i> Menunggu Verifikasi
                                                </span>
                                            @endif
                                        @else
                                            <span
                                                class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-3.5 py-2.5 text-center text-[11px] font-black text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                                <i class="fa-solid fa-file-lines"></i> Sudah tercatat
                                            </span>
                                        @endif
                                    @else
                                        @if ($infoMasuk['boleh'])
                                            <button type="button" @click="panel = panel === 'masuk' ? null : 'masuk'"
                                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3.5 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                                                <i class="fa-solid fa-right-to-bracket"></i> Absen Masuk
                                            </button>
                                        @else
                                            <span
                                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-3.5 py-2.5 text-center text-[11px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-400"
                                                title="{{ $infoMasuk['pesan'] }}">
                                                <i class="fa-solid fa-lock"></i> Absen Masuk
                                            </span>
                                        @endif
                                        <button type="button" @click="panel = panel === 'izin' ? null : 'izin'"
                                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-amber-50 px-3.5 py-2.5 text-[11px] font-black text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20">
                                            <i class="fa-solid fa-file-lines"></i> Izin / Sakit
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if (! $absensi)
                                @if (! $infoMasuk['boleh'])
                                    <p class="mt-4 flex items-start gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-bold text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                                        <i class="fa-solid fa-lock mt-0.5"></i>
                                        <span>{{ $infoMasuk['pesan'] }} Bila berhalangan, gunakan menu Izin / Sakit.</span>
                                    </p>
                                @endif

                                @if ($infoMasuk['boleh'])
                                    <form x-show="panel === 'masuk'" x-cloak x-transition method="POST"
                                        action="{{ route('guru.absensi.masuk', $jadwal) }}"
                                        enctype="multipart/form-data"
                                        class="mt-4 space-y-3 rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                                        @csrf

                                        @if ($siapBukti)
                                            <div>
                                                <label for="bukti-masuk-{{ $jadwal->id }}" class="{{ $labelCls }}">
                                                    Foto Bukti Mengajar <span class="text-rose-500">*</span>
                                                </label>
                                                <input id="bukti-masuk-{{ $jadwal->id }}" type="file" name="bukti_foto"
                                                    accept="image/*" required @change="pilihFoto($event)"
                                                    class="block w-full cursor-pointer rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-semibold text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-700 file:px-3 file:py-1.5 file:text-[10px] file:font-black file:text-white hover:file:bg-emerald-800 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                                <p class="mt-1 text-[10px] text-slate-400">
                                                    Ambil foto langsung dari kamera atau pilih dari galeri: suasana kelas /
                                                    selfie bersama santri. Format JPG, PNG, WEBP, maks
                                                    {{ number_format(AbsensiMengajarGuru::FOTO_MAKS_KB / 1024, 0) }} MB.
                                                </p>
                                                <div x-show="preview" x-cloak class="mt-2">
                                                    <img :src="preview" alt="Pratinjau foto bukti"
                                                        class="h-28 w-44 rounded-xl border border-emerald-200 object-cover shadow-sm dark:border-emerald-500/20">
                                                </div>
                                            </div>
                                        @endif

                                        <div>
                                            <label for="catatan-masuk-{{ $jadwal->id }}" class="{{ $labelCls }}">
                                                Catatan Kehadiran <span class="font-normal text-slate-400">(opsional)</span>
                                            </label>
                                            <input id="catatan-masuk-{{ $jadwal->id }}" type="text" name="catatan" maxlength="500"
                                                placeholder="Contoh: mengajar sesuai jadwal" class="{{ $inputCls }}">
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2">
                                            <button type="submit"
                                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                                                <i class="fa-solid fa-check"></i> Simpan Absen Masuk
                                            </button>
                                            <button type="button" @click="panel = null"
                                                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                                Batal
                                            </button>
                                        </div>
                                    </form>
                                @endif

                                <form x-show="panel === 'izin'" x-cloak x-transition method="POST"
                                    action="{{ route('guru.absensi.izin', $jadwal) }}"
                                    class="mt-4 space-y-3 rounded-2xl border border-amber-200 bg-amber-50/60 p-4 dark:border-amber-500/20 dark:bg-amber-500/10">
                                    @csrf
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        <div>
                                            <label for="status-izin-{{ $jadwal->id }}" class="{{ $labelCls }}">Keterangan <span class="text-rose-500">*</span></label>
                                            <select id="status-izin-{{ $jadwal->id }}" name="status" required class="{{ $inputCls }}">
                                                <option value="">Pilih status</option>
                                                <option value="izin">Izin</option>
                                                <option value="sakit">Sakit</option>
                                            </select>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label for="catatan-izin-{{ $jadwal->id }}" class="{{ $labelCls }}">Alasan <span class="text-rose-500">*</span></label>
                                            <textarea id="catatan-izin-{{ $jadwal->id }}" name="catatan" rows="2" required maxlength="500"
                                                placeholder="Tuliskan alasan izin atau sakit..."
                                                class="{{ $inputCls }}"></textarea>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="submit"
                                            class="inline-flex items-center gap-1.5 rounded-xl bg-amber-600 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-amber-700">
                                            <i class="fa-solid fa-paper-plane"></i> Simpan Keterangan
                                        </button>
                                        <button type="button" @click="panel = null"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                            Batal
                                        </button>
                                    </div>
                                </form>
                            @endif

                            @if ($absensi && $bisaSelesai)
                                @if ($infoSelesai && ! $infoSelesai['boleh'])
                                    <p class="mt-4 flex items-start gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-bold text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                                        <i class="fa-solid fa-hourglass-half mt-0.5"></i>
                                        <span>
                                            {{ $infoSelesai['pesan'] }}
                                            <span class="mt-1 block font-semibold text-amber-700/90 dark:text-amber-200/80">
                                                Sudah mengajar {{ $infoSelesai['tercapai'] }} menit dari minimum
                                                {{ $infoSelesai['minimal'] }} menit.
                                            </span>
                                        </span>
                                    </p>
                                @else
                                    <p class="mt-4 flex items-start gap-2 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-[11px] font-bold text-sky-800 dark:border-sky-500/20 dark:bg-sky-500/10 dark:text-sky-300">
                                        <i class="fa-solid fa-circle-info mt-0.5"></i>
                                        <span>
                                            Durasi mengajar sudah memenuhi batas minimum
                                            ({{ $infoSelesai['minimal'] ?? $durasiMinimal }} menit). Klik
                                            <b>Absen Selesai</b> untuk mengisi laporan materi dan jumlah santri hadir.
                                        </span>
                                    </p>
                                @endif

                                <form x-show="panel === 'selesai'" x-cloak x-transition method="POST"
                                    action="{{ route('guru.absensi.selesai', $jadwal) }}"
                                    enctype="multipart/form-data"
                                    class="mt-4 space-y-3 rounded-2xl border border-sky-200 bg-sky-50/60 p-4 dark:border-sky-500/20 dark:bg-sky-500/10">
                                    @csrf
                                    <p class="text-[11px] font-black text-sky-800 dark:text-sky-200">
                                        <i class="fa-solid fa-file-signature mr-1"></i>Laporan Selesai Mengajar
                                    </p>

                                    @if ($siapBukti)
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                            <div class="sm:col-span-2">
                                                <label for="materi-{{ $jadwal->id }}" class="{{ $labelCls }}">
                                                    Materi yang Diajarkan <span class="text-rose-500">*</span>
                                                </label>
                                                <textarea id="materi-{{ $jadwal->id }}" name="materi" rows="2" required maxlength="1000"
                                                    placeholder="Contoh: Bab 3 — Thaharah, praktik wudhu dan tanya jawab"
                                                    class="{{ $inputCls }}">{{ old('materi') }}</textarea>
                                            </div>
                                            <div>
                                                <label for="jumlah-hadir-{{ $jadwal->id }}" class="{{ $labelCls }}">
                                                    Jumlah Santri Hadir <span class="text-rose-500">*</span>
                                                </label>
                                                <input id="jumlah-hadir-{{ $jadwal->id }}" type="number" name="jumlah_santri_hadir"
                                                    min="0" max="200" required value="{{ old('jumlah_santri_hadir') }}"
                                                    placeholder="Contoh: 24" class="{{ $inputCls }}">
                                            </div>
                                        </div>
                                    @endif

                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="submit"
                                            class="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-sky-700">
                                            <i class="fa-solid fa-check"></i> Simpan Absen Selesai
                                        </button>
                                        <button type="button" @click="panel = null"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                            Batal
                                        </button>
                                    </div>
                                </form>
                            @endif

                            @if ($absensi && $bisaPerbaiki)
                                <form x-show="panel === 'perbaiki'" x-cloak x-transition method="POST"
                                    action="{{ route('guru.absensi.perbarui', $jadwal) }}"
                                    enctype="multipart/form-data"
                                    class="mt-4 space-y-3 rounded-2xl border border-rose-200 bg-rose-50/60 p-4 dark:border-rose-500/20 dark:bg-rose-500/10">
                                    @csrf
                                    <p class="text-[11px] font-black text-rose-800 dark:text-rose-200">
                                        <i class="fa-solid fa-pen-to-square mr-1"></i>Perbaiki Bukti & Ajukan Ulang
                                    </p>
                                    @if (filled($absensi->catatan_verifikasi))
                                        <p class="rounded-xl border border-rose-200 bg-white/70 px-3 py-2 text-[11px] leading-relaxed text-rose-700 dark:border-rose-500/20 dark:bg-slate-900/60 dark:text-rose-300">
                                            <b>Catatan admin:</b> {{ $absensi->catatan_verifikasi }}
                                        </p>
                                    @endif

                                    @if ($siapBukti)
                                        <div>
                                            <label for="bukti-perbaiki-{{ $jadwal->id }}" class="{{ $labelCls }}">
                                                Ganti Foto Bukti
                                                @if (! $buktiUrl)
                                                    <span class="text-rose-500">*</span>
                                                @else
                                                    <span class="font-normal text-slate-400">(opsional)</span>
                                                @endif
                                            </label>
                                            <input id="bukti-perbaiki-{{ $jadwal->id }}" type="file" name="bukti_foto"
                                                accept="image/*" @if (! $buktiUrl) required @endif @change="pilihFoto($event)"
                                                class="block w-full cursor-pointer rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-semibold text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-rose-600 file:px-3 file:py-1.5 file:text-[10px] file:font-black file:text-white hover:file:bg-rose-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                            <div x-show="preview" x-cloak class="mt-2">
                                                <img :src="preview" alt="Pratinjau foto bukti"
                                                    class="h-28 w-44 rounded-xl border border-rose-200 object-cover shadow-sm dark:border-rose-500/20">
                                            </div>
                                        </div>

                                        @if (filled($absensi->jam_selesai))
                                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                                <div class="sm:col-span-2">
                                                    <label for="materi-perbaiki-{{ $jadwal->id }}" class="{{ $labelCls }}">
                                                        Materi yang Diajarkan <span class="text-rose-500">*</span>
                                                    </label>
                                                    <textarea id="materi-perbaiki-{{ $jadwal->id }}" name="materi" rows="2" required maxlength="1000"
                                                        class="{{ $inputCls }}">{{ old('materi', $absensi->materi) }}</textarea>
                                                </div>
                                                <div>
                                                    <label for="jumlah-perbaiki-{{ $jadwal->id }}" class="{{ $labelCls }}">
                                                        Jumlah Santri Hadir <span class="text-rose-500">*</span>
                                                    </label>
                                                    <input id="jumlah-perbaiki-{{ $jadwal->id }}" type="number" name="jumlah_santri_hadir"
                                                        min="0" max="200" required
                                                        value="{{ old('jumlah_santri_hadir', $absensi->jumlah_santri_hadir) }}"
                                                        class="{{ $inputCls }}">
                                                </div>
                                            </div>
                                        @endif
                                    @endif

                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="submit"
                                            class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-rose-700">
                                            <i class="fa-solid fa-paper-plane"></i> Kirim Perbaikan
                                        </button>
                                        <button type="button" @click="panel = null"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                            Batal
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- RIWAYAT --}}
        <section class="{{ $card }}">
            <div class="mb-4 flex items-start gap-3">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </span>
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Riwayat Absensi Mengajar</h2>
                    <p class="mt-0.5 text-[10px] text-slate-400">Seluruh absensi yang pernah Anda catat beserta bukti dan status verifikasinya.</p>
                </div>
            </div>

            @if ($riwayat->isEmpty())
                <p class="rounded-2xl border border-dashed border-slate-200 px-4 py-10 text-center text-xs text-slate-400 dark:border-slate-700">
                    Belum ada riwayat absensi.
                </p>
            @else
                <div class="space-y-3">
                    @foreach ($riwayat as $item)
                        @php
                            $jadwal = $item->jadwalPelajaran;
                            $mapel = $jadwal?->mataPelajaran;
                            $warnaStatus = $statusBadge[$item->status] ?? $statusBadge['alpa'];
                            $warnaVerif = $verifBadge[$item->status_verifikasi] ?? $verifBadge['menunggu'];
                            $buktiUrl = $item->buktiUrl();
                            $alasanKurang = $item->alasanBelumLengkap();
                            $perluBukti = in_array($item->status, ['hadir', 'terlambat'], true);
                        @endphp
                        <div class="flex flex-col gap-3 rounded-2xl border border-slate-100 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-800/40 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-lg border px-2.5 py-1 text-[10px] font-black uppercase tracking-wider {{ $warnaStatus }}">
                                        {{ $item->labelStatus() }}
                                    </span>
                                    <span class="rounded-lg border px-2.5 py-1 text-[10px] font-black uppercase tracking-wider {{ $warnaVerif }}">
                                        {{ $item->labelVerifikasi() }}
                                    </span>
                                    <span class="text-[10px] font-bold text-slate-400">
                                        <i class="fa-regular fa-calendar mr-1"></i>{{ $item->tanggal?->translatedFormat('d M Y') }}
                                    </span>
                                </div>
                                <p class="mt-2 text-xs font-black text-slate-900 dark:text-white">
                                    {{ $mapel?->nama ?? 'Mata pelajaran' }}
                                    <span class="font-semibold text-slate-400">· Kelas {{ $jadwal?->kelas ?? '-' }}</span>
                                </p>
                                <p class="mt-1 text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                                    <i class="fa-regular fa-clock mr-1 text-emerald-500"></i>{{ $jadwal?->hari ?? '-' }} · {{ $jadwal?->labelWaktu() ?? '-' }}
                                    <span class="mx-1 text-slate-300">·</span>
                                    Masuk {{ $item->jamMasukLabel() }} · Selesai {{ $item->jamSelesaiLabel() }}
                                    @if ($item->durasi_menit !== null)
                                        <span class="mx-1 text-slate-300">·</span>Durasi {{ $item->labelDurasi() }}
                                    @endif
                                    @if ($item->menit_terlambat)
                                        <span class="ml-1 text-amber-600 dark:text-amber-300">(terlambat {{ $item->menit_terlambat }} menit)</span>
                                    @endif
                                </p>

                                @if ($perluBukti && ($buktiUrl || filled($item->materi) || $item->jumlah_santri_hadir !== null))
                                    <div class="mt-2.5 flex items-start gap-3">
                                        @if ($buktiUrl)
                                            <a href="{{ $buktiUrl }}" target="_blank" rel="noopener"
                                                class="block h-14 w-14 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
                                                <img src="{{ $buktiUrl }}" alt="Foto bukti mengajar" class="h-full w-full object-cover">
                                            </a>
                                        @endif
                                        <div class="min-w-0 space-y-0.5 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                                            @if (filled($item->materi))
                                                <p><b>Materi:</b> {{ $item->materi }}</p>
                                            @endif
                                            @if ($item->jumlah_santri_hadir !== null)
                                                <p><b>Santri hadir:</b> {{ $item->jumlah_santri_hadir }} orang</p>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                @if (filled($item->catatan))
                                    <p class="mt-2 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                                        <b>Catatan:</b> {{ $item->catatan }}
                                    </p>
                                @endif
                                @if (filled($item->catatan_verifikasi))
                                    <p class="mt-1 text-[10px] leading-relaxed {{ $item->status_verifikasi === 'ditolak' ? 'text-rose-600 dark:text-rose-300' : 'text-emerald-700 dark:text-emerald-300' }}">
                                        <b>Verifikasi:</b> {{ $item->catatan_verifikasi }}
                                    </p>
                                @endif
                                @if ($perluBukti && $item->status_verifikasi === 'menunggu' && $alasanKurang !== [])
                                    <p class="mt-1 text-[10px] leading-relaxed text-amber-600 dark:text-amber-300">
                                        <b>Perlu dilengkapi:</b> {{ implode(' ', $alasanKurang) }}
                                    </p>
                                @endif
                            </div>
                            @if ($item->verifikator)
                                <p class="shrink-0 text-[10px] text-slate-400 sm:text-right">
                                    {{ $item->verifikator->name }}<br>
                                    {{ $item->diverifikasi_pada?->translatedFormat('d M Y H:i') }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">{{ $riwayat->links() }}</div>
            @endif
        </section>
    </div>
@endsection
