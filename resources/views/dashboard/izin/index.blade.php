@extends('layouts.admin')

@section('title', 'Izin Pulang - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6';
        $statusAktif = fn (?string $kunci) => ($filterStatus ?: '') === $kunci;
    @endphp

    <div class="space-y-6 pb-8">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-10 bottom-4 text-[150px] leading-none text-white/5">
                <i class="fa-solid fa-plane-departure"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-plane-departure"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                Layanan
                            </span>
                            <span
                                class="rounded-full border border-amber-300/20 bg-amber-300/10 px-3 py-1 text-[10px] font-black text-amber-100">
                                <i class="fa-solid fa-hourglass-half mr-1"></i> Menunggu: {{ $antrean }}
                            </span>
                            @unless ($bolehVerifikasi)
                                <span
                                    class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-bold text-white/90">
                                    <i class="fa-solid fa-eye mr-1"></i> Mode monitoring
                                </span>
                            @endunless
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Verifikasi Izin Pulang</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Setujui untuk menerbitkan kode izin, atau tolak dengan alasan yang terlihat wali.
                            Setelah santri kembali, tandai <b class="text-white">Sudah Kembali</b> untuk menutup pengajuan.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.izin.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                        <i class="fa-solid fa-rotate"></i> Reset Filter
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
                <a href="{{ route('admin.izin.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-[11px] font-black transition {{ $statusAktif(null) ? 'bg-emerald-700 text-white shadow-sm' : 'bg-slate-50 text-slate-600 hover:bg-emerald-50 hover:text-emerald-700 dark:bg-slate-800 dark:text-slate-300' }}">
                    <i class="fa-solid fa-list"></i> Semua
                </a>
                @foreach ($status as $kunci => $label)
                    <a href="{{ route('admin.izin.index', ['status' => $kunci]) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-[11px] font-black transition {{ $statusAktif((string) $kunci) ? 'bg-emerald-700 text-white shadow-sm' : 'bg-slate-50 text-slate-600 hover:bg-emerald-50 hover:text-emerald-700 dark:bg-slate-800 dark:text-slate-300' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </section>

        {{-- DAFTAR PENGAJUAN --}}
        <div class="space-y-4">
            @forelse ($izin as $item)
                @php
                    $statusKunci = $item->status;
                @endphp
                <article class="{{ $card }}" x-data="{ tolak: false }">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-lg border px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider {{ $item->kelasStatus() }}">
                                    {{ $item->labelStatus() }}
                                </span>
                                <span class="text-[10px] font-semibold text-slate-400">
                                    Diajukan {{ $item->created_at?->translatedFormat('d M Y H:i') }}
                                </span>
                                @if ($item->kode_izin)
                                    <span
                                        class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 font-mono text-[10px] font-black text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                        {{ $item->kode_izin }}
                                    </span>
                                @endif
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
                                            · {{ \App\Support\Jenjang::label($item->santri?->jenjang_pendidikan) }} {{ $item->santri?->kelas ? '· '.$item->santri->kelas : '' }}
                                        </span>
                                    </h3>
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        <i class="fa-solid fa-user mr-1 text-emerald-500"></i> Wali: {{ $item->wali?->name ?? '-' }}
                                        &nbsp;·&nbsp;
                                        <i class="fa-solid fa-phone mr-1 text-emerald-500"></i> Penjemput: {{ $item->penjemput }}
                                    </p>
                                </div>
                            </div>

                            <p
                                class="mt-3 rounded-2xl bg-slate-50 px-3.5 py-2.5 text-[11px] leading-relaxed text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">
                                <b>Alasan:</b> {{ $item->alasan }}
                            </p>

                            <div
                                class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                <span><i class="fa-solid fa-plane-departure mr-1 text-emerald-500"></i> Pulang: {{ $item->tanggal_pulang?->translatedFormat('d M Y') ?? '-' }}</span>
                                <span><i class="fa-solid fa-plane-arrival mr-1 text-sky-500"></i> Kembali: {{ $item->tanggal_kembali?->translatedFormat('d M Y') ?? '-' }}</span>
                                @if ($item->kembali_pada)
                                    <span><i class="fa-solid fa-check mr-1 text-emerald-500"></i> Kembali tercatat: {{ $item->kembali_pada->translatedFormat('d M Y H:i') }}</span>
                                @endif
                            </div>

                            @if ($item->alasan_penolakan)
                                <p
                                    class="mt-3 rounded-2xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-[11px] leading-relaxed text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                                    <b>Alasan penolakan:</b> {{ $item->alasan_penolakan }}
                                </p>
                            @endif
                            @if ($item->penyetuju)
                                <p class="mt-2 text-[10px] text-slate-400">
                                    Diproses oleh {{ $item->penyetuju->name }}{{ $item->disetujui_pada ? ' · '.$item->disetujui_pada->translatedFormat('d M Y H:i') : '' }}
                                </p>
                            @endif
                        </div>

                        @if ($bolehVerifikasi)
                            <div class="flex shrink-0 flex-wrap items-center gap-2 sm:w-40 sm:flex-col sm:items-stretch">
                                @if ($statusKunci === \App\Models\Izin::MENUNGGU)
                                    <form method="POST" action="{{ route('admin.izin.setujui', $item) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3.5 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                                            <i class="fa-solid fa-check"></i> Setujui
                                        </button>
                                    </form>
                                    <button type="button" @click="tolak = !tolak"
                                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-rose-50 px-3.5 py-2.5 text-[11px] font-black text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                        <i class="fa-solid fa-xmark"></i> Tolak
                                    </button>
                                @elseif (in_array($statusKunci, [\App\Models\Izin::DISETUJUI, \App\Models\Izin::TERLAMBAT], true))
                                    <form method="POST" action="{{ route('admin.izin.kembali', $item) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-sky-700">
                                            <i class="fa-solid fa-arrow-rotate-left"></i> Sudah Kembali
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if ($bolehVerifikasi && $statusKunci === \App\Models\Izin::MENUNGGU)
                        <form x-show="tolak" x-transition method="POST" action="{{ route('admin.izin.tolak', $item) }}"
                            class="mt-4 space-y-2 rounded-2xl border border-rose-200 bg-rose-50/60 p-4 dark:border-rose-500/20 dark:bg-rose-500/10">
                            @csrf
                            @method('PATCH')
                            <label class="block text-[11px] font-black text-rose-700 dark:text-rose-300">
                                Alasan Penolakan <span class="text-rose-500">*</span> <span class="font-normal">(terlihat oleh wali)</span>
                            </label>
                            <textarea name="alasan_penolakan" rows="2" required maxlength="1000"
                                class="w-full rounded-xl border border-rose-200 bg-white px-4 py-2.5 text-xs text-slate-700 placeholder:text-slate-400 focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/20 dark:border-rose-500/30 dark:bg-slate-900 dark:text-slate-200"
                                placeholder="Contoh: Jadwal pulang tidak sesuai ketentuan asrama."></textarea>
                            <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2.5 text-[11px] font-black text-white transition hover:bg-rose-700">
                                <i class="fa-solid fa-paper-plane"></i> Kirim Penolakan
                            </button>
                        </form>
                    @endif
                </article>
            @empty
                <div
                    class="rounded-3xl border border-dashed border-slate-200 bg-white px-6 py-12 text-center text-xs text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                    <i class="fa-solid fa-calendar-check mb-2 block text-2xl text-emerald-300 dark:text-emerald-500/50"></i>
                    Belum ada pengajuan izin pulang pada filter ini.
                </div>
            @endforelse
        </div>

        <div>{{ $izin->links() }}</div>
    </div>
@endsection
