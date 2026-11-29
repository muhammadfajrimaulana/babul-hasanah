@extends('layouts.admin')

@section('title', ($prestasi ? 'Ubah' : 'Tambah').' Prestasi - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $label = 'mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400';
        $input = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
        $inputError = 'w-full rounded-xl border border-rose-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/20 dark:border-rose-500/50 dark:bg-slate-800 dark:text-slate-200';
        $note = 'mt-1.5 text-[10px] text-slate-400';
        $error = 'mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400';

        // Nilai isian: data lama setelah gagal validasi, atau data yang sedang diedit
        $v = fn (string $k, $default = '') => old($k, $prestasi?->$k ?? $default);
    @endphp

    <div class="mx-auto max-w-3xl space-y-6 pb-8">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-trophy"></i>
                    </span>
                    <div class="min-w-0">
                        <a href="{{ route('admin.prestasi.index') }}"
                            class="inline-flex items-center gap-1.5 text-[10px] font-bold text-emerald-200 transition hover:text-white">
                            <i class="fa-solid fa-arrow-left"></i> Kembali ke daftar
                        </a>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">
                            {{ $prestasi ? 'Ubah Prestasi' : 'Tambah Prestasi' }}
                        </h1>
                        <p class="mt-2 max-w-xl text-xs leading-relaxed text-emerald-50/80">
                            Data ini tampil sebagai kartu di halaman Prestasi Santri.
                        </p>
                    </div>
                </div>

                <a href="{{ route('prestasi.index') }}" target="_blank" rel="noopener"
                    class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                    <i class="fa-solid fa-up-right-from-square"></i> Lihat Publik
                </a>
            </div>
        </section>

        @if ($errors->any())
            <div
                class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation"></i> Data belum tersimpan. Periksa isian berikut:
                </p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST"
            action="{{ $prestasi ? route('admin.prestasi.update', $prestasi) : route('admin.prestasi.store') }}"
            class="space-y-5">
            @csrf
            @if ($prestasi)
                @method('PUT')
            @endif

            {{-- CAPAIAN --}}
            <section
                class="space-y-4 rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                <div class="flex items-center gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                    <span
                        class="grid h-9 w-9 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <i class="fa-solid fa-medal"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Capaian</h2>
                        <p class="text-[10px] text-slate-400">Informasi lomba dan hasil yang diraih.</p>
                    </div>
                </div>

                <div>
                    <label for="judul" class="{{ $label }}">Nama lomba / capaian *</label>
                    <input type="text" id="judul" name="judul" value="{{ $v('judul') }}" maxlength="150" required
                        class="{{ $errors->has('judul') ? $inputError : $input }}"
                        placeholder="Contoh: Musabaqah Hifzhil Qur’an 30 Juz">
                    @error('judul')
                        <p class="{{ $error }}">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="kategori" class="{{ $label }}">Bidang lomba *</label>
                        <input type="text" id="kategori" name="kategori" value="{{ $v('kategori') }}"
                            list="daftar-kategori" maxlength="60" required
                            class="{{ $errors->has('kategori') ? $inputError : $input }}" placeholder="Contoh: Tahfidz">
                        <datalist id="daftar-kategori">
                            @foreach ($kategori as $k)
                                <option value="{{ $k }}">
                            @endforeach
                        </datalist>
                        @error('kategori')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="tingkat" class="{{ $label }}">Tingkat *</label>
                        <select id="tingkat" name="tingkat" required
                            class="{{ $errors->has('tingkat') ? $inputError : $input }}">
                            <option value="" disabled @selected($v('tingkat') === '')>Pilih tingkat</option>
                            @foreach ($tingkatList as $t)
                                <option value="{{ $t }}" @selected($v('tingkat') === $t)>{{ $t }}</option>
                            @endforeach
                        </select>
                        @error('tingkat')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="wilayah" class="{{ $label }}">Lokasi lomba *</label>
                        <input type="text" id="wilayah" name="wilayah" value="{{ $v('wilayah') }}" maxlength="100"
                            required class="{{ $errors->has('wilayah') ? $inputError : $input }}"
                            placeholder="Contoh: Banda Aceh">
                        @error('wilayah')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="tahun" class="{{ $label }}">Tahun *</label>
                        <input type="number" id="tahun" name="tahun" value="{{ $v('tahun', date('Y')) }}" min="2000"
                            max="{{ date('Y') + 1 }}" required
                            class="{{ $errors->has('tahun') ? $inputError : $input }}">
                        @error('tahun')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="peringkat" class="{{ $label }}">Peringkat *</label>
                        <input type="number" id="peringkat" name="peringkat" value="{{ $v('peringkat', 1) }}" min="0"
                            max="99" required class="{{ $errors->has('peringkat') ? $inputError : $input }}">
                        <p class="{{ $note }}">Isi 1, 2, atau 3 untuk juara. Isi 0 untuk penghargaan non-juara.</p>
                        @error('peringkat')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="label" class="{{ $label }}">Teks di kartu (opsional)</label>
                        <input type="text" id="label" name="label" value="{{ $v('label') }}" maxlength="40"
                            class="{{ $errors->has('label') ? $inputError : $input }}"
                            placeholder="Contoh: Juara 1, Harapan 2, Terbaik">
                        <p class="{{ $note }}">Jika kosong: otomatis “Juara …” atau “Penghargaan”.</p>
                        @error('label')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="deskripsi" class="{{ $label }}">Deskripsi singkat (opsional)</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="400"
                        class="{{ $errors->has('deskripsi') ? $inputError : $input }} resize-y">{{ $v('deskripsi') }}</textarea>
                    @error('deskripsi')
                        <p class="{{ $error }}">{{ $message }}</p>
                    @enderror
                </div>
            </section>

            {{-- SANTRI & JENJANG --}}
            <section
                class="space-y-4 rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                <div class="flex items-center gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                    <span
                        class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-user-graduate"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Santri &amp; jenjang</h2>
                        <p class="text-[10px] text-slate-400">Penanggung capaian dan jenjang yang menaunginya.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="nama" class="{{ $label }}">Nama santri *</label>
                        <input type="text" id="nama" name="nama" value="{{ $v('nama') }}" maxlength="100" required
                            class="{{ $errors->has('nama') ? $inputError : $input }}">
                        @error('nama')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="kelas" class="{{ $label }}">Kelas *</label>
                        <input type="text" id="kelas" name="kelas" value="{{ $v('kelas') }}" maxlength="50" required
                            class="{{ $errors->has('kelas') ? $inputError : $input }}" placeholder="Contoh: XI MA">
                        @error('kelas')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @if ($bisaPilihJenjang ?? false)
                    <div>
                        <label for="jenjang" class="{{ $label }}">Jenjang</label>
                        <select id="jenjang" name="jenjang"
                            class="{{ $errors->has('jenjang') ? $inputError : $input }}">
                            <option value="">- Tanpa jenjang tertentu -</option>
                            @foreach (($daftarJenjang ?? []) as $j)
                                <option value="{{ $j['slug'] }}" @selected($v('jenjang') === $j['slug'])>
                                    {{ $j['kode'] }} — {{ $j['nama'] }}
                                </option>
                            @endforeach
                        </select>
                        <p class="{{ $note }}">Kosongkan agar prestasi tampil di rekap seluruh jenjang.</p>
                        @error('jenjang')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                    </div>
                @elseif (filled($jenjangTerkunci ?? null))
                    <div
                        class="flex items-center gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-bold text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                        <i class="fa-solid fa-lock"></i>
                        Prestasi ini tercatat untuk jenjang <b>{{ $jenjangTerkunci }}</b>.
                    </div>
                @endif
            </section>

            <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-5 dark:border-slate-800">
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                    <i class="fa-solid fa-floppy-disk"></i>
                    {{ $prestasi ? 'Simpan Perubahan' : 'Simpan Prestasi' }}
                </button>
                <a href="{{ route('admin.prestasi.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-500 transition hover:text-slate-700 dark:border-slate-700 dark:text-slate-400">
                    <i class="fa-solid fa-rotate-left"></i> Batal
                </a>
            </div>
        </form>
    </div>
@endsection
