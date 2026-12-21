@extends('layouts.admin')

@section('title', ($mode === 'edit' ? 'Edit' : 'Tambah') . ' Kegiatan Kelas - Akademik')

@section('content')
    @php
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $cardCls = 'rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
        $isEdit = $mode === 'edit';
        $aksi = $isEdit
            ? route('admin.akademik.kegiatan-kelas.update', $kegiatan)
            : route('admin.akademik.kegiatan-kelas.store');

        $selectedJenjang = old('target_jenjang', $isEdit ? $kegiatan->targets->pluck('jenjang')->unique()->values()->all() : ($jenjangAdmin ? [$jenjangAdmin] : []));
        $selectedJenjang = is_array($selectedJenjang) ? $selectedJenjang : [$selectedJenjang];

        $selectedKelas = old('target_kelas');
        if (! is_array($selectedKelas)) {
            $selectedKelas = $isEdit
                ? $kegiatan->targets->map(fn ($t) => $t->jenjang . '|' . ($t->kelas_id ?: 'all') . '|' . ($t->kelas_nama ?: ''))->values()->all()
                : [];
        }

        $semuaKelas = old('semua_kelas', $isEdit ? (bool) $kegiatan->semua_kelas : false);
        $wajibAbsensi = old('wajib_absensi_guru', $isEdit ? (bool) $kegiatan->wajib_absensi_guru : true);
    @endphp

    <div class="space-y-5 pb-8">
        @if ($errors->any())
            <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="font-black">Periksa kembali isian Anda.</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 font-medium">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="min-w-0">
                <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-[11px] font-bold text-slate-400 dark:text-slate-500">
                    <span>{{ $peranLabel }}</span>
                    <i class="fa-solid fa-chevron-right text-[8px]" aria-hidden="true"></i>
                    <a href="{{ route('admin.akademik.kegiatan-kelas.index') }}" class="transition hover:text-emerald-700">Kegiatan Kelas</a>
                    <i class="fa-solid fa-chevron-right text-[8px]" aria-hidden="true"></i>
                    <span class="text-emerald-700 dark:text-emerald-400">{{ $isEdit ? 'Edit Kegiatan' : 'Tambah Kegiatan' }}</span>
                </nav>
                <h1 class="mt-1 text-2xl font-black tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                    {{ $isEdit ? 'Edit Kegiatan Kelas' : 'Tambah Kegiatan Kelas' }}
                </h1>
                <p class="mt-1 text-xs font-medium text-slate-500 dark:text-slate-400">
                    {{ $isEdit ? 'Perbarui informasi kegiatan kelas yang sudah ada.' : 'Lengkapi informasi kegiatan agar tampil di daftar kegiatan kelas.' }}
                </p>
            </div>
            <a href="{{ route('admin.akademik.kegiatan-kelas.index') }}"
                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-black text-slate-600 transition hover:border-emerald-200 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                <i class="fa-solid fa-arrow-left"></i> Kembali
            </a>
        </section>

        <form method="POST" action="{{ $aksi }}" class="space-y-5" x-data="{ semuaKelas: {{ $semuaKelas ? 'true' : 'false' }}, selectedJenjang: {{ \Illuminate\Support\Js::from(array_values($selectedJenjang)) }} }">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="{{ $cardCls }} overflow-hidden">
                <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-4 dark:border-slate-800 dark:bg-slate-800/40">
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Informasi Kegiatan</h2>
                    <p class="mt-0.5 text-[11px] text-slate-400">Data utama kegiatan kelas.</p>
                </div>
                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="{{ $labelCls }}">Nama kegiatan <span class="text-rose-500">*</span></label>
                        <input type="text" name="judul" value="{{ old('judul', $kegiatan->judul ?? '') }}" required maxlength="180" placeholder="Contoh: Ujian Tengah Semester" class="{{ $inputCls }}">
                    </div>
                    <div>
                        <label class="{{ $labelCls }}">Jenis kegiatan <span class="text-rose-500">*</span></label>
                        <select name="jenis" required class="{{ $inputCls }}">
                            @foreach ($jenisKegiatan as $jenis)
                                <option value="{{ $jenis }}" @selected(old('jenis', $kegiatan->jenis ?? '') === $jenis)>{{ $jenis }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $labelCls }}">Tahun ajaran <span class="text-rose-500">*</span></label>
                        <select name="tahun_ajaran" required class="{{ $inputCls }}">
                            @foreach ($tahunPilihan as $tahun)
                                <option value="{{ $tahun }}" @selected(old('tahun_ajaran', $kegiatan->tahun_ajaran ?? $tahunAjaran) === $tahun)>{{ $tahun }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $labelCls }}">Mata pelajaran / kategori</label>
                        <select name="mata_pelajaran_id" class="{{ $inputCls }}">
                            <option value="">Pilih mata pelajaran (opsional)</option>
                            @foreach ($mapelOptions as $m)
                                <option value="{{ $m['id'] }}" @selected((string) old('mata_pelajaran_id', $kegiatan->mata_pelajaran_id ?? '') === (string) $m['id'])>{{ $m['nama'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $labelCls }}">Label kategori (jika bukan mapel)</label>
                        <input type="text" name="kategori_label" value="{{ old('kategori_label', $kegiatan->kategori_label ?? '') }}" maxlength="120" placeholder="Contoh: Asrama / Umum" class="{{ $inputCls }}">
                    </div>
                </div>
            </div>

            <div class="{{ $cardCls }} overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4 dark:border-slate-800 dark:bg-slate-800/40">
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Target Jenjang & Kelas</h2>
                        <p class="mt-0.5 text-[11px] text-slate-400">Pilih jenjang/kelas yang mengikuti kegiatan ini.</p>
                    </div>
                    <label class="inline-flex items-center gap-2 text-[11px] font-bold text-slate-700 dark:text-slate-200">
                        <input type="checkbox" name="semua_kelas" value="1" x-model="semuaKelas" @checked($semuaKelas) class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        Semua Kelas
                    </label>
                </div>
                <div class="p-5">
                    <div x-show="!semuaKelas" class="space-y-4">
                        <div>
                            <label class="{{ $labelCls }}">Jenjang</label>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($daftarJenjang as $j)
                                    <label class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                        <input type="checkbox" name="target_jenjang[]" value="{{ $j['slug'] }}" x-model="selectedJenjang"
                                            @checked(in_array($j['slug'], $selectedJenjang, true))
                                            @if ($jenjangAdmin) disabled @endif
                                            class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                        {{ $j['kode'] }}
                                    </label>
                                @endforeach
                            </div>
                            @if ($jenjangAdmin)
                                <input type="hidden" name="target_jenjang[]" value="{{ $jenjangAdmin }}">
                                <p class="mt-1.5 text-[10px] font-medium text-slate-400">Jenjang dikunci sesuai akun Admin Jenjang Anda.</p>
                            @endif
                        </div>
                        <div>
                            <label class="{{ $labelCls }}">Kelas (pilih satu/lebih, atau kosongkan untuk semua kelas di jenjang terpilih)</label>
                            <div class="grid max-h-52 grid-cols-2 gap-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/60 p-3 dark:border-slate-800 dark:bg-slate-950/30 sm:grid-cols-3 lg:grid-cols-4">
                                @foreach ($kelasOptions as $k)
                                    @php $val = $k['jenjang'] . '|' . $k['id'] . '|' . $k['nama']; @endphp
                                    <label class="inline-flex items-center gap-2 text-[11px] font-semibold text-slate-700 dark:text-slate-200" x-show="selectedJenjang.length === 0 || selectedJenjang.includes('{{ $k['jenjang'] }}')">
                                        <input type="checkbox" name="target_kelas[]" value="{{ $val }}" @checked(in_array($val, $selectedKelas, true)) class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                        <span>{{ $k['nama'] }}</span>
                                        <span class="text-[9px] font-bold text-slate-400">({{ strtoupper($k['jenjang']) }})</span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="mt-1.5 text-[10px] font-medium text-slate-400">Jika tidak ada kelas yang dicentang, kegiatan berlaku untuk semua kelas pada jenjang yang dipilih.</p>
                        </div>
                    </div>
                    <div x-show="semuaKelas" x-cloak class="rounded-xl bg-emerald-50 px-3 py-2.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">
                        Kegiatan ini akan berlaku untuk semua jenjang dan semua kelas.
                    </div>
                </div>
            </div>

            <div class="{{ $cardCls }} overflow-hidden">
                <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-4 dark:border-slate-800 dark:bg-slate-800/40">
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Penanggung Jawab & Jadwal</h2>
                    <p class="mt-0.5 text-[11px] text-slate-400">Atur penanggung jawab, waktu, dan lokasi kegiatan.</p>
                </div>
                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                    <div>
                        <label class="{{ $labelCls }}">Penanggung jawab (guru)</label>
                        <select name="penanggung_jawab_guru_id" class="{{ $inputCls }}">
                            <option value="">Pilih guru (opsional)</option>
                            @foreach ($guruOptions as $g)
                                <option value="{{ $g['id'] }}" @selected((string) old('penanggung_jawab_guru_id', $kegiatan->penanggung_jawab_guru_id ?? '') === (string) $g['id'])>{{ $g['nama'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $labelCls }}">Nama penanggung jawab / tim</label>
                        <input type="text" name="penanggung_jawab_nama" value="{{ old('penanggung_jawab_nama', $kegiatan->penanggung_jawab_nama ?? '') }}" maxlength="150" placeholder="Isi jika tim atau bukan dari daftar guru" class="{{ $inputCls }}">
                    </div>
                    <div>
                        <label class="{{ $labelCls }}">Tanggal <span class="text-rose-500">*</span></label>
                        <input type="date" name="tanggal" value="{{ old('tanggal', optional($kegiatan->tanggal ?? null)->format('Y-m-d')) }}" required class="{{ $inputCls }}">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="{{ $labelCls }}">Jam mulai <span class="text-rose-500">*</span></label>
                            <input type="time" name="jam_mulai" value="{{ old('jam_mulai', isset($kegiatan) ? substr((string) $kegiatan->jam_mulai, 0, 5) : '') }}" required class="{{ $inputCls }}">
                        </div>
                        <div>
                            <label class="{{ $labelCls }}">Jam selesai <span class="text-rose-500">*</span></label>
                            <input type="time" name="jam_selesai" value="{{ old('jam_selesai', isset($kegiatan) ? substr((string) $kegiatan->jam_selesai, 0, 5) : '') }}" required class="{{ $inputCls }}">
                        </div>
                    </div>
                    <div>
                        <label class="{{ $labelCls }}">Lokasi</label>
                        <input type="text" name="lokasi" value="{{ old('lokasi', $kegiatan->lokasi ?? '') }}" maxlength="150" placeholder="Contoh: Aula / Ruang 8A" class="{{ $inputCls }}">
                    </div>
                    <div class="flex items-end">
                        <label class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-[11px] font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <input type="hidden" name="wajib_absensi_guru" value="0">
                            <input type="checkbox" name="wajib_absensi_guru" value="1" @checked((bool) $wajibAbsensi) class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            Wajib absensi guru
                        </label>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="{{ $labelCls }}">Deskripsi</label>
                        <textarea name="deskripsi" rows="4" placeholder="Catatan tambahan kegiatan (opsional)" class="{{ $inputCls }}">{{ old('deskripsi', $kegiatan->deskripsi ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.akademik.kegiatan-kelas.index') }}" class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-5 text-xs font-black text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">Batal</a>
                <button type="submit" class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 text-xs font-black text-white shadow-lg shadow-emerald-950/15 transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/25">
                    <i class="fa-solid fa-floppy-disk"></i> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kegiatan' }}
                </button>
            </div>
        </form>
    </div>
@endsection
