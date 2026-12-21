@extends('layouts.admin')

@section('title', 'Verifikasi PPDB - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $user = auth()->user();
        $bisaUbah = $user->bisa('pendaftaran.ubah');
        $bisaLihatSantri = $user->bisa('santri.lihat');
        $bisaLihatAlumni = $user->bisa('alumni.lihat');
        $bolehDetailSantri = fn ($santri) => $santri && $bisaLihatSantri
            && \App\Support\Akses::cocokJenjang($user, $santri->jenjang_pendidikan);
        $bolehDetailAlumni = function ($alumni, $santri = null) use ($bisaLihatAlumni, $user) {
            if (! $alumni || ! $bisaLihatAlumni) {
                return false;
            }

            return \App\Support\Akses::cocokJenjang($user, $alumni->jenjang ?? $santri?->jenjang_pendidikan);
        };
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

        $statusSantriInfo = function ($key) {
            return match ($key) {
                'lulus' => [
                    'label' => 'Lulus',
                    'kelas' => 'bg-emerald-600 text-white',
                    'ikon' => 'fa-graduation-cap',
                ],
                'keluar' => [
                    'label' => 'Keluar',
                    'kelas' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
                    'ikon' => 'fa-user-slash',
                ],
                'arsip' => [
                    'label' => 'Diarsipkan',
                    'kelas' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                    'ikon' => 'fa-box-archive',
                ],
                default => [
                    'label' => 'Aktif',
                    'kelas' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20',
                    'ikon' => 'fa-circle-check',
                ],
            };
        };

        $jkLabel = fn ($kode) => \App\Models\Santri::JENIS_KELAMIN[$kode] ?? '-';
        $hubunganLabel = fn ($kode) => match (strtolower((string) $kode)) {
            'ayah' => 'Ayah',
            'ibu' => 'Ibu',
            'wali' => 'Wali',
            default => '-',
        };
        $waLink = function ($nomor) {
            $digit = preg_replace('/\D+/', '', (string) $nomor);
            if ($digit === '') {
                return null;
            }
            if (str_starts_with($digit, '0')) {
                $digit = '62'.substr($digit, 1);
            }

            return 'https://wa.me/'.$digit;
        };

        $jumlahStatus = ['semua' => $pendaftar->count(), 'pending' => 0, 'diterima' => 0, 'ditolak' => 0];
        foreach ($pendaftar as $item) {
            $kunci = strtolower($item->status_pendaftaran ?? 'pending');
            if (isset($jumlahStatus[$kunci])) {
                $jumlahStatus[$kunci]++;
            }
        }
        $jumlahArsip = $pendaftar->filter(fn ($item) => (bool) $item->santri_tertaut)->count();
        $jumlahKolom = 6;

        $labelJenjangAktif = $filterJenjang !== ''
            ? (collect($daftarJenjang)->firstWhere('slug', $filterJenjang)['kode'] ?? $filterJenjang)
            : null;
    @endphp

    <div class="w-full space-y-5 pb-8"
        x-data="{ detailDibuka: null, filterStatus: 'semua', resetFilter() { this.filterStatus = 'semua'; const input = document.getElementById('liveSearchInput'); if (input) { input.value = ''; } const select = document.getElementById('filterJenjang'); if (select && select.tagName === 'SELECT') { select.value = ''; } this.$nextTick(() => filterData()); } }">

        {{-- HERO --}}
        <section class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6 lg:px-8 lg:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex items-start gap-4">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-user-check"></i>
                    </span>
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-file-signature"></i> Modul Seleksi
                        </span>
                        <h1 class="mt-2 text-xl font-black leading-tight tracking-tight sm:text-2xl lg:text-3xl">Verifikasi PPDB</h1>
                        <p class="mt-1.5 max-w-2xl text-[11px] leading-relaxed text-emerald-100/80 sm:text-xs">
                            Kelola dan verifikasi calon santri masuk. Pendaftar yang diterima otomatis dibuatkan akun wali
                            dan datanya diselaraskan dengan Data Santri.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3.5 py-2 text-[11px] font-bold text-white ring-1 ring-white/20">
                        <i class="fa-solid fa-users text-emerald-200"></i>
                        {{ $jumlahStatus['semua'] }} pendaftar
                        @if ($filterJenjang !== '')
                            <span class="text-emerald-200">/ {{ $totalSemua }} total</span>
                        @endif
                    </span>
                    <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3.5 py-2 text-[11px] font-bold text-white/90 ring-1 ring-white/20">
                        <i class="fa-solid {{ $bisaUbah ? 'fa-user-shield' : 'fa-eye' }} text-emerald-200"></i>
                        {{ $bisaUbah ? 'Mode verifikasi' : 'Mode monitoring — hanya baca' }}
                    </span>
                    @if ($bisaLihatSantri)
                        <a href="{{ route('admin.santri.index') }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-3.5 py-2 text-[11px] font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-4 focus:ring-white/20">
                            <i class="fa-solid fa-user-graduate"></i> Data Santri
                        </a>
                    @endif
                </div>
            </div>
        </section>

        {{-- RINGKASAN --}}
        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total pendaftar</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $jumlahStatus['semua'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">
                            {{ $jumlahArsip }} arsip tertaut • {{ $totalSemua }} total data
                        </p>
                    </div>
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20">
                        <i class="fa-solid fa-address-book"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Menunggu verifikasi</p>
                        <p class="mt-1 text-2xl font-black text-amber-600 dark:text-amber-400">{{ $jumlahStatus['pending'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Perlu ditindaklanjuti</p>
                    </div>
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/20">
                        <i class="fa-solid fa-clock"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Diterima</p>
                        <p class="mt-1 text-2xl font-black text-emerald-700 dark:text-emerald-400">{{ $jumlahStatus['diterima'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Akun wali &amp; data santri dibuat</p>
                    </div>
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20">
                        <i class="fa-solid fa-circle-check"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Ditolak</p>
                        <p class="mt-1 text-2xl font-black text-rose-700 dark:text-rose-400">{{ $jumlahStatus['ditolak'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Tidak lanjut ke seleksi</p>
                    </div>
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-rose-100 dark:bg-rose-500/10 dark:text-rose-400 dark:ring-rose-500/20">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </span>
                </div>
            </div>
        </section>

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div class="flex flex-col gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300 sm:flex-row sm:items-center sm:justify-between">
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
            <div class="flex items-center gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-triangle-exclamation text-sm text-rose-600 dark:text-rose-400"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- PENCARIAN & FILTER (ringkas) --}}
        <form method="GET" action="{{ route('admin.pendaftaran.index') }}"
            class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <span id="statusAktif" x-text="filterStatus" class="hidden"></span>

            <div class="flex flex-col gap-2 lg:flex-row lg:items-center">
                <div class="relative min-w-0 flex-1">
                    <label for="liveSearchInput" class="sr-only">Cari pendaftar</label>
                    <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-400"></i>
                    <input id="liveSearchInput" type="text" onkeyup="filterData()"
                        placeholder="Cari nama, NIS, no. pendaftaran, wali, sekolah..."
                        class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-8 pr-3 text-[11px] font-semibold text-slate-700 transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" @click="filterStatus = 'semua'; $nextTick(() => filterData())"
                        :class="filterStatus === 'semua'
                            ? 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900'
                            : 'bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400'"
                        class="h-10 rounded-xl px-3 text-[11px] font-bold transition">
                        Semua
                    </button>
                    <button type="button" @click="filterStatus = 'pending'; $nextTick(() => filterData())"
                        :class="filterStatus === 'pending'
                            ? 'bg-amber-500 text-white'
                            : 'bg-amber-50 text-amber-700 hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300'"
                        class="h-10 rounded-xl px-3 text-[11px] font-bold transition">
                        Pending
                    </button>
                    <button type="button" @click="filterStatus = 'diterima'; $nextTick(() => filterData())"
                        :class="filterStatus === 'diterima'
                            ? 'bg-emerald-600 text-white'
                            : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300'"
                        class="h-10 rounded-xl px-3 text-[11px] font-bold transition">
                        Diterima
                    </button>
                    <button type="button" @click="filterStatus = 'ditolak'; $nextTick(() => filterData())"
                        :class="filterStatus === 'ditolak'
                            ? 'bg-rose-600 text-white'
                            : 'bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300'"
                        class="h-10 rounded-xl px-3 text-[11px] font-bold transition">
                        Ditolak
                    </button>
                </div>

                @if ($bisaFilterJenjang)
                    <div class="relative w-full lg:w-44 lg:shrink-0">
                        <label for="filterJenjang" class="sr-only">Jenjang</label>
                        <i class="fa-solid fa-layer-group pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-400"></i>
                        <select id="filterJenjang" name="jenjang"
                            class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-8 pr-7 text-[11px] font-semibold text-slate-700 transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                            <option value="">Semua Jenjang</option>
                            @foreach ($daftarJenjang as $j)
                                <option value="{{ $j['slug'] }}" @selected($filterJenjang === $j['slug'])>
                                    {{ $j['kode'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @elseif (\App\Support\Akses::dibatasiJenjang($user))
                    <div id="filterJenjang"
                        class="flex h-10 w-full items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 text-[11px] font-bold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300 lg:w-44 lg:shrink-0">
                        <i class="fa-solid fa-lock text-[10px]"></i>
                        <span class="truncate">Jenjang: {{ \App\Support\Akses::namaJenjang($user) }}</span>
                    </div>
                @else
                    <div id="filterJenjang"
                        class="flex h-10 w-full items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 text-[11px] font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 lg:w-44 lg:shrink-0">
                        <i class="fa-solid fa-layer-group text-[10px]"></i>
                        <span class="truncate">Semua Jenjang</span>
                    </div>
                @endif

                <div class="flex items-center gap-2 lg:shrink-0">
                    @if ($filterJenjang !== '')
                        <a href="{{ route('admin.pendaftaran.index') }}" title="Reset filter" aria-label="Reset filter"
                            class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-slate-200 text-slate-500 transition hover:border-emerald-300 hover:bg-emerald-50/50 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                            <i class="fa-solid fa-rotate-left text-[11px]"></i>
                        </a>
                    @else
                        <button type="button" @click="resetFilter()" title="Reset pencarian dan filter"
                            aria-label="Reset pencarian dan filter"
                            class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-slate-200 text-slate-500 transition hover:border-emerald-300 hover:bg-emerald-50/50 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                            <i class="fa-solid fa-rotate-left text-[11px]"></i>
                        </button>
                    @endif
                    @if ($bisaFilterJenjang)
                        <button type="submit"
                            class="inline-flex h-10 flex-1 items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-4 text-[11px] font-black text-white transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-500/20 lg:flex-none">
                            <i class="fa-solid fa-filter text-[10px]"></i> Terapkan
                        </button>
                    @endif
                </div>
            </div>

            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2 text-[10px] font-bold text-slate-500 dark:border-slate-800 dark:text-slate-400">
                <span class="inline-flex flex-wrap items-center gap-1.5">
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid fa-users text-[8px]"></i>
                        Menampilkan <span id="jumlah-terlihat">{{ $jumlahStatus['semua'] }}</span> dari
                        {{ $jumlahStatus['semua'] }}
                    </span>
                    @if ($filterJenjang !== '')
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                            <i class="fa-solid fa-filter text-[8px]"></i> Jenjang: {{ $labelJenjangAktif }}
                        </span>
                    @endif
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-link text-[8px] text-emerald-600 dark:text-emerald-400"></i>
                    {{ $jumlahArsip }} arsip PPDB tertaut Data Santri
                </span>
            </div>
        </form>

        {{-- DAFTAR PENDAFTAR --}}
        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                        <i class="fa-solid fa-table-list"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">Daftar pendaftar</h3>
                        <p class="text-[10px] text-slate-400">Data pendaftar tertaut mengikuti Data Santri. Gunakan tombol Aksi untuk detail &amp; tindakan.</p>
                    </div>
                </div>
                <span class="self-start rounded-full bg-emerald-50 px-3 py-1 text-[10px] font-black text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20 sm:self-center">
                    {{ $bisaUbah ? 'Verifikasi tersedia' : 'Hanya membaca' }}
                </span>
            </div>

            {{-- MOBILE: KARTU --}}
            <div class="space-y-3 p-4 lg:hidden" id="mobileListContainer">
                @forelse ($pendaftar as $item)
                    @php
                        $statusMobile = strtolower($item->status_pendaftaran ?? 'pending');
                        $infoMobile = $statusInfo($statusMobile);
                        $profil = $item->profil ?? [];
                        $santriTertaut = $item->santri_tertaut ?? null;
                        $alumniTertaut = $item->alumni_tertaut ?? null;
                        $infoSantri = $santriTertaut ? $statusSantriInfo($profil['status_key'] ?? 'aktif') : null;
                        $keyword = implode(' ', array_filter([
                            $profil['nama_lengkap'] ?? '', $item->no_pendaftaran, $profil['nisn'] ?? '',
                            $profil['asal_sekolah'] ?? '', $profil['email_wali'] ?? '', $profil['nama_wali'] ?? '',
                            $profil['no_hp'] ?? '', $profil['no_hp_wali'] ?? '', $profil['jenjang'] ?? '',
                            $profil['jenjang_kode'] ?? '', $profil['nomor_induk'] ?? '', $profil['kelas'] ?? '',
                            $profil['email_santri'] ?? '',
                        ]));
                    @endphp
                    <article class="rounded-2xl border border-slate-200/70 bg-slate-50/80 p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-800/50 searchable-item"
                        data-id="{{ $item->id }}" data-status="{{ $statusMobile }}"
                        data-keyword="{{ mb_strtolower($keyword) }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                    {{ mb_strtoupper(mb_substr($profil['nama_lengkap'] ?? '?', 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    @if ($bolehDetailSantri($santriTertaut))
                                        <a href="{{ route('admin.santri.detail', $santriTertaut->id) }}"
                                            class="block max-w-[190px] truncate text-left text-sm font-black text-slate-900 hover:text-emerald-700 hover:underline dark:text-white dark:hover:text-emerald-300">
                                            {{ $v($profil['nama_lengkap'] ?? '') }}
                                        </a>
                                    @else
                                        <button type="button"
                                            @click="detailDibuka = detailDibuka === {{ $item->id }} ? null : {{ $item->id }}"
                                            class="block max-w-[190px] truncate text-left text-sm font-black text-slate-900 hover:text-emerald-700 dark:text-white dark:hover:text-emerald-300">
                                            {{ $v($profil['nama_lengkap'] ?? '') }}
                                        </button>
                                    @endif
                                    <p class="mt-0.5 font-mono text-[10px] text-slate-400">{{ $v($item->no_pendaftaran) }}</p>
                                </div>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $infoMobile['kelas'] }}">
                                <i class="fa-solid {{ $infoMobile['ikon'] }} text-[9px]"></i> {{ $infoMobile['label'] }}
                            </span>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            <span class="rounded-lg bg-white px-2 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-900 dark:text-slate-300">
                                {{ $v($profil['jenjang_kode'] ?? '') }}
                            </span>
                            @if (filled($profil['kelas'] ?? null))
                                <span class="rounded-lg bg-white px-2 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-900 dark:text-slate-300">
                                    Kelas {{ $profil['kelas'] }}
                                </span>
                            @endif
                            @if ($santriTertaut)
                                <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                    <i class="fa-solid fa-link text-[8px]"></i>
                                    {{ $alumniTertaut ? 'Alumni '.($alumniTertaut->tahun_lulus ?? '') : 'Santri' }}
                                    @if (filled($profil['nomor_induk'] ?? null))
                                        · {{ $profil['nomor_induk'] }}
                                    @endif
                                </span>
                                <span class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[10px] font-bold {{ $infoSantri['kelas'] }}">
                                    <i class="fa-solid {{ $infoSantri['ikon'] }} text-[8px]"></i> {{ $infoSantri['label'] }}
                                </span>
                            @endif
                        </div>

                        <div class="mt-3 grid grid-cols-2 gap-2 text-[10px]">
                            <div class="rounded-xl border border-emerald-100/80 bg-white px-3 py-2 dark:border-emerald-500/15 dark:bg-slate-900/70">
                                <p class="font-black uppercase tracking-wider text-slate-400">No. HP Santri</p>
                                <p class="mt-0.5 font-mono font-bold text-slate-800 dark:text-slate-100">{{ $v($profil['no_hp'] ?? '') }}</p>
                            </div>
                            <div class="rounded-xl border border-emerald-100/80 bg-white px-3 py-2 dark:border-emerald-500/15 dark:bg-slate-900/70">
                                <p class="font-black uppercase tracking-wider text-slate-400">Wali</p>
                                <p class="mt-0.5 truncate font-bold text-slate-800 dark:text-slate-100">{{ $v($profil['nama_wali'] ?? '') }}</p>
                            </div>
                            <div class="rounded-xl border border-emerald-100/80 bg-white px-3 py-2 dark:border-emerald-500/15 dark:bg-slate-900/70">
                                <p class="font-black uppercase tracking-wider text-slate-400">HP Wali</p>
                                <p class="mt-0.5 font-mono font-bold text-slate-800 dark:text-slate-100">{{ $v($profil['no_hp_wali'] ?? '') }}</p>
                            </div>
                            <div class="rounded-xl border border-emerald-100/80 bg-white px-3 py-2 dark:border-emerald-500/15 dark:bg-slate-900/70">
                                <p class="font-black uppercase tracking-wider text-slate-400">Sekolah Asal</p>
                                <p class="mt-0.5 truncate font-bold text-slate-800 dark:text-slate-100">{{ $v($profil['asal_sekolah'] ?? '') }}</p>
                            </div>
                        </div>

                        <div x-show="detailDibuka === {{ $item->id }}" x-cloak
                            class="mt-3 space-y-2 border-t border-slate-200/70 pt-3 text-[11px] dark:border-slate-700/60">
                            <div class="grid grid-cols-1 gap-2">
                                <div><span class="font-bold text-slate-400">Jenis Kelamin: </span><span class="text-slate-700 dark:text-slate-300">{{ $jkLabel($profil['jenis_kelamin'] ?? null) }}</span></div>
                                <div><span class="font-bold text-slate-400">TTL: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($profil['tempat_tanggal_lahir'] ?? '') }}</span></div>
                                <div class="break-all"><span class="font-bold text-slate-400">Email Santri: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($profil['email_santri'] ?? '') }}</span></div>
                                <div><span class="font-bold text-slate-400">Alamat: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($profil['alamat'] ?? '') }}</span></div>
                                <div><span class="font-bold text-slate-400">Hubungan Wali: </span><span class="text-slate-700 dark:text-slate-300">{{ $hubunganLabel($profil['hubungan_wali'] ?? '') }}</span></div>
                                <div><span class="font-bold text-slate-400">Pekerjaan Wali: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($profil['pekerjaan_wali'] ?? '') }}</span></div>
                                <div class="break-all"><span class="font-bold text-slate-400">Email Wali: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($profil['email_wali'] ?? '') }}</span></div>
                                <div><span class="font-bold text-slate-400">Alamat Sekolah: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($profil['alamat_sekolah'] ?? '') }}</span></div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div><span class="font-bold text-slate-400">NISN: </span><span class="font-mono text-slate-700 dark:text-slate-300">{{ $v($profil['nisn'] ?? '') }}</span></div>
                                    <div><span class="font-bold text-slate-400">Thn lulus: </span><span class="text-slate-700 dark:text-slate-300">{{ $v($profil['tahun_lulus'] ?? '') }}</span></div>
                                </div>
                            </div>
                            @if ($bolehDetailSantri($santriTertaut) || $bolehDetailAlumni($alumniTertaut, $santriTertaut))
                                <div class="flex flex-wrap gap-2 pt-1">
                                    @if ($bolehDetailSantri($santriTertaut))
                                        <a href="{{ route('admin.santri.detail', $santriTertaut->id) }}"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-3 py-1.5 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                            <i class="fa-solid fa-user-graduate"></i> Lihat Data Santri
                                        </a>
                                    @endif
                                    @if ($bolehDetailAlumni($alumniTertaut, $santriTertaut))
                                        <a href="{{ route('admin.alumni.show', $alumniTertaut) }}"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-[10px] font-black text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            <i class="fa-solid fa-graduation-cap"></i> Data Alumni
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="mt-3 space-y-2">
                            @if ($bisaUbah)
                                @if (($statusMobile === 'pending' || ! $item->status_pendaftaran) && ! $santriTertaut)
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
                                <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-center text-[11px] font-bold text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                    <i class="fa-solid fa-eye mr-1"></i> Mode monitoring — hanya baca
                                </div>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="py-12 text-center text-xs italic text-slate-400 dark:text-slate-500">
                        Belum ada data pendaftaran.
                    </div>
                @endforelse
            </div>

            {{-- DESKTOP: TABEL --}}
            <div class="hidden overflow-x-auto custom-scrollbar lg:block">
                <table class="w-full min-w-[960px] border-collapse text-left text-xs">
                    <thead class="bg-slate-50/90 text-[10px] uppercase tracking-wider text-slate-400 dark:bg-slate-800/60">
                        <tr class="border-b border-slate-100 dark:border-slate-800">
                            <th class="px-4 py-3 font-extrabold">Pendaftar</th>
                            <th class="px-4 py-3 font-extrabold">Jenjang</th>
                            <th class="px-4 py-3 font-extrabold">Kontak Wali</th>
                            <th class="px-4 py-3 font-extrabold">Sekolah Asal</th>
                            <th class="px-4 py-3 text-center font-extrabold">Status</th>
                            <th class="px-4 py-3 text-right font-extrabold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-middle text-slate-700 dark:divide-slate-800 dark:text-slate-300"
                        id="desktopTableBody">
                        @forelse ($pendaftar as $item)
                            @php
                                $statusDesktop = strtolower($item->status_pendaftaran ?? 'pending');
                                $infoDesktop = $statusInfo($statusDesktop);
                                $profil = $item->profil ?? [];
                                $santriTertaut = $item->santri_tertaut ?? null;
                                $alumniTertaut = $item->alumni_tertaut ?? null;
                                $infoSantri = $santriTertaut ? $statusSantriInfo($profil['status_key'] ?? 'aktif') : null;
                                $waWali = $waLink($profil['no_hp_wali'] ?? null);
                                $punyaAksi = $bisaUbah
                                    || $bolehDetailSantri($santriTertaut)
                                    || $bolehDetailAlumni($alumniTertaut, $santriTertaut);
                                $keyword = implode(' ', array_filter([
                                    $profil['nama_lengkap'] ?? '', $item->no_pendaftaran, $profil['nisn'] ?? '',
                                    $profil['asal_sekolah'] ?? '', $profil['email_wali'] ?? '', $profil['nama_wali'] ?? '',
                                    $profil['no_hp'] ?? '', $profil['no_hp_wali'] ?? '', $profil['jenjang'] ?? '',
                                    $profil['jenjang_kode'] ?? '', $profil['nomor_induk'] ?? '', $profil['kelas'] ?? '',
                                    $profil['email_santri'] ?? '',
                                ]));
                            @endphp
                            <tr class="transition hover:bg-emerald-50/40 dark:hover:bg-slate-800/40 searchable-item"
                                data-id="{{ $item->id }}" data-status="{{ $statusDesktop }}"
                                data-keyword="{{ mb_strtolower($keyword) }}">
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                            {{ mb_strtoupper(mb_substr($profil['nama_lengkap'] ?? '?', 0, 1)) }}
                                        </span>
                                        <div class="min-w-0">
                                            @if ($bolehDetailSantri($santriTertaut))
                                                <a href="{{ route('admin.santri.detail', $santriTertaut->id) }}"
                                                    title="Lihat Data Santri"
                                                    class="block max-w-[240px] truncate text-left font-black text-slate-900 hover:text-emerald-700 hover:underline dark:text-white dark:hover:text-emerald-300">
                                                    {{ $v($profil['nama_lengkap'] ?? '') }}
                                                </a>
                                            @else
                                                <span class="block max-w-[240px] truncate text-left font-black text-slate-900 dark:text-white">
                                                    {{ $v($profil['nama_lengkap'] ?? '') }}
                                                </span>
                                            @endif
                                            <p class="mt-0.5 font-mono text-[10px] text-slate-400">{{ $v($item->no_pendaftaran) }}</p>
                                            @if ($santriTertaut)
                                                <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[9px] font-black uppercase tracking-wide text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20"
                                                    title="{{ $alumniTertaut ? 'Sudah menjadi alumni '.$alumniTertaut->tahun_lulus : 'Sudah tertaut Data Santri' }}">
                                                    <i class="fa-solid fa-link text-[8px]"></i>
                                                    {{ $alumniTertaut ? 'Alumni '.($alumniTertaut->tahun_lulus ?? '') : 'Santri' }}
                                                    @if (filled($profil['nomor_induk'] ?? null))
                                                        · {{ $profil['nomor_induk'] }}
                                                    @endif
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="px-4 py-3.5">
                                    <span class="inline-block rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                        title="{{ $profil['jenjang'] ?? '' }}">
                                        {{ $v($profil['jenjang_kode'] ?? '') }}
                                    </span>
                                    @if (filled($profil['kelas'] ?? null))
                                        <p class="mt-1 text-[10px] font-semibold text-slate-400">Kelas {{ $profil['kelas'] }}</p>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5">
                                    <p class="max-w-[180px] truncate text-[11px] font-bold text-slate-700 dark:text-slate-200"
                                        title="{{ $profil['nama_wali'] ?? '' }}">{{ $v($profil['nama_wali'] ?? '') }}</p>
                                    @if ($waWali)
                                        <a href="{{ $waWali }}" target="_blank" rel="noopener noreferrer"
                                            class="mt-0.5 inline-flex items-center gap-1 font-mono text-[10px] font-semibold text-emerald-700 hover:underline dark:text-emerald-300">
                                            <i class="fa-brands fa-whatsapp text-[10px]"></i> {{ $v($profil['no_hp_wali'] ?? '') }}
                                        </a>
                                    @else
                                        <p class="mt-0.5 font-mono text-[10px] font-semibold text-slate-500">{{ $v($profil['no_hp_wali'] ?? '') }}</p>
                                    @endif
                                    <p class="mt-0.5 max-w-[180px] truncate text-[10px] text-slate-400"
                                        title="{{ $profil['email_wali'] ?? '' }}">{{ $v($profil['email_wali'] ?? '') }}</p>
                                </td>

                                <td class="px-4 py-3.5">
                                    <p class="max-w-[180px] truncate" title="{{ $profil['asal_sekolah'] ?? '' }}">
                                        {{ $v($profil['asal_sekolah'] ?? '') }}
                                    </p>
                                    <p class="mt-0.5 text-[10px] text-slate-400">NISN {{ $v($profil['nisn'] ?? '') }}</p>
                                </td>

                                <td class="px-4 py-3.5 text-center">
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $infoDesktop['kelas'] }}">
                                            <i class="fa-solid {{ $infoDesktop['ikon'] }} text-[9px]"></i>
                                            {{ $infoDesktop['label'] }}
                                        </span>
                                        @if ($santriTertaut)
                                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[9px] font-black {{ $infoSantri['kelas'] }}">
                                                <i class="fa-solid {{ $infoSantri['ikon'] }} text-[8px]"></i> {{ $infoSantri['label'] }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-4 py-3.5 text-right">
                                    @if ($punyaAksi)
                                        <button type="button" data-tombol-ppdb
                                            onclick="toggleMenuPpdb(event, '{{ $item->id }}')"
                                            aria-haspopup="true" aria-expanded="false"
                                            aria-label="Buka menu aksi {{ $profil['nama_lengkap'] ?? '' }}"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[10px] font-black text-slate-600 shadow-sm transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-emerald-500/40 dark:hover:text-emerald-300">
                                            Aksi <i class="fa-solid fa-chevron-down text-[8px]"></i>
                                        </button>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-xl bg-slate-100 px-3 py-2 text-[10px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                            <i class="fa-solid fa-eye text-[9px]"></i> Hanya baca
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $jumlahKolom }}" class="px-5 py-14 text-center">
                                    <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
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

    {{-- MENU AKSI FLOATING PPDB (SATU PER PENDAFTAR) --}}
    @foreach ($pendaftar as $item)
        @php
            $mProfil = $item->profil ?? [];
            $mSantri = $item->santri_tertaut ?? null;
            $mAlumni = $item->alumni_tertaut ?? null;
            $mStatus = strtolower($item->status_pendaftaran ?? 'pending');
            $mBisaVerifikasi = $bisaUbah
                && ($mStatus === 'pending' || ! $item->status_pendaftaran)
                && ! $mSantri;
        @endphp
        <div id="ppdb-aksi-{{ $item->id }}" data-menu-ppdb role="menu"
            aria-label="Aksi pendaftar {{ $mProfil['nama_lengkap'] ?? '' }}"
            class="fixed z-[90] hidden w-60 overflow-hidden rounded-2xl border border-slate-200 bg-white py-1.5 shadow-2xl shadow-slate-900/20 dark:border-slate-700 dark:bg-slate-900">
            <div class="border-b border-slate-100 px-3.5 py-2.5 dark:border-slate-800">
                <p class="truncate text-[11px] font-black text-slate-800 dark:text-slate-100">
                    {{ $v($mProfil['nama_lengkap'] ?? '') }}
                </p>
                <p class="mt-0.5 font-mono text-[9px] text-slate-400">{{ $item->no_pendaftaran }}</p>
            </div>

            @if ($mBisaVerifikasi)
                <form action="{{ route('admin.pendaftaran.verifikasi', $item->id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" name="status_pendaftaran" value="diterima" role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-50 dark:text-emerald-300 dark:hover:bg-emerald-500/10">
                        <i class="fa-solid fa-check w-4 text-center text-[10px]"></i> Terima Pendaftar
                    </button>
                </form>
                <form action="{{ route('admin.pendaftaran.verifikasi', $item->id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" name="status_pendaftaran" value="ditolak" role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-[11px] font-bold text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10">
                        <i class="fa-solid fa-xmark w-4 text-center text-[10px]"></i> Tolak Pendaftar
                    </button>
                </form>
                <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
            @endif

            @if ($bolehDetailSantri($mSantri))
                <a href="{{ route('admin.santri.detail', $mSantri->id) }}" role="menuitem"
                    class="flex items-center gap-2.5 px-3.5 py-2 text-[11px] font-bold text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700 dark:text-slate-300 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                    <i class="fa-solid fa-user-graduate w-4 text-center text-[10px] text-emerald-600"></i> Lihat Data Santri
                </a>
            @endif

            @if ($bolehDetailAlumni($mAlumni, $mSantri))
                <a href="{{ route('admin.alumni.show', $mAlumni) }}" role="menuitem"
                    class="flex items-center gap-2.5 px-3.5 py-2 text-[11px] font-bold text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700 dark:text-slate-300 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                    <i class="fa-solid fa-graduation-cap w-4 text-center text-[10px] text-emerald-600"></i> Data Alumni
                </a>
            @endif

            @if ($bisaUbah)
                <a href="{{ route('admin.pendaftaran.edit', $item->id) }}" role="menuitem"
                    class="flex items-center gap-2.5 px-3.5 py-2 text-[11px] font-bold text-slate-600 transition hover:bg-emerald-50 hover:text-emerald-700 dark:text-slate-300 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                    <i class="fa-solid fa-pen w-4 text-center text-[10px] text-emerald-600"></i> Edit Pendaftaran
                </a>
                <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>

                @if ($mSantri)
                    <span class="flex cursor-default items-start gap-2.5 px-3.5 py-2 text-[10px] font-semibold leading-relaxed text-slate-400 dark:text-slate-500">
                        <i class="fa-solid fa-lock mt-0.5 w-4 shrink-0 text-center text-[10px]"></i>
                        <span>Arsip PPDB terkunci karena sudah tertaut Data Santri.</span>
                    </span>
                @else
                    <form action="{{ route('admin.pendaftaran.destroy', $item->id) }}" method="POST"
                        onsubmit="return confirm('Hapus data pendaftaran ini secara permanen?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" role="menuitem"
                            class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-[11px] font-bold text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10">
                            <i class="fa-solid fa-trash w-4 text-center text-[10px]"></i> Hapus Pendaftaran
                        </button>
                    </form>
                @endif
            @endif
        </div>
    @endforeach

    <script>
        function tutupSemuaMenuPpdb() {
            document.querySelectorAll('[data-menu-ppdb]').forEach(function (menu) {
                menu.classList.add('hidden');
            });
        }

        function toggleMenuPpdb(event, id) {
            event.stopPropagation();
            const menu = document.getElementById('ppdb-aksi-' + id);
            if (!menu) return;

            const sudahBuka = !menu.classList.contains('hidden');
            tutupSemuaMenuPpdb();
            if (sudahBuka) return;

            menu.classList.remove('hidden');

            const lebar = menu.offsetWidth || 240;
            const tinggi = menu.offsetHeight || 300;
            const rect = event.currentTarget.getBoundingClientRect();

            let kiri = rect.right - lebar;
            if (kiri < 8) kiri = 8;
            if (kiri + lebar > window.innerWidth - 8) kiri = window.innerWidth - lebar - 8;

            let atas = rect.bottom + 6;
            if (atas + tinggi > window.innerHeight - 8) {
                atas = Math.max(8, rect.top - tinggi - 6);
            }

            menu.style.left = kiri + 'px';
            menu.style.top = atas + 'px';
        }

        document.addEventListener('click', function (event) {
            if (event.target.closest('[data-menu-ppdb]')) return;
            if (event.target.closest('[data-tombol-ppdb]')) return;
            tutupSemuaMenuPpdb();
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') tutupSemuaMenuPpdb();
        });

        document.addEventListener('scroll', function (event) {
            if (!event.target.closest || !event.target.closest('[data-menu-ppdb]')) {
                tutupSemuaMenuPpdb();
            }
        }, true);

        window.addEventListener('resize', tutupSemuaMenuPpdb);

        function filterData() {
            const input = document.getElementById('liveSearchInput').value.toLowerCase().trim();
            const penandaStatus = document.getElementById('statusAktif');
            const statusAktif = penandaStatus ? penandaStatus.textContent.trim() : 'semua';
            const items = document.querySelectorAll('.searchable-item');
            const ditemukan = new Set();

            tutupSemuaMenuPpdb();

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
