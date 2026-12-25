@extends('layouts.wali')

@use('App\Support\Wali')

@section('title', 'Pengumuman - Portal Wali Santri')

@section('header')
    @include('wali.partials.header', [
        'judul' => 'Pengumuman',
        'subjudul' => $anak ? 'Untuk ' . $anak->nama_lengkap : 'Informasi terbaru',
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
        @elseif ($daftar->isEmpty())
            @include('wali.partials.kosong', [
                'ikon' => 'fa-bullhorn',
                'judul' => 'Belum ada pengumuman',
                'pesan' => 'Pengumuman untuk jenjang dan kelas anak akan tampil di sini.',
            ])
        @else
            <div class="space-y-3">
                @foreach ($daftar as $pengumuman)
                    @php
                        $sudahDibaca = isset($dibaca['pengumuman:' . $pengumuman->id]);
                        $targetKelas = trim((string) ($pengumuman->target_kelas ?? ''));
                    @endphp
                    <a href="{{ route('wali.pengumuman.show', ['pengumuman' => $pengumuman->id]) }}"
                        class="block rounded-3xl border p-4 shadow-sm transition active:scale-[0.99] {{ $sudahDibaca ? 'border-emerald-900/5 bg-white' : 'border-sky-100 bg-sky-50/40' }}">
                        <div class="flex items-start gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sky-50 text-sky-600">
                                <i class="fa-solid fa-bullhorn text-sm"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <h2 class="text-[15px] font-bold leading-snug text-slate-800">{{ $pengumuman->judul }}</h2>
                                    @if (! $sudahDibaca)
                                        <span
                                            class="shrink-0 rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-rose-600">Baru</span>
                                    @endif
                                </div>
                                <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-400">
                                    <span><i class="fa-regular fa-calendar mr-1"></i>{{ Wali::tanggalPanjang($pengumuman->tanggal) }}</span>
                                    <span>•</span>
                                    <span>{{ $pengumuman->labelTarget() }}</span>
                                    @if ($targetKelas !== '')
                                        <span>•</span>
                                        <span>Kelas {{ $targetKelas }}</span>
                                    @endif
                                </p>
                                <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-slate-500">{{ $pengumuman->isi }}</p>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endsection
