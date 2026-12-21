@extends('layouts.portal')

@section('title', 'Kegiatan Anak - Portal Wali Santri')

@use('App\Support\Akademik')
@use('App\Support\Jenjang')
@use('App\Support\TugasHarian')

@section('content')
    @php
        $labelKecil = 'text-[10px] font-black uppercase tracking-wider text-slate-400';
        $card = 'rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-6';
        $box = 'rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5';
        $badgeStatus = static function (?string $status): string {
            return match (strtolower((string) $status)) {
                'hadir' => 'bg-emerald-100 text-emerald-700',
                'izin' => 'bg-sky-100 text-sky-700',
                'sakit' => 'bg-amber-100 text-amber-700',
                'alpa' => 'bg-rose-100 text-rose-700',
                default => 'bg-slate-100 text-slate-600',
            };
        };
        $warnaKategori = [
            'Pengumuman' => 'bg-sky-100 text-sky-700',
            'Jadwal' => 'bg-emerald-100 text-emerald-700',
            'Agenda' => 'bg-amber-100 text-amber-700',
            'Libur' => 'bg-slate-100 text-slate-600',
        ];
        $persenHadir = $totalPresensi > 0
            ? (int) round(($ringkasanPresensi['hadir'] / $totalPresensi) * 100)
            : 0;
    @endphp

    <div class="space-y-6">
        {{-- HEADER --}}
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-lg sm:p-8">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-4">
                    <span class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20 sm:flex">
                        <i class="fa-solid fa-person-running"></i>
                    </span>
                    <div class="space-y-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-300/25 bg-emerald-400/15 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200">
                            <i class="fa-solid fa-children"></i> Kegiatan Anak
                        </span>
                        <h2 class="text-xl font-black tracking-tight sm:text-3xl">Kegiatan Harian Ananda</h2>
                        <p class="max-w-2xl text-[11px] leading-relaxed text-emerald-100/80 sm:text-sm">
                            Pantau presensi kegiatan, jadwal pelajaran, wali kelas &amp; guru pengampu, agenda pesantren,
                            hafalan, dan tugas harian putra/putri Anda.
                        </p>
                    </div>
                </div>
                <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto sm:shrink-0">
                    <a href="{{ route('portal.nilai') }}"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/20 sm:flex-none">
                        <i class="fa-solid fa-book-open"></i> Nilai Santri
                    </a>
                    <a href="{{ route('portal.dashboard') }}"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/20 sm:flex-none">
                        <i class="fa-solid fa-house"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>

        @if ($anakList->isEmpty())
            <div class="rounded-3xl border border-amber-200 bg-amber-50 p-6 text-center space-y-3 sm:p-8">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-lg text-amber-600">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <h3 class="text-lg font-bold text-amber-900">Belum Ada Data Anak Terhubung</h3>
                <p class="mx-auto max-w-md text-xs leading-relaxed text-amber-700 sm:text-sm">
                    Akun Anda belum dikaitkan dengan data santri manapun. Silakan informasikan Nomor Induk atau Nama Santri
                    Anda ke pihak Admin Pesantren.
                </p>
            </div>
        @else
            {{-- PEMILIH ANAK --}}
            <form method="GET" action="{{ route('portal.kegiatan.index') }}"
                class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm space-y-3">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="flex-1 space-y-1.5">
                        <label for="pilih-anak-kegiatan" class="block text-[11px] font-bold text-slate-600">Pilih Anak</label>
                        <select id="pilih-anak-kegiatan" name="anak"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                            @foreach ($anakList as $pilihan)
                                <option value="{{ $pilihan->id }}" @selected($anak?->id === $pilihan->id)>
                                    {{ $pilihan->nama_lengkap }} &mdash; {{ $pilihan->kelas ?: 'Kelas belum diatur' }}
                                    ({{ Jenjang::label($pilihan->jenjang_pendidikan) ?: 'Jenjang umum' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-800 sm:w-auto">
                        <i class="fa-solid fa-arrows-rotate"></i> Tampilkan Kegiatan
                    </button>
                </div>

                @if ($anakList->count() > 1)
                    <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Anak lain:</span>
                        @foreach ($anakList as $lain)
                            @if ($lain->id !== $anak?->id)
                                <a href="{{ route('portal.kegiatan.index', ['anak' => $lain->id]) }}"
                                    class="rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 hover:bg-emerald-100 hover:text-emerald-700">
                                    {{ $lain->nama_lengkap }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif
            </form>

            @if (! $anak)
                <div class="{{ $card }} text-center">
                    <p class="text-xs font-bold text-slate-500">Pilih anak terlebih dahulu.</p>
                </div>
            @else
                {{-- IDENTITAS ANAK --}}
                <div class="{{ $card }} flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-4">
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-xl text-emerald-600">
                            <i class="fa-solid fa-user-graduate"></i>
                        </span>
                        <div>
                            <div class="mb-1 flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider text-emerald-700">
                                    {{ $anak->labelStatus() }}
                                </span>
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold text-slate-600">
                                    {{ Jenjang::label($anak->jenjang_pendidikan) ?: 'Jenjang Umum' }}
                                </span>
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold text-slate-600">
                                    Kelas {{ $anak->kelas ?: '-' }}
                                </span>
                            </div>
                            <h3 class="text-xl font-black text-slate-900">{{ $anak->nama_lengkap }}</h3>
                            <p class="text-[11px] text-slate-500">
                                @if ($anak->nomor_induk) NI {{ $anak->nomor_induk }} &middot; @endif
                                Wali Kelas:
                                <b class="text-slate-700">{{ $waliKelas?->nama ?? 'Belum ditentukan' }}</b>
                                @if ($waliKelas?->nip) <span class="font-mono text-slate-400">(NIP {{ $waliKelas->nip }})</span> @endif
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('portal.anak.show', $anak) }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-100">
                            <i class="fa-solid fa-address-card"></i> Detail Anak
                        </a>
                    </div>
                </div>

                {{-- 4 KARTU STATISTIK --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="flex items-center gap-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-600">
                            <i class="fa-solid fa-chalkboard-user"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="{{ $labelKecil }}">Wali Kelas</p>
                            <p class="mt-0.5 truncate text-sm font-black text-slate-900">{{ $waliKelas?->nama ?? 'Belum ditentukan' }}</p>
                            <p class="truncate text-[10px] text-slate-400">
                                {{ $waliKelas?->nip ? 'NIP '.$waliKelas->nip : 'Kelas '.($anak->kelas ?: '-') }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-sky-50 text-sky-600">
                            <i class="fa-solid fa-clipboard-user"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="{{ $labelKecil }}">Kehadiran Kegiatan</p>
                            <p class="mt-0.5 text-2xl font-black leading-none text-slate-900">{{ $persenHadir }}%</p>
                            <p class="truncate text-[10px] text-slate-400">
                                {{ $ringkasanPresensi['hadir'] }} hadir dari {{ $totalPresensi }} presensi
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-amber-50 text-amber-600">
                            <i class="fa-solid fa-book-quran"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="{{ $labelKecil }}">Hafalan / Setoran</p>
                            <p class="mt-0.5 text-2xl font-black leading-none text-slate-900">{{ $totalHafalan }}</p>
                            <p class="truncate text-[10px] text-slate-400">catatan hafalan ananda</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-violet-50 text-violet-600">
                            <i class="fa-solid fa-list-check"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="{{ $labelKecil }}">Tugas Harian</p>
                            <p class="mt-0.5 text-2xl font-black leading-none text-slate-900">{{ $tugasSelesai }}/{{ $totalTugas }}</p>
                            <p class="truncate text-[10px] text-slate-400">tugas sudah dikerjakan</p>
                        </div>
                    </div>
                </div>

                {{-- TAB KONTEN --}}
                <div x-data="{ tab: 'ringkasan' }" class="space-y-4">
                    <div class="flex gap-1.5 overflow-x-auto rounded-2xl border border-slate-200/80 bg-white p-2 shadow-sm sm:flex-wrap sm:overflow-visible">
                        @php
                            $tabItems = [
                                'ringkasan' => 'Ringkasan',
                                'presensi' => 'Kegiatan Harian',
                                'jadwal' => 'Jadwal & Guru',
                                'agenda' => 'Agenda Pesantren',
                                'hafalan' => 'Hafalan & Tugas',
                            ];
                        @endphp
                        @foreach ($tabItems as $kunci => $teks)
                            <button type="button" @click="tab = '{{ $kunci }}'"
                                :class="tab === '{{ $kunci }}' ? 'bg-emerald-700 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                                class="shrink-0 rounded-xl px-3.5 py-2 text-[11px] font-bold transition">
                                {{ $teks }}
                            </button>
                        @endforeach
                    </div>

                    {{-- RINGKASAN --}}
                    <div x-show="tab === 'ringkasan'" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        <div class="space-y-6 lg:col-span-2">
                            {{-- Jadwal hari ini --}}
                            <div class="{{ $card }}">
                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h3 class="text-sm font-black text-slate-900">Jadwal Pelajaran Hari Ini</h3>
                                        <p class="text-[11px] text-slate-500">{{ $hariIni }}, {{ now()->locale('id')->translatedFormat('d F Y') }}</p>
                                    </div>
                                    <button type="button" @click="tab = 'jadwal'"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-[10px] font-bold text-slate-600 transition hover:border-emerald-300 hover:text-emerald-700">
                                        <i class="fa-solid fa-calendar-days"></i> Semua Jadwal
                                    </button>
                                </div>

                                @if ($jadwalHariIni->isEmpty())
                                    <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-6 text-center text-[11px] text-slate-400">
                                        <i class="fa-solid fa-mug-hot mr-1"></i>
                                        Tidak ada jadwal pelajaran untuk hari {{ $hariIni }}.
                                    </div>
                                @else
                                    <div class="space-y-2">
                                        @foreach ($jadwalHariIni as $row)
                                            <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50/60 p-3">
                                                <span class="shrink-0 rounded-xl bg-emerald-700 px-2.5 py-1.5 font-mono text-[10px] font-black text-white">
                                                    {{ $row->labelWaktu() }}
                                                </span>
                                                <div class="min-w-0 flex-1">
                                                    <p class="truncate text-[12px] font-black text-slate-800">{{ $row->mataPelajaran?->nama ?? '-' }}</p>
                                                    <p class="truncate text-[10px] text-slate-500">
                                                        <i class="fa-solid fa-user-tie mr-1"></i>{{ $row->guru?->nama ?? $row->mataPelajaran?->guru?->nama ?? 'Guru belum ditentukan' }}
                                                        @if ($row->ruang) &middot; <i class="fa-solid fa-door-open mr-1"></i>{{ $row->ruang }} @endif
                                                    </p>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            {{-- Presensi terbaru --}}
                            <div class="{{ $card }}">
                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h3 class="text-sm font-black text-slate-900">Presensi / Kegiatan Terbaru</h3>
                                        <p class="text-[11px] text-slate-500">Catatan kehadiran kegiatan harian ananda di pesantren.</p>
                                    </div>
                                    <button type="button" @click="tab = 'presensi'"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-[10px] font-bold text-slate-600 transition hover:border-emerald-300 hover:text-emerald-700">
                                        <i class="fa-solid fa-list"></i> Lihat Semua
                                    </button>
                                </div>

                                @forelse ($presensi->take(5) as $ab)
                                    <div class="mb-2 flex flex-wrap items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50/60 p-3 last:mb-0">
                                        <span class="w-20 shrink-0 text-[10px] font-bold text-slate-500">
                                            {{ $ab->tanggal?->translatedFormat('d M Y') ?? '-' }}
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-[11px] font-black text-slate-800">{{ $ab->jenis_kegiatan ?: '-' }}</p>
                                            @if ($ab->keterangan)
                                                <p class="truncate text-[10px] text-slate-400">{{ $ab->keterangan }}</p>
                                            @endif
                                        </div>
                                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[9px] font-black uppercase {{ $badgeStatus($ab->status_kehadiran) }}">
                                            {{ ucfirst($ab->status_kehadiran ?? '-') }}
                                        </span>
                                    </div>
                                @empty
                                    <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-6 text-center text-[11px] text-slate-400">
                                        <i class="fa-solid fa-clipboard mr-1"></i>
                                        Belum ada catatan presensi untuk ananda.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <div class="space-y-6">
                            {{-- Wali kelas --}}
                            <div class="{{ $card }}">
                                <h3 class="mb-3 text-sm font-black text-slate-900">Wali Kelas</h3>
                                @if ($waliKelas)
                                    <div class="flex items-start gap-3">
                                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-600">
                                            <i class="fa-solid fa-chalkboard-user"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-[13px] font-black text-slate-900">{{ $waliKelas->nama }}</p>
                                            @if ($waliKelas->nip)
                                                <p class="font-mono text-[10px] text-slate-400">NIP {{ $waliKelas->nip }}</p>
                                            @endif
                                            <p class="mt-1 inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[9px] font-black text-emerald-700">
                                                <i class="fa-solid fa-school text-[8px]"></i>
                                                Wali Kelas {{ $anak->kelasModel?->nama ?? ($anak->kelas ?: '-') }}
                                            </p>
                                        </div>
                                    </div>
                                @else
                                    <p class="rounded-2xl border border-dashed border-slate-200 px-4 py-5 text-center text-[11px] text-slate-400">
                                        Wali kelas belum ditentukan untuk kelas ananda.
                                    </p>
                                @endif
                            </div>

                            {{-- Guru pengampu --}}
                            <div class="{{ $card }}">
                                <div class="mb-3 flex items-center justify-between gap-2">
                                    <h3 class="text-sm font-black text-slate-900">Guru Pengampu</h3>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-black text-slate-600">
                                        {{ $guruPengampu->count() }} mapel
                                    </span>
                                </div>
                                <div class="space-y-2">
                                    @forelse ($guruPengampu->take(6) as $g)
                                        <div class="flex items-start justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2">
                                            <div class="min-w-0">
                                                <p class="truncate text-[11px] font-black text-slate-800">{{ $g['mapel'] }}</p>
                                                <p class="truncate text-[10px] text-slate-500">
                                                    <i class="fa-solid fa-user-tie mr-1"></i>{{ $g['guru'] ?? 'Guru belum ditentukan' }}
                                                </p>
                                            </div>
                                            @if (! empty($g['nip']))
                                                <span class="shrink-0 font-mono text-[9px] text-slate-400">{{ $g['nip'] }}</span>
                                            @endif
                                        </div>
                                    @empty
                                        <p class="rounded-2xl border border-dashed border-slate-200 px-4 py-5 text-center text-[11px] text-slate-400">
                                            Data guru pengampu belum tersedia.
                                        </p>
                                    @endforelse
                                    @if ($guruPengampu->count() > 6)
                                        <button type="button" @click="tab = 'jadwal'"
                                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-[10px] font-bold text-slate-600 transition hover:border-emerald-300 hover:text-emerald-700">
                                            Lihat semua guru pengampu
                                        </button>
                                    @endif
                                </div>
                            </div>

                            {{-- Agenda terbaru --}}
                            <div class="{{ $card }}">
                                <div class="mb-3 flex items-center justify-between gap-2">
                                    <h3 class="text-sm font-black text-slate-900">Agenda Pesantren</h3>
                                    <button type="button" @click="tab = 'agenda'"
                                        class="text-[10px] font-black text-emerald-700 hover:text-emerald-800">
                                        Semua <i class="fa-solid fa-chevron-right text-[8px]"></i>
                                    </button>
                                </div>
                                <div class="space-y-2">
                                    @forelse ($agenda->take(3) as $a)
                                        <div class="rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-2">
                                            <div class="flex items-center gap-1.5">
                                                <span class="rounded-full px-2 py-0.5 text-[8px] font-black {{ $warnaKategori[$a->kategori ?? ''] ?? 'bg-slate-100 text-slate-600' }}">
                                                    {{ $a->kategori ?: 'Info' }}
                                                </span>
                                                @if ($a->penting)
                                                    <i class="fa-solid fa-star text-[8px] text-amber-500"></i>
                                                @endif
                                                <span class="text-[9px] text-slate-400">{{ $a->waktu_label }}</span>
                                            </div>
                                            <p class="mt-1 text-[11px] font-black text-slate-800">{{ $a->judul }}</p>
                                        </div>
                                    @empty
                                        <p class="rounded-2xl border border-dashed border-slate-200 px-4 py-5 text-center text-[11px] text-slate-400">
                                            Belum ada agenda pesantren.
                                        </p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- PRESENSI / KEGIATAN HARIAN --}}
                    <div x-show="tab === 'presensi'" x-cloak class="{{ $card }}">
                        <div class="mb-4 flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-sm font-black text-slate-900">Kegiatan &amp; Presensi Harian</h3>
                                <p class="mt-0.5 text-[10px] text-slate-400">
                                    {{ $totalPresensi }} presensi tercatat &middot; menampilkan {{ $presensi->count() }} terbaru.
                                </p>
                            </div>
                            <span class="self-start rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-black text-emerald-700 sm:self-auto">
                                {{ $persenHadir }}% hadir
                            </span>
                        </div>

                        <div class="mb-4 flex flex-wrap gap-2">
                            <span class="rounded-xl bg-emerald-50 px-3 py-1.5 text-[10px] font-bold text-emerald-700">Hadir: {{ $ringkasanPresensi['hadir'] }}</span>
                            <span class="rounded-xl bg-sky-50 px-3 py-1.5 text-[10px] font-bold text-sky-700">Izin: {{ $ringkasanPresensi['izin'] }}</span>
                            <span class="rounded-xl bg-amber-50 px-3 py-1.5 text-[10px] font-bold text-amber-700">Sakit: {{ $ringkasanPresensi['sakit'] }}</span>
                            <span class="rounded-xl bg-rose-50 px-3 py-1.5 text-[10px] font-bold text-rose-700">Alpa: {{ $ringkasanPresensi['alpa'] }}</span>
                        </div>

                        @if ($presensi->isEmpty())
                            <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center text-[11px] text-slate-400">
                                <i class="fa-solid fa-clipboard mr-1"></i>
                                Belum ada catatan presensi untuk ananda.
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead>
                                        <tr class="bg-slate-50 text-[10px] uppercase tracking-wider text-slate-400">
                                            <th class="px-3 py-2.5 font-extrabold">Tanggal</th>
                                            <th class="px-3 py-2.5 font-extrabold">Kegiatan</th>
                                            <th class="px-3 py-2.5 font-extrabold">Status</th>
                                            <th class="px-3 py-2.5 font-extrabold">Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($presensi as $ab)
                                            <tr>
                                                <td class="whitespace-nowrap px-3 py-2.5 text-slate-500">{{ $ab->tanggal?->translatedFormat('d M Y') ?? '-' }}</td>
                                                <td class="px-3 py-2.5 font-bold text-slate-700">{{ $ab->jenis_kegiatan ?: '-' }}</td>
                                                <td class="px-3 py-2.5">
                                                    <span class="inline-block rounded-full px-2.5 py-0.5 text-[9px] font-black uppercase {{ $badgeStatus($ab->status_kehadiran) }}">
                                                        {{ ucfirst($ab->status_kehadiran ?? '-') }}
                                                    </span>
                                                </td>
                                                <td class="px-3 py-2.5 text-slate-500">{{ $ab->keterangan ?: '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    {{-- JADWAL & GURU --}}
                    <div x-show="tab === 'jadwal'" x-cloak class="space-y-6">
                        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                            {{-- Wali kelas --}}
                            <div class="{{ $card }}">
                                <h3 class="mb-3 text-sm font-black text-slate-900">Wali Kelas</h3>
                                @if ($waliKelas)
                                    <div class="flex items-start gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4">
                                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white text-emerald-600 shadow-sm">
                                            <i class="fa-solid fa-chalkboard-user"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-[13px] font-black text-slate-900">{{ $waliKelas->nama }}</p>
                                            <p class="text-[10px] text-slate-500">
                                                Wali Kelas {{ $anak->kelasModel?->nama ?? ($anak->kelas ?: '-') }}
                                                @if ($anak->kelasModel?->jenjang) &middot; {{ Jenjang::label($anak->kelasModel->jenjang) }} @endif
                                            </p>
                                            @if ($waliKelas->nip)
                                                <p class="mt-1 font-mono text-[10px] text-slate-400">NIP {{ $waliKelas->nip }}</p>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <p class="rounded-2xl border border-dashed border-slate-200 px-4 py-6 text-center text-[11px] text-slate-400">
                                        Wali kelas belum ditentukan untuk kelas ananda.
                                    </p>
                                @endif
                            </div>

                            {{-- Guru pengampu --}}
                            <div class="{{ $card }}">
                                <div class="mb-3 flex items-center justify-between gap-2">
                                    <h3 class="text-sm font-black text-slate-900">Guru Pengampu Mata Pelajaran</h3>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-black text-slate-600">
                                        {{ $guruPengampu->count() }} mapel
                                    </span>
                                </div>
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    @forelse ($guruPengampu as $g)
                                        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-100 bg-slate-50/60 p-3">
                                            <div class="min-w-0">
                                                <p class="truncate text-[11px] font-black text-slate-800">{{ $g['mapel'] }}</p>
                                                <p class="truncate text-[10px] text-slate-500">
                                                    <i class="fa-solid fa-user-tie mr-1"></i>{{ $g['guru'] ?? 'Guru belum ditentukan' }}
                                                </p>
                                            </div>
                                            @if (! empty($g['nip']))
                                                <span class="shrink-0 font-mono text-[9px] text-slate-400">{{ $g['nip'] }}</span>
                                            @endif
                                        </div>
                                    @empty
                                        <p class="rounded-2xl border border-dashed border-slate-200 px-4 py-6 text-center text-[11px] text-slate-400 sm:col-span-2">
                                            Data guru pengampu belum tersedia untuk jenjang ini.
                                        </p>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        {{-- Jadwal pelajaran --}}
                        <div class="{{ $card }}">
                            <div class="mb-4 flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h3 class="text-sm font-black text-slate-900">Jadwal Pelajaran {{ $anak->kelas ?: '' }}</h3>
                                    <p class="mt-0.5 text-[10px] text-slate-400">
                                        Menampilkan jadwal kelas {{ $anak->kelas ?: 'ananda' }};
                                        bila belum diisi, jadwal seluruh jenjang {{ Jenjang::label($anak->jenjang_pendidikan) ?: '-' }}.
                                    </p>
                                </div>
                                <span class="self-start rounded-full bg-emerald-50 px-3 py-1 text-[10px] font-black text-emerald-700 sm:self-auto">
                                    {{ $periodeJadwal['tahun_ajaran'] }} &middot; Semester {{ Akademik::labelSemester($periodeJadwal['semester']) }}
                                </span>
                            </div>

                            @if ($jadwalPerHari->isEmpty())
                                <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center text-[11px] text-slate-400">
                                    <i class="fa-solid fa-calendar-xmark mr-1"></i>
                                    Jadwal pelajaran belum tersedia untuk kelas/jenjang ananda.
                                </div>
                            @else
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($jadwalPerHari as $grup)
                                        @php $hariAktif = strcasecmp($grup['hari'], $hariIni) === 0; @endphp
                                        <div class="overflow-hidden rounded-2xl border {{ $hariAktif ? 'border-emerald-300 bg-emerald-50/30' : 'border-slate-200/80 bg-white' }}">
                                            <div class="flex items-center justify-between gap-2 border-b {{ $hariAktif ? 'border-emerald-200 bg-emerald-50' : 'border-slate-100 bg-slate-50/70' }} px-3.5 py-2.5">
                                                <p class="text-[11px] font-black text-slate-800">{{ $grup['hari'] }}</p>
                                                <span class="text-[9px] font-bold {{ $hariAktif ? 'text-emerald-700' : 'text-slate-400' }}">
                                                    {{ $hariAktif ? 'Hari ini' : $grup['sesi']->count().' jam pelajaran' }}
                                                </span>
                                            </div>
                                            <div class="space-y-2 p-3">
                                                @foreach ($grup['sesi'] as $row)
                                                    <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-2.5">
                                                        <div class="flex items-center justify-between gap-2">
                                                            <span class="font-mono text-[10px] font-black text-emerald-700">{{ $row->labelWaktu() }}</span>
                                                            @if ($row->ruang)
                                                                <span class="truncate text-[9px] text-slate-400"><i class="fa-solid fa-door-open mr-1"></i>{{ $row->ruang }}</span>
                                                            @endif
                                                        </div>
                                                        <p class="mt-1 text-[11px] font-black text-slate-800">{{ $row->mataPelajaran?->nama ?? '-' }}</p>
                                                        <p class="text-[10px] text-slate-500">
                                                            <i class="fa-solid fa-user-tie mr-1"></i>{{ $row->guru?->nama ?? $row->mataPelajaran?->guru?->nama ?? 'Guru belum ditentukan' }}
                                                        </p>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- AGENDA PESANTREN --}}
                    <div x-show="tab === 'agenda'" x-cloak class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                        {{-- Jadwal rutin pesantren --}}
                        <div class="{{ $card }}">
                            <div class="mb-4 border-b border-slate-100 pb-4">
                                <h3 class="text-sm font-black text-slate-900">Jadwal Kegiatan Harian Pesantren</h3>
                                <p class="mt-0.5 text-[10px] text-slate-400">Kegiatan rutin pesantren yang berlaku untuk seluruh santri.</p>
                            </div>
                            <div class="space-y-2">
                                @forelse ($jadwalPesantren as $j)
                                    <div class="flex items-start gap-3 rounded-2xl border border-slate-100 bg-slate-50/60 p-3">
                                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
                                            <i class="fa-solid fa-clock text-xs"></i>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="rounded-lg bg-emerald-700 px-2 py-0.5 font-mono text-[9px] font-black text-white">{{ $j->jam ?: '--.--' }}</span>
                                                @if ($j->penting)
                                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[8px] font-black text-amber-700">Penting</span>
                                                @endif
                                            </div>
                                            <p class="mt-1 text-[11px] font-black text-slate-800">{{ $j->judul }}</p>
                                            @if ($j->isi)
                                                <p class="mt-0.5 text-[10px] leading-relaxed text-slate-500">{{ $j->isi }}</p>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center text-[11px] text-slate-400">
                                        <i class="fa-solid fa-clock mr-1"></i>
                                        Belum ada jadwal kegiatan pesantren.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        {{-- Agenda & informasi --}}
                        <div class="{{ $card }}">
                            <div class="mb-4 border-b border-slate-100 pb-4">
                                <h3 class="text-sm font-black text-slate-900">Agenda &amp; Informasi Pesantren</h3>
                                <p class="mt-0.5 text-[10px] text-slate-400">Agenda, pengumuman, dan info terbaru dari pesantren.</p>
                            </div>
                            <div class="space-y-2">
                                @forelse ($agenda as $a)
                                    <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="rounded-full px-2 py-0.5 text-[9px] font-black {{ $warnaKategori[$a->kategori ?? ''] ?? 'bg-slate-100 text-slate-600' }}">
                                                <i class="fa-solid {{ $a->ikon }} mr-1"></i>{{ $a->kategori ?: 'Info' }}
                                            </span>
                                            @if ($a->penting)
                                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[8px] font-black text-amber-700">Penting</span>
                                            @endif
                                            <span class="text-[9px] text-slate-400">{{ $a->waktu_label }}</span>
                                        </div>
                                        <p class="mt-1.5 text-[11px] font-black text-slate-800">{{ $a->judul }}</p>
                                        @if ($a->isi)
                                            <p class="mt-0.5 text-[10px] leading-relaxed text-slate-500">{{ $a->isi }}</p>
                                        @endif
                                    </div>
                                @empty
                                    <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center text-[11px] text-slate-400">
                                        <i class="fa-solid fa-bullhorn mr-1"></i>
                                        Belum ada agenda atau informasi pesantren.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- HAFALAN & TUGAS --}}
                    <div x-show="tab === 'hafalan'" x-cloak class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                        {{-- Hafalan --}}
                        <div class="{{ $card }}">
                            <div class="mb-4 flex items-center justify-between gap-2 border-b border-slate-100 pb-4">
                                <div>
                                    <h3 class="text-sm font-black text-slate-900">Hafalan / Setoran Terbaru</h3>
                                    <p class="mt-0.5 text-[10px] text-slate-400">Catatan setoran, ziyadah, dan murojaah ananda.</p>
                                </div>
                                <span class="shrink-0 rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-black text-emerald-700">
                                    {{ $totalHafalan }} total
                                </span>
                            </div>
                            <div class="space-y-2">
                                @forelse ($hafalan as $h)
                                    <div class="{{ $box }}">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[9px] font-black uppercase text-emerald-700">{{ $h->labelJenis() }}</span>
                                            <span class="text-[10px] text-slate-400">{{ $h->tanggal?->translatedFormat('d M Y') ?? '-' }}</span>
                                            @if ($h->nilai !== null)
                                                <span class="ml-auto rounded-full bg-slate-900 px-2 py-0.5 text-[9px] font-black text-white">Nilai {{ rtrim(rtrim(number_format((float) $h->nilai, 2, ',', '.'), '0'), ',') }}</span>
                                            @endif
                                        </div>
                                        <p class="mt-1.5 text-[11px] font-bold text-slate-800">
                                            {{ $h->surat ?: '-' }}
                                            @if ($h->ayat) &middot; Ayat {{ $h->ayat }} @endif
                                            @if ($h->juz) &middot; Juz {{ $h->juz }} @endif
                                        </p>
                                        @if ($h->predikat)
                                            <p class="text-[10px] text-emerald-700">Predikat {{ $h->predikat }}</p>
                                        @endif
                                        @if ($h->catatan)
                                            <p class="mt-0.5 text-[10px] text-slate-500">{{ $h->catatan }}</p>
                                        @endif
                                    </div>
                                @empty
                                    <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center text-[11px] text-slate-400">
                                        <i class="fa-solid fa-book-quran mr-1"></i>
                                        Belum ada catatan hafalan untuk ananda.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        {{-- Tugas harian --}}
                        <div class="{{ $card }}">
                            <div class="mb-4 flex items-center justify-between gap-2 border-b border-slate-100 pb-4">
                                <div>
                                    <h3 class="text-sm font-black text-slate-900">Tugas Harian Terbaru</h3>
                                    <p class="mt-0.5 text-[10px] text-slate-400">Tugas dan lampiran dari Admin Jenjang untuk ananda.</p>
                                </div>
                                <span class="shrink-0 rounded-full bg-violet-100 px-3 py-1 text-[10px] font-black text-violet-700">
                                    {{ $tugasSelesai }}/{{ $totalTugas }} selesai
                                </span>
                            </div>
                            <div class="space-y-2">
                                @forelse ($tugas as $t)
                                    @php $selesai = ($t->label ?? null) === TugasHarian::SELESAI; @endphp
                                    <div class="rounded-2xl border p-3.5 {{ $selesai ? 'border-emerald-200 bg-emerald-50/50' : 'border-amber-200 bg-amber-50/40' }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="text-[11px] font-black {{ $selesai ? 'text-emerald-800 line-through decoration-emerald-400' : 'text-slate-800' }}">{{ $t->judul }}</p>
                                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[9px] font-black {{ $selesai ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                                {{ TugasHarian::labelStatus($t->label ?? null) }}
                                            </span>
                                        </div>
                                        <p class="mt-0.5 text-[10px] text-slate-400">
                                            Tugas {{ $t->created_at?->translatedFormat('d M Y') ?? '-' }}
                                            @if ($selesai && $t->updated_at && $t->updated_at->ne($t->created_at))
                                                &middot; selesai {{ $t->updated_at->translatedFormat('d M Y') }}
                                            @endif
                                        </p>
                                        @if ($t->deskripsi)
                                            <p class="mt-1 text-[10px] leading-relaxed text-slate-600">{{ $t->deskripsi }}</p>
                                        @endif
                                        @if ($t->punyaBerkas())
                                            <a href="{{ $t->urlBerkas() }}" target="_blank" rel="noopener"
                                                class="mt-1.5 inline-flex max-w-full items-center gap-1.5 rounded-lg border border-violet-200 bg-white px-2.5 py-1 text-[10px] font-bold text-violet-700 transition hover:bg-violet-50">
                                                <i class="fa-solid fa-paperclip shrink-0"></i>
                                                <span class="truncate">{{ $t->namaBerkas() }}</span>
                                                <span class="shrink-0 text-slate-400">({{ $t->ukuranBerkasManusia() }})</span>
                                            </a>
                                        @endif
                                    </div>
                                @empty
                                    <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center text-[11px] text-slate-400">
                                        <i class="fa-solid fa-list-check mr-1"></i>
                                        Belum ada tugas harian untuk ananda.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <p class="rounded-2xl bg-slate-50 px-4 py-3 text-[10px] leading-relaxed text-slate-500">
                    <i class="fa-solid fa-circle-info mr-1 text-slate-400"></i>
                    Data kegiatan di halaman ini hanya-baca dan hanya menampilkan milik anak yang terhubung ke akun Anda.
                    Untuk riwayat lengkap (nilai, pelanggaran, izin, prestasi), buka
                    <a href="{{ route('portal.anak.show', $anak) }}" class="font-black text-emerald-700 hover:underline">Detail Anak</a>.
                </p>
            @endif
        @endif
    </div>
@endsection
