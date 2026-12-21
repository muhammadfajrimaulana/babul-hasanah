@php
    $isTarget = (string) old('_card') === (string) $item->id;
    $catatanLama = $isTarget ? old('catatan', $item->catatan) : $item->catatan;
    $hasFile = filled($item->file_hasil);
    $statusItem = $item->status;

    $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
    $labelCls = 'mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400';
    $btnPrimary = 'inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30';
    $btnSoft = 'inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-black text-slate-600 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-emerald-500/30 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300';
    $btnDanger = 'inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-[11px] font-black text-rose-700 shadow-sm transition hover:bg-rose-100 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20';
@endphp

@if ($bisaProses ?? false)
    <form method="POST" action="{{ route('admin.legalisir.proses', $item) }}" enctype="multipart/form-data"
        class="space-y-3">
        @csrf
        @method('PATCH')
        <input type="hidden" name="_card" value="{{ $item->id }}">

        <div class="grid grid-cols-1 gap-3 {{ $statusItem === 'menunggu' ? '' : 'lg:grid-cols-2' }}">
            <div>
                <label for="catatan-{{ $item->id }}" class="{{ $labelCls }}">Catatan untuk Alumni</label>
                <textarea id="catatan-{{ $item->id }}" name="catatan" rows="2" maxlength="1000"
                    placeholder="{{ $statusItem === 'ditolak' ? 'Tuliskan alasan penolakan...' : 'Tambahkan catatan untuk alumni (opsional)...' }}"
                    class="{{ $inputCls }}">{{ $catatanLama }}</textarea>
                <p class="mt-1 text-[10px] leading-relaxed text-slate-400">
                    @if ($statusItem === 'menunggu')
                        Wajib diisi bila pengajuan ditolak; opsional bila diterima.
                    @elseif ($statusItem === 'ditolak')
                        Wajib diisi saat menolak pengajuan.
                    @else
                        Catatan tampil di akun alumni bersama status pengajuan.
                    @endif
                </p>
            </div>

            @if ($statusItem !== 'menunggu')
                <div>
                    <label for="file-{{ $item->id }}" class="{{ $labelCls }}">Berkas Legalisir (PDF)</label>
                    <input id="file-{{ $item->id }}" type="file" name="file_hasil" accept="application/pdf"
                        @if ($statusItem === 'diproses' && ! $hasFile) required @endif
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-semibold text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-2.5 file:py-1 file:text-[10px] file:font-black file:text-emerald-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:file:bg-emerald-500/10 dark:file:text-emerald-300">
                    <p class="mt-1 text-[10px] leading-relaxed text-slate-400">
                        Maks. 10 MB.
                        @if ($hasFile)
                            Berkas saat ini:
                            <a href="{{ asset('storage/'.$item->file_hasil) }}" target="_blank" rel="noopener"
                                class="font-bold text-emerald-700 hover:underline dark:text-emerald-300">{{ basename($item->file_hasil) }}</a>
                            — unggah baru untuk mengganti.
                        @else
                            Berkas PDF ini yang akan dikirim ke akun alumni untuk diunduh.
                        @endif
                    </p>
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($statusItem === 'menunggu')
                <button type="submit" name="status" value="diproses" class="{{ $btnPrimary }}">
                    <i class="fa-solid fa-play"></i> Terima &amp; Proses
                </button>
                <button type="submit" name="status" value="ditolak" class="{{ $btnDanger }}">
                    <i class="fa-solid fa-ban"></i> Tolak Pengajuan
                </button>
            @elseif ($statusItem === 'diproses')
                <button type="submit" name="status" value="selesai" class="{{ $btnPrimary }}">
                    <i class="fa-solid fa-paper-plane"></i> Kirim Berkas &amp; Selesaikan
                </button>
                <button type="submit" name="status" value="ditolak" class="{{ $btnDanger }}">
                    <i class="fa-solid fa-ban"></i> Tolak
                </button>
            @elseif ($statusItem === 'selesai')
                <button type="submit" name="status" value="selesai" class="{{ $btnPrimary }}">
                    <i class="fa-solid fa-paper-plane"></i>
                    {{ $hasFile ? 'Perbarui & Kirim Ulang' : 'Kirim Berkas ke Akun Alumni' }}
                </button>
                <button type="submit" name="status" value="diproses" class="{{ $btnSoft }}">
                    <i class="fa-solid fa-rotate-left"></i> Buka Kembali ke Diproses
                </button>
            @else
                <button type="submit" name="status" value="diproses" class="{{ $btnPrimary }}">
                    <i class="fa-solid fa-rotate-right"></i> Proses Kembali
                </button>
                <button type="submit" name="status" value="selesai" class="{{ $btnSoft }}">
                    <i class="fa-solid fa-paper-plane"></i> Selesaikan &amp; Kirim Berkas
                </button>
            @endif
        </div>
    </form>
@endif
