@extends('layouts.admin')

@section('title', 'Ubah Profil Jenjang - '.$p['nama'])

@section('content')
    <div class="space-y-6 pb-8">
        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <a href="{{ route('admin.jenjang-profil.index') }}"
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur transition hover:bg-white/25"
                        title="Kembali ke daftar jenjang">
                        <i class="fa-solid fa-arrow-left"></i>
                    </a>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-200">
                            {{ $p['kode'] }} · Profil Jenjang
                        </p>
                        <h1 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">{{ $p['nama'] }}</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Ubah isi halaman ini. Bagian yang dikosongkan akan tampil kosong di publik, kecuali gambar
                            yang dikembalikan ke bawaan.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('jenjang.show', $slug) }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10">
                        <i class="fa-solid fa-up-right-from-square"></i> Lihat Publik
                    </a>

                    <form action="{{ route('admin.jenjang-profil.reset', $slug) }}" method="POST"
                        onsubmit='return confirm(@js('Kembalikan seluruh konten '.$p['kode'].' ke nilai bawaan? Perubahan yang sudah disimpan akan hilang.'))'>
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl border border-rose-300/40 bg-rose-500/20 px-4 py-2.5 text-xs font-bold text-rose-50 transition hover:bg-rose-500/30">
                            <i class="fa-solid fa-rotate-left"></i> Kembalikan ke bawaan
                        </button>
                    </form>
                </div>
            </div>
        </section>

        @if (session('success'))
            <div
                class="flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check text-sm text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div
                class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2 font-bold">
                    <i class="fa-solid fa-triangle-exclamation"></i> Periksa kembali isian berikut:
                </p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.jenjang-profil.update', $slug) }}" method="POST" enctype="multipart/form-data"
            class="space-y-5">
            @csrf
            @method('PUT')

            {{-- VISIBILITAS SECTION --}}
            <section
                class="overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <i class="fa-solid fa-eye"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Tampilkan / Hapus Section</h2>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                            Hilangkan centang untuk menghapus section dari halaman publik. Isi section tetap tersimpan,
                            jadi bisa ditampilkan kembali kapan saja.
                        </p>
                    </div>
                </div>

                <div class="grid gap-3 px-5 py-5 sm:grid-cols-2 sm:px-6 xl:grid-cols-3">
                    @foreach ($sections as $sectionKey => $section)
                        <label
                            class="flex cursor-pointer items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50/60 p-3.5 transition hover:border-emerald-300 hover:bg-emerald-50/50 dark:border-slate-700 dark:bg-slate-950/40 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/5">
                            <input type="checkbox" name="sections[{{ $sectionKey }}]" value="1"
                                @checked($tampil[$sectionKey] ?? true)
                                class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span class="min-w-0">
                                <span class="flex items-center gap-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                                    <i class="fa-solid {{ $section['ikon'] }} text-emerald-500"></i>
                                    {{ $section['label'] }}
                                </span>
                                <span class="mt-1 block text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                                    {{ $section['desc'] }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>

            @foreach ($bidang as $grup)
                <section
                    class="overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div
                        class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                        <div class="flex items-start gap-3">
                            <span
                                class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                <i class="fa-solid {{ $grup['ikon'] }}"></i>
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-sm font-black text-slate-900 dark:text-white">{{ $grup['judul'] }}</h2>
                                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                                    {{ $grup['desc'] }}
                                </p>
                            </div>
                        </div>
                        <button type="submit" name="reset_group" value="{{ $grup['key'] }}"
                            onclick='return confirm(@js('Reset isi section '.$grup['judul'].' ke nilai bawaan? Perubahan yang sudah disimpan pada section ini akan hilang.'))'
                            class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-[11px] font-bold text-slate-600 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300 dark:hover:border-rose-500/40 dark:hover:bg-rose-500/10 dark:hover:text-rose-300">
                            <i class="fa-solid fa-rotate-left"></i> Reset isi section
                        </button>
                    </div>

                    <div class="space-y-5 px-5 py-5 sm:px-6">
                        @foreach ($grup['fields'] as $field)
                            @php
                                $key = $field['key'];
                                $tipe = $field['tipe'];
                                $value = old('items.' . $key, $mentah[$key] ?? '');
                                $hint = $field['hint'] ?? '';
                                $inputCls = 'w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-600 dark:bg-slate-950 dark:text-white';
                                $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-700 dark:text-slate-300';
                            @endphp

                            @if ($tipe === 'image')
                                @php
                                    $preview = $key === 'banner' ? $p['banner_url'] : $p['ketua']['foto_url'];
                                @endphp
                                <div x-data="{ preview: null }" class="flex flex-col gap-4 sm:flex-row sm:items-start">
                                    <div
                                        class="relative h-32 w-full shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-slate-950 sm:w-44">
                                        <img x-show="!preview" src="{{ $preview }}" alt="Pratinjau {{ $field['label'] }}"
                                            class="h-full w-full object-cover">
                                        <template x-if="preview">
                                            <img :src="preview" alt="Pratinjau baru" class="h-full w-full object-cover">
                                        </template>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <label class="{{ $labelCls }}">{{ $field['label'] }}</label>

                                        <div class="flex flex-wrap items-center gap-3">
                                            <label for="{{ $key }}_file"
                                                class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700">
                                                <i class="fa-solid fa-cloud-arrow-up"></i> Pilih foto
                                            </label>
                                            <input id="{{ $key }}_file" type="file" name="{{ $key }}_file"
                                                accept="image/*" class="sr-only"
                                                @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
                                            <span class="text-[10px] text-slate-400">JPG, PNG, atau WebP. Maks. 3 MB.</span>
                                        </div>

                                        <label
                                            class="mt-3 inline-flex cursor-pointer items-center gap-2 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                            <input type="checkbox" name="hapus_{{ $key }}" value="1"
                                                class="h-3.5 w-3.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                            Kembalikan ke gambar bawaan
                                        </label>

                                        @if ($hint)
                                            <p class="mt-1.5 text-[10px] leading-relaxed text-slate-400">{{ $hint }}</p>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div>
                                    <label for="{{ $key }}" class="{{ $labelCls }}">{{ $field['label'] }}</label>

                                    @if ($tipe === 'text')
                                        <input id="{{ $key }}" type="text" name="items[{{ $key }}]"
                                            value="{{ $value }}" class="{{ $inputCls }}">
                                    @elseif ($tipe === 'textarea')
                                        <textarea id="{{ $key }}" name="items[{{ $key }}]" rows="3"
                                            class="{{ $inputCls }} leading-relaxed">{{ $value }}</textarea>
                                    @elseif ($tipe === 'lines')
                                        <textarea id="{{ $key }}" name="items[{{ $key }}]" rows="6"
                                            class="{{ $inputCls }} leading-relaxed">{{ $value }}</textarea>
                                    @elseif ($tipe === 'rows3')
                                        <textarea id="{{ $key }}" name="items[{{ $key }}]" rows="6"
                                            class="{{ $inputCls }} font-mono leading-relaxed">{{ $value }}</textarea>
                                    @endif

                                    @if ($hint)
                                        <p class="mt-1.5 text-[10px] leading-relaxed text-slate-400">{{ $hint }}</p>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endforeach

            <div
                class="sticky bottom-4 z-20 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white/95 px-5 py-4 shadow-lg backdrop-blur dark:border-slate-700 dark:bg-slate-900/95 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                    <i class="fa-solid fa-circle-info mr-1 text-emerald-500"></i>
                    Perubahan langsung tampil di halaman publik setelah disimpan.
                </p>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.jenjang-profil.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        Batal
                    </a>
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-700">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection
