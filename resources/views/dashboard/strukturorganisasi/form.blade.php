@extends('layouts.admin')

@section('title', ($item ? 'Ubah' : 'Tambah').' Struktur Organisasi - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $label = \App\Models\StrukturOrganisasi::KATEGORI[$kategori];
        $punyaFoto = in_array($kategori, ['bagan', 'jenjang'], true);
        $namaLabel = match ($kategori) {
            'bagan' => 'Nama lengkap',
            'jenjang' => 'Nama ketua',
            default => 'Nama bidang',
        };
        $kategoriIkon = match ($kategori) {
            'bagan' => 'fa-sitemap',
            'jenjang' => 'fa-graduation-cap',
            default => 'fa-hand-holding-heart',
        };

        $lbl = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $input = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-sm placeholder:text-slate-400 transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $hint = 'mt-1.5 text-[10px] leading-relaxed text-slate-400';
        $err = 'mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-400';
        $secIcon = 'grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700 text-xs dark:bg-emerald-500/10 dark:text-emerald-300';
        $ikonAwal = old('ikon', $item->ikon ?? '');
    @endphp

    <div class="mx-auto max-w-3xl space-y-5 pb-8">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid {{ $kategoriIkon }}"></i>
                    </span>
                    <div class="min-w-0">
                        <a href="{{ route('admin.struktur.index', ['kategori' => $kategori]) }}"
                            class="inline-flex items-center gap-1.5 text-[10px] font-bold text-emerald-200 transition hover:text-white">
                            <i class="fa-solid fa-arrow-left"></i> Kembali ke daftar
                        </a>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">
                            {{ $item ? 'Ubah' : 'Tambah' }} {{ strtolower($label) }}
                        </h1>
                        <p class="mt-1.5 text-xs text-emerald-50/80">Kategori: <b class="text-white">{{ $label }}</b></p>
                    </div>
                </div>

                <a href="{{ route('profil.struktur-organisasi') }}" target="_blank" rel="noopener"
                    class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30 sm:self-auto">
                    <i class="fa-solid fa-up-right-from-square"></i> Lihat Publik
                </a>
            </div>
        </section>

        @if ($errors->any())
            <div
                class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation"></i> Periksa kembali isian Anda:
                </p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- FORM --}}
        <form action="{{ $item ? route('admin.struktur.update', $item) : route('admin.struktur.store') }}"
            method="POST" enctype="multipart/form-data"
            class="overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            @csrf
            @if ($item)
                @method('PUT')
            @endif
            <input type="hidden" name="kategori" value="{{ $kategori }}">

            {{-- 1. INFORMASI UTAMA --}}
            <div class="space-y-5 p-5 sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="{{ $secIcon }}"><i class="fa-solid fa-id-card"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Informasi utama</h2>
                        <p class="text-[10px] text-slate-400">Data pokok yang tampil di halaman publik.</p>
                    </div>
                </div>

                <div>
                    <label class="{{ $lbl }}" for="nama">{{ $namaLabel }} <span class="text-rose-500">*</span></label>
                    <input id="nama" type="text" name="nama" value="{{ old('nama', $item->nama ?? '') }}"
                        required maxlength="150" class="{{ $input }}" placeholder="Nama sesuai data publik">
                    @error('nama') <p class="{{ $err }}">{{ $message }}</p> @enderror
                </div>

                @if ($kategori === 'bagan')
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="{{ $lbl }}" for="jabatan">Jabatan <span class="text-rose-500">*</span></label>
                            <input id="jabatan" type="text" name="jabatan"
                                value="{{ old('jabatan', $item->jabatan ?? '') }}" required maxlength="150"
                                class="{{ $input }}" placeholder="Contoh: Sekretaris">
                            @error('jabatan') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $lbl }}" for="parent_id">Atasan</label>
                            <select id="parent_id" name="parent_id" class="{{ $input }}">
                                <option value="">— Puncak bagan (tanpa atasan) —</option>
                                @php
                                    $dilarang = $item
                                        ? array_merge([$item->id], \App\Models\StrukturOrganisasi::idKeturunan($item->id))
                                        : [];
                                @endphp
                                @foreach ($indukOpsi as $opsi)
                                    @continue(in_array($opsi->id, $dilarang, true))
                                    <option value="{{ $opsi->id }}"
                                        @selected((string) old('parent_id', $item->parent_id ?? '') === (string) $opsi->id)>
                                        {{ str_repeat('— ', (int) ($opsi->level ?? 0)) }}{{ $opsi->nama }} ({{ $opsi->jabatan }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="{{ $hint }}">Kosongkan untuk menjadikannya puncak bagan.</p>
                            @error('parent_id') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @elseif ($kategori === 'jenjang')
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="{{ $lbl }}" for="kode">Kode jenjang <span class="text-rose-500">*</span></label>
                            <input id="kode" type="text" name="kode" value="{{ old('kode', $item->kode ?? '') }}"
                                required maxlength="30" class="{{ $input }}" placeholder="Contoh: MTs">
                            @error('kode') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $lbl }}" for="keterangan">Keterangan</label>
                            <input id="keterangan" type="text" name="keterangan"
                                value="{{ old('keterangan', $item->keterangan ?? '') }}" maxlength="255"
                                class="{{ $input }}" placeholder="Contoh: Madrasah Tsanawiyah">
                            @error('keterangan') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @else
                    <div>
                        <label class="{{ $lbl }}" for="keterangan">Keterangan</label>
                        <textarea id="keterangan" name="keterangan" rows="3" maxlength="255" class="{{ $input }}"
                            placeholder="Penjelasan singkat tugas bidang ini">{{ old('keterangan', $item->keterangan ?? '') }}</textarea>
                        @error('keterangan') <p class="{{ $err }}">{{ $message }}</p> @enderror
                    </div>
                @endif
            </div>

            {{-- 2. TAMPILAN --}}
            <div class="space-y-5 border-t border-slate-100 p-5 dark:border-slate-800 sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="{{ $secIcon }}"><i class="fa-solid fa-palette"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Tampilan</h2>
                        <p class="text-[10px] text-slate-400">Atur foto, ikon, urutan, dan status tampil.</p>
                    </div>
                </div>

                @if ($punyaFoto)
                    <div x-data="{ preview: @js($item?->foto_url), hapus: false }"
                        class="flex flex-col gap-4 rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/10 sm:flex-row sm:items-center sm:gap-5">
                        <div
                            class="relative grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-full bg-emerald-100 text-2xl text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                            <i class="fa-solid" :class="'{{ $ikonAwal ?: 'fa-user' }}'"></i>
                            <img x-show="preview && !hapus" :src="preview" alt="Pratinjau foto"
                                class="absolute inset-0 h-full w-full object-cover" onerror="this.style.display='none'">
                        </div>
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <label class="{{ $lbl }}" for="foto">Foto (opsional)</label>
                            <input id="foto" type="file" name="foto" accept="image/png,image/jpeg,image/webp"
                                @change="const f = $event.target.files[0]; if (f) { preview = URL.createObjectURL(f); hapus = false }"
                                class="block w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-600 file:px-3.5 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-emerald-700 dark:text-slate-400">
                            <p class="{{ $hint }}">
                                JPG, PNG, atau WEBP, maksimal 2 MB. Gunakan foto persegi (rasio 1:1) agar hasilnya rapi.
                            </p>
                            @if ($kategori === 'jenjang')
                                <p class="{{ $hint }}">
                                    Foto yang diunggah di menu <b>Profil Jenjang → Sambutan</b> akan diutamakan di halaman publik.
                                </p>
                            @endif
                            @error('foto') <p class="{{ $err }}">{{ $message }}</p> @enderror
                            @if ($item && $item->foto)
                                <label
                                    class="inline-flex items-center gap-2 pt-1 text-[11px] font-bold text-rose-700 dark:text-rose-300">
                                    <input type="checkbox" name="hapus_foto" value="1" x-model="hapus"
                                        class="h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                    Hapus foto saat ini
                                </label>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div x-data="{ ikon: @js($ikonAwal) }">
                        <label class="{{ $lbl }}" for="ikon">Ikon</label>
                        <div class="flex items-center gap-3">
                            <span
                                class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <i class="fa-solid" :class="ikon || 'fa-user'"></i>
                            </span>
                            <select id="ikon" name="ikon" x-model="ikon" class="{{ $input }}">
                                <option value="">— Bawaan —</option>
                                @foreach (\App\Models\StrukturOrganisasi::IKON as $kelas => $nama)
                                    <option value="{{ $kelas }}">{{ $nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if ($punyaFoto)
                            <p class="{{ $hint }}">Ikon tampil bila foto belum diunggah.</p>
                        @endif
                        @error('ikon') <p class="{{ $err }}">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="urutan">Urutan tampil</label>
                        <input id="urutan" type="number" name="urutan" min="0" max="9999"
                            value="{{ old('urutan', $item->urutan ?? '') }}" class="{{ $input }}"
                            placeholder="Kosongkan untuk otomatis">
                        <p class="{{ $hint }}">Angka kecil tampil lebih dulu.</p>
                        @error('urutan') <p class="{{ $err }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                <label
                    class="flex cursor-pointer items-start gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4 transition hover:bg-emerald-50 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                    <input type="hidden" name="aktif" value="0">
                    <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $item->aktif ?? true))
                        class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>
                        <span class="block text-xs font-black text-emerald-900 dark:text-emerald-200">Tampilkan di halaman publik</span>
                        <span class="mt-0.5 block text-[10px] leading-relaxed text-emerald-800/70 dark:text-emerald-200/70">
                            Nonaktifkan untuk menyembunyikan sementara tanpa menghapus data.
                        </span>
                    </span>
                </label>
            </div>

            {{-- AKSI --}}
            <div
                class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-4 dark:border-slate-800 dark:bg-slate-900/40 sm:flex-row sm:items-center sm:justify-end sm:px-6">
                <a href="{{ route('admin.struktur.index', ['kategori' => $kategori]) }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-500 transition hover:text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                    <i class="fa-solid fa-rotate-left"></i> Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan
                </button>
            </div>
        </form>
    </div>
@endsection
