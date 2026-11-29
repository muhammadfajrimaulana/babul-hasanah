@extends('layouts.admin')

@section('title', 'Manajemen Berita - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $cari = trim((string) request('q', ''));
        $filterAktif = $cari !== '' || $status !== '';
        $statusInfo = fn ($nilai) => $nilai === 'published'
            ? ['label' => 'Terbit', 'kelas' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300']
            : ['label' => 'Draft', 'kelas' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'];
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
                        <i class="fa-solid fa-newspaper"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-200">Publikasi</p>
                        <h2 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">Manajemen Berita</h2>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Publikasikan informasi dan kegiatan terbaru Pondok Pesantren Babul Hasanah. Berita berstatus
                            <b>Terbit</b> langsung tampil di halaman publik.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-newspaper"></i> {{ $jumlah['semua'] }} berita
                    </span>
                    <a href="{{ route('berita.index') }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                        <i class="fa-solid fa-up-right-from-square"></i> Lihat Publik
                    </a>
                    <a href="{{ route('admin.berita.create') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                        <i class="fa-solid fa-plus"></i> Tambah Berita Baru
                    </a>
                </div>
            </div>
        </section>

        {{-- RINGKASAN --}}
        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total berita</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $jumlah['semua'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Semua status</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-newspaper"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Terbit</p>
                        <p class="mt-1 text-2xl font-black text-emerald-700 dark:text-emerald-400">{{ $jumlah['published'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Tampil di publik</p>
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
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Draft</p>
                        <p class="mt-1 text-2xl font-black text-slate-700 dark:text-slate-300">{{ $jumlah['draft'] }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Belum dipublikasikan</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                        <i class="fa-solid fa-file-pen"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Halaman ini</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $beritas->count() }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Dari {{ $beritas->total() }} hasil filter</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-400">
                        <i class="fa-solid fa-list-check"></i>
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
                    <h3 class="text-sm font-black text-slate-900 dark:text-white">Cari berita</h3>
                    <p class="text-[10px] text-slate-400">Cari berdasarkan judul, lalu saring berdasarkan status.</p>
                </div>
                @if ($filterAktif)
                    <span
                        class="rounded-lg bg-amber-50 px-2.5 py-1 text-[10px] font-black text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                        Filter aktif
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_180px_auto] sm:items-end">
                <div>
                    <label for="q" class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Kata kunci</label>
                    <div class="relative">
                        <i
                            class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                        <input id="q" type="text" name="q" value="{{ $cari }}" placeholder="Cari judul berita..."
                            class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3 text-xs text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    </div>
                </div>

                <div>
                    <label for="status"
                        class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Status</label>
                    <select id="status" name="status"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <option value="">Semua status</option>
                        <option value="published" @selected($status === 'published')>Terbit</option>
                        <option value="draft" @selected($status === 'draft')>Draft</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                        <i class="fa-solid fa-magnifying-glass"></i> Cari
                    </button>
                    @if ($filterAktif)
                        <a href="{{ route('admin.berita.index') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2.5 text-[11px] font-bold text-slate-500 transition hover:text-slate-700 dark:border-slate-700 dark:text-slate-400">
                            <i class="fa-solid fa-rotate-left"></i> Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- DAFTAR BERITA --}}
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
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">Daftar berita</h3>
                        <p class="text-[10px] text-slate-400">Kelola artikel dan publikasinya ke halaman depan.</p>
                    </div>
                </div>
                <span
                    class="self-start rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300 sm:self-center">
                    Menampilkan {{ $beritas->count() }} dari {{ $beritas->total() }} berita
                </span>
            </div>

            {{-- MOBILE: KARTU --}}
            <div class="space-y-3 p-4 sm:hidden">
                @forelse ($beritas as $berita)
                    @php $info = $statusInfo($berita->status); @endphp
                    <div class="rounded-2xl border border-slate-200/70 bg-slate-50/80 p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-800/50">
                        <div class="flex items-start gap-3">
                            <img src="{{ $berita->gambar_url }}" alt="Gambar {{ $berita->judul }}"
                                class="h-14 w-16 shrink-0 rounded-xl border border-slate-100 object-cover dark:border-slate-700">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-black leading-snug text-slate-900 dark:text-white">{{ $berita->judul }}</p>
                                <p class="mt-1 truncate font-mono text-[10px] text-slate-400">{{ $berita->slug }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $info['kelas'] }}">
                                {{ $info['label'] }}
                            </span>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-1.5 text-[10px]">
                            <span
                                class="rounded-lg bg-white px-2 py-1 font-bold text-slate-600 dark:bg-slate-900 dark:text-slate-300">
                                {{ $berita->kategori }}
                            </span>
                            <span
                                class="rounded-lg bg-white px-2 py-1 font-semibold text-slate-500 dark:bg-slate-900 dark:text-slate-400">
                                {{ ($berita->published_at ?: $berita->created_at)?->translatedFormat('d M Y, H:i') ?? '-' }}
                            </span>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            @if ($berita->status === 'published')
                                <a href="{{ route('berita.show', $berita->slug) }}" target="_blank" rel="noopener"
                                    class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300">
                                    <i class="fa-solid fa-eye"></i> Lihat
                                </a>
                            @endif
                            <a href="{{ route('admin.berita.edit', $berita) }}"
                                class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1.5 text-[10px] font-bold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300">
                                <i class="fa-solid fa-pen"></i> Edit
                            </a>
                            <form action="{{ route('admin.berita.destroy', $berita) }}" method="POST"
                                onsubmit="return confirm('Hapus berita ini?')">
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
                        {{ $filterAktif ? 'Berita yang dicari tidak ditemukan.' : 'Belum ada berita yang tersimpan.' }}
                    </div>
                @endforelse
            </div>

            {{-- DESKTOP: TABEL --}}
            <div class="hidden overflow-x-auto custom-scrollbar sm:block">
                <table class="w-full min-w-[800px] border-collapse text-left text-xs">
                    <thead
                        class="bg-slate-50/90 text-[10px] uppercase tracking-wider text-slate-400 backdrop-blur dark:bg-slate-800/60">
                        <tr class="border-b border-slate-100 dark:border-slate-800">
                            <th class="px-5 py-3 font-extrabold">Judul berita</th>
                            <th class="px-4 py-3 font-extrabold">Kategori</th>
                            <th class="px-4 py-3 text-center font-extrabold">Status</th>
                            <th class="px-4 py-3 font-extrabold">Tanggal publikasi</th>
                            <th class="px-4 py-3 text-right font-extrabold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-slate-800 dark:text-slate-300">
                        @forelse ($beritas as $berita)
                            @php $info = $statusInfo($berita->status); @endphp
                            <tr class="transition hover:bg-emerald-50/40 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $berita->gambar_url }}" alt="Gambar {{ $berita->judul }}"
                                            class="h-10 w-14 shrink-0 rounded-xl border border-slate-100 object-cover dark:border-slate-700">
                                        <div class="min-w-0">
                                            <p class="max-w-[320px] truncate font-black text-slate-900 dark:text-white"
                                                title="{{ $berita->judul }}">{{ $berita->judul }}</p>
                                            <p class="mt-0.5 truncate font-mono text-[10px] text-slate-400">{{ $berita->slug }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span
                                        class="inline-block rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                        {{ $berita->kategori }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-block rounded-full px-2.5 py-1 text-[10px] font-bold {{ $info['kelas'] }}">
                                        {{ $info['label'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-slate-500 dark:text-slate-400">
                                    {{ ($berita->published_at ?: $berita->created_at)?->translatedFormat('d M Y, H:i') ?? '-' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        @if ($berita->status === 'published')
                                            <a href="{{ route('berita.show', $berita->slug) }}" target="_blank" rel="noopener"
                                                class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300">
                                                <i class="fa-solid fa-eye"></i> Lihat
                                            </a>
                                        @endif
                                        <a href="{{ route('admin.berita.edit', $berita) }}"
                                            class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1.5 text-[10px] font-bold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </a>
                                        <form action="{{ route('admin.berita.destroy', $berita) }}" method="POST"
                                            class="inline-block" onsubmit="return confirm('Hapus berita ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1.5 text-[10px] font-bold text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                                <i class="fa-solid fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-14 text-center">
                                    <span
                                        class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                        <i class="fa-regular fa-newspaper text-lg"></i>
                                    </span>
                                    <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">
                                        {{ $filterAktif ? 'Berita tidak ditemukan' : 'Belum ada berita' }}
                                    </p>
                                    <p class="mt-1 text-[11px] text-slate-400">
                                        {{ $filterAktif ? 'Coba ubah kata kunci atau status.' : 'Mulai dengan menambahkan berita baru.' }}
                                    </p>
                                    @if ($filterAktif)
                                        <a href="{{ route('admin.berita.index') }}"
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

            @if ($beritas->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                    {{ $beritas->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
