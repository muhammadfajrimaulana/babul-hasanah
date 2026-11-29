@extends('layouts.admin')

@section('title', 'Verifikasi PPDB - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $bisaUbah = auth()->user()->bisa('pendaftaran.ubah');
        $v = fn ($value) => filled($value) ? $value : '-';

        $statusInfo = function ($status) {
            return match (strtolower($status ?? 'pending')) {
                'diterima' => [
                    'label' => 'Diterima',
                    'kelas' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300',
                    'ikon' => 'fa-check',
                ],
                'ditolak' => [
                    'label' => 'Ditolak',
                    'kelas' => 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300',
                    'ikon' => 'fa-xmark',
                ],
                default => [
                    'label' => 'Pending',
                    'kelas' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
                    'ikon' => 'fa-clock',
                ],
            };
        };

        $jumlahStatus = ['semua' => $pendaftar->count(), 'pending' => 0, 'diterima' => 0, 'ditolak' => 0];
        foreach ($pendaftar as $item) {
            $kunci = strtolower($item->status_pendaftaran ?? 'pending');
            if (isset($jumlahStatus[$kunci])) {
                $jumlahStatus[$kunci]++;
            }
        }
        $jumlahArsip = $pendaftar->filter(fn ($item) => (bool) $item->santri_tertaut)->count();
        $jumlahKolom = 7;
    @endphp

    <div class="space-y-6 pb-8" x-data="{ detailDibuka: null, filterStatus: 'semua' }">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-user-check"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-200">Modul seleksi</p>
                        <h1 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">Verifikasi PPDB</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Kelola dan verifikasi status calon santri masuk. Pendaftar yang diterima akan dibuatkan
                            akun wali otomatis.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-users"></i>
                        {{ $jumlahStatus['semua'] }} pendaftar
                        @if ($filterJenjang !== '')
                            <span class="text-emerald-200">/ {{ $totalSemua }} total</span>
                        @endif
                    </span>
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-[11px] font-bold text-white/90 backdrop-blur">
                        <i class="fa-solid {{ $bisaUbah ? 'fa-user-shield' : 'fa-eye' }}"></i>
                        {{ $bisaUbah ? 'Mode verifikasi' : 'Mode monitoring — hanya baca' }}
                    </span>
                </div>
            </div>
        </section>

        {{-- RINGKASAN --}}
        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total pendaftar</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $jumlahStatus['semua'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">
                            {{ $jumlahArsip }} arsip • {{ $totalSemua }} total data
                        </p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-address-book"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Menunggu verifikasi</p>
                        <p class="mt-1 text-2xl font-black text-amber-600 dark:text-amber-400">{{ $jumlahStatus['pending'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Perlu ditindaklanjuti</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <i class="fa-solid fa-clock"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Diterima</p>
                        <p class="mt-1 text-2xl font-black text-emerald-700 dark:text-emerald-400">{{ $jumlahStatus['diterima'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Akun wali dibuat otomatis</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-circle-check"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Ditolak</p>
                        <p class="mt-1 text-2xl font-black text-rose-700 dark:text-rose-400">{{ $jumlahStatus['ditolak'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Tidak lanjut ke seleksi</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </span>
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

        {{-- PENCARIAN & FILTER --}}
        <form method="GET" action="{{ route('admin.pendaftaran.index') }}"
            class="rounded-3xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
            <span id="statusAktif" x-text="filterStatus" class="hidden"></span>

            <div class="mb-4 flex flex-wrap items-center gap-3">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <h3 class="text-sm font-black text-slate-900 dark:text-white">Cari pendaftar</h3>
                    <p class="text-[10px] text-slate-400">Cari nama, nomor pendaftaran, NISN, sekolah, jenjang, atau wali.</p>
                </div>
                @if ($filterJenjang !== '')
                    <span
                        class="rounded-lg bg-amber-50 px-2.5 py-1 text-[10px] font-black text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                        Filter jenjang aktif
                    </span>
                @endif
                <span
                    class="rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    Menampilkan <span id="jumlah-terlihat">{{ $jumlahStatus['semua'] }}</span> dari
                    {{ $jumlahStatus['semua'] }}
                </span>
            </div>

            <div class="grid grid-cols-1 gap-3 lg:grid-cols-[1fr_auto] lg:items-center">
                <div class="relative">
                    <i
                        class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                    <input id="liveSearchInput" type="text" onkeyup="filterData()" placeholder="Ketik kata kunci..."
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-3 text-xs text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" @click="filterStatus = 'semua'; $nextTick(() => filterData())"
                        :class="filterStatus === 'semua'
                            ? 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900'
                            : 'bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400'"
                        class="rounded-xl px-3 py-2 text-[11px] font-bold transition">
                        Semua
                    </button>
                    <button type="button" @click="filterStatus = 'pending'; $nextTick(() => filterData())"
                        :class="filterStatus === 'pending'
                            ? 'bg-amber-500 text-white'
                            : 'bg-amber-50 text-amber-700 hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300'"
                        class="rounded-xl px-3 py-2 text-[11px] font-bold transition">
                        Pending
                    </button>
                    <button type="button" @click="filterStatus = 'diterima'; $nextTick(() => filterData())"
                        :class="filterStatus === 'diterima'
                            ? 'bg-emerald-600 text-white'
                            : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300'"
                        class="rounded-xl px-3 py-2 text-[11px] font-bold transition">
                        Diterima
                    </button>
                    <button type="button" @click="filterStatus = 'ditolak'; $nextTick(() => filterData())"
                        :class="filterStatus === 'ditolak'
                            ? 'bg-rose-600 text-white'
                            : 'bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300'"
                        class="rounded-xl px-3 py-2 text-[11px] font-bold transition">
                        Ditolak
                    </button>
                    <button type="button"
                        @click="filterStatus = 'semua'; document.getElementById('liveSearchInput').value = ''; const pilihan = document.getElementById('filterJenjang'); if (pilihan && pilihan.tagName === 'SELECT') { pilihan.value = ''; } $nextTick(() => filterData())"
                        title="Reset pencarian dan filter"
                        class="grid h-8 w-8 place-items-center rounded-xl border border-slate-200 text-slate-400 transition hover:text-slate-700 dark:border-slate-700 dark:hover:text-slate-200">
                        <i class="fa-solid fa-rotate-left text-xs"></i>
                    </button>
                </div>
            </div>

            <div
                class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 dark:border-slate-800 sm:grid-cols-[1fr_auto] sm:items-end">
                <div class="min-w-0">
                    <label for="filterJenjang"
                        class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Jenjang</label>

                    @if ($bisaFilterJenjang)
                        <select id="filterJenjang" name="jenjang"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 sm:max-w-sm">
                            <option value="">Semua jenjang</option>
                            @foreach ($daftarJenjang as $j)
                                <option value="{{ $j['slug'] }}" @selected($filterJenjang === $j['slug'])>
                                    {{ $j['kode'] }} — {{ $j['nama'] }}
                                </option>
                            @endforeach
                        </select>
                    @elseif (\App\Support\Akses::dibatasiJenjang(auth()->user()))
                        <div id="filterJenjang"
                            class="inline-flex items-center gap-2 rounded-xl border border-emerald-100 bg-emerald-50/70 px-3 py-2.5 text-[11px] font-bold text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <i class="fa-solid fa-lock"></i>
                            <span class="truncate">Jenjang: {{ \App\Support\Akses::namaJenjang(auth()->user()) }}</span>
                        </div>
                    @else
                        <div id="filterJenjang"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-[11px] font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <i class="fa-solid fa-layer-group"></i> Semua jenjang
                        </div>
                    @endif
                </div>

                @if ($bisaFilterJenjang)
                    <div class="flex items-center gap-2">
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                            <i class="fa-solid fa-filter"></i> Terapkan filter
                        </button>
                        @if ($filterJenjang !== '')
                            <a href="{{ route('admin.pendaftaran.index') }}"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2.5 text-[11px] font-bold text-slate-500 transition hover:text-slate-700 dark:border-slate-700 dark:text-slate-400">
                                <i class="fa-solid fa-rotate-left"></i> Reset
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </form>

        {{-- DAFTAR PENDAFTAR --}}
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
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">Daftar pendaftar</h3>
                        <p class="text-[10px] text-slate-400">Klik nama atau panah untuk melihat detail lengkap.</p>
                    </div>
                </div>
                <span
                    class="self-start rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300 sm:self-center">
                    {{ $bisaUbah ? 'Verifikasi tersedia' : 'Hanya membaca' }}
                </span>
            </div>

            {{-- MOBILE: KARTU --}}
            <div class="space-y-3 p-4 sm:hidden" id="mobileListContainer">
                @forelse ($pendaftar as $item)
                    @php
                        $statusMobile = strtolower($item->status_pendaftaran ?? 'pending');
                        $infoMobile = $statusInfo($statusMobile);
                        $santriTertaut = $item->santri_tertaut ?? null;
                        $alumniTertaut = $item->alumni_tertaut ?? null;
                        $keyword = implode(' ', [
                            $item->nama_lengkap, $item->no_pendaftaran, $item->nisn, $item->asal_sekolah,
                            $item->email, $item->nama_ortu_wali, $item->no_hp_aktif, $item->no_hp_ortu,
                            $item->jenjang_tujuan,
                        ]);
                    @endphp
                    <div class="rounded-2xl border border-slate-200/70 bg-slate-50/80 p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-800/50 searchable-item"
                        data-id="{{ $item->id }}" data-status="{{ $statusMobile }}"
                        data-keyword="{{ strtolower($keyword) }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                    {{ mb_strtoupper(mb_substr($item->nama_lengkap ?? '?', 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <button type="button"
                                        @click="detailDibuka = detailDibuka === {{ $item->id }} ? null : {{ $item->id }}"
                                        class="block max-w-[190px] truncate text-left text-sm font-black text-slate-900 hover:text-emerald-700 dark:text-white dark:hover:text-emerald-400">
                                        {{ $v($item->nama_lengkap) }}
                                    </button>
                                    <p class="mt-0.5 font-mono text-[10px] text-slate-400">{{ $v($item->no_pendaftaran) }}</p>
                                </div>
                            </div>
                            <span
                                class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $infoMobile['kelas'] }}">
                                <i class="fa-solid {{ $infoMobile['ikon'] }} text-[9px]"></i> {{ $infoMobile['label'] }}
                            </span>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            <span
                                class="rounded-lg bg-white px-2 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-900 dark:text-slate-300">
                                {{ $v($item->jenjang_tujuan) }}
                            </span>
                            <span
                                class="rounded-lg bg-white px-2 py-1 font-mono text-[10px] font-semibold text-slate-600 dark:bg-slate-900 dark:text-slate-300">
                                {{ $v($item->no_hp_aktif) }}
                            </span>
                            @if ($santriTertaut)
                                <span
                                    class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-2 py-1 text-[10px] font-bold text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">
                                    <i class="fa-solid fa-box-archive"></i>
                                    {{ $alumniTertaut ? 'Alumni '.$alumniTertaut->tahun_lulus : 'Santri aktif' }}
                                </span>
                            @endif
                        </div>

                        <div x-show="detailDibuka === {{ $item->id }}" x-cloak
                            class="mt-3 grid grid-cols-1 gap-2 border-t border-slate-200/70 pt-3 text-[11px] dark:border-slate-700/60">
                            <div><span class="font-bold text-slate-400">TTL: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($item->tempat_tanggal_lahir) }}</span></div>
                            <div><span class="font-bold text-slate-400">Domisili: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($item->alamat_domisili) }}</span></div>
                            <div><span class="font-bold text-slate-400">Wali: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($item->nama_ortu_wali) }} ({{ $v($item->no_hp_ortu) }})</span></div>
                            <div class="break-all"><span class="font-bold text-slate-400">Email: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($item->email) }}</span></div>
                            <div><span class="font-bold text-slate-400">Sekolah asal: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($item->asal_sekolah) }}</span></div>
                            <div><span class="font-bold text-slate-400">Alamat sekolah: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($item->alamat_sekolah) }}</span></div>
                            <div class="grid grid-cols-2 gap-2">
                                <div><span class="font-bold text-slate-400">NISN: </span><span class="font-mono text-slate-700 dark:text-slate-300">{{ $v($item->nisn) }}</span></div>
                                <div><span class="font-bold text-slate-400">Thn lulus: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($item->tahun_lulus) }}</span></div>
                            </div>
                        </div>

                        <div class="mt-3 space-y-2">
                            @if ($bisaUbah)
                                @if ($statusMobile === 'pending' || ! $item->status_pendaftaran)
                                    <form action="{{ route('admin.pendaftaran.verifikasi', $item->id) }}" method="POST"
                                        class="grid grid-cols-2 gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" name="status_pendaftaran" value="diterima"
                                            class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700">
                                            <i class="fa-solid fa-check"></i> Terima
                                        </button>
                                        <button type="submit" name="status_pendaftaran" value="ditolak"
                                            class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                                            <i class="fa-solid fa-xmark"></i> Tolak
                                        </button>
                                    </form>
                                @else
                                    <div
                                        class="rounded-xl bg-slate-100 py-2 text-center text-[11px] font-bold text-slate-400 dark:bg-slate-800">
                                        <i class="fa-solid fa-lock mr-1 text-[10px]"></i> Selesai diproses
                                    </div>
                                @endif

                                <div class="grid grid-cols-2 gap-2">
                                    <a href="{{ route('admin.pendaftaran.edit', $item->id) }}"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs font-bold text-amber-700 transition hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </a>
                                    @if ($santriTertaut)
                                        <span title="Data sudah menjadi arsip PPDB dan tidak bisa dihapus."
                                            class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-100 px-3 py-2.5 text-xs font-bold text-slate-500 dark:border-slate-700 dark:bg-slate-800">
                                            <i class="fa-solid fa-lock"></i> Arsip
                                        </span>
                                    @else
                                        <form action="{{ route('admin.pendaftaran.destroy', $item->id) }}" method="POST"
                                            onsubmit="return confirm('Hapus data pendaftaran ini secara permanen?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-rose-600 transition hover:bg-rose-50 dark:border-slate-700 dark:text-rose-400 dark:hover:bg-rose-500/10">
                                                <i class="fa-solid fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @else
                                <div
                                    class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-center text-[11px] font-bold text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                    <i class="fa-solid fa-eye mr-1"></i> Mode monitoring — hanya baca
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center text-xs italic text-slate-400 dark:text-slate-500">
                        Belum ada data pendaftaran.
                    </div>
                @endforelse
            </div>

            {{-- DESKTOP: TABEL --}}
            <div class="hidden overflow-x-auto custom-scrollbar sm:block">
                <table class="w-full min-w-[900px] border-collapse text-left text-xs">
                    <thead
                        class="bg-slate-50/90 text-[10px] uppercase tracking-wider text-slate-400 backdrop-blur dark:bg-slate-800/60">
                        <tr class="border-b border-slate-100 dark:border-slate-800">
                            <th class="px-4 py-3 font-extrabold">Pendaftar</th>
                            <th class="px-4 py-3 font-extrabold">Jenjang</th>
                            <th class="px-4 py-3 font-extrabold">Kontak wali</th>
                            <th class="px-4 py-3 font-extrabold">Sekolah asal</th>
                            <th class="px-4 py-3 text-center font-extrabold">Status</th>
                            <th class="px-4 py-3 text-right font-extrabold">Aksi</th>
                            <th class="w-10 px-3 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-slate-800 dark:text-slate-300"
                        id="desktopTableBody">
                        @forelse ($pendaftar as $item)
                            @php
                                $statusDesktop = strtolower($item->status_pendaftaran ?? 'pending');
                                $infoDesktop = $statusInfo($statusDesktop);
                                $santriTertaut = $item->santri_tertaut ?? null;
                                $alumniTertaut = $item->alumni_tertaut ?? null;
                                $keyword = implode(' ', [
                                    $item->nama_lengkap, $item->no_pendaftaran, $item->nisn, $item->asal_sekolah,
                                    $item->email, $item->nama_ortu_wali, $item->no_hp_aktif, $item->no_hp_ortu,
                                    $item->jenjang_tujuan,
                                ]);
                            @endphp
                            <tr class="transition hover:bg-emerald-50/40 dark:hover:bg-slate-800/40 searchable-item"
                                data-id="{{ $item->id }}" data-status="{{ $statusDesktop }}"
                                data-keyword="{{ strtolower($keyword) }}">
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                            {{ mb_strtoupper(mb_substr($item->nama_lengkap ?? '?', 0, 1)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <button type="button"
                                                @click="detailDibuka = detailDibuka === {{ $item->id }} ? null : {{ $item->id }}"
                                                class="block max-w-[240px] truncate text-left font-black text-slate-900 hover:text-emerald-700 hover:underline dark:text-white dark:hover:text-emerald-400">
                                                {{ $v($item->nama_lengkap) }}
                                            </button>
                                            <p class="mt-0.5 font-mono text-[10px] text-slate-400">{{ $v($item->no_pendaftaran) }}</p>
                                            @if ($santriTertaut)
                                                <span
                                                    class="mt-1 inline-flex items-center gap-1 rounded bg-indigo-50 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300"
                                                    title="{{ $alumniTertaut ? 'Sudah menjadi alumni '.$alumniTertaut->tahun_lulus : 'Sudah menjadi santri aktif' }}">
                                                    <i class="fa-solid fa-box-archive"></i> Arsip
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="px-4 py-3.5">
                                    <span
                                        class="inline-block rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        {{ $v($item->jenjang_tujuan) }}
                                    </span>
                                </td>

                                <td class="px-4 py-3.5">
                                    <p class="font-mono text-[11px] font-semibold">{{ $v($item->no_hp_aktif) }}</p>
                                    <p class="mt-0.5 max-w-[180px] truncate text-[10px] text-slate-400"
                                        title="{{ $v($item->email) }}">{{ $v($item->email) }}</p>
                                </td>

                                <td class="px-4 py-3.5">
                                    <p class="max-w-[180px] truncate" title="{{ $v($item->asal_sekolah) }}">
                                        {{ $v($item->asal_sekolah) }}
                                    </p>
                                    <p class="mt-0.5 text-[10px] text-slate-400">NISN {{ $v($item->nisn) }}</p>
                                </td>

                                <td class="px-4 py-3.5 text-center">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $infoDesktop['kelas'] }}">
                                        <i class="fa-solid {{ $infoDesktop['ikon'] }} text-[9px]"></i>
                                        {{ $infoDesktop['label'] }}
                                    </span>
                                </td>

                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        @if ($bisaUbah)
                                            @if ($statusDesktop === 'pending' || ! $item->status_pendaftaran)
                                                <form action="{{ route('admin.pendaftaran.verifikasi', $item->id) }}"
                                                    method="POST" class="inline-flex gap-1.5">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" name="status_pendaftaran" value="diterima"
                                                        class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[10px] font-bold text-white transition hover:bg-emerald-700">
                                                        <i class="fa-solid fa-check"></i> Terima
                                                    </button>
                                                    <button type="submit" name="status_pendaftaran" value="ditolak"
                                                        class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                                        <i class="fa-solid fa-xmark"></i> Tolak
                                                    </button>
                                                </form>
                                            @endif

                                            <a href="{{ route('admin.pendaftaran.edit', $item->id) }}"
                                                class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1.5 text-[10px] font-bold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300">
                                                <i class="fa-solid fa-pen"></i> Edit
                                            </a>

                                            @if ($santriTertaut)
                                                <span title="Data sudah menjadi arsip PPDB dan tidak bisa dihapus."
                                                    class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1.5 text-[10px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                                    <i class="fa-solid fa-lock"></i> Arsip
                                                </span>
                                            @else
                                                <form action="{{ route('admin.pendaftaran.destroy', $item->id) }}"
                                                    method="POST" class="inline-block"
                                                    onsubmit="return confirm('Hapus data pendaftaran ini secara permanen?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                                        <i class="fa-solid fa-trash"></i> Hapus
                                                    </button>
                                                </form>
                                            @endif
                                        @else
                                            <span class="text-[10px] font-bold text-slate-400">
                                                <i class="fa-solid fa-eye mr-1"></i> Hanya baca
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-3 py-3.5 text-center">
                                    <button type="button"
                                        @click="detailDibuka = detailDibuka === {{ $item->id }} ? null : {{ $item->id }}"
                                        :aria-expanded="detailDibuka === {{ $item->id }} ? 'true' : 'false'"
                                        aria-label="Lihat detail singkat"
                                        class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-emerald-600 dark:hover:bg-slate-800 dark:hover:text-emerald-400">
                                        <i class="fa-solid fa-chevron-down transition-transform duration-200"
                                            :class="detailDibuka === {{ $item->id }} ? 'rotate-180' : ''"></i>
                                    </button>
                                </td>
                            </tr>

                            {{-- BARIS DETAIL --}}
                            <tr x-show="detailDibuka === {{ $item->id }}" x-cloak
                                class="bg-slate-50/80 dark:bg-slate-800/50">
                                <td colspan="{{ $jumlahKolom }}" class="px-5 py-4">
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Tempat, tanggal lahir</p>
                                            <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($item->tempat_tanggal_lahir) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Alamat domisili</p>
                                            <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($item->alamat_domisili) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Nama orang tua / wali</p>
                                            <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($item->nama_ortu_wali) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">No. HP orang tua</p>
                                            <p class="mt-1 font-mono text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($item->no_hp_ortu) }}</p>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Email orang tua / wali (akun login)</p>
                                            <p class="mt-1 break-all text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($item->email) }}</p>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Alamat sekolah asal</p>
                                            <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($item->alamat_sekolah) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Tahun lulus</p>
                                            <p class="mt-1 text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($item->tahun_lulus) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">NISN</p>
                                            <p class="mt-1 font-mono text-[11px] font-semibold text-slate-700 dark:text-slate-300">{{ $v($item->nisn) }}</p>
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
                                    <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">Belum ada pendaftaran</p>
                                    <p class="mt-1 text-[11px] text-slate-400">Data calon santri belum tersedia.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PESAN KOSONG HASIL PENCARIAN --}}
            <div id="noResultFound"
                class="hidden border-t border-slate-100 px-5 py-12 text-center text-xs text-slate-400 dark:border-slate-800 dark:text-slate-500">
                <i class="fa-regular fa-face-frown mb-2 block text-2xl text-slate-300 dark:text-slate-600"></i>
                <p class="font-bold">Pendaftar yang dicari tidak ditemukan.</p>
                <p class="mt-1">Coba kata kunci lain atau ubah filter status.</p>
            </div>
        </section>
    </div>

    <script>
        function filterData() {
            const input = document.getElementById('liveSearchInput').value.toLowerCase().trim();
            const penandaStatus = document.getElementById('statusAktif');
            const statusAktif = penandaStatus ? penandaStatus.textContent.trim() : 'semua';
            const items = document.querySelectorAll('.searchable-item');
            const ditemukan = new Set();

            items.forEach(function (item) {
                const keyword = (item.getAttribute('data-keyword') || '').toLowerCase();
                const status = item.getAttribute('data-status') || 'pending';
                const cocok = keyword.includes(input) && (statusAktif === 'semua' || status === statusAktif);

                item.style.display = cocok ? '' : 'none';
                if (cocok) {
                    ditemukan.add(item.getAttribute('data-id'));
                }
            });

            const penandaJumlah = document.getElementById('jumlah-terlihat');
            if (penandaJumlah) {
                penandaJumlah.textContent = ditemukan.size;
            }

            const noResult = document.getElementById('noResultFound');
            if (noResult) {
                if (ditemukan.size === 0 && items.length > 0) {
                    noResult.classList.remove('hidden');
                } else {
                    noResult.classList.add('hidden');
                }
            }
        }
    </script>
@endsection
