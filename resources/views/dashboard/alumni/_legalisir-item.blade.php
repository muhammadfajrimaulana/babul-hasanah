@php
    $badge = match ($item->status) {
        'selesai' => 'border-emerald-200 bg-emerald-100 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/15 dark:text-emerald-300',
        'ditolak' => 'border-rose-200 bg-rose-100 text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/15 dark:text-rose-300',
        'diproses' => 'border-sky-200 bg-sky-100 text-sky-700 dark:border-sky-500/20 dark:bg-sky-500/15 dark:text-sky-300',
        default => 'border-amber-200 bg-amber-100 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/15 dark:text-amber-300',
    };
    $nama = $item->alumni?->nama
        ?? $item->alumni?->santri?->nama_lengkap
        ?? 'Alumni';
    $tampilNama = $tampilNama ?? true;
    $bisaProses = $bisaProses ?? false;
    $in = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
    $lb = 'mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400';
@endphp

<article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-lg border px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider {{ $badge }}">
                    {{ $item->labelStatus() }}
                </span>
                <span class="text-[10px] font-semibold text-slate-400">
                    Diajukan {{ $item->created_at?->translatedFormat('d M Y H:i') }}
                </span>
            </div>

            <div class="mt-2.5 flex items-start gap-2.5">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                    <i class="fa-solid fa-stamp text-[11px]"></i>
                </span>
                <div class="min-w-0">
                    @if ($tampilNama)
                        @if ($item->alumni)
                            <a href="{{ route('admin.alumni.show', $item->alumni) }}#legalisir"
                                class="text-xs font-black text-slate-900 hover:text-emerald-700 hover:underline dark:text-white dark:hover:text-emerald-300">
                                {{ $nama }}
                            </a>
                        @else
                            <p class="text-xs font-black text-slate-900 dark:text-white">{{ $nama }}</p>
                        @endif
                    @endif
                    <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                        <span><b class="text-slate-700 dark:text-slate-200">{{ $item->jenis_dokumen }}</b> · {{ $item->jumlah }} salinan</span>
                        @if ($item->alumni?->nomor_ijazah)
                            <span>Ijazah {{ $item->alumni->nomor_ijazah }}</span>
                        @endif
                    </p>
                </div>
            </div>

            @if ($item->catatan)
                <p class="mt-2.5 rounded-xl bg-slate-50 px-3 py-2 text-[11px] leading-relaxed text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">
                    <b>Catatan:</b> {{ $item->catatan }}
                </p>
            @endif

            @if ($item->file_hasil || $item->pemroses)
                <div class="mt-2.5 flex flex-wrap items-center gap-2">
                    @if ($item->file_hasil)
                        <a href="{{ asset('storage/'.$item->file_hasil) }}" target="_blank" rel="noopener"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-[10px] font-black text-emerald-700 transition hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <i class="fa-solid fa-download"></i> Berkas hasil
                        </a>
                    @endif
                    @if ($item->pemroses)
                        <span class="text-[10px] text-slate-400">Diproses oleh {{ $item->pemroses->name }}</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if ($bisaProses)
        <form method="POST" action="{{ route('admin.legalisir.proses', $item) }}" enctype="multipart/form-data"
            class="mt-3 grid grid-cols-1 gap-3 border-t border-slate-100 pt-3 dark:border-slate-800 sm:grid-cols-4 sm:items-end">
            @csrf
            @method('PATCH')
            <div>
                <label class="{{ $lb }}">Status</label>
                <select name="status" class="{{ $in }}">
                    @foreach ($statusLegal as $kunci => $label)
                        <option value="{{ $kunci }}" @selected($item->status === $kunci)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="{{ $lb }}">Catatan</label>
                <input type="text" name="catatan" value="{{ $item->catatan }}" maxlength="1000"
                    class="{{ $in }}" placeholder="Catatan untuk alumni (opsional)">
            </div>
            <div>
                <label class="{{ $lb }}">Berkas hasil (PDF)</label>
                <input type="file" name="file_hasil" accept="application/pdf"
                    class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-[10px] font-semibold text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-2 file:py-1 file:text-[10px] file:font-black file:text-emerald-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:file:bg-emerald-500/10 dark:file:text-emerald-300">
            </div>
            <div class="sm:col-span-4">
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Proses
                </button>
            </div>
        </form>
    @endif
</article>
