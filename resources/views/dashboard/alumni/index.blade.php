@extends('layouts.admin')

@use('App\Support\Akses')
@use('App\Support\Jenjang')

@section('title', 'Data Alumni - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $bisaUbah = auth()->user()->bisa('alumni.ubah');
        $v = fn ($value) => filled($value) ? $value : '-';
        $cari = trim((string) request('q', ''));
        $angkatan = trim((string) request('angkatan', ''));
        $filterJenjang = trim((string) request('jenjang', ''));
        $kegiatan = trim((string) request('kegiatan', ''));
        $filterAktif = $cari !== '' || $angkatan !== '' || $filterJenjang !== '' || $kegiatan !== '';
        $bisaFilterJenjang = count($daftarJenjang) > 1 && ! Akses::dibatasiJenjang(auth()->user());
        $labelJenjang = ! $bisaFilterJenjang
            ? (Akses::dibatasiJenjang(auth()->user()) ? Akses::namaJenjang(auth()->user()) : 'Semua jenjang')
            : ($filterJenjang !== ''
                ? (Jenjang::cari(Jenjang::normalisasi($filterJenjang))['kode'] ?? $filterJenjang)
                : 'Semua jenjang');
        $jumlahKolom = 8;
    @endphp

    <div class="space-y-6 pb-8" x-data="{ detailDibuka: null }">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-user-graduate"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-200">Arsip lulusan</p>
                        <h2 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">Manajemen Data Alumni</h2>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Kelola lulusan beserta kegiatan, kontak, testimoni, dan nilai/transkrip. Santri yang ditandai
                            lulus otomatis tersinkron ke sini dan tampil di halaman publik
                            <a href="{{ route('alumni.index') }}" target="_blank" rel="noopener"
                                class="font-bold text-white underline underline-offset-2">/alumni</a>.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-users"></i> {{ $statistik['total'] }} alumni
                    </span>
                    <a href="{{ route('alumni.index') }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                        <i class="fa-solid fa-up-right-from-square"></i> Lihat Publik
                    </a>
                    @if ($bisaUbah)
                        <a href="{{ route('admin.alumni.create') }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                            <i class="fa-solid fa-plus"></i> Tambah Alumni
                        </a>
                    @else
                        <span
                            class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-[11px] font-bold text-white/90 backdrop-blur">
                            <i class="fa-solid fa-eye"></i> Mode monitoring — hanya baca
                        </span>
                    @endif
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

        @if (! $tautanSiap || ! $nilaiSiap)
            <div
                class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 shadow-sm dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                <p class="font-black"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Sebagian fitur alumni belum aktif.</p>
                <p class="mt-1">Jalankan <b>php artisan migrate</b> agar sinkronisasi santri lulus dan unggah nilai/transkrip alumni dapat digunakan.</p>
            </div>
        @endif

        {{-- SANTRI LULUS BELUM Ditarik --}}
        @if ($tautanSiap && $santriLulus->isNotEmpty())
            <section
                class="rounded-3xl border border-emerald-200/80 bg-gradient-to-r from-emerald-50 via-white to-emerald-50/60 p-5 shadow-sm dark:border-emerald-500/20 dark:from-emerald-500/10 dark:via-slate-900 dark:to-emerald-500/10">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="flex items-start gap-3">
                        <span
                            class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-100 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-300">
                            <i class="fa-solid fa-graduation-cap text-lg"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-black text-emerald-800 dark:text-emerald-300">
                                {{ $santriLulus->count() }} santri sudah lulus tetapi belum masuk Data Alumni
                            </p>
                            <p class="mt-1 text-[11px] leading-relaxed text-emerald-900/70 dark:text-emerald-200/70">
                                Tarik datanya agar otomatis muncul di tabel alumni, lalu lengkapi kegiatan, kontak, dan
                                nilai mereka.
                                @if (Akses::dibatasiJenjang(auth()->user()))
                                    Hanya santri pada jenjang yang Anda tangani yang akan ditarik.
                                @endif
                            </p>
                            <ul class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($santriLulus->take(8) as $s)
                                    <li
                                        class="rounded-lg bg-white/80 px-2.5 py-1 text-[10px] font-bold text-emerald-800 shadow-sm dark:bg-slate-900/50 dark:text-emerald-300">
                                        {{ $s->nama_lengkap }}
                                        <span class="font-normal text-emerald-700/60 dark:text-emerald-300/50">
                                            · {{ $s->jenjang_pendidikan }}{{ $s->tahun_lulus ? ' · '.$s->tahun_lulus : '' }}
                                        </span>
                                    </li>
                                @endforeach
                                @if ($santriLulus->count() > 8)
                                    <li
                                        class="rounded-lg bg-white/80 px-2.5 py-1 text-[10px] font-bold text-emerald-800 shadow-sm dark:bg-slate-900/50 dark:text-emerald-300">
                                        +{{ $santriLulus->count() - 8 }} lainnya
                                    </li>
                                @endif
                            </ul>
                        </div>
                    </div>

                    @if ($bisaUbah)
                        <form action="{{ route('admin.alumni.tarik-santri-lulus') }}" method="POST" class="shrink-0"
                            onsubmit="return confirm('Tarik {{ $santriLulus->count() }} santri lulus ke Data Alumni?');">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                                <i class="fa-solid fa-arrow-down-to-line"></i> Tarik Santri Lulus
                            </button>
                        </form>
                    @endif
                </div>
            </section>
        @elseif ($tautanSiap && $totalLulus === 0)
            <div
                class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-[11px] font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
                <i class="fa-solid fa-circle-info mr-1"></i> Belum ada santri yang ditandai lulus.
                <a href="{{ route('admin.santri.index') }}" class="underline">Tandai kelulusan di halaman Data Santri</a>
                agar otomatis muncul di sini.
            </div>
        @elseif ($tautanSiap && $bisaUbah)
            <div
                class="rounded-2xl border border-emerald-100 bg-emerald-50/60 px-4 py-3 text-[11px] font-bold text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mr-1"></i> Semua santri yang sudah lulus telah terhubung ke Data Alumni.
                <a href="{{ route('admin.santri.index') }}" class="underline">Kelola kelulusan santri</a>.
            </div>
        @endif

        {{-- AKUN BELUM DIBUAT --}}
        @if ($tautanSiap && $tanpaAkun->isNotEmpty())
            <section
                class="rounded-3xl border border-teal-200/80 bg-gradient-to-r from-teal-50 via-white to-teal-50/60 p-5 shadow-sm dark:border-teal-500/20 dark:from-teal-500/10 dark:via-slate-900 dark:to-teal-500/10">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="flex items-start gap-3">
                        <span
                            class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-teal-100 text-teal-600 dark:bg-teal-500/20 dark:text-teal-300">
                            <i class="fa-solid fa-user-lock text-lg"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-black text-teal-800 dark:text-teal-300">
                                {{ $tanpaAkun->count() }} alumni belum punya akun login
                            </p>
                            <p class="mt-1 max-w-2xl text-[11px] leading-relaxed text-teal-900/70 dark:text-teal-200/70">
                                Akun alumni seharusnya dibuat otomatis saat kelulusan. Untuk data lama, centang nama di
                                bawah lalu buat sekaligus. Kredensial dikirim ke email santri bila tersedia, atau ke email
                                alumni yang tersimpan.
                            </p>
                        </div>
                    </div>

                    @if ($bisaUbah)
                        <form action="{{ route('admin.alumni.buat-akun-massal') }}" method="POST" class="w-full shrink-0 lg:w-96"
                            onsubmit="return confirm('Buat akun dan kirim kredensial untuk ' + document.querySelectorAll('.pilih-akun-alumni:checked').length + ' alumni?');">
                            @csrf
                            <div
                                class="max-h-44 overflow-y-auto custom-scrollbar rounded-xl border border-teal-200 bg-white/80 p-2 dark:border-teal-500/20 dark:bg-slate-900/50">
                                @foreach ($tanpaAkun as $a)
                                    <label
                                        class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-[11px] font-bold text-teal-900 hover:bg-teal-100/60 dark:text-teal-200 dark:hover:bg-teal-500/10">
                                        <input type="checkbox" name="ids[]" value="{{ $a->id }}" checked
                                            class="pilih-akun-alumni rounded border-teal-300 text-emerald-600 focus:ring-emerald-500">
                                        <span class="truncate">{{ $a->nama }}</span>
                                        <span class="font-normal text-teal-800/60 dark:text-teal-300/60">
                                            · {{ $a->tahun_lulus }}{{ $a->jenjang ? ' · '.$a->jenjang : '' }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <button type="button"
                                    onclick="document.querySelectorAll('.pilih-akun-alumni').forEach(function (cb) { cb.checked = true; })"
                                    class="rounded-lg border border-teal-300 bg-white/70 px-2.5 py-2 text-[10px] font-bold text-teal-800 transition hover:bg-white dark:border-teal-500/30 dark:bg-slate-900/50 dark:text-teal-300">
                                    Pilih semua
                                </button>
                                <button type="button"
                                    onclick="document.querySelectorAll('.pilih-akun-alumni').forEach(function (cb) { cb.checked = false; })"
                                    class="rounded-lg border border-teal-200 bg-white/70 px-2.5 py-2 text-[10px] font-bold text-teal-700 transition hover:bg-white dark:border-teal-500/20 dark:bg-slate-900/50 dark:text-teal-300">
                                    Kosongkan
                                </button>
                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-[11px] font-black text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                                    <i class="fa-solid fa-user-plus"></i> Buat Akun Massal
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </section>
        @endif

        {{-- RINGKASAN --}}
        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total alumni</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $statistik['total'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Sesuai cakupan akses</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-user-graduate"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Angkatan lulus</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $statistik['angkatan'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Tahun lulus berbeda</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <i class="fa-solid fa-layer-group"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Melanjutkan kuliah</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $statistik['kuliah'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Alumni berkuliah</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-400">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Bekerja &amp; wirausaha</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $statistik['bekerja'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Sudah berpenghasilan</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-lime-50 text-lime-700 dark:bg-lime-500/10 dark:text-lime-400">
                        <i class="fa-solid fa-briefcase"></i>
                    </span>
                </div>
            </div>
        </section>

        {{-- FILTER --}}
        <form method="GET"
            class="rounded-3xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <h3 class="text-sm font-black text-slate-900 dark:text-white">Cari &amp; filter alumni</h3>
                    <p class="text-[10px] text-slate-400">Nama, NIS/NISN, jenjang, instansi, testimoni, email, atau HP.</p>
                </div>
                @if ($filterAktif)
                    <span
                        class="rounded-lg bg-amber-50 px-2.5 py-1 text-[10px] font-black text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                        Filter aktif
                    </span>
                @endif
                <span
                    class="rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    Jenjang: {{ $labelJenjang }}
                </span>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                <div class="sm:col-span-2 lg:col-span-1">
                    <label for="q" class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Kata kunci</label>
                    <div class="relative">
                        <i
                            class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                        <input id="q" type="text" name="q" value="{{ $cari }}"
                            placeholder="Nama, NISN, instansi, email..."
                            class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3 text-xs text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    </div>
                </div>

                <div>
                    <label for="angkatan"
                        class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Angkatan</label>
                    <select id="angkatan" name="angkatan"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <option value="">Semua angkatan</option>
                        @foreach ($daftarAngkatan as $th)
                            <option value="{{ $th }}" @selected($angkatan === (string) $th)>{{ $th }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($bisaFilterJenjang)
                    <div>
                        <label for="jenjang"
                            class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Jenjang</label>
                        <select id="jenjang" name="jenjang"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <option value="">Semua jenjang</option>
                            @foreach ($daftarJenjang as $j)
                                <option value="{{ $j }}" @selected(Jenjang::normalisasi($filterJenjang) === Jenjang::normalisasi($j))>{{ $j }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div
                        class="flex items-center gap-2 rounded-xl border border-emerald-100 bg-emerald-50/70 px-3 py-2 text-[11px] font-bold text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid {{ Akses::dibatasiJenjang(auth()->user()) ? 'fa-lock' : 'fa-layer-group' }}"></i>
                        <span class="truncate">{{ $labelJenjang }}</span>
                    </div>
                @endif

                @if (count($daftarKegiatan) > 0)
                    <div>
                        <label for="kegiatan"
                            class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Kegiatan</label>
                        <select id="kegiatan" name="kegiatan"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <option value="">Semua kegiatan</option>
                            @foreach ($daftarKegiatan as $keg)
                                <option value="{{ $keg }}" @selected($kegiatan === $keg)>{{ $keg }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-1">
                    <button type="submit"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                        <i class="fa-solid fa-magnifying-glass"></i> Cari
                    </button>
                    @if ($filterAktif)
                        <a href="{{ route('admin.alumni.index') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2.5 text-[11px] font-bold text-slate-500 transition hover:text-slate-700 dark:border-slate-700 dark:text-slate-400">
                            <i class="fa-solid fa-rotate-left"></i> Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- DAFTAR ALUMNI --}}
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
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">Daftar alumni</h3>
                        <p class="text-[10px] text-slate-400">Klik nama atau panah untuk melihat detail singkat.</p>
                    </div>
                </div>
                <span
                    class="self-start rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300 sm:self-center">
                    Menampilkan {{ $alumnis->count() }} dari {{ $alumnis->total() }} data
                </span>
            </div>

            {{-- MOBILE: KARTU --}}
            <div class="space-y-3 p-4 sm:hidden">
                @forelse ($alumnis as $a)
                    <div class="rounded-2xl border border-slate-200/70 bg-slate-50/80 p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-800/50">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                @if ($a->foto_url)
                                    <img src="{{ $a->foto_url }}" alt="Foto {{ $a->nama }}"
                                        class="h-10 w-10 shrink-0 rounded-xl border border-slate-100 object-cover dark:border-slate-700">
                                @else
                                    <span
                                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                        {{ mb_strtoupper(mb_substr($a->nama, 0, 1)) }}
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <button type="button"
                                        @click="detailDibuka = detailDibuka === {{ $a->id }} ? null : {{ $a->id }}"
                                        class="block max-w-[190px] truncate text-left text-sm font-black text-slate-900 hover:text-emerald-700 dark:text-white dark:hover:text-emerald-400">
                                        {{ $a->nama }}
                                    </button>
                                    <p class="mt-0.5 text-[10px] text-slate-400">
                                        Lulus {{ $v($a->tahun_lulus) }}
                                        @if ($a->jenjang) · {{ $a->jenjang }} @endif
                                    </p>
                                </div>
                            </div>
                            @include('dashboard.alumni._status', ['alumni' => $a])
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            <span
                                class="rounded-lg bg-white px-2 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-900 dark:text-slate-300">
                                {{ $v($a->kegiatan) }}
                            </span>
                            <span
                                class="rounded-lg bg-white px-2 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-900 dark:text-slate-300">
                                {{ $v($a->instansi) }}
                            </span>
                        </div>

                        <div x-show="detailDibuka === {{ $a->id }}" x-cloak
                            class="mt-3 grid grid-cols-1 gap-2 border-t border-slate-200/70 pt-3 text-[11px] dark:border-slate-700/60">
                            <div><span class="font-bold text-slate-400">No. Induk: </span><span class="text-slate-700 dark:text-slate-300">{{ $tautanSiap && $a->santri ? ($a->santri->nomor_induk ?: '-') : '-' }}</span></div>
                            <div class="grid grid-cols-2 gap-2">
                                <div><span class="font-bold text-slate-400">NISN: </span><span class="font-mono text-slate-700 dark:text-slate-300">{{ $v($a->nisn) }}</span></div>
                                <div><span class="font-bold text-slate-400">Masuk: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($a->tahun_masuk) }}</span></div>
                            </div>
                            <div><span class="font-bold text-slate-400">Jenis kelamin: </span><span class="text-slate-700 dark:text-slate-300">{{ $a->jenis_kelamin === 'L' ? 'Laki-laki' : ($a->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}</span></div>
                            <div><span class="font-bold text-slate-400">No. HP: </span><span class="font-mono text-slate-700 dark:text-slate-300">{{ $v($a->no_hp) }}</span></div>
                            <div class="break-all"><span class="font-bold text-slate-400">Email: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($a->email) }}</span></div>
                            <div><span class="font-bold text-slate-400">Alamat: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($a->alamat) }}</span></div>
                            <div class="text-slate-700 dark:text-slate-300">
                                <span class="font-bold text-slate-400">Testimoni: </span>
                                {{ filled($a->testimoni) ? $a->testimoni : '-' }}
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            <a href="{{ route('admin.alumni.show', $a) }}"
                                class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <i class="fa-solid fa-eye"></i> Detail
                            </a>
                            @if (! $nilaiSiap)
                                <span class="text-[10px] text-slate-400">Nilai belum aktif</span>
                            @elseif ($a->nilai_path)
                                <a href="{{ route('admin.alumni.show', $a) }}" title="{{ $a->nilai_nama }}"
                                    class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">
                                    <i class="fa-solid fa-file-pdf"></i> PDF Nilai
                                </a>
                            @elseif ($bisaUbah)
                                <a href="{{ route('admin.alumni.show', $a) }}#dokumen"
                                    class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1.5 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    <i class="fa-solid fa-cloud-arrow-up"></i> Unggah Nilai
                                </a>
                            @endif

                            @if ($bisaUbah)
                                <a href="{{ route('admin.alumni.edit', $a) }}"
                                    class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1.5 text-[10px] font-bold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300">
                                    <i class="fa-solid fa-pen"></i> Edit
                                </a>
                                @if ($a->user_id)
                                    <form action="{{ route('admin.alumni.reset-password', $a) }}" method="POST"
                                        onsubmit="return confirm('Reset password alumni {{ $a->nama }}? Password baru akan dikirim ke {{ $a->user?->email ?: $a->email }} dan langsung bisa dipakai.');">
                                        @csrf
                                        <button type="submit"
                                            class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-2.5 py-1.5 text-[10px] font-bold text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">
                                            <i class="fa-solid fa-key"></i> Reset
                                        </button>
                                    </form>
                                @endif
                                <form action="{{ route('admin.alumni.destroy', $a) }}" method="POST"
                                    onsubmit="return confirm('Hapus data alumni {{ $a->nama }}? Berkas nilai/transkrip yang tersimpan juga akan dihapus.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                        <i class="fa-solid fa-trash"></i> Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center text-xs italic text-slate-400 dark:text-slate-500">
                        Belum ada data alumni. Tambahkan manual atau tarik santri yang sudah lulus.
                    </div>
                @endforelse
            </div>

            {{-- DESKTOP: TABEL --}}
            <div class="hidden overflow-x-auto custom-scrollbar sm:block">
                <table class="w-full min-w-[1000px] border-collapse text-left text-xs">
                    <thead
                        class="bg-slate-50/90 text-[10px] uppercase tracking-wider text-slate-400 backdrop-blur dark:bg-slate-800/60">
                        <tr class="border-b border-slate-100 dark:border-slate-800">
                            <th class="px-4 py-3 font-extrabold">Alumni</th>
                            <th class="px-4 py-3 font-extrabold">Jenjang &amp; angkatan</th>
                            <th class="px-4 py-3 font-extrabold">Kegiatan &amp; instansi</th>
                            <th class="px-4 py-3 font-extrabold">Kontak</th>
                            <th class="px-4 py-3 text-center font-extrabold">Nilai</th>
                            <th class="px-4 py-3 text-center font-extrabold">Status</th>
                            <th class="px-4 py-3 text-right font-extrabold">Aksi</th>
                            <th class="w-10 px-3 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-slate-800 dark:text-slate-300">
                        @forelse ($alumnis as $a)
                            <tr class="transition hover:bg-emerald-50/40 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        @if ($a->foto_url)
                                            <img src="{{ $a->foto_url }}" alt="Foto {{ $a->nama }}"
                                                class="h-9 w-9 shrink-0 rounded-xl border border-slate-100 object-cover dark:border-slate-700">
                                        @else
                                            <span
                                                class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                                {{ mb_strtoupper(mb_substr($a->nama, 0, 1)) }}
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <button type="button"
                                                @click="detailDibuka = detailDibuka === {{ $a->id }} ? null : {{ $a->id }}"
                                                class="block max-w-[220px] truncate text-left font-black text-slate-900 hover:text-emerald-700 hover:underline dark:text-white dark:hover:text-emerald-400">
                                                {{ $a->nama }}
                                            </button>
                                            <p class="mt-0.5 text-[10px] text-slate-400">
                                                {{ $a->kegiatan ?: 'Belum ada kegiatan' }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-4 py-3.5">
                                    <span
                                        class="inline-block rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                        {{ $v($a->jenjang) }}
                                    </span>
                                    <p class="mt-1 text-[10px] text-slate-400">
                                        Masuk {{ $v($a->tahun_masuk) }} · Lulus <b class="text-slate-700 dark:text-slate-300">{{ $v($a->tahun_lulus) }}</b>
                                    </p>
                                </td>

                                <td class="px-4 py-3.5">
                                    <p class="max-w-[180px] truncate" title="{{ $v($a->instansi) }}">{{ $v($a->instansi) }}</p>
                                    <p class="mt-0.5 text-[10px] text-slate-400">
                                        {{ filled($a->testimoni) ? 'Testimoni tersedia' : 'Belum ada testimoni' }}
                                    </p>
                                </td>

                                <td class="px-4 py-3.5">
                                    <p class="font-mono text-[11px] font-semibold">{{ $v($a->no_hp) }}</p>
                                    <p class="mt-0.5 max-w-[180px] truncate text-[10px] text-slate-400"
                                        title="{{ $v($a->email) }}">{{ $v($a->email) }}</p>
                                </td>

                                <td class="px-4 py-3.5 text-center">
                                    @if (! $nilaiSiap)
                                        <span class="text-slate-400">—</span>
                                    @elseif ($a->nilai_path)
                                        <a href="{{ route('admin.alumni.show', $a) }}" title="{{ $a->nilai_nama }}"
                                            class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                            <i class="fa-solid fa-file-pdf"></i> PDF
                                        </a>
                                    @elseif ($bisaUbah)
                                        <a href="{{ route('admin.alumni.show', $a) }}#dokumen"
                                            class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1.5 text-[10px] font-bold text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300">
                                            <i class="fa-solid fa-cloud-arrow-up"></i> Unggah
                                        </a>
                                    @else
                                        <span class="text-[10px] text-slate-400">Belum</span>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5 text-center">
                                    @include('dashboard.alumni._status', ['alumni' => $a])
                                </td>

                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.alumni.show', $a) }}"
                                            class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            <i class="fa-solid fa-eye"></i> Detail
                                        </a>
                                        @if ($bisaUbah)
                                            <a href="{{ route('admin.alumni.edit', $a) }}"
                                                class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1.5 text-[10px] font-bold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300">
                                                <i class="fa-solid fa-pen"></i> Edit
                                            </a>
                                            @if ($a->user_id)
                                                <form action="{{ route('admin.alumni.reset-password', $a) }}" method="POST"
                                                    class="inline-block"
                                                    onsubmit="return confirm('Reset password alumni {{ $a->nama }}? Password baru akan dikirim ke {{ $a->user?->email ?: $a->email }} dan langsung bisa dipakai.');">
                                                    @csrf
                                                    <button type="submit"
                                                        class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-2.5 py-1.5 text-[10px] font-bold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-300">
                                                        <i class="fa-solid fa-key"></i> Reset
                                                    </button>
                                                </form>
                                            @endif
                                            <form action="{{ route('admin.alumni.destroy', $a) }}" method="POST"
                                                class="inline-block"
                                                onsubmit="return confirm('Hapus data alumni {{ $a->nama }}? Berkas nilai/transkrip yang tersimpan juga akan dihapus.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                                    <i class="fa-solid fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-3 py-3.5 text-center">
                                    <button type="button"
                                        @click="detailDibuka = detailDibuka === {{ $a->id }} ? null : {{ $a->id }}"
                                        :aria-expanded="detailDibuka === {{ $a->id }} ? 'true' : 'false'"
                                        aria-label="Lihat detail singkat"
                                        class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-emerald-600 dark:hover:bg-slate-800 dark:hover:text-emerald-400">
                                        <i class="fa-solid fa-chevron-down transition-transform duration-200"
                                            :class="detailDibuka === {{ $a->id }} ? 'rotate-180' : ''"></i>
                                    </button>
                                </td>
                            </tr>

                            {{-- BARIS DETAIL --}}
                            <tr x-show="detailDibuka === {{ $a->id }}" x-cloak
                                class="bg-slate-50/80 dark:bg-slate-800/50">
                                <td colspan="{{ $jumlahKolom }}" class="px-5 py-4">
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">No. induk santri</p>
                                            @if ($tautanSiap && $a->santri)
                                                <a href="{{ route('admin.santri.detail', $a->santri->id) }}"
                                                    class="mt-1 inline-block font-mono text-[11px] font-bold text-emerald-700 hover:underline dark:text-emerald-400">
                                                    {{ $v($a->santri->nomor_induk) }}
                                                </a>
                                            @else
                                                <p class="mt-1 text-[11px] font-semibold text-slate-500">-</p>
                                            @endif
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">NISN</p>
                                            <p class="mt-1 font-mono text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($a->nisn) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Jenis kelamin</p>
                                            <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                                                {{ $a->jenis_kelamin === 'L' ? 'Laki-laki' : ($a->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
                                            </p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Tahun masuk / lulus</p>
                                            <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                                                {{ $v($a->tahun_masuk) }} / {{ $v($a->tahun_lulus) }}
                                            </p>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Alamat</p>
                                            <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($a->alamat) }}</p>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Testimoni</p>
                                            <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                                                {{ filled($a->testimoni) ? $a->testimoni : '-' }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $jumlahKolom }}" class="px-5 py-14 text-center">
                                    <span
                                        class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                        <i class="fa-solid fa-user-slash text-lg"></i>
                                    </span>
                                    <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">Belum ada alumni ditampilkan</p>
                                    <p class="mt-1 text-[11px] text-slate-400">
                                        {{ $filterAktif ? 'Coba ubah kata kunci atau reset filter.' : 'Tambahkan manual atau tarik santri yang sudah lulus.' }}
                                    </p>
                                    @if ($filterAktif)
                                        <a href="{{ route('admin.alumni.index') }}"
                                            class="mt-4 inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-700">
                                            <i class="fa-solid fa-rotate-left"></i> Reset filter
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (method_exists($alumnis, 'links'))
                <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                    {{ $alumnis->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
