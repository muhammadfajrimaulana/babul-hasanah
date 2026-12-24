@extends('layouts.guru')

@section('title', $item ? 'Ubah Prestasi Santri' : 'Catat Prestasi Santri')

@use('App\Support\Jenjang')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6';
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $kodeJenjang = $jenjangInfo['kode'] ?? strtoupper((string) $jenjangSlug);
        $namaJenjang = $jenjangInfo['nama'] ?? Jenjang::label($jenjangSlug);
        $santriTerpilih = old('santri_id', $item?->santri_id);
    @endphp

    <div class="mx-auto max-w-3xl space-y-5">
        <a href="{{ route('guru.prestasi.index') }}"
            class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 hover:underline dark:text-emerald-400">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke daftar prestasi
        </a>

        <section class="{{ $card }}">
            <div class="mb-5 flex items-start gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                    <i class="fa-solid fa-trophy"></i>
                </span>
                <div>
                    <p class="text-[10px] font-black uppercase tracking-wider text-emerald-600 dark:text-emerald-400">{{ $kodeJenjang }} · {{ $namaJenjang }}</p>
                    <h1 class="mt-0.5 text-lg font-black text-slate-900 dark:text-white">
                        {{ $item ? 'Ubah Prestasi Santri' : 'Catat Prestasi Santri' }}
                    </h1>
                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                        Data nama dan kelas santri akan diisi otomatis dari data santri.
                    </p>
                </div>
            </div>

            <form action="{{ $item ? route('guru.prestasi.update', $item) : route('guru.prestasi.store') }}" method="POST" class="space-y-4">
                @csrf
                @if ($item)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="{{ $labelCls }}" for="santri_id">Santri</label>
                        <select name="santri_id" id="santri_id" required class="{{ $inputCls }}">
                            <option value="">— Pilih santri —</option>
                            @foreach ($daftarSantri as $s)
                                <option value="{{ $s->id }}" @selected((string) $santriTerpilih === (string) $s->id)>
                                    {{ $s->nama_lengkap }} · {{ $s->kelas ?? '-' }} ({{ $s->nomor_induk ?? '-' }})
                                </option>
                            @endforeach
                        </select>
                        @if ($daftarSantri->isEmpty())
                            <p class="mt-1 text-[10px] font-semibold text-amber-600">Belum ada data santri pada jenjang ini.</p>
                        @endif
                    </div>

                    <div class="sm:col-span-2">
                        <label class="{{ $labelCls }}" for="judul">Nama Lomba / Capaian</label>
                        <input type="text" name="judul" id="judul" maxlength="150" required
                            value="{{ old('judul', $item?->judul) }}" placeholder="Contoh: Juara 1 MTQ Tingkat Kabupaten" class="{{ $inputCls }}">
                    </div>

                    <div>
                        <label class="{{ $labelCls }}" for="kategori">Bidang / Kategori</label>
                        <input type="text" name="kategori" id="kategori" maxlength="100" required list="daftarKategoriPrestasi"
                            value="{{ old('kategori', $item?->kategori) }}" placeholder="Contoh: Tahfidz" class="{{ $inputCls }}">
                        <datalist id="daftarKategoriPrestasi">
                            <option value="Tahfidz"></option>
                            <option value="Pidato"></option>
                            <option value="Olimpiade"></option>
                            <option value="Olahraga"></option>
                            <option value="Seni"></option>
                            <option value="Karya Ilmiah"></option>
                            <option value="Bahtsul Masail"></option>
                        </datalist>
                    </div>

                    <div>
                        <label class="{{ $labelCls }}" for="tingkat">Tingkat</label>
                        <select name="tingkat" id="tingkat" required class="{{ $inputCls }}">
                            @foreach ($daftarTingkat as $t)
                                <option value="{{ $t }}" @selected(old('tingkat', $item?->tingkat) === $t)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="{{ $labelCls }}" for="tahun">Tahun</label>
                        <select name="tahun" id="tahun" required class="{{ $inputCls }}">
                            @foreach ($tahunPilihan as $tp)
                                <option value="{{ $tp }}" @selected((string) old('tahun', $item?->tahun ?? $tahunIni) === (string) $tp)>{{ $tp }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="{{ $labelCls }}" for="wilayah">Wilayah / Lokasi <span class="font-medium text-slate-400">(opsional)</span></label>
                        <input type="text" name="wilayah" id="wilayah" maxlength="150"
                            value="{{ old('wilayah', $item?->wilayah) }}" placeholder="Contoh: Kabupaten Bogor" class="{{ $inputCls }}">
                    </div>

                    <div>
                        <label class="{{ $labelCls }}" for="peringkat">Peringkat <span class="font-medium text-slate-400">(0 = penghargaan)</span></label>
                        <input type="number" name="peringkat" id="peringkat" min="0" max="100"
                            value="{{ old('peringkat', $item?->peringkat ?? 1) }}" class="{{ $inputCls }}">
                    </div>

                    <div>
                        <label class="{{ $labelCls }}" for="label">Label Tampilan <span class="font-medium text-slate-400">(opsional)</span></label>
                        <input type="text" name="label" id="label" maxlength="40"
                            value="{{ old('label', $item?->label) }}" placeholder="Otomatis: Juara 1" class="{{ $inputCls }}">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="{{ $labelCls }}" for="deskripsi">Deskripsi <span class="font-medium text-slate-400">(opsional)</span></label>
                        <textarea name="deskripsi" id="deskripsi" rows="4" maxlength="1000"
                            placeholder="Ceritakan singkat capaian santri..."
                            class="{{ $inputCls }} resize-y">{{ old('deskripsi', $item?->deskripsi) }}</textarea>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-end">
                    <a href="{{ route('guru.prestasi.index') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        Batal
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 active:scale-[0.99]">
                        <i class="fa-solid fa-floppy-disk"></i> {{ $item ? 'Simpan Perubahan' : 'Simpan Prestasi' }}
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
