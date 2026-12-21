@extends('layouts.admin')

@section('title', ($item ? 'Edit' : 'Tambah') . ' Jadwal Pelajaran - Akademik')

@use('App\Support\Akademik')

@section('content')
    @php
        $sedangEdit = (bool) $item;
        $aksi = $sedangEdit
            ? route('admin.akademik.jadwal.update', $item)
            : route('admin.akademik.jadwal.store');
        $slugAdmin = auth()->user()->jenjangSlug();
        $inputCls = 'w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10';
        $labelCls = 'flex items-center gap-1.5 text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $wajib = '<span class="text-emerald-600">*</span>';
        $kelasAwal = old('kelas', $item?->kelas);
        $jenjangAwal = $slugAdmin ?: old('jenjang', $jenjang);
        $tahunAwal = old('tahun_ajaran', $item?->tahun_ajaran ?? Akademik::tahunAjaranSekarang());
        $daftarKelasAwal = $kelasPerTahun[$tahunAwal][$jenjangAwal] ?? [];
        if ($kelasAwal && ! in_array($kelasAwal, $daftarKelasAwal, true)) {
            $daftarKelasAwal[] = $kelasAwal;
        }
        $urlKelas = route('admin.akademik.transkrip.index', array_filter(['jenjang' => $jenjangAwal, 'tahun_ajaran' => $tahunAwal]));
    @endphp

    <div class="w-full space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.akademik.jadwal.index', ['jenjang' => $jenjang]) }}"
                class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-500 shadow-sm transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                <i class="fa-solid fa-arrow-left text-[10px]"></i> Kembali ke jadwal
            </a>
            <a href="{{ $urlKelas }}"
                class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 transition hover:text-emerald-800 dark:text-emerald-400">
                <i class="fa-solid fa-school"></i> Kelola Kelas di Transkrip Nilai
            </a>
        </div>

        {{-- HERO --}}
        <div class="relative w-full overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 px-6 py-6 text-white shadow-lg sm:px-8 sm:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-calendar-days"></i>
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-graduation-cap"></i> Akademik
                        </span>
                        <h2 class="mt-2 text-xl font-black tracking-tight sm:text-2xl">
                            {{ $sedangEdit ? 'Edit Jadwal Pelajaran' : 'Tambah Jadwal Pelajaran' }}
                        </h2>
                        <p class="mt-1 max-w-2xl text-[11px] leading-relaxed text-emerald-100/80">
                            Jam bentrok dengan jadwal kelas atau guru lain pada hari yang sama akan ditolak otomatis.
                        </p>
                    </div>
                </div>
                @if ($sedangEdit)
                    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-[10px] font-black text-white ring-1 ring-white/20">
                        <i class="fa-solid fa-pen-ruler"></i> Mode Edit
                    </span>
                @endif
            </div>
        </div>

        @if ($errors->any())
            <div class="w-full space-y-1.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 shadow-sm dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2 text-[11px] font-black uppercase tracking-wider text-rose-700 dark:text-rose-300">
                    <i class="fa-solid fa-circle-exclamation"></i> Periksa kembali isian berikut
                </p>
                @foreach ($errors->all() as $error)
                    <p class="flex items-start gap-2 leading-relaxed"><i class="fa-solid fa-angle-right mt-0.5 text-[9px]"></i> {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ $aksi }}" class="w-full space-y-5">
            @csrf
            @if ($sedangEdit)
                @method('PUT')
            @endif

            <div class="grid w-full grid-cols-1 items-start gap-5 lg:grid-cols-12">
                {{-- KOLOM KIRI: FORM JADWAL --}}
                <div class="space-y-5 lg:col-span-7 xl:col-span-8">
                    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-xs text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                <i class="fa-solid fa-school"></i>
                            </span>
                            <div>
                                <h3 class="text-sm font-black text-slate-900 dark:text-white">Kelas &amp; Periode</h3>
                                <p class="text-[10px] text-slate-400">Jenjang, tahun ajaran, semester, dan kelas sasaran.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-x-5 gap-y-5 p-5 sm:grid-cols-2 sm:p-6">
                            <div class="space-y-1.5 sm:col-span-2">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-layer-group text-[10px] text-emerald-600"></i> Jenjang {!! $wajib !!}</label>
                                @if ($slugAdmin)
                                    <input type="hidden" name="jenjang" value="{{ $slugAdmin }}">
                                    <div class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5 text-xs font-bold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                                        <i class="fa-solid fa-school text-emerald-600 dark:text-emerald-400"></i>
                                        {{ auth()->user()->namaJenjang() }}
                                        <span class="ml-auto rounded-full bg-white/70 px-2 py-0.5 text-[9px] font-black uppercase tracking-wider text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-300">Jenjang Anda</span>
                                    </div>
                                @else
                                    <div class="relative">
                                        <i class="fa-solid fa-layer-group pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                                        <select name="jenjang" id="jadwal-jenjang" required class="{{ $inputCls }} pl-9">
                                            <option value="">Pilih jenjang</option>
                                            @foreach ($daftarJenjang as $j)
                                                <option value="{{ $j['slug'] }}" @selected($jenjangAwal === $j['slug'])>
                                                    {{ $j['kode'] }} — {{ $j['nama'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                            </div>

                            <div class="space-y-1.5">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-calendar-days text-[10px] text-emerald-600"></i> Tahun Ajaran {!! $wajib !!}</label>
                                <div class="relative">
                                    <i class="fa-solid fa-calendar-days pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                                    <select name="tahun_ajaran" id="jadwal-tahun" required class="{{ $inputCls }} pl-9">
                                        @foreach (array_keys($kelasPerTahun) as $tahun)
                                            <option value="{{ $tahun }}" @selected($tahunAwal === $tahun)>{{ $tahun }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-bookmark text-[10px] text-emerald-600"></i> Semester {!! $wajib !!}</label>
                                <div class="relative">
                                    <i class="fa-solid fa-bookmark pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                                    <select name="semester" required class="{{ $inputCls }} pl-9">
                                        @foreach (Akademik::SEMESTER as $nilai => $label)
                                            <option value="{{ $nilai }}" @selected(old('semester', $item?->semester ?? Akademik::semesterSekarang()) === $nilai)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="space-y-1.5 sm:col-span-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="{{ $labelCls }}"><i class="fa-solid fa-users text-[10px] text-emerald-600"></i> Kelas {!! $wajib !!}</label>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[9px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                        {{ count($daftarKelasAwal) }} kelas tersedia
                                    </span>
                                </div>
                                <div class="relative">
                                    <i class="fa-solid fa-users pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                                    <select name="kelas" id="jadwal-kelas" required class="{{ $inputCls }} pl-9">
                                        <option value="">{{ empty($daftarKelasAwal) ? 'Belum ada kelas pada jenjang ini' : 'Pilih kelas' }}</option>
                                        @foreach ($daftarKelasAwal as $namaKelas)
                                            <option value="{{ $namaKelas }}" @selected((string) $kelasAwal === (string) $namaKelas)>{{ $namaKelas }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <p class="flex items-start gap-1.5 text-[10px] leading-relaxed text-slate-400">
                                    <i class="fa-solid fa-diagram-project mt-0.5"></i>
                                    <span>
                                        Pilihan kelas dipetakan dari kelas jenjang + tahun ajaran yang sama dengan halaman
                                        <a href="{{ $urlKelas }}" class="font-bold text-emerald-700 hover:underline dark:text-emerald-400">Transkrip Nilai</a>.
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-xs text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                <i class="fa-solid fa-clock"></i>
                            </span>
                            <div>
                                <h3 class="text-sm font-black text-slate-900 dark:text-white">Waktu &amp; Mata Pelajaran</h3>
                                <p class="text-[10px] text-slate-400">Hari, jam pelaksanaan, dan mata pelajaran yang diajarkan.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-x-5 gap-y-5 p-5 sm:grid-cols-2 sm:p-6">
                            <div class="space-y-1.5 sm:col-span-2">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-calendar-day text-[10px] text-emerald-600"></i> Hari {!! $wajib !!}</label>
                                <div class="relative">
                                    <i class="fa-solid fa-calendar-day pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                                    <select name="hari" required class="{{ $inputCls }} pl-9">
                                        @foreach ($hari as $nama)
                                            <option value="{{ $nama }}" @selected(old('hari', $item?->hari) === $nama)>{{ $nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-hourglass-start text-[10px] text-emerald-600"></i> Jam Mulai {!! $wajib !!}</label>
                                <input type="time" name="jam_mulai" required
                                    value="{{ old('jam_mulai', $item ? substr((string) $item->jam_mulai, 0, 5) : '07:00') }}"
                                    class="{{ $inputCls }}">
                            </div>

                            <div class="space-y-1.5">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-hourglass-end text-[10px] text-emerald-600"></i> Jam Selesai {!! $wajib !!}</label>
                                <input type="time" name="jam_selesai" required
                                    value="{{ old('jam_selesai', $item ? substr((string) $item->jam_selesai, 0, 5) : '08:30') }}"
                                    class="{{ $inputCls }}">
                            </div>

                            <div class="space-y-1.5 sm:col-span-2">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-book-open text-[10px] text-emerald-600"></i> Mata Pelajaran {!! $wajib !!}</label>
                                <div class="relative">
                                    <i class="fa-solid fa-book-open pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                                    <select name="mata_pelajaran_id" required class="{{ $inputCls }} pl-9">
                                        <option value="">Pilih mata pelajaran</option>
                                        @foreach ($daftarMapel as $mapel)
                                            <option value="{{ $mapel->id }}" @selected((int) old('mata_pelajaran_id', $item?->mata_pelajaran_id) === $mapel->id)>
                                                {{ $mapel->nama }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                @if ($daftarMapel->isEmpty())
                                    <p class="flex items-start gap-1.5 text-[10px] font-bold text-amber-600 dark:text-amber-400">
                                        <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                                        Belum ada mata pelajaran aktif untuk jenjang ini.
                                        <a href="{{ route('admin.akademik.mapel.index', array_filter(['jenjang' => $jenjangAwal])) }}" class="underline">Kelola Mata Pelajaran</a>.
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-xs text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                <i class="fa-solid fa-user-tie"></i>
                            </span>
                            <div>
                                <h3 class="text-sm font-black text-slate-900 dark:text-white">Guru &amp; Ruang</h3>
                                <p class="text-[10px] text-slate-400">Opsional. Kosongkan bila guru atau ruang belum ditentukan.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-x-5 gap-y-5 p-5 sm:grid-cols-2 sm:p-6">
                            <div class="space-y-1.5">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-chalkboard-user text-[10px] text-emerald-600"></i> Guru Pengampu <span class="font-normal text-slate-400">(opsional)</span></label>
                                <div class="relative">
                                    <i class="fa-solid fa-chalkboard-user pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                                    <select name="guru_id" class="{{ $inputCls }} pl-9">
                                        <option value="">Belum ditentukan</option>
                                        @foreach ($daftarGuru as $guru)
                                            <option value="{{ $guru->id }}" @selected((int) old('guru_id', $item?->guru_id) === $guru->id)>{{ $guru->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-door-open text-[10px] text-emerald-600"></i> Ruang <span class="font-normal text-slate-400">(opsional)</span></label>
                                <input type="text" name="ruang" maxlength="50" value="{{ old('ruang', $item?->ruang) }}"
                                    placeholder="Contoh: R-1" class="{{ $inputCls }}">
                            </div>

                            <div class="space-y-1.5 sm:col-span-2">
                                <label class="{{ $labelCls }}"><i class="fa-solid fa-arrow-down-1-9 text-[10px] text-emerald-600"></i> Urutan <span class="font-normal text-slate-400">(opsional)</span></label>
                                <input type="number" name="urutan" min="0" max="99" value="{{ old('urutan', $item?->urutan ?? 0) }}"
                                    class="{{ $inputCls }}">
                                <p class="text-[10px] text-slate-400">Urutan tampil jadwal pada hari yang sama (angka kecil tampil lebih dulu).</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- KOLOM KANAN: PANDUAN & RINGKASAN --}}
                <div class="space-y-5 lg:col-span-5 xl:col-span-4">
                    <div class="overflow-hidden rounded-3xl border border-emerald-200 bg-emerald-50/60 p-5 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10">
                        <h3 class="flex items-center gap-2 text-xs font-black text-emerald-900 dark:text-emerald-200">
                            <span class="grid h-7 w-7 place-items-center rounded-xl bg-white text-emerald-600 shadow-sm dark:bg-slate-900"><i class="fa-solid fa-lightbulb"></i></span>
                            Panduan Singkat
                        </h3>
                        <ul class="mt-4 space-y-3">
                            <li class="flex items-start gap-2.5 text-[11px] leading-relaxed text-emerald-900/80 dark:text-emerald-100/80">
                                <i class="fa-solid fa-circle-check mt-0.5 text-emerald-600 dark:text-emerald-400"></i>
                                <span>Pilih <b>Jenjang</b> dan <b>Tahun Ajaran</b>. Daftar kelas otomatis mengikuti peta kelas jenjang tersebut.</span>
                            </li>
                            <li class="flex items-start gap-2.5 text-[11px] leading-relaxed text-emerald-900/80 dark:text-emerald-100/80">
                                <i class="fa-solid fa-circle-check mt-0.5 text-emerald-600 dark:text-emerald-400"></i>
                                <span>Kelas belum tersedia? Tambahkan lebih dulu di menu <b>Transkrip Nilai</b> pada jenjang dan tahun ajaran yang sama.</span>
                            </li>
                            <li class="flex items-start gap-2.5 text-[11px] leading-relaxed text-emerald-900/80 dark:text-emerald-100/80">
                                <i class="fa-solid fa-circle-check mt-0.5 text-emerald-600 dark:text-emerald-400"></i>
                                <span>Jika guru sudah mengajar pada hari dan jam yang sama, sistem menolak penyimpanan.</span>
                            </li>
                            <li class="flex items-start gap-2.5 text-[11px] leading-relaxed text-emerald-900/80 dark:text-emerald-100/80">
                                <i class="fa-solid fa-circle-check mt-0.5 text-emerald-600 dark:text-emerald-400"></i>
                                <span>Jadwal tersimpan langsung tampil di portal wali sesuai jenjang dan kelas anak.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="flex items-center gap-2 text-xs font-black text-slate-900 dark:text-white">
                            <i class="fa-solid fa-circle-info text-emerald-600"></i> Ringkasan Pilihan
                        </h3>
                        <dl class="mt-4 space-y-3 text-[11px]">
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5 dark:bg-slate-800/60">
                                <dt class="font-bold text-slate-500 dark:text-slate-400">Jenjang</dt>
                                <dd id="ringkasan-jenjang" class="text-right font-black text-slate-800 dark:text-slate-100">
                                    {{ $slugAdmin ? auth()->user()->namaJenjang() : (\App\Support\Jenjang::label($jenjangAwal) ?: 'Belum dipilih') }}
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5 dark:bg-slate-800/60">
                                <dt class="font-bold text-slate-500 dark:text-slate-400">Tahun Ajaran</dt>
                                <dd id="ringkasan-tahun" class="text-right font-black text-slate-800 dark:text-slate-100">{{ $tahunAwal ?: '—' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5 dark:bg-slate-800/60">
                                <dt class="font-bold text-slate-500 dark:text-slate-400">Kelas Tersedia</dt>
                                <dd id="ringkasan-kelas" class="text-right font-black text-emerald-700 dark:text-emerald-400">{{ count($daftarKelasAwal) }} kelas</dd>
                            </div>
                        </dl>
                        <p class="mt-3 flex items-start gap-1.5 text-[10px] leading-relaxed text-slate-400">
                            <i class="fa-solid fa-circle-info mt-0.5"></i>
                            Ringkasan diperbarui otomatis setelah Jenjang atau Tahun Ajaran diubah.
                        </p>
                    </div>
                </div>

                {{-- ACTION BAR --}}
                <div class="flex flex-col-reverse gap-3 rounded-3xl border border-slate-200 bg-white px-5 py-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:px-6 lg:col-span-12">
                    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p class="flex items-center gap-2 text-[10px] font-bold text-slate-400">
                            <i class="fa-solid fa-shield-halved text-emerald-500"></i>
                            Jadwal yang tersimpan langsung tampil di portal wali sesuai jenjang dan kelas anak.
                        </p>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <a href="{{ route('admin.akademik.jadwal.index', ['jenjang' => $jenjang]) }}"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                                Batal
                            </a>
                            <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-6 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-500/20">
                                <i class="fa-solid fa-floppy-disk"></i> Simpan Jadwal
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        (function () {
            const peta = @json($kelasPerTahun);
            const jenjangSelect = document.getElementById('jadwal-jenjang');
            const tahunSelect = document.getElementById('jadwal-tahun');
            const kelasSelect = document.getElementById('jadwal-kelas');
            const jenjangTetap = @json($slugAdmin);
            const namaJenjangTetap = @json(auth()->user()->namaJenjang());
            const labelJenjang = @json(collect($daftarJenjang)->pluck('nama', 'slug'));
            const ringkasanJenjang = document.getElementById('ringkasan-jenjang');
            const ringkasanTahun = document.getElementById('ringkasan-tahun');
            const ringkasanKelas = document.getElementById('ringkasan-kelas');

            if (!tahunSelect || !kelasSelect) {
                return;
            }

            let dipilih = @json($kelasAwal);

            function jenjangAktif() {
                return jenjangSelect ? jenjangSelect.value : (jenjangTetap || '');
            }

            function perbaruiRingkasan(jumlahKelas) {
                if (ringkasanJenjang) {
                    const slug = jenjangAktif();
                    ringkasanJenjang.textContent = jenjangTetap
                        ? namaJenjangTetap
                        : (labelJenjang[slug] || 'Belum dipilih');
                }
                if (ringkasanTahun) {
                    ringkasanTahun.textContent = tahunSelect.value || '—';
                }
                if (ringkasanKelas) {
                    ringkasanKelas.textContent = jumlahKelas + ' kelas';
                }
            }

            function isiKelas() {
                const jenjang = jenjangAktif();
                const daftar = (peta[tahunSelect.value] && peta[tahunSelect.value][jenjang]) || [];
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = daftar.length ? 'Pilih kelas' : 'Belum ada kelas pada jenjang ini';

                kelasSelect.innerHTML = '';
                kelasSelect.appendChild(placeholder);

                daftar.forEach(function (nama) {
                    const opt = document.createElement('option');
                    opt.value = nama;
                    opt.textContent = nama;
                    if (nama === dipilih) {
                        opt.selected = true;
                    }
                    kelasSelect.appendChild(opt);
                });

                if (!daftar.includes(dipilih)) {
                    dipilih = '';
                }

                perbaruiRingkasan(daftar.length);
            }

            if (jenjangSelect) {
                jenjangSelect.addEventListener('change', function () {
                    dipilih = '';
                    isiKelas();
                });
            }

            tahunSelect.addEventListener('change', function () {
                dipilih = '';
                isiKelas();
            });

            isiKelas();
        })();
    </script>
@endsection
