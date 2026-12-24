@extends('layouts.guru')

@section('title', 'Kelola Kelas')

@use('App\Support\Jenjang')
@use('App\Support\Akademik')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5';
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $kodeJenjang = $jenjangInfo['kode'] ?? strtoupper((string) $jenjangSlug);
        $namaJenjang = $jenjangInfo['nama'] ?? Jenjang::label($jenjangSlug);
    @endphp

    <div class="space-y-5">
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-12 -top-16 h-48 w-48 rounded-full bg-white/5 blur-2xl"></div>
            <div class="relative flex items-start gap-3.5">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20">
                    <i class="fa-solid fa-school"></i>
                </span>
                <div>
                    <p class="text-[10px] font-black uppercase tracking-wider text-emerald-200/80">{{ $kodeJenjang }} · {{ $namaJenjang }}</p>
                    <h1 class="mt-0.5 text-xl font-black sm:text-2xl">Kelola Kelas</h1>
                    <p class="mt-1 max-w-xl text-[11px] leading-relaxed text-emerald-50/80">
                        Tambah, ubah, dan rapikan kelas pada jenjang Anda. Kapasitas kelas {{ $kapasitas > 0 ? $kapasitas.' santri' : 'mengikuti pengaturan jenjang' }}.
                    </p>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
            @php
                $kartu = [
                    ['label' => 'Total Kelas', 'nilai' => $stats['total'], 'ikon' => 'fa-school', 'warna' => 'emerald'],
                    ['label' => 'Kelas Aktif', 'nilai' => $stats['aktif'], 'ikon' => 'fa-circle-check', 'warna' => 'sky'],
                    ['label' => 'Total Santri', 'nilai' => $stats['santri'], 'ikon' => 'fa-users', 'warna' => 'violet'],
                    ['label' => 'Kelas Kosong', 'nilai' => $stats['kosong'], 'ikon' => 'fa-door-open', 'warna' => 'amber'],
                ];
                $warna = [
                    'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300',
                    'sky' => 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300',
                    'violet' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300',
                    'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300',
                ];
            @endphp
            @foreach ($kartu as $k)
                <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400">{{ $k['label'] }}</p>
                            <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ number_format((int) $k['nilai'], 0, ',', '.') }}</p>
                        </div>
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl text-xs {{ $warna[$k['warna']] }}">
                            <i class="fa-solid {{ $k['ikon'] }}"></i>
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- FILTER TAHUN & FORM TAMBAH --}}
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
            <section class="{{ $card }} xl:sticky xl:top-24 xl:self-start">
                <div class="mb-4 flex items-start gap-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid fa-plus"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Tambah Kelas Baru</h2>
                        <p class="mt-0.5 text-[10px] text-slate-400">Kelas otomatis masuk jenjang {{ $kodeJenjang }}.</p>
                    </div>
                </div>

                <form action="{{ route('guru.kelas.store') }}" method="POST" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="{{ $labelCls }}" for="nama">Nama Kelas</label>
                        <input type="text" name="nama" id="nama" maxlength="50" required value="{{ old('nama') }}"
                            placeholder="Contoh: VII A" class="{{ $inputCls }}">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="{{ $labelCls }}" for="tingkat">Tingkat <span class="font-medium text-slate-400">(opsional)</span></label>
                            <input type="number" name="tingkat" id="tingkat" min="1" max="12" value="{{ old('tingkat') }}" placeholder="7" class="{{ $inputCls }}">
                        </div>
                        <div>
                            <label class="{{ $labelCls }}" for="tahun_ajaran">Tahun Ajaran</label>
                            <select name="tahun_ajaran" id="tahun_ajaran" required class="{{ $inputCls }}">
                                @foreach ($tahunPilihan as $tp)
                                    <option value="{{ $tp }}" @selected(old('tahun_ajaran', $tahun) === $tp)>{{ $tp }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="{{ $labelCls }}" for="wali_kelas_id">Wali Kelas <span class="font-medium text-slate-400">(opsional)</span></label>
                        <select name="wali_kelas_id" id="wali_kelas_id" class="{{ $inputCls }}">
                            <option value="">— Belum ditentukan —</option>
                            @foreach ($daftarGuru as $g)
                                <option value="{{ $g->id }}" @selected((string) old('wali_kelas_id') === (string) $g->id)>{{ $g->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-3 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 active:scale-[0.99]">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Kelas
                    </button>
                </form>
            </section>

            <div class="space-y-4 xl:col-span-2">
                <form method="GET" action="{{ route('guru.kelas.index') }}"
                    class="flex flex-col gap-2.5 rounded-3xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-end">
                    <div class="flex-1">
                        <label class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">Tampilkan Tahun Ajaran</label>
                        <select name="tahun_ajaran" class="{{ $inputCls }}">
                            @foreach ($tahunPilihan as $tp)
                                <option value="{{ $tp }}" @selected($tahun === $tp)>{{ $tp }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white hover:bg-emerald-800">
                        <i class="fa-solid fa-filter"></i> Tampilkan
                    </button>
                </form>

                @if ($kelasData->isEmpty())
                    <div class="{{ $card }} text-center">
                        <i class="fa-regular fa-folder-open mb-2 block text-3xl text-emerald-200 dark:text-emerald-500/30"></i>
                        <p class="text-sm font-black text-slate-900 dark:text-white">Belum ada kelas</p>
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Tambahkan kelas pertama melalui formulir di samping.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        @foreach ($kelasData as $row)
                            @php $kelasModel = $row['model']; @endphp
                            <div class="{{ $card }}" x-data="{ edit: false }">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex min-w-0 items-start gap-3">
                                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            <i class="fa-solid fa-users-rectangle"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <h3 class="truncate text-sm font-black text-slate-900 dark:text-white">{{ $row['nama'] }}</h3>
                                            <p class="mt-0.5 text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                                                {{ $row['tahun_ajaran'] }}
                                                @if ($row['tingkat']) · Tingkat {{ $row['tingkat'] }} @endif
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1.5">
                                        <button type="button" @click="edit = !edit" aria-label="Ubah kelas"
                                            class="grid h-8 w-8 place-items-center rounded-lg bg-sky-50 text-sky-600 transition hover:bg-sky-600 hover:text-white dark:bg-sky-500/10 dark:text-sky-300">
                                            <i class="fa-solid fa-pen text-[11px]"></i>
                                        </button>
                                        <form action="{{ route('guru.kelas.destroy', $kelasModel) }}" method="POST"
                                            onsubmit="return confirm('Hapus kelas {{ $row['nama'] }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="Hapus kelas"
                                                class="grid h-8 w-8 place-items-center rounded-lg bg-rose-50 text-rose-600 transition hover:bg-rose-600 hover:text-white dark:bg-rose-500/10 dark:text-rose-300">
                                                <i class="fa-solid fa-trash-can text-[11px]"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <div class="mt-3 space-y-2">
                                    <div class="flex items-center justify-between text-[10px] font-bold text-slate-500 dark:text-slate-400">
                                        <span>Wali: {{ $row['wali_nama'] }}</span>
                                        <span>{{ $row['santri_count'] }}{{ $row['kapasitas'] > 0 ? ' / '.$row['kapasitas'] : '' }} santri</span>
                                    </div>
                                    <div class="h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ $row['persen'] }}%"></div>
                                    </div>
                                </div>

                                <div x-show="edit" x-cloak class="mt-4 border-t border-slate-100 pt-4 dark:border-slate-800">
                                    <form action="{{ route('guru.kelas.update', $kelasModel) }}" method="POST" class="space-y-3">
                                        @csrf
                                        @method('PUT')
                                        <div>
                                            <label class="{{ $labelCls }}">Nama Kelas</label>
                                            <input type="text" name="nama" value="{{ $kelasModel->nama }}" required maxlength="50"
                                                class="{{ $inputCls }}">
                                            @if ($row['santri_count'] > 0)
                                                <p class="mt-1 text-[9px] text-amber-600">Nama dan tahun tidak dapat diubah karena kelas masih berisi santri.</p>
                                            @endif
                                        </div>
                                        <div class="grid grid-cols-2 gap-2.5">
                                            <div>
                                                <label class="{{ $labelCls }}">Tingkat</label>
                                                <input type="number" name="tingkat" min="1" max="12" value="{{ $kelasModel->tingkat }}" class="{{ $inputCls }}">
                                            </div>
                                            <div>
                                                <label class="{{ $labelCls }}">Tahun Ajaran</label>
                                                <select name="tahun_ajaran" class="{{ $inputCls }}">
                                                    @foreach ($tahunPilihan as $tp)
                                                        <option value="{{ $tp }}" @selected($kelasModel->tahun_ajaran === $tp)>{{ $tp }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="{{ $labelCls }}">Wali Kelas</label>
                                            <select name="wali_kelas_id" class="{{ $inputCls }}">
                                                <option value="">— Belum ditentukan —</option>
                                                @foreach ($daftarGuru as $g)
                                                    <option value="{{ $g->id }}" @selected((int) $kelasModel->wali_kelas_id === (int) $g->id)>{{ $g->nama }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="flex gap-2">
                                            <button type="submit"
                                                class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2.5 text-[11px] font-black text-white hover:bg-emerald-800">
                                                <i class="fa-solid fa-floppy-disk"></i> Simpan
                                            </button>
                                            <button type="button" @click="edit = false"
                                                class="rounded-xl border border-slate-200 px-3 py-2.5 text-[11px] font-bold text-slate-500 dark:border-slate-700 dark:text-slate-300">
                                                Batal
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
