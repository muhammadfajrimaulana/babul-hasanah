@extends('layouts.wali')

@section('title', 'Tentang Aplikasi - Portal Wali Santri')

@section('header')
    @include('wali.partials.header', [
        'judul' => 'Tentang Aplikasi',
        'subjudul' => 'Portal Wali Santri Babul Hasanah',
        'kembali' => route('wali.profil.index'),
    ])
@endsection

@section('content')
    <div class="space-y-4 px-4 pt-4">
        <section class="rounded-3xl border border-emerald-900/5 bg-white p-6 text-center shadow-sm">
            <span
                class="mx-auto flex h-20 w-20 items-center justify-center overflow-hidden rounded-full bg-emerald-50 p-2 shadow-sm">
                <img src="{{ asset('assets/img/logo/logo.png') }}" alt="Logo Yayasan Babul Hasanah"
                    class="h-full w-full object-contain">
            </span>
            <h2 class="mt-3 text-xl font-extrabold text-emerald-900">Babul Hasanah</h2>
            <p class="mt-0.5 text-sm font-semibold text-slate-500">Portal Wali Santri</p>
            <p class="mt-3 text-sm leading-relaxed text-slate-600">
                Aplikasi ini membantu wali santri memantau perkembangan akademik, catatan guru, tugas harian, prestasi,
                transkrip nilai, pengumuman, dan jadwal kelas putra/putrinya di Yayasan Babul Hasanah.
            </p>
            <p class="mt-4 inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                Tahun Ajaran {{ $tahun }}
            </p>
        </section>

        <section class="rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm">
            <h3 class="text-base font-bold text-emerald-900">Privasi Data</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                Portal ini hanya menampilkan data anak yang tertaut dengan akun wali Anda. Nilai, transkrip, dan jadwal
                yang terlihat adalah dokumen yang sudah diterbitkan oleh pengelola akademik.
            </p>
        </section>
    </div>
@endsection
