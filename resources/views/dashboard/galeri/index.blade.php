@extends('layouts.admin')

@section('title', 'Manajemen Galeri - Pondok Pesantren Babul Hasanah')

@section('content')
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
                        <i class="fa-solid fa-images"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-200">Dokumentasi</p>
                        <h2 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">Manajemen Galeri</h2>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Kelola album foto dan video kegiatan Pondok Pesantren Babul Hasanah. Album yang tersimpan
                            langsung tampil di halaman publik.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-images"></i> {{ $statistik['album'] }} album
                    </span>
                    <a href="{{ route('galeri') }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                        <i class="fa-solid fa-up-right-from-square"></i> Lihat Publik
                    </a>
                    <a href="{{ route('admin.galeri.create') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                        <i class="fa-solid fa-plus"></i> Tambah Album Baru
                    </a>
                </div>
            </div>
        </section>

        {{-- RINGKASAN --}}
        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total album</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $statistik['album'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Dokumentasi tersimpan</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-images"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total foto</p>
                        <p class="mt-1 text-2xl font-black text-teal-700 dark:text-teal-400">{{ $statistik['foto'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Di seluruh album</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-400">
                        <i class="fa-regular fa-image"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total video</p>
                        <p class="mt-1 text-2xl font-black text-rose-700 dark:text-rose-400">{{ $statistik['video'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Upload &amp; tautan</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                        <i class="fa-solid fa-video"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Kategori</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $statistik['kategori'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Jenis dokumentasi</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-lime-50 text-lime-700 dark:bg-lime-500/10 dark:text-lime-400">
                        <i class="fa-solid fa-tags"></i>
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

        {{-- FILTER --}}
        <form method="GET"
            class="rounded-3xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <h3 class="text-sm font-black text-slate-900 dark:text-white">Cari album</h3>
                    <p class="text-[10px] text-slate-400">Cari berdasarkan judul atau kategori.</p>
                </div>
                @if ($cari !== '')
                    <span
                        class="rounded-lg bg-amber-50 px-2.5 py-1 text-[10px] font-black text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                        Filter aktif
                    </span>
                @endif
                <span
                    class="rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    Menampilkan {{ $albums->count() }} dari {{ $albums->total() }} album
                </span>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
                <div>
                    <label for="q" class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Kata kunci</label>
                    <div class="relative">
                        <i
                            class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                        <input id="q" type="text" name="q" value="{{ $cari }}"
                            placeholder="Judul atau kategori album..."
                            class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3 text-xs text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                        <i class="fa-solid fa-magnifying-glass"></i> Cari
                    </button>
                    @if ($cari !== '')
                        <a href="{{ route('admin.galeri.index') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2.5 text-[11px] font-bold text-slate-500 transition hover:text-slate-700 dark:border-slate-700 dark:text-slate-400">
                            <i class="fa-solid fa-rotate-left"></i> Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- DAFTAR ALBUM --}}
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
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">Daftar album</h3>
                        <p class="text-[10px] text-slate-400">Pratinjau sampul, jumlah media, dan tanggal kegiatan.</p>
                    </div>
                </div>
                <span
                    class="self-start rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300 sm:self-center">
                    {{ $albums->total() }} album ditemukan
                </span>
            </div>

            {{-- MOBILE: KARTU --}}
            <div class="space-y-3 p-4 sm:hidden">
                @forelse ($albums as $album)
                    @php
                        $cover = $album->sampul
                            ?? $album->media->firstWhere('tipe', 'foto')?->path
                            ?? $album->media->first(fn ($m) => $m->poster)?->poster;
                        $coverUrl = \App\Support\GambarPublik::dariStorage($cover);
                    @endphp
                    <div class="rounded-2xl border border-slate-200/70 bg-slate-50/80 p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-800/50">
                        <div class="flex items-start gap-3">
                            <div
                                class="grid h-16 w-20 shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-slate-900">
                                @if ($coverUrl)
                                    <img src="{{ $coverUrl }}" alt="{{ $album->judul }}"
                                        class="h-full w-full object-cover">
                                @else
                                    <i
                                        class="fa-solid {{ $album->video_count ? 'fa-video text-rose-500' : 'fa-image text-slate-400' }}"></i>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-black leading-snug text-slate-900 dark:text-white">{{ $album->judul }}</p>
                                <p class="mt-1 text-[10px] text-slate-400">
                                    {{ \App\Models\Album::kategoriBaku($album->kategori) }} · {{ ($album->tanggal ?? $album->created_at)?->translatedFormat('d M Y') }}
                                </p>
                                @if (filled($album->deskripsi))
                                    <p class="mt-1 line-clamp-2 text-[10px] text-slate-500 dark:text-slate-400">
                                        {{ $album->deskripsi }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            <span
                                class="rounded-lg bg-teal-50 px-2 py-1 text-[10px] font-bold text-teal-700 dark:bg-teal-500/10 dark:text-teal-300">
                                <i class="fa-regular fa-image"></i> {{ $album->foto_count }} foto
                            </span>
                            <span
                                class="rounded-lg bg-rose-50 px-2 py-1 text-[10px] font-bold text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">
                                <i class="fa-solid fa-circle-play"></i> {{ $album->video_count }} video
                            </span>
                            <form action="{{ route('admin.galeri.destroy', $album) }}" method="POST"
                                onsubmit="return confirm('Hapus album ini beserta semua foto dan videonya?')"
                                class="ml-auto">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                    <i class="fa-solid fa-trash"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center text-xs italic text-slate-400 dark:text-slate-500">
                        {{ $cari !== '' ? 'Album yang dicari tidak ditemukan.' : 'Belum ada album. Klik “Tambah Album Baru” untuk mulai.' }}
                    </div>
                @endforelse
            </div>

            {{-- DESKTOP: TABEL --}}
            <div class="hidden overflow-x-auto custom-scrollbar sm:block">
                <table class="w-full min-w-[820px] border-collapse text-left text-xs">
                    <thead
                        class="bg-slate-50/90 text-[10px] uppercase tracking-wider text-slate-400 backdrop-blur dark:bg-slate-800/60">
                        <tr class="border-b border-slate-100 dark:border-slate-800">
                            <th class="px-5 py-3 font-extrabold">Pratinjau</th>
                            <th class="px-4 py-3 font-extrabold">Judul &amp; kategori</th>
                            <th class="px-4 py-3 font-extrabold">Isi album</th>
                            <th class="px-4 py-3 font-extrabold">Tanggal</th>
                            <th class="px-4 py-3 text-right font-extrabold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-slate-800 dark:text-slate-300">
                        @forelse ($albums as $album)
                            @php
                                $cover = $album->sampul
                                    ?? $album->media->firstWhere('tipe', 'foto')?->path
                                    ?? $album->media->first(fn ($m) => $m->poster)?->poster;
                                $coverUrl = \App\Support\GambarPublik::dariStorage($cover);
                            @endphp
                            <tr class="transition hover:bg-emerald-50/40 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3.5">
                                    <div
                                        class="grid h-12 w-16 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-slate-800">
                                        @if ($coverUrl)
                                            <img src="{{ $coverUrl }}" alt="{{ $album->judul }}"
                                                class="h-full w-full object-cover">
                                        @else
                                            <i
                                                class="fa-solid {{ $album->video_count ? 'fa-video text-rose-500' : 'fa-image text-slate-400' }} text-xs"></i>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="max-w-[260px] truncate font-black text-slate-900 dark:text-white"
                                        title="{{ $album->judul }}">{{ $album->judul }}</p>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="rounded-md bg-emerald-50 px-2 py-0.5 text-[9px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            {{ \App\Models\Album::kategoriBaku($album->kategori) }}
                                        </span>
                                        @if (filled($album->deskripsi))
                                            <span class="max-w-[220px] truncate text-[10px] text-slate-400"
                                                title="{{ $album->deskripsi }}">{{ $album->deskripsi }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap gap-1.5">
                                        <span
                                            class="rounded-lg bg-teal-50 px-2 py-1 text-[10px] font-bold text-teal-700 dark:bg-teal-500/10 dark:text-teal-300">
                                            <i class="fa-regular fa-image"></i> {{ $album->foto_count }} foto
                                        </span>
                                        <span
                                            class="rounded-lg bg-rose-50 px-2 py-1 text-[10px] font-bold text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">
                                            <i class="fa-solid fa-circle-play"></i> {{ $album->video_count }} video
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-slate-500 dark:text-slate-400">
                                    {{ ($album->tanggal ?? $album->created_at)?->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <form action="{{ route('admin.galeri.destroy', $album) }}" method="POST"
                                        class="inline-block"
                                        onsubmit="return confirm('Hapus album ini beserta semua foto dan videonya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                            <i class="fa-solid fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-14 text-center">
                                    <span
                                        class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                        <i class="fa-solid fa-images text-lg"></i>
                                    </span>
                                    <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">
                                        {{ $cari !== '' ? 'Album tidak ditemukan' : 'Belum ada album' }}
                                    </p>
                                    <p class="mt-1 text-[11px] text-slate-400">
                                        {{ $cari !== '' ? 'Coba kata kunci lain atau reset filter.' : 'Klik “Tambah Album Baru” untuk mulai.' }}
                                    </p>
                                    @if ($cari !== '')
                                        <a href="{{ route('admin.galeri.index') }}"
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

            @if ($albums->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                    {{ $albums->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
