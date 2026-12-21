@extends('layouts.admin')

@section('title', 'Jadwal Pelajaran - Akademik')

@use('App\Support\Akademik')
@use('App\Support\Jenjang')

@section('content')
    @php
        $slugAdmin = auth()->user()->jenjangSlug();
        $hariSekarang = null;
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'block text-[11px] font-bold text-slate-600 dark:text-slate-300';
    @endphp

    <div class="w-full space-y-5">
        {{-- HERO --}}
        <div class="relative w-full overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 px-6 py-6 text-white shadow-lg sm:px-8 sm:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>
            <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-calendar-days"></i>
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-graduation-cap"></i> Akademik
                        </span>
                        <h2 class="mt-2 text-xl font-black tracking-tight sm:text-2xl">Jadwal Pelajaran</h2>
                        <p class="mt-1 max-w-2xl text-[11px] leading-relaxed text-emerald-100/80">
                            Atur jadwal per jenjang, kelas, tahun ajaran, dan semester. Bentrok jam kelas dan guru dicegah otomatis.
                        </p>
                    </div>
                </div>
                @if ($bisaUbah)
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('admin.akademik.jadwal.create', ['jenjang' => $filter['jenjang']]) }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-800 shadow-sm transition hover:bg-emerald-50">
                            <i class="fa-solid fa-plus"></i> Tambah Jadwal
                        </a>
                    </div>
                @endif
            </div>
        </div>

        @include('dashboard.akademik._peringatan-jenjang')

        {{-- PANDUAN GURU PENGAMPU --}}
        <section class="rounded-3xl border border-emerald-100 bg-emerald-50/70 p-4 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 sm:p-5">
            <div class="flex items-start gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-emerald-600 text-white">
                    <i class="fa-solid fa-user-tie"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <h3 class="text-sm font-black text-slate-900 dark:text-white">Cara mengisi Guru Pengampu</h3>
                    <p class="mt-1 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">
                        Guru tidak memiliki akun login. Data guru cukup nama dan jabatan, lalu dipilih saat menyusun jadwal.
                    </p>
                    <ol class="mt-2 list-decimal space-y-1 pl-4 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">
                        <li>Pastikan guru sudah terdaftar di menu <b>Kelas &amp; Guru</b> ({{ $daftarGuru->count() }} guru aktif terdaftar).</li>
                        <li>Klik <b>Tambah Jadwal</b> atau <b>Edit</b> pada jadwal yang ada.</li>
                        <li>Pada kolom <b>Guru Pengampu</b>, pilih nama guru. Kosongkan bila guru belum ditentukan.</li>
                        <li>Sistem otomatis menolak jika guru sudah mengajar pada jam yang sama.</li>
                    </ol>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        @if (auth()->user()->bisa('kelas.lihat'))
                            <a href="{{ route('admin.kelas.index') }}"
                                class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-white px-3.5 py-2 text-[11px] font-bold text-emerald-700 transition hover:border-emerald-400 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300">
                                <i class="fa-solid fa-users-gear"></i> Kelola Data Guru
                            </a>
                        @endif
                        @if ($bisaUbah && $daftarGuru->isEmpty())
                            <span class="rounded-xl bg-amber-100 px-3 py-2 text-[10px] font-bold text-amber-800">
                                <i class="fa-solid fa-triangle-exclamation mr-1"></i> Belum ada guru aktif. Tambahkan dulu agar bisa dipilih di jadwal.
                            </span>
                        @endif
                    </div>

                    @if (auth()->user()->bisa('guru.ubah'))
                        <details class="mt-3 rounded-2xl border border-emerald-200 bg-white p-3 dark:border-emerald-500/30 dark:bg-slate-900">
                            <summary class="cursor-pointer text-[11px] font-black text-emerald-700 marker:content-none dark:text-emerald-300">
                                <i class="fa-solid fa-plus mr-1"></i> Tambah Guru Langsung di Sini
                            </summary>
                            <form method="POST" action="{{ route('admin.guru.store') }}" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                @csrf
                                <div class="sm:col-span-2">
                                    <label class="{{ $labelCls }} mb-1.5">Nama Guru</label>
                                    <input type="text" name="nama" value="{{ old('nama') }}" required maxlength="150"
                                        placeholder="Contoh: Ustadz Ahmad Fauzi" class="{{ $inputCls }}">
                                </div>
                                <div>
                                    <label class="{{ $labelCls }} mb-1.5">Jenis Kelamin</label>
                                    <select name="jenis_kelamin" class="{{ $inputCls }}">
                                        <option value="L">Laki-laki</option>
                                        <option value="P">Perempuan</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="{{ $labelCls }} mb-1.5">NIP (opsional)</label>
                                    <input type="text" name="nip" value="{{ old('nip') }}" maxlength="50" class="{{ $inputCls }}">
                                </div>
                                <input type="hidden" name="aktif" value="1">
                                <div class="flex items-end sm:col-span-1">
                                    <button type="submit"
                                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800">
                                        <i class="fa-solid fa-floppy-disk"></i> Simpan Guru
                                    </button>
                                </div>
                            </form>
                        </details>
                    @endif
                </div>
            </div>
        </section>

        @if (session('success'))
            <div class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mt-0.5"></i>{{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>{{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="space-y-1.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 shadow-sm dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2 text-[11px] font-black uppercase tracking-wider">
                    <i class="fa-solid fa-circle-exclamation"></i> Periksa kembali isian berikut
                </p>
                @foreach ($errors->all() as $error)
                    <p class="flex items-start gap-2 leading-relaxed"><i class="fa-solid fa-angle-right mt-0.5 text-[9px]"></i> {{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- FILTER --}}
        <form method="GET" action="{{ route('admin.akademik.jadwal.index') }}"
            class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
            <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @if ($slugAdmin)
                    <input type="hidden" name="jenjang" value="{{ $slugAdmin }}">
                @else
                    <div class="space-y-1.5">
                        <label for="filter-jadwal-jenjang" class="{{ $labelCls }}">Jenjang</label>
                        <select id="filter-jadwal-jenjang" name="jenjang" class="{{ $inputCls }}">
                            <option value="">Semua jenjang</option>
                            @foreach ($daftarJenjang as $j)
                                <option value="{{ $j['slug'] }}" @selected($filter['jenjang'] === $j['slug'])>
                                    {{ $j['kode'] }} — {{ $j['nama'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="space-y-1.5">
                    <label for="filter-jadwal-kelas" class="{{ $labelCls }}">Kelas</label>
                    @php $kelasTerpilihAda = false; @endphp
                    <select id="filter-jadwal-kelas" name="kelas" class="{{ $inputCls }}">
                        <option value="">Semua kelas</option>
                        @foreach ($daftarJenjang as $j)
                            @if ($filter['jenjang'] && $filter['jenjang'] !== $j['slug'])
                                @continue
                            @endif
                            @php $daftarKelasJenjang = $kelasPerJenjang[$j['slug']] ?? []; @endphp
                            @if ($daftarKelasJenjang !== [])
                                <optgroup label="{{ $j['kode'] }} — {{ $j['nama'] }}">
                                    @foreach ($daftarKelasJenjang as $namaKelas)
                                        @php if ($filter['kelas'] === $namaKelas) { $kelasTerpilihAda = true; } @endphp
                                        <option value="{{ $namaKelas }}" @selected($filter['kelas'] === $namaKelas)>{{ $namaKelas }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                        @if ($filter['kelas'] && ! $kelasTerpilihAda)
                            <option value="{{ $filter['kelas'] }}" selected>{{ $filter['kelas'] }}</option>
                        @endif
                    </select>
                    <p class="flex items-start gap-1.5 text-[10px] leading-relaxed text-slate-400">
                        <i class="fa-solid fa-diagram-project mt-0.5"></i>
                        <span>
                            Pilihan kelas mengikuti peta kelas jenjang di
                            <a href="{{ route('admin.akademik.transkrip.index', array_filter(['jenjang' => $filter['jenjang'], 'tahun_ajaran' => $filter['tahun'], 'semester' => $filter['semester']])) }}"
                                class="font-bold text-emerald-700 hover:underline dark:text-emerald-400">Transkrip Nilai</a>.
                        </span>
                    </p>
                </div>

                <div class="space-y-1.5">
                    <label for="filter-jadwal-tahun" class="{{ $labelCls }}">Tahun Ajaran</label>
                    <select id="filter-jadwal-tahun" name="tahun_ajaran" class="{{ $inputCls }}">
                        @foreach (Akademik::tahunAjaranPilihan() as $tahun)
                            <option value="{{ $tahun }}" @selected($filter['tahun'] === $tahun)>{{ $tahun }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label for="filter-jadwal-semester" class="{{ $labelCls }}">Semester</label>
                    <select id="filter-jadwal-semester" name="semester" class="{{ $inputCls }}">
                        @foreach (Akademik::SEMESTER as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['semester'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.akademik.jadwal.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                    Reset
                </a>
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-800 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-slate-900 dark:bg-slate-700">
                    <i class="fa-solid fa-filter"></i> Tampilkan Jadwal
                </button>
            </div>
        </form>

        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            @if ($jadwal->isEmpty())
                <div class="space-y-2 px-6 py-12 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                        <i class="fa-solid fa-calendar-xmark text-lg"></i>
                    </span>
                    <p class="text-xs font-bold text-slate-500 dark:text-slate-400">Belum ada jadwal untuk konteks ini.</p>
                </div>
            @else
                {{-- TAMPILAN MOBILE: KARTU --}}
                <div class="divide-y divide-slate-100 dark:divide-slate-800 lg:hidden">
                    @foreach ($jadwal as $row)
                        @if ($hariSekarang !== $row->hari)
                            @php $hariSekarang = $row->hari; @endphp
                            <div class="flex items-center gap-2 bg-emerald-50/70 px-4 py-2.5 text-[10px] font-black uppercase tracking-wider text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <i class="fa-solid fa-calendar-day"></i> {{ $row->hari }}
                            </div>
                        @endif
                        <div class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-black text-slate-800 dark:text-slate-100">{{ $row->mataPelajaran?->nama ?? '—' }}</p>
                                    <p class="mt-0.5 text-[10px] text-slate-400">{{ Jenjang::label($row->jenjang) ?: $row->jenjang }} · Kelas {{ $row->kelas }}</p>
                                </div>
                                <span class="shrink-0 rounded-lg bg-emerald-50 px-2 py-1 font-mono text-[10px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                    {{ $row->labelWaktu() }}
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-[10px]">
                                <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                                    <p class="font-bold uppercase tracking-wider text-slate-400">Guru</p>
                                    <p class="mt-0.5 font-bold text-slate-700 dark:text-slate-200">{{ $row->guru?->nama ?? 'Belum ditentukan' }}</p>
                                </div>
                                <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                                    <p class="font-bold uppercase tracking-wider text-slate-400">Ruang</p>
                                    <p class="mt-0.5 font-bold text-slate-700 dark:text-slate-200">{{ $row->ruang ?: '—' }}</p>
                                </div>
                            </div>
                            @if ($bisaUbah)
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.akademik.jadwal.edit', $row) }}"
                                        class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2 text-[10px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </a>
                                    <form method="POST" action="{{ route('admin.akademik.jadwal.destroy', $row) }}"
                                        onsubmit="return confirm('Hapus jadwal ini?')" class="flex-1">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-rose-200 px-3 py-2 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-500/30 dark:text-rose-300">
                                            <i class="fa-solid fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- TAMPILAN DESKTOP: TABEL --}}
                <div class="hidden overflow-x-auto lg:block">
                    <table class="w-full min-w-[820px] text-left">
                        <thead class="bg-slate-50 dark:bg-slate-800/60">
                            <tr>
                                <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Hari</th>
                                <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Jam</th>
                                <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Kelas</th>
                                <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Mata Pelajaran</th>
                                <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Guru</th>
                                <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Ruang</th>
                                @if ($bisaUbah)
                                    <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-wider text-slate-400">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @php $hariSekarang = null; @endphp
                            @foreach ($jadwal as $row)
                                @if ($hariSekarang !== $row->hari)
                                    @php $hariSekarang = $row->hari; @endphp
                                    <tr class="bg-emerald-50/60 dark:bg-emerald-500/10">
                                        <td colspan="{{ $bisaUbah ? 7 : 6 }}"
                                            class="px-4 py-2 text-[11px] font-black uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                                            <i class="fa-solid fa-calendar-day mr-1.5"></i>{{ $row->hari }}
                                        </td>
                                    </tr>
                                @endif
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-3 text-xs text-slate-400">—</td>
                                    <td class="px-4 py-3 font-mono text-xs font-black text-slate-800 dark:text-slate-100">{{ $row->labelWaktu() }}</td>
                                    <td class="px-4 py-3 text-xs font-bold text-slate-700 dark:text-slate-200">{{ $row->kelas }}</td>
                                    <td class="px-4 py-3">
                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $row->mataPelajaran?->nama ?? '—' }}</p>
                                        <p class="text-[10px] text-slate-400">{{ $row->jenjang }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-300">{{ $row->guru?->nama ?? 'Belum ditentukan' }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">{{ $row->ruang ?? '—' }}</td>
                                    @if ($bisaUbah)
                                        <td class="px-4 py-3">
                                            <div class="flex items-center justify-end gap-2">
                                                <a href="{{ route('admin.akademik.jadwal.edit', $row) }}"
                                                    class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-[10px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300">
                                                    <i class="fa-solid fa-pen"></i> Edit
                                                </a>
                                                <form method="POST" action="{{ route('admin.akademik.jadwal.destroy', $row) }}"
                                                    onsubmit="return confirm('Hapus jadwal ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-500/30 dark:text-rose-300">
                                                        <i class="fa-solid fa-trash"></i> Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
