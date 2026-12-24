@extends('layouts.alumni')

@section('title', 'Legalisir Online')

@section('content')
    @php
        $in = 'w-full rounded-xl border border-[#e4e0d4] bg-[#fbfaf6] px-4 py-2.5 text-xs text-[#1f2a24] focus:border-[#0e9f73] focus:outline-none focus:ring-2 focus:ring-[#0e9f73]/25';
        $lb = 'mb-1.5 block text-[11px] font-bold text-[#6b756f]';
        $card = 'rounded-[22px] border border-[#e4e0d4] bg-white p-5 shadow-sm sm:p-6';
        $cardItem = 'rounded-[22px] border border-[#e4e0d4] bg-white p-4 shadow-sm sm:p-5';
    @endphp

    <div class="space-y-4 sm:space-y-[22px]">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#eaf7f2] px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-[#0e9f73]">
                <i class="fa-solid fa-stamp"></i> Layanan Legalisir
            </span>
            <h2 class="mt-2 text-xl font-extrabold text-[#17402f] sm:text-2xl">Legalisir Online</h2>
            <p class="mt-1 max-w-2xl text-[11px] leading-relaxed text-[#6b756f] sm:text-xs">
                Ajukan legalisir tanpa datang ke pondok. Setelah diproses admin, berkas hasil dapat diunduh di halaman ini.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:gap-[22px] lg:grid-cols-5">
            <div class="{{ $card }} lg:sticky lg:top-24 lg:col-span-2 lg:self-start">
                <div class="mb-4 flex items-center gap-2.5">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-[#f1eee6] text-[#17402f]">
                        <i class="fa-solid fa-file-signature"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-extrabold text-[#17402f]">Form Pengajuan</h3>
                        <p class="text-[10px] text-[#6b756f]">Isi data lalu kirim.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('alumni.legalisir.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="{{ $lb }}" for="jenis_dokumen">Dokumen yang Dilegalisir</label>
                        <select name="jenis_dokumen" id="jenis_dokumen" required class="{{ $in }}">
                            <option value="">— Pilih dokumen —</option>
                            @foreach ($jenisDokumen as $kunci => $label)
                                <option value="{{ $label }}" @selected(old('jenis_dokumen') === $label)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('jenis_dokumen') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $lb }}" for="jumlah">Jumlah Salinan</label>
                        <input type="number" name="jumlah" id="jumlah" min="1" max="10" value="{{ old('jumlah', 1) }}" required class="{{ $in }}">
                        @error('jumlah') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#17402f] px-4 py-3 text-xs font-extrabold text-white transition hover:bg-[#1d4d3a]">
                        <i class="fa-solid fa-paper-plane"></i> Ajukan Legalisir
                    </button>
                </form>
                <p class="mt-3 rounded-xl bg-[#fbfaf6] px-3 py-2.5 text-[10px] leading-relaxed text-[#6b756f] ring-1 ring-[#e4e0d4]">
                    <i class="fa-solid fa-circle-info mr-1 text-[#0e9f73]"></i>
                    Maksimal 10 salinan per pengajuan. Pastikan dokumen asli sudah diunggah Admin Jenjang.
                </p>
            </div>

            <div class="space-y-3 lg:col-span-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-extrabold text-[#17402f]">Riwayat Pengajuan</h3>
                    <span class="rounded-full bg-[#f1eee6] px-3 py-1 text-[10px] font-extrabold text-[#17402f]">
                        {{ $legalisir->total() }} pengajuan
                    </span>
                </div>

                @forelse ($legalisir as $item)
                    @php
                        $badge = match ($item->status) {
                            'selesai' => 'bg-[#eaf7f2] text-[#0e9f73] border-[#0e9f73]/25',
                            'ditolak' => 'bg-rose-50 text-rose-700 border-rose-200',
                            'diproses' => 'bg-sky-50 text-sky-700 border-sky-200',
                            default => 'bg-amber-50 text-amber-700 border-amber-200',
                        };
                    @endphp
                    <div class="{{ $cardItem }}">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-lg border px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider {{ $badge }}">{{ $item->labelStatus() }}</span>
                            <span class="text-[10px] font-semibold text-[#9aa39d]">{{ $item->created_at?->translatedFormat('d M Y H:i') }}</span>
                        </div>
                        <p class="mt-2 text-sm font-extrabold text-[#17402f]">{{ $item->jenis_dokumen }}</p>
                        <p class="text-[11px] text-[#6b756f]">{{ $item->jumlah }} salinan</p>
                        @if ($item->catatan)
                            <p class="mt-2 rounded-xl bg-[#fbfaf6] px-3 py-2 text-[11px] text-[#4a554f] ring-1 ring-[#e4e0d4]">
                                <b>Catatan Admin:</b> {{ $item->catatan }}
                            </p>
                        @endif
                        @if ($item->status === 'selesai' && $item->file_hasil)
                            <a href="{{ route('alumni.legalisir.unduh', $item) }}"
                                class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-[#0e9f73] px-4 py-2.5 text-[11px] font-extrabold text-white transition hover:bg-[#0b8460]">
                                <i class="fa-solid fa-download"></i> Unduh Hasil Legalisir
                            </a>
                        @endif
                    </div>
                @empty
                    <div class="rounded-[22px] border border-dashed border-[#e4e0d4] bg-white px-6 py-12 text-center">
                        <i class="fa-solid fa-stamp mb-2 block text-2xl text-[#d8d3c4]"></i>
                        <p class="text-sm font-bold text-[#6b756f]">Belum ada pengajuan legalisir.</p>
                        <p class="mt-1 text-[11px] text-[#9aa39d]">Ajukan melalui formulir di samping.</p>
                    </div>
                @endforelse

                <div>{{ $legalisir->links() }}</div>
            </div>
        </div>
    </div>
@endsection
