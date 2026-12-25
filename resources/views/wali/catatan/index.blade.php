@extends('layouts.wali')

@use('App\Support\Wali')

@section('title', 'Catatan Guru - Portal Wali Santri')

@section('header')
    @include('wali.partials.header', [
        'judul' => 'Catatan Guru',
        'subjudul' => $anak ? $anak->nama_lengkap : 'Catatan perkembangan anak',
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
                'ikon' => 'fa-comment-dots',
                'judul' => 'Belum ada catatan dari guru.',
                'pesan' => 'Catatan guru untuk putra/putri Anda akan tampil di sini.',
            ])
        @else
            <div class="space-y-3">
                @foreach ($daftar as $catatan)
                    @php
                        $namaGuru = $catatan->guru?->nama ?? 'Guru';
                    @endphp
                    <article class="rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm">
                        <div class="flex items-start gap-3">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-800">
                                {{ Wali::inisial($namaGuru) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-bold text-slate-800">{{ $namaGuru }}</p>
                                <p class="truncate text-xs text-slate-400">{{ Wali::jabatanGuru($catatan->guru, $anak) }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-xs font-semibold text-slate-500">{{ Wali::tanggalPanjang($catatan->tanggal) }}</p>
                                <p class="text-[11px] text-slate-400">{{ Wali::waktuRelatif($catatan->tanggal) }}</p>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            @if (filled($catatan->judul))
                                <h2 class="text-[15px] font-bold leading-snug text-slate-800">{{ $catatan->judul }}</h2>
                            @endif
                            @if (filled($catatan->kategori))
                                <span
                                    class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                    {{ $catatan->labelKategori() }}
                                </span>
                            @endif
                        </div>

                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $catatan->isi }}</p>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
