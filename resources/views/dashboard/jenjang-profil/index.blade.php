@extends('layouts.admin')

@section('title', 'Profil Jenjang')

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
                        <i class="fa-solid fa-graduation-cap"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-200">Konten &amp; Informasi</p>
                        <h1 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">Profil Jenjang</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Ubah isi halaman jenjang pendidikan: banner, profil, visi &amp; misi, kurikulum, keunggulan,
                            prospek lulusan, hingga sambutan ketua. Perubahan langsung tampil di halaman publik.
                        </p>
                    </div>
                </div>

                <a href="{{ route('profil.pembelajaran') }}" target="_blank" rel="noopener"
                    class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30 lg:self-auto">
                    <i class="fa-solid fa-up-right-from-square"></i> Lihat Halaman Pembelajaran
                </a>
            </div>
        </section>

        @if (session('success'))
            <div
                class="flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check text-sm text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- DAFTAR JENJANG --}}
        <section class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($daftar as $d)
                <article
                    class="group overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg dark:border-slate-800 dark:bg-slate-900">
                    <div class="relative h-40 overflow-hidden bg-emerald-900">
                        <img src="{{ $d['banner_url'] }}" alt="{{ $d['nama'] }}"
                            class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/80 via-emerald-950/10 to-transparent"></div>
                        <span
                            class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-black/45 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-white backdrop-blur">
                            <i class="fa-solid {{ $d['ikon'] }}"></i> {{ $d['kode'] }}
                        </span>
                        @if ($d['diubah'] > 0)
                            <span
                                class="absolute right-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-emerald-500/90 px-3 py-1 text-[10px] font-bold text-white">
                                <i class="fa-solid fa-pen text-[9px]"></i> {{ $d['diubah'] }} diubah
                            </span>
                        @else
                            <span
                                class="absolute right-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-1 text-[10px] font-bold text-white backdrop-blur">
                                Bawaan
                            </span>
                        @endif
                        <h2 class="absolute bottom-4 left-4 right-4 text-base font-black leading-tight text-white">
                            {{ $d['nama'] }}
                        </h2>
                    </div>

                    <div class="p-5">
                        <p class="line-clamp-2 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                            {{ $d['tagline'] }}
                        </p>
                        @if ($d['disembunyikan'] > 0)
                            <p
                                class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                <i class="fa-solid fa-eye-slash text-[9px]"></i>
                                {{ $d['disembunyikan'] }} section disembunyikan
                            </p>
                        @endif
                        <div class="mt-4 flex items-center gap-2">
                            <a href="{{ route('admin.jenjang-profil.edit', $d['slug']) }}"
                                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-700">
                                <i class="fa-solid fa-pen"></i> Ubah Konten
                            </a>
                            <a href="{{ route('jenjang.show', $d['slug']) }}" target="_blank" rel="noopener"
                                title="Lihat halaman publik"
                                class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300">
                                <i class="fa-solid fa-up-right-from-square text-xs"></i>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </section>

        <p class="rounded-2xl border border-slate-100 bg-white px-4 py-3 text-[11px] leading-relaxed text-slate-400 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <i class="fa-solid fa-circle-info mr-1 text-emerald-500"></i>
            Jenjang yang belum diubah memakai konten bawaan. Gunakan tombol
            <b class="font-bold text-slate-600 dark:text-slate-300">Kembalikan ke bawaan</b> di halaman ubah untuk
            mereset seluruh isian jenjang tersebut. Section juga bisa disembunyikan atau direset satu per satu dari
            halaman ubah.
        </p>
    </div>
@endsection
