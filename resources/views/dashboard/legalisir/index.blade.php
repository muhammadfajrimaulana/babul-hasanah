@extends('layouts.admin')

@section('title', 'Pengajuan Legalisir Alumni - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $bisaProses = auth()->user()->bisa('legalisir.ubah');
        $cardCls = 'rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400';
        $boxCls = 'rounded-2xl border border-slate-100 bg-slate-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-800/40';

        $statusMeta = [
            'menunggu' => [
                'icon' => 'fa-hourglass-half',
                'badge' => 'border-amber-200 bg-amber-100 text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/15 dark:text-amber-300',
                'iconBox' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300',
                'note' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300',
                'desc' => 'Pengajuan baru menunggu ditinjau.',
            ],
            'diproses' => [
                'icon' => 'fa-spinner',
                'badge' => 'border-sky-200 bg-sky-100 text-sky-800 dark:border-sky-500/20 dark:bg-sky-500/15 dark:text-sky-300',
                'iconBox' => 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300',
                'note' => 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-500/20 dark:bg-sky-500/10 dark:text-sky-300',
                'desc' => 'Sedang diproses admin.',
            ],
            'selesai' => [
                'icon' => 'fa-circle-check',
                'badge' => 'border-emerald-200 bg-emerald-100 text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/15 dark:text-emerald-300',
                'iconBox' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300',
                'note' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300',
                'desc' => 'Berkas sudah dikirim ke akun alumni.',
            ],
            'ditolak' => [
                'icon' => 'fa-circle-xmark',
                'badge' => 'border-rose-200 bg-rose-100 text-rose-800 dark:border-rose-500/20 dark:bg-rose-500/15 dark:text-rose-300',
                'iconBox' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300',
                'note' => 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300',
                'desc' => 'Pengajuan ditolak.',
            ],
        ];

        $tombolStatus = fn (string $kunci) => route('admin.legalisir.index', array_filter([
            'q' => $cari,
            'status' => $kunci,
        ], fn ($v) => $v !== '' && $v !== null));
    @endphp

    <div class="space-y-6 pb-8">

        {{-- HERO --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-6 -bottom-10 text-[150px] leading-none text-white/5">
                <i class="fa-solid fa-stamp"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-stamp"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                Layanan Alumni
                            </span>
                            <span
                                class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                <i class="fa-solid fa-inbox mr-1"></i> {{ $totalPengajuan }} pengajuan
                            </span>
                            @if ($statusCounts['menunggu'] ?? 0)
                                <span
                                    class="rounded-full border border-amber-300/30 bg-amber-300/15 px-3 py-1 text-[10px] font-black text-amber-100">
                                    <i class="fa-solid fa-hourglass-half mr-1"></i> {{ $statusCounts['menunggu'] }} menunggu
                                </span>
                            @endif
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Pengajuan Legalisir</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Pengajuan legalisir yang dikirim alumni melalui akun Portal Alumni masuk ke halaman ini.
                            Tinjau, proses, unggah berkas PDF yang disetujui, lalu kirim ke akun alumni agar dapat diunduh.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.alumni.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                        <i class="fa-solid fa-user-graduate"></i> Data Alumni
                    </a>
                    <a href="{{ route('admin.legalisir.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                        <i class="fa-solid fa-rotate"></i> Muat Ulang
                    </a>
                </div>
            </div>
        </section>

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mt-0.5 shrink-0 text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0 text-rose-600 dark:text-rose-400"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div
                class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2 font-black">
                    <i class="fa-solid fa-triangle-exclamation"></i> Proses legalisir belum tersimpan
                </p>
                <ul class="mt-1.5 list-disc space-y-0.5 pl-5 font-semibold">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- STATISTIK / FILTER STATUS --}}
        <section class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
            <a href="{{ $tombolStatus('') }}"
                class="{{ $cardCls }} group p-4 transition hover:-translate-y-0.5 hover:shadow-md {{ $filterStatus === '' ? 'border-emerald-500 ring-2 ring-emerald-500/20' : '' }}">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Semua</p>
                        <p class="mt-2 text-2xl font-black tabular-nums text-slate-900 dark:text-white">{{ $totalPengajuan }}</p>
                    </div>
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                        <i class="fa-solid fa-layer-group text-[11px]"></i>
                    </span>
                </div>
                <p class="mt-2 text-[10px] font-semibold text-slate-400">Seluruh pengajuan pada jenjang Anda.</p>
            </a>

            @foreach ($status as $kunci => $label)
                @php
                    $meta = $statusMeta[$kunci] ?? $statusMeta['menunggu'];
                    $jumlah = (int) ($statusCounts[$kunci] ?? 0);
                @endphp
                <a href="{{ $tombolStatus($kunci) }}"
                    class="{{ $cardCls }} group p-4 transition hover:-translate-y-0.5 hover:shadow-md {{ $filterStatus === $kunci ? 'border-emerald-500 ring-2 ring-emerald-500/20' : '' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">{{ $label }}</p>
                            <p class="mt-2 text-2xl font-black tabular-nums text-slate-900 dark:text-white">{{ $jumlah }}</p>
                        </div>
                        <span
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl {{ $meta['iconBox'] }}">
                            <i class="fa-solid {{ $meta['icon'] }} text-[11px]"></i>
                        </span>
                    </div>
                    <p class="mt-2 text-[10px] font-semibold text-slate-400">{{ $meta['desc'] }}</p>
                </a>
            @endforeach
        </section>

        {{-- PENCARIAN --}}
        <section class="{{ $cardCls }} p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.legalisir.index') }}"
                class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                @if ($filterStatus !== '')
                    <input type="hidden" name="status" value="{{ $filterStatus }}">
                @endif

                <div class="relative flex-1">
                    <i
                        class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                    <input type="search" name="q" value="{{ $cari }}" aria-label="Cari pengajuan legalisir"
                        placeholder="Cari nama alumni, NISN, nomor ijazah, email, atau jenis dokumen..."
                        class="{{ $inputCls }} pl-9">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                        <i class="fa-solid fa-magnifying-glass"></i> Cari
                    </button>
                    @if ($cari !== '' || $filterStatus !== '')
                        <a href="{{ route('admin.legalisir.index') }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-black text-slate-600 shadow-sm transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <i class="fa-solid fa-xmark"></i> Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- DAFTAR PENGAJUAN --}}
        <section class="space-y-3">
            <div class="flex flex-col gap-1 px-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Daftar Pengajuan Masuk</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Menampilkan {{ $legalisir->count() }} dari {{ $legalisir->total() }} pengajuan
                        @if ($filterStatus !== '')
                            · Status: <b class="text-emerald-700 dark:text-emerald-300">{{ $status[$filterStatus] ?? $filterStatus }}</b>
                        @endif
                        @if ($cari !== '')
                            · Pencarian: <b class="text-emerald-700 dark:text-emerald-300">“{{ $cari }}”</b>
                        @endif
                    </p>
                </div>
                @if ($cari !== '' || $filterStatus !== '')
                    <a href="{{ route('admin.legalisir.index') }}"
                        class="inline-flex w-fit items-center gap-1.5 text-[11px] font-black text-emerald-700 hover:underline dark:text-emerald-300">
                        <i class="fa-solid fa-arrow-left text-[9px]"></i> Tampilkan semua pengajuan
                    </a>
                @endif
            </div>

            @forelse ($legalisir as $item)
                @php
                    $statusKey = array_key_exists($item->status, $statusMeta) ? $item->status : 'menunggu';
                    $meta = $statusMeta[$statusKey];
                    $alumni = $item->alumni;
                    $nama = $alumni?->nama ?: $alumni?->santri?->nama_lengkap ?: 'Alumni';
                    $potongNama = preg_split('/\s+/u', trim($nama)) ?: ['A'];
                    $inisial = mb_strtoupper(mb_substr($potongNama[0] ?? 'A', 0, 1).mb_substr($potongNama[1] ?? '', 0, 1));
                    $jenjang = $alumni?->jenjang ?: $alumni?->santri?->jenjang_pendidikan;
                    $kontak = $alumni?->email ?: ($alumni?->no_hp ?: '-');
                    $bukaForm = (string) old('_card') === (string) $item->id
                        || ($item->status === 'selesai' && blank($item->file_hasil));
                @endphp

                <article class="{{ $cardCls }} overflow-hidden">
                    <div class="p-5 sm:p-6">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="flex min-w-0 items-start gap-3.5">
                                <span
                                    class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-600 text-sm font-black text-white shadow-sm">
                                    {{ $inisial ?: 'A' }}
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($alumni)
                                            <a href="{{ route('admin.alumni.show', $alumni) }}#legalisir"
                                                class="truncate text-sm font-black text-slate-900 hover:text-emerald-700 hover:underline dark:text-white dark:hover:text-emerald-300">
                                                {{ $nama }}
                                            </a>
                                        @else
                                            <span class="truncate text-sm font-black text-slate-900 dark:text-white">{{ $nama }}</span>
                                        @endif
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider {{ $meta['badge'] }}">
                                            <i class="fa-solid {{ $meta['icon'] }} text-[9px]"></i>
                                            {{ $item->labelStatus() }}
                                        </span>
                                    </div>
                                    <p class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        <span>
                                            <i class="fa-solid fa-graduation-cap mr-1 text-emerald-500"></i>{{ $jenjang ?: '-' }}
                                        </span>
                                        @if ($alumni?->nisn)
                                            <span>NISN {{ $alumni->nisn }}</span>
                                        @endif
                                        @if ($alumni?->tahun_lulus)
                                            <span>Lulus {{ $alumni->tahun_lulus }}</span>
                                        @endif
                                        @if ($alumni?->nomor_ijazah)
                                            <span>Ijazah {{ $alumni->nomor_ijazah }}</span>
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="flex shrink-0 flex-col items-start gap-1 sm:items-end">
                                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Diajukan</span>
                                <span class="text-[11px] font-bold text-slate-600 dark:text-slate-300">
                                    {{ $item->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                </span>
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div class="{{ $boxCls }} border-emerald-100/80 bg-emerald-50/50 dark:border-emerald-500/15 dark:bg-emerald-500/5">
                                <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Dokumen Diminta</p>
                                <p class="mt-1.5 text-xs font-black text-slate-900 dark:text-white">
                                    <i class="fa-solid fa-file-lines mr-1.5 text-emerald-600 dark:text-emerald-300"></i>{{ $item->jenis_dokumen }}
                                </p>
                            </div>
                            <div class="{{ $boxCls }}">
                                <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Jumlah Salinan</p>
                                <p class="mt-1.5 text-xs font-black text-slate-900 dark:text-white">
                                    <i class="fa-solid fa-copy mr-1.5 text-emerald-600 dark:text-emerald-300"></i>{{ $item->jumlah }} salinan
                                </p>
                            </div>
                            <div class="{{ $boxCls }}">
                                <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Kontak Alumni</p>
                                <p class="mt-1.5 truncate text-[11px] font-black text-slate-900 dark:text-white">
                                    <i class="fa-solid fa-envelope mr-1.5 text-emerald-600 dark:text-emerald-300"></i>{{ $kontak }}
                                </p>
                            </div>
                        </div>

                        @if ($item->catatan)
                            <p
                                class="mt-3 rounded-2xl bg-slate-50 px-3.5 py-2.5 text-[11px] leading-relaxed text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">
                                <b>Catatan Admin:</b> {{ $item->catatan }}
                                @if ($item->pemroses)
                                    <span class="text-slate-400">· {{ $item->pemroses->name }}</span>
                                @endif
                            </p>
                        @endif

                        @if ($item->file_hasil)
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <a href="{{ asset('storage/'.$item->file_hasil) }}" target="_blank" rel="noopener"
                                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-50 px-3 py-2 text-[11px] font-black text-emerald-700 transition hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300">
                                    <i class="fa-solid fa-file-pdf"></i> {{ basename($item->file_hasil) }}
                                </a>
                                @if ($item->status === 'selesai')
                                    <span class="inline-flex items-center gap-1.5 text-[10px] font-bold text-emerald-700 dark:text-emerald-300">
                                        <i class="fa-solid fa-circle-check"></i> Terkirim ke akun alumni
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- AREA PROSES --}}
                    <div
                        class="border-t border-slate-100 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-800/20 sm:px-6 sm:py-5">
                        @if (! $bisaProses)
                            <p class="flex items-start gap-2 rounded-2xl border border-slate-200 bg-white px-3.5 py-2.5 text-[11px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                                <i class="fa-solid fa-eye mt-0.5 shrink-0 text-emerald-600 dark:text-emerald-300"></i>
                                <span>Mode baca — memproses dan mengirim berkas legalisir ke akun alumni hanya dapat dilakukan Super Admin / Admin.</span>
                            </p>
                        @else
                            <div
                                class="mb-3 flex items-start gap-2 rounded-2xl border px-3.5 py-2.5 text-[11px] font-semibold {{ $meta['note'] }}">
                                <i class="fa-solid {{ $meta['icon'] }} mt-0.5 shrink-0"></i>
                                <span>
                                    @if ($statusKey === 'menunggu')
                                        Pengajuan masuk dari akun alumni dan menunggu ditinjau. Klik <b>Terima &amp; Proses</b> untuk mulai memproses, atau <b>Tolak Pengajuan</b> dengan catatan alasan.
                                    @elseif ($statusKey === 'diproses')
                                        Pengajuan sedang diproses. Unggah berkas legalisir berformat PDF (maks. 10 MB), lalu klik <b>Kirim Berkas &amp; Selesaikan</b> agar berkas dapat diunduh di akun alumni.
                                    @elseif ($statusKey === 'selesai')
                                        Berkas legalisir sudah dikirim ke akun alumni dan dapat diunduh di menu Legalisir Portal Alumni. Anda masih dapat mengganti berkas atau membuka kembali bila ada revisi.
                                    @else
                                        Pengajuan ditolak dan alasan penolakan tampil di akun alumni. Anda dapat memproses kembali atau menyelesaikan bila dokumen sudah siap.
                                    @endif
                                </span>
                            </div>

                            @if ($item->status === 'selesai' || $item->status === 'ditolak')
                                <details class="group" @if ($bukaForm) open @endif>
                                    <summary
                                        class="inline-flex cursor-pointer list-none items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-[11px] font-black text-slate-600 shadow-sm transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                        <i class="fa-solid fa-sliders text-emerald-600 dark:text-emerald-300"></i>
                                        <span class="group-open:hidden">
                                            {{ $item->status === 'selesai' ? 'Ganti Berkas / Buka Kembali' : 'Proses Ulang Pengajuan' }}
                                        </span>
                                        <span class="hidden group-open:inline">Tutup Form</span>
                                        <i class="fa-solid fa-chevron-down text-[9px] transition group-open:rotate-180"></i>
                                    </summary>
                                    <div
                                        class="mt-3 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                                        @include('dashboard.legalisir._form-proses', [
                                            'item' => $item,
                                            'bisaProses' => $bisaProses,
                                        ])
                                    </div>
                                </details>
                            @else
                                <div
                                    class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                                    @include('dashboard.legalisir._form-proses', [
                                        'item' => $item,
                                        'bisaProses' => $bisaProses,
                                    ])
                                </div>
                            @endif
                        @endif
                    </div>
                </article>
            @empty
                <div
                    class="rounded-3xl border border-dashed border-slate-200 bg-white px-6 py-14 text-center text-xs text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                    <span
                        class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-lg text-emerald-500 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid fa-inbox"></i>
                    </span>
                    <p class="font-black text-slate-600 dark:text-slate-300">
                        {{ $cari !== '' || $filterStatus !== '' ? 'Tidak ada pengajuan yang cocok dengan filter.' : 'Belum ada pengajuan legalisir.' }}
                    </p>
                    <p class="mt-1">
                        {{ $cari !== '' || $filterStatus !== ''
                            ? 'Coba ubah kata kunci atau tampilkan semua pengajuan.'
                            : 'Pengajuan dari akun Portal Alumni akan otomatis muncul di halaman ini.' }}
                    </p>
                    @if ($cari !== '' || $filterStatus !== '')
                        <a href="{{ route('admin.legalisir.index') }}"
                            class="mt-4 inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                            <i class="fa-solid fa-arrow-left"></i> Tampilkan Semua
                        </a>
                    @endif
                </div>
            @endforelse
        </section>

        @if ($legalisir->hasPages())
            <div class="flex justify-center">
                {{ $legalisir->links() }}
            </div>
        @endif
    </div>
@endsection
