@extends('layouts.admin')

@use('Illuminate\Support\Str')

@section('title', 'Pengguna Dashboard - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $tautan = fn (string $key) => route('super.pengguna.index', array_filter([
            'kategori' => $key,
            'q' => $filter['q'] ?? null,
            'jenjang' => $filter['jenjang'] ?? null,
            'status' => $filter['status'] ?? null,
            'tautan' => $key === 'wali_santri' ? ($filter['tautan'] ?? null) : null,
            'urut' => ($filter['urut'] ?? 'terbaru') !== 'terbaru' ? ($filter['urut'] ?? null) : null,
        ], fn ($v) => filled($v)));

        $tabAktif = $tabs[$kategoriAktif] ?? null;
        $filterAktif = filled($filter['q'] ?? null)
            || filled($filter['jenjang'] ?? null)
            || filled($filter['role'] ?? null)
            || filled($filter['status'] ?? null)
            || filled($filter['tautan'] ?? null)
            || (($filter['urut'] ?? 'terbaru') !== 'terbaru');

        $judul = $bolehSemua ? 'Pengguna Dashboard' : ($bolehKelola ? 'Akun Wali Santri' : 'Daftar Pengguna');
        $keterangan = $bolehSemua
            ? 'Kelola semua akun yang dapat masuk ke panel, dipisahkan per kategori.'
            : (\App\Support\Akses::normalisasi(auth()->user()->role) === 'admin'
                ? 'Kelola akun wali santri yang tertaut ke santri di jenjang '.auth()->user()->namaJenjang().'.'
                : 'Lihat daftar akun wali santri. Penambahan dan perubahan akun dilakukan Superadmin.');

        $roleBadge = fn ($role) => match ($role) {
            'super_admin' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
            'admin' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
            'guru' => 'bg-teal-100 text-teal-700 dark:bg-teal-500/20 dark:text-teal-300',
            'pengurus' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
            'pembina' => 'bg-teal-100 text-teal-700 dark:bg-teal-500/20 dark:text-teal-300',
            'alumni' => 'bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-300',
            default => 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300',
        };

        $semua = collect($penggunas->items());
        $aktifCount = $semua->filter(fn ($p) => (bool) $p->is_active)->count();
        $nonaktifCount = $semua->count() - $aktifCount;
        $belumTaut = $semua->filter(fn ($p) => $p->role === 'wali_santri' && (int) ($p->santri_count ?? 0) === 0)->count();
    @endphp

    <div class="space-y-6 pb-8">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid {{ $bolehSemua ? 'fa-users-gear' : 'fa-users' }}"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-200">
                            {{ $bolehSemua ? 'Superadmin' : 'Akses terbatas' }}
                        </p>
                        <h1 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">{{ $judul }}</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">{{ $keterangan }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid {{ $bolehKelola ? 'fa-user-shield' : 'fa-eye' }}"></i>
                        {{ $bolehKelola ? 'Dapat mengelola akun' : 'Hanya melihat' }}
                    </span>
                    @if ($bolehKelola)
                        <a href="{{ route('super.pengguna.create') }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                            <i class="fa-solid fa-plus"></i>
                            {{ $bolehSemua ? 'Tambah Pengguna' : 'Tambah Wali Santri' }}
                        </a>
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

        {{-- TAB KATEGORI --}}
        @if (count($tabs) > 1)
            <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($tabs as $key => $tab)
                    @php
                        $ikonKelas = match ($tab['warna']) {
                            'red' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400',
                            'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
                            'teal' => 'bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-400',
                            'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400',
                            'violet' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400',
                            'indigo' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400',
                            default => 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400',
                        };
                    @endphp
                    <a href="{{ $tautan($key) }}"
                        @class([
                            'group rounded-2xl border p-4 shadow-sm transition',
                            'border-emerald-500 bg-emerald-600 text-white shadow-emerald-900/10' => $kategoriAktif === $key,
                            'border-slate-100 bg-white text-slate-600 hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300' => $kategoriAktif !== $key,
                        ])>
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p @class([
                                    'truncate text-[10px] font-extrabold uppercase tracking-wider',
                                    'text-emerald-100' => $kategoriAktif === $key,
                                    'text-slate-400' => $kategoriAktif !== $key,
                                ])>{{ $tab['label'] }}</p>
                                <p class="mt-1 text-2xl font-black">
                                    {{ number_format($hitung[$key] ?? 0, 0, ',', '.') }}</p>
                            </div>
                            <span @class([
                                'grid h-10 w-10 shrink-0 place-items-center rounded-xl',
                                'bg-white/15 text-white ring-1 ring-white/20' => $kategoriAktif === $key,
                                $ikonKelas => $kategoriAktif !== $key,
                            ])>
                                <i class="fa-solid {{ $tab['ikon'] }}"></i>
                            </span>
                        </div>
                        <p @class([
                            'mt-2 line-clamp-2 text-[10px] leading-relaxed',
                            'text-emerald-50/80' => $kategoriAktif === $key,
                            'text-slate-400' => $kategoriAktif !== $key,
                        ])>{{ $tab['deskripsi'] }}</p>
                    </a>
                @endforeach
            </section>
        @endif

        @if ($tabAktif)
            <div
                class="flex flex-wrap items-center gap-2 rounded-2xl border border-emerald-100 bg-emerald-50/60 px-4 py-3 text-[11px] text-emerald-900 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-200">
                <i class="fa-solid {{ $tabAktif['ikon'] }} text-emerald-600 dark:text-emerald-400"></i>
                <span class="font-black">{{ $tabAktif['label'] }}</span>
                <span class="text-emerald-400">·</span>
                <span>{{ $tabAktif['deskripsi'] }}</span>
                <span
                    class="ml-auto rounded-lg bg-white px-2.5 py-1 text-[10px] font-bold text-emerald-700 shadow-sm dark:bg-slate-900 dark:text-emerald-300">
                    {{ $hitung[$kategoriAktif] ?? 0 }} akun
                </span>
            </div>
        @endif

        {{-- RINGKASAN HALAMAN --}}
        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total di kategori</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $hitung[$kategoriAktif] ?? 0 }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">{{ $tabAktif['label'] ?? 'Pengguna' }}</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-users"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Aktif</p>
                        <p class="mt-1 text-2xl font-black text-emerald-700 dark:text-emerald-400">{{ $aktifCount }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Di halaman ini</p>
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
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Nonaktif</p>
                        <p class="mt-1 text-2xl font-black text-rose-700 dark:text-rose-400">{{ $nonaktifCount }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Di halaman ini</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                        <i class="fa-solid fa-user-slash"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Belum tertaut</p>
                        <p class="mt-1 text-2xl font-black text-amber-700 dark:text-amber-400">{{ $belumTaut }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Wali santri di halaman ini</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <i class="fa-solid fa-link-slash"></i>
                    </span>
                </div>
            </div>
        </section>

        {{-- PENCARIAN & FILTER --}}
        <form method="GET" action="{{ route('super.pengguna.index') }}"
            class="rounded-3xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
            <input type="hidden" name="kategori" value="{{ $kategoriAktif }}">

            <div class="mb-4 flex flex-wrap items-center gap-3">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Cari &amp; saring akun</h2>
                    <p class="text-[10px] text-slate-400">Filter mengikuti kategori yang sedang dibuka.</p>
                </div>
                @if ($filterAktif)
                    <span
                        class="rounded-lg bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                        Filter aktif
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-6">
                <div class="sm:col-span-2">
                    <label for="q" class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Cari pengguna</label>
                    <div class="relative">
                        <i
                            class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                        <input id="q" type="text" name="q" value="{{ $filter['q'] }}"
                            placeholder="Nama, email, atau nomor HP..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-3 text-xs text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    </div>
                </div>

                @if ($bisaFilterRole)
                    <div>
                        <label for="role" class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Peran</label>
                        <select id="role" name="role"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <option value="">Semua peran</option>
                            @foreach ($tabs[$kategoriAktif]['roles'] as $kodeRole)
                                <option value="{{ $kodeRole }}" @selected($filter['role'] === $kodeRole)>{{ $roles[$kodeRole] ?? $kodeRole }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($bolehSemua)
                    <div>
                        <label for="jenjang" class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Jenjang</label>
                        <select id="jenjang" name="jenjang"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <option value="">Semua jenjang</option>
                            @foreach (($jenjangList ?? []) as $slug => $nama)
                                <option value="{{ $slug }}" @selected($filter['jenjang'] === $slug)>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label for="status" class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Status akun</label>
                    <select id="status" name="status"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <option value="">Semua status</option>
                        @foreach ($statusList as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($bisaFilterTautan)
                    <div>
                        <label for="tautan" class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Tautan anak</label>
                        <select id="tautan" name="tautan"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <option value="">Semua tautan</option>
                            <option value="tertaut" @selected($filter['tautan'] === 'tertaut')>Sudah tertaut</option>
                            <option value="belum" @selected($filter['tautan'] === 'belum')>Belum tertaut</option>
                        </select>
                    </div>
                @endif

                <div>
                    <label for="urut" class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Urutkan</label>
                    <select id="urut" name="urut"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        @foreach ($urutList as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['urut'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                    <i class="fa-solid fa-magnifying-glass"></i> Terapkan
                </button>
                @if ($filterAktif)
                    <a href="{{ route('super.pengguna.index', ['kategori' => $kategoriAktif]) }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-[11px] font-bold text-slate-500 transition hover:text-slate-700 dark:border-slate-700 dark:text-slate-400">
                        <i class="fa-solid fa-rotate-left"></i> Reset
                    </a>
                @endif
                <span
                    class="ml-auto rounded-lg bg-slate-100 px-3 py-1.5 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    {{ number_format($penggunas->total(), 0, ',', '.') }} akun ditemukan
                </span>
            </div>
        </form>

        {{-- DAFTAR PENGGUNA --}}
        <section
            class="overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div
                class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span
                        class="grid h-9 w-9 place-items-center rounded-xl bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                        <i class="fa-solid fa-address-book"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Daftar akun</h2>
                        <p class="text-[10px] text-slate-400">
                            {{ $bolehKelola ? 'Gunakan ikon pensil untuk mengubah dan tong sampah untuk menghapus.' : 'Daftar hanya untuk dilihat; tidak ada tombol perubahan akun.' }}
                        </p>
                    </div>
                </div>
                <span
                    class="self-start rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300 sm:self-center">
                    {{ $penggunas->count() }} akun tampil
                </span>
            </div>

            {{-- MOBILE: KARTU --}}
            <div class="space-y-3 p-4 sm:hidden">
                @forelse ($penggunas as $p)
                    <div class="rounded-2xl border border-slate-200/70 bg-slate-50/80 p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-800/50">
                        <div class="flex items-start gap-3">
                            <span
                                class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-emerald-100 text-xs font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                {{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-black leading-snug text-slate-900 dark:text-white">
                                    {{ $p->name }}
                                    @if ($p->id === auth()->id())
                                        <span class="text-[9px] font-bold text-slate-400">(Anda)</span>
                                    @endif
                                </p>
                                <p class="mt-0.5 truncate text-[10px] text-slate-400">{{ $p->email }}</p>
                                @if ($p->phone)
                                    <p class="mt-0.5 text-[10px] text-slate-400"><i class="fa-solid fa-phone mr-1"></i>{{ $p->phone }}</p>
                                @endif
                            </div>
                            <span
                                class="shrink-0 rounded-lg px-2 py-1 text-[9px] font-bold {{ $p->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300' }}">
                                {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            <span class="rounded-lg px-2 py-1 text-[10px] font-bold {{ $roleBadge($p->role) }}">
                                {{ $roles[$p->role] ?? ($p->role ?: '-') }}
                            </span>
                            @if ($p->jenjang)
                                <span
                                    class="rounded-lg bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    {{ $jenjangList[$p->jenjang] ?? \App\Support\Jenjang::label($p->jenjang) }}
                                </span>
                            @endif
                            @if ($p->role === 'wali_santri')
                                <span
                                    class="rounded-lg px-2 py-1 text-[10px] font-bold {{ (int) ($p->santri_count ?? 0) > 0 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300' }}">
                                    {{ (int) ($p->santri_count ?? 0) > 0 ? $p->santri_count.' santri' : 'Belum tertaut' }}
                                </span>
                            @elseif ($p->role === 'guru')
                                <span
                                    class="rounded-lg px-2 py-1 text-[10px] font-bold {{ $p->guru ? 'bg-teal-100 text-teal-700 dark:bg-teal-500/20 dark:text-teal-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300' }}">
                                    {{ $p->guru ? $p->guru->nama : 'Guru belum tertaut' }}
                                </span>
                            @endif
                        </div>

                        <div class="mt-3 flex items-center justify-between gap-2 border-t border-slate-200/70 pt-3 dark:border-slate-700/60">
                            <span class="text-[10px] text-slate-400">Dibuat {{ $p->created_at?->translatedFormat('d M Y') }}</span>
                            @if ($bolehKelola)
                                <div class="flex items-center gap-1.5">
                                    <a href="{{ route('super.pengguna.edit', $p) }}"
                                        class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1.5 text-[10px] font-bold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300">
                                        <i class="fa-solid fa-pen"></i> Ubah
                                    </a>
                                    @if ($p->id !== auth()->id())
                                        <form action="{{ route('super.pengguna.destroy', $p) }}" method="POST"
                                            onsubmit="return confirm('Hapus pengguna ini? Akun wali akan dilepas dari santrinya.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                                <i class="fa-solid fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @else
                                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-slate-400">
                                    <i class="fa-solid fa-eye"></i> Lihat saja
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center">
                        <span
                            class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                            <i class="fa-solid fa-users-slash text-lg"></i>
                        </span>
                        <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">
                            {{ $filterAktif ? 'Tidak ada pengguna yang cocok dengan filter.' : 'Belum ada akun pada kategori ini.' }}
                        </p>
                        <p class="mt-1 text-[11px] text-slate-400">Coba ubah kata kunci atau kategori.</p>
                    </div>
                @endforelse
            </div>

            {{-- DESKTOP: TABEL --}}
            <div class="hidden overflow-x-auto custom-scrollbar sm:block">
                <table class="w-full min-w-[900px] border-collapse text-left text-xs">
                    <thead
                        class="bg-slate-50/90 text-[10px] uppercase tracking-wider text-slate-400 backdrop-blur dark:bg-slate-800/60">
                        <tr class="border-b border-slate-100 dark:border-slate-800">
                            <th class="px-5 py-3 font-extrabold">Pengguna</th>
                            <th class="px-4 py-3 font-extrabold">Peran</th>
                            <th class="px-4 py-3 font-extrabold">Status</th>
                            <th class="px-4 py-3 font-extrabold">Jenjang</th>
                            <th class="px-4 py-3 font-extrabold">Anak Tertaut</th>
                            <th class="px-4 py-3 font-extrabold">Dibuat</th>
                            <th class="px-4 py-3 text-right font-extrabold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-slate-800 dark:text-slate-300">
                        @forelse ($penggunas as $p)
                            <tr class="transition hover:bg-emerald-50/40 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-emerald-100 text-[11px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            {{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="flex max-w-[220px] items-center gap-1.5 truncate font-black text-slate-900 dark:text-white"
                                                title="{{ $p->name }}">
                                                {{ $p->name }}
                                                @if ($p->id === auth()->id())
                                                    <span class="text-[9px] font-bold text-slate-400">(Anda)</span>
                                                @endif
                                            </p>
                                            <p class="mt-0.5 max-w-[220px] truncate text-[10px] text-slate-400" title="{{ $p->email }}">
                                                {{ $p->email }}
                                            </p>
                                            @if ($p->phone)
                                                <p class="mt-0.5 text-[10px] text-slate-400">
                                                    <i class="fa-solid fa-phone mr-1"></i>{{ $p->phone }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-block rounded-lg px-2.5 py-1 text-[10px] font-bold {{ $roleBadge($p->role) }}">
                                        {{ $roles[$p->role] ?? ($p->role ?: '-') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $p->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300' }}">
                                        <i class="fa-solid {{ $p->is_active ? 'fa-circle-check' : 'fa-circle-xmark' }} text-[9px]"></i>
                                        {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($p->jenjang)
                                        <span
                                            class="inline-block max-w-[160px] truncate rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                                            title="{{ $jenjangList[$p->jenjang] ?? \App\Support\Jenjang::label($p->jenjang) }}">
                                            {{ $jenjangList[$p->jenjang] ?? \App\Support\Jenjang::label($p->jenjang) }}
                                        </span>
                                    @else
                                        <span class="text-[10px] text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($p->role === 'wali_santri')
                                        @if ((int) ($p->santri_count ?? 0) > 0)
                                            <span
                                                class="inline-block rounded-lg bg-emerald-100 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                                {{ $p->santri_count }} santri
                                            </span>
                                        @else
                                            <span
                                                class="inline-block rounded-lg bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                                Belum tertaut
                                            </span>
                                        @endif
                                    @elseif ($p->role === 'guru')
                                        @if ($p->guru)
                                            <span
                                                class="inline-block max-w-[160px] truncate rounded-lg bg-teal-100 px-2.5 py-1 text-[10px] font-bold text-teal-700 dark:bg-teal-500/20 dark:text-teal-300"
                                                title="{{ $p->guru->nama }}">
                                                {{ $p->guru->nama }}
                                            </span>
                                        @else
                                            <span
                                                class="inline-block rounded-lg bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                                Guru belum tertaut
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-[10px] text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-[11px] text-slate-500">
                                    {{ $p->created_at?->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    @if ($bolehKelola)
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            <a href="{{ route('super.pengguna.edit', $p) }}"
                                                class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1.5 text-[10px] font-bold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300">
                                                <i class="fa-solid fa-pen"></i> Ubah
                                            </a>
                                            @if ($p->id !== auth()->id())
                                                <form action="{{ route('super.pengguna.destroy', $p) }}" method="POST"
                                                    class="inline-block"
                                                    onsubmit="return confirm('Hapus pengguna ini? Akun wali akan dilepas dari santrinya.')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                                        <i class="fa-solid fa-trash"></i> Hapus
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-slate-400">
                                            <i class="fa-solid fa-eye"></i> Lihat saja
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-14 text-center">
                                    <span
                                        class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                        <i class="fa-solid fa-users-slash text-lg"></i>
                                    </span>
                                    <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">
                                        {{ $filterAktif ? 'Tidak ada pengguna yang cocok dengan filter.' : 'Belum ada akun pada kategori ini.' }}
                                    </p>
                                    <p class="mt-1 text-[11px] text-slate-400">Coba ubah kata kunci atau kategori.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($penggunas->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                    {{ $penggunas->links() }}
                </div>
            @endif
        </section>

        @unless ($bolehSemua)
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-[11px] leading-relaxed text-amber-800 shadow-sm dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200">
                <i class="fa-solid fa-circle-info mt-0.5 shrink-0"></i>
                <p>
                    <b>Batas akses Anda:</b>
                    @if ($bolehKelola)
                        hanya akun <b>wali santri</b> yang dapat dikelola.
                        Akun Superadmin dan peran lainnya hanya dikelola oleh Superadmin.
                    @else
                        Anda hanya dapat <b>melihat</b> daftar akun wali santri.
                        Penambahan, perubahan, dan penghapusan akun dilakukan oleh Superadmin.
                    @endif
                </p>
            </div>
        @endunless
    </div>
@endsection
