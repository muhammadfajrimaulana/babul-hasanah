@extends('layouts.admin')

@section('title', 'Kelas & Guru - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $in = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
        $lb = 'mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400';
        $card = 'rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6';
        $subCard = 'rounded-2xl border border-slate-100 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-800/40';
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
                                class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                <i class="fa-solid fa-door-open mr-1"></i>{{ $kelas->count() }} kelas
                            </span>
                            <span
                                class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                <i class="fa-solid fa-user-tie mr-1"></i>{{ $gurus->count() }} guru
                            </span>
                            @if ($jenjangAdmin)
                                <span
                                    class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                    <i class="fa-solid fa-lock mr-1"></i> {{ \App\Support\Jenjang::label($jenjangAdmin) }}
                                </span>
                            @endif
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Kelas &amp; Guru</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Satu kelas hanya memiliki satu Wali Kelas. Guru dan Wali Kelas tidak memiliki akun login — hanya data nama/jabatan. Perubahan wali kelas langsung tampil di portal wali.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($bolehUbah)
                        <a href="#tambah-kelas"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                            <i class="fa-solid fa-plus"></i> Tambah Kelas
                        </a>
                    @endif
                    @if (! $jenjangAdmin)
                        <a href="{{ route('admin.kelas.index') }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                            <i class="fa-solid fa-rotate"></i> Reset Filter
                        </a>
                    @endif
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

        {{-- TAMBAH KELAS --}}
        @if ($bolehUbah)
            <section id="tambah-kelas" class="scroll-mt-24 {{ $card }}" x-data="{ buka: false }">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex min-w-0 items-start gap-3">
                        <span
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <i class="fa-solid fa-door-open"></i>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Tambah Kelas</h2>
                            <p class="mt-0.5 text-[10px] text-slate-400">Perubahan wali kelas langsung tampil di portal wali.</p>
                        </div>
                    </div>
                    <button type="button" @click="buka = !buka"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800">
                        <i class="fa-solid" :class="buka ? 'fa-xmark' : 'fa-plus'"></i>
                        <span x-text="buka ? 'Tutup' : 'Tambah'"></span>
                    </button>
                </div>

                <form x-show="buka" x-transition method="POST" action="{{ route('admin.kelas.store') }}"
                    class="mt-5 grid grid-cols-1 gap-4 border-t border-slate-100 pt-5 dark:border-slate-800 sm:grid-cols-2 lg:grid-cols-5">
                    @csrf
                    <div>
                        <label class="{{ $lb }}">Jenjang</label>
                        @if ($jenjangAdmin)
                            <input type="hidden" name="jenjang" value="{{ $jenjangAdmin }}">
                            <div
                                class="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-black text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <i class="fa-solid fa-lock mr-1"></i> {{ \App\Support\Jenjang::label($jenjangAdmin) }}
                            </div>
                        @else
                            <select name="jenjang" required class="{{ $in }}">
                                <option value="">— Pilih —</option>
                                @foreach ($daftarJenjang as $j)
                                    <option value="{{ $j['slug'] }}" @selected(old('jenjang') === $j['slug'])>
                                        {{ $j['kode'] }} — {{ $j['nama'] }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div>
                        <label class="{{ $lb }}">Nama Kelas</label>
                        <input type="text" name="nama" required maxlength="50" value="{{ old('nama') }}" class="{{ $in }}"
                            placeholder="8A">
                    </div>
                    <div>
                        <label class="{{ $lb }}">Tingkat</label>
                        <input type="number" name="tingkat" min="1" max="12" value="{{ old('tingkat') }}" class="{{ $in }}"
                            placeholder="8">
                    </div>
                    <div>
                        <label class="{{ $lb }}">Tahun Ajaran</label>
                        <input type="text" name="tahun_ajaran" required value="{{ old('tahun_ajaran', $tahunAjaran) }}"
                            class="{{ $in }}" placeholder="2026/2027">
                    </div>
                    <div>
                        <label class="{{ $lb }}">Wali Kelas</label>
                        <select name="wali_kelas_id" class="{{ $in }}">
                            <option value="">— Belum ditentukan —</option>
                            @foreach ($gurus as $g)
                                <option value="{{ $g->id }}" @selected((string) old('wali_kelas_id') === (string) $g->id)>
                                    {{ $g->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-5">
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Kelas
                        </button>
                    </div>
                </form>
            </section>
        @endif

        {{-- FILTER JENJANG --}}
        @if (! $jenjangAdmin)
            <section class="{{ $card }}">
                <div class="mb-3 flex items-start gap-3">
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-filter"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Filter Jenjang</h2>
                        <p class="mt-0.5 text-[10px] text-slate-400">Klik jenjang untuk menyaring daftar kelas.</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @php
                        $filterAktif = \App\Support\Jenjang::normalisasi($filterJenjang);
                    @endphp
                    <a href="{{ route('admin.kelas.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-[11px] font-black transition {{ ! $filterAktif ? 'bg-emerald-700 text-white shadow-sm' : 'bg-slate-50 text-slate-600 hover:bg-emerald-50 hover:text-emerald-700 dark:bg-slate-800 dark:text-slate-300' }}">
                        <i class="fa-solid fa-list"></i> Semua
                    </a>
                    @foreach ($daftarJenjang as $j)
                        <a href="{{ route('admin.kelas.index', ['jenjang' => $j['slug']]) }}"
                            class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-[11px] font-black transition {{ $filterAktif === $j['slug'] ? 'bg-emerald-700 text-white shadow-sm' : 'bg-slate-50 text-slate-600 hover:bg-emerald-50 hover:text-emerald-700 dark:bg-slate-800 dark:text-slate-300' }}">
                            {{ $j['kode'] }}
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- DAFTAR KELAS --}}
        <section class="{{ $card }}">
            <div class="mb-4 flex items-start justify-between gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                <div class="flex items-start gap-3">
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-chalkboard"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Daftar Kelas</h2>
                        <p class="mt-0.5 text-[10px] text-slate-400">Rekap dapat dicetak untuk diperiksa Wali Kelas.</p>
                    </div>
                </div>
                <span
                    class="shrink-0 rounded-xl bg-slate-50 px-3 py-2 text-[10px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                    {{ $kelas->count() }} kelas
                </span>
            </div>

            <div class="space-y-3">
                @forelse ($kelas as $k)
                    <div class="{{ $subCard }}" x-data="{ edit: false }">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10px] font-black text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                        {{ \App\Support\Jenjang::label($k->jenjang) }}
                                    </span>
                                    <span class="text-sm font-black text-slate-900 dark:text-white">{{ $k->nama }}</span>
                                    @if ($k->tahun_ajaran)
                                        <span class="text-[10px] font-semibold text-slate-400">TA {{ $k->tahun_ajaran }}</span>
                                    @endif
                                    @if ($k->tingkat)
                                        <span class="text-[10px] font-semibold text-slate-400">· Tingkat {{ $k->tingkat }}</span>
                                    @endif
                                </div>
                                <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                    <i class="fa-solid fa-user-tie mr-1 text-emerald-500"></i>
                                    Wali Kelas: <b class="text-slate-700 dark:text-slate-200">{{ $k->waliKelas?->nama ?? 'Belum ditentukan' }}</b>
                                    &nbsp;·&nbsp;
                                    <i class="fa-solid fa-users mr-1 text-emerald-500"></i> {{ $k->santri_count }} santri
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('admin.kelas.rekap', $k) }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-sky-50 px-3 py-2 text-[11px] font-black text-sky-700 transition hover:bg-sky-100 dark:bg-sky-500/10 dark:text-sky-300">
                                    <i class="fa-solid fa-clipboard-list"></i> Rekap
                                </a>
                                @if ($bolehUbah)
                                    <button type="button" @click="edit = !edit"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-amber-50 px-3 py-2 text-[11px] font-black text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.kelas.destroy', $k) }}"
                                        onsubmit="return confirm('Hapus kelas {{ $k->nama }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="grid h-9 w-9 place-items-center rounded-xl bg-rose-50 text-rose-600 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300"
                                            title="Hapus kelas">
                                            <i class="fa-solid fa-trash text-[11px]"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        @if ($bolehUbah)
                            <form x-show="edit" x-transition method="POST" action="{{ route('admin.kelas.update', $k) }}"
                                class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-200 pt-4 dark:border-slate-700 sm:grid-cols-2 lg:grid-cols-5">
                                @csrf
                                @method('PUT')
                                <div>
                                    <label class="{{ $lb }}">Jenjang</label>
                                    @if ($jenjangAdmin)
                                        <input type="hidden" name="jenjang" value="{{ $jenjangAdmin }}">
                                        <div
                                            class="rounded-xl border border-emerald-200 bg-white px-3 py-2.5 text-xs font-black text-emerald-700 dark:border-emerald-500/20 dark:bg-slate-900 dark:text-emerald-300">
                                            <i class="fa-solid fa-lock mr-1"></i> {{ \App\Support\Jenjang::label($jenjangAdmin) }}
                                        </div>
                                    @else
                                        <select name="jenjang" class="{{ $in }}">
                                            @foreach ($daftarJenjang as $j)
                                                <option value="{{ $j['slug'] }}" @selected($k->jenjang === $j['slug'])>
                                                    {{ $j['kode'] }} — {{ $j['nama'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @endif
                                </div>
                                <div>
                                    <label class="{{ $lb }}">Nama</label>
                                    <input type="text" name="nama" value="{{ $k->nama }}" required class="{{ $in }}">
                                </div>
                                <div>
                                    <label class="{{ $lb }}">Tingkat</label>
                                    <input type="number" name="tingkat" value="{{ $k->tingkat }}" min="1" max="12"
                                        class="{{ $in }}">
                                </div>
                                <div>
                                    <label class="{{ $lb }}">Tahun Ajaran</label>
                                    <input type="text" name="tahun_ajaran" value="{{ $k->tahun_ajaran }}" required
                                        class="{{ $in }}">
                                </div>
                                <div>
                                    <label class="{{ $lb }}">Wali Kelas</label>
                                    <select name="wali_kelas_id" class="{{ $in }}">
                                        <option value="">— Belum ditentukan —</option>
                                        @foreach ($gurus as $g)
                                            <option value="{{ $g->id }}" @selected((int) $k->wali_kelas_id === (int) $g->id)>
                                                {{ $g->nama }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-2 lg:col-span-5">
                                    <button type="submit"
                                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                                        <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                @empty
                    <div
                        class="rounded-2xl border border-dashed border-slate-200 px-4 py-10 text-center text-[11px] text-slate-400 dark:border-slate-700">
                        Belum ada kelas. Tambahkan kelas terlebih dahulu.
                    </div>
                @endforelse
            </div>
        </section>

        {{-- DATA GURU --}}
        <section class="{{ $card }}">
            <div class="mb-4 flex items-start justify-between gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                <div class="flex items-start gap-3">
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-user-tie"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Data Guru</h2>
                        <p class="mt-0.5 text-[10px] text-slate-400">Guru hanya data nama — tidak memiliki akun login.</p>
                    </div>
                </div>
                <span
                    class="shrink-0 rounded-xl bg-slate-50 px-3 py-2 text-[10px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                    {{ $gurus->count() }} guru
                </span>
            </div>

            @if ($bolehGuru)
                <form method="POST" action="{{ route('admin.guru.store') }}"
                    class="grid grid-cols-1 gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/5 sm:grid-cols-5">
                    @csrf
                    <div class="sm:col-span-2">
                        <label class="{{ $lb }}">Nama Guru</label>
                        <input type="text" name="nama" required maxlength="150" class="{{ $in }}"
                            placeholder="Ust. Ahmad">
                    </div>
                    <div>
                        <label class="{{ $lb }}">NIP</label>
                        <input type="text" name="nip" maxlength="50" class="{{ $in }}" placeholder="Opsional">
                    </div>
                    <div>
                        <label class="{{ $lb }}">Jenis Kelamin</label>
                        <select name="jenis_kelamin" class="{{ $in }}">
                            <option value="">—</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <input type="hidden" name="aktif" value="0">
                        <label
                            class="flex items-center gap-2 pb-3 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            <input type="checkbox" name="aktif" value="1" checked
                                class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            Aktif
                        </label>
                    </div>
                    <div class="sm:col-span-5">
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800">
                            <i class="fa-solid fa-user-plus"></i> Tambah Guru
                        </button>
                    </div>
                </form>
            @endif

            <div class="mt-4 space-y-2">
                @forelse ($gurus as $g)
                    <div class="{{ $subCard }}" x-data="{ edit: false }">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white text-emerald-600 shadow-sm ring-1 ring-slate-100 dark:bg-slate-800 dark:text-emerald-400 dark:ring-slate-700">
                                    <i class="fa-solid fa-user-tie text-[11px]"></i>
                                </span>
                                <div class="min-w-0">
                                    <p class="flex flex-wrap items-center gap-1.5 text-[12px] font-black text-slate-800 dark:text-slate-100">
                                        {{ $g->nama }}
                                        @if ($g->nip)
                                            <span class="font-mono text-[10px] font-semibold text-slate-400">NIP {{ $g->nip }}</span>
                                        @endif
                                        @if (! $g->aktif)
                                            <span
                                                class="rounded-full bg-slate-200 px-2 py-0.5 text-[9px] font-black text-slate-600 dark:bg-slate-700 dark:text-slate-300">Nonaktif</span>
                                        @endif
                                    </p>
                                    <p class="mt-0.5 text-[10px] text-slate-400">
                                        {{ $g->jenis_kelamin === 'P' ? 'Perempuan' : ($g->jenis_kelamin === 'L' ? 'Laki-laki' : '-') }}
                                    </p>
                                </div>
                            </div>
                            @if ($bolehGuru)
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="edit = !edit"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-amber-50 px-3 py-2 text-[11px] font-black text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.guru.destroy', $g) }}"
                                        onsubmit="return confirm('Hapus data guru {{ $g->nama }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="grid h-9 w-9 place-items-center rounded-xl bg-rose-50 text-rose-600 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300"
                                            title="Hapus guru">
                                            <i class="fa-solid fa-trash text-[11px]"></i>
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>

                        @if ($bolehGuru)
                            <form x-show="edit" x-transition method="POST" action="{{ route('admin.guru.update', $g) }}"
                                class="mt-3 grid grid-cols-1 gap-3 border-t border-slate-200 pt-3 dark:border-slate-700 sm:grid-cols-4">
                                @csrf
                                @method('PUT')
                                <input type="text" name="nama" value="{{ $g->nama }}" required class="{{ $in }}"
                                    placeholder="Nama guru">
                                <input type="text" name="nip" value="{{ $g->nip }}" class="{{ $in }}"
                                    placeholder="NIP">
                                <select name="jenis_kelamin" class="{{ $in }}">
                                    <option value="">—</option>
                                    <option value="L" @selected($g->jenis_kelamin === 'L')>Laki-laki</option>
                                    <option value="P" @selected($g->jenis_kelamin === 'P')>Perempuan</option>
                                </select>
                                <div class="flex items-center gap-2">
                                    <input type="hidden" name="aktif" value="0">
                                    <label
                                        class="flex items-center gap-1.5 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                                        <input type="checkbox" name="aktif" value="1" @checked($g->aktif)
                                            class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                        Aktif
                                    </label>
                                    <button type="submit"
                                        class="ml-auto rounded-xl bg-emerald-700 px-4 py-2 text-[11px] font-black text-white transition hover:bg-emerald-800">
                                        Simpan
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                @empty
                    <div
                        class="rounded-2xl border border-dashed border-slate-200 px-4 py-10 text-center text-[11px] text-slate-400 dark:border-slate-700">
                        Belum ada data guru. Tambahkan guru untuk bisa memilih wali kelas.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
