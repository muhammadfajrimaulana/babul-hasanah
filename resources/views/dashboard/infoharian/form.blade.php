@extends('layouts.admin')

@section('title', ($item ? 'Ubah' : 'Tambah').' '.($jenis === 'jadwal' ? 'Jadwal Harian' : 'Info Harian').' - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $adalahJadwal = $jenis === 'jadwal';
        $lama = session()->hasOldInput();

        $aktif = $lama ? old('aktif') : ($item?->aktif ?? true);
        $penting = $lama ? old('penting') : ($item?->penting ?? false);

        $nilai = fn (string $kolom, $default = '') => old($kolom, $item?->{$kolom} ?? $default);
        $tgl = fn (string $kolom) => old($kolom, $item?->{$kolom}?->format('Y-m-d'));

        $label = 'mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400';
        $input = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
        $inputError = 'w-full rounded-xl border border-rose-300 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/20 dark:border-rose-500/50 dark:bg-slate-800 dark:text-slate-200';
        $hint = 'mt-1.5 text-[10px] text-slate-400';
        $error = 'mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400';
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
                        <i class="fa-solid {{ $adalahJadwal ? 'fa-calendar-day' : 'fa-bullhorn' }}"></i>
                    </span>
                    <div class="min-w-0">
                        <a href="{{ route('admin.info.index', ['jenis' => $jenis]) }}"
                            class="inline-flex items-center gap-1.5 text-[10px] font-bold text-emerald-200 transition hover:text-white">
                            <i class="fa-solid fa-arrow-left"></i> Kembali ke daftar
                        </a>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">
                            {{ $item ? 'Ubah' : 'Tambah' }} {{ $adalahJadwal ? 'Jadwal Harian' : 'Info Harian' }}
                        </h1>
                        <p class="mt-2 max-w-xl text-xs leading-relaxed text-emerald-50/80">
                            Data yang disimpan langsung tampil di beranda website. Nonaktifkan saja bila ingin
                            menyembunyikannya sementara.
                        </p>
                    </div>
                </div>

                <a href="{{ route('info-harian.index') }}" target="_blank" rel="noopener"
                    class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                    <i class="fa-solid fa-up-right-from-square"></i> Lihat Publik
                </a>
            </div>
        </section>

        {{-- FORM --}}
        <form method="POST"
            action="{{ $item ? route('admin.info.update', $item) : route('admin.info.store') }}"
            class="space-y-5 rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
            @csrf
            @if ($item)
                @method('PUT')
            @endif
            <input type="hidden" name="jenis" value="{{ $jenis }}">

            @if ($adalahJadwal)
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="jam" class="{{ $label }}">Jam</label>
                        <input type="text" id="jam" name="jam" value="{{ $nilai('jam') }}" placeholder="04.30"
                            maxlength="5" required
                            class="{{ $errors->has('jam') ? $inputError : $input }} font-mono">
                        @error('jam')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                        <p class="{{ $hint }}">Format 24 jam, contoh 04.30 atau 18.15.</p>
                    </div>
                    <div>
                        <label for="urutan" class="{{ $label }}">Urutan <span class="normal-case tracking-normal">(jika jam sama)</span></label>
                        <input type="number" id="urutan" name="urutan" value="{{ $nilai('urutan', 0) }}" min="0"
                            class="{{ $errors->has('urutan') ? $inputError : $input }}">
                        @error('urutan')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="judul" class="{{ $label }}">Kegiatan</label>
                    <input type="text" id="judul" name="judul" value="{{ $nilai('judul') }}"
                        placeholder="Subuh berjamaah &amp; halaqah Al-Qur'an" maxlength="150" required
                        class="{{ $errors->has('judul') ? $inputError : $input }}">
                    @error('judul')
                        <p class="{{ $error }}">{{ $message }}</p>
                    @enderror
                </div>
            @else
                <div>
                    <label for="kategori" class="{{ $label }}">Kategori</label>
                    <select id="kategori" name="kategori" required
                        class="{{ $errors->has('kategori') ? $inputError : $input }}">
                        <option value="">— Pilih kategori —</option>
                        @foreach (\App\Models\InfoHarian::KATEGORI as $nama => $ikon)
                            <option value="{{ $nama }}" @selected($nilai('kategori') === $nama)>{{ $nama }}</option>
                        @endforeach
                    </select>
                    @error('kategori')
                        <p class="{{ $error }}">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="judul" class="{{ $label }}">Judul</label>
                    <input type="text" id="judul" name="judul" value="{{ $nilai('judul') }}"
                        placeholder="Contoh: Kajian Ahad pagi diliburkan" maxlength="150" required
                        class="{{ $errors->has('judul') ? $inputError : $input }}">
                    @error('judul')
                        <p class="{{ $error }}">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="isi" class="{{ $label }}">Keterangan <span class="normal-case tracking-normal">(opsional, maksimal 500 karakter)</span></label>
                    <textarea id="isi" name="isi" rows="4" maxlength="500"
                        placeholder="Tambahkan penjelasan singkat bila diperlukan..."
                        class="{{ $errors->has('isi') ? $inputError : $input }} resize-y">{{ $nilai('isi') }}</textarea>
                    @error('isi')
                        <p class="{{ $error }}">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="tanggal" class="{{ $label }}">Mulai tayang</label>
                        <input type="date" id="tanggal" name="tanggal"
                            value="{{ $tgl('tanggal') ?: now()->toDateString() }}"
                            class="{{ $errors->has('tanggal') ? $inputError : $input }}">
                        @error('tanggal')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="berlaku_sampai" class="{{ $label }}">Berlaku sampai <span class="normal-case tracking-normal">(opsional)</span></label>
                        <input type="date" id="berlaku_sampai" name="berlaku_sampai"
                            value="{{ $tgl('berlaku_sampai') }}"
                            class="{{ $errors->has('berlaku_sampai') ? $inputError : $input }}">
                        @error('berlaku_sampai')
                            <p class="{{ $error }}">{{ $message }}</p>
                        @enderror
                        <p class="{{ $hint }}">Setelah tanggal ini info otomatis hilang dari beranda.</p>
                    </div>
                </div>

                <label
                    class="flex items-start gap-3 rounded-2xl border border-amber-100 bg-amber-50/60 p-4 dark:border-amber-500/20 dark:bg-amber-500/10">
                    <input type="checkbox" name="penting" value="1" @checked($penting)
                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>
                        <span class="block text-xs font-black text-amber-900 dark:text-amber-200">Tandai penting</span>
                        <span class="mt-0.5 block text-[10px] text-amber-800/70 dark:text-amber-200/70">
                            Judulnya ikut berjalan di bar INFO paling atas beranda.
                        </span>
                    </span>
                </label>
            @endif

            <label
                class="flex items-start gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                <input type="checkbox" name="aktif" value="1" @checked($aktif)
                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>
                    <span class="block text-xs font-black text-emerald-900 dark:text-emerald-200">Aktif</span>
                    <span class="mt-0.5 block text-[10px] text-emerald-800/70 dark:text-emerald-200/70">
                        Matikan untuk menyembunyikan dari beranda tanpa menghapus.
                    </span>
                </span>
            </label>

            <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-5 dark:border-slate-800">
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan
                </button>
                <a href="{{ route('admin.info.index', ['jenis' => $jenis]) }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-500 transition hover:text-slate-700 dark:border-slate-700 dark:text-slate-400">
                    <i class="fa-solid fa-rotate-left"></i> Batal
                </a>
            </div>
        </form>
    </div>
@endsection
