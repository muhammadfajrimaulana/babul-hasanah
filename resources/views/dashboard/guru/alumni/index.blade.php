@extends('layouts.guru')

@section('title', 'Data Alumni')

@use('App\Support\Jenjang')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5';
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $kodeJenjang = $jenjangInfo['kode'] ?? strtoupper((string) $jenjangSlug);
        $namaJenjang = $jenjangInfo['nama'] ?? Jenjang::label($jenjangSlug);

        $warnaKegiatan = [
            'Kuliah' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300',
            'Bekerja' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
            'Wirausaha' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
            'Mengabdi' => 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300',
            'Lainnya' => 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
        ];
    @endphp

    <div class="space-y-5">
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-12 -top-16 h-48 w-48 rounded-full bg-white/5 blur-2xl"></div>
            <div class="relative flex items-start gap-3.5">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20">
                    <i class="fa-solid fa-user-graduate"></i>
                </span>
                <div>
                    <p class="text-[10px] font-black uppercase tracking-wider text-emerald-200/80">{{ $kodeJenjang }} · {{ $namaJenjang }}</p>
                    <h1 class="mt-0.5 text-xl font-black sm:text-2xl">Data Alumni</h1>
                    <p class="mt-1 max-w-xl text-[11px] leading-relaxed text-emerald-50/80">
                        Lihat sebaran alumni jenjang Anda beserta kegiatan setelah lulus. Halaman ini hanya untuk dibaca.
                    </p>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
            @php
                $kartu = [
                    ['label' => 'Total Alumni', 'nilai' => $stats['total'], 'ikon' => 'fa-user-graduate', 'warna' => 'emerald'],
                    ['label' => 'Lulus Tahun Ini', 'nilai' => $stats['tahun_ini'], 'ikon' => 'fa-calendar-check', 'warna' => 'sky'],
                    ['label' => 'Melanjutkan Kuliah', 'nilai' => $stats['kuliah'], 'ikon' => 'fa-graduation-cap', 'warna' => 'violet'],
                    ['label' => 'Bekerja / Wirausaha', 'nilai' => $stats['bekerja'], 'ikon' => 'fa-briefcase', 'warna' => 'amber'],
                ];
                $warna = [
                    'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300',
                    'sky' => 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300',
                    'violet' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300',
                    'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300',
                ];
            @endphp
            @foreach ($kartu as $k)
                <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold leading-tight text-slate-500 dark:text-slate-400">{{ $k['label'] }}</p>
                            <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ number_format((int) $k['nilai'], 0, ',', '.') }}</p>
                        </div>
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl text-xs {{ $warna[$k['warna']] }}">
                            <i class="fa-solid {{ $k['ikon'] }}"></i>
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        <form method="GET" action="{{ route('guru.alumni.index') }}"
            class="grid grid-cols-1 gap-2.5 rounded-3xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <input type="text" name="q" value="{{ $filter['q'] }}" maxlength="100"
                    placeholder="Cari nama, NISN, instansi, atau pekerjaan..." class="{{ $inputCls }}">
            </div>
            <div>
                <select name="tahun_lulus" class="{{ $inputCls }}">
                    <option value="">Semua tahun lulus</option>
                    @foreach ($tahunPilihan as $th)
                        <option value="{{ $th }}" @selected((string) $filter['tahun_lulus'] === (string) $th)>{{ $th }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="kegiatan" class="{{ $inputCls }}">
                    <option value="">Semua kegiatan</option>
                    @foreach ($daftarKegiatan as $kg)
                        <option value="{{ $kg }}" @selected($filter['kegiatan'] === $kg)>{{ $kg }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2 sm:col-span-4">
                <button type="submit"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800 sm:flex-none">
                    <i class="fa-solid fa-magnifying-glass"></i> Cari Alumni
                </button>
                @if ($filter['q'] !== '' || $filter['tahun_lulus'] !== '' || $filter['kegiatan'] !== '')
                    <a href="{{ route('guru.alumni.index') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300">
                        <i class="fa-solid fa-rotate-left"></i> Reset
                    </a>
                @endif
            </div>
        </form>

        @if ($daftarAlumni->isEmpty())
            <div class="{{ $card }} text-center">
                <i class="fa-solid fa-user-graduate mb-2 block text-3xl text-emerald-200 dark:text-emerald-500/30"></i>
                <p class="text-sm font-black text-slate-900 dark:text-white">Belum ada data alumni</p>
                <p class="mx-auto mt-1 max-w-md text-[11px] text-slate-500 dark:text-slate-400">
                    Data alumni jenjang {{ $namaJenjang }} yang sesuai pencarian belum tersedia.
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($daftarAlumni as $item)
                    @php
                        $nama = $item->nama ?: ($item->santri?->nama_lengkap ?? 'Alumni');
                        $foto = $item->foto_url;
                        $inisial = collect(preg_split('/\s+/', trim($nama)))->filter()->take(2)
                            ->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
                    @endphp
                    <a href="{{ route('guru.alumni.show', $item) }}"
                        class="group {{ $card }} transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md dark:hover:border-emerald-500/30">
                        <div class="flex items-start gap-3">
                            <span class="relative grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-2xl bg-emerald-100 text-sm font-black text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                @if ($foto)
                                    <img src="{{ $foto }}" alt="Foto {{ $nama }}" loading="lazy"
                                        class="absolute inset-0 h-full w-full object-cover"
                                        onerror="this.style.display='none'">
                                @endif
                                <span>{{ $inisial ?: 'A' }}</span>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h3 class="truncate text-sm font-black text-slate-900 dark:text-white">{{ $nama }}</h3>
                                        <p class="mt-0.5 text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                                            {{ $item->nisn ?: ($item->santri?->nomor_induk ?: '-') }}
                                            · Lulus {{ $item->tahun_lulus ?: '-' }}
                                        </p>
                                    </div>
                                    <i class="fa-solid fa-chevron-right mt-1 text-[10px] text-slate-300 transition group-hover:text-emerald-500"></i>
                                </div>
                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[9px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                        {{ Jenjang::label($item->jenjang) ?: ($item->jenjang ?: '-') }}
                                    </span>
                                    @if ($item->kegiatan)
                                        <span class="rounded-full px-2 py-0.5 text-[9px] font-black {{ $warnaKegiatan[$item->kegiatan] ?? $warnaKegiatan['Lainnya'] }}">
                                            {{ $item->kegiatan }}
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-2 space-y-0.5 text-[10px] text-slate-500 dark:text-slate-400">
                                    @if ($item->instansi)
                                        <p class="truncate"><i class="fa-solid fa-building-columns mr-1 text-slate-400"></i>{{ $item->instansi }}</p>
                                    @endif
                                    @if ($item->pekerjaan)
                                        <p class="truncate"><i class="fa-solid fa-briefcase mr-1 text-slate-400"></i>{{ $item->pekerjaan }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
            <div>{{ $daftarAlumni->links() }}</div>
        @endif
    </div>
@endsection
