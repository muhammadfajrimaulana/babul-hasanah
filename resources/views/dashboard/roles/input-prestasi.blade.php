@extends('layouts.admin')

@section('title', 'Input Prestasi Santri - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
        $inputError = 'w-full rounded-xl border border-rose-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/20 dark:border-rose-500/50 dark:bg-slate-800 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400';
        $noteCls = 'mt-1.5 text-[10px] text-slate-400';
        $errorCls = 'mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400';
        $cardCls = 'rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6';

        $namaJenjang = $jenjang
            ? $jenjang['kode'].' — '.$jenjang['nama']
            : ($tanpaJenjang ? 'Jenjang belum ditautkan' : 'Semua jenjang');

        $labelPrestasi = fn ($p) => filled($p->label)
            ? $p->label
            : ((int) $p->peringkat > 0 ? 'Juara '.(int) $p->peringkat : 'Penghargaan');
    @endphp

    <div class="space-y-6 pb-8">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-10 bottom-4 text-[150px] leading-none text-white/5">
                <i class="fa-solid fa-trophy"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-trophy"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                {{ $bolehPrestasi ? 'Input Prestasi' : 'Daftar Prestasi' }}
                            </span>
                            <span
                                class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                {{ $namaJenjang }}
                            </span>
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">
                            {{ $bolehPrestasi ? 'Input Prestasi Santri' : 'Prestasi Santri' }}
                        </h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            @if ($bolehPrestasi)
                                Catat capaian santri. Prestasi langsung tampil di halaman publik
                                <b class="text-white">/prestasi</b>, di Portal Wali, dan notifikasi email dikirim ke akun
                                wali yang tertaut.
                            @else
                                Pantau capaian santri yang tampil di halaman publik <b class="text-white">/prestasi</b>
                                dan Portal Wali. Halaman ini bersifat hanya baca.
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.dashboard.jenjang', $jenjangPilihan ? ['jenjang' => $jenjangPilihan] : []) }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                        <i class="fa-solid fa-arrow-left"></i> Dashboard
                    </a>
                    <a href="{{ route('admin.prestasi.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                        <i class="fa-solid fa-table-list"></i> Kelola Prestasi
                    </a>
                </div>
            </div>
        </section>

        {{-- PILIH JENJANG (partial bersama, sengaja tidak diubah) --}}
        @include('dashboard.roles._pilih-jenjang')

        @unless ($jenjang)
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-xs font-bold text-amber-800 shadow-sm dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                <i class="fa-solid fa-triangle-exclamation mt-0.5 shrink-0"></i>
                <div>
                    @if ($tanpaJenjang)
                        <p class="font-black">Akun belum ditautkan ke jenjang.</p>
                        <p class="mt-1 font-normal leading-relaxed">Hubungi Super Admin agar akun ini diberi jenjang melalui menu Pengguna.</p>
                    @else
                        <p class="font-black">Pilih jenjang terlebih dahulu.</p>
                        <p class="mt-1 font-normal leading-relaxed">Gunakan menu <b>Pilih Jenjang</b> di atas untuk memuat daftar santri jenjang tersebut.</p>
                    @endif
                </div>
            </div>
        @endunless

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mt-0.5 shrink-0 text-sm text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-triangle-exclamation mt-0.5 shrink-0 text-sm text-rose-600 dark:text-rose-400"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div
                class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation"></i> Data belum tersimpan. Periksa isian berikut:
                </p>
                <ul class="mt-2 list-disc space-y-1 pl-5 font-normal">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- RINGKASAN --}}
        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Akses form</p>
                        <p class="mt-1 truncate text-lg font-black {{ $bolehPrestasi ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-700 dark:text-slate-300' }}">
                            {{ $bolehPrestasi ? 'Input aktif' : 'Hanya baca' }}
                        </p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid {{ $bolehPrestasi ? 'fa-pen-to-square' : 'fa-eye' }}"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Jenjang aktif</p>
                        <p class="mt-1 truncate text-lg font-black text-slate-900 dark:text-white" title="{{ $namaJenjang }}">
                            {{ $namaJenjang }}
                        </p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-layer-group"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Santri tersedia</p>
                        <p class="mt-1 text-2xl font-black text-teal-700 dark:text-teal-400">{{ $santriList->count() }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Pada jenjang terpilih</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-400">
                        <i class="fa-solid fa-user-graduate"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Prestasi terbaru</p>
                        <p class="mt-1 text-2xl font-black text-amber-700 dark:text-amber-400">{{ $prestasiTerbaru->count() }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Maksimal 12 data</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <i class="fa-solid fa-medal"></i>
                    </span>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

            {{-- FORM --}}
            <div class="xl:col-span-2 {{ $cardCls }}">
                <div class="mb-5 flex items-start justify-between gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                    <div class="flex items-start gap-3">
                        <span
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Form Prestasi</h2>
                            <p class="mt-0.5 text-[10px] leading-relaxed text-slate-400">
                                Nama dan kelas santri terisi otomatis. Notifikasi email dikirim ke akun wali yang tertaut.
                            </p>
                        </div>
                    </div>
                    <span
                        class="hidden shrink-0 items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-2 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300 sm:inline-flex">
                        <i class="fa-solid fa-earth-asia"></i> Tampil publik
                    </span>
                </div>

                @if (! $jenjang)
                    <div
                        class="rounded-2xl border border-sky-200 bg-sky-50 px-4 py-4 text-xs text-sky-800 dark:border-sky-500/20 dark:bg-sky-500/10 dark:text-sky-300">
                        <p class="font-black"><i class="fa-solid fa-circle-info mr-1"></i> Pilih jenjang terlebih dahulu.</p>
                        <p class="mt-1 leading-relaxed">Form prestasi akan aktif setelah Anda memilih salah satu jenjang pada menu di atas.</p>
                    </div>
                @elseif (! $bolehPrestasi)
                    <div
                        class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4 text-xs text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
                        <p class="font-black"><i class="fa-solid fa-eye mr-1"></i> Mode hanya baca.</p>
                        <p class="mt-1 leading-relaxed">
                            Form input prestasi hanya tersedia untuk Super Admin, Admin Jenjang, dan Pembina. Daftar prestasi tetap dapat dilihat.
                        </p>
                    </div>
                @elseif (! $prestasiSiap)
                    <div
                        class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-4 text-xs text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                        <p class="font-black"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Kolom penghubung prestasi belum tersedia.</p>
                        <p class="mt-1 leading-relaxed">Jalankan <b>php artisan migrate</b> terlebih dahulu agar prestasi dapat ditautkan ke data santri.</p>
                    </div>
                @elseif ($santriList->isEmpty())
                    <div
                        class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-4 text-xs text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                        <p class="font-black"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Belum ada santri pada jenjang ini.</p>
                        <p class="mt-1 leading-relaxed">
                            Tambahkan data santri atau verifikasi pendaftar PPDB terlebih dahulu melalui
                            <a href="{{ route('admin.santri.index') }}" class="font-bold underline">Data Santri</a>.
                        </p>
                    </div>
                @else
                    <form method="POST" action="{{ route('admin.dashboard.jenjang.prestasi') }}" class="space-y-4">
                        @csrf

                        <div>
                            <label for="santri_id" class="{{ $labelCls }}">Santri <span class="text-rose-500">*</span></label>
                            <select id="santri_id" name="santri_id" required
                                class="{{ $errors->has('santri_id') ? $inputError : $inputCls }}">
                                <option value="" disabled @selected(old('santri_id') === null)>Pilih santri</option>
                                @foreach ($santriList as $s)
                                    <option value="{{ $s->id }}" @selected((string) old('santri_id') === (string) $s->id)>
                                        {{ $s->nama_lengkap }} — Kelas {{ $s->kelas ?: '-' }} ({{ $s->nomor_induk ?: 'tanpa induk' }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="{{ $noteCls }}">Nama &amp; kelas diambil otomatis dari data santri yang dipilih.</p>
                            @error('santri_id')
                                <p class="{{ $errorCls }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="judul" class="{{ $labelCls }}">Nama lomba / capaian <span class="text-rose-500">*</span></label>
                            <input id="judul" type="text" name="judul" maxlength="150" required
                                value="{{ old('judul') }}" class="{{ $errors->has('judul') ? $inputError : $inputCls }}"
                                placeholder="Contoh: Musabaqah Hifzhil Qur’an 30 Juz">
                            @error('judul')
                                <p class="{{ $errorCls }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="kategori" class="{{ $labelCls }}">Bidang lomba <span class="text-rose-500">*</span></label>
                                <input id="kategori" type="text" name="kategori" list="kategori-prestasi-input"
                                    maxlength="60" required value="{{ old('kategori') }}"
                                    class="{{ $errors->has('kategori') ? $inputError : $inputCls }}"
                                    placeholder="Contoh: Tahfidz">
                                <datalist id="kategori-prestasi-input">
                                    @foreach ($kategoriPrestasi as $k)
                                        <option value="{{ $k }}"></option>
                                    @endforeach
                                    <option value="Tahfidz"></option>
                                    <option value="Tilawah"></option>
                                    <option value="Pidato"></option>
                                    <option value="Kaligrafi"></option>
                                    <option value="Olimpiade"></option>
                                </datalist>
                                @error('kategori')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="tingkat" class="{{ $labelCls }}">Tingkat <span class="text-rose-500">*</span></label>
                                <select id="tingkat" name="tingkat" required
                                    class="{{ $errors->has('tingkat') ? $inputError : $inputCls }}">
                                    <option value="" disabled @selected(old('tingkat') === null)>Pilih tingkat</option>
                                    @foreach ($tingkatPrestasi as $t)
                                        <option value="{{ $t }}" @selected(old('tingkat') === $t)>{{ $t }}</option>
                                    @endforeach
                                </select>
                                @error('tingkat')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="wilayah" class="{{ $labelCls }}">Lokasi lomba <span class="text-rose-500">*</span></label>
                                <input id="wilayah" type="text" name="wilayah" maxlength="100" required
                                    value="{{ old('wilayah') }}" class="{{ $errors->has('wilayah') ? $inputError : $inputCls }}"
                                    placeholder="Contoh: Medan">
                                @error('wilayah')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="tahun" class="{{ $labelCls }}">Tahun <span class="text-rose-500">*</span></label>
                                <input id="tahun" type="number" name="tahun" min="2000" max="{{ date('Y') + 1 }}"
                                    value="{{ old('tahun', date('Y')) }}" required
                                    class="{{ $errors->has('tahun') ? $inputError : $inputCls }}">
                                @error('tahun')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="peringkat" class="{{ $labelCls }}">Peringkat <span class="text-rose-500">*</span></label>
                                <input id="peringkat" type="number" name="peringkat" min="0" max="99"
                                    value="{{ old('peringkat', 1) }}" required
                                    class="{{ $errors->has('peringkat') ? $inputError : $inputCls }}">
                                <p class="{{ $noteCls }}">Isi 1–3 untuk juara, 0 untuk penghargaan non-juara.</p>
                                @error('peringkat')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="label" class="{{ $labelCls }}">Label kartu (opsional)</label>
                                <input id="label" type="text" name="label" maxlength="40"
                                    value="{{ old('label') }}" class="{{ $inputCls }}" placeholder="Contoh: Juara 1">
                                <p class="{{ $noteCls }}">Kosongkan untuk label otomatis dari peringkat.</p>
                                @error('label')
                                    <p class="{{ $errorCls }}">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label for="deskripsi" class="{{ $labelCls }}">Deskripsi (opsional)</label>
                            <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="1000"
                                class="{{ $errors->has('deskripsi') ? $inputError : $inputCls }} resize-y"
                                placeholder="Keterangan singkat prestasi">{{ old('deskripsi') }}</textarea>
                            @error('deskripsi')
                                <p class="{{ $errorCls }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div
                            class="flex flex-col gap-3 border-t border-slate-100 pt-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-[10px] leading-relaxed text-slate-400">
                                <i class="fa-solid fa-circle-info mr-1 text-emerald-600 dark:text-emerald-400"></i>
                                Prestasi langsung tampil di /prestasi dan portal wali.
                            </p>
                            <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                                <i class="fa-solid fa-floppy-disk"></i> Simpan &amp; Kirim ke Wali
                            </button>
                        </div>
                    </form>
                @endif
            </div>

            {{-- SIDEBAR --}}
            <div class="space-y-6">

                {{-- ALUR DATA --}}
                <div class="{{ $cardCls }}">
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                        <span
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <i class="fa-solid fa-share-nodes"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-black text-slate-900 dark:text-white">Ke Mana Data Ini Pergi?</h3>
                            <p class="text-[10px] text-slate-400">Satu input, tiga tujuan.</p>
                        </div>
                    </div>

                    <div class="mt-4 space-y-3">
                        <div class="flex gap-3 rounded-2xl bg-slate-50 px-4 py-3 dark:bg-slate-800/60">
                            <span
                                class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-emerald-100 text-xs text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                <i class="fa-solid fa-earth-asia"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-black text-slate-800 dark:text-slate-100">Halaman /prestasi</p>
                                <p class="mt-0.5 text-[10px] leading-relaxed text-slate-400">Langsung tampil sebagai kartu prestasi di website pesantren.</p>
                            </div>
                        </div>
                        <div class="flex gap-3 rounded-2xl bg-slate-50 px-4 py-3 dark:bg-slate-800/60">
                            <span
                                class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-emerald-100 text-xs text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                <i class="fa-solid fa-house-user"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-black text-slate-800 dark:text-slate-100">Portal Wali</p>
                                <p class="mt-0.5 text-[10px] leading-relaxed text-slate-400">Muncul di menu Prestasi milik akun wali yang tertaut.</p>
                            </div>
                        </div>
                        <div class="flex gap-3 rounded-2xl bg-slate-50 px-4 py-3 dark:bg-slate-800/60">
                            <span
                                class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-amber-100 text-xs text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">
                                <i class="fa-solid fa-envelope"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-black text-slate-800 dark:text-slate-100">Email Wali</p>
                                <p class="mt-0.5 text-[10px] leading-relaxed text-slate-400">Notifikasi dikirim ke email akun wali. Bergantung pada konfigurasi SMTP.</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- PRESTASI TERBARU --}}
                <div class="{{ $cardCls }}">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                        <div class="flex items-center gap-3">
                            <span
                                class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </span>
                            <h3 class="text-sm font-black text-slate-900 dark:text-white">Prestasi Terbaru</h3>
                        </div>
                        <a href="{{ route('admin.prestasi.index') }}"
                            class="shrink-0 text-[10px] font-bold text-emerald-600 hover:underline dark:text-emerald-400">
                            Lihat semua
                        </a>
                    </div>

                    <div class="mt-4 space-y-3">
                        @forelse ($prestasiTerbaru as $p)
                            <div class="rounded-2xl border border-slate-100 px-4 py-3 dark:border-slate-800">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-black leading-snug text-slate-800 dark:text-slate-100">
                                            {{ $p->judul }}
                                        </p>
                                        <p class="mt-0.5 truncate text-[10px] text-slate-400">
                                            {{ $p->nama }} · {{ $p->tingkat }} · {{ $p->tahun }}
                                        </p>
                                    </div>
                                    <span
                                        class="shrink-0 rounded-xl bg-amber-50 px-2.5 py-1 text-[10px] font-black text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                        {{ $labelPrestasi($p) }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div
                                class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center text-[11px] text-slate-400 dark:border-slate-700">
                                <i class="fa-regular fa-folder-open mb-2 block text-lg"></i>
                                Belum ada prestasi{{ $jenjang ? ' pada jenjang ini' : '' }}.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
