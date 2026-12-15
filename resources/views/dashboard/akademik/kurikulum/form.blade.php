@extends('layouts.admin')

@section('title', ($item ? 'Edit' : 'Tambah') . ' Kurikulum - Akademik')

@use('App\Support\Akademik')
@use('Illuminate\Support\Facades\Storage')

@section('content')
    @php
        $sedangEdit = (bool) $item;
        $aksi = $sedangEdit
            ? route('admin.akademik.kurikulum.update', $item)
            : route('admin.akademik.kurikulum.store');
        $slugAdmin = auth()->user()->jenjangSlug();
        $inputCls = 'w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10';
        $labelCls = 'flex items-center gap-1.5 text-[11px] font-bold text-slate-600 dark:text-slate-300';
    @endphp

    <div class="w-full space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ $sedangEdit ? route('admin.akademik.kurikulum.show', $item) : route('admin.akademik.kurikulum.index') }}"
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
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-book-open"></i>
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-graduation-cap"></i> Akademik
                        </span>
                        <h2 class="mt-2 text-xl font-black tracking-tight sm:text-2xl">
                            {{ $sedangEdit ? 'Edit Kurikulum' : 'Tambah Kurikulum Baru' }}
                        </h2>
                        <p class="mt-1 max-w-2xl text-[11px] leading-relaxed text-emerald-100/80">
                            Lengkapi identitas kurikulum dan dokumen PDF. Setelah disimpan, tambahkan item mata pelajaran lalu kirim ke wali santri.
                        </p>
                    </div>
                </div>
                @if ($sedangEdit)
                    @if ($item->status === 'published')
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-emerald-400/20 px-3 py-1.5 text-[10px] font-black text-emerald-100 ring-1 ring-emerald-300/30">
                            <i class="fa-solid fa-circle-check"></i> Terbit
                        </span>
                    @else
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-amber-400/20 px-3 py-1.5 text-[10px] font-black text-amber-100 ring-1 ring-amber-300/30">
                            <i class="fa-solid fa-pen-ruler"></i> Draft
                        </span>
                    @endif
                @endif
            </div>
        </div>

        @if ($errors->any())
            <div class="w-full rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 shadow-sm space-y-1.5 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2 text-[11px] font-black uppercase tracking-wider text-rose-700 dark:text-rose-300">
                    <i class="fa-solid fa-circle-exclamation"></i> Periksa kembali isian berikut
                </p>
                @foreach ($errors->all() as $error)
                    <p class="flex items-start gap-2 leading-relaxed"><i class="fa-solid fa-angle-right mt-0.5 text-[9px]"></i> {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ $aksi }}" enctype="multipart/form-data" class="w-full space-y-5">
            @csrf
            @if ($sedangEdit)
                @method('PUT')
            @endif

            <div class="grid w-full grid-cols-1 items-start gap-5 lg:grid-cols-12">
                {{-- KOLOM KIRI: IDENTITAS --}}
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm lg:col-span-7 xl:col-span-8 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-6 py-4 dark:border-slate-800">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-xs text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-black text-slate-900 dark:text-white">Informasi Kurikulum</h3>
                            <p class="text-[10px] text-slate-400">Jenjang, periode berlaku, nama, dan deskripsi singkat.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-x-5 gap-y-5 p-6 sm:grid-cols-2">
                        <div class="space-y-1.5 sm:col-span-2">
                            <label class="{{ $labelCls }}"><i class="fa-solid fa-layer-group text-[10px] text-emerald-600"></i> Jenjang <span class="text-emerald-600">*</span></label>
                            @if ($slugAdmin)
                                <input type="hidden" name="jenjang" value="{{ $slugAdmin }}">
                                <div class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5 text-xs font-bold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                                    <i class="fa-solid fa-school text-emerald-600 dark:text-emerald-400"></i>
                                    {{ auth()->user()->namaJenjang() }}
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
                            <label class="{{ $labelCls }}"><i class="fa-solid fa-calendar-days text-[10px] text-emerald-600"></i> Tahun Ajaran <span class="text-emerald-600">*</span></label>
                            <div class="relative">
                                <i class="fa-solid fa-calendar-days pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                                <select name="tahun_ajaran" required class="{{ $inputCls }} pl-9">
                                    @foreach (Akademik::tahunAjaranPilihan() as $tahun)
                                        <option value="{{ $tahun }}" @selected(old('tahun_ajaran', $item?->tahun_ajaran ?? Akademik::tahunAjaranSekarang()) === $tahun)>{{ $tahun }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="{{ $labelCls }}"><i class="fa-solid fa-bookmark text-[10px] text-emerald-600"></i> Semester <span class="text-emerald-600">*</span></label>
                            <div class="relative">
                                <i class="fa-solid fa-bookmark pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                                <select name="semester" required class="{{ $inputCls }} pl-9">
                                    @foreach (Akademik::SEMESTER as $nilai => $label)
                                        <option value="{{ $nilai }}" @selected(old('semester', $item?->semester ?? Akademik::semesterSekarang()) === $nilai)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="space-y-1.5 sm:col-span-2">
                            <label class="{{ $labelCls }}"><i class="fa-solid fa-signature text-[10px] text-emerald-600"></i> Nama Kurikulum <span class="text-emerald-600">*</span></label>
                            <input type="text" name="nama" maxlength="150" required
                                value="{{ old('nama', $item?->nama) }}" placeholder="Contoh: Kurikulum Pesantren 2026/2027"
                                class="{{ $inputCls }}">
                            <p class="flex items-center gap-1.5 text-[10px] text-slate-400">
                                <i class="fa-solid fa-circle-info"></i>
                                Nama harus unik untuk jenjang, tahun ajaran, dan semester yang sama.
                            </p>
                        </div>

                        <div class="space-y-1.5 sm:col-span-2">
                            <div class="flex items-center justify-between gap-2">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-align-left text-[10px] text-emerald-600"></i> Deskripsi <span class="font-normal text-slate-400">(opsional)</span></label>
                                <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Maks. 2000 karakter</span>
                            </div>
                            <textarea name="deskripsi" rows="5" maxlength="2000" placeholder="Ringkasan fokus, tujuan, dan penekanan kurikulum..."
                                class="{{ $inputCls }} resize-y leading-relaxed">{{ old('deskripsi', $item?->deskripsi) }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- KOLOM KANAN: DOKUMEN & ALUR --}}
                <div class="space-y-5 lg:col-span-5 xl:col-span-4">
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
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[9px] font-black uppercase tracking-wider text-slate-500 dark:bg-slate-800 dark:text-slate-400">PDF</span>
                        </div>

                        <div class="space-y-4 p-5">
                            @if ($siapBerkas)
                                @if ($sedangEdit && $item->punyaBerkas())
                                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                                        <div class="flex items-start gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-rose-500 shadow-sm ring-1 ring-emerald-100 dark:bg-slate-900 dark:ring-emerald-500/20">
                                                <i class="fa-solid fa-file-pdf"></i>
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-xs font-black text-slate-800 dark:text-slate-100">
                                                    {{ $item->berkas_nama ?: 'Dokumen Kurikulum.pdf' }}
                                                </p>
                                                <p class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">
                                                    Dokumen saat ini · {{ $item->ukuranBerkasManusia() }}
                                                </p>
                                            </div>
                                        </div>
                                        <div class="mt-3 flex flex-wrap items-center gap-2">
                                            <a href="{{ Storage::disk('public')->url($item->berkas_path) }}" target="_blank" rel="noopener"
                                                class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-white px-3 py-2 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300">
                                                <i class="fa-solid fa-up-right-from-square"></i> Buka
                                            </a>
                                            <a href="{{ Storage::disk('public')->url($item->berkas_path) }}" download="{{ $item->berkas_nama ?: 'kurikulum.pdf' }}"
                                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                                <i class="fa-solid fa-download"></i> Unduh
                                            </a>
                                        </div>
                                    </div>
                                @endif

                                <label for="kurikulum-file"
                                    class="group flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-emerald-200 bg-emerald-50/30 px-4 py-6 text-center transition hover:border-emerald-400 hover:bg-emerald-50/70 dark:border-emerald-500/30 dark:bg-emerald-500/5 dark:hover:border-emerald-400">
                                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white text-emerald-600 shadow-sm ring-1 ring-emerald-100 transition group-hover:scale-105 dark:bg-slate-900 dark:ring-emerald-500/20">
                                        <i class="fa-solid fa-cloud-arrow-up text-base"></i>
                                    </span>
                                    <span class="text-xs font-black text-slate-800 dark:text-slate-100">Klik untuk memilih berkas PDF</span>
                                    <span class="text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                                        Format PDF · maks. {{ $batasUnggah }}
                                        @if ($sedangEdit && $item->punyaBerkas())
                                            <br>Biarkan kosong jika tidak ingin mengganti.
                                        @endif
                                    </span>
                                    <input id="kurikulum-file" type="file" name="file" accept=".pdf,application/pdf" class="sr-only">
                                </label>

                                <div id="kurikulum-file-info" class="hidden items-center gap-3 rounded-2xl border border-emerald-200 bg-white px-4 py-3 shadow-sm dark:border-emerald-500/30 dark:bg-slate-950/40">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-500 dark:bg-rose-500/10">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p id="kurikulum-file-nama" class="truncate text-xs font-black text-slate-800 dark:text-slate-100"></p>
                                        <p id="kurikulum-file-ukuran" class="text-[10px] text-slate-500 dark:text-slate-400"></p>
                                    </div>
                                </div>

                                <p class="flex items-start gap-1.5 text-[10px] leading-relaxed text-slate-400">
                                    <i class="fa-solid fa-circle-info mt-0.5"></i>
                                    <span>
                                        Dokumen PDF tampil di portal wali santri (menu <b>Nilai Santri</b>) setelah kurikulum dikirim ke wali santri.
                                    </span>
                                </p>
                            @else
                                <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-[11px] font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                                    <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                                    <span>
                                        Kolom berkas kurikulum belum tersedia. Jalankan <code class="rounded bg-amber-100 px-1.5 py-0.5 font-mono text-[10px] dark:bg-amber-500/20">php artisan migrate</code> terlebih dahulu untuk mengaktifkan unggah dokumen PDF.
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="flex items-center gap-2 text-xs font-black text-slate-900 dark:text-white">
                            <i class="fa-solid fa-list-ol text-emerald-600"></i> Alur Singkat
                        </h3>
                        <ol class="mt-4 space-y-3">
                            <li class="flex items-start gap-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-[10px] font-black text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">1</span>
                                <div>
                                    <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200">Simpan identitas kurikulum</p>
                                    <p class="text-[10px] leading-relaxed text-slate-400">Lengkapi jenjang, periode, nama, dan deskripsi.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-[10px] font-black text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">2</span>
                                <div>
                                    <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200">Tambahkan item mata pelajaran</p>
                                    <p class="text-[10px] leading-relaxed text-slate-400">Atur KKM, target KD, dan urutan mapel.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-[10px] font-black text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">3</span>
                                <div>
                                    <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200">Kirim ke wali santri</p>
                                    <p class="text-[10px] leading-relaxed text-slate-400">Kurikulum dan PDF tampil di portal wali setelah diterbitkan.</p>
                                </div>
                            </li>
                        </ol>
                    </div>
                </div>

                {{-- ACTION BAR --}}
                <div class="flex flex-col-reverse gap-3 rounded-3xl border border-slate-200 bg-white px-6 py-4 shadow-sm sm:flex-row sm:items-center sm:justify-between lg:col-span-12 dark:border-slate-800 dark:bg-slate-900">
                    <p class="flex items-center gap-2 text-[10px] font-bold text-slate-400">
                        <i class="fa-solid fa-shield-halved text-emerald-500"></i>
                        Data tersimpan sebagai draft dan belum tampil di portal wali sampai dikirim.
                    </p>
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <a href="{{ $sedangEdit ? route('admin.akademik.kurikulum.show', $item) : route('admin.akademik.kurikulum.index') }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                            Batal
                        </a>
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-6 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-500/20">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Kurikulum
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        (function () {
            const input = document.getElementById('kurikulum-file');
            const info = document.getElementById('kurikulum-file-info');
            const nama = document.getElementById('kurikulum-file-nama');
            const ukuran = document.getElementById('kurikulum-file-ukuran');

            if (!input || !info || !nama || !ukuran) {
                return;
            }

            input.addEventListener('change', function () {
                const file = input.files && input.files[0];

                if (!file) {
                    info.classList.add('hidden');
                    info.classList.remove('flex');
                    return;
                }

                const kb = file.size / 1024;
                const ukuranTeks = kb >= 1024
                    ? (kb / 1024).toFixed(1).replace('.', ',') + ' MB'
                    : Math.round(kb) + ' KB';

                nama.textContent = file.name;
                ukuran.textContent = 'Siap diunggah · ' + ukuranTeks;
                info.classList.remove('hidden');
                info.classList.add('flex');
            });
        })();
    </script>
@endsection
