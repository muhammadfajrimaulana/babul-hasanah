@extends('layouts.wali')

@section('title', 'Notifikasi - Portal Wali Santri')

@section('header')
    @include('wali.partials.header', [
        'judul' => 'Notifikasi',
        'subjudul' => $belumDibaca > 0 ? $belumDibaca . ' notifikasi belum dibaca' : 'Semua notifikasi sudah dibaca',
        'kembali' => route('wali.beranda'),
    ])
@endsection

@section('content')
    <div class="space-y-4 px-4 pt-4">
        @if ($belumDibaca > 0)
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm text-slate-500">{{ $belumDibaca }} belum dibaca</p>
                <form method="POST" action="{{ route('wali.notifikasi.baca-semua') }}">
                    @csrf
                    <button type="submit"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-2xl bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 transition active:scale-95">
                        <i class="fa-solid fa-check-double text-xs"></i> Tandai semua dibaca
                    </button>
                </form>
            </div>
        @endif

        @if ($daftar->isEmpty())
            @include('wali.partials.kosong', [
                'ikon' => 'fa-bell',
                'judul' => 'Belum ada notifikasi',
                'pesan' => 'Pemberitahuan pengumuman, nilai, catatan guru, dan transkrip baru akan tampil di sini.',
            ])
        @else
            <div class="space-y-2.5">
                @foreach ($daftar as $item)
                    <a href="{{ route('wali.notifikasi.buka', ['token' => $item['token']]) }}"
                        class="relative flex items-start gap-3 rounded-2xl border p-3.5 shadow-sm transition active:scale-[0.99] {{ $item['baru'] ? 'border-sky-100 bg-sky-50/50' : 'border-emerald-900/5 bg-white' }}">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $item['warna'] }} text-sm">
                            <i class="fa-solid {{ $item['ikon'] }}"></i>
                        </span>
                        <div class="min-w-0 flex-1 {{ $item['baru'] ? 'pr-5' : '' }}">
                            <p class="text-sm font-bold leading-snug text-slate-800">{{ $item['judul'] }}</p>
                            <p class="mt-0.5 line-clamp-2 text-sm leading-relaxed text-slate-500">{{ $item['isi'] }}</p>
                            <p class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-400">
                                <span class="inline-flex items-center gap-1">
                                    <i class="fa-regular fa-clock"></i> {{ $item['waktu_relatif'] }}
                                </span>
                                <span>•</span>
                                <span class="truncate">{{ $item['anak_nama'] }}</span>
                            </p>
                        </div>
                        @if ($item['baru'])
                            <span class="absolute right-3 top-3 h-2.5 w-2.5 rounded-full bg-sky-500"
                                aria-label="Belum dibaca"></span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endsection
