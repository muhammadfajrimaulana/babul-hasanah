@extends('layouts.guru')

@section('title', 'Detail Alumni')

@use('App\Support\Jenjang')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5';
        $label = 'text-[10px] font-black uppercase tracking-wider text-slate-400';
        $box = 'rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5 dark:border-slate-800 dark:bg-slate-800/40';
        $kodeJenjang = $jenjangInfo['kode'] ?? strtoupper((string) $jenjangSlug);
        $namaJenjang = $jenjangInfo['nama'] ?? Jenjang::label($jenjangSlug);
        $nama = $alumni->nama ?: ($santri?->nama_lengkap ?? 'Alumni');
        $foto = $alumni->foto_url;
        $inisial = collect(preg_split('/\s+/', trim($nama)))->filter()->take(2)
            ->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
    @endphp

    <div class="space-y-5">
        <a href="{{ route('guru.alumni.index') }}"
            class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 hover:underline dark:text-emerald-400">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke data alumni
        </a>

        {{-- HERO ALUMNI --}}
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-start gap-4">
                    <span class="relative grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-2xl bg-white/15 text-xl font-black ring-1 ring-white/20">
                        @if ($foto)
                            <img src="{{ $foto }}" alt="Foto {{ $nama }}" loading="lazy"
                                class="absolute inset-0 h-full w-full object-cover" onerror="this.style.display='none'">
                        @endif
                        <span>{{ $inisial ?: 'A' }}</span>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-2.5 py-1 text-[9px] font-black uppercase tracking-wider text-emerald-100">
                                Alumni
                            </span>
                            <span class="rounded-full border border-white/20 bg-white/10 px-2.5 py-1 text-[9px] font-black text-white">
                                {{ Jenjang::label($alumni->jenjang) ?: ($alumni->jenjang ?: $kodeJenjang) }}
                            </span>
                        </div>
                        <h1 class="mt-2 text-xl font-black leading-tight sm:text-2xl">{{ $nama }}</h1>
                        <p class="mt-1 text-[11px] text-emerald-50/80">
                            NISN {{ $alumni->nisn ?: ($santri?->nomor_induk ?: '-') }}
                            · Lulus {{ $alumni->tahun_lulus ?: '-' }}
                            @if ($alumni->nomor_ijazah)
                                · No. Ijazah {{ $alumni->nomor_ijazah }}
                            @endif
                        </p>
                    </div>
                </div>
                <span class="inline-flex shrink-0 items-center gap-1.5 self-start rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-[10px] font-bold text-white sm:self-center">
                    <i class="fa-solid fa-eye"></i> Hanya baca
                </span>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
            {{-- DATA ALUMNI --}}
            <section class="{{ $card }} xl:col-span-2">
                <div class="mb-4 flex items-start gap-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid fa-id-card"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Data Alumni</h2>
                        <p class="mt-0.5 text-[10px] text-slate-400">Identitas dan kegiatan setelah lulus.</p>
                    </div>
                </div>

                <dl class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <div class="{{ $box }}">
                        <dt class="{{ $label }}">Nama Lengkap</dt>
                        <dd class="mt-0.5 text-xs font-bold text-slate-800 dark:text-slate-100">{{ $nama }}</dd>
                    </div>
                    <div class="{{ $box }}">
                        <dt class="{{ $label }}">Jenis Kelamin</dt>
                        <dd class="mt-0.5 text-xs font-bold text-slate-800 dark:text-slate-100">
                            {{ $alumni->jenis_kelamin === 'L' ? 'Laki-laki' : ($alumni->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
                        </dd>
                    </div>
                    <div class="{{ $box }}">
                        <dt class="{{ $label }}">NISN / Nomor Induk</dt>
                        <dd class="mt-0.5 font-mono text-xs font-bold text-slate-800 dark:text-slate-100">{{ $alumni->nisn ?: ($santri?->nomor_induk ?: '-') }}</dd>
                    </div>
                    <div class="{{ $box }}">
                        <dt class="{{ $label }}">Nomor Ijazah</dt>
                        <dd class="mt-0.5 font-mono text-xs font-bold text-slate-800 dark:text-slate-100">{{ $alumni->nomor_ijazah ?: '-' }}</dd>
                    </div>
                    <div class="{{ $box }}">
                        <dt class="{{ $label }}">Tahun Masuk</dt>
                        <dd class="mt-0.5 text-xs font-bold text-slate-800 dark:text-slate-100">{{ $alumni->tahun_masuk ?: '-' }}</dd>
                    </div>
                    <div class="{{ $box }}">
                        <dt class="{{ $label }}">Tahun Lulus</dt>
                        <dd class="mt-0.5 text-xs font-bold text-slate-800 dark:text-slate-100">{{ $alumni->tahun_lulus ?: '-' }}</dd>
                    </div>
                    <div class="{{ $box }}">
                        <dt class="{{ $label }}">Jenjang</dt>
                        <dd class="mt-0.5 text-xs font-bold text-slate-800 dark:text-slate-100">{{ Jenjang::label($alumni->jenjang) ?: ($alumni->jenjang ?: '-') }}</dd>
                    </div>
                    <div class="{{ $box }}">
                        <dt class="{{ $label }}">Kegiatan Saat Ini</dt>
                        <dd class="mt-0.5 text-xs font-bold text-slate-800 dark:text-slate-100">{{ $alumni->kegiatan ?: '-' }}</dd>
                    </div>
                    <div class="{{ $box }}">
                        <dt class="{{ $label }}">Instansi / Kampus / Tempat Kerja</dt>
                        <dd class="mt-0.5 text-xs font-bold text-slate-800 dark:text-slate-100">{{ $alumni->instansi ?: '-' }}</dd>
                    </div>
                    <div class="{{ $box }}">
                        <dt class="{{ $label }}">Pekerjaan / Jabatan</dt>
                        <dd class="mt-0.5 text-xs font-bold text-slate-800 dark:text-slate-100">{{ $alumni->pekerjaan ?: '-' }}</dd>
                    </div>
                    <div class="{{ $box }}">
                        <dt class="{{ $label }}">No. HP</dt>
                        <dd class="mt-0.5 text-xs font-bold text-slate-800 dark:text-slate-100">{{ $alumni->no_hp ?: '-' }}</dd>
                    </div>
                    <div class="{{ $box }}">
                        <dt class="{{ $label }}">Email</dt>
                        <dd class="mt-0.5 break-all text-xs font-bold text-slate-800 dark:text-slate-100">{{ $alumni->email ?: '-' }}</dd>
                    </div>
                    <div class="{{ $box }} sm:col-span-2">
                        <dt class="{{ $label }}">Alamat</dt>
                        <dd class="mt-0.5 text-[11px] font-medium leading-relaxed text-slate-700 dark:text-slate-200">{{ $alumni->alamat ?: '-' }}</dd>
                    </div>
                    @if ($alumni->testimoni)
                        <div class="{{ $box }} sm:col-span-2">
                            <dt class="{{ $label }}">Testimoni</dt>
                            <dd class="mt-0.5 whitespace-pre-line text-[11px] leading-relaxed text-slate-700 dark:text-slate-200">{{ $alumni->testimoni }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            <div class="space-y-4">
                {{-- TRACER STUDY --}}
                <section class="{{ $card }}">
                    <div class="mb-4 flex items-start gap-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300">
                            <i class="fa-solid fa-route"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Tracer Study</h2>
                            <p class="mt-0.5 text-[10px] text-slate-400">Data pelacakan alumni.</p>
                        </div>
                    </div>
                    @if ($alumni->tracer)
                        <dl class="space-y-2">
                            <div class="flex items-start justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5 dark:bg-slate-800/50">
                                <dt class="text-[10px] font-bold text-slate-500 dark:text-slate-400">Kegiatan</dt>
                                <dd class="text-right text-[11px] font-black text-slate-800 dark:text-slate-100">{{ $alumni->tracer->kegiatan ?: '-' }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5 dark:bg-slate-800/50">
                                <dt class="text-[10px] font-bold text-slate-500 dark:text-slate-400">Instansi</dt>
                                <dd class="text-right text-[11px] font-black text-slate-800 dark:text-slate-100">{{ $alumni->tracer->instansi ?: '-' }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5 dark:bg-slate-800/50">
                                <dt class="text-[10px] font-bold text-slate-500 dark:text-slate-400">Tahun Mulai</dt>
                                <dd class="text-right text-[11px] font-black text-slate-800 dark:text-slate-100">{{ $alumni->tracer->tahun_mulai ?: '-' }}</dd>
                            </div>
                            @if ($alumni->tracer->catatan)
                                <div class="rounded-xl bg-slate-50 px-3 py-2.5 dark:bg-slate-800/50">
                                    <dt class="text-[10px] font-bold text-slate-500 dark:text-slate-400">Catatan</dt>
                                    <dd class="mt-1 whitespace-pre-line text-[11px] leading-relaxed text-slate-700 dark:text-slate-200">{{ $alumni->tracer->catatan }}</dd>
                                </div>
                            @endif
                        </dl>
                    @else
                        <p class="rounded-2xl border border-dashed border-slate-200 px-4 py-6 text-center text-[11px] text-slate-400 dark:border-slate-700">
                            Alumni belum mengisi tracer study.
                        </p>
                    @endif
                </section>

                {{-- RINGKASAN --}}
                <section class="{{ $card }}">
                    <div class="mb-4 flex items-start gap-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                            <i class="fa-solid fa-chart-simple"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Ringkasan</h2>
                            <p class="mt-0.5 text-[10px] text-slate-400">Data akademik dan riwayat.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="rounded-2xl bg-emerald-50 p-3 dark:bg-emerald-500/10">
                            <p class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">Mata Pelajaran</p>
                            <p class="mt-0.5 text-xl font-black text-emerald-700 dark:text-emerald-300">{{ $nilaiAkhir->count() }}</p>
                        </div>
                        <div class="rounded-2xl bg-sky-50 p-3 dark:bg-sky-500/10">
                            <p class="text-[10px] font-semibold text-sky-700 dark:text-sky-300">Riwayat Kelas</p>
                            <p class="mt-0.5 text-xl font-black text-sky-700 dark:text-sky-300">{{ $riwayatKelas->count() }}</p>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        {{-- NILAI AKHIR --}}
        <section class="{{ $card }}">
            <div class="mb-4 flex items-start gap-3">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                    <i class="fa-solid fa-book-open"></i>
                </span>
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Ringkasan Nilai Terbit</h2>
                    <p class="mt-0.5 text-[10px] text-slate-400">Rata-rata nilai final per mata pelajaran.</p>
                </div>
            </div>

            @if ($nilaiAkhir->isEmpty())
                <p class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center text-[11px] text-slate-400 dark:border-slate-700">
                    Belum ada nilai terbit untuk alumni ini.
                </p>
            @else
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($nilaiAkhir as $baris)
                        <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-100 bg-slate-50/60 px-3.5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-black text-slate-800 dark:text-slate-100">{{ $baris['mapel'] }}</p>
                                <p class="mt-0.5 text-[10px] text-slate-400">{{ $baris['jumlah'] }} nilai</p>
                            </div>
                            <span class="rounded-xl bg-emerald-100 px-2.5 py-1 text-xs font-black text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                {{ rtrim(rtrim(number_format((float) $baris['rata'], 1, ',', '.'), '0'), ',') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- RIWAYAT KELAS --}}
        <section class="{{ $card }}">
            <div class="mb-4 flex items-start gap-3">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </span>
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Riwayat Kelas &amp; Jenjang</h2>
                    <p class="mt-0.5 text-[10px] text-slate-400">Perjalanan kelas alumni selama di pesantren.</p>
                </div>
            </div>

            @if ($riwayatKelas->isEmpty())
                <p class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center text-[11px] text-slate-400 dark:border-slate-700">
                    Belum ada riwayat kelas.
                </p>
            @else
                <div class="space-y-2">
                    @foreach ($riwayatKelas as $r)
                        <div class="flex flex-col gap-2 rounded-2xl border border-slate-100 bg-slate-50/60 px-3.5 py-3 dark:border-slate-800 dark:bg-slate-800/40 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-xs font-black text-slate-800 dark:text-slate-100">
                                    {{ Jenjang::label($r->jenjang) ?: ($r->jenjang ?: '-') }} · {{ $r->kelas ?: '-' }}
                                    @if ($r->kamar)
                                        <span class="font-semibold text-slate-400">· Kamar {{ $r->kamar }}</span>
                                    @endif
                                </p>
                                <p class="mt-0.5 text-[10px] text-slate-400">
                                    {{ $r->tahun_ajaran ?: '-' }} · Semester {{ $r->semester ?: '-' }}
                                    @if ($r->keterangan)
                                        · {{ $r->keterangan }}
                                    @endif
                                </p>
                            </div>
                            <span class="inline-flex shrink-0 self-start rounded-full bg-slate-100 px-2.5 py-0.5 text-[9px] font-black text-slate-600 dark:bg-slate-700 dark:text-slate-300 sm:self-center">
                                {{ $r->labelStatus() }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
