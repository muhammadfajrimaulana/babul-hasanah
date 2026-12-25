@extends('layouts.wali')

@use('App\Support\Wali')

@section('title', 'Prestasi - Portal Wali Santri')

@section('header')
    @include('wali.partials.header', [
        'judul' => 'Prestasi',
        'subjudul' => $anak ? $anak->nama_lengkap : 'Prestasi putra/putri Anda',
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
                'ikon' => 'fa-trophy',
                'judul' => 'Belum ada prestasi yang dicatat',
                'pesan' => 'Prestasi putra/putri Anda akan tampil di sini setelah dicatat pengelola.',
            ])
        @else
            <div class="space-y-3">
                @foreach ($daftar as $prestasi)
                    @php
                        $berkasAda = ! empty($prestasi->berkas_path)
                            && \Illuminate\Support\Facades\Storage::disk('public')->exists($prestasi->berkas_path);
                    @endphp
                    <article class="rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm">
                        <div class="flex items-start gap-3">
                            <span
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-yellow-50 text-yellow-600">
                                <i class="fa-solid fa-trophy"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <h2 class="text-[15px] font-bold leading-snug text-slate-800">{{ $prestasi->judul }}</h2>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    @if (filled($prestasi->tingkat))
                                        <span
                                            class="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-semibold text-sky-700">
                                            Tingkat {{ $prestasi->tingkat }}
                                        </span>
                                    @endif
                                    @if (filled($prestasi->label))
                                        <span
                                            class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">
                                            {{ $prestasi->label }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-500">
                            <span class="inline-flex items-center gap-1.5">
                                <i class="fa-regular fa-calendar text-slate-400"></i>
                                {{ $prestasi->tahun ?: '-' }}
                            </span>
                            @if (filled($prestasi->kategori))
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-tag text-slate-400"></i>
                                    {{ $prestasi->kategori }}
                                </span>
                            @endif
                            @if (filled($prestasi->wilayah))
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-location-dot text-slate-400"></i>
                                    {{ $prestasi->wilayah }}
                                </span>
                            @endif
                        </div>

                        @if (filled($prestasi->deskripsi))
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $prestasi->deskripsi }}</p>
                        @endif

                        @if ($berkasAda)
                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($prestasi->berkas_path) }}"
                                target="_blank" rel="noopener"
                                class="mt-3 inline-flex min-h-11 items-center gap-2 rounded-2xl bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700 active:scale-95">
                                <i class="fa-solid fa-paperclip text-xs"></i> Lihat Lampiran
                            </a>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
