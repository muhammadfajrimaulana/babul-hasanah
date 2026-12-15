@extends('layouts.admin')

@section('title', 'Nilai Santri - Akademik')

@use('App\Support\Akademik')

@section('content')
    @php
        $user = auth()->user();
        $bisaUbah = $user->bisa('akademik.ubah');
        $bisaTerbit = $user->bisa('akademik.terbit');
        $slugAdmin = $user->jenjangSlug();
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $queryPeriode = [
            'tahun_ajaran' => $filter['tahun'],
            'semester' => $filter['semester'],
        ];
    @endphp

    <div class="space-y-6 pb-8">
        {{-- HEADER --}}
        <section class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-10 bottom-4 text-[150px] leading-none text-white/5">
                <i class="fa-solid fa-book-open-reader"></i>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-book-open-reader"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-100">Akademik</span>
                            <span class="rounded-full border border-emerald-300/20 bg-emerald-300/10 px-3 py-1 text-[10px] font-black text-emerald-100">
                                <i class="fa-solid fa-building-columns mr-1"></i>{{ $user->namaJenjang() }}
                            </span>
                            @unless ($bisaUbah)
                                <span class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-bold text-white/90">
                                    <i class="fa-solid fa-eye mr-1"></i> Mode monitoring
                                </span>
                            @endunless
                        </div>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Nilai Santri</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Pilih kelas dan mata pelajaran, isi nilai seluruh santri, lalu terbitkan. Nilai yang terbit otomatis mengisi rekap dan transkrip.
                        </p>
                    </div>
                </div>

                @if ($bisaUbah && $slugAdmin)
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('admin.akademik.transkrip.index', $queryPeriode) }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50">
                            <i class="fa-solid fa-file-lines"></i> Transkrip
                        </a>
                    </div>
                @endif
            </div>
        </section>

        @include('dashboard.akademik._peringatan-jenjang')

        @foreach (['success', 'error', 'info'] as $jenisPesan)
            @if (session($jenisPesan))
                @php
                    $flashCls = match ($jenisPesan) {
                        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300',
                        'error' => 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300',
                        default => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300',
                    };
                    $flashIkon = match ($jenisPesan) {
                        'success' => 'fa-circle-check',
                        'error' => 'fa-triangle-exclamation',
                        default => 'fa-circle-info',
                    };
                @endphp
                <div class="flex items-start gap-2.5 rounded-2xl border px-4 py-3.5 text-xs font-bold {{ $flashCls }}">
                    <i class="fa-solid {{ $flashIkon }} mt-0.5"></i>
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

        {{-- FILTER --}}
        <form method="GET" action="{{ route('admin.akademik.nilai.index') }}"
            class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h3 class="text-sm font-black text-slate-900 dark:text-white">
                    <i class="fa-solid fa-filter mr-1.5 text-emerald-600"></i> Filter Data
                </h3>
                <span class="text-[10px] font-bold text-slate-400">Tahun {{ $filter['tahun'] }} · Semester {{ Akademik::labelSemester($filter['semester']) }}</span>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 {{ $slugAdmin ? 'xl:grid-cols-5' : 'xl:grid-cols-6' }}">
                @if ($slugAdmin)
                    <input type="hidden" name="jenjang" value="{{ $slugAdmin }}">
                @else
                    <div>
                        <label class="{{ $labelCls }}">Jenjang</label>
                        <select name="jenjang" class="{{ $inputCls }}">
                            <option value="">Semua jenjang</option>
                            @foreach ($daftarJenjang as $j)
                                <option value="{{ $j['slug'] }}" @selected($filter['jenjang'] === $j['slug'])>{{ $j['kode'] }} — {{ $j['nama'] }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label class="{{ $labelCls }}">Kelas</label>
                    <select name="kelas" class="{{ $inputCls }}">
                        <option value="">Semua kelas</option>
                        @foreach ($daftarKelas as $kelas)
                            <option value="{{ $kelas }}" @selected($filter['kelas'] === $kelas)>{{ $kelas }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="{{ $labelCls }}">Mata Pelajaran</label>
                    <select name="mata_pelajaran_id" class="{{ $inputCls }}">
                        <option value="">Semua mapel</option>
                        @foreach ($daftarMapel as $mapel)
                            <option value="{{ $mapel->id }}" @selected($filter['mapel']?->id === $mapel->id)>
                                {{ $mapel->kode }} — {{ $mapel->nama }}{{ $slugAdmin ? '' : ' · '.$mapel->jenjang }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="{{ $labelCls }}">Tahun Ajaran</label>
                    <select name="tahun_ajaran" class="{{ $inputCls }}">
                        @foreach ($tahunPilihan as $tahun)
                            <option value="{{ $tahun }}" @selected($filter['tahun'] === $tahun)>{{ $tahun }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="{{ $labelCls }}">Semester</label>
                    <select name="semester" class="{{ $inputCls }}">
                        @foreach (Akademik::SEMESTER as $kodeSemester => $labelSemester)
                            <option value="{{ $kodeSemester }}" @selected($filter['semester'] === $kodeSemester)>{{ $labelSemester }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="{{ $labelCls }}">Kategori Nilai</label>
                    <select name="kategori" class="{{ $inputCls }}">
                        @foreach (Akademik::KATEGORI as $kodeKategori => $labelKategori)
                            <option value="{{ $kodeKategori }}" @selected($filter['kategori'] === $kodeKategori)>{{ $labelKategori }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if ($filter['mismatch'])
                <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] font-bold text-amber-800">
                    <i class="fa-solid fa-triangle-exclamation mr-1"></i> Mapel yang dipilih bukan untuk jenjang ini.
                </p>
            @endif

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
                <p class="text-[10px] text-slate-400">
                    <i class="fa-solid fa-circle-info mr-1"></i>
                    Isi nilai lewat panel <b>Input Nilai</b> di bawah, atau klik <b>Detail</b> pada nama santri untuk tugas, catatan, dokumen, dan pelanggaran.
                </p>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.akademik.nilai.index') }}"
                        class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        Reset
                    </a>
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-800">
                        <i class="fa-solid fa-magnifying-glass"></i> Tampilkan
                    </button>
                </div>
            </div>
        </form>

        {{-- INPUT NILAI --}}
        <section id="input-cepat"
            class="scroll-mt-24 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                <div>
                    <h3 class="flex items-center gap-2.5 text-sm font-black text-slate-900 dark:text-white">
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-100 text-emerald-700"><i class="fa-solid fa-pen-to-square"></i></span>
                        Input Nilai
                    </h3>
                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                        Pilih <b>Kelas</b> dan <b>Mata Pelajaran</b> pada filter di atas, lalu isi nilai seluruh santri di kelas itu. Nilai tersimpan sebagai draft dan baru tampil di portal wali setelah diterbitkan.
                    </p>
                </div>
                @if ($filter['lengkap'])
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-black text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        {{ $santriKonteks->count() }} santri
                    </span>
                @endif
            </div>

            @if (! $bisaUbah)
                <div class="p-5">
                    <p class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-[11px] font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
                        <i class="fa-solid fa-eye mr-1"></i> Mode hanya baca. Input nilai hanya untuk akun dengan izin mengubah akademik.
                    </p>
                </div>
            @elseif (! $filter['lengkap'])
                <div class="space-y-3 p-5">
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[11px] font-bold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid fa-circle-info mr-1"></i>
                        @if ($filter['mismatch'])
                            Mata pelajaran yang dipilih bukan untuk jenjang ini. Pilih mapel yang sesuai.
                        @elseif (! $filter['jenjang'])
                            Langkah 1: pilih <b>Jenjang</b> pada filter di atas.
                        @elseif (! $filter['kelas'])
                            Langkah 2: pilih <b>Kelas</b> pada filter di atas.
                        @else
                            Langkah 3: pilih <b>Mata Pelajaran</b> pada filter di atas.
                        @endif
                    </div>
                    <p class="text-[10px] text-slate-400">
                        Setelah kelas &amp; mapel dipilih, form input semua santri di kelas tersebut muncul di sini secara otomatis.
                    </p>
                </div>
            @else
                @php
                    $totalDraft = $nilaiKonteks->where('status', 'draft')->count();
                    $totalTerbit = $nilaiKonteks->where('status', 'published')->count();
                    $totalKosong = $santriKonteks->count() - $nilaiKonteks->count();
                    $hiddenKonteks = [
                        'jenjang' => $filter['jenjang'],
                        'kelas' => $filter['kelas'],
                        'mata_pelajaran_id' => $filter['mapel']->id,
                        'tahun_ajaran' => $filter['tahun'],
                        'semester' => $filter['semester'],
                        'kategori' => $filter['kategori'],
                    ];
                @endphp

                <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-5 py-3 text-[10px] font-bold dark:border-slate-800">
                    <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">{{ $filter['mapel']->nama }} · {{ Akademik::labelKategori($filter['kategori']) }}</span>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-slate-600 dark:bg-slate-800 dark:text-slate-300"><i class="fa-solid fa-user-tie mr-1"></i>{{ $filter['mapel']->guru?->name ?? 'Guru pengampu belum diatur' }}</span>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-slate-600 dark:bg-slate-800 dark:text-slate-300">Kelas {{ $filter['kelas'] }}</span>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $filter['tahun'] }} · Semester {{ Akademik::labelSemester($filter['semester']) }}</span>
                    <span class="ml-auto flex flex-wrap items-center gap-2">
                        <span class="rounded-lg bg-amber-100 px-2.5 py-1 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300"><i class="fa-solid fa-clock mr-1"></i>{{ $totalDraft }} draft</span>
                        <span class="rounded-lg bg-emerald-100 px-2.5 py-1 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"><i class="fa-solid fa-circle-check mr-1"></i>{{ $totalTerbit }} terbit</span>
                        @if ($totalKosong > 0)
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ $totalKosong }} kosong</span>
                        @endif
                    </span>
                </div>

                @if ($santriKonteks->isEmpty())
                    <div class="p-5">
                        <p class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                            <i class="fa-solid fa-triangle-exclamation mr-1"></i> Belum ada santri di kelas {{ $filter['kelas'] }}.
                        </p>
                    </div>
                @else
                    <form method="POST" action="{{ route('admin.akademik.nilai.store') }}">
                        @csrf
                        @foreach ($hiddenKonteks as $namaKonteks => $isiKonteks)
                            <input type="hidden" name="{{ $namaKonteks }}" value="{{ $isiKonteks }}">
                        @endforeach

                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[720px] text-left">
                                <thead class="bg-slate-50 dark:bg-slate-800/50">
                                    <tr>
                                        <th class="px-5 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Santri</th>
                                        <th class="px-5 py-3 text-center text-[10px] font-black uppercase tracking-wider text-slate-400">Status</th>
                                        <th class="px-5 py-3 text-center text-[10px] font-black uppercase tracking-wider text-slate-400">Nilai (0–100)</th>
                                        <th class="px-5 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Catatan (opsional)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @foreach ($santriKonteks as $sKonteks)
                                        @php
                                            $barisNilai = $nilaiKonteks->get($sKonteks->id);
                                        @endphp
                                        <tr class="transition hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                            <td class="px-5 py-3">
                                                <p class="text-xs font-black text-slate-800 dark:text-slate-100">{{ $sKonteks->nama_lengkap }}</p>
                                                <p class="font-mono text-[10px] text-slate-400">{{ $sKonteks->nomor_induk ?: 'Tanpa NIS' }}</p>
                                            </td>
                                            <td class="px-5 py-3 text-center">
                                                @if ($barisNilai?->status === 'published')
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700"><i class="fa-solid fa-circle-check"></i> Terbit</span>
                                                @elseif ($barisNilai?->status === 'draft')
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-black text-amber-700"><i class="fa-solid fa-clock"></i> Draft</span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-500"><i class="fa-solid fa-minus"></i> Belum</span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-3">
                                                <input type="number" name="nilai[{{ $sKonteks->id }}]" step="0.01" min="0" max="100"
                                                    value="{{ old('nilai.'.$sKonteks->id, $barisNilai?->nilai) }}"
                                                    class="w-28 rounded-xl border border-slate-200 bg-white px-3 py-2 text-center text-sm font-black text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                                    placeholder="—">
                                            </td>
                                            <td class="px-5 py-3">
                                                <input type="text" name="catatan[{{ $sKonteks->id }}]" maxlength="255"
                                                    value="{{ old('catatan.'.$sKonteks->id, $barisNilai?->catatan) }}"
                                                    class="{{ $inputCls }}"
                                                    placeholder="Catatan untuk wali santri">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-[10px] text-slate-400">
                                <i class="fa-solid fa-circle-info mr-1"></i>
                                Kosongkan nilai draft untuk membatalkan. Nilai yang sudah terbit dan diubah otomatis kembali menjadi draft.
                            </p>
                            <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800">
                                <i class="fa-solid fa-floppy-disk"></i> Simpan sebagai Draft
                            </button>
                        </div>
                    </form>

                    <div class="grid gap-3 border-t border-slate-100 px-5 py-4 dark:border-slate-800 sm:grid-cols-2">
                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                            <p class="text-[11px] font-black text-emerald-800 dark:text-emerald-300"><i class="fa-solid fa-paper-plane mr-1"></i> Terbitkan Nilai</p>
                            <p class="mt-1 text-[10px] text-emerald-700/80 dark:text-emerald-300/80">
                                {{ $totalDraft }} nilai draft pada konteks ini. Setelah diterbitkan, wali bisa melihatnya di portal dan transkrip.
                            </p>
                            @if ($bisaTerbit && $totalDraft > 0)
                                <form method="POST" action="{{ route('admin.akademik.nilai.terbitkan') }}" class="mt-3">
                                    @csrf
                                    @foreach ($hiddenKonteks as $namaKonteks => $isiKonteks)
                                        <input type="hidden" name="{{ $namaKonteks }}" value="{{ $isiKonteks }}">
                                    @endforeach
                                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-[11px] font-black text-white transition hover:bg-emerald-800">
                                        <i class="fa-solid fa-paper-plane"></i> Terbitkan {{ $totalDraft }} Nilai
                                    </button>
                                </form>
                            @elseif (! $bisaTerbit)
                                <p class="mt-3 rounded-xl bg-white/70 px-3 py-2 text-[10px] font-bold text-slate-500 dark:bg-slate-900/60 dark:text-slate-400">
                                    Akun Anda tidak memiliki izin menerbitkan nilai.
                                </p>
                            @else
                                <p class="mt-3 rounded-xl bg-white/70 px-3 py-2 text-[10px] font-bold text-slate-500 dark:bg-slate-900/60 dark:text-slate-400">
                                    Tidak ada draft untuk diterbitkan pada konteks ini.
                                </p>
                            @endif
                        </div>

                        <details class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4 dark:border-slate-700 dark:bg-slate-800/40">
                            <summary class="cursor-pointer text-[11px] font-black text-slate-700 marker:content-none dark:text-slate-200">
                                <i class="fa-solid fa-file-csv mr-1 text-emerald-600"></i> Import Nilai dari CSV
                            </summary>
                            <p class="mt-2 text-[10px] text-slate-500 dark:text-slate-400">
                                Kolom wajib: <b>nomor_induk</b> dan <b>nilai</b>. Kolom konteks mengikuti filter aktif. Baris tersimpan sebagai draft.
                            </p>
                            <form method="POST" action="{{ route('admin.akademik.nilai.import') }}" enctype="multipart/form-data" class="mt-3 space-y-2">
                                @csrf
                                @foreach ($hiddenKonteks as $namaKonteks => $isiKonteks)
                                    <input type="hidden" name="{{ $namaKonteks }}" value="{{ $isiKonteks }}">
                                @endforeach
                                <input type="file" name="file_csv" accept=".csv,.txt" required class="{{ $inputCls }}">
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-800 px-3 py-2 text-[10px] font-black text-white transition hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600">
                                        <i class="fa-solid fa-upload"></i> Import CSV
                                    </button>
                                    <a href="{{ route('admin.akademik.nilai.template') }}"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[10px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                        <i class="fa-solid fa-download"></i> Template
                                    </a>
                                </div>
                            </form>
                        </details>
                    </div>

                    @if (session('import_errors'))
                        <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                            <p class="text-[10px] font-black uppercase tracking-wider text-rose-600">Baris CSV yang dilewati</p>
                            <ul class="mt-2 space-y-1 text-[10px] text-rose-700 dark:text-rose-300">
                                @foreach (session('import_errors') as $kesalahan)
                                    <li><i class="fa-solid fa-circle-exclamation mr-1"></i> {{ $kesalahan }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endif
            @endif
        </section>

        {{-- RINGKASAN --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @php
                $kartu = [
                    ['label' => 'Santri', 'nilai' => $ringkasan['total'], 'ikon' => 'fa-users', 'warna' => 'text-emerald-700 bg-emerald-50 border-emerald-100'],
                    ['label' => 'Sudah Dinilai', 'nilai' => $ringkasan['terisi'], 'ikon' => 'fa-clipboard-check', 'warna' => 'text-emerald-700 bg-emerald-50 border-emerald-100'],
                    ['label' => 'Rata-rata', 'nilai' => Akademik::formatNilai($ringkasan['rata']), 'ikon' => 'fa-chart-simple', 'warna' => 'text-emerald-700 bg-emerald-50 border-emerald-100'],
                    ['label' => 'Tugas Belum', 'nilai' => $ringkasan['tugas_belum'], 'ikon' => 'fa-list-check', 'warna' => 'text-amber-700 bg-amber-50 border-amber-100'],
                ];
            @endphp
            @foreach ($kartu as $k)
                <div class="rounded-2xl border {{ $k['warna'] }} p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-500">{{ $k['label'] }}</span>
                        <i class="fa-solid {{ $k['ikon'] }} text-xs opacity-60"></i>
                    </div>
                    <p class="mt-2 text-xl font-black">{{ $k['nilai'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- DAFTAR SANTRI --}}
        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                <div>
                    <h3 class="text-sm font-black text-slate-900 dark:text-white">Daftar Santri</h3>
                    <p class="mt-0.5 text-[10px] text-slate-400">
                        Konteks: {{ $filter['mapel']?->nama ?? 'Semua mata pelajaran' }} · {{ Akademik::labelKategori($filter['kategori']) }} · {{ $filter['tahun'] }} · Semester {{ Akademik::labelSemester($filter['semester']) }}
                    </p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-black text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    {{ $santris->total() }} santri
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/50">
                        <tr>
                            <th class="px-5 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Santri</th>
                            <th class="px-5 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Jenjang / Kelas</th>
                            <th class="px-5 py-3 text-[10px] font-black uppercase tracking-wider text-slate-400">Konteks Nilai</th>
                            <th class="px-5 py-3 text-center text-[10px] font-black uppercase tracking-wider text-slate-400">Nilai</th>
                            <th class="px-5 py-3 text-center text-[10px] font-black uppercase tracking-wider text-slate-400">Status</th>
                            <th class="px-5 py-3 text-right text-[10px] font-black uppercase tracking-wider text-slate-400">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($santris as $santri)
                            @php
                                $baris = $nilai->get($santri->id, collect());
                                $satu = $filter['mapel'] && $filter['kategori'] ? $baris->first() : null;
                                $rataSantri = $baris->avg('nilai');
                                $jumlahMapel = $baris->pluck('mata_pelajaran_id')->unique()->count();
                            @endphp
                            <tr class="transition hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            {{ strtoupper(substr($santri->nama_lengkap, 0, 1)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-black text-slate-800 dark:text-slate-100">{{ $santri->nama_lengkap }}</p>
                                            <p class="font-mono text-[10px] text-slate-400">{{ $santri->nomor_induk ?: 'Tanpa NIS' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200">{{ $santri->jenjang_pendidikan ?: '—' }}</p>
                                    <p class="text-[10px] text-slate-400">Kelas {{ $santri->kelas ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200">{{ $filter['mapel']?->nama ?? 'Semua mapel' }}</p>
                                    <p class="text-[10px] text-slate-400">{{ Akademik::labelKategori($filter['kategori']) }} · {{ $filter['tahun'] }} · {{ Akademik::labelSemester($filter['semester']) }}</p>
                                    @if (! $filter['mapel'])
                                        <p class="text-[10px] text-slate-400">{{ $jumlahMapel }} mapel terisi</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @if ($satu)
                                        <span class="text-sm font-black text-slate-800 dark:text-slate-100">{{ Akademik::formatNilai($satu->nilai) }}</span>
                                    @else
                                        <span class="text-xs font-black text-slate-700 dark:text-slate-200">{{ $baris->isEmpty() ? '—' : Akademik::formatNilai($rataSantri) }}</span>
                                        @if (! $baris->isEmpty())
                                            <p class="text-[9px] text-slate-400">rata-rata</p>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @if ($satu)
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-black {{ $satu->status === 'published' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                            <i class="fa-solid {{ $satu->status === 'published' ? 'fa-circle-check' : 'fa-clock' }}"></i>
                                            {{ Akademik::labelStatus($satu->status) }}
                                        </span>
                                    @elseif ($baris->isEmpty())
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-500">
                                            <i class="fa-solid fa-minus"></i> Kosong
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700">
                                            <i class="fa-solid fa-circle-check"></i> {{ $baris->where('status', 'published')->count() }} terbit
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.akademik.transkrip.show', ['santri' => $santri, 'tahun_ajaran' => $filter['tahun'], 'semester' => $filter['semester']]) }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300"
                                            title="Lihat transkrip">
                                            <i class="fa-solid fa-file-lines text-[11px]"></i>
                                        </a>
                                        <a href="{{ route('admin.akademik.nilai.detail', ['santri' => $santri, 'tahun_ajaran' => $filter['tahun'], 'semester' => $filter['semester']]) }}"
                                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                            <i class="fa-solid fa-up-right-from-square"></i> Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-14 text-center">
                                    <i class="fa-solid fa-users-slash text-3xl text-slate-300"></i>
                                    <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-200">Belum ada santri pada filter ini</p>
                                    <p class="mt-1 text-[11px] text-slate-400">Coba ubah jenjang, kelas, atau kata kunci filter.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($santris->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                    {{ $santris->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
