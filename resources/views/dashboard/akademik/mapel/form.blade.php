@extends('layouts.admin')

@section('title', ($item ? 'Edit' : 'Tambah') . ' Mata Pelajaran - Akademik')

@section('content')
    @php
        $user = auth()->user();
        $slugAdmin = $user->jenjangSlug();
        $sedangEdit = (bool) $item;
        $aksi = $sedangEdit
            ? route('admin.akademik.mapel.update', $item)
            : route('admin.akademik.mapel.store');
        $aktifLama = old('aktif', $item?->aktif ?? true);
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'flex items-center gap-1.5 text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $wajib = '<span class="text-emerald-600">*</span>';
    @endphp

    <div class="w-full space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.akademik.mapel.index', $jenjang ? ['jenjang' => $jenjang] : []) }}"
                class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-500 shadow-sm transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                <i class="fa-solid fa-arrow-left text-[10px]"></i> Kembali ke daftar mata pelajaran
            </a>
            @if ($user->bisa('kelas.lihat'))
                <a href="{{ route('admin.kelas.index') }}"
                    class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 transition hover:text-emerald-800 dark:text-emerald-400">
                    <i class="fa-solid fa-users-gear"></i> Kelola Data Guru
                </a>
            @endif
        </div>

        {{-- HERO --}}
        <div class="relative w-full overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 px-6 py-6 text-white shadow-lg sm:px-8 sm:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-book-open-reader"></i>
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-graduation-cap"></i> Akademik
                        </span>
                        <h2 class="mt-2 text-xl font-black tracking-tight sm:text-2xl">
                            {{ $sedangEdit ? 'Edit Mata Pelajaran' : 'Tambah Mata Pelajaran' }}
                        </h2>
                        <p class="mt-1 max-w-2xl text-[11px] leading-relaxed text-emerald-100/80">
                            Jenjang terkunci sesuai akun admin. Kode harus unik di dalam satu jenjang.
                        </p>
                    </div>
                </div>
                @if ($sedangEdit)
                    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-[10px] font-black text-white ring-1 ring-white/20">
                        <i class="fa-solid fa-pen-ruler"></i> Mode Edit
                    </span>
                @endif
            </div>
        </div>

        @if ($errors->any())
            <div class="w-full space-y-1.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 shadow-sm dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2 text-[11px] font-black uppercase tracking-wider text-rose-700 dark:text-rose-300">
                    <i class="fa-solid fa-circle-exclamation"></i> Periksa kembali isian berikut
                </p>
                @foreach ($errors->all() as $error)
                    <p class="flex items-start gap-2 leading-relaxed"><i class="fa-solid fa-angle-right mt-0.5 text-[9px]"></i> {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ $aksi }}" class="w-full space-y-5">
            @csrf
            @if ($sedangEdit)
                @method('PUT')
            @endif

            <div class="grid w-full grid-cols-1 items-start gap-5 lg:grid-cols-12">
                {{-- KOLOM KIRI --}}
                <div class="space-y-5 lg:col-span-7 xl:col-span-8">
                    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-xs text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </span>
                            <div>
                                <h3 class="text-sm font-black text-slate-900 dark:text-white">Informasi Mata Pelajaran</h3>
                                <p class="text-[10px] text-slate-400">Jenjang, identitas mapel, dan nilai KKM.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-x-5 gap-y-5 p-5 sm:grid-cols-2 sm:p-6">
                            <div class="space-y-1.5 sm:col-span-2">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-layer-group text-[10px] text-emerald-600"></i> Jenjang {!! $wajib !!}</label>
                                @if ($slugAdmin)
                                    <input type="hidden" name="jenjang" value="{{ $slugAdmin }}">
                                    <div class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5 text-xs font-bold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                                        <i class="fa-solid fa-school text-emerald-600 dark:text-emerald-400"></i>
                                        {{ $user->namaJenjang() }}
                                        <span class="ml-auto rounded-full bg-white/70 px-2 py-0.5 text-[9px] font-black uppercase tracking-wider text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-300">Jenjang Anda</span>
                                    </div>
                                @else
                                    <div class="relative">
                                        <i class="fa-solid fa-layer-group pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                                        <select name="jenjang" required class="{{ $inputCls }} pl-9">
                                            <option value="">Pilih jenjang</option>
                                            @foreach ($daftarJenjang as $j)
                                                <option value="{{ $j['slug'] }}" @selected(old('jenjang', $jenjang) === $j['slug'])>
                                                    {{ $j['kode'] }} — {{ $j['nama'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                            </div>

                            <div class="space-y-1.5">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-hashtag text-[10px] text-emerald-600"></i> Kode {!! $wajib !!}</label>
                                <input type="text" name="kode" maxlength="30" required
                                    value="{{ old('kode', $item?->kode) }}" placeholder="Contoh: FQH"
                                    class="{{ $inputCls }} font-bold uppercase">
                                <p class="text-[10px] text-slate-400">Singkatan unik, otomatis huruf besar.</p>
                            </div>

                            <div class="space-y-1.5">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-bullseye text-[10px] text-emerald-600"></i> KKM {!! $wajib !!}</label>
                                <input type="number" name="kkm" min="0" max="100" required
                                    value="{{ old('kkm', $item?->kkm ?? 70) }}"
                                    class="{{ $inputCls }} font-bold">
                                <p class="text-[10px] text-slate-400">Nilai minimum ketuntasan (0–100).</p>
                            </div>

                            <div class="space-y-1.5 sm:col-span-2">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-signature text-[10px] text-emerald-600"></i> Nama Mata Pelajaran {!! $wajib !!}</label>
                                <input type="text" name="nama" maxlength="150" required
                                    value="{{ old('nama', $item?->nama) }}" placeholder="Contoh: Fiqih"
                                    class="{{ $inputCls }}">
                            </div>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-xs text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                <i class="fa-solid fa-user-tie"></i>
                            </span>
                            <div>
                                <h3 class="text-sm font-black text-slate-900 dark:text-white">Guru &amp; Kelompok</h3>
                                <p class="text-[10px] text-slate-400">Opsional. Guru tampil di halaman Nilai per mata pelajaran.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-x-5 gap-y-5 p-5 sm:grid-cols-2 sm:p-6">
                            <div class="space-y-1.5 sm:col-span-2">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-chalkboard-user text-[10px] text-emerald-600"></i> Guru Pengampu <span class="font-normal text-slate-400">(opsional)</span></label>
                                <div class="relative">
                                    <i class="fa-solid fa-chalkboard-user pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                                    <select name="guru_id" class="{{ $inputCls }} pl-9">
                                        <option value="">— Belum ditentukan —</option>
                                        @foreach ($gurus as $g)
                                            <option value="{{ $g->id }}" @selected((string) old('guru_id', $item?->guru_id) === (string) $g->id)>
                                                {{ $g->nama }}{{ $g->nip ? ' · '.$g->nip : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <p class="text-[10px] text-slate-400">
                                    Nama guru tampil di halaman Nilai per mata pelajaran. Guru tidak memiliki akun login.
                                    @if ($gurus->isEmpty())
                                        <a href="{{ route('admin.kelas.index') }}" class="font-bold text-emerald-700 hover:underline dark:text-emerald-400">Tambah data guru</a> terlebih dahulu.
                                    @endif
                                </p>
                            </div>

                            <div class="space-y-1.5 sm:col-span-2">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-tags text-[10px] text-emerald-600"></i> Kelompok <span class="font-normal text-slate-400">(opsional)</span></label>
                                <input type="text" name="kelompok" maxlength="50"
                                    value="{{ old('kelompok', $item?->kelompok) }}" placeholder="Contoh: Diniyah / Umum / Tahfidz"
                                    class="{{ $inputCls }}">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- KOLOM KANAN --}}
                <div class="space-y-5 lg:col-span-5 xl:col-span-4">
                    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-xs text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                <i class="fa-solid fa-toggle-on"></i>
                            </span>
                            <div>
                                <h3 class="text-sm font-black text-slate-900 dark:text-white">Status Mapel</h3>
                                <p class="text-[10px] text-slate-400">Aktif atau nonaktif di pilihan input nilai.</p>
                            </div>
                        </div>
                        <div class="p-5">
                            <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                                <input type="hidden" name="aktif" value="0">
                                <input type="checkbox" name="aktif" value="1" @checked((bool) $aktifLama)
                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <span>
                                    <span class="block text-xs font-black text-slate-800 dark:text-slate-100">Aktifkan mata pelajaran ini</span>
                                    <span class="mt-1 block text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                                        Mata pelajaran nonaktif tidak muncul di pilihan input nilai, tetapi riwayat tetap tersimpan.
                                    </span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-3xl border border-emerald-200 bg-emerald-50/60 p-5 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10">
                        <h3 class="flex items-center gap-2 text-xs font-black text-emerald-900 dark:text-emerald-200">
                            <span class="grid h-7 w-7 place-items-center rounded-xl bg-white text-emerald-600 shadow-sm dark:bg-slate-900"><i class="fa-solid fa-lightbulb"></i></span>
                            Panduan Singkat
                        </h3>
                        <ul class="mt-4 space-y-3">
                            <li class="flex items-start gap-2.5 text-[11px] leading-relaxed text-emerald-900/80 dark:text-emerald-100/80">
                                <i class="fa-solid fa-circle-check mt-0.5 text-emerald-600 dark:text-emerald-400"></i>
                                <span>Kode mapel harus unik di dalam satu jenjang dan otomatis disimpan dalam huruf besar.</span>
                            </li>
                            <li class="flex items-start gap-2.5 text-[11px] leading-relaxed text-emerald-900/80 dark:text-emerald-100/80">
                                <i class="fa-solid fa-circle-check mt-0.5 text-emerald-600 dark:text-emerald-400"></i>
                                <span>KKM dipakai sebagai batas tuntas pada rekap nilai dan rapor.</span>
                            </li>
                            <li class="flex items-start gap-2.5 text-[11px] leading-relaxed text-emerald-900/80 dark:text-emerald-100/80">
                                <i class="fa-solid fa-circle-check mt-0.5 text-emerald-600 dark:text-emerald-400"></i>
                                <span>Perubahan akan langsung memengaruhi pilihan pada halaman input nilai dan penyusunan kurikulum.</span>
                            </li>
                        </ul>
                    </div>
                </div>

                {{-- ACTION BAR --}}
                <div class="flex flex-col-reverse gap-3 rounded-3xl border border-slate-200 bg-white px-5 py-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:px-6 lg:col-span-12">
                    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p class="flex items-center gap-2 text-[10px] font-bold text-slate-400">
                            <i class="fa-solid fa-shield-halved text-emerald-500"></i>
                            Perubahan akan langsung memengaruhi pilihan pada halaman input nilai.
                        </p>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <a href="{{ route('admin.akademik.mapel.index', $jenjang ? ['jenjang' => $jenjang] : []) }}"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                                Batal
                            </a>
                            <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-6 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-500/20">
                                <i class="fa-solid fa-floppy-disk"></i> {{ $sedangEdit ? 'Simpan Perubahan' : 'Simpan Mata Pelajaran' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
