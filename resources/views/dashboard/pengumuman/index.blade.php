@extends('layouts.admin')

@section('title', 'Pengumuman - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6';
        $in = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
        $lb = 'mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400';
    @endphp

    <div class="space-y-6 pb-8">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-10 bottom-4 text-[150px] leading-none text-white/5">
                <i class="fa-solid fa-bullhorn"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-bullhorn"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                Layanan
                            </span>
                            @if ($jenjangAdmin)
                                <span
                                    class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                    <i class="fa-solid fa-lock mr-1"></i> Terkunci: {{ \App\Support\Jenjang::label($jenjangAdmin) }}
                                </span>
                            @else
                                <span
                                    class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                    <i class="fa-solid fa-layer-group mr-1"></i> Semua jenjang
                                </span>
                            @endif
                            @unless ($bolehUbah)
                                <span
                                    class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-bold text-white/90">
                                    <i class="fa-solid fa-eye mr-1"></i> Mode monitoring
                                </span>
                            @endunless
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Pengumuman</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Superadmin, Pengurus &amp; Pembina dapat mengirim ke semua jenjang. Admin Jenjang hanya bisa mengirim ke jenjangnya sendiri. Centang penerima <b>Wali Santri</b>, <b>Alumni</b>, dan/atau <b>Admin Jenjang</b>. Pengumuman langsung tampil di portal sesuai target.
                        </p>
                    </div>
                </div>

                @if ($bolehUbah)
                    <a href="#tulis-pengumuman"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                        <i class="fa-solid fa-plus"></i> Tulis Pengumuman
                    </a>
                @endif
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

        {{-- TULIS PENGUMUMAN --}}
        @if ($bolehUbah)
            <section id="tulis-pengumuman" class="scroll-mt-24 {{ $card }}" x-data="{ buka: false }">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex min-w-0 items-start gap-3">
                        <span
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Buat Pengumuman Baru</h2>
                            <p class="mt-0.5 text-[10px] text-slate-400">Tampil di portal wali dan/atau alumni sesuai penerima yang dipilih.</p>
                        </div>
                    </div>
                    <button type="button" @click="buka = !buka"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800">
                        <i class="fa-solid" :class="buka ? 'fa-xmark' : 'fa-plus'"></i>
                        <span x-text="buka ? 'Tutup' : 'Tulis'"></span>
                    </button>
                </div>

                <form x-show="buka" x-transition method="POST" action="{{ route('admin.pengumuman.store') }}"
                    class="mt-5 space-y-4 border-t border-slate-100 pt-5 dark:border-slate-800">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="{{ $lb }}">Judul <span class="text-rose-500">*</span></label>
                            <input type="text" name="judul" value="{{ old('judul') }}" required maxlength="180"
                                class="{{ $errors->has('judul') ? str_replace('border-slate-200', 'border-rose-400', $in) : $in }}"
                                placeholder="Contoh: Jadwal Ujian Akhir Semester">
                            @error('judul')
                                <p class="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="{{ $lb }}">Tanggal <span class="text-rose-500">*</span></label>
                            <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required
                                class="{{ $in }}">
                            @error('tanggal')
                                <p class="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="{{ $lb }}">Sebarkan Ke <span class="text-rose-500">*</span></label>
                        @php $penerimaForm = (array) old('target_penerima', ['wali', 'alumni']); @endphp
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                            @foreach ($daftarPenerima as $nilai => $label)
                                @php
                                    $ikonPenerima = $nilai === 'wali'
                                        ? 'fa-user-group'
                                        : ($nilai === 'alumni' ? 'fa-graduation-cap' : 'fa-user-shield');
                                @endphp
                                <label
                                    class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10">
                                    <input type="checkbox" name="target_penerima[]" value="{{ $nilai }}"
                                        @checked(in_array($nilai, $penerimaForm, true))
                                        class="h-4 w-4 shrink-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-600 dark:bg-slate-700">
                                    <i class="fa-solid {{ $ikonPenerima }} text-[11px] text-slate-400"></i>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-1.5 text-[10px] text-slate-400">
                            Centang satu atau lebih. Wali Santri &amp; Alumni tampil di portal masing-masing;
                            Admin Jenjang sebagai penanda audiens internal.
                        </p>
                        @error('target_penerima')
                            <p class="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="{{ $lb }}">Isi Pengumuman <span class="text-rose-500">*</span></label>
                        <textarea name="isi" rows="4" required maxlength="5000" class="{{ $in }} resize-y"
                            placeholder="Tuliskan informasi yang ingin disampaikan kepada wali/alumni.">{{ old('isi') }}</textarea>
                        @error('isi')
                            <p class="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800">
                        <i class="fa-solid fa-paper-plane"></i> Publikasikan
                    </button>
                </form>
            </section>
        @endif

        {{-- DAFTAR PENGUMUMAN --}}
        <div class="space-y-4">
            @forelse ($pengumuman as $item)
                <article class="{{ $card }}" x-data="{ edit: false }">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="mb-2 flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                    <i class="fa-solid fa-layer-group"></i> {{ $item->labelTarget() }}
                                </span>
                                @foreach ($item->penerimaKode() as $kodePenerima)
                                    @php
                                        $kelasPenerima = $kodePenerima === 'wali'
                                            ? 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-500/20 dark:bg-sky-500/10 dark:text-sky-300'
                                            : ($kodePenerima === 'alumni'
                                                ? 'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-500/20 dark:bg-violet-500/10 dark:text-violet-300'
                                                : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300');
                                        $ikonPenerima = $kodePenerima === 'wali'
                                            ? 'fa-user-group'
                                            : ($kodePenerima === 'alumni' ? 'fa-graduation-cap' : 'fa-user-shield');
                                    @endphp
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider {{ $kelasPenerima }}">
                                        <i class="fa-solid {{ $ikonPenerima }}"></i>
                                        {{ \App\Models\Pengumuman::PENERIMA[$kodePenerima] ?? $kodePenerima }}
                                    </span>
                                @endforeach
                                <span class="text-[10px] font-semibold text-slate-400">
                                    {{ $item->tanggal?->translatedFormat('d M Y') }}</span>
                                <span class="text-[10px] text-slate-400">· {{ $item->pembuat?->name ?? 'Sistem' }}</span>
                            </div>
                            <h3 class="text-sm font-black text-slate-900 dark:text-white">{{ $item->judul }}</h3>
                            <p
                                class="mt-2 whitespace-pre-line rounded-2xl bg-slate-50 px-3.5 py-3 text-[11px] leading-relaxed text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">
                                {{ $item->isi }}</p>
                        </div>

                        @if ($bolehUbah && (! $jenjangAdmin || $item->target_jenjang === $jenjangAdmin))
                            <div class="flex shrink-0 items-center gap-2">
                                <button type="button" @click="edit = !edit"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-amber-50 px-3 py-2 text-[11px] font-black text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300">
                                    <i class="fa-solid fa-pen"></i> Edit
                                </button>
                                <form method="POST" action="{{ route('admin.pengumuman.destroy', $item) }}"
                                    onsubmit="return confirm('Hapus pengumuman ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="grid h-9 w-9 place-items-center rounded-xl bg-rose-50 text-rose-600 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300"
                                        title="Hapus pengumuman">
                                        <i class="fa-solid fa-trash text-[11px]"></i>
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>

                    @if ($bolehUbah && (! $jenjangAdmin || $item->target_jenjang === $jenjangAdmin))
                        <form x-show="edit" x-transition method="POST"
                            action="{{ route('admin.pengumuman.update', $item) }}"
                            class="mt-4 space-y-3 rounded-2xl border border-slate-100 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                            @csrf
                            @method('PUT')
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <input type="text" name="judul" value="{{ $item->judul }}" required maxlength="180"
                                    class="{{ $in }}" placeholder="Judul pengumuman">
                                <input type="date" name="tanggal" value="{{ $item->tanggal?->toDateString() }}" required
                                    class="{{ $in }}">
                            </div>
                            <input type="hidden" name="target_jenjang" value="{{ $item->target_jenjang }}">
                            <div>
                                <label class="{{ $lb }}">Sebarkan Ke <span class="text-rose-500">*</span></label>
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                    @foreach ($daftarPenerima as $nilai => $label)
                                        @php
                                            $ikonPenerima = $nilai === 'wali'
                                                ? 'fa-user-group'
                                                : ($nilai === 'alumni' ? 'fa-graduation-cap' : 'fa-user-shield');
                                        @endphp
                                        <label
                                            class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50/40 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                            <input type="checkbox" name="target_penerima[]" value="{{ $nilai }}"
                                                @checked(in_array($nilai, $item->penerimaKode(), true))
                                                class="h-4 w-4 shrink-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-600 dark:bg-slate-700">
                                            <i class="fa-solid {{ $ikonPenerima }} text-[11px] text-slate-400"></i>
                                            <span>{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('target_penerima')
                                    <p class="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                            <textarea name="isi" rows="4" required maxlength="5000" class="{{ $in }} resize-y">{{ $item->isi }}</textarea>
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                                <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                            </button>
                        </form>
                    @endif
                </article>
            @empty
                <div
                    class="rounded-3xl border border-dashed border-slate-200 bg-white px-6 py-12 text-center text-xs text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                    <i class="fa-solid fa-bullhorn mb-2 block text-2xl text-emerald-300 dark:text-emerald-500/50"></i>
                    Belum ada pengumuman pada filter ini. Pengumuman yang dibuat akan tampil di portal sesuai jenjang &amp; penerima target.
                </div>
            @endforelse
        </div>

        <div>{{ $pengumuman->links() }}</div>
    </div>
@endsection
