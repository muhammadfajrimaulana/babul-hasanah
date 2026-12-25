@extends('layouts.portal')

@section('content')
    @php
        $label = 'text-[10px] font-black uppercase tracking-wider text-slate-400';
        $box = 'rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5';
        $card = 'rounded-[2rem] border border-slate-200/80 bg-white p-4 shadow-sm sm:p-6';
        $statusBadge = match ($santri->status_kelulusan) {
            'lulus' => 'bg-indigo-100 text-indigo-700',
            'keluar' => 'bg-rose-100 text-rose-700',
            'arsip' => 'bg-slate-200 text-slate-600',
            default => 'bg-emerald-100 text-emerald-700',
        };
        $presensi = $santri->absensi->groupBy('status_kehadiran');
        $inisialSantri = collect(preg_split('/\s+/', trim((string) $santri->nama_lengkap)))
            ->filter()
            ->take(2)
            ->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))
            ->implode('');
        $tabItems = [
            'ringkasan' => ['label' => 'Ringkasan', 'ikon' => 'fa-chart-pie'],
            'catatan' => ['label' => 'Catatan Guru', 'ikon' => 'fa-comment-dots'],
            'nilai' => ['label' => 'Nilai', 'ikon' => 'fa-book-open'],
            'transkrip' => ['label' => 'Transkrip PDF', 'ikon' => 'fa-file-pdf'],
            'tugas' => ['label' => 'Tugas & Prestasi', 'ikon' => 'fa-list-check'],
            'hafalan' => ['label' => 'Hafalan', 'ikon' => 'fa-book-quran'],
            'presensi' => ['label' => 'Presensi', 'ikon' => 'fa-clipboard-check'],
            'pelanggaran' => ['label' => 'Pelanggaran', 'ikon' => 'fa-triangle-exclamation'],
            'izin' => ['label' => 'Izin', 'ikon' => 'fa-plane-departure'],
            'riwayat' => ['label' => 'Riwayat Kelas', 'ikon' => 'fa-clock-rotate-left'],
        ];
    @endphp

    <div class="space-y-6">
        {{-- HEADER --}}
        <div
            class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-emerald-950 via-emerald-800 to-teal-900 p-5 text-white shadow-xl shadow-emerald-900/20 sm:p-7">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-300/10 blur-3xl"></div>
            <i
                class="pointer-events-none absolute -bottom-8 right-2 text-[120px] leading-none text-white/5 fa-solid fa-user-graduate"></i>

            <div class="relative space-y-4">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex min-w-0 items-start gap-3.5">
                        <span
                            class="grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-white/15 text-xl font-black text-white ring-1 ring-white/25">
                            {{ $inisialSantri ?: 'S' }}
                        </span>
                        <div class="min-w-0">
                            <div class="mb-1 flex flex-wrap items-center gap-1.5">
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-[9px] font-black uppercase tracking-wider {{ $statusBadge }}">
                                    {{ $santri->labelStatus() }}
                                </span>
                                <span
                                    class="rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-[9px] font-bold text-emerald-50">
                                    {{ \App\Support\Jenjang::label($santri->jenjang_pendidikan) ?: 'Jenjang Umum' }}
                                </span>
                                <span
                                    class="rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-[9px] font-bold text-emerald-50">
                                    Kelas {{ $santri->kelas ?: '-' }}
                                </span>
                                @if ($santri->kamar)
                                    <span
                                        class="rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-[9px] font-bold text-emerald-50">
                                        Kamar {{ $santri->kamar }}
                                    </span>
                                @endif
                            </div>
                            <h2 class="truncate text-xl font-black leading-tight sm:text-3xl">{{ $santri->nama_lengkap }}</h2>
                            <p class="mt-1 text-[10px] font-semibold text-emerald-100/75 sm:text-xs">
                                @if ($santri->nomor_induk) NI {{ $santri->nomor_induk }} · @endif
                                Wali {{ $santri->nama_wali ?: (auth()->user()->name ?? '-') }}
                                @if ($santri->kelasModel?->waliKelas) · Wali Kelas {{ $santri->kelasModel->waliKelas->nama }} @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($santri->non_aktif)
                            <span
                                class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-300/30 bg-indigo-400/20 px-3.5 py-2 text-[10px] font-black text-indigo-50 sm:text-[11px]">
                                <i class="fa-solid fa-clock-rotate-left"></i> Mode Riwayat
                            </span>
                            <a href="{{ route('portal.dokumen.index') }}"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2 text-[10px] font-bold text-white transition hover:bg-white/20 sm:text-[11px]">
                                <i class="fa-solid fa-folder-open"></i> Dokumen Kelulusan
                            </a>
                        @else
                            <a href="{{ route('portal.pengajuan.index') }}"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2 text-[10px] font-bold text-white transition hover:bg-white/20 sm:text-[11px]">
                                <i class="fa-solid fa-pen-to-square"></i> Ajukan Perubahan Data
                            </a>
                            <a href="{{ route('portal.izin.index') }}"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-400 px-3.5 py-2 text-[10px] font-black text-emerald-950 shadow-sm transition hover:bg-emerald-300 sm:text-[11px]">
                                <i class="fa-solid fa-plane-departure"></i> Ajukan Izin Pulang
                            </a>
                        @endif
                        <a href="{{ route('portal.kegiatan.index', ['anak' => $santri->id]) }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2 text-[10px] font-bold text-white transition hover:bg-white/20 sm:text-[11px]">
                            <i class="fa-solid fa-person-running"></i> Kegiatan Anak
                        </a>
                        <a href="{{ route('portal.dashboard') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2 text-[10px] font-bold text-white transition hover:bg-white/20 sm:text-[11px]">
                            <i class="fa-solid fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </div>

                @if ($anakList->count() > 1)
                    <div class="flex flex-wrap items-center gap-2 border-t border-white/10 pt-3">
                        <span class="text-[9px] font-black uppercase tracking-wider text-emerald-200/70">Anak lain:</span>
                        @foreach ($anakList as $lain)
                            @if ($lain->id !== $santri->id)
                                <a href="{{ route('portal.anak.show', $lain) }}"
                                    class="rounded-xl border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold text-emerald-50 transition hover:bg-white/20">
                                    {{ $lain->nama_lengkap }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif

                @if ($santri->non_aktif)
                    <p class="rounded-xl border border-indigo-300/20 bg-indigo-400/10 px-3 py-2 text-[10px] leading-relaxed text-indigo-50">
                        <i class="fa-solid fa-clock-rotate-left mr-1"></i>
                        Status anak Anda saat ini <b>{{ $santri->labelStatus() }}</b>. Seluruh data di halaman ini menjadi
                        <b>riwayat</b> dan hanya dapat dibaca/diunduh. Akun wali tetap aktif untuk mengakses riwayat anak.
                    </p>
                @else
                    <p class="rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-[10px] leading-relaxed text-emerald-50/75">
                        <i class="fa-solid fa-lock mr-1 text-emerald-200/80"></i>
                        Halaman ini hanya-baca. Perubahan data harus diajukan ke Admin Jenjang melalui tombol di atas.
                    </p>
                @endif
            </div>
        </div>

        {{-- TAB --}}
        <div x-data="{ tab: 'ringkasan' }" class="space-y-4">
            @if ($santri->catatanGuru->isNotEmpty())
                @php $catatanTerbaru = $santri->catatanGuru->first(); @endphp
                <div
                    class="flex flex-col gap-3 rounded-2xl border border-sky-200 bg-gradient-to-br from-sky-50 to-white p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-sky-600 text-sm text-white shadow-sm">
                            <i class="fa-solid fa-comment-dots"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-black text-sky-900">
                                {{ $santri->catatanGuru->count() }} catatan dari guru untuk ananda
                            </p>
                            <p class="mt-0.5 line-clamp-2 text-[10px] leading-relaxed text-sky-700">
                                Terbaru: <b>{{ $catatanTerbaru->judul }}</b> · {{ $catatanTerbaru->tanggal?->translatedFormat('d M Y') }}
                                oleh {{ $catatanTerbaru->guru?->nama ?? 'Guru' }}
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="tab = 'catatan'"
                        class="portal-tap shrink-0 self-start rounded-xl bg-sky-600 px-3.5 py-2 text-[10px] font-black text-white transition hover:bg-sky-700 active:scale-95 sm:self-auto">
                        Baca Catatan
                    </button>
                </div>
            @endif

            <div
                class="nav-scroll sticky top-14 z-20 flex gap-1.5 overflow-x-auto rounded-2xl border border-slate-200/80 bg-white/95 p-1.5 shadow-sm backdrop-blur-xl sm:top-16">
                @foreach ($tabItems as $kunci => $itemTab)
                    <button type="button" @click="tab = '{{ $kunci }}'"
                        :class="tab === '{{ $kunci }}' ? 'bg-emerald-700 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                        class="portal-tap inline-flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-2 text-[10px] font-bold transition active:scale-95 sm:text-[11px]">
                        <i class="fa-solid {{ $itemTab['ikon'] }} text-[10px]"></i>
                        {{ $itemTab['label'] }}
                    </button>
                @endforeach
            </div>

            {{-- RINGKASAN --}}
            <div x-show="tab === 'ringkasan'" class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                <div class="{{ $card }} lg:col-span-2">
                    <div class="mb-4 flex items-center gap-2.5">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-100 text-emerald-700">
                            <i class="fa-solid fa-id-card-clip"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-black text-slate-900">Profil Santri</h3>
                            <p class="text-[10px] text-slate-400">Data identitas ananda di pesantren.</p>
                        </div>
                    </div>
                    <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="{{ $box }}"><dt class="{{ $label }}">Nama Lengkap</dt><dd class="mt-0.5 text-xs font-bold text-slate-800">{{ $santri->nama_lengkap }}</dd></div>
                        <div class="{{ $box }}"><dt class="{{ $label }}">Nomor Induk</dt><dd class="mt-0.5 font-mono text-xs font-bold text-slate-800">{{ $santri->nomor_induk ?: '-' }}</dd></div>
                        <div class="{{ $box }}"><dt class="{{ $label }}">Jenjang</dt><dd class="mt-0.5 text-xs font-bold text-slate-800">{{ \App\Support\Jenjang::label($santri->jenjang_pendidikan) ?: '-' }}</dd></div>
                        <div class="{{ $box }}"><dt class="{{ $label }}">Kelas / Kamar</dt><dd class="mt-0.5 text-xs font-bold text-slate-800">{{ $santri->kelas ?: '-' }} / {{ $santri->kamar ?: '-' }}</dd></div>
                        <div class="{{ $box }}"><dt class="{{ $label }}">Wali Kelas</dt><dd class="mt-0.5 text-xs font-bold text-slate-800">{{ $santri->kelasModel?->waliKelas?->nama ?? 'Belum ditentukan' }}</dd></div>
                        <div class="{{ $box }}"><dt class="{{ $label }}">Nama Wali</dt><dd class="mt-0.5 text-xs font-bold text-slate-800">{{ $santri->nama_wali ?: '-' }}</dd></div>
                        <div class="{{ $box }} sm:col-span-2"><dt class="{{ $label }}">Alamat</dt><dd class="mt-0.5 text-xs font-medium leading-relaxed text-slate-700">{{ $santri->alamat ?: '-' }}</dd></div>
                        @if ($santri->alumni)
                            <div class="{{ $box }}"><dt class="{{ $label }}">Tahun Lulus</dt><dd class="mt-0.5 text-xs font-bold text-slate-800">{{ $santri->alumni->tahun_lulus ?: '-' }}</dd></div>
                            <div class="{{ $box }}"><dt class="{{ $label }}">Nomor Ijazah</dt><dd class="mt-0.5 font-mono text-xs font-bold text-slate-800">{{ $santri->alumni->nomor_ijazah ?: '-' }}</dd></div>
                        @endif
                    </dl>
                </div>

                <div class="{{ $card }}">
                    <div class="mb-4 flex items-center gap-2.5">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-amber-100 text-amber-600">
                            <i class="fa-solid fa-bolt"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-black text-slate-900">Ringkasan Cepat</h3>
                            <p class="text-[10px] text-slate-400">Rekap aktivitas ananda.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-3.5">
                            <p class="text-[9px] font-black uppercase tracking-wider text-emerald-600/80">
                                <i class="fa-solid fa-book-quran mr-1"></i> Hafalan
                            </p>
                            <p class="mt-1 text-xl font-black text-emerald-800">{{ $santri->hafalan->count() }}</p>
                        </div>
                        <div class="rounded-2xl border border-sky-100 bg-sky-50/70 p-3.5">
                            <p class="text-[9px] font-black uppercase tracking-wider text-sky-600/80">
                                <i class="fa-solid fa-clipboard-check mr-1"></i> Presensi
                            </p>
                            <p class="mt-1 text-xl font-black text-sky-800">{{ $santri->absensi->count() }}</p>
                        </div>
                        <div class="rounded-2xl border border-rose-100 bg-rose-50/70 p-3.5">
                            <p class="text-[9px] font-black uppercase tracking-wider text-rose-600/80">
                                <i class="fa-solid fa-triangle-exclamation mr-1"></i> Pelanggaran
                            </p>
                            <p class="mt-1 text-xl font-black text-rose-800">{{ $santri->pelanggaran->count() }}</p>
                        </div>
                        <div class="rounded-2xl border border-sky-100 bg-sky-50/70 p-3.5">
                            <p class="text-[9px] font-black uppercase tracking-wider text-sky-600/80">
                                <i class="fa-solid fa-comment-dots mr-1"></i> Catatan Guru
                            </p>
                            <p class="mt-1 text-xl font-black text-sky-800">{{ $santri->catatanGuru->count() }}</p>
                        </div>
                        <div class="col-span-2 flex items-center justify-between rounded-2xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-3.5">
                            <span class="text-[10px] font-black uppercase tracking-wider text-amber-700">
                                <i class="fa-solid fa-file-lines mr-1"></i> Nilai Terbit
                            </span>
                            <span class="text-2xl font-black text-amber-800">{{ $santri->nilai->count() }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- CATATAN GURU --}}
            <div x-show="tab === 'catatan'" x-cloak class="{{ $card }}">
                <div class="mb-4 flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-black text-slate-900">
                            <i class="fa-solid fa-comment-dots mr-1.5 text-sky-600"></i> Catatan Guru
                        </h3>
                        <p class="mt-0.5 text-[10px] text-slate-400">
                            Catatan perkembangan ananda yang dikirim guru melalui portal guru.
                        </p>
                    </div>
                    <span class="self-start rounded-full bg-sky-100 px-3 py-1 text-[10px] font-black text-sky-700 sm:self-auto">
                        {{ $santri->catatanGuru->count() }} catatan
                    </span>
                </div>

                @forelse ($santri->catatanGuru as $c)
                    <article class="mb-3 rounded-2xl border border-slate-200 bg-slate-50/60 p-4 last:mb-0">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[9px] font-black text-emerald-700">
                                    {{ $c->labelKategori() }}
                                </span>
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[9px] font-bold text-slate-500">
                                    {{ $c->guru?->nama ?? 'Guru' }}
                                </span>
                            </div>
                            <span class="text-[10px] font-semibold text-slate-400">
                                <i class="fa-regular fa-calendar mr-1"></i>{{ $c->tanggal?->translatedFormat('d M Y') }}
                            </span>
                        </div>
                        <h4 class="mt-2 text-xs font-black text-slate-900">{{ $c->judul }}</h4>
                        <p class="mt-1.5 whitespace-pre-line text-[11px] leading-relaxed text-slate-600">{{ $c->isi }}</p>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center text-[11px] text-slate-400">
                        <i class="fa-regular fa-comment-dots mr-1"></i>
                        Belum ada catatan dari guru untuk ananda.
                    </div>
                @endforelse
            </div>

            {{-- NILAI --}}
            <div x-show="tab === 'nilai'" x-cloak class="{{ $card }}">
                <h3 class="mb-3 text-sm font-black text-slate-900">Nilai Santri</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="bg-slate-50 text-[10px] uppercase tracking-wider text-slate-400">
                                <th class="px-3 py-2.5 font-extrabold">Mata Pelajaran</th>
                                <th class="px-3 py-2.5 font-extrabold">Tahun / Semester</th>
                                <th class="px-3 py-2.5 font-extrabold">Nilai</th>
                                <th class="px-3 py-2.5 font-extrabold">Predikat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($santri->nilai as $n)
                                <tr>
                                    <td class="px-3 py-2.5">
                                        <p class="font-bold text-slate-700">{{ $n->mataPelajaran?->nama ?? '-' }}</p>
                                        @if ($n->mataPelajaran?->guru)
                                            <p class="text-[10px] text-slate-400">Guru: {{ $n->mataPelajaran->guru->nama }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-500">{{ $n->tahun_ajaran ?: '-' }} · Semester {{ $n->semester ?: '-' }}</td>
                                    <td class="px-3 py-2.5 font-black text-emerald-700">{{ $n->nilai !== null ? rtrim(rtrim(number_format((float) $n->nilai, 2, ',', '.'), '0'), ',') : '-' }}</td>
                                    <td class="px-3 py-2.5 text-slate-500">{{ $n->predikat ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-3 py-8 text-center text-[11px] text-slate-400">Belum ada nilai.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- TRANSKRIP PDF --}}
            <div x-show="tab === 'transkrip'" x-cloak class="{{ $card }}">
                <div class="mb-4 flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-black text-slate-900">
                            <i class="fa-solid fa-file-pdf mr-1.5 text-emerald-600"></i> Transkrip Nilai (PDF)
                        </h3>
                        <p class="mt-0.5 text-[10px] text-slate-400">
                            Transkrip resmi yang sudah diterbitkan admin jenjang untuk ananda.
                        </p>
                    </div>
                    <span class="self-start rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-black text-emerald-700 sm:self-auto">
                        {{ $santri->dokumenNilai->count() }} dokumen
                    </span>
                </div>

                @if ($santri->dokumenNilai->isEmpty())
                    <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center text-[11px] text-slate-400">
                        <i class="fa-solid fa-folder-open mr-1"></i>
                        Belum ada transkrip PDF yang diterbitkan untuk ananda.
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach ($santri->dokumenNilai as $dok)
                            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-black uppercase tracking-wider text-emerald-600">
                                            <i class="fa-solid fa-file-pdf mr-1"></i> Transkrip Nilai
                                        </p>
                                        <p class="mt-0.5 text-xs font-black text-slate-800">{{ $dok->judul }}</p>
                                        <p class="mt-0.5 text-[10px] text-slate-500">
                                            {{ $dok->tahun_ajaran }} · Semester
                                            {{ \App\Support\Akademik::labelSemester($dok->semester) }}
                                            @if ($dok->kelas) · Kelas {{ $dok->kelas }} @endif
                                            · {{ $dok->ukuranManusia() }}
                                        </p>
                                        <p class="mt-0.5 text-[10px] text-slate-400">
                                            {{ $dok->file_name }}
                                            · Diterbitkan
                                            {{ ($dok->published_at ?? $dok->created_at)?->translatedFormat('d M Y') }}
                                            @if ($dok->pengunggah) · oleh {{ $dok->pengunggah->name }} @endif
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                                        <a href="{{ route('portal.nilai.dokumen', $dok) }}" target="_blank" rel="noopener"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[10px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700">
                                            <i class="fa-solid fa-up-right-from-square"></i> Buka
                                        </a>
                                        <a href="{{ route('portal.nilai.dokumen.unduh', $dok) }}"
                                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                            <i class="fa-solid fa-download"></i> Unduh PDF
                                        </a>
                                    </div>
                                </div>

                                <details class="mt-3 rounded-xl border border-slate-200 bg-white">
                                    <summary class="cursor-pointer px-3 py-2 text-[10px] font-black uppercase tracking-wider text-emerald-700 marker:content-none">
                                        <i class="fa-solid fa-eye mr-1"></i> Pratinjau PDF
                                    </summary>
                                    <div class="border-t border-slate-100 p-2">
                                        <div class="overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                                            <iframe src="{{ route('portal.nilai.dokumen', $dok) }}#toolbar=1&navpanes=0&view=FitH"
                                                title="Transkrip PDF {{ $dok->judul }}"
                                                loading="lazy"
                                                class="h-[420px] w-full sm:h-[560px]"></iframe>
                                        </div>
                                        <p class="mt-1.5 px-1 text-[10px] text-slate-400">
                                            Jika pratinjau tidak muncul di perangkat Anda, gunakan tombol
                                            <b>Buka</b> atau <b>Unduh PDF</b>.
                                        </p>
                                    </div>
                                </details>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- TUGAS & PRESTASI --}}
            <div x-show="tab === 'tugas'" x-cloak class="{{ $card }}">
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div>
                        <h3 class="mb-3 text-sm font-black text-slate-900">Tugas Harian</h3>
                        <div class="space-y-2">
                            @forelse ($santri->tugasHarian as $t)
                                @php $selesai = $t->label === \App\Support\TugasHarian::SELESAI; @endphp
                                <div class="flex items-start gap-2.5 rounded-2xl border {{ $selesai ? 'border-emerald-200 bg-emerald-50/60' : 'border-slate-200 bg-slate-50/60' }} p-3">
                                    <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-lg border-2 {{ $selesai ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent' }}">
                                        <i class="fa-solid fa-check text-[9px]"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-bold {{ $selesai ? 'text-emerald-800 line-through decoration-emerald-400' : 'text-slate-800' }}">{{ $t->judul }}</p>
                                        <p class="text-[10px] text-slate-400">{{ $t->created_at?->translatedFormat('d M Y') }} · {{ \App\Support\TugasHarian::labelStatus($t->label) }}</p>
                                        @if ($t->deskripsi)<p class="mt-0.5 text-[10px] text-slate-600">{{ $t->deskripsi }}</p>@endif
                                        @if ($t->punyaBerkas())
                                            <a href="{{ $t->urlBerkas() }}" target="_blank" rel="noopener"
                                                class="mt-1 inline-flex items-center gap-1 rounded-md border border-violet-200 bg-white px-2 py-0.5 text-[10px] font-bold text-violet-700 hover:bg-violet-50">
                                                <i class="fa-solid fa-paperclip"></i> {{ $t->namaBerkas() }}
                                                <span class="text-slate-400">({{ $t->ukuranBerkasManusia() }})</span>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="py-6 text-center text-[11px] text-slate-400">Belum ada tugas harian.</p>
                            @endforelse
                        </div>
                    </div>
                    <div>
                        <h3 class="mb-3 text-sm font-black text-slate-900">Prestasi</h3>
                        <div class="space-y-2">
                            @forelse ($santri->prestasi as $p)
                                <div class="rounded-2xl border border-amber-100 bg-amber-50/60 p-3">
                                    <p class="text-[9px] font-black uppercase tracking-wider text-amber-700">{{ $p->label ?: 'Prestasi' }} · {{ $p->tingkat }}</p>
                                    <p class="mt-0.5 text-[11px] font-bold text-slate-800">{{ $p->judul }}</p>
                                    <p class="text-[10px] text-slate-500">{{ $p->kategori }} · {{ $p->wilayah }} · {{ $p->tahun }}</p>
                                    @if ($p->deskripsi)<p class="mt-0.5 text-[10px] text-slate-600">{{ $p->deskripsi }}</p>@endif
                                </div>
                            @empty
                                <p class="py-6 text-center text-[11px] text-slate-400">Belum ada prestasi.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- HAFALAN --}}
            <div x-show="tab === 'hafalan'" x-cloak class="{{ $card }}">
                <h3 class="mb-3 text-sm font-black text-slate-900">Hafalan / Setoran</h3>
                <div class="space-y-2">
                    @forelse ($santri->hafalan as $h)
                        <div class="{{ $box }}">
                            <p class="text-[11px] font-bold text-slate-800">{{ $h->labelJenis() }} · {{ $h->surat ?: '-' }} {{ $h->ayat ? 'ayat '.$h->ayat : '' }} {{ $h->juz ? '· Juz '.$h->juz : '' }}</p>
                            <p class="text-[10px] text-slate-400">{{ $h->tanggal?->translatedFormat('d M Y') }} @if ($h->nilai !== null) · Nilai {{ $h->nilai }} @endif @if ($h->predikat) · {{ $h->predikat }} @endif</p>
                            @if ($h->catatan)<p class="mt-0.5 text-[10px] text-slate-500">{{ $h->catatan }}</p>@endif
                        </div>
                    @empty
                        <p class="py-6 text-center text-[11px] text-slate-400">Belum ada catatan hafalan.</p>
                    @endforelse
                </div>
            </div>

            {{-- PRESENSI --}}
            <div x-show="tab === 'presensi'" x-cloak class="{{ $card }}">
                <h3 class="mb-3 text-sm font-black text-slate-900">Presensi Kegiatan</h3>
                <div class="mb-4 flex flex-wrap gap-2">
                    @foreach (['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'] as $kunci => $teks)
                        <span class="rounded-xl bg-slate-100 px-3 py-1.5 text-[10px] font-bold text-slate-600">{{ $teks }}: {{ $presensi->get($kunci)?->count() ?? 0 }}</span>
                    @endforeach
                </div>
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
                            @forelse ($santri->absensi as $ab)
                                <tr>
                                    <td class="px-3 py-2.5 text-slate-500">{{ $ab->tanggal?->translatedFormat('d M Y') ?? '-' }}</td>
                                    <td class="px-3 py-2.5 font-bold text-slate-700">{{ $ab->jenis_kegiatan ?? '-' }}</td>
                                    <td class="px-3 py-2.5 text-slate-600">{{ ucfirst($ab->status_kehadiran ?? '-') }}</td>
                                    <td class="px-3 py-2.5 text-slate-500">{{ $ab->keterangan ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-3 py-8 text-center text-[11px] text-slate-400">Belum ada presensi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- PELANGGARAN --}}
            <div x-show="tab === 'pelanggaran'" x-cloak class="{{ $card }}">
                <h3 class="mb-3 text-sm font-black text-slate-900">Riwayat Pelanggaran</h3>
                <div class="space-y-2">
                    @forelse ($santri->pelanggaran as $pel)
                        <div class="rounded-2xl border border-rose-100 bg-rose-50/50 p-3.5">
                            <p class="text-[11px] font-bold text-slate-800">{{ $pel->jenis }} <span class="ml-1 rounded-full bg-rose-100 px-2 py-0.5 text-[9px] font-black text-rose-700">{{ $pel->poin }} poin</span></p>
                            <p class="text-[10px] text-slate-400">{{ $pel->tanggal?->translatedFormat('d M Y') }}</p>
                            @if ($pel->deskripsi)<p class="mt-0.5 text-[10px] text-slate-600">{{ $pel->deskripsi }}</p>@endif
                            @if ($pel->tindakan)<p class="mt-0.5 text-[10px] text-emerald-600">Tindakan: {{ $pel->tindakan }}</p>@endif
                        </div>
                    @empty
                        <p class="py-6 text-center text-[11px] text-slate-400">Tidak ada catatan pelanggaran.</p>
                    @endforelse
                </div>
            </div>

            {{-- IZIN --}}
            <div x-show="tab === 'izin'" x-cloak class="{{ $card }}">
                <h3 class="mb-3 text-sm font-black text-slate-900">Izin Pulang</h3>
                <div class="space-y-2">
                    @forelse ($santri->izin as $iz)
                        <div class="{{ $box }}">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-lg border px-2 py-0.5 text-[10px] font-black uppercase {{ $iz->kelasStatus() }}">{{ $iz->labelStatus() }}</span>
                                <span class="text-[10px] text-slate-400">{{ $iz->tanggal_pulang?->translatedFormat('d M') }} – {{ $iz->tanggal_kembali?->translatedFormat('d M Y') }}</span>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-600">{{ $iz->alasan }}</p>
                            @if ($iz->alasan_penolakan)<p class="mt-1 text-[10px] text-rose-600">Ditolak: {{ $iz->alasan_penolakan }}</p>@endif
                        </div>
                    @empty
                        <p class="py-6 text-center text-[11px] text-slate-400">Belum ada izin.</p>
                    @endforelse
                </div>
            </div>

            {{-- RIWAYAT KELAS --}}
            <div x-show="tab === 'riwayat'" x-cloak class="{{ $card }}">
                <h3 class="mb-3 text-sm font-black text-slate-900">Riwayat Kelas &amp; Jenjang</h3>
                <div class="space-y-2">
                    @forelse ($santri->riwayatKelas as $r)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-slate-100 bg-slate-50/60 px-3.5 py-2.5">
                            <div>
                                <p class="text-[11px] font-bold text-slate-800">
                                    {{ \App\Support\Jenjang::label($r->jenjang) }} · {{ $r->kelas ?: '-' }}
                                    @if ($r->kamar) · Kamar {{ $r->kamar }} @endif
                                </p>
                                <p class="text-[10px] text-slate-400">{{ $r->tahun_ajaran }} · Semester {{ $r->semester }}{{ $r->keterangan ? ' · '.$r->keterangan : '' }}</p>
                            </div>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-black text-slate-600">{{ $r->labelStatus() }}</span>
                        </div>
                    @empty
                        <p class="py-6 text-center text-[11px] text-slate-400">Belum ada riwayat kelas.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
