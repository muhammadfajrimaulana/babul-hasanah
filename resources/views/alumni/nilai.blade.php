@extends('layouts.alumni')

@section('title', 'Nilai & Riwayat Akademik')

@use('App\Support\Akademik')

@section('content')
    @php
        $card = 'rounded-[22px] border border-[#e4e0d4] bg-white p-5 shadow-sm sm:p-6';
        $label = 'text-[10px] font-extrabold uppercase tracking-wider text-[#6b756f]';
        $riwayatTerakhir = $santri->riwayatKelas()->latest()->first();
        $namaTampil = $alumni->nama ?: $santri->nama_lengkap;
    @endphp

    <div class="space-y-4 sm:space-y-[22px]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#eaf7f2] px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-[#0e9f73]">
                    <i class="fa-solid fa-lock"></i> Riwayat terkunci
                </span>
                <h2 class="mt-2 text-xl font-extrabold text-[#17402f] sm:text-2xl">Nilai &amp; Riwayat Akademik</h2>
                <p class="mt-1 max-w-2xl text-[11px] leading-relaxed text-[#6b756f] sm:text-xs">
                    Seluruh nilai yang sudah diterbitkan saat Anda masih menjadi santri. Data ini terkunci dan hanya dapat dibaca.
                </p>
            </div>
            <a href="{{ route('alumni.dokumen') }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-full bg-[#17402f] px-4 py-2.5 text-[11px] font-extrabold text-white transition hover:bg-[#1d4d3a] sm:self-auto">
                <i class="fa-solid fa-folder-open"></i> Dokumen &amp; Transkrip
            </a>
        </div>

        {{-- IDENTITAS --}}
        <div class="{{ $card }}">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-start gap-4">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-[#f1eee6] text-lg text-[#17402f]">
                        <i class="fa-solid fa-user-graduate"></i>
                    </span>
                    <div class="min-w-0">
                        <h3 class="truncate text-base font-extrabold text-[#17402f]">{{ $namaTampil }}</h3>
                        <p class="text-[11px] text-[#6b756f]">
                            {{ \App\Support\Jenjang::label($riwayatTerakhir?->jenjang ?: $alumni->jenjang) ?: '-' }}
                            · Kelas terakhir {{ $riwayatTerakhir?->kelas ?: ($santri->kelas ?: '-') }}
                            · Lulus {{ $alumni->tahun_lulus ?: '-' }}
                        </p>
                        <p class="font-mono text-[10px] text-[#9aa39d]">
                            No. Ijazah: {{ $alumni->nomor_ijazah ?: 'Belum diinput Admin Jenjang' }}
                        </p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div class="rounded-xl bg-[#fbfaf6] px-4 py-2.5 text-center ring-1 ring-[#e4e0d4]">
                        <p class="{{ $label }}">Nilai</p>
                        <p class="mt-0.5 text-lg font-extrabold text-[#1f2a24]">{{ $totalNilai }}</p>
                    </div>
                    <div class="rounded-xl bg-[#eaf7f2] px-4 py-2.5 text-center">
                        <p class="{{ $label }}">Rata-rata</p>
                        <p class="mt-0.5 text-lg font-extrabold text-[#0e9f73]">{{ Akademik::formatNilai($rataKeseluruhan) }}</p>
                    </div>
                </div>
            </div>
        </div>

        @forelse ($periode as $p)
            <div class="{{ $card }}">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-[#17402f]">
                            Tahun Ajaran {{ $p['tahun'] }} · Semester {{ Akademik::labelSemester($p['semester']) }}
                        </h3>
                        <p class="text-[10px] text-[#6b756f]">{{ $p['mapel']->count() }} mata pelajaran</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#eaf7f2] px-3 py-1.5 text-[10px] font-extrabold text-[#0e9f73]">
                        <i class="fa-solid fa-chart-simple"></i> Rata-rata {{ Akademik::formatNilai($p['rata']) }}
                    </span>
                </div>

                <div class="-mx-1 overflow-x-auto">
                    <table class="w-full min-w-[720px] text-left text-xs">
                        <thead class="bg-[#f1eee6]">
                            <tr class="text-[10px] uppercase tracking-wider text-[#6b756f]">
                                <th class="rounded-l-lg px-3 py-2.5 font-extrabold">Mata Pelajaran</th>
                                <th class="px-3 py-2.5 text-center font-extrabold">Tugas</th>
                                <th class="px-3 py-2.5 text-center font-extrabold">UTS</th>
                                <th class="px-3 py-2.5 text-center font-extrabold">UAS</th>
                                <th class="px-3 py-2.5 text-center font-extrabold">Hafalan</th>
                                <th class="px-3 py-2.5 text-center font-extrabold">Akhir</th>
                                <th class="rounded-r-lg px-3 py-2.5 text-center font-extrabold">Huruf</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e4e0d4]">
                            @foreach ($p['mapel'] as $row)
                                <tr class="hover:bg-[#fbfaf6]">
                                    <td class="px-3 py-2.5">
                                        <p class="font-bold text-[#1f2a24]">{{ $row['mapel']?->nama ?? 'Mata pelajaran terhapus' }}</p>
                                        @if ($row['mapel']?->guru)
                                            <p class="text-[10px] text-[#6b756f]">Guru: {{ $row['mapel']->guru->nama }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-center text-[#4a554f]">{{ Akademik::formatNilai($row['tugas']) }}</td>
                                    <td class="px-3 py-2.5 text-center text-[#4a554f]">{{ Akademik::formatNilai($row['uts']) }}</td>
                                    <td class="px-3 py-2.5 text-center text-[#4a554f]">{{ Akademik::formatNilai($row['uas']) }}</td>
                                    <td class="px-3 py-2.5 text-center text-[#4a554f]">{{ Akademik::formatNilai($row['hafalan']) }}</td>
                                    <td class="px-3 py-2.5 text-center font-extrabold text-[#17402f]">{{ Akademik::formatNilai($row['akhir']) }}</td>
                                    <td class="px-3 py-2.5 text-center">
                                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-[#eaf7f2] text-[11px] font-extrabold text-[#0e9f73]">
                                            {{ $row['predikat'] }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="rounded-[22px] border border-dashed border-[#e4e0d4] bg-white px-6 py-16 text-center">
                <i class="fa-solid fa-book-open text-3xl text-[#d8d3c4]"></i>
                <p class="mt-3 text-sm font-bold text-[#6b756f]">Belum ada nilai yang diterbitkan.</p>
                <p class="mt-1 text-[11px] text-[#9aa39d]">Hubungi Admin Jenjang bila nilai Anda belum muncul.</p>
            </div>
        @endforelse

        <p class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] leading-relaxed text-amber-800">
            <i class="fa-solid fa-circle-info mr-1"></i>
            Riwayat nilai bersifat terkunci. Jika ada kekeliruan data, hubungi Admin Jenjang — alumni tidak dapat mengubah nilai.
        </p>
    </div>
@endsection
