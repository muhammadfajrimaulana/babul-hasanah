@extends('layouts.portal')

@use('App\Support\Akademik')
@use('App\Support\TugasHarian')
@use('App\Support\Jenjang')

@section('content')
    @php
        $card = 'rounded-[2rem] border border-slate-200/80 bg-white p-4 shadow-sm sm:p-6';
        $label = 'text-[10px] font-black uppercase tracking-wider text-slate-400';
        $totalNilaiTerbit = collect($infoNilai)->sum(fn ($baris) => (int) ($baris->jumlah ?? 0));
        $totalAnak = $daftarAnak->count();
        $inisialWali = collect(preg_split('/\s+/', trim((string) Auth::user()->name)))
            ->filter()
            ->take(2)
            ->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))
            ->implode('');
    @endphp

    <div class="space-y-5 sm:space-y-6">

        <!-- BANNER SELAMAT DATANG -->
        <section
            class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-emerald-950 via-emerald-800 to-teal-900 p-5 text-white shadow-xl shadow-emerald-900/20 sm:p-7">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-300/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-4 bottom-0 text-[120px] leading-none text-white/5">
                <i class="fa-solid fa-house-user"></i>
            </div>

            <div class="relative space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3.5">
                        <span
                            class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg font-black text-white ring-1 ring-white/25">
                            {{ $inisialWali ?: 'W' }}
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/30 bg-emerald-500/15 px-2.5 py-1 text-[9px] font-black uppercase tracking-wider text-emerald-200">
                                    <i class="fa-solid fa-shield-heart"></i> Pemantauan Santri
                                </span>
                                <span class="text-[10px] font-semibold text-emerald-100/70">
                                    {{ now()->translatedFormat('d M Y') }}
                                </span>
                            </div>
                            <h2 class="mt-1.5 truncate text-xl font-black leading-tight sm:text-3xl">
                                Selamat Datang, {{ Auth::user()->name }}
                            </h2>
                        </div>
                    </div>
                </div>

                <p class="max-w-2xl text-[11px] leading-relaxed text-emerald-50/85 sm:text-sm">
                    Pantau perkembangan akademik, catatan guru, rekap kehadiran, dan informasi pendidikan putra/putri
                    Anda langsung dari rumah.
                </p>

                <div class="grid grid-cols-3 gap-2.5">
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-3">
                        <p class="text-[9px] font-black uppercase tracking-wider text-emerald-200/70">Anak</p>
                        <p class="mt-1 text-xl font-black sm:text-2xl">{{ $totalAnak }}</p>
                        <p class="text-[9px] font-semibold text-emerald-100/60">Terhubung</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-3">
                        <p class="text-[9px] font-black uppercase tracking-wider text-emerald-200/70">Nilai</p>
                        <p class="mt-1 text-xl font-black sm:text-2xl">{{ $totalNilaiTerbit }}</p>
                        <p class="text-[9px] font-semibold text-emerald-100/60">Sudah terbit</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-3">
                        <p class="text-[9px] font-black uppercase tracking-wider text-emerald-200/70">Catatan</p>
                        <p class="mt-1 text-xl font-black sm:text-2xl">{{ $jumlahCatatanBaru ?? 0 }}</p>
                        <p class="text-[9px] font-semibold text-emerald-100/60">Belum dibaca</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-0.5">
                    <a href="{{ route('portal.nilai') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-400 px-4 py-2.5 text-[11px] font-black text-emerald-950 shadow-sm transition hover:bg-emerald-300 active:scale-[.98]">
                        <i class="fa-solid fa-book-open"></i> Lihat Nilai
                    </a>
                    <a href="{{ route('portal.prestasi') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/5 px-4 py-2.5 text-[11px] font-black text-white transition hover:bg-white/10 active:scale-[.98]">
                        <i class="fa-solid fa-trophy"></i> Prestasi
                    </a>
                    <a href="{{ route('portal.kegiatan.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/5 px-4 py-2.5 text-[11px] font-black text-white transition hover:bg-white/10 active:scale-[.98]">
                        <i class="fa-solid fa-person-running"></i> Kegiatan
                    </a>
                </div>
            </div>
        </section>

        <!-- NOTIFIKASI -->
        @if ($adaNilaiBaru || $adaPrestasiBaru || ($jumlahCatatanBaru ?? 0) > 0)
            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                @if (! empty($adaNilaiBaru) && $adaNilaiBaru)
                    <a href="{{ route('portal.nilai') }}"
                        class="portal-tap flex items-start gap-3 rounded-3xl border border-emerald-200 bg-gradient-to-br from-emerald-50 to-white p-4 transition hover:-translate-y-0.5 hover:border-emerald-400 hover:shadow-md">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-emerald-600 text-sm text-white shadow-sm">
                            <i class="fa-solid fa-bell"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-black text-emerald-900">Nilai baru diterbitkan</p>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-emerald-700">
                                Pengajar baru saja menerbitkan nilai untuk ananda. Klik untuk melihat rincian dan rapor PDF.
                            </p>
                        </div>
                        <i class="fa-solid fa-chevron-right mt-3 text-[10px] text-emerald-500"></i>
                    </a>
                @endif

                @if (! empty($adaPrestasiBaru) && $adaPrestasiBaru)
                    @php
                        $prestasiPertama = $prestasiTerbaru->first();
                    @endphp
                    <a href="{{ route('portal.prestasi') }}"
                        class="portal-tap flex items-start gap-3 rounded-3xl border border-amber-200 bg-gradient-to-br from-amber-50 to-white p-4 transition hover:-translate-y-0.5 hover:border-amber-400 hover:shadow-md">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-amber-500 text-sm text-white shadow-sm">
                            <i class="fa-solid fa-trophy"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-black text-amber-900">Prestasi baru ananda</p>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-amber-700">
                                @if ($prestasiPertama)
                                    <b>{{ $prestasiPertama->judul }}</b> &mdash; {{ $prestasiPertama->label }}
                                    ({{ $prestasiPertama->nama }}).
                                @else
                                    Ada prestasi baru yang tercatat untuk ananda.
                                @endif
                            </p>
                        </div>
                        <i class="fa-solid fa-chevron-right mt-3 text-[10px] text-amber-500"></i>
                    </a>
                @endif

                @if (($jumlahCatatanBaru ?? 0) > 0)
                    <a href="#daftar-anak"
                        class="portal-tap flex items-start gap-3 rounded-3xl border border-sky-200 bg-gradient-to-br from-sky-50 to-white p-4 transition hover:-translate-y-0.5 hover:border-sky-400 hover:shadow-md">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-sky-600 text-sm text-white shadow-sm">
                            <i class="fa-solid fa-comment-dots"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-black text-sky-900">{{ $jumlahCatatanBaru }} catatan baru dari guru</p>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-sky-700">
                                Guru mengirim catatan perkembangan untuk ananda. Buka detail anak untuk menandai sudah dibaca.
                            </p>
                        </div>
                        <i class="fa-solid fa-chevron-right mt-3 text-[10px] text-sky-500"></i>
                    </a>
                @endif
            </div>
        @endif

        <!-- DAFTAR ANAK -->
        <div id="daftar-anak" class="scroll-mt-24 space-y-5 sm:space-y-6">
            @forelse($daftarAnak as $anak)
                @php
                    $ringkasNilai = $infoNilai->get($anak->id);
                    $tugasAnak = $tugasHarian->get($anak->id) ?? collect();
                    $terbaru = $nilaiTerbaru->get($anak->id) ?? collect();
                    $daftarCatatan = $catatanGuru->get($anak->id) ?? collect();
                    $catatanBelumDibaca = $daftarCatatan->whereNull('dibaca_pada')->count();
                    $tugasSelesai = $tugasAnak->filter(fn ($t) => $t->label === TugasHarian::SELESAI)->count();
                    $tugasBelum = $tugasAnak->count() - $tugasSelesai;
                    $inisialAnak = collect(preg_split('/\s+/', trim((string) $anak->nama_lengkap)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))
                        ->implode('');
                @endphp

                <article id="anak-{{ $anak->id }}"
                    class="scroll-mt-24 overflow-hidden rounded-[2rem] border border-slate-200/80 bg-white shadow-sm">

                    <!-- HEADER ANAK -->
                    <div
                        class="relative overflow-hidden bg-gradient-to-br from-emerald-800 via-emerald-700 to-teal-700 px-4 py-5 text-white sm:px-6">
                        <div class="pointer-events-none absolute -right-10 -top-16 h-44 w-44 rounded-full bg-white/10 blur-2xl"></div>
                        <div class="pointer-events-none absolute -bottom-10 right-20 h-32 w-32 rounded-full bg-emerald-300/10 blur-2xl"></div>
                        <i
                            class="pointer-events-none absolute -bottom-6 right-2 text-[92px] leading-none text-white/5 fa-solid fa-user-graduate"></i>

                        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-center gap-3.5">
                                <span
                                    class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-white/15 text-base font-black text-white ring-1 ring-white/25">
                                    {{ $inisialAnak ?: 'S' }}
                                </span>
                                <div class="min-w-0">
                                    <div class="mb-1 flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="rounded-full border border-white/15 bg-white/15 px-2.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-white">
                                            {{ Jenjang::label($anak->jenjang_pendidikan) ?: ($anak->jenjang_pendidikan ?? 'Jenjang Umum') }}
                                        </span>
                                        <span
                                            class="rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-[9px] font-bold text-emerald-50">
                                            Kelas {{ $anak->kelas ?? '-' }}
                                        </span>
                                        <span
                                            class="rounded-full px-2.5 py-0.5 text-[9px] font-black uppercase tracking-wider {{ $anak->sudah_lulus ? 'bg-indigo-100 text-indigo-700' : ($anak->non_aktif ? 'bg-slate-200 text-slate-700' : 'bg-emerald-300 text-emerald-950') }}">
                                            {{ $anak->labelStatus() }}
                                        </span>
                                    </div>
                                    <h3 class="truncate text-lg font-black leading-tight sm:text-2xl">{{ $anak->nama_lengkap }}</h3>
                                    <p class="mt-0.5 truncate text-[10px] font-semibold text-emerald-100/75 sm:text-[11px]">
                                        NISN / NIAT: {{ $anak->nomor_induk }} · Wali: {{ $anak->nama_wali ?? Auth::user()->name }}
                                    </p>
                                </div>
                            </div>

                            <a href="{{ route('portal.anak.show', $anak) }}"
                                class="portal-tap inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-xl bg-white px-4 py-2.5 text-[11px] font-black text-emerald-800 shadow-sm transition hover:bg-emerald-50 active:scale-[.98] sm:self-auto">
                                <i class="fa-solid {{ $anak->non_aktif ? 'fa-clock-rotate-left' : 'fa-id-card-clip' }}"></i>
                                {{ $anak->non_aktif ? 'Riwayat Anak' : 'Detail Anak' }}
                                <i class="fa-solid fa-chevron-right text-[9px] text-emerald-500"></i>
                            </a>
                        </div>
                    </div>

                    <div class="space-y-5 p-4 sm:p-6">

                        <!-- RINGKASAN CEPAT -->
                        <div class="grid grid-cols-3 gap-2.5">
                            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="{{ $label }}">Nilai</span>
                                    <span class="grid h-7 w-7 place-items-center rounded-lg bg-white text-[10px] text-emerald-600 shadow-sm">
                                        <i class="fa-solid fa-book-open"></i>
                                    </span>
                                </div>
                                <p class="mt-1 text-xl font-black text-emerald-800">{{ $ringkasNilai?->jumlah ?? 0 }}</p>
                                <p class="text-[9px] font-semibold text-emerald-600/80">nilai terbit</p>
                            </div>
                            <div class="rounded-2xl border border-amber-100 bg-amber-50/70 p-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="{{ $label }}">Tugas</span>
                                    <span class="grid h-7 w-7 place-items-center rounded-lg bg-white text-[10px] text-amber-600 shadow-sm">
                                        <i class="fa-solid fa-list-check"></i>
                                    </span>
                                </div>
                                <p class="mt-1 text-xl font-black text-amber-800">{{ $tugasSelesai }}<span class="text-xs font-bold text-amber-500">/{{ $tugasAnak->count() }}</span></p>
                                <p class="text-[9px] font-semibold text-amber-600/80">{{ $tugasBelum }} belum selesai</p>
                            </div>
                            <div class="rounded-2xl border border-sky-100 bg-sky-50/70 p-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="{{ $label }}">Catatan</span>
                                    <span class="grid h-7 w-7 place-items-center rounded-lg bg-white text-[10px] text-sky-600 shadow-sm">
                                        <i class="fa-solid fa-comment-dots"></i>
                                    </span>
                                </div>
                                <p class="mt-1 text-xl font-black text-sky-800">{{ $catatanBelumDibaca }}</p>
                                <p class="text-[9px] font-semibold text-sky-600/80">belum dibaca</p>
                            </div>
                        </div>

                        <!-- INFORMASI SINGKAT -->
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                            <div class="rounded-2xl border border-slate-200/70 bg-slate-50/60 p-4">
                                <div class="flex items-center justify-between">
                                    <span class="{{ $label }}">Status Kehadiran</span>
                                    <span class="grid h-7 w-7 place-items-center rounded-lg bg-emerald-100 text-[10px] text-emerald-700">
                                        <i class="fa-solid fa-circle-dot"></i>
                                    </span>
                                </div>
                                <p class="mt-1.5 text-sm font-black text-slate-900">
                                    {{ $anak->sudah_lulus ? 'Telah Lulus (Alumni)' : ($anak->non_aktif ? $anak->labelStatus() : 'Aktif di Pesantren') }}
                                </p>
                                <p class="mt-0.5 line-clamp-2 text-[10px] text-slate-500">
                                    Alamat: {{ $anak->alamat ?? 'Tidak dicantumkan' }}
                                </p>
                            </div>
                            <div class="rounded-2xl border border-slate-200/70 bg-slate-50/60 p-4">
                                <div class="flex items-center justify-between">
                                    <span class="{{ $label }}">Akademik</span>
                                    <span class="grid h-7 w-7 place-items-center rounded-lg bg-emerald-100 text-[10px] text-emerald-700">
                                        <i class="fa-solid fa-graduation-cap"></i>
                                    </span>
                                </div>
                                <p class="mt-1.5 truncate text-sm font-black text-slate-900">
                                    {{ $anak->jenjang_pendidikan }} - {{ $anak->kelas ?? 'Belum diatur' }}
                                </p>
                                <p class="mt-0.5 text-[10px] text-slate-500">Terdaftar resmi di sistem pesantren</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200/70 bg-slate-50/60 p-4">
                                <div class="flex items-center justify-between">
                                    <span class="{{ $label }}">Wali Santri</span>
                                    <span class="grid h-7 w-7 place-items-center rounded-lg bg-emerald-100 text-[10px] text-emerald-700">
                                        <i class="fa-solid fa-user-shield"></i>
                                    </span>
                                </div>
                                <p class="mt-1.5 truncate text-sm font-black text-slate-900">
                                    {{ $anak->nama_wali ?? Auth::user()->name }}
                                </p>
                                <p class="mt-0.5 text-[10px] text-slate-500">Akun terverifikasi</p>
                            </div>
                        </div>

                        <!-- CATATAN GURU -->
                        <div class="space-y-3">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-start gap-2.5">
                                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-sky-100 text-sky-600">
                                        <i class="fa-solid fa-comment-dots"></i>
                                    </span>
                                    <div>
                                        <h4 class="text-sm font-black text-slate-900">Catatan dari Guru</h4>
                                        <p class="text-[10px] text-slate-500">Catatan perkembangan langsung dari guru ananda.</p>
                                    </div>
                                </div>
                                <a href="{{ route('portal.anak.show', $anak) }}"
                                    class="inline-flex shrink-0 items-center gap-1.5 self-start rounded-xl border border-sky-200 bg-sky-50 px-3 py-2 text-[10px] font-black text-sky-700 transition hover:bg-sky-100 sm:self-auto">
                                    <i class="fa-solid fa-list"></i> Semua Catatan
                                </a>
                            </div>

                            @if ($daftarCatatan->isEmpty())
                                <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-6 text-center text-[11px] text-slate-400">
                                    <i class="fa-regular fa-comment-dots mr-1"></i>
                                    Belum ada catatan dari guru untuk ananda.
                                </div>
                            @else
                                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                    @foreach ($daftarCatatan as $c)
                                        <a href="{{ route('portal.anak.show', $anak) }}"
                                            class="portal-tap relative block overflow-hidden rounded-2xl border p-3.5 pl-4 transition hover:-translate-y-0.5 hover:shadow-md {{ $c->sudahDibaca() ? 'border-slate-200 bg-slate-50/60' : 'border-sky-200 bg-sky-50/60' }}">
                                            <span class="absolute inset-y-0 left-0 w-1 {{ $c->sudahDibaca() ? 'bg-slate-200' : 'bg-sky-500' }}"></span>
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[9px] font-black text-emerald-700">
                                                        {{ $c->labelKategori() }}
                                                    </span>
                                                    @if (! $c->sudahDibaca())
                                                        <span class="rounded-full bg-sky-600 px-2 py-0.5 text-[8px] font-black uppercase tracking-wider text-white">
                                                            Baru
                                                        </span>
                                                    @endif
                                                </div>
                                                <span class="shrink-0 text-[9px] font-semibold text-slate-400">
                                                    {{ $c->tanggal?->translatedFormat('d M Y') }}
                                                </span>
                                            </div>
                                            <p class="mt-1.5 text-[11px] font-black text-slate-800">{{ $c->judul }}</p>
                                            <p class="mt-0.5 line-clamp-2 text-[10px] leading-relaxed text-slate-600">{{ $c->isi }}</p>
                                            <p class="mt-1.5 text-[9px] font-bold text-slate-400">
                                                <i class="fa-solid fa-chalkboard-user mr-1"></i>{{ $c->guru?->nama ?? 'Guru' }}
                                            </p>
                                        </a>
                                    @endforeach
                                </div>
                                @if (($catatanGuru->get($anak->id)?->count() ?? 0) >= 4)
                                    <p class="text-[10px] text-slate-400">
                                        <i class="fa-solid fa-circle-info mr-1"></i>
                                        Menampilkan catatan terbaru. Buka Detail Anak untuk melihat seluruh catatan.
                                    </p>
                                @endif
                            @endif
                        </div>

                        <!-- TUGAS HARIAN -->
                        <div class="space-y-3">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-start gap-2.5">
                                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-amber-100 text-amber-600">
                                        <i class="fa-solid fa-list-check"></i>
                                    </span>
                                    <div>
                                        <h4 class="text-sm font-black text-slate-900">Tugas Harian</h4>
                                        <p class="text-[10px] text-slate-500">Tugas dan lampiran dari Admin Jenjang untuk ananda.</p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-[10px] font-bold text-amber-700">
                                        <i class="fa-solid fa-hourglass-half"></i>
                                        {{ $tugasBelum }} belum
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[10px] font-bold text-emerald-700">
                                        <i class="fa-solid fa-circle-check"></i>
                                        {{ $tugasSelesai }} selesai
                                    </span>
                                    <a href="{{ route('portal.nilai', ['anak' => $anak->id]) }}"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-1.5 text-[10px] font-bold text-white transition hover:bg-slate-800">
                                        <i class="fa-solid fa-list-check"></i> Lihat Semua
                                    </a>
                                </div>
                            </div>

                            @if ($tugasAnak->isEmpty())
                                <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-5 text-center text-[11px] text-slate-400">
                                    <i class="fa-solid fa-list-check mr-1"></i>
                                    Belum ada tugas harian untuk ananda.
                                </div>
                            @else
                                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                    @foreach ($tugasAnak as $tugas)
                                        @php
                                            $selesai = $tugas->label === TugasHarian::SELESAI;
                                        @endphp
                                        <div class="space-y-1.5 rounded-2xl border p-3.5 {{ $selesai ? 'border-emerald-200 bg-emerald-50/50' : 'border-amber-200 bg-amber-50/50' }}">
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="text-[11px] font-black {{ $selesai ? 'text-emerald-800 line-through decoration-emerald-400' : 'text-slate-800' }}">
                                                    {{ $tugas->judul }}
                                                </p>
                                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[9px] font-black {{ $selesai ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                                    {{ TugasHarian::labelStatus($tugas->label) }}
                                                </span>
                                            </div>
                                            <p class="text-[10px] text-slate-400">
                                                Tugas {{ $tugas->created_at?->translatedFormat('d M Y') }}
                                                @if ($selesai && $tugas->updated_at && $tugas->updated_at->ne($tugas->created_at))
                                                    · selesai {{ $tugas->updated_at->translatedFormat('d M Y') }}
                                                @endif
                                            </p>
                                            @if ($tugas->deskripsi)
                                                <p class="text-[10px] leading-relaxed text-slate-600">{{ $tugas->deskripsi }}</p>
                                            @endif
                                            @if ($tugas->punyaBerkas())
                                                <a href="{{ $tugas->urlBerkas() }}" target="_blank" rel="noopener"
                                                    class="mt-1 inline-flex max-w-full items-center gap-1.5 rounded-lg border border-violet-200 bg-white px-2.5 py-1 text-[10px] font-bold text-violet-700 transition hover:bg-violet-50">
                                                    <i class="fa-solid fa-paperclip shrink-0"></i>
                                                    <span class="truncate">{{ $tugas->namaBerkas() }}</span>
                                                    <span class="shrink-0 text-slate-400">({{ $tugas->ukuranBerkasManusia() }})</span>
                                                </a>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <!-- RINGKASAN NILAI TERBARU -->
                        <div class="space-y-3">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-start gap-2.5">
                                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-emerald-100 text-emerald-600">
                                        <i class="fa-solid fa-book-open"></i>
                                    </span>
                                    <div>
                                        <h4 class="text-sm font-black text-slate-900">Nilai Terbaru</h4>
                                        <p class="text-[10px] text-slate-500">Nilai yang sudah diterbitkan pengajar.</p>
                                    </div>
                                </div>
                                <a href="{{ route('portal.nilai', ['anak' => $anak->id]) }}"
                                    class="inline-flex shrink-0 items-center gap-1.5 self-start rounded-xl bg-emerald-700 px-3.5 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800 sm:self-auto">
                                    <i class="fa-solid fa-book-open"></i> Semua Nilai
                                </a>
                            </div>

                            @if ($terbaru->isEmpty())
                                <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-5 text-center text-[11px] text-slate-400">
                                    <i class="fa-solid fa-clock mr-1"></i>
                                    Belum ada nilai yang diterbitkan untuk ananda.
                                </div>
                            @else
                                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                    @foreach ($terbaru as $n)
                                        <div class="relative overflow-hidden rounded-2xl border border-emerald-100 bg-gradient-to-br from-white to-emerald-50/70 p-3.5">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="truncate text-[9px] font-black uppercase tracking-wider text-slate-400">
                                                    {{ Akademik::labelKategori($n->kategori) }}
                                                </span>
                                                <span class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-[9px] font-black text-emerald-700">
                                                    {{ Akademik::predikat($n->nilai) }}
                                                </span>
                                            </div>
                                            <p class="mt-1 truncate text-[10px] font-bold text-slate-700">
                                                {{ $n->mataPelajaran?->nama ?? '-' }}
                                            </p>
                                            <p class="mt-0.5 text-2xl font-black text-emerald-700">
                                                {{ Akademik::formatNilai($n->nilai) }}
                                            </p>
                                            <p class="text-[9px] text-slate-400">
                                                {{ $n->tahun_ajaran }} · {{ Akademik::labelSemester($n->semester) }}
                                            </p>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                    </div>
                </article>
            @empty
                <div class="relative overflow-hidden rounded-[2rem] border border-amber-200 bg-gradient-to-br from-amber-50 to-white p-6 text-center sm:p-8">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-100 text-lg text-amber-600">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <h3 class="mt-3 text-base font-black text-amber-900 sm:text-lg">Belum Ada Data Anak Terhubung</h3>
                    <p class="mx-auto mt-1 max-w-md text-[11px] leading-relaxed text-amber-700 sm:text-xs">
                        Akun Anda belum dikaitkan dengan data santri manapun. Silakan informasikan Nomor Induk atau
                        Nama Santri Anda ke pihak Admin Pesantren.
                    </p>
                </div>
            @endforelse
        </div>

    </div>
@endsection
