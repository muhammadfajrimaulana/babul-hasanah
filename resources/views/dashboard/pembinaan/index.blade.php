@extends('layouts.admin')

@section('title', 'Pembinaan Santri - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $in = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
        $lb = 'mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400';
        $card = 'rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6';
        $note = 'mt-1.5 text-[10px] leading-relaxed text-slate-400';

        $labelJenjang = $santri
            ? (\App\Support\Jenjang::label($santri->jenjang_pendidikan) ?: 'Tanpa jenjang')
            : ($filterJenjang
                ? (\App\Support\Jenjang::label(\App\Support\Jenjang::normalisasi($filterJenjang)) ?: $filterJenjang)
                : 'Semua jenjang');
    @endphp

    <div class="space-y-6 pb-8">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-10 bottom-4 text-[150px] leading-none text-white/5">
                <i class="fa-solid fa-book-quran"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-book-quran"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                Pembinaan
                            </span>
                            <span
                                class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                <i class="fa-solid fa-layer-group mr-1"></i>{{ $labelJenjang }}
                            </span>
                            @unless ($bolehUbah)
                                <span
                                    class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-bold text-white/90">
                                    <i class="fa-solid fa-eye mr-1"></i> Mode monitoring
                                </span>
                            @endunless
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Pembinaan Santri</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Catat hafalan/setoran, presensi kegiatan, dan pembinaan pelanggaran dalam satu halaman.
                            Pilih santri, isi catatan, lalu lihat riwayatnya langsung di bawah.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($santri)
                        <a href="#pilih-santri"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                            <i class="fa-solid fa-arrows-rotate"></i> Ganti Santri
                        </a>
                        <a href="#hafalan"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                            <i class="fa-solid fa-pen-to-square"></i> Mulai Catat
                        </a>
                    @else
                        <a href="#pilih-santri"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                            <i class="fa-solid fa-user-graduate"></i> Pilih Santri Dulu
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

        {{-- LANGKAH 1: PILIH SANTRI --}}
        <section id="pilih-santri" class="scroll-mt-24 {{ $card }}">
            <div class="mb-4 flex items-start justify-between gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                <div class="flex items-start gap-3">
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-user-graduate"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Langkah 1 — Pilih Santri</h2>
                        <p class="mt-0.5 text-[10px] text-slate-400">
                            Filter jenjang bila perlu, lalu pilih santri untuk mulai mencatat.
                        </p>
                    </div>
                </div>
                <span
                    class="hidden shrink-0 rounded-xl bg-slate-50 px-3 py-2 text-[10px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-300 sm:inline-flex">
                    {{ $santris->count() }} santri tersedia
                </span>
            </div>

            <form method="GET" action="{{ route('admin.pembinaan.index') }}"
                class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_auto] lg:items-end">
                @if ($bisaPilihJenjang)
                    <div>
                        <label class="{{ $lb }}">Jenjang</label>
                        <select name="jenjang" class="{{ $in }}">
                            <option value="">Semua jenjang</option>
                            @foreach ($daftarJenjang as $j)
                                <option value="{{ $j['slug'] }}" @selected(\App\Support\Jenjang::normalisasi($filterJenjang) === $j['slug'])>
                                    {{ $j['kode'] }} — {{ $j['nama'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label class="{{ $lb }}">Santri</label>
                    <select name="santri" class="{{ $in }}">
                        <option value="">— Pilih santri —</option>
                        @foreach ($santris as $s)
                            <option value="{{ $s->id }}" @selected($santri?->id === $s->id)>
                                {{ $s->nama_lengkap }} — {{ \App\Support\Jenjang::label($s->jenjang_pendidikan) }} {{ $s->kelas }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 lg:flex-none">
                        <i class="fa-solid fa-magnifying-glass"></i> Tampilkan
                    </button>
                    @if ($santri || $filterJenjang)
                        <a href="{{ route('admin.pembinaan.index') }}"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <p class="{{ $note }}">
                @if ($bisaPilihJenjang)
                    <i class="fa-solid fa-circle-info mr-1 text-emerald-600 dark:text-emerald-400"></i>
                    Kosongkan jenjang untuk melihat santri dari seluruh jenjang.
                @else
                    <i class="fa-solid fa-lock mr-1 text-emerald-600 dark:text-emerald-400"></i>
                    Jenjang akun Anda terkunci; daftar santri otomatis dibatasi pada jenjang tersebut.
                @endif
            </p>
        </section>

        @if (! $santri)
            {{-- DAFTAR SANTRI --}}
            <section x-data="{ cari: '' }" class="{{ $card }}">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Daftar Santri Aktif</h2>
                        <p class="mt-0.5 text-[10px] text-slate-400">Klik <b>Catat</b> pada santri yang akan dibina.</p>
                    </div>
                    <div class="relative w-full sm:w-72">
                        <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                        <input type="search" x-model="cari" placeholder="Cari nama, kelas, atau jenjang…"
                            class="{{ $in }} pl-9">
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[560px] text-left text-xs">
                        <thead>
                            <tr
                                class="bg-slate-50 text-[10px] uppercase tracking-wider text-slate-400 dark:bg-slate-800/50">
                                <th class="px-3 py-3 font-black">Nama</th>
                                <th class="px-3 py-3 font-black">Jenjang</th>
                                <th class="px-3 py-3 font-black">Kelas</th>
                                <th class="px-3 py-3 text-right font-black">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($santris as $s)
                                <tr class="baris-santri transition hover:bg-emerald-50/60 dark:hover:bg-slate-800/40"
                                    data-cari="{{ strtolower($s->nama_lengkap.' '.($s->kelas ?: '').' '.\App\Support\Jenjang::label($s->jenjang_pendidikan)) }}"
                                    x-show="$el.dataset.cari.includes(cari.toLowerCase())">
                                    <td class="px-3 py-3">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $s->nama_lengkap }}</p>
                                    </td>
                                    <td class="px-3 py-3 text-slate-500 dark:text-slate-400">
                                        {{ \App\Support\Jenjang::label($s->jenjang_pendidikan) ?: '-' }}
                                    </td>
                                    <td class="px-3 py-3 text-slate-500 dark:text-slate-400">{{ $s->kelas ?: '-' }}</td>
                                    <td class="px-3 py-3 text-right">
                                        <a href="{{ route('admin.pembinaan.index', array_filter(['jenjang' => $filterJenjang, 'santri' => $s->id])).'#hafalan' }}"
                                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-1.5 text-[11px] font-black text-emerald-700 transition hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            <i class="fa-solid fa-clipboard-list"></i> Catat
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-3 py-10 text-center text-[11px] text-slate-400">
                                        Tidak ada santri aktif pada filter ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            {{-- SANTRI TERPILIH --}}
            <section
                class="flex flex-col gap-4 rounded-3xl border border-emerald-200 bg-emerald-50/60 p-5 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span
                        class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-600 text-white shadow-sm">
                        <i class="fa-solid fa-user-graduate"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">{{ $santri->nama_lengkap }}</h2>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">
                            {{ \App\Support\Jenjang::label($santri->jenjang_pendidikan) }}
                            {{ $santri->kelas ? '· Kelas '.$santri->kelas : '' }}
                            {{ $santri->kamar ? '· Kamar '.$santri->kamar : '' }}
                            @if ($santri->kelasModel?->waliKelas)
                                · Wali Kelas: {{ $santri->kelasModel->waliKelas->nama }}
                            @endif
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.pembinaan.index', array_filter(['jenjang' => $filterJenjang])) }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-xl border border-emerald-200 bg-white px-4 py-2.5 text-[11px] font-black text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-500/20 dark:bg-slate-900 dark:text-emerald-300 sm:self-auto">
                    <i class="fa-solid fa-arrow-left"></i> Pilih santri lain
                </a>
            </section>

            {{-- NAVIGASI CEPAT --}}
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Langsung ke:</span>
                <a href="#hafalan"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                    <i class="fa-solid fa-book-quran"></i> Hafalan
                </a>
                <a href="#pelanggaran"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                    <i class="fa-solid fa-triangle-exclamation"></i> Pelanggaran
                </a>
                <a href="#presensi"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                    <i class="fa-solid fa-clipboard-check"></i> Presensi
                </a>
            </div>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">

                {{-- HAFALAN --}}
                <section id="hafalan" class="scroll-mt-24 {{ $card }}">
                    <div class="mb-4 flex items-start gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                        <span
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-sm text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <i class="fa-solid fa-book-quran"></i>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Hafalan / Setoran</h2>
                            <p class="mt-0.5 text-[10px] text-slate-400">Catat setoran, ziyadah, dan murojaah.</p>
                        </div>
                        <span
                            class="ml-auto shrink-0 rounded-xl bg-slate-50 px-2.5 py-1 text-[10px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                            {{ $santri->hafalan->count() }}
                        </span>
                    </div>

                    @if ($bolehUbah)
                        <form method="POST" action="{{ route('admin.pembinaan.hafalan.store') }}" class="space-y-4">
                            @csrf
                            <input type="hidden" name="santri_id" value="{{ $santri->id }}">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="{{ $lb }}">Tanggal</label>
                                    <input type="date" name="tanggal" value="{{ now()->toDateString() }}" required
                                        class="{{ $in }}">
                                </div>
                                <div>
                                    <label class="{{ $lb }}">Jenis</label>
                                    <select name="jenis" required class="{{ $in }}">
                                        @foreach ($jenisHafalan as $k => $label)
                                            <option value="{{ $k }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="{{ $lb }}">Surat</label>
                                    <input type="text" name="surat" maxlength="100" class="{{ $in }}"
                                        placeholder="Al-Baqarah">
                                </div>
                                <div>
                                    <label class="{{ $lb }}">Ayat</label>
                                    <input type="text" name="ayat" maxlength="50" class="{{ $in }}"
                                        placeholder="1-5">
                                </div>
                                <div>
                                    <label class="{{ $lb }}">Juz</label>
                                    <input type="text" name="juz" maxlength="10" class="{{ $in }}" placeholder="1">
                                </div>
                                <div>
                                    <label class="{{ $lb }}">Nilai (0-100)</label>
                                    <input type="number" name="nilai" min="0" max="100" step="0.01"
                                        class="{{ $in }}">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="{{ $lb }}">Predikat</label>
                                    <input type="text" name="predikat" maxlength="30" class="{{ $in }}"
                                        placeholder="Mumtaz / Jayyid">
                                </div>
                            </div>
                            <div>
                                <label class="{{ $lb }}">Catatan</label>
                                <textarea name="catatan" rows="2" maxlength="1000" class="{{ $in }}"
                                    placeholder="Keterangan singkat setoran (opsional)"></textarea>
                            </div>
                            <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                                <i class="fa-solid fa-floppy-disk"></i> Simpan Setoran
                            </button>
                        </form>
                    @endif

                    <div class="mt-5 space-y-2">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Riwayat Terakhir</p>
                        @forelse ($santri->hafalan as $h)
                            <div
                                class="flex items-start justify-between gap-3 rounded-2xl border border-slate-100 bg-slate-50/60 px-3.5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold text-slate-800 dark:text-slate-100">
                                        {{ $h->labelJenis() }} · {{ $h->surat ?: '-' }} {{ $h->ayat ? 'ayat '.$h->ayat : '' }}
                                        {{ $h->juz ? '· Juz '.$h->juz : '' }}
                                    </p>
                                    <p class="mt-0.5 text-[10px] text-slate-400">
                                        {{ $h->tanggal?->translatedFormat('d M Y') }}
                                        @if ($h->nilai !== null) · Nilai {{ rtrim(rtrim(number_format((float) $h->nilai, 2, ',', '.'), '0'), ',') }} @endif
                                        @if ($h->predikat) · {{ $h->predikat }} @endif
                                    </p>
                                    @if ($h->catatan)
                                        <p class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">{{ $h->catatan }}</p>
                                    @endif
                                </div>
                                @if ($bolehUbah)
                                    <form method="POST" action="{{ route('admin.pembinaan.hafalan.hapus', $h) }}"
                                        onsubmit="return confirm('Hapus catatan hafalan ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-rose-50 text-rose-600 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300"
                                            title="Hapus">
                                            <i class="fa-solid fa-trash text-[11px]"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <div
                                class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center text-[11px] text-slate-400 dark:border-slate-700">
                                Belum ada catatan hafalan.
                            </div>
                        @endforelse
                    </div>
                </section>

                {{-- PELANGGARAN --}}
                <section id="pelanggaran" class="scroll-mt-24 {{ $card }}">
                    <div class="mb-4 flex items-start gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                        <span
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-rose-50 text-sm text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Pelanggaran &amp; Pembinaan</h2>
                            <p class="mt-0.5 text-[10px] text-slate-400">Catatan tetap terlihat pada riwayat alumni.</p>
                        </div>
                        <span
                            class="ml-auto shrink-0 rounded-xl bg-slate-50 px-2.5 py-1 text-[10px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                            {{ $santri->pelanggaran->count() }}
                        </span>
                    </div>

                    @if ($bolehUbah)
                        <form method="POST" action="{{ route('admin.pembinaan.pelanggaran.store') }}"
                            class="space-y-4">
                            @csrf
                            <input type="hidden" name="santri_id" value="{{ $santri->id }}">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="{{ $lb }}">Tanggal</label>
                                    <input type="date" name="tanggal" value="{{ now()->toDateString() }}" required
                                        class="{{ $in }}">
                                </div>
                                <div>
                                    <label class="{{ $lb }}">Poin</label>
                                    <input type="number" name="poin" min="0" max="1000" value="0"
                                        class="{{ $in }}">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="{{ $lb }}">Jenis Pelanggaran</label>
                                    <input type="text" name="jenis" required maxlength="100" class="{{ $in }}"
                                        placeholder="Telat sholat Subuh">
                                </div>
                            </div>
                            <div>
                                <label class="{{ $lb }}">Deskripsi</label>
                                <textarea name="deskripsi" rows="2" maxlength="1000" class="{{ $in }}"
                                    placeholder="Kronologi singkat (opsional)"></textarea>
                            </div>
                            <div>
                                <label class="{{ $lb }}">Tindakan / Pembinaan</label>
                                <textarea name="tindakan" rows="2" maxlength="1000" class="{{ $in }}"
                                    placeholder="Bimbingan yang diberikan (opsional)"></textarea>
                            </div>
                            <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-rose-700">
                                <i class="fa-solid fa-floppy-disk"></i> Simpan Pelanggaran
                            </button>
                        </form>
                    @endif

                    <div class="mt-5 space-y-2">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Riwayat Terakhir</p>
                        @forelse ($santri->pelanggaran as $pel)
                            <div
                                class="flex items-start justify-between gap-3 rounded-2xl border border-slate-100 bg-slate-50/60 px-3.5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                                <div class="min-w-0">
                                    <p class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold text-slate-800 dark:text-slate-100">
                                        {{ $pel->jenis }}
                                        <span
                                            class="rounded-full bg-rose-100 px-2 py-0.5 text-[9px] font-black text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">
                                            {{ $pel->poin }} poin
                                        </span>
                                    </p>
                                    <p class="mt-0.5 text-[10px] text-slate-400">
                                        {{ $pel->tanggal?->translatedFormat('d M Y') }}</p>
                                    @if ($pel->deskripsi)
                                        <p class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">{{ $pel->deskripsi }}</p>
                                    @endif
                                    @if ($pel->tindakan)
                                        <p class="mt-0.5 text-[10px] font-bold text-emerald-600 dark:text-emerald-400">
                                            Tindakan: {{ $pel->tindakan }}</p>
                                    @endif
                                </div>
                                @if ($bolehUbah)
                                    <form method="POST" action="{{ route('admin.pembinaan.pelanggaran.hapus', $pel) }}"
                                        onsubmit="return confirm('Hapus catatan pelanggaran ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-rose-50 text-rose-600 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300"
                                            title="Hapus">
                                            <i class="fa-solid fa-trash text-[11px]"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <div
                                class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center text-[11px] text-slate-400 dark:border-slate-700">
                                Belum ada catatan pelanggaran.
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            {{-- PRESENSI --}}
            <section id="presensi" class="scroll-mt-24 {{ $card }}">
                <div class="mb-4 flex items-start gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-sm text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-clipboard-check"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Presensi Kegiatan</h2>
                        <p class="mt-0.5 text-[10px] text-slate-400">Sholat berjamaah, tahfidz, sekolah formal, kegiatan asrama, dan piket kamar.</p>
                    </div>
                    <span
                        class="ml-auto shrink-0 rounded-xl bg-slate-50 px-2.5 py-1 text-[10px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                        {{ $santri->absensi->count() }}
                    </span>
                </div>

                @if ($bolehUbah)
                    <form method="POST" action="{{ route('admin.pembinaan.absensi.store') }}"
                        class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
                        @csrf
                        <input type="hidden" name="santri_id" value="{{ $santri->id }}">
                        <div>
                            <label class="{{ $lb }}">Tanggal</label>
                            <input type="date" name="tanggal" value="{{ now()->toDateString() }}" required
                                class="{{ $in }}">
                        </div>
                        <div>
                            <label class="{{ $lb }}">Kegiatan</label>
                            <select name="jenis_kegiatan" required class="{{ $in }}">
                                @foreach ($jenisKegiatan as $keg)
                                    <option value="{{ $keg }}">{{ $keg }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="{{ $lb }}">Status</label>
                            <select name="status_kehadiran" required class="{{ $in }}">
                                @foreach ($statusAbsensi as $k => $label)
                                    <option value="{{ $k }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="lg:col-span-2">
                            <label class="{{ $lb }}">Keterangan</label>
                            <div class="flex gap-2">
                                <input type="text" name="keterangan" maxlength="1000" class="{{ $in }}"
                                    placeholder="Opsional">
                                <button type="submit"
                                    class="grid h-[42px] w-11 shrink-0 place-items-center rounded-xl bg-emerald-700 text-white shadow-sm transition hover:bg-emerald-800"
                                    title="Simpan presensi">
                                    <i class="fa-solid fa-check"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                @endif

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[560px] text-left text-xs">
                        <thead>
                            <tr
                                class="bg-slate-50 text-[10px] uppercase tracking-wider text-slate-400 dark:bg-slate-800/50">
                                <th class="px-3 py-2.5 font-black">Tanggal</th>
                                <th class="px-3 py-2.5 font-black">Kegiatan</th>
                                <th class="px-3 py-2.5 font-black">Status</th>
                                <th class="px-3 py-2.5 font-black">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($santri->absensi as $ab)
                                @php
                                    $badge = match ($ab->status_kehadiran) {
                                        'hadir' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                                        'izin' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300',
                                        'sakit' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
                                        default => 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
                                    };
                                @endphp
                                <tr class="transition hover:bg-emerald-50/50 dark:hover:bg-slate-800/40">
                                    <td class="whitespace-nowrap px-3 py-2.5 text-slate-500 dark:text-slate-400">
                                        {{ $ab->tanggal?->translatedFormat('d M Y') ?? '-' }}</td>
                                    <td class="px-3 py-2.5 font-bold text-slate-700 dark:text-slate-200">
                                        {{ $ab->jenis_kegiatan ?? 'Kegiatan' }}</td>
                                    <td class="px-3 py-2.5">
                                        <span
                                            class="rounded-full px-2 py-0.5 text-[10px] font-black {{ $badge }}">{{ $statusAbsensi[$ab->status_kehadiran] ?? $ab->status_kehadiran }}</span>
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-500 dark:text-slate-400">{{ $ab->keterangan ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-3 py-8 text-center text-[11px] text-slate-400">
                                        Belum ada catatan presensi.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>

    @unless ($santri)
        <script>
            // Anchor #hafalan hanya ada setelah santri dipilih. Arahkan ke langkah pertama.
            if (window.location.hash === '#hafalan') {
                window.location.hash = '#pilih-santri';
            }
        </script>
    @endunless
@endsection
