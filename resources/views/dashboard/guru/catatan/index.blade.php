@extends('layouts.guru')

@section('title', 'Catatan untuk Orang Tua')

@use('App\Support\Jenjang')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5';
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $kodeJenjang = $jenjangInfo['kode'] ?? strtoupper((string) $jenjangSlug);
        $namaJenjang = $jenjangInfo['nama'] ?? Jenjang::label($jenjangSlug);
    @endphp

    <div class="space-y-5">
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-12 -top-16 h-48 w-48 rounded-full bg-white/5 blur-2xl"></div>
            <div class="relative flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3.5">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-comment-dots"></i>
                    </span>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider text-emerald-200/80">{{ $kodeJenjang }} · {{ $namaJenjang }}</p>
                        <h1 class="mt-0.5 text-xl font-black sm:text-2xl">Catatan untuk Orang Tua</h1>
                        <p class="mt-1 max-w-xl text-[11px] leading-relaxed text-emerald-50/80">
                            Kirim catatan perkembangan belajar, ibadah, atau perilaku santri agar langsung terbaca di portal wali santri.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
            @php
                $kartu = [
                    ['label' => 'Total Catatan', 'nilai' => $stats['total'], 'ikon' => 'fa-envelope', 'warna' => 'emerald'],
                    ['label' => 'Bulan Ini', 'nilai' => $stats['bulan_ini'], 'ikon' => 'fa-calendar', 'warna' => 'sky'],
                    ['label' => 'Belum Dibaca', 'nilai' => $stats['belum_dibaca'], 'ikon' => 'fa-clock', 'warna' => 'amber'],
                    ['label' => 'Santri Terjangkau', 'nilai' => $stats['santri'], 'ikon' => 'fa-users', 'warna' => 'violet'],
                ];
                $warna = [
                    'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300',
                    'sky' => 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300',
                    'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300',
                    'violet' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300',
                ];
            @endphp
            @foreach ($kartu as $k)
                <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400">{{ $k['label'] }}</p>
                            <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ number_format((int) $k['nilai'], 0, ',', '.') }}</p>
                        </div>
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl text-xs {{ $warna[$k['warna']] }}">
                            <i class="fa-solid {{ $k['ikon'] }}"></i>
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
            {{-- FORM KIRIM CATATAN --}}
            <section class="{{ $card }} xl:sticky xl:top-24 xl:self-start">
                <div class="mb-4 flex items-start gap-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid fa-paper-plane"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Tulis Catatan Baru</h2>
                        <p class="mt-0.5 text-[10px] text-slate-400">Catatan akan tampil di portal wali santri.</p>
                    </div>
                </div>

                @if ($daftarSantri->isEmpty())
                    <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center text-[11px] text-slate-400 dark:border-slate-700">
                        Belum ada santri pada kelas yang Anda ampu.
                    </div>
                @else
                    <form action="{{ route('guru.catatan.store') }}" method="POST" class="space-y-3.5">
                        @csrf
                        <div>
                            <label class="{{ $labelCls }}" for="santri_id">Santri Penerima</label>
                            <select name="santri_id" id="santri_id" required class="{{ $inputCls }}">
                                <option value="">— Pilih santri —</option>
                                @foreach ($daftarSantri as $s)
                                    <option value="{{ $s->id }}" @selected((string) old('santri_id') === (string) $s->id)>
                                        {{ $s->nama_lengkap }} · {{ $s->kelas ?? '-' }} ({{ $s->nomor_induk ?? '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="{{ $labelCls }}" for="kategori">Kategori</label>
                                <select name="kategori" id="kategori" class="{{ $inputCls }}">
                                    <option value="">Catatan Umum</option>
                                    @foreach ($daftarKategori as $kunci => $label)
                                        <option value="{{ $kunci }}" @selected(old('kategori') === $kunci)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="{{ $labelCls }}" for="tanggal">Tanggal</label>
                                <input type="date" name="tanggal" id="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="{{ $inputCls }}">
                            </div>
                        </div>

                        <div>
                            <label class="{{ $labelCls }}" for="judul">Judul Catatan</label>
                            <input type="text" name="judul" id="judul" maxlength="150" required
                                value="{{ old('judul') }}" placeholder="Contoh: Perkembangan hafalan pekan ini" class="{{ $inputCls }}">
                        </div>

                        <div>
                            <label class="{{ $labelCls }}" for="isi">Isi Catatan</label>
                            <textarea name="isi" id="isi" rows="5" maxlength="2000" required
                                placeholder="Tuliskan perkembangan, saran, atau hal yang perlu diperhatikan orang tua..."
                                class="{{ $inputCls }} resize-y">{{ old('isi') }}</textarea>
                            <p class="mt-1 text-[10px] text-slate-400">Maksimal 2000 karakter.</p>
                        </div>

                        <button type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-3 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 active:scale-[0.99]">
                            <i class="fa-solid fa-paper-plane"></i> Kirim ke Orang Tua
                        </button>
                    </form>
                @endif
            </section>

            {{-- DAFTAR CATATAN TERKIRIM --}}
            <section class="{{ $card }} xl:col-span-2">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-start gap-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300">
                            <i class="fa-solid fa-list"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Riwayat Catatan Terkirim</h2>
                            <p class="mt-0.5 text-[10px] text-slate-400">Catatan yang Anda kirimkan untuk wali santri.</p>
                        </div>
                    </div>
                </div>

                @if ($catatan->isEmpty())
                    <div class="rounded-2xl border border-dashed border-slate-200 px-5 py-12 text-center text-xs text-slate-400 dark:border-slate-700">
                        <i class="fa-regular fa-comment-dots mb-2 block text-2xl text-emerald-200 dark:text-emerald-500/30"></i>
                        Belum ada catatan yang dikirim.
                    </div>
                @else
                    <div class="space-y-2.5">
                        @foreach ($catatan as $item)
                            <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[9px] font-black text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                                {{ $item->labelKategori() }}
                                            </span>
                                            @if ($item->sudahDibaca())
                                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-bold text-slate-500 dark:bg-slate-700 dark:text-slate-300">
                                                    <i class="fa-solid fa-check-double mr-0.5"></i> Dibaca
                                                </span>
                                            @else
                                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[9px] font-bold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                                                    Belum dibaca
                                                </span>
                                            @endif
                                        </div>
                                        <h3 class="mt-1.5 text-xs font-black text-slate-900 dark:text-white">{{ $item->judul }}</h3>
                                        <p class="mt-1 text-[10px] font-bold text-emerald-700 dark:text-emerald-300">
                                            <i class="fa-solid fa-user mr-1"></i>{{ $item->santri?->nama_lengkap ?? 'Santri' }}
                                            <span class="font-medium text-slate-400">· Kelas {{ $item->santri?->kelas ?? '-' }}</span>
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1.5">
                                        <span class="text-[9px] font-semibold text-slate-400">
                                            <i class="fa-regular fa-calendar mr-0.5"></i>{{ $item->tanggal?->translatedFormat('d M Y') }}
                                        </span>
                                        <form action="{{ route('guru.catatan.destroy', $item) }}" method="POST"
                                            onsubmit="return confirm('Hapus catatan ini dari portal orang tua?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="Hapus catatan"
                                                class="grid h-8 w-8 place-items-center rounded-lg bg-rose-50 text-rose-600 transition hover:bg-rose-600 hover:text-white dark:bg-rose-500/10 dark:text-rose-300">
                                                <i class="fa-solid fa-trash-can text-[11px]"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <p class="mt-2 whitespace-pre-line text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">{{ $item->isi }}</p>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-4">{{ $catatan->links() }}</div>
                @endif
            </section>
        </div>
    </div>
@endsection
