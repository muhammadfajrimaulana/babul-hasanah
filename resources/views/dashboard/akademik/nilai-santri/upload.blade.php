@extends('layouts.admin')

@section('title', 'Upload Nilai Tugas - Akademik')

@section('content')
    @php
        $queryKembali = array_filter([
            'tahun_ajaran' => $filter['tahun'] ?? '',
            'semester' => $filter['semester'] ?? '',
            'jenjang' => $filter['jenjang'] ?? '',
            'kelas' => $filter['kelas'] ?? '',
            'mata_pelajaran_id' => $filter['mapel_id'] ?? '',
        ], fn ($v) => $v !== '' && $v !== null);
    @endphp

    <div class="space-y-5">
        {{-- HEADER HALAMAN --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">Akademik</p>
                <h1 class="mt-1 text-2xl font-black tracking-tight text-slate-900 dark:text-white">Upload Nilai Tugas</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Pilih metode: unggah file Excel/PDF untuk satu kelas sekaligus atau upload PDF/Excel nilai tugas untuk satu santri.</p>
            </div>
            <a href="{{ route('admin.akademik.nilai-tugas.index', $queryKembali) }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar Nilai
            </a>
        </div>

        @include('dashboard.akademik.nilai-santri._modal-upload')
    </div>
@endsection
