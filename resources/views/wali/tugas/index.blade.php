@extends('layouts.wali')

@use('App\Support\Wali')

@section('title', 'Tugas Harian - Portal Wali Santri')

@section('header')
    @include('wali.partials.header', [
        'judul' => 'Tugas Harian',
        'subjudul' => 'Tahun Ajaran ' . $tahun,
        'kembali' => route('wali.beranda'),
    ])
@endsection

@section('content')
    <div class="space-y-4 px-4 pt-4">
        @include('wali.partials.pemilih-anak')
        @include('wali.partials.galat')

        @if (! $anak)
            @include('wali.partials.kosong', [
                'ikon' => 'fa-user-group',
                'judul' => 'Belum ada data anak',
                'pesan' => 'Akun Anda belum tertaut ke data santri.',
            ])
        @else
            <div class="grid grid-cols-2 gap-2 rounded-full bg-slate-100 p-1">
                <a href="{{ route('wali.tugas.index', ['tab' => 'mendatang']) }}"
                    class="flex min-h-11 items-center justify-center gap-2 rounded-full px-3 text-sm font-semibold transition active:scale-[0.98] {{ $tab === 'mendatang' ? 'bg-white text-emerald-800 shadow-sm' : 'text-slate-500' }}">
                    Mendatang
                    <span
                        class="inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-bold {{ $tab === 'mendatang' ? 'bg-emerald-50 text-emerald-700' : 'bg-white text-slate-500' }}">{{ $mendatang->count() }}</span>
                </a>
                <a href="{{ route('wali.tugas.index', ['tab' => 'lewat']) }}"
                    class="flex min-h-11 items-center justify-center gap-2 rounded-full px-3 text-sm font-semibold transition active:scale-[0.98] {{ $tab === 'lewat' ? 'bg-white text-emerald-800 shadow-sm' : 'text-slate-500' }}">
                    Sudah Lewat
                    <span
                        class="inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-bold {{ $tab === 'lewat' ? 'bg-emerald-50 text-emerald-700' : 'bg-white text-slate-500' }}">{{ $lewat->count() }}</span>
                </a>
            </div>

            @if ($daftar->isEmpty())
                @include('wali.partials.kosong', [
                    'ikon' => 'fa-clipboard-check',
                    'judul' => $tab === 'lewat' ? 'Tidak ada tugas yang sudah lewat' : 'Belum ada tugas mendatang',
                    'pesan' => $tab === 'lewat'
                        ? 'Tugas yang melewati tenggat akan tampil di tab ini.'
                        : 'Tugas baru dari guru akan muncul di sini.',
                ])
            @else
                <div class="space-y-3">
                    @foreach ($daftar as $tugas)
                        <article class="rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm">
                            <div class="flex items-start gap-3">
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $tugas['lewat'] ? 'bg-rose-50 text-rose-500' : 'bg-amber-50 text-amber-600' }}">
                                    <i class="fa-solid fa-clipboard-check"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h2 class="text-[15px] font-bold leading-snug text-slate-800">{{ $tugas['nama'] }}</h2>
                                    <p class="mt-0.5 truncate text-sm text-slate-500">{{ $tugas['mapel'] }}</p>
                                </div>
                            </div>

                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 text-sm {{ $tugas['lewat'] ? 'text-rose-500' : 'text-slate-500' }}">
                                    <i class="fa-regular fa-calendar"></i>
                                    @if ($tugas['tenggat'])
                                        {{ Wali::tanggalPanjang($tugas['tenggat']) }} · {{ $tugas['tenggat']->format('H:i') }}
                                    @else
                                        Tanpa tenggat
                                    @endif
                                </span>

                                @if ($tugas['sudah_dinilai'])
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                                        Nilai {{ $tugas['nilai_label'] }}
                                        <span class="rounded bg-white/70 px-1.5 py-0.5 text-[10px]">{{ $tugas['predikat'] }}</span>
                                    </span>
                                @else
                                    <span
                                        class="inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">
                                        Belum Dinilai
                                    </span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
@endsection
