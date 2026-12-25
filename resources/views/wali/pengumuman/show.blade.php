@extends('layouts.wali')

@use('App\Support\Wali')

@section('title', $pengumuman->judul . ' - Pengumuman')

@section('header')
    @include('wali.partials.header', [
        'judul' => 'Pengumuman',
        'subjudul' => $anak->nama_lengkap,
        'kembali' => route('wali.pengumuman.index'),
    ])
@endsection

@section('content')
    @php
        $targetKelas = trim((string) ($pengumuman->target_kelas ?? ''));
    @endphp

    <div class="px-4 pt-4">
        <article class="rounded-3xl border border-emerald-900/5 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center gap-1.5">
                <span
                    class="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-semibold text-sky-700">
                    {{ $pengumuman->labelTarget() }}
                </span>
                @if ($targetKelas !== '')
                    <span
                        class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                        Kelas {{ $targetKelas }}
                    </span>
                @endif
            </div>

            <h1 class="mt-3 text-xl font-extrabold leading-snug text-slate-800">{{ $pengumuman->judul }}</h1>
            <p class="mt-1.5 flex items-center gap-1.5 text-sm text-slate-400">
                <i class="fa-regular fa-calendar"></i>
                {{ Wali::tanggalPanjang($pengumuman->tanggal) }}
            </p>

            <div class="mt-4 border-t border-slate-100 pt-4">
                <p class="whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $pengumuman->isi }}</p>
            </div>

            <div class="mt-5 rounded-2xl bg-emerald-50/70 px-4 py-3 text-sm text-emerald-800">
                <i class="fa-solid fa-circle-info mr-1"></i>
                Pengumuman ini ditujukan untuk wali santri {{ $anak->nama_lengkap }}.
            </div>
        </article>
    </div>
@endsection
