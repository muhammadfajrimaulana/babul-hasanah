@extends('layouts.portal')

@section('title', 'Nilai Santri - Portal Wali')

@use('App\Support\Akademik')
@use('App\Support\Jenjang')
@use('App\Support\TugasHarian')

@section('content')
    @php
        $labelAnak = $anak ? $anak->nama_lengkap . ' — ' . ($anak->kelas ?? 'Kelas belum diatur') : null;
        $queryCetak = $anak ? [
            'anak' => $anak->id,
            'tahun_ajaran' => $filter['tahun'] ?? null,
            'semester' => $filter['semester'] ?? null,
        ] : [];
    @endphp

    <div class="space-y-6">

        {{-- HEADER --}}
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-lg sm:p-8">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-4">
                    <span class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20 sm:flex">
                        <i class="fa-solid fa-book-open-reader"></i>
                    </span>
                    <div class="space-y-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-300/25 bg-emerald-400/15 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200">
                            <i class="fa-solid fa-graduation-cap"></i> Rapor / Nilai Santri
                        </span>
                        <h2 class="text-xl font-black tracking-tight sm:text-3xl">Nilai Akademik Ananda</h2>
                        <p class="max-w-2xl text-[11px] leading-relaxed text-emerald-100/80 sm:text-sm">
                            Lihat nilai yang sudah diterbitkan pengajar, lengkap dengan rata-rata, predikat, dan catatan per mata pelajaran.
                        </p>
                    </div>
                </div>
                <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto sm:shrink-0">
                    <a href="{{ route('portal.prestasi') }}"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-amber-300/30 bg-amber-400/20 px-4 py-2.5 text-xs font-bold text-amber-100 transition hover:bg-amber-400/30 sm:flex-none">
                        <i class="fa-solid fa-trophy"></i> Prestasi
                    </a>
                    <a href="{{ route('portal.dashboard') }}"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/20 sm:flex-none">
                        <i class="fa-solid fa-house"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>

        @if (! $siap)
            <div class="bg-white p-6 sm:p-8 rounded-3xl border border-amber-200 shadow-sm text-center space-y-2">
                <i class="fa-solid fa-hourglass-half text-2xl text-amber-500"></i>
                <h3 class="text-sm font-black text-slate-900">Modul nilai belum tersedia</h3>
                <p class="text-xs text-slate-500">Pengelola pesantren belum mengaktifkan modul nilai. Silakan coba lagi nanti.</p>
            </div>
        @elseif ($anakList->isEmpty())
            <div class="bg-amber-50 border border-amber-200 p-6 sm:p-8 rounded-3xl text-center space-y-3">
                <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center mx-auto text-lg">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <h3 class="text-lg font-bold text-amber-900">Belum Ada Data Anak Terhubung</h3>
                <p class="text-xs sm:text-sm text-amber-700 max-w-md mx-auto leading-relaxed">
                    Akun Anda belum dikaitkan dengan data santri manapun. Silakan informasikan Nomor Induk atau Nama Santri Anda ke pihak Admin Pesantren.
                </p>
            </div>
        @else
            {{-- PEMILIH ANAK & PERIODE --}}
            <form method="GET" action="{{ route('portal.nilai') }}"
                class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-bold text-slate-600">Pilih Anak</label>
                        <select name="anak"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                            @foreach ($anakList as $pilihan)
                                <option value="{{ $pilihan->id }}" @selected($anak?->id === $pilihan->id)>
                                    {{ $pilihan->nama_lengkap }} — {{ $pilihan->kelas ?? 'Kelas belum diatur' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-bold text-slate-600">Tahun Ajaran</label>
                        <select name="tahun_ajaran"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                            @php
                                $tahunOpsi = $opsi->pluck('tahun_ajaran')->unique()->values();
                                if ($tahunOpsi->isEmpty()) {
                                    $tahunOpsi = collect(Akademik::tahunAjaranPilihan());
                                }
                            @endphp
                            @foreach ($tahunOpsi as $tahun)
                                <option value="{{ $tahun }}" @selected(($filter['tahun'] ?? null) === $tahun)>{{ $tahun }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-bold text-slate-600">Semester</label>
                        <select name="semester"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                            @foreach (Akademik::SEMESTER as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(($filter['semester'] ?? null) === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-[10px] text-slate-400">Hanya nilai berstatus terbit yang ditampilkan di portal.</p>
                    <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                        <button type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-800 sm:w-auto">
                            <i class="fa-solid fa-filter"></i> Tampilkan Nilai
                        </button>
                        @if ($anak)
                            <a href="{{ route('portal.nilai.cetak', array_filter($queryCetak)) }}" target="_blank"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 sm:w-auto"
                                title="Cetak rincian nilai yang sudah terbit">
                                <i class="fa-solid fa-print"></i> Cetak Rincian
                            </a>
                            @if ($data && $data['mapel']->isNotEmpty())
                                <a href="{{ route('portal.nilai.unduh', array_filter($queryCetak)) }}"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100 sm:w-auto"
                                    title="Unduh rincian nilai yang sudah terbit (CSV)">
                                    <i class="fa-solid fa-download"></i> Unduh Nilai
                                </a>
                            @endif
                        @endif
                    </div>
                </div>
            </form>

            @if (! $anak)
                <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-sm text-center">
                    <p class="text-xs font-bold text-slate-500">Pilih anak terlebih dahulu.</p>
                </div>
            @else
                {{-- IDENTITAS ANAK --}}
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Santri</p>
                        <h3 class="text-lg font-black text-slate-900">{{ $anak->nama_lengkap }}</h3>
                        <p class="text-[11px] text-slate-500 font-mono">NIS: {{ $anak->nomor_induk }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2 text-[11px] font-bold text-emerald-700">
                            <i class="fa-solid fa-building-columns"></i> {{ $anak->jenjang_pendidikan }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-[11px] font-bold text-slate-600">
                            <i class="fa-solid fa-users"></i> Kelas {{ $anak->kelas ?? '—' }}
                        </span>
                    </div>
                </div>

                {{-- NOTIFIKASI NILAI / RAPOR BARU --}}
                @php
                    $adaDokumenBaru = $dokumen->contains(
                        fn ($d) => $d->created_at && $d->created_at->gte(now()->subDays(14))
                    );
                @endphp
                @if (($data && $data['baru']) || $adaDokumenBaru)
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 flex items-start gap-2.5">
                        <i class="fa-solid fa-bell mt-0.5"></i>
                        <span>
                            Nilai atau transkrip baru telah diterbitkan untuk ananda {{ $anak->nama_lengkap }}.
                            Silakan periksa rincian di bawah atau buka transkrip PDF.
                        </span>
                    </div>
                @endif

                @if (! $data || $data['mapel']->isEmpty())
                    @if ($dokumen->isEmpty())
                        <div class="bg-white p-6 sm:p-10 rounded-3xl border border-slate-200 shadow-sm text-center space-y-2">
                            <i class="fa-solid fa-folder-open text-3xl text-slate-300"></i>
                            <h3 class="text-sm font-black text-slate-900">Belum ada nilai terbit</h3>
                            <p class="text-xs text-slate-500 max-w-md mx-auto">
                                Admin jenjang belum menerbitkan nilai untuk tahun ajaran dan semester ini.
                                Nilai yang masih berupa draft tidak ditampilkan. Silakan pilih periode lain atau cek kembali nanti.
                            </p>
                        </div>
                    @else
                        <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3.5 text-xs text-slate-500">
                            <i class="fa-solid fa-circle-info mr-1 text-slate-400"></i>
                            Rincian nilai angka belum diterbitkan untuk periode ini. Transkrip PDF di bawah tetap
                            dapat dibuka dan diunduh.
                        </div>
                    @endif
                @else
                    {{-- KARTU RINGKASAN --}}
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                        @php
                            $kartu = [
                                ['label' => 'Rata-rata', 'nilai' => Akademik::formatNilai($data['rata']), 'ikon' => 'fa-chart-simple', 'warna' => 'text-emerald-700'],
                                ['label' => 'Predikat', 'nilai' => $data['predikat'], 'ikon' => 'fa-award', 'warna' => 'text-violet-700'],
                                ['label' => 'Mata Pelajaran', 'nilai' => $data['jumlah'], 'ikon' => 'fa-book', 'warna' => 'text-sky-700'],
                                ['label' => 'Tuntas KKM', 'nilai' => $data['tuntas'] . '/' . $data['jumlah'], 'ikon' => 'fa-circle-check', 'warna' => 'text-amber-700'],
                            ];
                        @endphp
                        @foreach ($kartu as $k)
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $k['label'] }}</span>
                                    <i class="fa-solid {{ $k['ikon'] }} text-xs text-slate-300"></i>
                                </div>
                                <p class="mt-2 text-xl font-black {{ $k['warna'] }}">{{ $k['nilai'] }}</p>
                            </div>
                        @endforeach
                    </div>

                    {{-- CATATAN WALI KELAS --}}
                    @if ($data['catatan'])
                        <div class="rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3.5 flex items-start gap-2.5">
                            <i class="fa-solid fa-comment-dots text-sky-600 mt-0.5"></i>
                            <div>
                                <p class="text-[10px] font-black uppercase tracking-wider text-sky-700">Catatan Pengajar</p>
                                <p class="text-xs text-sky-900 mt-0.5">{{ $data['catatan'] }}</p>
                            </div>
                        </div>
                    @endif

                    {{-- TABEL NILAI --}}
                    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-black text-slate-900">Rincian Nilai per Mata Pelajaran</h3>
                                <p class="text-[11px] text-slate-500">
                                    {{ $filter['tahun'] }} · Semester {{ Akademik::labelSemester($filter['semester']) }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('portal.nilai.cetak', array_filter($queryCetak)) }}" target="_blank"
                                    class="inline-flex items-center gap-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white px-3.5 py-2 text-[11px] font-bold transition">
                                    <i class="fa-solid fa-print"></i> Cetak Rincian Nilai
                                </a>
                                <a href="{{ route('portal.nilai.unduh', array_filter($queryCetak)) }}"
                                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white px-3.5 py-2 text-[11px] font-bold transition">
                                    <i class="fa-solid fa-download"></i> Unduh Nilai (CSV)
                                </a>
                            </div>
                        </div>

                        {{-- TAMPILAN MOBILE --}}
                        <div class="divide-y divide-slate-100 md:hidden">
                            @foreach ($data['mapel'] as $row)
                                <div class="space-y-3 p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-slate-800">{{ $row['mapel']?->nama ?? 'Mata pelajaran terhapus' }}</p>
                                            <p class="mt-0.5 text-[10px] text-slate-400">
                                                KKM {{ $row['mapel']?->kkm ?? 70 }}
                                                @if ($row['mapel']?->guru)
                                                    · Guru: {{ $row['mapel']->guru->nama }}
                                                @endif
                                            </p>
                                        </div>
                                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-[11px] font-black text-emerald-700">
                                            {{ $row['predikat'] }}
                                        </span>
                                    </div>
                                    <div class="grid grid-cols-4 gap-1.5 text-center">
                                        <div class="rounded-lg bg-slate-50 px-1 py-1.5">
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Tugas</p>
                                            <p class="mt-0.5 text-xs font-bold text-slate-700">{{ Akademik::formatNilai($row['tugas']) }}</p>
                                        </div>
                                        <div class="rounded-lg bg-slate-50 px-1 py-1.5">
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">UTS</p>
                                            <p class="mt-0.5 text-xs font-bold text-slate-700">{{ Akademik::formatNilai($row['uts']) }}</p>
                                        </div>
                                        <div class="rounded-lg bg-slate-50 px-1 py-1.5">
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">UAS</p>
                                            <p class="mt-0.5 text-xs font-bold text-slate-700">{{ Akademik::formatNilai($row['uas']) }}</p>
                                        </div>
                                        <div class="rounded-lg bg-slate-50 px-1 py-1.5">
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Hafalan</p>
                                            <p class="mt-0.5 text-xs font-bold text-slate-700">{{ Akademik::formatNilai($row['hafalan']) }}</p>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-emerald-50/60 px-3 py-2">
                                        <p class="text-[10px] font-bold text-emerald-800">
                                            Nilai Akhir <span class="ml-1 text-sm font-black text-emerald-700">{{ Akademik::formatNilai($row['akhir']) }}</span>
                                        </p>
                                        @if ($row['tuntas'])
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700">
                                                <i class="fa-solid fa-check"></i> Tuntas
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-black text-amber-700">
                                                <i class="fa-solid fa-arrow-trend-down"></i> Belum
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="hidden overflow-x-auto md:block">
                            <table class="w-full min-w-[760px] text-left">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Mata Pelajaran</th>
                                        <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-center">Tugas</th>
                                        <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-center">UTS</th>
                                        <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-center">UAS</th>
                                        <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-center">Hafalan</th>
                                        <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-center">Nilai Akhir</th>
                                        <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-center">Huruf</th>
                                        <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400 text-center">Ket.</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($data['mapel'] as $row)
                                        <tr class="hover:bg-slate-50/70">
                                            <td class="px-4 py-3">
                                                <p class="text-xs font-bold text-slate-800">{{ $row['mapel']?->nama ?? 'Mata pelajaran terhapus' }}</p>
                                                <p class="text-[10px] text-slate-400">
                                                    KKM {{ $row['mapel']?->kkm ?? 70 }}
                                                    @if ($row['mapel']?->guru)
                                                        · Guru: {{ $row['mapel']->guru->nama }}
                                                    @endif
                                                </p>
                                            </td>
                                            <td class="px-4 py-3 text-center text-xs font-semibold text-slate-700">{{ Akademik::formatNilai($row['tugas']) }}</td>
                                            <td class="px-4 py-3 text-center text-xs font-semibold text-slate-700">{{ Akademik::formatNilai($row['uts']) }}</td>
                                            <td class="px-4 py-3 text-center text-xs font-semibold text-slate-700">{{ Akademik::formatNilai($row['uas']) }}</td>
                                            <td class="px-4 py-3 text-center text-xs font-semibold text-slate-700">{{ Akademik::formatNilai($row['hafalan']) }}</td>
                                            <td class="px-4 py-3 text-center text-xs font-black text-slate-900">{{ Akademik::formatNilai($row['akhir']) }}</td>
                                            <td class="px-4 py-3 text-center">
                                                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 text-[11px] font-black text-emerald-700">
                                                    {{ $row['predikat'] }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                @if ($row['tuntas'])
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700">
                                                        <i class="fa-solid fa-check"></i> Tuntas
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-black text-amber-700">
                                                        <i class="fa-solid fa-arrow-trend-down"></i> Belum
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if ($data['terakhir'])
                        <p class="text-[10px] text-slate-400 text-center">
                            Terakhir diperbarui {{ $data['terakhir']->translatedFormat('d F Y H:i') }} WIB
                        </p>
                    @endif
                @endif

                {{-- RINCIAN NILAI TUGAS MINGGUAN --}}
                @if ($tugasMingguan->isNotEmpty())
                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="mb-4 flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-sm font-black text-slate-900">
                                    <i class="fa-solid fa-list-check mr-1.5 text-emerald-600"></i> Rincian Nilai Tugas Mingguan
                                </h3>
                                <p class="mt-0.5 text-[10px] text-slate-400">Daftar nilai setiap tugas per mata pelajaran beserta rata-rata tugas yang sudah diterbitkan.</p>
                            </div>
                            <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-black text-emerald-700">
                                <i class="fa-solid fa-book-open text-[9px]"></i> {{ $tugasMingguan->count() }} mata pelajaran
                            </span>
                        </div>

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                            @foreach ($tugasMingguan as $grup)
                                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-4 py-3">
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-black text-slate-800">{{ $grup['nama_mapel'] }}</p>
                                            <p class="mt-0.5 text-[10px] text-slate-400">{{ $grup['items']->count() }} tugas mingguan</p>
                                        </div>
                                        <div class="shrink-0 text-right">
                                            <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Rata-rata</p>
                                            <div class="mt-0.5 flex items-center justify-end gap-1.5">
                                                <span class="text-sm font-black text-emerald-700">{{ $grup['rata_label'] }}</span>
                                                @if ($grup['predikat'] && $grup['predikat'] !== '-')
                                                    <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-md bg-emerald-100 px-1.5 text-[10px] font-black text-emerald-700">{{ $grup['predikat'] }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <div class="divide-y divide-slate-100">
                                        @foreach ($grup['items'] as $item)
                                            @php
                                                $warna = strtolower((string) ($item['keterangan']['warna'] ?? 'slate'));
                                                $kelasWarna = match (true) {
                                                    str_contains($warna, 'emerald'), str_contains($warna, 'green'), str_contains($warna, 'hijau') => 'bg-emerald-100 text-emerald-700',
                                                    str_contains($warna, 'lime'), str_contains($warna, 'muda') => 'bg-lime-100 text-lime-700',
                                                    str_contains($warna, 'amber'), str_contains($warna, 'yellow'), str_contains($warna, 'kuning') => 'bg-amber-100 text-amber-700',
                                                    str_contains($warna, 'rose'), str_contains($warna, 'red'), str_contains($warna, 'merah') => 'bg-rose-100 text-rose-700',
                                                    default => 'bg-slate-100 text-slate-600',
                                                };
                                            @endphp
                                            <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                                                <div class="min-w-0">
                                                    <p class="truncate text-xs font-bold text-slate-700">{{ $item['nama'] }}</p>
                                                    <p class="mt-0.5 text-[10px] text-slate-400">
                                                        @if ($item['published_at'])
                                                            Terbit {{ $item['published_at']->translatedFormat('d M Y') }}
                                                        @else
                                                            Nilai tugas terbit
                                                        @endif
                                                    </p>
                                                </div>
                                                <div class="flex shrink-0 items-center gap-2">
                                                    <span class="min-w-10 text-right text-sm font-black text-slate-900">{{ $item['nilai_label'] }}</span>
                                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[9px] font-black {{ $kelasWarna }}">{{ $item['keterangan']['label'] }}</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- TRANSKRIP NILAI PDF PERIODE INI --}}
                @if ($dokumen->isNotEmpty())
                    @foreach ($dokumen as $dok)
                        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
                            <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[10px] font-black uppercase tracking-wider text-emerald-600">
                                        <i class="fa-solid fa-file-pdf mr-1"></i> Transkrip Nilai (PDF) · Periode Ini
                                    </p>
                                    <h3 class="text-sm font-black text-slate-900 truncate">{{ $dok->judul }}</h3>
                                    <p class="text-[11px] text-slate-500">
                                        {{ $dok->tahun_ajaran }} · Semester {{ Akademik::labelSemester($dok->semester) }}
                                        · {{ $dok->ukuranManusia() }}
                                    </p>
                                    <p class="text-[10px] text-slate-400">Dokumen resmi yang diunggah admin jenjang.</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <a href="{{ route('portal.nilai.dokumen', $dok) }}" target="_blank" rel="noopener"
                                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3.5 py-2 text-[11px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700">
                                        <i class="fa-solid fa-up-right-from-square"></i> Buka
                                    </a>
                                    <a href="{{ route('portal.nilai.dokumen.unduh', $dok) }}"
                                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 px-3.5 py-2 text-[11px] font-bold text-white transition">
                                        <i class="fa-solid fa-download"></i> Unduh PDF
                                    </a>
                                </div>
                            </div>

                            <div class="p-4 sm:p-5 space-y-2">
                                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">
                                    <iframe src="{{ route('portal.nilai.dokumen', $dok) }}#toolbar=1&navpanes=0&view=FitH"
                                        title="Transkrip PDF {{ $dok->judul }}"
                                        class="h-[360px] w-full sm:h-[600px]"></iframe>
                                </div>
                                <p class="text-[10px] text-slate-400">
                                    <i class="fa-solid fa-circle-info mr-1"></i>
                                    Jika pratinjau tidak muncul di perangkat Anda, gunakan tombol
                                    <b>Buka</b> atau <b>Unduh PDF</b>.
                                    Diunggah {{ $dok->created_at?->translatedFormat('d F Y H:i') }} WIB
                                    @if ($dok->pengunggah) · oleh {{ $dok->pengunggah->name }} @endif
                                </p>
                            </div>
                        </div>
                    @endforeach
                @endif


                {{-- ARSIP TRANSKRIP NILAI --}}
                @if ($transkripSemua->isNotEmpty())
                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="mb-4 flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                            <div>
                                <h3 class="text-sm font-black text-slate-900">
                                    <i class="fa-solid fa-file-lines mr-1.5 text-emerald-600"></i> Arsip Transkrip Nilai
                                </h3>
                                <p class="mt-0.5 text-[10px] text-slate-400">Transkrip PDF periode lain yang diunggah admin jenjang.</p>
                            </div>
                            <span class="rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-black text-emerald-700">{{ $transkripSemua->count() }}</span>
                        </div>
                        <div class="space-y-2">
                            @foreach ($transkripSemua as $dok)
                                <div class="flex flex-col gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-3.5 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="min-w-0">
                                        <p class="text-xs font-black text-slate-800">{{ $dok->judul }}</p>
                                        <p class="text-[10px] text-slate-500">{{ $dok->tahun_ajaran }} · Semester {{ Akademik::labelSemester($dok->semester) }} · Kelas {{ $dok->kelas ?: '—' }}</p>
                                        <p class="text-[10px] text-slate-400">{{ $dok->file_name }} · {{ $dok->ukuranManusia() }}</p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('portal.nilai.dokumen', $dok) }}" target="_blank" rel="noopener"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[10px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700">
                                            <i class="fa-solid fa-up-right-from-square"></i> Buka
                                        </a>
                                        <a href="{{ route('portal.nilai.dokumen.unduh', $dok) }}"
                                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                            <i class="fa-solid fa-download"></i> Unduh
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif


                {{-- TUGAS HARIAN --}}
                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-4 flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-sm font-black text-slate-900">
                                <i class="fa-solid fa-list-check mr-1.5 text-emerald-600"></i> Tugas Harian
                            </h3>
                            <p class="mt-0.5 text-[10px] text-slate-400">Checklist tugas dari admin jenjang beserta lampirannya. Status diperbarui admin dan langsung tampil di akun Anda.</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span class="rounded-full bg-amber-100 px-3 py-1 text-[10px] font-black text-amber-700">{{ $tugasBelum->count() }} belum</span>
                            <span class="rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-black text-emerald-700">{{ $tugasSelesai->count() }} selesai</span>
                        </div>
                    </div>

                    @if ($tugasHarian->isEmpty())
                        <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center text-[11px] text-slate-400">
                            <i class="fa-solid fa-list-check mr-1"></i>
                            Belum ada tugas harian untuk ananda saat ini.
                        </div>
                    @endif

                        @if ($tugasBelum->isNotEmpty())
                            <div class="mb-3 flex items-start gap-2.5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-bold text-amber-800">
                                <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                                <span>Ada {{ $tugasBelum->count() }} tugas yang belum dikerjakan. Mohon dampingi ananda untuk menyelesaikannya.</span>
                            </div>

                            <div class="flex items-center gap-2">
                                <h4 class="text-[11px] font-black uppercase tracking-wider text-amber-700">Belum Dikerjakan</h4>
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[9px] font-black text-amber-700">{{ $tugasBelum->count() }}</span>
                            </div>
                            <div class="mt-2 space-y-2">
                                @foreach ($tugasBelum as $tugas)
                                    <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50/50 p-3.5">
                                        <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-xl border-2 border-slate-300 bg-white text-transparent">
                                            <i class="fa-solid fa-check text-[11px]"></i>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="text-xs font-black text-slate-800">{{ $tugas->judul }}</p>
                                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[9px] font-black text-amber-700">
                                                    {{ TugasHarian::labelStatus($tugas->label) }}
                                                </span>
                                            </div>
                                            <p class="text-[10px] text-slate-400">Tugas tanggal {{ $tugas->created_at?->translatedFormat('d M Y') }}</p>
                                            @if ($tugas->deskripsi)
                                                <p class="mt-0.5 text-[10px] leading-relaxed text-slate-600">{{ $tugas->deskripsi }}</p>
                                            @endif
                                            @if ($tugas->punyaBerkas())
                                                <a href="{{ $tugas->urlBerkas() }}" target="_blank" rel="noopener"
                                                    class="mt-1.5 inline-flex items-center gap-1.5 rounded-lg border border-violet-200 bg-white px-2.5 py-1 text-[10px] font-bold text-violet-700 transition hover:bg-violet-50">
                                                    <i class="fa-solid fa-paperclip"></i> {{ $tugas->namaBerkas() }}
                                                    <span class="text-slate-400">({{ $tugas->ukuranBerkasManusia() }})</span>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if ($tugasSelesai->isNotEmpty())
                            <details class="mt-4 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-3" @if ($tugasBelum->isEmpty()) open @endif>
                                <summary class="cursor-pointer text-[11px] font-black text-emerald-700 marker:content-none">
                                    <i class="fa-solid fa-circle-check mr-1"></i> Tugas Sudah Dikerjakan ({{ $tugasSelesai->count() }})
                                </summary>
                                <div class="mt-2 space-y-2">
                                    @foreach ($tugasSelesai as $tugas)
                                        <div class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-white p-3.5">
                                            <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-xl border-2 border-emerald-600 bg-emerald-600 text-white">
                                                <i class="fa-solid fa-check text-[11px]"></i>
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <p class="text-xs font-black text-emerald-800 line-through decoration-emerald-400">{{ $tugas->judul }}</p>
                                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[9px] font-black text-emerald-700">
                                                        {{ TugasHarian::labelStatus($tugas->label) }}
                                                    </span>
                                                </div>
                                                <p class="text-[10px] text-slate-400">
                                                    Tugas tanggal {{ $tugas->created_at?->translatedFormat('d M Y') }}
                                                    @if ($tugas->updated_at && $tugas->updated_at->ne($tugas->created_at))
                                                        · diselesaikan {{ $tugas->updated_at->translatedFormat('d M Y') }}
                                                    @endif
                                                </p>
                                                @if ($tugas->deskripsi)
                                                    <p class="mt-0.5 text-[10px] leading-relaxed text-slate-600">{{ $tugas->deskripsi }}</p>
                                                @endif
                                                @if ($tugas->punyaBerkas())
                                                    <a href="{{ $tugas->urlBerkas() }}" target="_blank" rel="noopener"
                                                        class="mt-1.5 inline-flex items-center gap-1.5 rounded-lg border border-violet-200 bg-white px-2.5 py-1 text-[10px] font-bold text-violet-700 transition hover:bg-violet-50">
                                                        <i class="fa-solid fa-paperclip"></i> {{ $tugas->namaBerkas() }}
                                                        <span class="text-slate-400">({{ $tugas->ukuranBerkasManusia() }})</span>
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    </section>

                {{-- PRESTASI --}}
                @if ($prestasiSantri->isNotEmpty())
                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="mb-4 flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                            <div>
                                <h3 class="text-sm font-black text-slate-900">
                                    <i class="fa-solid fa-trophy mr-1.5 text-amber-600"></i> Prestasi Ananda
                                </h3>
                                <p class="mt-0.5 text-[10px] text-slate-400">Capaian dan penghargaan yang dicatat admin jenjang.</p>
                            </div>
                            <span class="rounded-full bg-amber-100 px-3 py-1 text-[10px] font-black text-amber-700">{{ $prestasiSantri->count() }}</span>
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ($prestasiSantri as $prestasi)
                                <div class="rounded-2xl border border-amber-100 bg-amber-50/60 p-3.5">
                                    <p class="text-[9px] font-black uppercase tracking-wider text-amber-700">{{ $prestasi->label ?: 'Prestasi' }} · {{ $prestasi->tingkat }}</p>
                                    <p class="mt-1 text-xs font-black text-slate-800">{{ $prestasi->judul }}</p>
                                    <p class="mt-0.5 text-[10px] text-slate-500">{{ $prestasi->kategori }} · {{ $prestasi->wilayah }} · {{ $prestasi->tahun }}</p>
                                    @if ($prestasi->deskripsi)
                                        <p class="mt-1 text-[10px] leading-relaxed text-slate-600">{{ $prestasi->deskripsi }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- DOKUMEN --}}
                @if ($dokumenSantri->isNotEmpty())
                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="mb-4 flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                            <div>
                                <h3 class="text-sm font-black text-slate-900">
                                    <i class="fa-solid fa-folder-open mr-1.5 text-emerald-600"></i> Dokumen &amp; Sertifikat
                                </h3>
                                <p class="mt-0.5 text-[10px] text-slate-400">Ijazah, SKL, transkrip kelulusan, dan sertifikat ananda.</p>
                            </div>
                            <span class="rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-black text-emerald-700">{{ $dokumenSantri->count() }}</span>
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($dokumenSantri as $dok)
                                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-[11px] font-black text-slate-800">{{ $dok->labelJenis() }}</p>
                                            <p class="mt-0.5 truncate text-[10px] text-slate-500">{{ $dok->file_name }}</p>
                                            <p class="text-[10px] text-slate-400">{{ $dok->ukuranManusia() }} · {{ $dok->created_at?->translatedFormat('d M Y') }}</p>
                                        </div>
                                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-emerald-600 text-white">
                                            <i class="fa-solid fa-file-pdf text-[11px]"></i>
                                        </span>
                                    </div>
                                    <a href="{{ route('portal.dokumen.unduh', $dok) }}"
                                        class="mt-3 inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[11px] font-black text-white transition hover:bg-emerald-800">
                                        <i class="fa-solid fa-download"></i> Unduh
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- PELANGGARAN --}}
                @if ($pelanggaran->isNotEmpty())
                    <section class="rounded-3xl border border-rose-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="mb-4 flex items-center justify-between gap-3 border-b border-rose-100 pb-4">
                            <div>
                                <h3 class="text-sm font-black text-slate-900">
                                    <i class="fa-solid fa-shield-halved mr-1.5 text-rose-600"></i> Catatan Pelanggaran
                                </h3>
                                <p class="mt-0.5 text-[10px] text-slate-400">Informasi pembinaan dan pelanggaran aturan pesantren.</p>
                            </div>
                            <span class="rounded-full bg-rose-100 px-3 py-1 text-[10px] font-black text-rose-700">{{ $pelanggaran->sum('poin') }} poin</span>
                        </div>
                        <div class="space-y-2">
                            @foreach ($pelanggaran as $pel)
                                <div class="rounded-2xl border border-rose-100 bg-rose-50/60 p-3.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-[11px] font-black text-slate-800">{{ $pel->jenis }}</p>
                                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[9px] font-black text-rose-700">{{ $pel->poin }} poin</span>
                                        <span class="text-[10px] text-slate-400">{{ $pel->tanggal?->translatedFormat('d M Y') }}</span>
                                    </div>
                                    @if ($pel->deskripsi)<p class="mt-1 text-[10px] leading-relaxed text-slate-600">{{ $pel->deskripsi }}</p>@endif
                                    @if ($pel->tindakan)<p class="mt-1 text-[10px] font-bold text-emerald-700">Tindakan: {{ $pel->tindakan }}</p>@endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

            @endif

            {{-- RAPOR REKAP --}}
            @if ($rapor)
                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-black text-slate-900">
                                <i class="fa-solid fa-square-poll-vertical mr-1.5 text-emerald-600"></i> Rekap Rapor Akademik
                            </h3>
                            <p class="mt-0.5 text-[10px] text-slate-400">Ringkasan otomatis dari nilai yang sudah terbit.</p>
                        </div>
                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700">
                            <i class="fa-solid fa-circle-check mr-1"></i> Terbit
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div class="rounded-2xl bg-slate-50 px-3 py-2.5">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Rata-rata</p>
                            <p class="text-lg font-black text-emerald-700">{{ Akademik::formatNilai($rapor->rata_rata) }}</p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 px-3 py-2.5">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Predikat</p>
                            <p class="text-lg font-black text-slate-800">{{ Akademik::predikat($rapor->rata_rata) }}</p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 px-3 py-2.5">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Peringkat Kelas</p>
                            <p class="text-lg font-black text-slate-800">{{ $rapor->peringkat ?? '—' }} <span class="text-xs font-bold text-slate-400">/ {{ $rapor->jumlah_santri }}</span></p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 px-3 py-2.5">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Kelas</p>
                            <p class="text-lg font-black text-slate-800">{{ $rapor->kelas }}</p>
                        </div>
                    </div>
                    @if ($rapor->catatan_wali_kelas)
                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 px-4 py-3">
                            <p class="text-[10px] font-black uppercase tracking-wider text-emerald-700">Catatan Admin Jenjang</p>
                            <p class="mt-1 text-xs leading-relaxed text-emerald-900 whitespace-pre-line">{{ $rapor->catatan_wali_kelas }}</p>
                        </div>
                    @endif
                    @if ($rapor->published_at)
                        <p class="text-[10px] text-slate-400 text-center">
                            Diterbitkan {{ $rapor->published_at->translatedFormat('d F Y H:i') }} WIB
                        </p>
                    @endif
                </section>
            @endif

            {{-- JADWAL PELAJARAN --}}
            @if ($jadwal && $jadwal->isNotEmpty())
                @php $hariSekarang = null; @endphp
                <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 class="text-sm font-black text-slate-900">
                            <i class="fa-solid fa-calendar-week mr-1.5 text-emerald-600"></i> Jadwal Pelajaran
                        </h3>
                        <p class="mt-0.5 text-[10px] text-slate-400">{{ $filter['tahun'] }} · Semester {{ Akademik::labelSemester($filter['semester']) }}</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[620px] text-left">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Hari</th>
                                    <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Jam</th>
                                    <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Kelas</th>
                                    <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Mata Pelajaran</th>
                                    <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Guru</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($jadwal as $row)
                                    @if ($hariSekarang !== $row->hari)
                                        @php $hariSekarang = $row->hari; @endphp
                                        <tr class="bg-emerald-50/70">
                                            <td colspan="5" class="px-4 py-2 text-[11px] font-black uppercase tracking-wider text-emerald-700">
                                                <i class="fa-solid fa-calendar-day mr-1.5"></i>{{ $row->hari }}
                                            </td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <td class="px-4 py-3 text-xs text-slate-400">—</td>
                                        <td class="px-4 py-3 text-xs font-black font-mono text-slate-800">{{ $row->labelWaktu() }}</td>
                                        <td class="px-4 py-3 text-xs font-bold text-slate-700">{{ $row->kelas }}</td>
                                        <td class="px-4 py-3 text-xs font-bold text-slate-800">{{ $row->mataPelajaran?->nama ?? '—' }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-600">{{ $row->guru?->nama ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            {{-- KURIKULUM --}}
            @if ($kurikulum)
                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 space-y-4">
                    <div>
                        <h3 class="text-sm font-black text-slate-900">
                            <i class="fa-solid fa-book-open mr-1.5 text-emerald-600"></i> Kurikulum
                        </h3>
                        <p class="mt-0.5 text-xs font-bold text-slate-700">{{ $kurikulum->nama }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">{{ Jenjang::label($kurikulum->jenjang) }} · {{ $filter['tahun'] }} · Semester {{ Akademik::labelSemester($filter['semester']) }}</p>
                    </div>
                    @if ($kurikulum->deskripsi)
                        <p class="text-xs leading-relaxed text-slate-600 whitespace-pre-line">{{ $kurikulum->deskripsi }}</p>
                    @endif
                    @if ($kurikulum->punyaBerkas())
                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4 space-y-3">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <p class="text-[10px] font-black uppercase tracking-wider text-emerald-600">
                                        <i class="fa-solid fa-file-pdf mr-1"></i> Dokumen Kurikulum (PDF)
                                    </p>
                                    <p class="mt-0.5 truncate text-xs font-black text-slate-800">{{ $kurikulum->berkas_nama ?: 'Dokumen Kurikulum.pdf' }}</p>
                                    <p class="text-[10px] text-slate-500">{{ $kurikulum->ukuranBerkasManusia() }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <a href="{{ route('portal.nilai.kurikulum.berkas', $kurikulum) }}" target="_blank" rel="noopener"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[10px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700">
                                        <i class="fa-solid fa-up-right-from-square"></i> Buka
                                    </a>
                                    <a href="{{ route('portal.nilai.kurikulum.berkas.unduh', $kurikulum) }}"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                        <i class="fa-solid fa-download"></i> Unduh PDF
                                    </a>
                                </div>
                            </div>
                            <details class="group">
                                <summary class="cursor-pointer text-[10px] font-bold text-emerald-700 list-none">
                                    <i class="fa-solid fa-eye mr-1"></i> Pratinjau dokumen
                                </summary>
                                <div class="mt-2 overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                    <iframe src="{{ route('portal.nilai.kurikulum.berkas', $kurikulum) }}#toolbar=1&navpanes=0&view=FitH"
                                        title="Dokumen Kurikulum {{ $kurikulum->nama }}"
                                        loading="lazy"
                                        class="h-[420px] w-full sm:h-[560px]"></iframe>
                                </div>
                            </details>
                        </div>
                    @endif
                    @if ($kurikulum->item->isNotEmpty())
                        <div class="divide-y divide-slate-100 rounded-2xl border border-slate-200">
                            @foreach ($kurikulum->item as $item)
                                <div class="flex flex-col gap-1 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                                    <p class="text-xs font-bold text-slate-800">{{ $item->mataPelajaran?->nama ?? '—' }}</p>
                                    <p class="text-[10px] text-slate-500">KKM {{ $item->kkm }}</p>
                                    @if ($item->target_kd)
                                        <p class="text-[11px] leading-relaxed text-slate-500 sm:max-w-[55%]">{{ $item->target_kd }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif
        @endif
    </div>
@endsection
