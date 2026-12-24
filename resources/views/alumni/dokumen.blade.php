@extends('layouts.alumni')

@section('title', 'Dokumen Alumni')

@section('content')
    @php
        $card = 'rounded-[22px] border border-[#e4e0d4] bg-white p-5 shadow-sm sm:p-6';
        $tersedia = $dokumen->filter(fn ($d) => $d !== null)->count();
    @endphp

    <div class="space-y-4 sm:space-y-[22px]">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#f1eee6] px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-[#17402f]">
                <i class="fa-solid fa-folder-open"></i> Dokumen Kelulusan
            </span>
            <h2 class="mt-2 text-xl font-extrabold text-[#17402f] sm:text-2xl">Dokumen Kelulusan</h2>
            <p class="mt-1 max-w-2xl text-[11px] leading-relaxed text-[#6b756f] sm:text-xs">
                Semua dokumen diunggah oleh Admin Jenjang. Alumni hanya dapat mengunduh, tidak dapat mengunggah sendiri.
            </p>
        </div>

        <div class="flex items-center gap-2 rounded-2xl border border-[#e4e0d4] bg-white px-4 py-3 text-[11px] font-bold text-[#6b756f]">
            <i class="fa-solid fa-circle-info text-[#0e9f73]"></i>
            {{ $tersedia }} dari {{ $jenisDokumen ? count($jenisDokumen) : 0 }} jenis dokumen sudah tersedia.
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-[22px] lg:grid-cols-3">
            @foreach ($jenisDokumen as $kunci => $label)
                @php $d = $dokumen->get($kunci); @endphp
                <div class="{{ $card }} {{ $d ? 'border-[#0e9f73]/30 bg-gradient-to-br from-white to-[#f3fbf7]' : 'border-dashed' }}">
                    <div class="flex items-start justify-between gap-3">
                        <span class="grid h-12 w-12 place-items-center rounded-2xl {{ $d ? 'bg-[#0e9f73] text-white' : 'bg-[#f1eee6] text-[#9aa39d]' }}">
                            <i class="fa-solid fa-file-pdf text-lg"></i>
                        </span>
                        @if ($d)
                            <span class="rounded-full bg-[#eaf7f2] px-2.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-[#0e9f73]">Tersedia</span>
                        @else
                            <span class="rounded-full bg-[#f1eee6] px-2.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-[#9aa39d]">Belum</span>
                        @endif
                    </div>
                    <h3 class="mt-3 text-sm font-extrabold text-[#17402f]">{{ $label }}</h3>
                    @if ($d)
                        <p class="mt-0.5 truncate text-[10px] text-[#6b756f]">{{ $d->file_name ?: 'Berkas dokumen' }}</p>
                        <p class="text-[10px] text-[#9aa39d]">{{ $d->ukuranManusia() }}{{ $d->created_at ? ' · '.$d->created_at->translatedFormat('d M Y') : '' }}</p>
                        @if ($d->status === 'published')
                            <a href="{{ route('alumni.dokumen.unduh', $d) }}"
                                class="mt-4 inline-flex w-full items-center justify-center gap-1.5 rounded-full bg-[#17402f] px-3 py-2.5 text-[11px] font-extrabold text-white transition hover:bg-[#1d4d3a]">
                                <i class="fa-solid fa-download"></i> Unduh Dokumen
                            </a>
                        @else
                            <p class="mt-4 rounded-full bg-[#f1eee6] px-3 py-2.5 text-center text-[10px] font-bold text-[#6b756f]">Belum diterbitkan</p>
                        @endif
                    @else
                        <p class="mt-1 text-[11px] leading-relaxed text-[#9aa39d]">
                            Dokumen belum diunggah Admin Jenjang. Silakan hubungi admin jenjang asal Anda.
                        </p>
                        <span class="mt-4 inline-flex w-full items-center justify-center gap-1.5 rounded-full bg-[#f1eee6] px-3 py-2.5 text-[11px] font-bold text-[#6b756f]">
                            <i class="fa-solid fa-lock"></i> Menunggu Admin
                        </span>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="rounded-[22px] bg-gradient-to-r from-[#17402f] via-[#1d4d3a] to-[#0f2018] p-5 text-white shadow-lg sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-base font-extrabold">Butuh Legalisir?</h3>
                    <p class="mt-1 max-w-xl text-[11px] leading-relaxed text-white/75">
                        Anda dapat mengajukan legalisir online. Hasil yang sudah diproses admin akan muncul di menu Legalisir.
                    </p>
                </div>
                <a href="{{ route('alumni.legalisir') }}"
                    class="inline-flex shrink-0 items-center justify-center gap-1.5 self-start rounded-full bg-[#f1eee6] px-4 py-2.5 text-[11px] font-extrabold text-[#17402f] transition hover:bg-white sm:self-auto">
                    <i class="fa-solid fa-stamp"></i> Ajukan Legalisir
                </a>
            </div>
        </div>
    </div>
@endsection
