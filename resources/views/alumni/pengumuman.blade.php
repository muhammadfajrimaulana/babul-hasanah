@extends('layouts.alumni')

@section('title', 'Pengumuman Alumni')

@section('content')
    <div class="space-y-4 sm:space-y-[22px]">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#f1eee6] px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-[#17402f]">
                <i class="fa-solid fa-bullhorn"></i> Informasi Alumni
            </span>
            <h2 class="mt-2 text-xl font-extrabold text-[#17402f] sm:text-2xl">Pengumuman Alumni</h2>
            <p class="mt-1 max-w-2xl text-[11px] leading-relaxed text-[#6b756f] sm:text-xs">
                Pengumuman untuk jenjang alumni Anda, pengumuman yayasan, dan pengumuman khusus alumni. Alumni hanya dapat membaca.
            </p>
        </div>

        <div class="space-y-3 sm:space-y-4">
            @forelse ($pengumuman as $item)
                <article class="rounded-[22px] border border-[#e4e0d4] bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-2 flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1 rounded-full border border-[#0e9f73]/20 bg-[#eaf7f2] px-2.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-[#0e9f73]">
                            <i class="fa-solid fa-layer-group"></i> {{ $item->labelTarget() }}
                        </span>
                        @if ($item->untukPenerima('alumni') && ! $item->untukPenerima('wali'))
                            <span class="inline-flex items-center gap-1 rounded-full border border-[#b7791f]/25 bg-amber-50 px-2.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-[#b7791f]">
                                <i class="fa-solid fa-graduation-cap"></i> Untuk Alumni
                            </span>
                        @endif
                        <span class="text-[10px] font-semibold text-[#9aa39d]">{{ $item->tanggal?->translatedFormat('d F Y') }}</span>
                        @if ($item->pembuat)
                            <span class="text-[10px] text-[#9aa39d]">· {{ $item->pembuat->name }}</span>
                        @endif
                    </div>
                    <h3 class="text-base font-extrabold text-[#17402f] sm:text-lg">{{ $item->judul }}</h3>
                    <p class="mt-2 whitespace-pre-line text-[12px] leading-relaxed text-[#4a554f] sm:text-sm">{{ $item->isi }}</p>
                </article>
            @empty
                <div class="rounded-[22px] border border-dashed border-[#e4e0d4] bg-white px-6 py-14 text-center">
                    <i class="fa-solid fa-bullhorn mb-3 block text-3xl text-[#d8d3c4]"></i>
                    <p class="text-sm font-bold text-[#6b756f]">Belum ada pengumuman.</p>
                </div>
            @endforelse
        </div>

        <div>{{ $pengumuman->links() }}</div>
    </div>
@endsection
