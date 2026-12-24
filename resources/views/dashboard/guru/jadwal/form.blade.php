@extends('layouts.guru')

@section('title', $item ? 'Ubah Jadwal Mengajar' : 'Tambah Jadwal Mengajar')

@use('App\Support\Jenjang')
@use('App\Support\Akademik')

@section('content')
    @php
        $card = 'rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6';
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $kodeJenjang = $jenjangInfo['kode'] ?? strtoupper((string) $jenjangSlug);
        $namaJenjang = $jenjangInfo['nama'] ?? Jenjang::label($jenjangSlug);
        $jamMulai = old('jam_mulai', $item ? substr((string) $item->jam_mulai, 0, 5) : '');
        $jamSelesai = old('jam_selesai', $item ? substr((string) $item->jam_selesai, 0, 5) : '');
    @endphp

    <div class="mx-auto max-w-3xl space-y-5">
        <div class="flex items-center gap-2">
            <a href="{{ route('guru.jadwal.index', ['tahun_ajaran' => $filter['tahun'], 'semester' => $filter['semester']]) }}"
                class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 hover:underline dark:text-emerald-400">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke jadwal
            </a>
        </div>

        <section class="{{ $card }}">
            <div class="mb-5 flex items-start gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                    <i class="fa-solid fa-calendar-plus"></i>
                </span>
                <div>
                    <p class="text-[10px] font-black uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                        {{ $kodeJenjang }} · {{ $namaJenjang }}
                    </p>
                    <h1 class="mt-0.5 text-lg font-black text-slate-900 dark:text-white">
                        {{ $item ? 'Ubah Jadwal Mengajar' : 'Tambah Jadwal Mengajar' }}
                    </h1>
                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                        Jadwal akan tercatat atas nama {{ $guru->nama }}. Jam tidak boleh bentrok dengan jadwal lain.
                    </p>
                </div>
            </div>

            <form action="{{ $item ? route('guru.jadwal.update', $item) : route('guru.jadwal.store') }}" method="POST" class="space-y-4">
                @csrf
                @if ($item)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="{{ $labelCls }}" for="mata_pelajaran_id">Mata Pelajaran</label>
                        <select name="mata_pelajaran_id" id="mata_pelajaran_id" required class="{{ $inputCls }}">
                            <option value="">— Pilih mata pelajaran —</option>
                            @foreach ($daftarMapel as $mapel)
                                <option value="{{ $mapel->id }}" @selected((string) old('mata_pelajaran_id', $item?->mata_pelajaran_id) === (string) $mapel->id)>
                                    {{ $mapel->nama }}{{ $mapel->kode ? ' ('.$mapel->kode.')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @if ($daftarMapel->isEmpty())
                            <p class="mt-1 text-[10px] font-semibold text-amber-600">Belum ada mata pelajaran aktif di jenjang ini.</p>
                        @endif
                    </div>

                    <div>
                        <label class="{{ $labelCls }}" for="kelas">Kelas</label>
                        <select name="kelas" id="kelas" required class="{{ $inputCls }}">
                            <option value="">— Pilih kelas —</option>
                            @foreach ($daftarKelas as $kelas)
                                <option value="{{ $kelas }}" @selected(old('kelas', $item?->kelas) === $kelas)>{{ $kelas }}</option>
                            @endforeach
                        </select>
                        @if ($daftarKelas->isEmpty())
                            <p class="mt-1 text-[10px] font-semibold text-amber-600">Belum ada kelas terdaftar di jenjang ini.</p>
                        @endif
                    </div>

                    <div>
                        <label class="{{ $labelCls }}" for="tahun_ajaran">Tahun Ajaran</label>
                        <select name="tahun_ajaran" id="tahun_ajaran" required class="{{ $inputCls }}">
                            @foreach ($tahunPilihan as $tahun)
                                <option value="{{ $tahun }}" @selected((string) old('tahun_ajaran', $item?->tahun_ajaran ?? $filter['tahun']) === $tahun)>{{ $tahun }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="{{ $labelCls }}" for="semester">Semester</label>
                        <select name="semester" id="semester" required class="{{ $inputCls }}">
                            @foreach (Akademik::SEMESTER as $kunci => $label)
                                <option value="{{ $kunci }}" @selected((string) old('semester', $item?->semester ?? $filter['semester']) === $kunci)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="{{ $labelCls }}" for="hari">Hari</label>
                        <select name="hari" id="hari" required class="{{ $inputCls }}">
                            @foreach ($daftarHari as $hari)
                                <option value="{{ $hari }}" @selected((string) old('hari', $item?->hari ?? $filter['hari'] ?? 'Senin') === $hari)>{{ $hari }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="{{ $labelCls }}" for="ruang">Ruang <span class="font-medium text-slate-400">(opsional)</span></label>
                        <input type="text" name="ruang" id="ruang" maxlength="50" value="{{ old('ruang', $item?->ruang) }}"
                            placeholder="Contoh: Ruang 3A" class="{{ $inputCls }}">
                    </div>

                    <div>
                        <label class="{{ $labelCls }}" for="jam_mulai">Jam Mulai</label>
                        <input type="time" name="jam_mulai" id="jam_mulai" required value="{{ $jamMulai }}" class="{{ $inputCls }}">
                    </div>

                    <div>
                        <label class="{{ $labelCls }}" for="jam_selesai">Jam Selesai</label>
                        <input type="time" name="jam_selesai" id="jam_selesai" required value="{{ $jamSelesai }}" class="{{ $inputCls }}">
                    </div>

                    <div>
                        <label class="{{ $labelCls }}" for="urutan">Urutan <span class="font-medium text-slate-400">(opsional)</span></label>
                        <input type="number" name="urutan" id="urutan" min="0" max="99" value="{{ old('urutan', $item?->urutan ?? 0) }}" class="{{ $inputCls }}">
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-end">
                    <a href="{{ route('guru.jadwal.index', ['tahun_ajaran' => $filter['tahun'], 'semester' => $filter['semester']]) }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        Batal
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 active:scale-[0.99]">
                        <i class="fa-solid fa-floppy-disk"></i> {{ $item ? 'Simpan Perubahan' : 'Simpan Jadwal' }}
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
