@extends('layouts.admin')

@section('title', 'Pengelolaan Prestasi - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $bolehUbah = auth()->user()->bisa('prestasi.ubah');
        $semua = collect($prestasi->items());
        $juaraCount = $semua->filter(fn ($p) => (int) $p->peringkat > 0)->count();
        $penghargaanCount = $semua->count() - $juaraCount;
        $tahunTerbaru = $semua->max('tahun');

        $tingkatBadge = fn ($tingkat) => match ($tingkat) {
            'Internasional' => 'bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-300',
            'Nasional' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
            'Provinsi' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300',
            'Kabupaten' => 'bg-teal-100 text-teal-700 dark:bg-teal-500/20 dark:text-teal-300',
            default => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
        };

        $labelPrestasi = fn ($p) => filled($p->label)
            ? $p->label
            : ((int) $p->peringkat > 0 ? 'Juara '.(int) $p->peringkat : 'Penghargaan');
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
                        <i class="fa-solid fa-trophy"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-200">Prestasi santri</p>
                        <h1 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">Pengelolaan Prestasi</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Kelola capaian dan penghargaan santri yang tampil di halaman publik. Data dapat dibatasi
                            per jenjang tanpa mengubah hak akses.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-award"></i> {{ $prestasi->total() }} prestasi
                    </span>
                    <a href="{{ route('prestasi.index') }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                        <i class="fa-solid fa-up-right-from-square"></i> Lihat Publik
                    </a>
                    @if ($bolehUbah)
                        <a href="{{ route('admin.dashboard.jenjang.prestasi.form') }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                            <i class="fa-solid fa-user-plus"></i> Input dari Santri
                        </a>
                        <a href="{{ route('admin.prestasi.create') }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                            <i class="fa-solid fa-plus"></i> Tambah Manual
                        </a>
                    @else
                        <a href="{{ route('admin.dashboard.jenjang.prestasi.form') }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                            <i class="fa-solid fa-eye"></i> Lihat Input Prestasi
                        </a>
                        <span
                            class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90">
                            <i class="fa-solid fa-shield-halved"></i> Mode monitoring
                        </span>
                    @endif
                </div>
            </div>
        </section>

        {{-- FILTER JENJANG --}}
        @if ($bisaFilterJenjang ?? false)
            <form method="GET" action="{{ route('admin.prestasi.index') }}"
                class="rounded-3xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-layer-group"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Filter jenjang</h2>
                        <p class="text-[10px] text-slate-400">
                            Menampilkan prestasi satu jenjang, atau seluruh jenjang bila tidak dipilih.
                        </p>
                    </div>
                    @if (filled($filterJenjang ?? null))
                        <span
                            class="rounded-lg bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                            Filter aktif
                        </span>
                    @endif
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <select name="jenjang"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 sm:w-72">
                        <option value="">Semua jenjang</option>
                        @foreach ($daftarJenjang as $j)
                            <option value="{{ $j['slug'] }}" @selected(($filterJenjang ?? '') === $j['slug'])>
                                {{ $j['kode'] }} — {{ $j['nama'] }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                        <i class="fa-solid fa-filter"></i> Terapkan
                    </button>
                    @if (filled($filterJenjang ?? null))
                        <a href="{{ route('admin.prestasi.index') }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-[11px] font-bold text-slate-500 transition hover:text-slate-700 dark:border-slate-700 dark:text-slate-400">
                            <i class="fa-solid fa-rotate-left"></i> Reset
                        </a>
                    @endif
                </div>
            </form>
        @elseif (filled($namaJenjangAdmin ?? null))
            <div
                class="flex items-center gap-2.5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-[11px] font-bold text-amber-800 shadow-sm dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                <i class="fa-solid fa-lock"></i>
                Data dibatasi pada jenjang <b>{{ $namaJenjangAdmin }}</b>.
            </div>
        @endif

        {{-- RINGKASAN --}}
        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total prestasi</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $prestasi->total() }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Sesuai filter jenjang</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-trophy"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Juara</p>
                        <p class="mt-1 text-2xl font-black text-amber-700 dark:text-amber-400">{{ $juaraCount }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Di halaman ini</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <i class="fa-solid fa-medal"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Penghargaan</p>
                        <p class="mt-1 text-2xl font-black text-teal-700 dark:text-teal-400">{{ $penghargaanCount }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Non-juara di halaman ini</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-400">
                        <i class="fa-solid fa-award"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Tahun terbaru</p>
                        <p class="mt-1 text-2xl font-black text-emerald-700 dark:text-emerald-400">{{ $tahunTerbaru ?? '-' }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Di halaman ini</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-calendar-check"></i>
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

        {{-- DAFTAR PRESTASI --}}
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
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Daftar prestasi</h2>
                        <p class="text-[10px] text-slate-400">
                            {{ $bolehUbah ? 'Ubah atau hapus data lewat kolom aksi.' : 'Halaman ini hanya untuk monitoring.' }}
                        </p>
                    </div>
                </div>
                <span
                    class="self-start rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300 sm:self-center">
                    {{ $prestasi->count() }} data tampil
                </span>
            </div>

            {{-- MOBILE: KARTU --}}
            <div class="space-y-3 p-4 sm:hidden">
                @forelse ($prestasi as $p)
                    <div class="rounded-2xl border border-slate-200/70 bg-slate-50/80 p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-800/50">
                        <div class="flex items-start gap-3">
                            <span
                                class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                                <i class="fa-solid {{ (int) $p->peringkat > 0 ? 'fa-medal' : 'fa-award' }}"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-black leading-snug text-slate-900 dark:text-white">{{ $p->judul }}</p>
                                <p class="mt-0.5 text-[10px] text-slate-400">{{ $p->nama }} · {{ $p->kelas }}</p>
                            </div>
                            <span
                                class="shrink-0 rounded-lg bg-amber-100 px-2 py-1 text-[10px] font-bold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                {{ $labelPrestasi($p) }}
                            </span>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            <span class="rounded-lg bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                {{ $p->kategori }}
                            </span>
                            <span class="rounded-lg px-2 py-1 text-[10px] font-bold {{ $tingkatBadge($p->tingkat) }}">
                                {{ $p->tingkat }}
                            </span>
                            <span class="rounded-lg bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                {{ $p->tahun }}
                            </span>
                        </div>

                        @if (filled($p->wilayah))
                            <p class="mt-2 text-[10px] text-slate-500 dark:text-slate-400">
                                <i class="fa-solid fa-location-dot mr-1 text-slate-400"></i>{{ $p->wilayah }}
                            </p>
                        @endif

                        @if (filled($p->deskripsi))
                            <p class="mt-2 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">{{ $p->deskripsi }}</p>
                        @endif

                        <div class="mt-3 flex items-center justify-end gap-1.5 border-t border-slate-200/70 pt-3 dark:border-slate-700/60">
                            @if ($bolehUbah)
                                <a href="{{ route('admin.prestasi.edit', $p) }}"
                                    class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1.5 text-[10px] font-bold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300">
                                    <i class="fa-solid fa-pen"></i> Ubah
                                </a>
                                <form action="{{ route('admin.prestasi.destroy', $p) }}" method="POST"
                                    onsubmit="return confirm('Hapus prestasi ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                        <i class="fa-solid fa-trash"></i> Hapus
                                    </button>
                                </form>
                            @else
                                <span class="inline-flex items-center gap-1 text-[10px] font-bold italic text-slate-400">
                                    <i class="fa-solid fa-eye"></i> Hanya baca
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center">
                        <span
                            class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                            <i class="fa-regular fa-folder-open text-lg"></i>
                        </span>
                        <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">Belum ada data prestasi</p>
                        <p class="mt-1 text-[11px] text-slate-400">Coba jenjang lain atau tambahkan prestasi baru.</p>
                    </div>
                @endforelse
            </div>

            {{-- DESKTOP: TABEL --}}
            <div class="hidden overflow-x-auto custom-scrollbar sm:block">
                <table class="w-full min-w-[880px] border-collapse text-left text-xs">
                    <thead
                        class="bg-slate-50/90 text-[10px] uppercase tracking-wider text-slate-400 backdrop-blur dark:bg-slate-800/60">
                        <tr class="border-b border-slate-100 dark:border-slate-800">
                            <th class="px-5 py-3 font-extrabold">Judul</th>
                            <th class="px-4 py-3 font-extrabold">Nama / Kelas</th>
                            <th class="px-4 py-3 font-extrabold">Kategori</th>
                            <th class="px-4 py-3 font-extrabold">Tingkat</th>
                            <th class="px-4 py-3 font-extrabold">Tahun</th>
                            <th class="px-4 py-3 font-extrabold">Label</th>
                            <th class="px-4 py-3 text-right font-extrabold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-slate-800 dark:text-slate-300">
                        @forelse ($prestasi as $p)
                            <tr class="transition hover:bg-emerald-50/40 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                                            <i class="fa-solid {{ (int) $p->peringkat > 0 ? 'fa-medal' : 'fa-award' }} text-xs"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <p class="max-w-[260px] truncate font-black text-slate-900 dark:text-white" title="{{ $p->judul }}">
                                                {{ $p->judul }}
                                            </p>
                                            <p class="mt-0.5 max-w-[260px] truncate text-[10px] text-slate-400" title="{{ $p->deskripsi }}">
                                                {{ filled($p->deskripsi) ? $p->deskripsi : $p->wilayah }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-bold text-slate-900 dark:text-white">{{ $p->nama }}</p>
                                    <p class="mt-0.5 text-[10px] text-slate-400">{{ $p->kelas }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span
                                        class="inline-block rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                        {{ $p->kategori }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-block rounded-lg px-2.5 py-1 text-[10px] font-bold {{ $tingkatBadge($p->tingkat) }}">
                                        {{ $p->tingkat }}
                                    </span>
                                    <p class="mt-0.5 text-[10px] text-slate-400">{{ $p->wilayah }}</p>
                                </td>
                                <td class="px-4 py-3.5 font-mono font-bold text-slate-900 dark:text-white">{{ $p->tahun }}</td>
                                <td class="px-4 py-3.5">
                                    <span
                                        class="inline-block rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-black text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                        {{ $labelPrestasi($p) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    @if ($bolehUbah)
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            <a href="{{ route('admin.prestasi.edit', $p) }}"
                                                class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1.5 text-[10px] font-bold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300">
                                                <i class="fa-solid fa-pen"></i> Ubah
                                            </a>
                                            <form action="{{ route('admin.prestasi.destroy', $p) }}" method="POST"
                                                class="inline-block" onsubmit="return confirm('Hapus prestasi ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                                    <i class="fa-solid fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold italic text-slate-400">
                                            <i class="fa-solid fa-eye"></i> Hanya baca
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-14 text-center">
                                    <span
                                        class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                        <i class="fa-regular fa-folder-open text-lg"></i>
                                    </span>
                                    <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">Belum ada data prestasi</p>
                                    <p class="mt-1 text-[11px] text-slate-400">Coba jenjang lain atau tambahkan prestasi baru.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($prestasi->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                    {{ $prestasi->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
