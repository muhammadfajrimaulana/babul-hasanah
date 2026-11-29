@extends('layouts.admin')

@section('title', 'Rekap Kelas ' . $kelas->nama)

@use('App\Support\Akademik')

@section('content')
    @php
        $in = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
        $lb = 'mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400';
        $card = 'rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6';
    @endphp

    <style>
        @media print {
            aside, header, nav, .no-print {
                display: none !important;
            }

            body {
                background: #fff !important;
            }

            main {
                padding: 0 !important;
            }

            .print-area {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
            }

            .print-area .print-header {
                background: #065f46 !important;
                color: #fff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .print-area .print-header * {
                color: #fff !important;
            }
        }
    </style>

    <div class="space-y-6 pb-8">

        {{-- HEADER --}}
        <section
            class="no-print relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-6 bottom-2 text-[130px] leading-none text-white/5">
                <i class="fa-solid fa-clipboard-list"></i>
            </div>

            <div class="relative flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex items-start gap-4">
                    <a href="{{ route('admin.kelas.index') }}"
                        class="absolute -top-1 left-0 inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-100/80 transition hover:text-white sm:-top-2">
                        <i class="fa-solid fa-arrow-left"></i> Kembali ke Kelas &amp; Guru
                    </a>
                    <span
                        class="mt-5 grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur sm:mt-0">
                        <i class="fa-solid fa-clipboard-list"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                Akademik
                            </span>
                            <span
                                class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                <i class="fa-solid fa-door-open mr-1"></i> {{ $kelas->nama }}
                            </span>
                            <span
                                class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                <i class="fa-solid fa-users mr-1"></i> {{ $santris->count() }} santri
                            </span>
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Rekap Kelas {{ $kelas->nama }}</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Disiapkan Admin Jenjang untuk diperiksa <b class="text-white">Wali Kelas</b>. Wali Kelas tidak memiliki akun login; perubahan tetap diinput Admin Jenjang dan tercatat di Log Aktivitas.
                        </p>
                    </div>
                </div>

                <button type="button" onclick="window.print()"
                    class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                    <i class="fa-solid fa-print"></i> Cetak Rekap
                </button>
            </div>
        </section>

        {{-- FILTER --}}
        <form method="GET" action="{{ route('admin.kelas.rekap', $kelas) }}"
            class="no-print {{ $card }} grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] lg:items-end">
            <div>
                <label class="{{ $lb }}">Tahun Ajaran</label>
                <select name="tahun_ajaran" class="{{ $in }}">
                    @foreach ($tahunPilihan as $t)
                        <option value="{{ $t }}" @selected($tahun === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $lb }}">Semester</label>
                <select name="semester" class="{{ $in }}">
                    @foreach (Akademik::SEMESTER as $kode => $teks)
                        <option value="{{ $kode }}" @selected($semester === $kode)>{{ $teks }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800">
                <i class="fa-solid fa-filter"></i> Terapkan
            </button>
        </form>

        {{-- AREA CETAK --}}
        <section class="print-area rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
            <div
                class="print-header mb-5 flex flex-col gap-3 rounded-2xl bg-gradient-to-r from-emerald-800 to-emerald-700 px-4 py-4 text-white sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-black sm:text-base">
                        Rekap Kelas {{ $kelas->nama }} — {{ \App\Support\Jenjang::label($kelas->jenjang) }}
                    </h2>
                    <p class="mt-1 text-[11px] text-emerald-50/90">
                        Tahun Ajaran {{ $tahun }} · Semester {{ Akademik::labelSemester($semester) }}
                        · Wali Kelas: <b>{{ $kelas->waliKelas?->nama ?? 'Belum ditentukan' }}</b>
                    </p>
                </div>
                <div class="shrink-0 sm:text-right">
                    <p class="text-[10px] font-black uppercase tracking-wider text-emerald-100">Jumlah Santri</p>
                    <p class="text-xl font-black">{{ $santris->count() }}</p>
                </div>
            </div>

            @if ($santris->isEmpty())
                <div
                    class="rounded-2xl border border-dashed border-slate-200 px-4 py-10 text-center text-xs text-slate-400 dark:border-slate-700">
                    Belum ada santri pada kelas ini.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-[11px]" style="min-width: {{ 380 + ($mapel->count() * 78) }}px;">
                        <thead class="bg-slate-50 dark:bg-slate-800/60">
                            <tr>
                                <th class="px-2 py-2.5 font-black uppercase tracking-wider text-slate-400">No</th>
                                <th class="px-2 py-2.5 font-black uppercase tracking-wider text-slate-400">NIS</th>
                                <th class="px-2 py-2.5 font-black uppercase tracking-wider text-slate-400">Nama Santri</th>
                                @foreach ($mapel as $m)
                                    <th class="px-2 py-2.5 text-center font-black uppercase tracking-wider text-slate-400"
                                        title="{{ $m->nama }}{{ $m->guru ? ' · '.$m->guru->nama : '' }}">
                                        {{ $m->kode ?: $m->nama }}
                                    </th>
                                @endforeach
                                <th class="px-2 py-2.5 text-center font-black uppercase tracking-wider text-slate-400">Hafalan</th>
                                <th class="px-2 py-2.5 text-center font-black uppercase tracking-wider text-slate-400">Pelanggaran</th>
                                <th class="px-2 py-2.5 text-center font-black uppercase tracking-wider text-slate-400">Hadir</th>
                                <th class="px-2 py-2.5 font-black uppercase tracking-wider text-slate-400">Catatan Wali Kelas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($santris as $santri)
                                <tr class="transition hover:bg-emerald-50/50 dark:hover:bg-slate-800/40">
                                    <td class="px-2 py-2.5 text-slate-400">{{ $loop->iteration }}</td>
                                    <td class="px-2 py-2.5 font-mono text-slate-500">{{ $santri->nomor_induk ?: '-' }}</td>
                                    <td class="px-2 py-2.5 font-bold text-slate-800 dark:text-slate-100">{{ $santri->nama_lengkap }}</td>
                                    @foreach ($mapel as $m)
                                        <td class="px-2 py-2.5 text-center font-semibold text-slate-700 dark:text-slate-200">
                                            {{ Akademik::formatNilai($nilai->get($santri->id.'|'.$m->id)) }}
                                        </td>
                                    @endforeach
                                    <td class="px-2 py-2.5 text-center text-slate-600 dark:text-slate-300">
                                        {{ (int) ($hafalan[$santri->id] ?? 0) }}
                                    </td>
                                    <td class="px-2 py-2.5 text-center text-slate-600 dark:text-slate-300">
                                        {{ (int) ($pelanggaran[$santri->id]->jumlah ?? 0) }}
                                        @if ((int) ($pelanggaran[$santri->id]->poin ?? 0) > 0)
                                            <span class="text-rose-600 dark:text-rose-400">({{ (int) $pelanggaran[$santri->id]->poin }} poin)</span>
                                        @endif
                                    </td>
                                    <td class="px-2 py-2.5 text-center text-slate-600 dark:text-slate-300">
                                        {{ (int) ($presensi[$santri->id] ?? 0) }}
                                    </td>
                                    <td class="px-2 py-2.5 text-slate-300">........................................</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3 text-[10px] text-slate-500 dark:text-slate-400 sm:grid-cols-2">
                    <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/50">
                        <b>Keterangan kolom nilai:</b> rata-rata nilai terbit per mata pelajaran pada periode ini.
                    </div>
                    <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/50">
                        <b>Alur:</b> Wali Kelas memeriksa rekap → menyerahkan catatan ke Admin Jenjang → Admin menginput ke sistem.
                    </div>
                </div>
            @endif
        </section>

        <div class="no-print flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-400">
            <p>Dicetak dari sistem Pondok Pesantren Babul Hasanah.</p>
            <p>{{ now()->translatedFormat('d F Y H:i') }} WIB</p>
        </div>
    </div>
@endsection
