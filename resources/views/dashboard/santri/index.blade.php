@extends('layouts.admin')

@section('title', 'Data Santri - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $bisaUbah = auth()->user()->bisa('santri.ubah');
        $bisaTambah = $bisaUbah || auth()->user()->bisa('santri.tambah');
        $bisaAkses = $bisaUbah || $bisaTambah;
        $bisaSampah = \App\Support\Akses::superAdmin(auth()->user());
        $filterAktif = filled($cari ?? null)
            || (($bisaFilterJenjang ?? false) && filled($filterJenjang ?? null));
        $labelJenjang = ! ($bisaFilterJenjang ?? false)
            ? ($namaJenjangAdmin ?? 'Jenjang saya')
            : (filled($filterJenjang ?? null)
                ? (collect($daftarJenjang)->firstWhere('slug', $filterJenjang)['kode'] ?? $filterJenjang)
                : 'Semua jenjang');
        // Tabel selalu punya 8 kolom: pilih, santri, jenjang, kontak, sekolah,
        // kelulusan, aksi, dan tombol detail singkat.
        $jumlahKolom = 8;
    @endphp

    <div class="space-y-6" x-data="{ importModalOpen: false, barisDibuka: null }">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-users-rays"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-200">Panel Santri</p>
                        <h2 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">Manajemen Data Santri</h2>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Kelola data santri aktif
                            {{ ($bisaFilterJenjang ?? false) ? 'dari seluruh jenjang' : 'pada jenjang yang Anda tangani' }}.
                            Santri yang ditandai lulus otomatis masuk ke Data Alumni.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($bisaUbah)
                        <button type="button" @click="importModalOpen = true"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/40 sm:flex-none">
                            <i class="fa-solid fa-file-csv"></i> Import CSV
                        </button>
                    @endif
                    @if ($bisaTambah)
                        <a href="{{ route('admin.santri.create') }}"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50 sm:flex-none">
                            <i class="fa-solid fa-plus"></i> Tambah Santri
                        </a>
                    @endif
                    @if ($bisaUbah && $bisaSampah)
                        <a href="{{ route('admin.santri.terhapus') }}" title="Tempat Sampah" aria-label="Tempat Sampah"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/20 px-3 py-2.5 text-xs font-bold text-white/80 transition hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-white/30">
                            <i class="fa-solid fa-trash-arrow-up"></i>
                            <span class="hidden sm:inline">Tempat Sampah</span>
                        </a>
                    @endif
                    @unless ($bisaAkses)
                        <span
                            class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-[11px] font-bold text-white/90 backdrop-blur">
                            <i class="fa-solid fa-eye"></i> Mode monitoring — hanya baca
                        </span>
                    @endunless
                </div>
            </div>
        </section>

        {{-- RINGKASAN --}}
        <section class="grid grid-cols-2 gap-2.5 sm:gap-3 xl:grid-cols-4">
            <div
                class="rounded-2xl border border-slate-100 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Hasil ditemukan</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">
                            {{ number_format($santris->total(), 0, ',', '.') }}
                        </p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Data sesuai filter aktif</p>
                    </div>
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-sm bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-user-graduate"></i>
                    </span>
                </div>
            </div>

            <div
                class="rounded-2xl border border-slate-100 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Halaman ini</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $santris->count() }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Dari {{ $santris->lastPage() }} halaman</p>
                    </div>
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-sm bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400">
                        <i class="fa-solid fa-list-check"></i>
                    </span>
                </div>
            </div>

            <div
                class="rounded-2xl border border-slate-100 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Jenjang tampil</p>
                        <p class="mt-1 truncate text-sm font-black text-slate-900 dark:text-white sm:text-lg">{{ $labelJenjang }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">
                            {{ ($bisaFilterJenjang ?? false) ? 'Bisa diubah lewat filter' : 'Terkunci pada akun Anda' }}
                        </p>
                    </div>
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-sm bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                        <i class="fa-solid fa-layer-group"></i>
                    </span>
                </div>
            </div>

            <div
                class="rounded-2xl border border-slate-100 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Akses Anda</p>
                        <p class="mt-1 text-sm font-black {{ $bisaAkses ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-700 dark:text-slate-300' }} sm:text-lg">
                            {{ $bisaUbah ? 'Dapat mengelola' : ($bisaTambah ? 'Dapat menambah' : 'Hanya membaca') }}
                        </p>
                        <p class="mt-0.5 text-[10px] text-slate-400">
                            {{ $kelulusanSiap ? 'Fitur kelulusan aktif' : 'Fitur kelulusan belum siap' }}
                        </p>
                    </div>
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-sm {{ $bisaAkses ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                        <i class="fa-solid {{ $bisaAkses ? 'fa-user-shield' : 'fa-eye' }}"></i>
                    </span>
                </div>
            </div>
        </section>

        {{-- PENCARIAN & FILTER --}}
        <form method="GET" action="{{ route('admin.santri.index') }}"
            class="rounded-3xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <h3 class="text-sm font-black text-slate-900 dark:text-white">Cari &amp; filter santri</h3>
                    <p class="text-[10px] text-slate-400">Cari berdasarkan nama, No. Induk, NISN, kelas, wali, atau email.</p>
                </div>
                @if ($filterAktif)
                    <span
                        class="rounded-lg bg-amber-50 px-2.5 py-1 text-[10px] font-black text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                        Filter aktif
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-3 lg:grid-cols-4 lg:items-end">
                <div class="lg:col-span-2">
                    <label for="q" class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Kata kunci</label>
                    <div class="relative">
                        <i
                            class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                        <input id="q" type="text" name="q" value="{{ $cari ?? '' }}"
                            placeholder="Nama, No. Induk, NISN, kelas, wali, atau email..."
                            class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3 text-base text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 sm:text-xs">
                    </div>
                </div>

                @if ($bisaFilterJenjang ?? false)
                    <div>
                        <label for="jenjang"
                            class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Jenjang</label>
                        <select id="jenjang" name="jenjang"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-base font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 sm:text-xs">
                            <option value="">Semua jenjang</option>
                            @foreach ($daftarJenjang as $j)
                                <option value="{{ $j['slug'] }}" @selected(($filterJenjang ?? '') === $j['slug'])>
                                    {{ $j['kode'] }} — {{ $j['nama'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div
                        class="flex items-center gap-2 rounded-xl border border-emerald-100 bg-emerald-50/70 px-3 py-2 text-[11px] font-bold text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid fa-lock"></i>
                        <span class="truncate">Jenjang: {{ $namaJenjangAdmin }}</span>
                    </div>
                @endif

                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-xs font-bold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 sm:py-2.5">
                        <i class="fa-solid fa-magnifying-glass"></i> Cari
                    </button>
                    @if ($filterAktif)
                        <a href="{{ route('admin.santri.index') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-3 text-[11px] font-bold text-slate-500 transition hover:border-slate-300 hover:text-slate-700 dark:border-slate-700 dark:text-slate-400 sm:py-2.5">
                            <i class="fa-solid fa-rotate-left"></i> Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- LULUSKAN MASSAL --}}
        @if ($kelulusanSiap && $bisaUbah)
            <form id="form-luluskan-massal" action="{{ route('admin.santri.luluskan-massal') }}" method="POST" class="hidden">
                @csrf
                <input type="hidden" name="tahun_lulus" id="lulus-massal-tahun">
                <div id="lulus-massal-ids"></div>
            </form>
            <section
                class="flex flex-col gap-4 rounded-3xl border border-indigo-200/70 bg-gradient-to-r from-indigo-50 via-white to-indigo-50/60 p-4 shadow-sm dark:border-indigo-500/20 dark:from-indigo-500/10 dark:via-slate-900 dark:to-indigo-500/10 sm:p-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-3">
                    <span
                        class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-indigo-100 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-300">
                        <i class="fa-solid fa-graduation-cap text-lg"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-black uppercase tracking-wider text-indigo-800 dark:text-indigo-300">
                            Luluskan massal
                        </p>
                        <p class="mt-1 text-[11px] leading-relaxed text-indigo-900/70 dark:text-indigo-200/70">
                            Centang santri pada tabel, lalu tentukan tahun lulus. Data alumni, akun, dan email kredensial
                            dibuat otomatis.
                        </p>
                        <p class="mt-1.5 text-[10px] font-bold text-indigo-700 dark:text-indigo-300">
                            Terpilih: <span id="jumlah-dipilih" class="font-black">0</span> santri
                        </p>
                    </div>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                    <label for="tahun-lulus-massal" class="text-[10px] font-bold text-indigo-800 dark:text-indigo-300">Tahun lulus</label>
                    <input id="tahun-lulus-massal" type="number" min="1998" max="{{ now()->year + 1 }}"
                        value="{{ now()->year }}"
                        class="w-full rounded-xl border border-indigo-200 bg-white px-3 py-2.5 text-base font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-indigo-500/30 dark:bg-slate-900 dark:text-white sm:w-28 sm:py-2 sm:text-xs">
                    <button type="button" onclick="luluskanMassal()"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-[11px] font-black text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 sm:w-auto">
                        <i class="fa-solid fa-graduation-cap"></i> Proses yang Dipilih
                    </button>
                </div>
            </section>
        @endif

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div
                class="flex flex-col gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300 sm:flex-row sm:items-center sm:justify-between">
                <span class="flex items-center gap-2.5">
                    <i class="fa-solid fa-circle-check text-sm text-emerald-600 dark:text-emerald-400"></i>
                    {{ session('success') }}
                </span>
                @if (session('wa_link'))
                    <a href="{{ session('wa_link') }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-1.5 self-start rounded-xl bg-emerald-600 px-3.5 py-2 text-[11px] font-bold text-white transition hover:bg-emerald-700 sm:self-center">
                        <i class="fa-brands fa-whatsapp"></i> Kirim akun ke wali {{ session('nama_santri') }}
                    </a>
                @endif
            </div>
        @endif

        @if (session('error'))
            <div
                class="flex items-center gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-triangle-exclamation text-sm text-rose-600 dark:text-rose-400"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if (session('import_errors'))
            <div
                class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2 font-black">
                    <i class="fa-solid fa-list-check"></i> Baris yang dilewati saat import:
                </p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach (session('import_errors') as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- MODAL IMPORT CSV --}}
        <div x-show="importModalOpen" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4 backdrop-blur-sm"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            @keydown.escape.window="importModalOpen = false" @click.self="importModalOpen = false"
            role="dialog" aria-modal="true" aria-labelledby="judul-import">

            <div class="custom-scrollbar relative max-h-[90vh] w-full max-w-md overflow-y-auto rounded-3xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="translate-y-3 scale-95 opacity-0"
                x-transition:enter-end="translate-y-0 scale-100 opacity-100" @click.away="importModalOpen = false">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                    <span
                        class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-file-csv text-lg"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 id="judul-import" class="text-sm font-black text-slate-900 dark:text-white">Import Data Santri</h3>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400">Unggah file .csv maksimal 5 MB.</p>
                    </div>
                    <button type="button" @click="importModalOpen = false" aria-label="Tutup"
                        class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form action="{{ route('admin.santri.import') }}" method="POST" enctype="multipart/form-data"
                    class="space-y-4 px-5 py-5 sm:px-6">
                    @csrf
                    <div class="space-y-2">
                        <label for="file-import" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Pilih berkas CSV</label>
                        <input id="file-import" type="file" name="file_excel" accept=".csv, .txt, text/csv" required
                            class="w-full rounded-xl border border-slate-200 text-base text-slate-500 file:mr-4 file:rounded-xl file:border-0 file:bg-emerald-50 file:px-4 file:py-2.5 file:text-xs file:font-bold file:text-emerald-700 hover:file:bg-emerald-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:file:bg-emerald-950/50 dark:file:text-emerald-400 sm:text-xs">
                        <p class="text-[10px] leading-relaxed text-slate-400">
                            Baris yang tidak valid dilewati dan akan dilaporkan setelah proses selesai.
                        </p>
                    </div>

                    <div
                        class="flex items-center justify-between gap-3 rounded-2xl bg-slate-50 px-3 py-3 text-xs dark:bg-slate-800/50">
                        <span class="text-slate-600 dark:text-slate-400">Butuh format acuan?</span>
                        <a href="{{ route('admin.santri.template') }}"
                            class="inline-flex items-center gap-1.5 font-bold text-emerald-600 hover:underline dark:text-emerald-400">
                            <i class="fa-solid fa-download"></i> Unduh template
                        </a>
                    </div>

                    <div class="flex gap-2 pt-1">
                        <button type="button" @click="importModalOpen = false"
                            class="flex-1 rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                            Batal
                        </button>
                        <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-lg shadow-emerald-600/20 transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                            <i class="fa-solid fa-upload"></i> Proses Import
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- TABEL DATA --}}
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
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">Daftar santri</h3>
                        <p class="text-[10px] text-slate-400">Klik nama santri atau panah untuk melihat detail singkat.</p>
                    </div>
                </div>
                <span
                    class="self-start rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300 sm:self-center">
                    Menampilkan {{ $santris->count() }} dari {{ $santris->total() }} data
                </span>
            </div>

            {{-- Tabel untuk layar lebar --}}
            <div class="custom-scrollbar hidden overflow-x-auto lg:block">
                <table class="w-full min-w-[1040px] border-collapse text-left text-xs">
                    <thead
                        class="bg-slate-50/90 text-[10px] uppercase tracking-wider text-slate-400 backdrop-blur dark:bg-slate-800/60">
                        <tr class="border-b border-slate-100 dark:border-slate-800">
                            @if ($kelulusanSiap && $bisaUbah)
                                <th class="w-10 px-4 py-3 text-center font-extrabold">
                                    <input type="checkbox" onclick="pilihSemuaSantri(this)"
                                        title="Pilih semua santri yang belum lulus"
                                        class="pilih-semua-santri rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                </th>
                            @else
                                <th class="w-10 px-4 py-3"></th>
                            @endif
                            <th class="px-4 py-3 font-extrabold">Santri</th>
                            <th class="px-4 py-3 font-extrabold">Jenjang &amp; status</th>
                            <th class="px-4 py-3 font-extrabold">Kontak wali</th>
                            <th class="px-4 py-3 font-extrabold">Sekolah asal</th>
                            <th class="px-4 py-3 font-extrabold text-center">Kelulusan</th>
                            <th class="px-4 py-3 text-right font-extrabold">Aksi</th>
                            <th class="w-10 px-3 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-slate-800 dark:text-slate-300">
                        @forelse ($santris as $santri)
                            @php
                                $p = $santri->pendaftaranOnline ?? null;
                                $status = strtolower($p->status_pendaftaran ?? '');
                                $v = fn ($value) => filled($value) ? $value : '-';
                                $statusInfo = match ($status) {
                                    'diterima' => ['label' => 'Diterima', 'kelas' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300'],
                                    'ditolak' => ['label' => 'Ditolak', 'kelas' => 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300'],
                                    'pending' => ['label' => 'Pending', 'kelas' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300'],
                                    default => null,
                                };
                                $inisantri = mb_strtoupper(mb_substr($santri->nama_lengkap ?? '?', 0, 1));
                            @endphp

                            <tr class="transition hover:bg-emerald-50/40 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3.5 text-center">
                                    @if ($kelulusanSiap && ! $santri->sudah_lulus && $bisaUbah)
                                        <input type="checkbox" name="pilih_santri[]" value="{{ $santri->id }}"
                                            onchange="hitungDipilih()"
                                            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                            {{ $inisantri }}
                                        </span>
                                        <div class="min-w-0">
                                            <button type="button"
                                                @click="barisDibuka = barisDibuka === {{ $santri->id }} ? null : {{ $santri->id }}"
                                                class="block max-w-[240px] truncate text-left font-black text-slate-900 hover:text-emerald-700 hover:underline dark:text-white dark:hover:text-emerald-400">
                                                {{ $v($santri->nama_lengkap) }}
                                            </button>
                                            <p class="mt-0.5 font-mono text-[10px] text-slate-400">
                                                {{ $v($santri->nomor_induk) }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-4 py-3.5">
                                    <span
                                        class="inline-block rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                        {{ $v($p->jenjang_tujuan ?? ($santri->jenjang_pendidikan ?: null)) }}
                                    </span>
                                    @if ($statusInfo)
                                        <span
                                            class="ml-1 inline-block rounded-full px-2 py-0.5 text-[10px] font-bold {{ $statusInfo['kelas'] }}">
                                            {{ $statusInfo['label'] }}
                                        </span>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5">
                                    <p class="font-mono text-[11px] font-semibold">{{ $v($p->no_hp_aktif ?? null) }}</p>
                                    <p class="mt-0.5 max-w-[220px] truncate text-[10px] text-slate-400" title="{{ $v($p->email ?? ($santri->user->email ?? null)) }}">
                                        {{ $v($p->email ?? ($santri->user->email ?? null)) }}
                                    </p>
                                </td>

                                <td class="px-4 py-3.5">
                                    <p class="max-w-[180px] truncate" title="{{ $v($p->asal_sekolah ?? null) }}">
                                        {{ $v($p->asal_sekolah ?? null) }}
                                    </p>
                                </td>

                                <td class="px-4 py-3.5 text-center">
                                    @if (! $kelulusanSiap)
                                        <span class="text-slate-400">—</span>
                                    @elseif ($santri->sudah_lulus)
                                        <span
                                            class="inline-flex items-center gap-1 rounded-full bg-indigo-100 px-2.5 py-1 text-[10px] font-bold text-indigo-800 dark:bg-indigo-500/20 dark:text-indigo-300">
                                            <i class="fa-solid fa-graduation-cap text-[9px]"></i>
                                            Lulus{{ $santri->tahun_lulus ? ' '.$santri->tahun_lulus : '' }}
                                        </span>
                                        @if ($tautanSiap && $santri->alumni && auth()->user()->bisa('alumni.lihat'))
                                            <a href="{{ route('admin.alumni.index', ['q' => $santri->nomor_induk]) }}"
                                                class="mt-1 block text-[10px] font-bold text-emerald-700 hover:underline dark:text-emerald-400">
                                                Data alumni
                                            </a>
                                        @endif
                                    @else
                                        <span
                                            class="inline-block rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            Aktif
                                        </span>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.santri.detail', $santri->id) }}"
                                            class="inline-flex items-center gap-1 rounded-lg bg-sky-50 px-2.5 py-1.5 text-[10px] font-bold text-sky-700 transition hover:bg-sky-100 dark:bg-sky-500/10 dark:text-sky-300 dark:hover:bg-sky-500/20">
                                            <i class="fa-solid fa-eye"></i> Detail
                                        </a>
                                        @if ($bisaUbah)
                                            <a href="{{ route('admin.santri.edit', $santri->id) }}"
                                                class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1.5 text-[10px] font-bold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20">
                                                <i class="fa-solid fa-pen"></i> Edit
                                            </a>
                                            @if ($kelulusanSiap && ! $santri->sudah_lulus)
                                                <form action="{{ route('admin.santri.luluskan', $santri->id) }}" method="POST"
                                                    class="inline-block"
                                                    data-nama="{{ $santri->nama_lengkap }}"
                                                    onsubmit="const f = this; const tahun = prompt('Tahun lulus ' + f.dataset.nama + ':', f.querySelector('[name=tahun_lulus]').value); if (tahun === null || ! /^\d{4}$/.test(tahun)) { alert('Tahun lulus tidak valid.'); return false; } f.querySelector('[name=tahun_lulus]').value = tahun; return confirm('Tandai santri ini LULUS dan buat data alumni?');">
                                                    @csrf
                                                    <input type="hidden" name="tahun_lulus" value="{{ now()->year }}">
                                                    <button type="submit"
                                                        class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-2.5 py-1.5 text-[10px] font-bold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-300 dark:hover:bg-indigo-500/20">
                                                        <i class="fa-solid fa-graduation-cap"></i> Luluskan
                                                    </button>
                                                </form>
                                            @endif
                                            <form action="{{ route('admin.santri.destroy', $santri->id) }}" method="POST"
                                                class="inline-block"
                                                onsubmit="return confirm('Pindahkan data santri ini ke Tempat Sampah? Riwayat tetap tersimpan dan dapat dipulihkan Superadmin.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20">
                                                    <i class="fa-solid fa-trash-can"></i> Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-3 py-3.5 text-center">
                                    <button type="button"
                                        @click="barisDibuka = barisDibuka === {{ $santri->id }} ? null : {{ $santri->id }}"
                                        :aria-expanded="barisDibuka === {{ $santri->id }} ? 'true' : 'false'"
                                        aria-label="Lihat detail singkat"
                                        class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-emerald-600 dark:hover:bg-slate-800 dark:hover:text-emerald-400">
                                        <i class="fa-solid fa-chevron-down transition-transform duration-200"
                                            :class="barisDibuka === {{ $santri->id }} ? 'rotate-180' : ''"></i>
                                    </button>
                                </td>
                            </tr>

                            {{-- BARIS DETAIL SINGKAT --}}
                            <tr x-show="barisDibuka === {{ $santri->id }}" x-cloak
                                class="bg-slate-50/80 dark:bg-slate-800/50">
                                <td colspan="{{ $jumlahKolom }}" class="px-5 py-4">
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Tempat, tanggal lahir</p>
                                            <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->tempat_tanggal_lahir ?? null) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Alamat domisili</p>
                                            <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->alamat_domisili ?? ($santri->alamat ?: null)) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Nama orang tua / wali</p>
                                            <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->nama_ortu_wali ?? ($santri->nama_wali ?: null)) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">No. HP orang tua</p>
                                            <p class="mt-1 font-mono text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->no_hp_ortu ?? null) }}</p>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Email orang tua / wali (akun login)</p>
                                            <p class="mt-1 break-all text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->email ?? ($santri->user->email ?? null)) }}</p>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Alamat sekolah asal</p>
                                            <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->alamat_sekolah ?? null) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Tahun lulus</p>
                                            <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->tahun_lulus ?? null) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">NISN</p>
                                            <p class="mt-1 font-mono text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->nisn ?? null) }}</p>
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
                                    <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">Belum ada santri ditampilkan</p>
                                    <p class="mt-1 text-[11px] text-slate-400">
                                        {{ $filterAktif ? 'Coba ubah kata kunci atau reset filter.' : 'Data santri belum tersimpan di database.' }}
                                    </p>
                                    @if ($filterAktif)
                                        <a href="{{ route('admin.santri.index') }}"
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

            {{-- Daftar kartu untuk layar kecil --}}
            <div class="lg:hidden">
                @if ($kelulusanSiap && $bisaUbah)
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 dark:border-slate-800">
                        <label class="inline-flex min-h-11 items-center gap-2 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            <input type="checkbox" onclick="pilihSemuaSantri(this)"
                                class="pilih-semua-santri h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            Pilih semua
                        </label>
                        <span class="text-[10px] font-bold text-slate-400">
                            Terpilih: <span id="jumlah-dipilih-mobile" class="font-black text-indigo-600 dark:text-indigo-400">0</span>
                        </span>
                    </div>
                @endif

                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($santris as $santri)
                        @php
                            $p = $santri->pendaftaranOnline ?? null;
                            $status = strtolower($p->status_pendaftaran ?? '');
                            $v = fn ($value) => filled($value) ? $value : '-';
                            $statusInfo = match ($status) {
                                'diterima' => ['label' => 'Diterima', 'kelas' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300'],
                                'ditolak' => ['label' => 'Ditolak', 'kelas' => 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300'],
                                'pending' => ['label' => 'Pending', 'kelas' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300'],
                                default => null,
                            };
                            $inisantri = mb_strtoupper(mb_substr($santri->nama_lengkap ?? '?', 0, 1));
                        @endphp

                        <article class="p-4">
                            <div class="flex items-start gap-3">
                                @if ($kelulusanSiap && ! $santri->sudah_lulus && $bisaUbah)
                                    <input type="checkbox" name="pilih_santri[]" value="{{ $santri->id }}"
                                        onchange="hitungDipilih()" aria-label="Pilih {{ $santri->nama_lengkap }}"
                                        class="mt-2 h-4 w-4 shrink-0 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                @endif

                                <span
                                    class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                    {{ $inisantri }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <button type="button"
                                        @click="barisDibuka = barisDibuka === {{ $santri->id }} ? null : {{ $santri->id }}"
                                        class="block w-full truncate text-left text-sm font-black text-slate-900 hover:text-emerald-700 hover:underline dark:text-white dark:hover:text-emerald-400">
                                        {{ $v($santri->nama_lengkap) }}
                                    </button>
                                    <p class="mt-0.5 font-mono text-[10px] text-slate-400">{{ $v($santri->nomor_induk) }}</p>

                                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="inline-flex max-w-full items-center gap-1 rounded-lg bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                            <i class="fa-solid fa-layer-group text-[8px]"></i>
                                            {{ $v($p->jenjang_tujuan ?? ($santri->jenjang_pendidikan ?: null)) }}
                                        </span>
                                        @if ($statusInfo)
                                            <span class="inline-block rounded-full px-2 py-0.5 text-[10px] font-bold {{ $statusInfo['kelas'] }}">
                                                {{ $statusInfo['label'] }}
                                            </span>
                                        @endif
                                        @if (! $kelulusanSiap)
                                            <span class="text-[10px] text-slate-400">—</span>
                                        @elseif ($santri->sudah_lulus)
                                            <span
                                                class="inline-flex items-center gap-1 rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-bold text-indigo-800 dark:bg-indigo-500/20 dark:text-indigo-300">
                                                <i class="fa-solid fa-graduation-cap text-[8px]"></i>
                                                Lulus{{ $santri->tahun_lulus ? ' '.$santri->tahun_lulus : '' }}
                                            </span>
                                        @else
                                            <span
                                                class="inline-block rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                                Aktif
                                            </span>
                                        @endif
                                        @if ($tautanSiap && $santri->sudah_lulus && $santri->alumni && auth()->user()->bisa('alumni.lihat'))
                                            <a href="{{ route('admin.alumni.index', ['q' => $santri->nomor_induk]) }}"
                                                class="text-[10px] font-bold text-emerald-700 hover:underline dark:text-emerald-400">
                                                Data alumni
                                            </a>
                                        @endif
                                    </div>
                                </div>

                                <button type="button"
                                    @click="barisDibuka = barisDibuka === {{ $santri->id }} ? null : {{ $santri->id }}"
                                    :aria-expanded="barisDibuka === {{ $santri->id }} ? 'true' : 'false'"
                                    aria-label="Lihat detail singkat"
                                    class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-slate-50 text-slate-400 transition hover:bg-slate-100 hover:text-emerald-600 dark:bg-slate-800/60 dark:hover:bg-slate-800 dark:hover:text-emerald-400">
                                    <i class="fa-solid fa-chevron-down text-xs transition-transform duration-200"
                                        :class="barisDibuka === {{ $santri->id }} ? 'rotate-180' : ''"></i>
                                </button>
                            </div>

                            <div
                                class="mt-3 space-y-1.5 rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2.5 dark:border-slate-800 dark:bg-slate-800/40">
                                <p class="flex items-center gap-2 text-[11px] text-slate-600 dark:text-slate-300">
                                    <i class="fa-solid fa-phone w-3 text-center text-[10px] text-slate-400"></i>
                                    <span class="font-mono font-semibold">{{ $v($p->no_hp_aktif ?? null) }}</span>
                                </p>
                                <p class="flex items-center gap-2 text-[11px] text-slate-600 dark:text-slate-300">
                                    <i class="fa-solid fa-envelope w-3 text-center text-[10px] text-slate-400"></i>
                                    <span class="min-w-0 flex-1 truncate">{{ $v($p->email ?? ($santri->user->email ?? null)) }}</span>
                                </p>
                                <p class="flex items-center gap-2 text-[11px] text-slate-600 dark:text-slate-300">
                                    <i class="fa-solid fa-school w-3 text-center text-[10px] text-slate-400"></i>
                                    <span class="min-w-0 flex-1 truncate">{{ $v($p->asal_sekolah ?? null) }}</span>
                                </p>
                            </div>

                            <div class="mt-3 grid grid-cols-2 gap-2">
                                <a href="{{ route('admin.santri.detail', $santri->id) }}"
                                    class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-sky-50 px-3 py-3.5 text-[11px] font-bold text-sky-700 transition hover:bg-sky-100 dark:bg-sky-500/10 dark:text-sky-300 dark:hover:bg-sky-500/20 {{ $bisaUbah ? '' : 'col-span-2' }}">
                                    <i class="fa-solid fa-eye"></i> Detail
                                </a>

                                @if ($bisaUbah)
                                    <a href="{{ route('admin.santri.edit', $santri->id) }}"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-amber-50 px-3 py-3.5 text-[11px] font-bold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </a>

                                    @if ($kelulusanSiap && ! $santri->sudah_lulus)
                                        <form action="{{ route('admin.santri.luluskan', $santri->id) }}" method="POST"
                                            class="block"
                                            data-nama="{{ $santri->nama_lengkap }}"
                                            onsubmit="const f = this; const tahun = prompt('Tahun lulus ' + f.dataset.nama + ':', f.querySelector('[name=tahun_lulus]').value); if (tahun === null || ! /^\d{4}$/.test(tahun)) { alert('Tahun lulus tidak valid.'); return false; } f.querySelector('[name=tahun_lulus]').value = tahun; return confirm('Tandai santri ini LULUS dan buat data alumni?');">
                                            @csrf
                                            <input type="hidden" name="tahun_lulus" value="{{ now()->year }}">
                                            <button type="submit"
                                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-indigo-50 px-3 py-3.5 text-[11px] font-bold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-300 dark:hover:bg-indigo-500/20">
                                                <i class="fa-solid fa-graduation-cap"></i> Luluskan
                                            </button>
                                        </form>
                                    @endif

                                    <form action="{{ route('admin.santri.destroy', $santri->id) }}" method="POST"
                                        class="block {{ ($kelulusanSiap && ! $santri->sudah_lulus) ? '' : 'col-span-2' }}"
                                        onsubmit="return confirm('Pindahkan data santri ini ke Tempat Sampah? Riwayat tetap tersimpan dan dapat dipulihkan Superadmin.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-rose-50 px-3 py-3.5 text-[11px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20">
                                            <i class="fa-solid fa-trash-can"></i> Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>

                            {{-- Detail singkat versi mobile --}}
                            <div x-show="barisDibuka === {{ $santri->id }}" x-cloak
                                class="mt-3 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Tempat, tanggal lahir</p>
                                        <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->tempat_tanggal_lahir ?? null) }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Alamat domisili</p>
                                        <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->alamat_domisili ?? ($santri->alamat ?: null)) }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Nama orang tua / wali</p>
                                        <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->nama_ortu_wali ?? ($santri->nama_wali ?: null)) }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">No. HP orang tua</p>
                                        <p class="mt-1 font-mono text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->no_hp_ortu ?? null) }}</p>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Email orang tua / wali (akun login)</p>
                                        <p class="mt-1 break-all text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->email ?? ($santri->user->email ?? null)) }}</p>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Alamat sekolah asal</p>
                                        <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->alamat_sekolah ?? null) }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Tahun lulus</p>
                                        <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->tahun_lulus ?? null) }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">NISN</p>
                                        <p class="mt-1 font-mono text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($p->nisn ?? null) }}</p>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="px-5 py-14 text-center">
                            <span
                                class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                <i class="fa-solid fa-user-slash text-lg"></i>
                            </span>
                            <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">Belum ada santri ditampilkan</p>
                            <p class="mt-1 text-[11px] text-slate-400">
                                {{ $filterAktif ? 'Coba ubah kata kunci atau reset filter.' : 'Data santri belum tersimpan di database.' }}
                            </p>
                            @if ($filterAktif)
                                <a href="{{ route('admin.santri.index') }}"
                                    class="mt-4 inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700">
                                    <i class="fa-solid fa-rotate-left"></i> Reset filter
                                </a>
                            @endif
                        </div>
                    @endforelse
                </div>
            </div>

            @if (method_exists($santris, 'links'))
                <div class="custom-scrollbar overflow-x-auto border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                    {{ $santris->links() }}
                </div>
            @endif
        </section>
    </div>

    @if ($kelulusanSiap && $bisaUbah)
        <script>
            // Tabel desktop dan kartu mobile sama-sama dirender; salah satunya
            // disembunyikan CSS. Hanya checkbox yang benar-benar tampil yang
            // boleh dihitung dan dikirim, supaya jumlahnya tidak dobel.
            function checkboxTerlihat() {
                return Array.from(document.querySelectorAll('input[name="pilih_santri[]"]')).filter(function (cb) {
                    return cb.offsetParent !== null;
                });
            }

            function hitungDipilih() {
                const semua = checkboxTerlihat();
                const jumlah = semua.filter(function (cb) {
                    return cb.checked;
                }).length;

                ['jumlah-dipilih', 'jumlah-dipilih-mobile'].forEach(function (id) {
                    const penanda = document.getElementById(id);
                    if (penanda) penanda.textContent = jumlah;
                });

                document.querySelectorAll('.pilih-semua-santri').forEach(function (cb) {
                    cb.checked = semua.length > 0 && jumlah === semua.length;
                });
            }

            function pilihSemuaSantri(checkbox) {
                checkboxTerlihat().forEach(function (cb) {
                    cb.checked = checkbox.checked;
                });
                hitungDipilih();
            }

            function luluskanMassal() {
                const terpilih = checkboxTerlihat()
                    .filter(function (cb) {
                        return cb.checked;
                    })
                    .map(function (cb) {
                        return cb.value;
                    });

                if (terpilih.length === 0) {
                    alert('Pilih minimal satu santri yang belum lulus.');
                    return;
                }

                const tahun = document.getElementById('tahun-lulus-massal').value.trim();
                if (!/^\d{4}$/.test(tahun) || Number(tahun) < 1998 || Number(tahun) > {{ now()->year + 1 }}) {
                    alert('Tahun lulus tidak valid.');
                    return;
                }

                const wadah = document.getElementById('lulus-massal-ids');
                wadah.innerHTML = '';
                terpilih.forEach(function (id) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = id;
                    wadah.appendChild(input);
                });

                document.getElementById('lulus-massal-tahun').value = tahun;

                if (confirm('Tandai ' + terpilih.length + ' santri sebagai LULUS dan buat akun alumni mereka?')) {
                    document.getElementById('form-luluskan-massal').submit();
                }
            }

            document.addEventListener('DOMContentLoaded', hitungDipilih);
        </script>
    @endif
@endsection
