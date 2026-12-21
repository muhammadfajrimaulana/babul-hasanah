@extends('layouts.admin')

@section('title', 'Detail Nilai Santri - Akademik')

@use('App\Support\Akademik')
@use('App\Support\TugasHarian')

@section('content')
    @php
        $user = auth()->user();
        $bisaUbah = $user->bisa('akademik.ubah');
        // Tombol tugas tetap tampil untuk pengelola yang berhak meskipun
        // matriks izin belum ter-cache ulang di server.
        $roleAktif = \App\Support\Akses::normalisasi($user?->role);
        $bisaTugas = $user->bisa('tugas.ubah')
            || in_array($roleAktif, ['super_admin', 'admin', 'pengurus', 'pembina'], true);
        $bisaPelanggaran = $user->bisa('pembinaan.ubah') || $bisaUbah;
        $bukaCatatan = $bisaUbah && (blank($rapor?->catatan_wali_kelas) || old('form') === 'catatan');

        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $cardCls = 'rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
        $sectionHead = 'flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800';
        $sectionTitle = 'flex items-center gap-2.5 text-sm font-black text-slate-900 dark:text-white';
        $sectionDesc = 'mt-1 text-[11px] text-slate-500 dark:text-slate-400';
        $muted = 'text-[10px] text-slate-400';
        $btnPrimary = 'inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-xs font-black text-white transition';
        $btnGhost = 'inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300';

        $queryPeriode = [
            'tahun_ajaran' => $periode['tahun'],
            'semester' => $periode['semester'],
        ];
        $nilaiAkhir = $nilai->avg('nilai');
        $tugasBelum = $tugas->filter(fn ($t) => $t->label !== TugasHarian::SELESAI);

        $urlTranskrip = route('admin.akademik.transkrip.show', ['santri' => $santri] + $queryPeriode);
        $urlPdfTranskrip = $dokumenPdf
            ? $urlTranskrip.'#dokumen-transkrip'
            : ($bisaUbah
                ? route('admin.akademik.transkrip.index', [
                    'jenjang' => $santri->jenjang_pendidikan,
                    'tahun_ajaran' => $periode['tahun'],
                    'semester' => $periode['semester'],
                ]).'#transkrip-kelas'
                : null);

        $navItems = [
            ['id' => 'rekap-nilai', 'label' => 'Rekap Nilai', 'ikon' => 'fa-table-list'],
            ['id' => 'tugas', 'label' => 'Tugas Harian', 'ikon' => 'fa-list-check'],
            ['id' => 'catatan', 'label' => 'Catatan Admin', 'ikon' => 'fa-comment-dots'],
            ['id' => 'pelanggaran', 'label' => 'Pelanggaran', 'ikon' => 'fa-shield-halved'],
        ];
    @endphp

    <div class="space-y-6 pb-10">

        {{-- BAR ATAS --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ route('admin.akademik.nilai.index', $queryPeriode) }}"
                class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 transition hover:text-emerald-700 dark:text-slate-400 dark:hover:text-emerald-400">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar Santri
            </a>
            <div class="flex flex-wrap items-center gap-2">
                @if ($bisaUbah)
                    <a href="{{ route('admin.akademik.nilai.index', ['jenjang' => $santri->jenjang_pendidikan, 'kelas' => $santri->kelas] + $queryPeriode) }}#unggah-nilai"
                        class="{{ $btnGhost }}">
                        <i class="fa-solid fa-cloud-arrow-up"></i> Unggah Nilai
                    </a>
                @endif
                <a href="{{ route('admin.akademik.transkrip.show', ['santri' => $santri] + $queryPeriode) }}"
                    class="{{ $btnGhost }}">
                    <i class="fa-solid fa-file-lines"></i> Transkrip Nilai
                </a>
                <a href="{{ route('admin.akademik.transkrip.cetak', ['santri' => $santri] + $queryPeriode) }}" target="_blank"
                    class="{{ $btnPrimary }} bg-emerald-700 hover:bg-emerald-800">
                    <i class="fa-solid fa-print"></i> Cetak Rincian
                </a>
            </div>
        </div>

        {{-- IDENTITAS + PERIODE + RINGKASAN --}}
        <section class="{{ $cardCls }} p-5 sm:p-6">
            <div class="flex flex-col gap-5 xl:flex-row xl:items-start xl:justify-between">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-emerald-700 text-xl font-black text-white shadow-sm">
                        {{ strtoupper(substr($santri->nama_lengkap, 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Detail Santri</p>
                        <h1 class="truncate text-xl font-black text-slate-900 dark:text-white sm:text-2xl">{{ $santri->nama_lengkap }}</h1>
                        <div class="mt-2 flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                            <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2.5 py-1 text-emerald-700">
                                <i class="fa-solid fa-building-columns"></i> {{ $santri->jenjang_pendidikan ?: 'Jenjang belum diatur' }}
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                <i class="fa-solid fa-users"></i> Kelas {{ $santri->kelas ?: '—' }}
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                NIS {{ $santri->nomor_induk ?: '—' }}
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                <i class="fa-solid fa-bed"></i> {{ $santri->kamar ? 'Kamar '.$santri->kamar : 'Kamar belum diatur' }}
                            </span>
                        </div>
                    </div>
                </div>

                <form method="GET" action="{{ route('admin.akademik.nilai.detail', $santri) }}"
                    class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:flex-row sm:items-end dark:border-slate-700 dark:bg-slate-800/40">
                    <div class="sm:w-40">
                        <label class="{{ $labelCls }}">Tahun Ajaran</label>
                        <select name="tahun_ajaran" class="{{ $inputCls }}">
                            @foreach ($tahunPilihan as $tahun)
                                <option value="{{ $tahun }}" @selected($periode['tahun'] === $tahun)>{{ $tahun }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:w-44">
                        <label class="{{ $labelCls }}">Semester</label>
                        <select name="semester" class="{{ $inputCls }}">
                            @foreach (Akademik::SEMESTER as $kodeSemester => $labelSemester)
                                <option value="{{ $kodeSemester }}" @selected($periode['semester'] === $kodeSemester)>{{ $labelSemester }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="{{ $btnPrimary }} bg-emerald-700 hover:bg-emerald-800">
                        <i class="fa-solid fa-rotate"></i> Tampilkan
                    </button>
                </form>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @php
                    $kartu = [
                        ['label' => 'Rata-rata', 'nilai' => Akademik::formatNilai($nilaiAkhir), 'ikon' => 'fa-chart-simple', 'ikonCls' => 'bg-emerald-100 text-emerald-700'],
                        ['label' => 'Mapel Terisi', 'nilai' => $ringkasan['mapel_terisi'], 'ikon' => 'fa-book', 'ikonCls' => 'bg-emerald-100 text-emerald-700'],
                        ['label' => 'Tugas Belum', 'nilai' => $ringkasan['tugas_belum'], 'ikon' => 'fa-list-check', 'ikonCls' => 'bg-amber-100 text-amber-700'],
                        ['label' => 'Poin Pelanggaran', 'nilai' => $ringkasan['poin'], 'ikon' => 'fa-triangle-exclamation', 'ikonCls' => 'bg-amber-100 text-amber-700'],
                    ];
                @endphp
                @foreach ($kartu as $k)
                    <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3.5 dark:border-slate-700 dark:bg-slate-800/50">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $k['ikonCls'] }}">
                            <i class="fa-solid {{ $k['ikon'] }} text-sm"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-[10px] font-black uppercase tracking-wider text-slate-400">{{ $k['label'] }}</p>
                            <p class="text-xl font-black text-slate-900 dark:text-white">{{ $k['nilai'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- NAVIGASI CEPAT --}}
        <nav class="flex flex-wrap items-center gap-2">
            @foreach ($navItems as $item)
                <a href="#{{ $item['id'] }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                    <i class="fa-solid {{ $item['ikon'] }} text-[10px]"></i> {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- FLASH & ERROR --}}
        @foreach (['success' => 'emerald', 'error' => 'rose', 'info' => 'emerald'] as $jenisPesan => $warna)
            @if (session($jenisPesan))
                @php
                    $flashCls = match ($warna) {
                        'emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300',
                        'rose' => 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300',
                        default => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300',
                    };
                @endphp
                <div class="flex items-start gap-2.5 rounded-2xl border px-4 py-3.5 text-xs font-bold {{ $flashCls }}">
                    <i class="fa-solid fa-circle-info mt-0.5"></i>
                    <span>{{ session($jenisPesan) }}</span>
                </div>
            @endif
        @endforeach

        @if ($errors->any())
            <div class="space-y-1 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                @foreach ($errors->all() as $error)
                    <p class="flex items-start gap-2"><i class="fa-solid fa-triangle-exclamation mt-0.5"></i> {{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- REKAP NILAI PER SANTRI --}}
        <section id="rekap-nilai" class="{{ $cardCls }} scroll-mt-24">
            <div class="{{ $sectionHead }}">
                <div>
                    <h2 class="{{ $sectionTitle }}">
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-100 text-emerald-700"><i class="fa-solid fa-table-list"></i></span>
                        Rekap Nilai per Santri
                    </h2>
                    <p class="{{ $sectionDesc }}">
                        {{ $santri->nama_lengkap }} · {{ $periode['tahun'] }} · Semester {{ Akademik::labelSemester($periode['semester']) }}
                    </p>
                </div>
                <span class="self-start rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300 sm:self-center">
                    Rata-rata dari nilai terbit
                </span>
            </div>

            {{-- KARTU MOBILE --}}
            <div class="p-4 md:hidden">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-slate-800 dark:text-slate-100">{{ $santri->nama_lengkap }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                <span class="font-mono">{{ $santri->nomor_induk ?: 'Tanpa NIS' }}</span>
                                <span class="mx-1">·</span>{{ $santri->kelas ?? '—' }}
                            </p>
                        </div>
                        @if ($rekap['mapel'] > 0)
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-[11px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                {{ $rekap['predikat'] }}
                            </span>
                        @else
                            <span class="shrink-0 text-[10px] font-bold text-slate-400">Belum ada</span>
                        @endif
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Mapel</p>
                            <p class="text-sm font-black text-slate-700 dark:text-slate-200">{{ $rekap['mapel'] }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Rata-rata</p>
                            <p class="text-sm font-black text-slate-900 dark:text-white">{{ $rekap['mapel'] > 0 ? Akademik::formatNilai($rekap['rata']) : '—' }}</p>
                        </div>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        @if ($urlPdfTranskrip)
                            <a href="{{ $urlPdfTranskrip }}"
                                class="flex items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2.5 text-[11px] font-black text-white transition hover:bg-emerald-800">
                                <i class="fa-solid fa-file-pdf"></i> {{ $dokumenPdf ? 'PDF' : 'PDF Kelas' }}
                            </a>
                        @else
                            <span class="flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2.5 text-[11px] font-bold text-slate-400 dark:border-slate-700">
                                Belum ada PDF
                            </span>
                        @endif
                        <a href="{{ $urlTranskrip }}"
                            class="flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2.5 text-[11px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300 dark:hover:text-emerald-300">
                            <i class="fa-solid fa-file-lines"></i> Transkrip
                        </a>
                    </div>
                </div>
            </div>

            {{-- TABEL DESKTOP --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[860px] text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/60">
                        <tr>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">No</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">NIS</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Nama Santri</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Kelas</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Mapel</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Rata-rata</th>
                            <th class="px-4 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Predikat</th>
                            <th class="px-4 py-3 text-right text-[10px] font-black uppercase tracking-wider text-slate-400">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 text-xs text-slate-400">1</td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $santri->nomor_induk ?: '—' }}</td>
                            <td class="px-4 py-3 text-xs font-bold text-slate-800 dark:text-slate-100">{{ $santri->nama_lengkap }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">{{ $santri->kelas ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs font-bold text-slate-700 dark:text-slate-200">{{ $rekap['mapel'] }}</td>
                            <td class="px-4 py-3 text-xs font-black text-slate-900 dark:text-white">{{ $rekap['mapel'] > 0 ? Akademik::formatNilai($rekap['rata']) : '—' }}</td>
                            <td class="px-4 py-3">
                                @if ($rekap['mapel'] > 0)
                                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 text-[11px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                        {{ $rekap['predikat'] }}
                                    </span>
                                @else
                                    <span class="text-[10px] font-bold text-slate-400">Belum ada</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($urlPdfTranskrip)
                                        <a href="{{ $urlPdfTranskrip }}"
                                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[11px] font-black text-white transition hover:bg-emerald-800">
                                            <i class="fa-solid fa-file-pdf"></i> {{ $dokumenPdf ? 'PDF' : 'PDF Kelas' }}
                                        </a>
                                    @else
                                        <span class="text-[10px] font-bold text-slate-400">Belum ada PDF</span>
                                    @endif
                                    <a href="{{ $urlTranskrip }}"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2 text-[11px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300 dark:hover:text-emerald-300">
                                        <i class="fa-solid fa-file-lines"></i> Transkrip
                                    </a>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- TUGAS HARIAN --}}
        <section id="tugas" class="{{ $cardCls }} scroll-mt-24">
            <div class="{{ $sectionHead }}">
                <div>
                    <h2 class="{{ $sectionTitle }}">
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-100 text-emerald-700"><i class="fa-solid fa-list-check"></i></span>
                        Tugas Harian
                    </h2>
                    <p class="{{ $sectionDesc }}">Tambahkan tugas beserta lampiran. Setelah disimpan, tugas langsung tampil di portal wali santri.</p>
                </div>
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-[10px] font-black text-emerald-700">
                    {{ $tugas->count() }} tugas · {{ $tugasBelum->count() }} belum
                </span>
            </div>

            <div class="space-y-4 p-5">
                @if ($bisaTugas)
                    <div id="form-tambah-tugas" class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                        <p class="text-[11px] font-black text-emerald-800 dark:text-emerald-200">
                            <i class="fa-solid fa-plus mr-1"></i> Tambah Tugas Harian
                        </p>
                        <form method="POST" action="{{ route('admin.akademik.nilai.detail.tugas', $santri) }}" enctype="multipart/form-data"
                            class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @csrf
                            <input type="hidden" name="form" value="tugas">
                            <div class="sm:col-span-2">
                                <label class="{{ $labelCls }}">Judul Tugas</label>
                                <input type="text" name="judul" value="{{ old('form') === 'tugas' ? old('judul') : '' }}" class="{{ $inputCls }}" placeholder="Contoh: Murojaah surat Al-Mulk" required>
                            </div>
                            <div>
                                <label class="{{ $labelCls }}">Tanggal</label>
                                <input type="date" name="tanggal" value="{{ old('form') === 'tugas' ? old('tanggal', now()->toDateString()) : now()->toDateString() }}" class="{{ $inputCls }}" required>
                            </div>
                            <div>
                                <label class="{{ $labelCls }}">Lampiran (opsional)</label>
                                <input type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-semibold text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-700 file:px-3 file:py-1.5 file:text-[10px] file:font-black file:text-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                <p class="{{ $muted }} mt-1">PDF, gambar, atau Word. Maks. 10 MB.</p>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="{{ $labelCls }}">Deskripsi</label>
                                <textarea name="deskripsi" rows="2" class="{{ $inputCls }}" placeholder="Petunjuk atau target tugas">{{ old('form') === 'tugas' ? old('deskripsi') : '' }}</textarea>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 sm:col-span-2">
                                <button type="submit" class="{{ $btnPrimary }} bg-emerald-700 hover:bg-emerald-800">
                                    <i class="fa-solid fa-floppy-disk"></i> Simpan &amp; Kirim ke Wali
                                </button>
                                <span class="{{ $muted }}"><i class="fa-solid fa-circle-info mr-1"></i> Langsung masuk ke akun wali santri.</span>
                            </div>
                        </form>
                    </div>
                @endif

                <div class="space-y-2.5">
                    @forelse ($tugas as $t)
                        @php
                            $selesai = $t->label === TugasHarian::SELESAI;
                            $editTerbuka = old('form') === 'tugas-edit' && (int) old('tugas_id') === (int) $t->id;
                        @endphp
                        <div class="rounded-2xl border p-4 {{ $selesai ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50/60 dark:border-slate-700 dark:bg-slate-800/40' }}">
                            <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-xl border-2 {{ $selesai ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent' }}">
                                        <i class="fa-solid fa-check text-[11px]"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-xs font-black {{ $selesai ? 'text-emerald-800 line-through decoration-emerald-400' : 'text-slate-800 dark:text-slate-100' }}">{{ $t->judul }}</p>
                                            <span class="rounded-full px-2 py-0.5 text-[9px] font-black {{ $selesai ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                                {{ TugasHarian::labelStatus($t->label) }}
                                            </span>
                                        </div>
                                        <p class="mt-0.5 text-[10px] text-slate-400">
                                            Tugas {{ $t->created_at?->translatedFormat('d M Y') }}
                                            @if ($selesai && $t->updated_at && $t->updated_at->ne($t->created_at))
                                                · selesai {{ $t->updated_at->translatedFormat('d M Y') }}
                                            @endif
                                        </p>
                                        @if ($t->deskripsi)
                                            <p class="mt-1 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">{{ $t->deskripsi }}</p>
                                        @endif
                                        @if ($t->punyaBerkas())
                                            <a href="{{ $t->urlBerkas() }}" target="_blank" rel="noopener"
                                                class="mt-2 inline-flex max-w-full items-center gap-1.5 rounded-lg border border-emerald-200 bg-white px-2.5 py-1 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300">
                                                <i class="fa-solid fa-paperclip shrink-0"></i>
                                                <span class="truncate">{{ $t->namaBerkas() }}</span>
                                                <span class="shrink-0 text-slate-400">({{ $t->ukuranBerkasManusia() }})</span>
                                            </a>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 lg:shrink-0 lg:justify-end">
                                    @if ($bisaTugas)
                                        <form method="POST" action="{{ route('admin.akademik.nilai.detail.tugas.toggle', [$santri, $t]) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-[10px] font-black transition {{ $selesai ? 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' : 'bg-emerald-700 text-white hover:bg-emerald-800' }}">
                                                <i class="fa-solid {{ $selesai ? 'fa-rotate-left' : 'fa-check' }}"></i>
                                                {{ $selesai ? 'Batalkan Selesai' : 'Tandai Selesai' }}
                                            </button>
                                        </form>
                                        <button type="button" onclick="document.getElementById('edit-tugas-{{ $t->id }}').classList.toggle('hidden')"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-white px-3 py-2 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.akademik.nilai.detail.tugas.hapus', [$santri, $t]) }}" onsubmit="return confirm('Hapus tugas ini? Tugas juga akan hilang dari portal wali.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-white px-3 py-2 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-500/30 dark:bg-slate-900 dark:text-rose-300">
                                                <i class="fa-solid fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                            <i class="fa-solid fa-lock mr-1"></i> Hanya baca
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if ($bisaTugas)
                                <div id="edit-tugas-{{ $t->id }}" class="{{ $editTerbuka ? '' : 'hidden' }} mt-3 border-t border-slate-200/70 pt-3 dark:border-slate-700">
                                    <p class="mb-2 text-[10px] font-black uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                                        <i class="fa-solid fa-pen mr-1"></i> Edit Tugas
                                    </p>
                                    <form method="POST" action="{{ route('admin.akademik.nilai.detail.tugas.perbarui', [$santri, $t]) }}" enctype="multipart/form-data"
                                        class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="form" value="tugas-edit">
                                        <input type="hidden" name="tugas_id" value="{{ $t->id }}">
                                        <div class="sm:col-span-2">
                                            <label class="{{ $labelCls }}">Judul Tugas</label>
                                            <input type="text" name="judul" value="{{ $editTerbuka ? old('judul', $t->judul) : $t->judul }}" class="{{ $inputCls }}" required>
                                        </div>
                                        <div>
                                            <label class="{{ $labelCls }}">Tanggal</label>
                                            <input type="date" name="tanggal" value="{{ $editTerbuka ? old('tanggal', $t->created_at?->format('Y-m-d')) : $t->created_at?->format('Y-m-d') }}" class="{{ $inputCls }}" required>
                                        </div>
                                        <div>
                                            <label class="{{ $labelCls }}">{{ $t->punyaBerkas() ? 'Ganti Lampiran (opsional)' : 'Lampiran (opsional)' }}</label>
                                            <input type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-semibold text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-700 file:px-3 file:py-1.5 file:text-[10px] file:font-black file:text-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                            @if ($t->punyaBerkas())
                                                <p class="{{ $muted }} mt-1 truncate">Saat ini: {{ $t->namaBerkas() }}</p>
                                            @endif
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="{{ $labelCls }}">Deskripsi</label>
                                            <textarea name="deskripsi" rows="2" class="{{ $inputCls }}">{{ $editTerbuka ? old('deskripsi', $t->deskripsi) : $t->deskripsi }}</textarea>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 sm:col-span-2">
                                            <button type="submit" class="{{ $btnPrimary }} bg-emerald-700 hover:bg-emerald-800">
                                                <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                                            </button>
                                            <button type="button" onclick="document.getElementById('edit-tugas-{{ $t->id }}').classList.add('hidden')" class="{{ $btnGhost }}">
                                                <i class="fa-solid fa-xmark"></i> Batal
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center dark:border-slate-700">
                            <i class="fa-solid fa-list-check text-lg text-slate-300"></i>
                            <p class="mt-1 text-[11px] font-bold text-slate-500 dark:text-slate-400">Belum ada tugas harian.</p>
                            @if ($bisaTugas)
                                <p class="mt-0.5 text-[10px] text-slate-400">Isi form di atas untuk membuat tugas pertama.</p>
                            @endif
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- CATATAN & PELANGGARAN --}}
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">

            {{-- CATATAN ADMIN --}}
            <section id="catatan" class="{{ $cardCls }} scroll-mt-24">
                <div class="{{ $sectionHead }}">
                    <div>
                        <h2 class="{{ $sectionTitle }}">
                            <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-100 text-emerald-700"><i class="fa-solid fa-comment-dots"></i></span>
                            Catatan Admin Jenjang
                        </h2>
                        <p class="{{ $sectionDesc }}">Kritik, saran, atau catatan evaluasi yang dibaca wali santri.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($rapor)
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700">
                                <i class="fa-solid fa-circle-check"></i> Terbit
                            </span>
                        @endif
                        @if ($bisaUbah && filled($rapor?->catatan_wali_kelas))
                            <button type="button"
                                onclick="document.getElementById('catatan-form').classList.remove('hidden'); document.getElementById('catatan-tersimpan').classList.add('hidden');"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                <i class="fa-solid fa-pen"></i> Edit
                            </button>
                        @endif
                    </div>
                </div>

                <div class="p-5">
                    @if ($bisaUbah)
                        @if (filled($rapor?->catatan_wali_kelas))
                            <div id="catatan-tersimpan" class="{{ $bukaCatatan ? 'hidden' : '' }} rounded-2xl border border-emerald-100 bg-emerald-50/70 px-4 py-3 text-xs leading-relaxed text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">
                                <div class="flex items-start justify-between gap-3">
                                    <p class="mb-1 text-[10px] font-black uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                                        <i class="fa-solid fa-quote-left mr-1"></i> Catatan tersimpan
                                    </p>
                                    <form method="POST" action="{{ route('admin.akademik.nilai.detail.catatan.hapus', $santri) }}"
                                        onsubmit="return confirm('Hapus catatan admin untuk periode ini?')" class="shrink-0">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="tahun_ajaran" value="{{ $periode['tahun'] }}">
                                        <input type="hidden" name="semester" value="{{ $periode['semester'] }}">
                                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-500/30 dark:bg-slate-900 dark:text-rose-300">
                                            <i class="fa-solid fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                                <p class="font-semibold whitespace-pre-line">{{ $rapor->catatan_wali_kelas }}</p>
                            </div>
                        @endif

                        <div id="catatan-form" class="{{ $bukaCatatan ? '' : 'hidden' }} space-y-3">
                            <form method="POST" action="{{ route('admin.akademik.nilai.detail.catatan', $santri) }}" class="space-y-3">
                                @csrf
                                <input type="hidden" name="form" value="catatan">
                                <input type="hidden" name="tahun_ajaran" value="{{ $periode['tahun'] }}">
                                <input type="hidden" name="semester" value="{{ $periode['semester'] }}">
                                <div>
                                    <label class="{{ $labelCls }}">Catatan untuk wali</label>
                                    <textarea name="catatan" rows="6" class="{{ $inputCls }}" placeholder="Contoh: Ananda menunjukkan peningkatan hafalan. Mohon terus didampingi murojaah di rumah.">{{ old('form') === 'catatan' ? old('catatan', $rapor?->catatan_wali_kelas) : $rapor?->catatan_wali_kelas }}</textarea>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="{{ $muted }}">Rata-rata rapor: <b class="text-slate-600 dark:text-slate-300">{{ Akademik::formatNilai($rapor?->rata_rata ?? $nilaiAkhir) }}</b></p>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="submit" class="{{ $btnPrimary }} bg-emerald-700 hover:bg-emerald-800">
                                            <i class="fa-solid fa-floppy-disk"></i> Simpan Catatan
                                        </button>
                                        @if (filled($rapor?->catatan_wali_kelas))
                                            <button type="button"
                                                onclick="document.getElementById('catatan-form').classList.add('hidden'); document.getElementById('catatan-tersimpan').classList.remove('hidden');"
                                                class="{{ $btnGhost }}">
                                                <i class="fa-solid fa-xmark"></i> Batal
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </form>
                        </div>
                    @else
                        <p class="rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-xs leading-relaxed text-emerald-900 whitespace-pre-line dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">
                            {{ $rapor?->catatan_wali_kelas ?: 'Belum ada catatan admin jenjang untuk periode ini.' }}
                        </p>
                    @endif
                </div>
            </section>

            {{-- PELANGGARAN --}}
            <section id="pelanggaran" class="{{ $cardCls }} scroll-mt-24">
                <div class="{{ $sectionHead }}">
                    <div>
                        <h2 class="{{ $sectionTitle }}">
                            <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-100 text-emerald-700"><i class="fa-solid fa-shield-halved"></i></span>
                            Pengaduan &amp; Pelanggaran
                        </h2>
                        <p class="{{ $sectionDesc }}">Catatan pelanggaran aturan pesantren yang tampil di portal wali.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-black text-amber-700">{{ $ringkasan['poin'] }} poin</span>
                        @if ($bisaPelanggaran)
                            <button type="button" onclick="document.getElementById('form-tambah-pelanggaran').classList.toggle('hidden')"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                <i class="fa-solid fa-plus"></i> Tambah
                            </button>
                        @endif
                    </div>
                </div>

                <div class="space-y-2.5 p-5">
                    @forelse ($pelanggaran as $pel)
                        @php
                            $editPelanggaran = old('form') === 'pelanggaran-edit'
                                && (int) old('pelanggaran_id') === (int) $pel->id;
                        @endphp
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-3.5 dark:border-slate-700 dark:bg-slate-800/40">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-[11px] font-black text-slate-800 dark:text-slate-100">{{ $pel->jenis }}</p>
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[9px] font-black text-amber-700">{{ $pel->poin }} poin</span>
                                        <span class="text-[10px] text-slate-400">{{ $pel->tanggal?->translatedFormat('d M Y') }}</span>
                                    </div>
                                    @if ($pel->deskripsi)
                                        <p class="mt-1 text-[10px] leading-relaxed text-slate-600 dark:text-slate-300">{{ $pel->deskripsi }}</p>
                                    @endif
                                    @if ($pel->tindakan)
                                        <p class="mt-1 text-[10px] font-bold text-emerald-700 dark:text-emerald-400">Tindakan: {{ $pel->tindakan }}</p>
                                    @endif
                                </div>
                                @if ($bisaPelanggaran)
                                    <div class="flex shrink-0 items-center gap-1.5">
                                        <button type="button" onclick="document.getElementById('edit-pelanggaran-{{ $pel->id }}').classList.toggle('hidden')"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-50 dark:border-slate-700 dark:bg-slate-900 dark:text-emerald-300">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.akademik.nilai.detail.pelanggaran.hapus', [$santri, $pel]) }}" onsubmit="return confirm('Hapus catatan pelanggaran ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-500/30 dark:bg-slate-900 dark:text-rose-300" title="Hapus">
                                                <i class="fa-solid fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>

                            @if ($bisaPelanggaran)
                                <div id="edit-pelanggaran-{{ $pel->id }}" class="{{ $editPelanggaran ? '' : 'hidden' }} mt-3 border-t border-slate-200 pt-3 dark:border-slate-700">
                                    <form method="POST" action="{{ route('admin.akademik.nilai.detail.pelanggaran.perbarui', [$santri, $pel]) }}"
                                        class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="form" value="pelanggaran-edit">
                                        <input type="hidden" name="pelanggaran_id" value="{{ $pel->id }}">
                                        <div>
                                            <label class="{{ $labelCls }}">Tanggal</label>
                                            <input type="date" name="tanggal" value="{{ $editPelanggaran ? old('tanggal', $pel->tanggal?->format('Y-m-d')) : $pel->tanggal?->format('Y-m-d') }}" class="{{ $inputCls }}" required>
                                        </div>
                                        <div>
                                            <label class="{{ $labelCls }}">Poin</label>
                                            <input type="number" name="poin" min="0" max="1000" value="{{ $editPelanggaran ? old('poin', $pel->poin) : $pel->poin }}" class="{{ $inputCls }}" required>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="{{ $labelCls }}">Jenis Pelanggaran</label>
                                            <input type="text" name="jenis" value="{{ $editPelanggaran ? old('jenis', $pel->jenis) : $pel->jenis }}" class="{{ $inputCls }}" required>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="{{ $labelCls }}">Deskripsi</label>
                                            <textarea name="deskripsi" rows="2" class="{{ $inputCls }}">{{ $editPelanggaran ? old('deskripsi', $pel->deskripsi) : $pel->deskripsi }}</textarea>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="{{ $labelCls }}">Tindakan / Pembinaan</label>
                                            <input type="text" name="tindakan" value="{{ $editPelanggaran ? old('tindakan', $pel->tindakan) : $pel->tindakan }}" class="{{ $inputCls }}">
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 sm:col-span-2">
                                            <button type="submit" class="{{ $btnPrimary }} bg-emerald-700 hover:bg-emerald-800">
                                                <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                                            </button>
                                            <button type="button" onclick="document.getElementById('edit-pelanggaran-{{ $pel->id }}').classList.add('hidden')" class="{{ $btnGhost }}">
                                                <i class="fa-solid fa-xmark"></i> Batal
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center dark:border-slate-700">
                            <i class="fa-solid fa-shield-halved text-lg text-slate-300"></i>
                            <p class="mt-1 text-[11px] font-bold text-slate-500 dark:text-slate-400">Tidak ada catatan pelanggaran.</p>
                        </div>
                    @endforelse

                    @if ($bisaPelanggaran)
                        <div id="form-tambah-pelanggaran" class="{{ old('form') === 'pelanggaran' || $pelanggaran->isEmpty() ? '' : 'hidden' }} rounded-2xl border border-emerald-200 bg-emerald-50/40 p-3.5 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                            <p class="text-[11px] font-black text-emerald-800 dark:text-emerald-200">
                                <i class="fa-solid fa-plus mr-1"></i> Tambah Catatan Pelanggaran
                            </p>
                            <form method="POST" action="{{ route('admin.akademik.nilai.detail.pelanggaran', $santri) }}"
                                class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                @csrf
                                <input type="hidden" name="form" value="pelanggaran">
                                <div>
                                    <label class="{{ $labelCls }}">Tanggal</label>
                                    <input type="date" name="tanggal" value="{{ old('form') === 'pelanggaran' ? old('tanggal', now()->toDateString()) : now()->toDateString() }}" class="{{ $inputCls }}" required>
                                </div>
                                <div>
                                    <label class="{{ $labelCls }}">Poin</label>
                                    <input type="number" name="poin" min="0" max="1000" value="{{ old('form') === 'pelanggaran' ? old('poin', 0) : 0 }}" class="{{ $inputCls }}" required>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="{{ $labelCls }}">Jenis Pelanggaran</label>
                                    <input type="text" name="jenis" value="{{ old('form') === 'pelanggaran' ? old('jenis') : '' }}" class="{{ $inputCls }}" placeholder="Contoh: Terlambat kegiatan" required>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="{{ $labelCls }}">Deskripsi</label>
                                    <textarea name="deskripsi" rows="2" class="{{ $inputCls }}" placeholder="Uraian singkat kejadian">{{ old('form') === 'pelanggaran' ? old('deskripsi') : '' }}</textarea>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="{{ $labelCls }}">Tindakan / Pembinaan</label>
                                    <input type="text" name="tindakan" value="{{ old('form') === 'pelanggaran' ? old('tindakan') : '' }}" class="{{ $inputCls }}" placeholder="Contoh: Pembinaan oleh pengurus">
                                </div>
                                <div class="flex flex-wrap items-center gap-2 sm:col-span-2">
                                    <button type="submit" class="{{ $btnPrimary }} bg-emerald-700 hover:bg-emerald-800">
                                        <i class="fa-solid fa-floppy-disk"></i> Simpan Pelanggaran
                                    </button>
                                    @if ($pelanggaran->isNotEmpty())
                                        <button type="button" onclick="document.getElementById('form-tambah-pelanggaran').classList.add('hidden')" class="{{ $btnGhost }}">
                                            <i class="fa-solid fa-xmark"></i> Batal
                                        </button>
                                    @endif
                                </div>
                            </form>
                        </div>
                    @endif
                </div>
            </section>
        </div>

    </div>
@endsection
