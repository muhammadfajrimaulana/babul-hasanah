@extends('layouts.wali')

@use('App\Support\Akademik')
@use('App\Support\Wali')

@section('title', 'Transkrip Nilai - Portal Wali Santri')

@section('header')
    @include('wali.partials.header', [
        'judul' => 'Transkrip Nilai',
        'subjudul' => $anak ? $anak->nama_lengkap : 'Dokumen transkrip terbit',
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
                'ikon' => 'fa-file-pdf',
                'judul' => 'Belum ada transkrip terbit',
                'pesan' => 'Transkrip nilai yang sudah diterbitkan akan tampil di sini.',
            ])
        @else
            <div class="space-y-3">
                @foreach ($daftar as $dokumen)
                    @php
                        $adaBerkas = filled($dokumen->file_path)
                            && \Illuminate\Support\Facades\Storage::disk('public')->exists($dokumen->file_path);
                        $judulDokumen = $dokumen->judul
                            ?: 'Transkrip ' . Akademik::labelSemester($dokumen->semester) . ' ' . $dokumen->tahun_ajaran;
                    @endphp
                    <article class="rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm">
                        <div class="flex items-start gap-3">
                            <span
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                                <i class="fa-solid fa-file-pdf"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <h2 class="text-[15px] font-bold leading-snug text-slate-800">{{ $judulDokumen }}</h2>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    <span
                                        class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                        <i class="fa-solid fa-circle-check mr-1 text-[10px]"></i> Sudah Terbit
                                    </span>
                                    <span
                                        class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">
                                        Semester {{ Akademik::labelSemester($dokumen->semester) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 space-y-1 text-sm text-slate-500">
                            <p class="flex items-center gap-1.5">
                                <i class="fa-regular fa-calendar w-4 text-center text-slate-400"></i>
                                Tahun Ajaran {{ $dokumen->tahun_ajaran }}
                            </p>
                            <p class="flex items-center gap-1.5">
                                <i class="fa-solid fa-clock w-4 text-center text-slate-400"></i>
                                Terbit {{ Wali::tanggal($dokumen->published_at ?? $dokumen->created_at) }}
                                @if ($dokumen->file_size)
                                    · {{ $dokumen->ukuranManusia() }}
                                @endif
                            </p>
                        </div>

                        @if ($adaBerkas)
                            <div class="mt-4 grid grid-cols-2 gap-2">
                                <a href="{{ route('wali.transkrip.lihat', ['dokumen' => $dokumen->id]) }}" target="_blank"
                                    rel="noopener"
                                    class="flex min-h-11 items-center justify-center gap-2 rounded-2xl bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 transition active:scale-[0.98]">
                                    <i class="fa-regular fa-eye"></i> Lihat
                                </a>
                                <a href="{{ route('wali.transkrip.unduh', ['dokumen' => $dokumen->id]) }}" data-no-skeleton
                                    class="flex min-h-11 items-center justify-center gap-2 rounded-2xl bg-[#0f5c43] px-4 py-2.5 text-sm font-semibold text-white transition active:scale-[0.98]">
                                    <i class="fa-solid fa-download"></i> Unduh
                                </a>
                            </div>
                        @else
                            <p class="mt-4 rounded-2xl bg-slate-50 px-4 py-3 text-center text-sm text-slate-400">
                                Berkas PDF tidak tersedia.
                            </p>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
