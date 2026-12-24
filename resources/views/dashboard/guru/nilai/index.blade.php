@extends('layouts.guru')

@section('title', 'Nilai Santri - Guru - Pondok Pesantren Babul Hasanah')

@use('App\Support\Akademik')
@use('App\Support\Jenjang')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6';
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:disabled:bg-slate-800';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $kodeJenjang = $jenjangInfo['kode'] ?? strtoupper((string) $jenjangSlug);
        $namaJenjang = $jenjangInfo['nama'] ?? Jenjang::label($jenjangSlug);
        $templateParams = array_filter([
            'kelas' => $filter['kelas'],
            'mata_pelajaran_id' => $filter['mapel_id'],
            'tahun_ajaran' => $filter['tahun'],
            'semester' => $filter['semester'],
        ], fn ($value) => $value !== null && $value !== '');
    @endphp

    <div class="space-y-6 pb-8">
        {{-- HERO --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-10 bottom-4 text-[150px] leading-none text-white/5">
                <i class="fa-solid fa-pen-to-square"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">
                                Modul Guru
                            </span>
                            <span
                                class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                {{ $filter['tahun'] }} · {{ Akademik::labelSemester($filter['semester']) }}
                            </span>
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Nilai Santri</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Input nilai tugas dan UTS untuk mata pelajaran yang Anda ampu. Nilai tersimpan sebagai
                            <span class="font-bold text-white">draft</span> dan nilai yang sudah terbit tidak dapat diubah.
                        </p>
                    </div>
                </div>

                <span
                    class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-[11px] font-bold text-white lg:self-center">
                    <i class="fa-solid fa-building-columns"></i> {{ $kodeJenjang }} · {{ $namaJenjang }}
                </span>
            </div>
        </section>

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mt-0.5 shrink-0 text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0 text-rose-600 dark:text-rose-400"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div
                class="space-y-1 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                @foreach ($errors->all() as $error)
                    <p class="flex items-start gap-2">
                        <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                        <span>{{ $error }}</span>
                    </p>
                @endforeach
            </div>
        @endif

        {{-- FILTER --}}
        <section class="{{ $card }}">
            <div class="mb-4 flex items-start gap-3">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-filter"></i>
                </span>
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Filter Nilai</h2>
                    <p class="mt-0.5 text-[10px] text-slate-400">Pilih kelas, mata pelajaran, tahun ajaran, dan semester.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('guru.nilai.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5 xl:items-end">
                <div>
                    <label for="filter-kelas" class="{{ $labelCls }}">Kelas</label>
                    <select id="filter-kelas" name="kelas" class="{{ $inputCls }}">
                        <option value="">Semua Kelas</option>
                        @foreach ($daftarKelas as $kelas)
                            <option value="{{ $kelas }}" @selected($filter['kelas'] === $kelas)>{{ $kelas }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="filter-mapel" class="{{ $labelCls }}">Mata Pelajaran</label>
                    <select id="filter-mapel" name="mata_pelajaran_id" class="{{ $inputCls }}">
                        <option value="">Semua / Pilih mata pelajaran</option>
                        @foreach ($daftarMapel as $mapel)
                            <option value="{{ $mapel->id }}" @selected((int) $filter['mapel_id'] === (int) $mapel->id)>
                                {{ $mapel->nama }}{{ $mapel->kode ? ' ('.$mapel->kode.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-tahun" class="{{ $labelCls }}">Tahun Ajaran</label>
                    <select id="filter-tahun" name="tahun_ajaran" class="{{ $inputCls }}">
                        @foreach ($filter['tahun_pilihan'] as $tahun)
                            <option value="{{ $tahun }}" @selected($filter['tahun'] === $tahun)>{{ $tahun }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-semester" class="{{ $labelCls }}">Semester</label>
                    <select id="filter-semester" name="semester" class="{{ $inputCls }}">
                        @foreach (Akademik::SEMESTER as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['semester'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 sm:col-span-2 xl:col-span-5">
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-800">
                        <i class="fa-solid fa-filter"></i> Terapkan Filter
                    </button>
                    <a href="{{ route('guru.nilai.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                        <i class="fa-solid fa-rotate-left"></i> Reset
                    </a>
                </div>
            </form>
        </section>

        {{-- TEMPLATE & IMPORT --}}
        <section class="{{ $card }}" x-data="{ panel: null }">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div class="flex items-start gap-3">
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400">
                        <i class="fa-solid fa-file-csv"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Impor Nilai Massal (CSV)</h2>
                        <p class="mt-0.5 max-w-2xl text-[10px] leading-relaxed text-slate-400">
                            Unduh template sesuai filter aktif, isi nilai tugas/UTS, lalu impor kembali. Semua nilai hasil
                            impor disimpan sebagai draft; nilai yang sudah terbit tidak ditimpa.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('guru.nilai.template', $templateParams) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-[11px] font-black text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid fa-download"></i> Unduh Template
                    </a>
                    <button type="button" @click="panel = panel === 'import' ? null : 'import'"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3.5 py-2 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                        <i class="fa-solid fa-cloud-arrow-up"></i> Impor CSV
                    </button>
                </div>
            </div>

            <form x-show="panel === 'import'" x-cloak x-transition method="POST"
                action="{{ route('guru.nilai.import') }}" enctype="multipart/form-data"
                class="mt-4 grid grid-cols-1 gap-3 rounded-2xl border border-sky-200 bg-sky-50/60 p-4 dark:border-sky-500/20 dark:bg-sky-500/10 sm:grid-cols-2 xl:grid-cols-5 xl:items-end">
                @csrf
                <div class="xl:col-span-2">
                    <label for="file-nilai" class="{{ $labelCls }}">Berkas CSV <span class="text-rose-500">*</span></label>
                    <input id="file-nilai" type="file" name="file_nilai" accept=".csv,.txt,text/csv" required
                        class="block w-full cursor-pointer rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-semibold text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-700 file:px-3 file:py-1.5 file:text-[10px] file:font-black file:text-white hover:file:bg-emerald-800 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                </div>
                <div>
                    <label for="import-tahun" class="{{ $labelCls }}">Tahun Ajaran</label>
                    <select id="import-tahun" name="tahun_ajaran" required class="{{ $inputCls }}">
                        @foreach ($filter['tahun_pilihan'] as $tahun)
                            <option value="{{ $tahun }}" @selected($filter['tahun'] === $tahun)>{{ $tahun }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="import-semester" class="{{ $labelCls }}">Semester</label>
                    <select id="import-semester" name="semester" required class="{{ $inputCls }}">
                        @foreach (Akademik::SEMESTER as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['semester'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="import-mode" class="{{ $labelCls }}">Mode Impor</label>
                    <select id="import-mode" name="mode" class="{{ $inputCls }}">
                        <option value="timpa">Timpa draft yang ada</option>
                        <option value="lewati">Lewati nilai yang sudah ada</option>
                    </select>
                </div>
                <div class="sm:col-span-2 xl:col-span-5">
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-sky-700">
                        <i class="fa-solid fa-upload"></i> Proses Impor
                    </button>
                    <p class="mt-2 text-[10px] text-slate-500 dark:text-slate-400">
                        Format kolom: <code class="font-mono">santri_id;nis;nama_santri;mata_pelajaran_id;kode_mapel;jenjang;kelas;tahun_ajaran;semester;nilai_tugas;nilai_uts;catatan</code>
                    </p>
                </div>
            </form>

            @if ($daftarMapel->isEmpty())
                <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-bold text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                    <i class="fa-solid fa-triangle-exclamation mr-1.5"></i>
                    Belum ada mata pelajaran yang dapat Anda kelola pada jenjang {{ $kodeJenjang }}. Hubungi admin apabila
                    penugasan mapel belum diatur.
                </div>
            @endif
        </section>

        @if ($mapelTerpilih)
            {{-- FORM NILAI PER SANTRI --}}
            <section class="{{ $card }}">
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex items-start gap-3">
                        <span
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <i class="fa-solid fa-table-list"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">
                                {{ $mapelTerpilih->nama }}
                                @if ($mapelTerpilih->kode)
                                    <span class="text-[11px] font-semibold text-slate-400">({{ $mapelTerpilih->kode }})</span>
                                @endif
                            </h2>
                            <p class="mt-0.5 text-[10px] text-slate-400">
                                {{ $filter['tahun'] }} · {{ Akademik::labelSemester($filter['semester']) }}
                                @if ($filter['kelas'] !== '')
                                    · Kelas {{ $filter['kelas'] }}
                                @endif
                                · {{ $santris->count() }} santri
                            </p>
                        </div>
                    </div>
                    <span
                        class="inline-flex w-fit items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-[10px] font-black text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                        <i class="fa-solid fa-lock"></i> Nilai terbit dikunci
                    </span>
                </div>

                @if ($santris->isEmpty())
                    <div class="rounded-2xl border border-dashed border-slate-200 px-5 py-10 text-center text-xs text-slate-400 dark:border-slate-700">
                        <i class="fa-solid fa-users-slash mb-2 block text-2xl text-emerald-200 dark:text-emerald-500/30"></i>
                        Tidak ada santri pada kelas/jenjang yang Anda kelola.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[820px] text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 text-[10px] font-black uppercase tracking-wider text-slate-400 dark:border-slate-800">
                                    <th class="px-3 py-3">Santri</th>
                                    <th class="px-3 py-3">Kelas</th>
                                    <th class="px-3 py-3">Nilai Tugas</th>
                                    <th class="px-3 py-3">Nilai UTS</th>
                                    <th class="px-3 py-3">Catatan</th>
                                    <th class="px-3 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($santris as $sri)
                                    @php
                                        $barisNilai = $nilaiMap->get($sri->id, ['tugas' => null, 'uts' => null]);
                                        $tugas = $barisNilai['tugas'] ?? null;
                                        $uts = $barisNilai['uts'] ?? null;
                                        $terbitTugas = $tugas?->status === 'published';
                                        $terbitUts = $uts?->status === 'published';
                                        $semuaTerbit = $terbitTugas && $terbitUts;
                                        $formId = 'form-nilai-'.$sri->id;
                                        $catatan = $tugas?->catatan ?? $uts?->catatan;
                                    @endphp
                                    <tr class="align-top">
                                        <td class="px-3 py-3">
                                            <form id="{{ $formId }}" method="POST" action="{{ route('guru.nilai.simpan') }}">
                                                @csrf
                                                <input type="hidden" name="santri_id" value="{{ $sri->id }}">
                                                <input type="hidden" name="mata_pelajaran_id" value="{{ $mapelTerpilih->id }}">
                                                <input type="hidden" name="kelas" value="{{ $sri->kelas }}">
                                                <input type="hidden" name="tahun_ajaran" value="{{ $filter['tahun'] }}">
                                                <input type="hidden" name="semester" value="{{ $filter['semester'] }}">
                                            </form>
                                            <p class="font-black text-slate-900 dark:text-white">{{ $sri->nama_lengkap }}</p>
                                            <p class="mt-0.5 text-[10px] font-semibold text-slate-400">
                                                NIS {{ $sri->nomor_induk ?? '-' }} · {{ Jenjang::label($sri->jenjang_pendidikan) }}
                                            </p>
                                        </td>
                                        <td class="px-3 py-3">
                                            <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                                {{ $sri->kelas }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-3">
                                            <input form="{{ $formId }}" type="number" name="nilai_tugas" min="0" max="100" step="0.01"
                                                value="{{ $tugas?->nilai }}" placeholder="0-100"
                                                class="{{ $inputCls }} w-28" @if ($terbitTugas) disabled @endif>
                                            <p class="mt-1 text-[9px] font-bold {{ $terbitTugas ? 'text-emerald-600 dark:text-emerald-300' : 'text-slate-400' }}">
                                                @if ($terbitTugas)
                                                    <i class="fa-solid fa-lock mr-1"></i>Terbit (terkunci)
                                                @elseif ($tugas)
                                                    Draft
                                                @else
                                                    Belum ada
                                                @endif
                                            </p>
                                        </td>
                                        <td class="px-3 py-3">
                                            <input form="{{ $formId }}" type="number" name="nilai_uts" min="0" max="100" step="0.01"
                                                value="{{ $uts?->nilai }}" placeholder="0-100"
                                                class="{{ $inputCls }} w-28" @if ($terbitUts) disabled @endif>
                                            <p class="mt-1 text-[9px] font-bold {{ $terbitUts ? 'text-emerald-600 dark:text-emerald-300' : 'text-slate-400' }}">
                                                @if ($terbitUts)
                                                    <i class="fa-solid fa-lock mr-1"></i>Terbit (terkunci)
                                                @elseif ($uts)
                                                    Draft
                                                @else
                                                    Belum ada
                                                @endif
                                            </p>
                                        </td>
                                        <td class="px-3 py-3">
                                            <input form="{{ $formId }}" type="text" name="catatan" maxlength="255"
                                                value="{{ $catatan }}" placeholder="Catatan singkat"
                                                class="{{ $inputCls }} min-w-[170px]" @if ($semuaTerbit) disabled @endif>
                                        </td>
                                        <td class="px-3 py-3 text-right">
                                            @if ($semuaTerbit)
                                                <span class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-2 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                                    <i class="fa-solid fa-lock"></i> Terkunci
                                                </span>
                                            @else
                                                <button form="{{ $formId }}" type="submit"
                                                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3.5 py-2 text-[10px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                                                    <i class="fa-solid fa-floppy-disk"></i> Simpan
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-3 text-[10px] leading-relaxed text-slate-400">
                        Kosongkan nilai lalu simpan untuk menghapus draft. Nilai yang sudah berstatus
                        <b class="text-emerald-600 dark:text-emerald-300">Terbit</b> tidak dapat diubah atau dihapus oleh guru.
                    </p>
                @endif
            </section>
        @else
            {{-- RIWAYAT NILAI --}}
            <section class="{{ $card }}">
                <div class="mb-4 flex items-start gap-3">
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Riwayat Nilai</h2>
                        <p class="mt-0.5 text-[10px] text-slate-400">
                            Pilih salah satu mata pelajaran di filter untuk mulai mengisi atau mengubah nilai.
                        </p>
                    </div>
                </div>

                @if ($riwayat->count() === 0)
                    <div class="rounded-2xl border border-dashed border-slate-200 px-5 py-10 text-center text-xs text-slate-400 dark:border-slate-700">
                        <i class="fa-solid fa-clipboard-list mb-2 block text-2xl text-emerald-200 dark:text-emerald-500/30"></i>
                        Belum ada nilai tugas/UTS pada filter ini.
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        @foreach ($riwayat as $nilai)
                            <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-800/40">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-black text-slate-900 dark:text-white">
                                            {{ $nilai->santri?->nama_lengkap ?? 'Santri' }}
                                        </p>
                                        <p class="mt-0.5 truncate text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                                            {{ $nilai->mataPelajaran?->nama ?? 'Mata pelajaran' }}
                                            · {{ Akademik::labelKategori($nilai->kategori) }}
                                        </p>
                                    </div>
                                    <span class="shrink-0 rounded-lg bg-emerald-50 px-2.5 py-1 text-sm font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                        {{ Akademik::formatNilai($nilai->nilai) }}
                                    </span>
                                </div>
                                <div class="mt-2 flex flex-wrap items-center gap-2 text-[10px] font-semibold text-slate-400">
                                    <span class="rounded-full border px-2 py-0.5 {{ $nilai->status === 'published' ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300' : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300' }}">
                                        {{ Akademik::labelStatus($nilai->status) }}
                                    </span>
                                    <span>{{ $nilai->kelas ?? '-' }} · {{ $nilai->tahun_ajaran }} · {{ Akademik::labelSemester($nilai->semester) }}</span>
                                </div>
                                @if (filled($nilai->catatan))
                                    <p class="mt-2 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                                        Catatan: {{ $nilai->catatan }}
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    @if (method_exists($riwayat, 'links'))
                        <div class="mt-4">{{ $riwayat->links() }}</div>
                    @endif
                @endif
            </section>
        @endif
    </div>
@endsection
