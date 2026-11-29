@extends('layouts.admin')

@section('title', 'Pengajuan Perubahan Data - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6';
        $in = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
        $lb = 'mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400';
        $statusAktif = fn (?string $kunci) => ($filterStatus ?: '') === $kunci;
    @endphp

    <div class="space-y-6 pb-8">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-8 bottom-3 text-[140px] leading-none text-white/5">
                <i class="fa-solid fa-file-pen"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-file-pen"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                Layanan
                            </span>
                            @unless ($bolehProses)
                                <span
                                    class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-bold text-white/90">
                                    <i class="fa-solid fa-eye mr-1"></i> Mode monitoring
                                </span>
                            @endunless
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Pengajuan Perubahan Data</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Wali hanya bisa mengajukan; Admin Jenjang yang menyetujui. Setiap keputusan tercatat di log aktivitas. Periksa nilai lama dan nilai baru sebelum memutus.
                        </p>
                    </div>
                </div>

                <a href="{{ route('admin.pengajuan.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                    <i class="fa-solid fa-rotate"></i> Reset Filter
                </a>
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

        {{-- FILTER STATUS --}}
        <section class="{{ $card }}">
            <div class="mb-3 flex items-start gap-3">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-filter"></i>
                </span>
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Filter Status</h2>
                    <p class="mt-0.5 text-[10px] text-slate-400">Klik status untuk langsung menyaring daftar.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.pengajuan.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-[11px] font-black transition {{ $statusAktif(null) ? 'bg-emerald-700 text-white shadow-sm' : 'bg-slate-50 text-slate-600 hover:bg-emerald-50 hover:text-emerald-700 dark:bg-slate-800 dark:text-slate-300' }}">
                    <i class="fa-solid fa-list"></i> Semua
                </a>
                @foreach ($status as $kunci => $label)
                    <a href="{{ route('admin.pengajuan.index', ['status' => $kunci]) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-[11px] font-black transition {{ $statusAktif((string) $kunci) ? 'bg-emerald-700 text-white shadow-sm' : 'bg-slate-50 text-slate-600 hover:bg-emerald-50 hover:text-emerald-700 dark:bg-slate-800 dark:text-slate-300' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </section>

        {{-- DAFTAR PENGAJUAN --}}
        <div class="space-y-4">
            @forelse ($pengajuan as $item)
                @php
                    $badge = match ($item->status) {
                        'disetujui' => 'border-emerald-200 bg-emerald-100 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/15 dark:text-emerald-300',
                        'ditolak' => 'border-rose-200 bg-rose-100 text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/15 dark:text-rose-300',
                        default => 'border-amber-200 bg-amber-100 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/15 dark:text-amber-300',
                    };
                @endphp
                <article class="{{ $card }}" x-data="{ tolak: false }">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-lg border px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider {{ $badge }}">
                                    {{ $item->labelStatus() }}
                                </span>
                                <span class="text-[10px] font-semibold text-slate-400">
                                    Diajukan {{ $item->created_at?->translatedFormat('d M Y H:i') }}
                                </span>
                            </div>
                            <div class="mt-3 flex items-start gap-3">
                                <span
                                    class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                    <i class="fa-solid fa-user-graduate"></i>
                                </span>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-black text-slate-900 dark:text-white">
                                        {{ $item->santri?->nama_lengkap ?? 'Santri' }}
                                        <span class="text-[11px] font-semibold text-slate-400">
                                            · {{ \App\Support\Jenjang::label($item->santri?->jenjang_pendidikan) }}
                                            {{ $item->santri?->kelas ? '· '.$item->santri->kelas : '' }}
                                        </span>
                                    </h3>
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        <i class="fa-solid fa-user mr-1 text-emerald-500"></i>
                                        Diajukan oleh {{ $item->wali?->name ?? '-' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        @if ($bolehProses && $item->status === 'menunggu')
                            <button type="button" @click="tolak = !tolak"
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-rose-50 px-3.5 py-2.5 text-[11px] font-black text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                <i class="fa-solid fa-xmark"></i> Tolak
                            </button>
                        @endif
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div
                            class="rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                            <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Bagian Data</p>
                            <p class="mt-1 text-[12px] font-black text-slate-700 dark:text-slate-200">
                                {{ $bidang[$item->bidang] ?? $item->bidang }}
                            </p>
                        </div>
                        <div
                            class="rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                            <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Nilai Lama</p>
                            <p class="mt-1 break-words text-[12px] font-semibold text-slate-500 dark:text-slate-400">
                                {{ $item->nilai_lama ?: '-' }}
                            </p>
                        </div>
                        <div
                            class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-3.5 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                            <p class="text-[10px] font-black uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                                Diajukan Menjadi
                            </p>
                            <p class="mt-1 break-words text-[12px] font-black text-emerald-800 dark:text-emerald-300">
                                {{ $item->nilai_baru }}
                            </p>
                        </div>
                    </div>

                    @if ($item->alasan)
                        <p
                            class="mt-3 rounded-2xl bg-slate-50 px-3.5 py-2.5 text-[11px] leading-relaxed text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">
                            <b>Alasan wali:</b> {{ $item->alasan }}
                        </p>
                    @endif
                    @if ($item->catatan_admin)
                        <p
                            class="mt-2 rounded-2xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-[11px] leading-relaxed text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
                            <b>Catatan admin:</b> {{ $item->catatan_admin }}
                            @if ($item->pemroses)
                                <span class="text-slate-400">· {{ $item->pemroses->name }}</span>
                            @endif
                        </p>
                    @endif

                    @if ($bolehProses && $item->status === 'menunggu')
                        <div class="mt-4 border-t border-slate-100 pt-4 dark:border-slate-800">
                            <form method="POST" action="{{ route('admin.pengajuan.setujui', $item) }}"
                                class="flex flex-col gap-2 sm:flex-row sm:items-end">
                                @csrf
                                @method('PATCH')
                                <div class="flex-1">
                                    <label class="{{ $lb }}">Catatan admin (opsional)</label>
                                    <input type="text" name="catatan_admin" maxlength="1000" class="{{ $in }}"
                                        placeholder="Mis. data sudah diverifikasi">
                                </div>
                                <button type="submit"
                                    class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                                    <i class="fa-solid fa-check"></i> Setujui &amp; Terapkan
                                </button>
                            </form>

                            <form x-show="tolak" x-transition method="POST"
                                action="{{ route('admin.pengajuan.tolak', $item) }}"
                                class="mt-2 flex flex-col gap-2 rounded-2xl border border-rose-200 bg-rose-50/60 p-3.5 dark:border-rose-500/20 dark:bg-rose-500/10 sm:flex-row sm:items-end">
                                @csrf
                                @method('PATCH')
                                <div class="flex-1">
                                    <label class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-rose-600 dark:text-rose-400">
                                        Alasan penolakan (wajib)
                                    </label>
                                    <input type="text" name="catatan_admin" required maxlength="1000"
                                        class="w-full rounded-xl border border-rose-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/20 dark:border-rose-500/30 dark:bg-slate-800 dark:text-slate-200"
                                        placeholder="Jelaskan agar wali memahami">
                                </div>
                                <button type="submit"
                                    class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-rose-700">
                                    <i class="fa-solid fa-paper-plane"></i> Kirim Penolakan
                                </button>
                            </form>
                        </div>
                    @endif
                </article>
            @empty
                <div
                    class="rounded-3xl border border-dashed border-slate-200 bg-white px-6 py-12 text-center text-xs text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                    <i class="fa-solid fa-inbox mb-2 block text-2xl text-emerald-300 dark:text-emerald-500/50"></i>
                    Belum ada pengajuan perubahan data dari wali.
                </div>
            @endforelse
        </div>

        <div>{{ $pengajuan->links() }}</div>
    </div>
@endsection
