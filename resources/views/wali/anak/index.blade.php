@extends('layouts.wali')

@use('App\Support\Wali')

@section('title', 'Daftar Anak - Portal Wali Santri')

@section('header')
    @include('wali.partials.header', [
        'judul' => 'Daftar Anak',
        'subjudul' => 'Data anak yang tertaut ke akun Anda',
        'kembali' => route('wali.beranda'),
    ])
@endsection

@section('content')
    <div class="space-y-4 px-4 pt-4">
        @include('wali.partials.galat')

        @if ($anakList->isEmpty())
            @include('wali.partials.kosong', [
                'ikon' => 'fa-user-group',
                'judul' => 'Belum ada anak tertaut',
                'pesan' => 'Akun Anda belum terhubung dengan data santri. Silakan hubungi admin sekolah.',
            ])
        @else
            <p class="px-1 text-sm text-slate-500">
                Total {{ $anakList->count() }} anak • Tahun Ajaran {{ $tahun }}
            </p>

            <div class="space-y-4">
                @foreach ($anakList as $anak)
                    @php
                        $infoKartu = $kartu[$anak->id] ?? ['ringkasan' => null, 'kehadiran' => null];
                    @endphp
                    @include('wali.partials.kartu-anak', [
                        'anak' => $anak,
                        'ringkasan' => $infoKartu['ringkasan'] ?? null,
                        'kehadiran' => $infoKartu['kehadiran'] ?? null,
                        'tampilTombolDetail' => true,
                    ])
                @endforeach
            </div>
        @endif
    </div>
@endsection
