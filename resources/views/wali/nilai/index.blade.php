@extends('layouts.wali')

@use('App\Support\Akademik')
@use('App\Support\Wali')

@section('title', 'Nilai Terbaru - Portal Wali Santri')

@section('header')
    @include('wali.partials.header', [
        'judul' => 'Nilai Terbaru',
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
        @else
            {{-- RINGKASAN RATA-RATA --}}
            <section class="rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-sm text-slate-500">Rata-rata Nilai</p>
                        <p class="mt-0.5 text-xs text-slate-400">
                            Semester {{ Akademik::labelSemester($semester) }} • Tahun Ajaran {{ $tahun }}
                        </p>
                    </div>
                    <div class="text-right">
                        @if ($ringkasan)
                            <p class="text-3xl font-extrabold leading-none text-emerald-800">
                                {{ $ringkasan['label'] }}</p>
                            <p class="mt-1 text-xs font-semibold text-emerald-600">
                                Predikat {{ $ringkasan['predikat'] }}</p>
                        @else
                            <p class="text-sm text-slate-400">Belum ada nilai</p>
                        @endif
                    </div>
                </div>
            </section>

            {{-- FILTER SEMESTER & MAPEL --}}
            <form method="GET" action="{{ route('wali.nilai.index') }}"
                class="grid grid-cols-2 gap-2 rounded-3xl border border-emerald-900/5 bg-white p-3 shadow-sm">
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold text-slate-500">Semester</span>
                    <select name="semester" onchange="this.form.submit()"
                        class="min-h-11 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-700 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100">
                        @foreach ($semesterOptions as $kode => $label)
                            <option value="{{ $kode }}" @selected($semester === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold text-slate-500">Mata Pelajaran</span>
                    <select name="mapel" onchange="this.form.submit()"
                        class="min-h-11 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-700 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100">
                        <option value="">Semua Mapel</option>
                        @foreach ($opsiMapel as $id => $nama)
                            <option value="{{ $id }}" @selected((int) $mapelId === (int) $id)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </label>
            </form>

            @if ($daftar->isEmpty())
                @include('wali.partials.kosong', [
                    'ikon' => 'fa-chart-column',
                    'judul' => 'Belum ada nilai terbit',
                    'pesan' => 'Nilai yang sudah diterbitkan guru akan tampil di sini.',
                ])
            @else
                <div class="space-y-3">
                    @foreach ($daftar as $nilai)
                        <article class="flex items-center gap-3 rounded-3xl border border-emerald-900/5 bg-white p-3.5 shadow-sm">
                            <span
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-sky-600">
                                <i class="fa-solid fa-book-open text-sm"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-bold text-slate-800">{{ $nilai['mapel'] }}</p>
                                <p class="mt-0.5 truncate text-sm text-slate-500">{{ $nilai['nama'] }}</p>
                                <p class="mt-0.5 flex items-center gap-1 text-xs text-slate-400">
                                    <i class="fa-regular fa-calendar"></i>
                                    {{ Wali::tanggal($nilai['tanggal']) }}
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-col items-end">
                                <span class="text-xl font-extrabold leading-none text-slate-800">{{ $nilai['nilai_label'] }}</span>
                                <span
                                    class="mt-1.5 inline-flex min-w-6 items-center justify-center rounded-md bg-emerald-50 px-1.5 py-0.5 text-xs font-bold text-emerald-700">{{ $nilai['predikat'] }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
@endsection
