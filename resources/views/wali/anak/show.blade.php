@extends('layouts.wali')

@use('App\Support\Akademik')
@use('App\Support\Jenjang')
@use('App\Support\Wali')

@section('title', $anak->nama_lengkap . ' - Portal Wali Santri')

@section('header')
    @include('wali.partials.header', [
        'judul' => 'Detail Anak',
        'subjudul' => $anak->nama_lengkap,
        'kembali' => route('wali.anak.index'),
    ])
@endsection

@section('content')
    @php
        $inisial = Wali::inisial($anak->nama_lengkap);
        $waliKelas = Wali::namaWaliKelas($anak);
        $statusBadge = match ($anak->status_kelulusan) {
            'lulus' => 'bg-emerald-50 text-emerald-700',
            'keluar' => 'bg-rose-50 text-rose-600',
            'arsip' => 'bg-slate-100 text-slate-500',
            default => 'bg-emerald-50 text-emerald-700',
        };
        $rata = $ringkasan['rata'] ?? null;
    @endphp

    <div class="space-y-4 px-4 pt-4">
        @include('wali.partials.galat')

        {{-- IDENTITAS ANAK --}}
        <section class="rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm">
            <div class="flex items-center gap-3.5">
                <div
                    class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full border-[2.5px] border-emerald-500 bg-emerald-50 text-lg font-extrabold text-emerald-800">
                    {{ $inisial }}
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-bold leading-snug text-slate-800">{{ $anak->nama_lengkap }}</h2>
                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                        <span
                            class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                            {{ Wali::labelJenjangKelas($anak) }}
                        </span>
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusBadge }}">
                            {{ $anak->labelStatus() }}
                        </span>
                    </div>
                </div>
            </div>

            <dl class="mt-4 divide-y divide-slate-100 text-sm">
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <dt class="text-slate-400">NIS</dt>
                    <dd class="text-right font-medium text-slate-700">{{ $anak->nomor_induk ?: '-' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <dt class="text-slate-400">Jenjang</dt>
                    <dd class="text-right font-medium text-slate-700">{{ Jenjang::label($anak->jenjang_pendidikan) ?: '-' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <dt class="text-slate-400">Kelas</dt>
                    <dd class="text-right font-medium text-slate-700">{{ $anak->kelas ?: '-' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <dt class="text-slate-400">Wali Kelas</dt>
                    <dd class="text-right font-medium text-slate-700">{{ $waliKelas ?? 'Belum diatur' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <dt class="text-slate-400">Tahun Ajaran</dt>
                    <dd class="text-right font-medium text-slate-700">{{ $tahun }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <dt class="text-slate-400">Status</dt>
                    <dd class="text-right font-medium text-slate-700">{{ $anak->labelStatus() }}</dd>
                </div>
            </dl>
        </section>

        {{-- RATA-RATA NILAI --}}
        <section
            class="rounded-3xl border border-emerald-900/5 bg-gradient-to-br from-[#0f5c43] to-[#17775a] p-4 text-white shadow-[0_10px_25px_rgba(15,92,67,0.18)]">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-emerald-50/90">Rata-rata Nilai</h2>
                    <p class="mt-0.5 text-xs text-emerald-50/65">
                        Semester {{ Akademik::labelSemester($semester) }} • Tahun Ajaran {{ $tahun }}
                    </p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/15">
                    <i class="fa-solid fa-chart-column"></i>
                </span>
            </div>

            <div class="mt-4 flex items-end justify-between gap-3">
                @if ($rata !== null)
                    <p class="text-4xl font-extrabold leading-none tracking-tight">
                        {{ $ringkasan['label'] ?? Akademik::formatNilai($rata) }}
                    </p>
                    <span class="inline-flex items-center rounded-full bg-white/20 px-3 py-1 text-xs font-bold">
                        Predikat {{ $ringkasan['predikat'] ?? Akademik::predikat($rata) }}
                    </span>
                @else
                    <p class="text-sm text-emerald-50/85">Belum ada nilai terbit pada semester berjalan.</p>
                @endif
            </div>
        </section>

        {{-- RINGKASAN PER MAPEL --}}
        <section class="rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-bold text-emerald-900">Ringkasan Nilai per Mapel</h2>
                <a href="{{ route('wali.nilai.index', ['anak' => $anak->id]) }}"
                    class="text-xs font-semibold text-emerald-700">Lihat Semua <i
                        class="fa-solid fa-chevron-right text-[8px]"></i></a>
            </div>

            @if ($mapel->isEmpty())
                <p class="mt-4 rounded-2xl bg-slate-50 px-4 py-5 text-center text-sm text-slate-400">
                    Belum ada nilai terbit pada semester ini.
                </p>
            @else
                <div class="mt-3 divide-y divide-slate-100">
                    @foreach ($mapel as $item)
                        <div class="flex items-center gap-3 py-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                                <i class="fa-solid fa-book-open text-xs"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-700">{{ $item['mapel'] }}</p>
                                <p class="text-xs text-slate-400">
                                    {{ $item['rata'] >= (float) ($item['kkm'] ?? 70) ? 'Tuntas' : 'Belum tuntas' }}
                                    • KKM {{ Akademik::formatNilai($item['kkm'] ?? 70) }}
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <span class="text-base font-extrabold text-slate-800">{{ $item['label'] }}</span>
                                <span
                                    class="inline-flex min-w-6 items-center justify-center rounded-md bg-emerald-50 px-1.5 py-0.5 text-xs font-bold text-emerald-700">
                                    {{ $item['predikat'] }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- PINTASAN --}}
        <section class="grid grid-cols-2 gap-3">
            <a href="{{ route('wali.transkrip.index', ['anak' => $anak->id]) }}"
                class="flex min-h-[96px] flex-col justify-between rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm transition active:scale-[0.98]">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                    <i class="fa-solid fa-file-pdf"></i>
                </span>
                <div>
                    <p class="text-sm font-bold text-slate-700">Transkrip Nilai</p>
                    <p class="text-xs text-slate-400">Dokumen PDF terbit</p>
                </div>
            </a>
            <a href="{{ route('wali.jadwal.index', ['anak' => $anak->id]) }}"
                class="flex min-h-[96px] flex-col justify-between rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm transition active:scale-[0.98]">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-rose-50 text-rose-500">
                    <i class="fa-solid fa-calendar-days"></i>
                </span>
                <div>
                    <p class="text-sm font-bold text-slate-700">Jadwal Kelas</p>
                    <p class="text-xs text-slate-400">Jadwal tahun ajaran aktif</p>
                </div>
            </a>
        </section>
    </div>
@endsection
