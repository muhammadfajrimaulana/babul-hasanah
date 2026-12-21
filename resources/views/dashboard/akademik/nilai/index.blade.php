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
        <section class="rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="text-[10px] font-black uppercase tracking-wider text-emerald-200/80">
                        Akademik &bull; {{ $user->namaJenjang() }}
                    </p>
                    <h1 class="mt-1.5 text-2xl font-black tracking-tight sm:text-3xl">Nilai Santri</h1>
                    <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                        Pusat unggah nilai santri: unggah berkas nilai (CSV) untuk semua kategori
                        (tugas, UTS, UAS, hafalan) dan unggah rapor PDF, lalu terbitkan agar wali santri
                        dapat melihat sekaligus mengunduh nilainya di portal.
                    </p>
                    @if (! empty($filter['sistemPenilaian']))
                        <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-bold text-white/90 ring-1 ring-white/20">
                            <i class="fa-solid fa-clipboard-check text-[9px]"></i> Sistem Penilaian: {{ $filter['sistemPenilaian'] }}
                        </p>
                    @endif
                    @unless ($bisaUbah)
                        <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-bold text-white/90 ring-1 ring-white/20">
                            <i class="fa-solid fa-eye text-[9px]"></i> Mode monitoring &mdash; hanya baca
                        </p>
                    @endunless
                </div>

                @if ($bisaUbah && $slugAdmin)
                    <a href="{{ route('admin.akademik.transkrip.index', $queryPeriode) }}"
                        class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 sm:self-center">
                        Transkrip
                    </a>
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
            class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 lg:grid-cols-3 {{ $slugAdmin ? 'xl:grid-cols-6' : 'xl:grid-cols-7' }}">
                @if ($slugAdmin)
                    <input type="hidden" name="jenjang" value="{{ $slugAdmin }}">
                @else
                    <div>
                        <label class="{{ $labelCls }}">Jenjang</label>
                        <select name="jenjang" class="{{ $inputCls }}">
                            <option value="">Semua jenjang</option>
                            @foreach ($daftarJenjang as $j)
                                <option value="{{ $j['slug'] }}" @selected($filter['jenjang'] === $j['slug'])>{{ $j['kode'] }} &mdash; {{ $j['nama'] }}</option>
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
                                {{ $mapel->kode }} &mdash; {{ $mapel->nama }}{{ $slugAdmin ? '' : ' · '.$mapel->jenjang }}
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

                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.akademik.nilai.index') }}"
                        class="flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-center text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        Reset
                    </a>
                    <button type="submit"
                        class="flex-1 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-800">
                        Tampilkan
                    </button>
                </div>
            </div>

            @if ($filter['mismatch'])
                <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] font-bold text-amber-800">
                    <i class="fa-solid fa-triangle-exclamation mr-1"></i> Mapel yang dipilih bukan untuk jenjang ini.
                </p>
            @endif

            <p class="mt-3 flex items-start gap-1.5 text-[10px] leading-relaxed text-slate-400">
                <i class="fa-solid fa-circle-info mt-0.5"></i>
                <span>
                    Filter menentukan konteks unggah nilai CSV (jenjang, kelas, mapel, tahun ajaran, semester, kategori)
                    dan periode daftar rapor PDF. Nilai Tugas, UTS, UAS, dan Hafalan diunggah dari halaman ini.
                </span>
            </p>
        </form>

        {{-- UNGGAH NILAI (CSV) --}}
        <section id="unggah-nilai"
            class="scroll-mt-24 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                <div class="flex items-start gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">Unggah Berkas Nilai (CSV)</h3>
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Cukup unggah berkas nilai; tidak ada input manual per santri di halaman ini.
                            Nilai hasil unggah tersimpan sebagai <b>draft</b> dan baru tampil di portal wali setelah diterbitkan.
                        </p>
                    </div>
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
                        <i class="fa-solid fa-eye mr-1"></i> Mode hanya baca. Fitur unggah nilai hanya untuk akun dengan izin mengubah akademik.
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
                        Form unggah nilai CSV (beserta tombol Terbitkan) muncul di sini setelah jenjang, kelas, dan mapel dipilih.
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
                    <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">{{ $filter['mapel']->nama }} &middot; {{ Akademik::labelKategori($filter['kategori']) }}</span>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-slate-600 dark:bg-slate-800 dark:text-slate-300"><i class="fa-solid fa-user-tie mr-1"></i>{{ $filter['mapel']->guru?->nama ?? 'Guru pengampu belum diatur' }}</span>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-slate-600 dark:bg-slate-800 dark:text-slate-300">Kelas {{ $filter['kelas'] }}</span>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $filter['tahun'] }} &middot; Semester {{ Akademik::labelSemester($filter['semester']) }}</span>
                    <span class="ml-auto flex flex-wrap items-center gap-2">
                        <span class="rounded-lg bg-amber-100 px-2.5 py-1 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300"><i class="fa-solid fa-clock mr-1"></i>{{ $totalDraft }} draft</span>
                        <span class="rounded-lg bg-emerald-100 px-2.5 py-1 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"><i class="fa-solid fa-circle-check mr-1"></i>{{ $totalTerbit }} terbit</span>
                        @if ($totalKosong > 0)
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ $totalKosong }} kosong</span>
                        @endif
                    </span>
                </div>

                @if (session('import_errors'))
                    <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <p class="text-[10px] font-black uppercase tracking-wider text-rose-600">Baris CSV yang dilewati</p>
                        <ul class="mt-2 space-y-1 text-[10px] text-rose-700 dark:text-rose-300">
                            @foreach (session('import_errors') as $kesalahan)
                                <li><i class="fa-solid fa-circle-exclamation mr-1"></i> {{ $kesalahan }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($santriKonteks->isEmpty())
                    <div class="p-5">
                        <p class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                            <i class="fa-solid fa-triangle-exclamation mr-1"></i> Belum ada santri di kelas {{ $filter['kelas'] }}.
                        </p>
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-4 p-5 xl:grid-cols-2">
                        {{-- FORM UNGGAH CSV --}}
                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h4 class="text-xs font-black text-slate-900 dark:text-white">
                                        <i class="fa-solid fa-file-csv mr-1 text-emerald-600"></i> Berkas Nilai CSV
                                    </h4>
                                    <p class="mt-1 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                                        Kolom wajib: <b>nomor_induk</b> (atau <b>santri_id</b>) dan <b>nilai</b>.
                                        Kolom konteks (jenjang, kelas, mata_pelajaran_id, tahun_ajaran, semester, kategori, catatan)
                                        boleh dikosongkan dan otomatis mengikuti filter aktif, atau diisi per baris untuk menimpa konteks.
                                    </p>
                                </div>
                                <a href="{{ route('admin.akademik.nilai.template') }}"
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-emerald-200 bg-white px-3 py-2 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300">
                                    <i class="fa-solid fa-download"></i> Template
                                </a>
                            </div>

                            <form method="POST" action="{{ route('admin.akademik.nilai.import') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                                @csrf
                                @foreach ($hiddenKonteks as $namaKonteks => $isiKonteks)
                                    <input type="hidden" name="{{ $namaKonteks }}" value="{{ $isiKonteks }}">
                                @endforeach

                                <div>
                                    <label for="file_csv" class="{{ $labelCls }}">Pilih berkas CSV/TXT (maks. 5 MB)</label>
                                    <input id="file_csv" type="file" name="file_csv" accept=".csv,.txt,text/csv,text/plain" required
                                        class="{{ $inputCls }} file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-700 file:px-3 file:py-1.5 file:text-[10px] file:font-bold file:text-white hover:file:bg-emerald-800">
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="submit"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800">
                                        <i class="fa-solid fa-upload"></i> Unggah Nilai
                                    </button>
                                    <span class="text-[10px] text-slate-400">
                                        Baris tidak valid dilewati dan dilaporkan setelah unggah.
                                    </span>
                                </div>
                            </form>
                        </div>

                        {{-- TERBITKAN --}}
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-800/40">
                            <h4 class="text-xs font-black text-slate-900 dark:text-white">
                                <i class="fa-solid fa-paper-plane mr-1 text-emerald-600"></i> Terbitkan ke Portal Wali
                            </h4>
                            <p class="mt-1 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                                <b>{{ $totalDraft }}</b> nilai draft siap diterbitkan pada konteks ini.
                                Setelah terbit, wali santri dapat melihat rincian nilai dan mengunduhnya
                                (CSV/ cetak) dari portal wali santri, serta rekap rapor ikut diperbarui.
                            </p>

                            @if ($bisaTerbit && $totalDraft > 0)
                                <form method="POST" action="{{ route('admin.akademik.nilai.terbitkan') }}" class="mt-4">
                                    @csrf
                                    @foreach ($hiddenKonteks as $namaKonteks => $isiKonteks)
                                        <input type="hidden" name="{{ $namaKonteks }}" value="{{ $isiKonteks }}">
                                    @endforeach
                                    <button type="submit"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800">
                                        <i class="fa-solid fa-paper-plane"></i> Terbitkan {{ $totalDraft }} Nilai
                                    </button>
                                </form>
                            @elseif (! $bisaTerbit)
                                <p class="mt-3 rounded-xl bg-white px-3 py-2 text-[10px] font-bold text-slate-500 dark:bg-slate-900/60 dark:text-slate-400">
                                    Akun Anda tidak memiliki izin menerbitkan nilai.
                                </p>
                            @else
                                <p class="mt-3 rounded-xl bg-white px-3 py-2 text-[10px] font-bold text-slate-500 dark:bg-slate-900/60 dark:text-slate-400">
                                    Tidak ada draft untuk diterbitkan pada konteks ini.
                                </p>
                            @endif
                        </div>
                    </div>
                @endif
            @endif
        </section>

        {{-- UNGGAH RAPOR PDF --}}
        <section id="unggah-rapor"
            class="scroll-mt-24 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                <div class="flex items-start gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                        <i class="fa-solid fa-file-pdf"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">Unggah Rapor Nilai (PDF)</h3>
                        <p class="mt-1 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                            Unggah rapor/transkrip PDF per santri atau massal. Berkas yang diunggah langsung terbit
                            dan dapat dibuka serta diunduh wali santri di portal.
                        </p>
                    </div>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-black text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    {{ $filter['tahun'] }} &middot; Semester {{ Akademik::labelSemester($filter['semester']) }}
                </span>
            </div>

            @if (! $bisaUbah)
                <div class="p-5">
                    <p class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-[11px] font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
                        <i class="fa-solid fa-eye mr-1"></i> Mode hanya baca. Unggah rapor PDF hanya untuk akun dengan izin mengubah akademik.
                    </p>
                </div>
            @elseif (! $dokumenSiap)
                <div class="p-5">
                    <p class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                        Tabel dokumen nilai belum tersedia. Jalankan <b>php artisan migrate</b> terlebih dahulu.
                    </p>
                </div>
            @elseif ($santriPdf->isEmpty())
                <div class="p-5">
                    <p class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i> Belum ada santri pada jenjang/kelas yang dipilih untuk diunggah rapornya.
                    </p>
                </div>
            @else
                <div class="grid grid-cols-1 gap-4 p-5 xl:grid-cols-2">
                    {{-- PER SANTRI --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-800/40">
                        <h4 class="text-xs font-black text-slate-900 dark:text-white">
                            <i class="fa-solid fa-user-graduate mr-1 text-rose-600"></i> Rapor PDF per Santri
                        </h4>
                        <p class="mt-1 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                            Satu santri satu rapor per periode. Unggah ulang akan mengganti rapor lama.
                        </p>

                        <form method="POST" action="{{ route('admin.dashboard.jenjang.nilai.pdf') }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                            @csrf
                            <input type="hidden" name="tahun_ajaran" value="{{ $filter['tahun'] }}">
                            <input type="hidden" name="semester" value="{{ $filter['semester'] }}">

                            <div>
                                <label for="pdf_santri_id" class="{{ $labelCls }}">Santri</label>
                                <select id="pdf_santri_id" name="santri_id" required class="{{ $inputCls }}">
                                    <option value="" disabled selected>Pilih santri</option>
                                    @foreach ($santriPdf as $s)
                                        <option value="{{ $s->id }}" @selected((string) old('santri_id') === (string) $s->id)>
                                            {{ $s->nama_lengkap }} &mdash; Kelas {{ $s->kelas ?: '-' }} ({{ $s->nomor_induk ?: 'tanpa NIS' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="pdf_judul" class="{{ $labelCls }}">Judul rapor (opsional)</label>
                                <input id="pdf_judul" type="text" name="judul" maxlength="150" value="{{ old('judul') }}"
                                    class="{{ $inputCls }}" placeholder="Contoh: Rapor Semester Ganjil 2026/2027">
                            </div>

                            <div>
                                <label for="pdf_file" class="{{ $labelCls }}">Berkas PDF (maks. 10 MB)</label>
                                <input id="pdf_file" type="file" name="file_pdf" accept=".pdf,application/pdf" required
                                    class="{{ $inputCls }} file:mr-3 file:rounded-lg file:border-0 file:bg-rose-600 file:px-3 file:py-1.5 file:text-[10px] file:font-bold file:text-white hover:file:bg-rose-700">
                            </div>

                            <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-black text-white transition hover:bg-rose-700">
                                <i class="fa-solid fa-upload"></i> Unggah Rapor PDF
                            </button>
                        </form>
                    </div>

                    {{-- MASSAL --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-800/40">
                        <h4 class="text-xs font-black text-slate-900 dark:text-white">
                            <i class="fa-solid fa-file-zipper mr-1 text-rose-600"></i> Rapor PDF Massal
                        </h4>
                        <p class="mt-1 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                            Pilih beberapa PDF sekaligus. Nama berkas harus memuat <b>NIS</b> atau <b>nama lengkap santri</b>
                            agar cocok otomatis (contoh: <span class="font-mono">rapor-12345-ahmad.pdf</span>).
                            Maksimal 50 berkas, tiap berkas maks. 10 MB.
                        </p>

                        <form method="POST" action="{{ route('admin.dashboard.jenjang.nilai.pdf.massal') }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                            @csrf
                            <input type="hidden" name="jenjang" value="{{ $filter['jenjang'] }}">
                            <input type="hidden" name="tahun_ajaran" value="{{ $filter['tahun'] }}">
                            <input type="hidden" name="semester" value="{{ $filter['semester'] }}">

                            <div>
                                <label for="pdf_files" class="{{ $labelCls }}">Berkas PDF (bisa pilih banyak)</label>
                                <input id="pdf_files" type="file" name="files[]" accept=".pdf,application/pdf" multiple required
                                    class="{{ $inputCls }} file:mr-3 file:rounded-lg file:border-0 file:bg-rose-600 file:px-3 file:py-1.5 file:text-[10px] file:font-bold file:text-white hover:file:bg-rose-700">
                            </div>

                            <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-black text-white transition hover:bg-rose-700">
                                <i class="fa-solid fa-upload"></i> Unggah Massal
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            {{-- DAFTAR RAPOR PDF TERUNGGAH --}}
            @if ($dokumenSiap && $dokumenPdf->isNotEmpty())
                <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-black text-slate-900 dark:text-white">Rapor PDF Terunggah</h4>
                            <p class="mt-0.5 text-[10px] text-slate-400">
                                Periode {{ $filter['tahun'] }} &middot; Semester {{ Akademik::labelSemester($filter['semester']) }}.
                                Berkas berstatus terbit dan bisa diunduh wali santri.
                            </p>
                        </div>
                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700">
                            {{ $dokumenPdf->count() }} berkas
                        </span>
                    </div>

                    <div class="space-y-2">
                        @foreach ($dokumenPdf as $dok)
                            <div class="flex flex-col gap-3 rounded-2xl border border-slate-100 bg-slate-50/60 p-3.5 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-800/40">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-black text-slate-800 dark:text-slate-100">
                                        {{ $dok->santri?->nama_lengkap ?? 'Santri #'.$dok->santri_id }}
                                        <span class="font-bold text-slate-400">&mdash; {{ $dok->judul }}</span>
                                    </p>
                                    <p class="mt-0.5 truncate text-[10px] text-slate-500">
                                        <i class="fa-solid fa-file-pdf mr-1 text-rose-500"></i>{{ $dok->file_name }}
                                        &middot; {{ $dok->ukuranManusia() }}
                                        &middot; Kelas {{ $dok->kelas ?: '-' }}
                                        @if ($dok->created_at)
                                            &middot; {{ $dok->created_at->translatedFormat('d M Y H:i') }}
                                        @endif
                                    </p>
                                </div>
                                <div class="flex shrink-0 flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.dashboard.jenjang.nilai.pdf.unduh', $dok) }}"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                        <i class="fa-solid fa-download"></i> Unduh PDF
                                    </a>
                                    @if ($bisaUbah)
                                        <form method="POST" action="{{ route('admin.dashboard.jenjang.nilai.pdf.hapus', $dok) }}"
                                            onsubmit="return confirm('Hapus rapor PDF {{ $dok->santri?->nama_lengkap ?? '' }}? Berkas ini tidak akan bisa diunduh wali lagi.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-white px-3 py-2 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-500/30 dark:bg-slate-900">
                                                <i class="fa-solid fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        {{-- RINGKASAN --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @php
                $kartu = [
                    ['label' => 'Santri', 'nilai' => $ringkasan['total'], 'sub' => null, 'warna' => 'text-slate-900 dark:text-white'],
                    ['label' => 'Sudah Dinilai', 'nilai' => $ringkasan['terisi'], 'sub' => null, 'warna' => 'text-emerald-700 dark:text-emerald-400'],
                    ['label' => 'Rata-rata', 'nilai' => Akademik::formatNilai($ringkasan['rata']), 'sub' => null, 'warna' => 'text-emerald-700 dark:text-emerald-400'],
                    ['label' => 'Draft', 'nilai' => $ringkasan['draft'], 'sub' => $ringkasan['terbit'].' terbit', 'warna' => 'text-amber-700 dark:text-amber-400'],
                ];
            @endphp
            @foreach ($kartu as $k)
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $k['label'] }}</p>
                    <p class="mt-1.5 text-xl font-black {{ $k['warna'] }}">{{ $k['nilai'] }}</p>
                    @if ($k['sub'])
                        <p class="mt-0.5 text-[10px] font-bold text-slate-400">{{ $k['sub'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- DAFTAR SANTRI --}}
        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                <div>
                    <h3 class="text-sm font-black text-slate-900 dark:text-white">Daftar Santri</h3>
                    <p class="mt-0.5 text-[10px] text-slate-400">
                        Konteks: {{ $filter['mapel']?->nama ?? 'Semua mata pelajaran' }} &middot; {{ Akademik::labelKategori($filter['kategori']) }} &middot; {{ $filter['tahun'] }} &middot; Semester {{ Akademik::labelSemester($filter['semester']) }}
                    </p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-black text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    {{ $santris->total() }} santri
                </span>
            </div>

            {{-- KARTU MOBILE --}}
            <div class="divide-y divide-slate-100 dark:divide-slate-800 lg:hidden">
                @forelse ($santris as $santri)
                    @php
                        $baris = $nilai->get($santri->id, collect());
                        $satu = $filter['mapel'] && $filter['kategori'] ? $baris->first() : null;
                        $rataSantri = $baris->avg('nilai');
                        $jumlahMapel = $baris->pluck('mata_pelajaran_id')->unique()->count();
                    @endphp
                    <div class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-xs font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                    {{ strtoupper(substr($santri->nama_lengkap, 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-black text-slate-800 dark:text-slate-100">{{ $santri->nama_lengkap }}</p>
                                    <p class="font-mono text-[10px] text-slate-400">{{ $santri->nomor_induk ?: 'Tanpa NIS' }}</p>
                                    <p class="mt-0.5 text-[10px] text-slate-400">{{ $santri->jenjang_pendidikan ?: '—' }} &middot; Kelas {{ $santri->kelas ?: '—' }}</p>
                                </div>
                            </div>
                            @if ($satu)
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-black {{ $satu->status === 'published' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                    <i class="fa-solid {{ $satu->status === 'published' ? 'fa-circle-check' : 'fa-clock' }}"></i>
                                    {{ Akademik::labelStatus($satu->status) }}
                                </span>
                            @elseif ($baris->isEmpty())
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-500">
                                    <i class="fa-solid fa-minus"></i> Kosong
                                </span>
                            @else
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700">
                                    <i class="fa-solid fa-circle-check"></i> {{ $baris->where('status', 'published')->count() }} terbit
                                </span>
                            @endif
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                                <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Nilai</p>
                                <p class="mt-0.5 text-sm font-black text-slate-800 dark:text-slate-100">
                                    @if ($satu)
                                        {{ Akademik::formatNilai($satu->nilai) }}
                                    @else
                                        {{ $baris->isEmpty() ? '—' : Akademik::formatNilai($rataSantri) }}
                                        @if (! $baris->isEmpty())
                                            <span class="ml-1 text-[9px] font-bold text-slate-400">rata-rata</span>
                                        @endif
                                    @endif
                                </p>
                            </div>
                            <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                                <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Konteks</p>
                                <p class="mt-0.5 truncate text-[10px] font-bold text-slate-700 dark:text-slate-200">{{ $filter['mapel']?->nama ?? 'Semua mapel' }}</p>
                                <p class="text-[9px] text-slate-400">
                                    {{ Akademik::labelKategori($filter['kategori']) }} &middot;
                                    @if (! $filter['mapel'])
                                        {{ $jumlahMapel }} mapel terisi &middot;
                                    @endif
                                    {{ $filter['tahun'] }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.akademik.transkrip.show', ['santri' => $santri, 'tahun_ajaran' => $filter['tahun'], 'semester' => $filter['semester']]) }}"
                                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300"
                                title="Lihat transkrip">
                                <i class="fa-solid fa-file-lines text-[11px]"></i>
                            </a>
                            <a href="{{ route('admin.akademik.nilai.detail', ['santri' => $santri, 'tahun_ajaran' => $filter['tahun'], 'semester' => $filter['semester']]) }}"
                                class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                <i class="fa-solid fa-up-right-from-square"></i> Detail
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-14 text-center">
                        <i class="fa-solid fa-users-slash text-3xl text-slate-300"></i>
                        <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-200">Belum ada santri pada filter ini</p>
                        <p class="mt-1 text-[11px] text-slate-400">Coba ubah jenjang atau kelas pada filter.</p>
                    </div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto lg:block">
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
                                    <p class="text-[10px] text-slate-400">{{ Akademik::labelKategori($filter['kategori']) }} &middot; {{ $filter['tahun'] }} &middot; {{ Akademik::labelSemester($filter['semester']) }}</p>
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
                                    <p class="mt-1 text-[11px] text-slate-400">Coba ubah jenjang atau kelas pada filter.</p>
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
