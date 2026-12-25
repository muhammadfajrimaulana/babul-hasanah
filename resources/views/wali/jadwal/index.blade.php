@extends('layouts.wali')

@use('App\Support\Akademik')
@use('App\Support\Wali')

@section('title', 'Jadwal Kelas - Portal Wali Santri')

@section('header')
    @include('wali.partials.header', [
        'judul' => 'Jadwal Kelas',
        'subjudul' => 'Tahun Ajaran ' . $tahun,
        'kembali' => route('wali.beranda'),
    ])
@endsection

@section('content')
    <div class="space-y-4 px-4 pt-4">
        @include('wali.partials.pemilih-anak')
        @include('wali.partials.galat')

        @if (! $anak)
            @include('wali.partials.kosong', [
                'ikon' => 'fa-user-group',
                'judul' => 'Belum ada data anak',
                'pesan' => 'Akun Anda belum tertaut ke data santri.',
            ])
        @elseif ($daftar->isEmpty())
            @include('wali.partials.kosong', [
                'ikon' => 'fa-calendar-days',
                'judul' => 'Belum ada jadwal kelas',
                'pesan' => 'Jadwal untuk kelas anak pada tahun ajaran ini belum diunggah.',
            ])
        @else
            <div class="space-y-3">
                @foreach ($daftar as $jadwal)
                    @php
                        $adaBerkas = filled($jadwal->file_path)
                            && \Illuminate\Support\Facades\Storage::disk('local')->exists($jadwal->file_path);
                        $namaFile = $jadwal->file_name ?: ($jadwal->judul ?: 'Jadwal Kelas');
                    @endphp
                    <article class="rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm">
                        <div class="flex items-start gap-3">
                            <span
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-500">
                                <i class="fa-solid fa-calendar-days"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <h2 class="break-words text-[15px] font-bold leading-snug text-slate-800">{{ $namaFile }}</h2>
                                @if (filled($jadwal->judul) && $jadwal->judul !== $namaFile)
                                    <p class="mt-0.5 text-sm text-slate-500">{{ $jadwal->judul }}</p>
                                @endif
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    <span
                                        class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-600">
                                        Semester {{ Akademik::labelSemester($jadwal->semester) }}
                                    </span>
                                    <span
                                        class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">
                                        {{ Wali::labelJenjangKelas($anak) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <p class="mt-3 flex items-center gap-1.5 text-sm text-slate-500">
                            <i class="fa-solid fa-clock w-4 text-center text-slate-400"></i>
                            Diunggah {{ Wali::tanggal($jadwal->created_at) }}
                        </p>

                        @if ($adaBerkas)
                            <div class="mt-4 grid grid-cols-2 gap-2">
                                <a href="{{ route('wali.jadwal.lihat', ['jadwalKelas' => $jadwal->id]) }}" target="_blank"
                                    rel="noopener"
                                    class="flex min-h-11 items-center justify-center gap-2 rounded-2xl bg-rose-50 px-4 py-2.5 text-sm font-semibold text-rose-600 transition active:scale-[0.98]">
                                    <i class="fa-regular fa-eye"></i> Lihat
                                </a>
                                <a href="{{ route('wali.jadwal.unduh', ['jadwalKelas' => $jadwal->id]) }}" data-no-skeleton
                                    class="flex min-h-11 items-center justify-center gap-2 rounded-2xl bg-[#0f5c43] px-4 py-2.5 text-sm font-semibold text-white transition active:scale-[0.98]">
                                    <i class="fa-solid fa-download"></i> Unduh
                                </a>
                            </div>
                        @else
                            <p class="mt-4 rounded-2xl bg-slate-50 px-4 py-3 text-center text-sm text-slate-400">
                                Berkas PDF tidak tersedia.
                            </p>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
