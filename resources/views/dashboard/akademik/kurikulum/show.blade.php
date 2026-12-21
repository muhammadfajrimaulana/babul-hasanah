@extends('layouts.admin')

@section('title', 'Detail Kurikulum - Akademik')

@use('App\Support\Akademik')
@use('App\Support\Jenjang')
@use('Illuminate\Support\Facades\Storage')

@section('content')
    @php
        $inputCls = 'w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10';
        $labelCls = 'block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $totalItem = $kurikulum->item->count();
    @endphp

    <div class="w-full space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.akademik.kurikulum.index') }}"
                class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-500 shadow-sm transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                <i class="fa-solid fa-arrow-left text-[10px]"></i> Kembali ke daftar kurikulum
            </a>
            <a href="{{ route('admin.akademik.mapel.index') }}"
                class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 transition hover:text-emerald-800 dark:text-emerald-400">
                <i class="fa-solid fa-book-open-reader"></i> Kelola Mata Pelajaran
            </a>
        </div>

        {{-- HERO --}}
        <div class="relative w-full overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 px-6 py-6 text-white shadow-lg sm:px-8 sm:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>
            <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-book-open"></i>
                    </div>
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-graduation-cap"></i> Akademik
                        </span>
                        <h2 class="mt-2 break-words text-xl font-black tracking-tight sm:text-2xl">{{ $kurikulum->nama }}</h2>
                        <p class="mt-1 text-[11px] leading-relaxed text-emerald-100/80">
                            {{ Jenjang::label($kurikulum->jenjang) }} · {{ $kurikulum->tahun_ajaran }} · {{ Akademik::labelSemester($kurikulum->semester) }}
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($kurikulum->status === 'published')
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/20 px-3 py-1.5 text-[10px] font-black text-emerald-100 ring-1 ring-emerald-300/30">
                            <i class="fa-solid fa-circle-check"></i> Terbit
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-400/20 px-3 py-1.5 text-[10px] font-black text-amber-100 ring-1 ring-amber-300/30">
                            <i class="fa-solid fa-pen-ruler"></i> Draft
                        </span>
                    @endif
                    @if ($bisaUbah)
                        <a href="{{ route('admin.akademik.kurikulum.edit', $kurikulum) }}"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3.5 py-2 text-[11px] font-bold text-white ring-1 ring-white/20 transition hover:bg-white/20">
                            <i class="fa-solid fa-pen"></i> Edit
                        </a>
                    @endif
                    @if ($bisaUbah && auth()->user()->bisa('akademik.terbit') && $kurikulum->status !== 'published')
                        <form method="POST" action="{{ route('admin.akademik.kurikulum.terbitkan', $kurikulum) }}"
                            onsubmit="return confirm('Terbitkan kurikulum ini ke portal wali?')">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-white px-3.5 py-2 text-[11px] font-black text-emerald-800 shadow-sm transition hover:bg-emerald-50">
                                <i class="fa-solid fa-paper-plane"></i> Kirim ke Wali Santri
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        @if (session('success'))
            <div class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mt-0.5"></i>{{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>{{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="space-y-1.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2 text-[11px] font-black uppercase tracking-wider">
                    <i class="fa-solid fa-circle-exclamation"></i> Periksa kembali isian berikut
                </p>
                @foreach ($errors->all() as $error)
                    <p class="flex items-start gap-2 font-medium leading-relaxed"><i class="fa-solid fa-angle-right mt-0.5 text-[9px]"></i> {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="grid w-full grid-cols-1 items-start gap-5 lg:grid-cols-12">
            {{-- KOLOM KIRI: ITEM KURIKULUM --}}
            <div class="space-y-5 lg:col-span-7 xl:col-span-8">
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-xs text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                <i class="fa-solid fa-list-check"></i>
                            </span>
                            <div>
                                <h3 class="text-sm font-black text-slate-900 dark:text-white">Item Kurikulum</h3>
                                <p class="text-[10px] text-slate-400">Jumlah: {{ $totalItem }} mata pelajaran</p>
                            </div>
                        </div>
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                            {{ $totalItem }} mapel
                        </span>
                    </div>

                    @if ($kurikulum->item->isEmpty())
                        <div class="px-6 py-10 text-center">
                            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                <i class="fa-solid fa-list-check text-lg"></i>
                            </span>
                            <p class="mt-3 text-xs font-bold text-slate-500 dark:text-slate-400">Belum ada item. Tambahkan mata pelajaran di bawah.</p>
                        </div>
                    @else
                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($kurikulum->item as $row)
                                <div class="grid grid-cols-1 gap-3 px-5 py-4 transition hover:bg-slate-50/70 dark:hover:bg-slate-800/30 sm:px-6 lg:grid-cols-[1.1fr_1.4fr_auto] lg:items-start">
                                    <div class="flex items-start gap-3">
                                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-emerald-50 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            {{ $row->urutan }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-xs font-black text-slate-800 dark:text-slate-100">{{ $row->mataPelajaran?->nama ?? '—' }}</p>
                                            <p class="mt-0.5 text-[10px] text-slate-400">KKM {{ $row->kkm }} · Urutan {{ $row->urutan }}</p>
                                        </div>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">
                                            {{ $row->target_kd ?: 'Target kompetensi belum diisi.' }}
                                        </p>
                                    </div>
                                    @if ($bisaUbah)
                                        <div class="flex flex-wrap items-center gap-2">
                                            <details class="relative">
                                                <summary class="inline-flex cursor-pointer list-none items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-1.5 text-[10px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300">
                                                    <i class="fa-solid fa-pen text-[9px]"></i> Edit
                                                </summary>
                                                <form method="POST" action="{{ route('admin.akademik.kurikulum.item.update', [$kurikulum, $row]) }}"
                                                    class="absolute right-0 z-30 mt-2 w-[min(18rem,calc(100vw-3.5rem))] space-y-2 rounded-2xl border border-slate-200 bg-white p-3 shadow-xl dark:border-slate-700 dark:bg-slate-900">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="mata_pelajaran_id" value="{{ $row->mata_pelajaran_id }}">
                                                    <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">{{ $row->mataPelajaran?->nama ?? 'Mata pelajaran' }}</p>
                                                    <div class="space-y-1">
                                                        <label class="text-[10px] font-bold text-slate-500 dark:text-slate-400">KKM</label>
                                                        <input type="number" name="kkm" min="0" max="100" required value="{{ $row->kkm }}" class="{{ $inputCls }}" placeholder="KKM">
                                                    </div>
                                                    <div class="space-y-1">
                                                        <label class="text-[10px] font-bold text-slate-500 dark:text-slate-400">Target Kompetensi Dasar</label>
                                                        <textarea name="target_kd" rows="2" maxlength="1000" class="{{ $inputCls }}" placeholder="Target kompetensi dasar">{{ $row->target_kd }}</textarea>
                                                    </div>
                                                    <div class="space-y-1">
                                                        <label class="text-[10px] font-bold text-slate-500 dark:text-slate-400">Urutan</label>
                                                        <input type="number" name="urutan" min="0" max="999" value="{{ $row->urutan }}" class="{{ $inputCls }}" placeholder="Urutan">
                                                    </div>
                                                    <button type="submit" class="w-full rounded-lg bg-emerald-700 px-3 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">Simpan</button>
                                                </form>
                                            </details>
                                            <form method="POST" action="{{ route('admin.akademik.kurikulum.item.destroy', [$kurikulum, $row]) }}"
                                                onsubmit="return confirm('Hapus item ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-rose-200 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-500/30 dark:text-rose-300">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($bisaUbah)
                    <form method="POST" action="{{ route('admin.akademik.kurikulum.item.store', $kurikulum) }}"
                        class="space-y-4 rounded-3xl border border-emerald-200 bg-white p-5 shadow-sm dark:border-emerald-500/30 dark:bg-slate-900 sm:p-6">
                        @csrf
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-xs text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                    <i class="fa-solid fa-plus"></i>
                                </span>
                                <div>
                                    <h3 class="text-sm font-black text-slate-900 dark:text-white">Tambah Item</h3>
                                    <p class="text-[10px] text-slate-400">
                                        Mata pelajaran mengikuti jenjang {{ Jenjang::label($kurikulum->jenjang) }}.
                                    </p>
                                </div>
                            </div>
                            <a href="{{ route('admin.akademik.mapel.index') }}"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <i class="fa-solid fa-book"></i> Kelola Mata Pelajaran
                            </a>
                        </div>
                        @if ($daftarMapel->isEmpty())
                            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                                <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                                Tidak ada mata pelajaran aktif yang bisa ditambahkan. Semua mapel sudah ada di kurikulum ini
                                atau belum ada mapel aktif untuk jenjang ini. Tambahkan lewat menu Mata Pelajaran terlebih dahulu.
                            </div>
                        @endif
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                            <div class="space-y-1.5 sm:col-span-2">
                                <label class="{{ $labelCls }}">Mata Pelajaran</label>
                                <select name="mata_pelajaran_id" required class="{{ $inputCls }}">
                                    <option value="">Pilih mapel</option>
                                    @foreach ($daftarMapel as $mapel)
                                        <option value="{{ $mapel->id }}">{{ $mapel->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1.5">
                                <label class="{{ $labelCls }}">KKM</label>
                                <input type="number" name="kkm" min="0" max="100" value="70" required class="{{ $inputCls }}">
                            </div>
                            <div class="space-y-1.5">
                                <label class="{{ $labelCls }}">Urutan</label>
                                <input type="number" name="urutan" min="0" max="999" value="{{ $totalItem + 1 }}" class="{{ $inputCls }}">
                            </div>
                            <div class="space-y-1.5 sm:col-span-4">
                                <label class="{{ $labelCls }}">Target Kompetensi Dasar <span class="font-normal text-slate-400">(opsional)</span></label>
                                <textarea name="target_kd" rows="2" maxlength="1000" class="{{ $inputCls }}" placeholder="Contoh: Menghafal dan memahami nahwu dasar"></textarea>
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 sm:w-auto">
                                <i class="fa-solid fa-plus"></i> Tambah ke Kurikulum
                            </button>
                        </div>
                    </form>
                @endif
            </div>

            {{-- KOLOM KANAN: INFO & DOKUMEN PDF --}}
            <div class="space-y-5 lg:col-span-5 xl:col-span-4">
                @if ($kurikulum->deskripsi)
                    <div class="rounded-3xl border border-slate-200 bg-white p-5 text-xs leading-relaxed text-slate-600 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                        <p class="mb-2 flex items-center gap-2 text-[10px] font-black uppercase tracking-wider text-slate-400">
                            <i class="fa-solid fa-align-left text-emerald-600"></i> Deskripsi
                        </p>
                        <p class="whitespace-pre-line">{{ $kurikulum->deskripsi }}</p>
                    </div>
                @endif

                @if ($siapBerkas)
                    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-xs text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                    <i class="fa-solid fa-file-pdf"></i>
                                </span>
                                <div>
                                    <h3 class="text-sm font-black text-slate-900 dark:text-white">Dokumen Kurikulum</h3>
                                    <p class="text-[10px] text-slate-400">Opsional · PDF</p>
                                </div>
                            </div>
                            @if ($kurikulum->status === 'published')
                                <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[9px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">Tampil di Wali</span>
                            @else
                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[9px] font-black text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">Draft</span>
                            @endif
                        </div>

                        <div class="space-y-4 p-5">
                            <p class="flex items-start gap-1.5 text-[10px] leading-relaxed text-slate-400">
                                <i class="fa-solid fa-circle-info mt-0.5"></i>
                                <span>
                                    @if ($kurikulum->status === 'published')
                                        Dokumen PDF tampil di portal wali santri pada menu Nilai Santri.
                                    @else
                                        Kurikulum masih draft; dokumen baru tampil di portal wali setelah dikirim ke wali santri.
                                    @endif
                                </span>
                            </p>

                            @if ($kurikulum->punyaBerkas())
                                <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                                    <div class="flex items-start gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-rose-500 shadow-sm ring-1 ring-emerald-100 dark:bg-slate-900 dark:ring-emerald-500/20">
                                            <i class="fa-solid fa-file-pdf"></i>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-xs font-black text-slate-800 dark:text-slate-100">{{ $kurikulum->berkas_nama ?: 'Dokumen Kurikulum.pdf' }}</p>
                                            <p class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">{{ $kurikulum->ukuranBerkasManusia() }} · PDF</p>
                                        </div>
                                    </div>
                                    <div class="mt-3 flex flex-wrap items-center gap-2">
                                        <a href="{{ Storage::disk('public')->url($kurikulum->berkas_path) }}" target="_blank" rel="noopener"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-white px-3 py-2 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300">
                                            <i class="fa-solid fa-up-right-from-square"></i> Buka
                                        </a>
                                        <a href="{{ Storage::disk('public')->url($kurikulum->berkas_path) }}" download="{{ $kurikulum->berkas_nama ?: 'kurikulum.pdf' }}"
                                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                            <i class="fa-solid fa-download"></i> Unduh PDF
                                        </a>
                                        @if ($bisaUbah)
                                            <form method="POST" action="{{ route('admin.akademik.kurikulum.berkas.hapus', $kurikulum) }}"
                                                onsubmit="return confirm('Hapus dokumen PDF kurikulum ini? Wali tidak dapat membukanya lagi.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 px-3 py-2 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-500/30 dark:text-rose-300">
                                                    <i class="fa-solid fa-trash"></i> Hapus PDF
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <p class="rounded-2xl border border-dashed border-slate-300 px-4 py-3 text-[11px] font-bold text-slate-500 dark:border-slate-700 dark:text-slate-400">
                                    <i class="fa-solid fa-file-circle-plus mr-1 text-slate-400"></i>
                                    Belum ada dokumen PDF untuk kurikulum ini.
                                </p>
                            @endif

                            @if ($bisaUbah)
                                <form method="POST" action="{{ route('admin.akademik.kurikulum.berkas.unggah', $kurikulum) }}"
                                    enctype="multipart/form-data" class="space-y-3">
                                    @csrf
                                    <div class="space-y-1.5">
                                        <label for="kurikulum-berkas-detail" class="{{ $labelCls }}">
                                            {{ $kurikulum->punyaBerkas() ? 'Ganti Dokumen PDF' : 'Unggah Dokumen PDF' }}
                                        </label>
                                        <input id="kurikulum-berkas-detail" type="file" name="file" accept=".pdf,application/pdf" required
                                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-[10px] file:font-black file:text-emerald-700 hover:file:bg-emerald-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:file:bg-emerald-500/10 dark:file:text-emerald-300">
                                        <p class="text-[10px] leading-relaxed text-slate-400">
                                            Format PDF, maks. {{ $batasUnggah }}.
                                        </p>
                                    </div>
                                    <button type="submit"
                                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800">
                                        <i class="fa-solid fa-upload"></i> {{ $kurikulum->punyaBerkas() ? 'Ganti PDF' : 'Unggah PDF' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="rounded-3xl border border-amber-200 bg-amber-50 px-5 py-4 text-[11px] font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                        Kolom berkas kurikulum belum tersedia. Jalankan <code class="font-mono">php artisan migrate</code> terlebih dahulu untuk mengaktifkan unggah dokumen PDF kurikulum.
                    </div>
                @endif

                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h3 class="flex items-center gap-2 text-xs font-black text-slate-900 dark:text-white">
                        <i class="fa-solid fa-circle-info text-emerald-600"></i> Status Kurikulum
                    </h3>
                    <dl class="mt-4 space-y-3 text-[11px]">
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5 dark:bg-slate-800/60">
                            <dt class="font-bold text-slate-500 dark:text-slate-400">Status</dt>
                            <dd class="font-black {{ $kurikulum->status === 'published' ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400' }}">
                                {{ $kurikulum->status === 'published' ? 'Terbit' : 'Draft' }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5 dark:bg-slate-800/60">
                            <dt class="font-bold text-slate-500 dark:text-slate-400">Total Mapel</dt>
                            <dd class="font-black text-slate-800 dark:text-slate-100">{{ $totalItem }} mata pelajaran</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5 dark:bg-slate-800/60">
                            <dt class="font-bold text-slate-500 dark:text-slate-400">Dokumen PDF</dt>
                            <dd class="font-black {{ $kurikulum->punyaBerkas() ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-400' }}">
                                {{ $kurikulum->punyaBerkas() ? 'Tersedia' : 'Belum ada' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
