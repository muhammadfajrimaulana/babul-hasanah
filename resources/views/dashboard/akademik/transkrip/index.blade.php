@extends('layouts.admin')

@section('title', 'Transkrip Nilai - Akademik')

@use('App\Support\Akademik')
@use('Illuminate\Support\Facades\Storage')

@section('content')
    @php
        $user = auth()->user();
        $bisaUbah = $user->bisa('akademik.ubah');
        $slugAdmin = $user->jenjangSlug();
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
    @endphp

    <div class="space-y-6">
        {{-- HERO --}}
        <div class="relative w-full overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 px-6 py-6 text-white shadow-lg sm:px-8 sm:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>
            <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-file-lines"></i>
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-graduation-cap"></i> Akademik
                        </span>
                        <h2 class="mt-2 text-xl font-black tracking-tight sm:text-2xl">Transkrip Nilai</h2>
                        <p class="mt-1 max-w-2xl text-[11px] leading-relaxed text-emerald-100/80">
                            Unggah PDF transkrip <span class="font-bold text-white">per kelas</span>
                            untuk setiap jenjang, lalu kirim ke portal wali santri. Rekap nilai per santri ada di halaman detail nilai santri.
                        </p>
                    </div>
                </div>
                <span class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl bg-white/10 px-3.5 py-2 text-[11px] font-bold text-white ring-1 ring-white/20 lg:self-center">
                    <i class="fa-solid fa-building-columns"></i> {{ $user->namaJenjang() }}
                </span>
            </div>
        </div>

        @include('dashboard.akademik._peringatan-jenjang')

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mt-0.5 text-sm text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-triangle-exclamation mt-0.5 text-sm text-rose-600 dark:text-rose-400"></i>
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

        {{-- FILTER PERIODE --}}
        <form method="GET" action="{{ route('admin.akademik.transkrip.index') }}"
            class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 {{ $slugAdmin ? 'xl:grid-cols-3' : 'xl:grid-cols-4' }}">
                @if ($slugAdmin)
                    <input type="hidden" name="jenjang" value="{{ $slugAdmin }}">
                @else
                    <div class="space-y-1.5">
                        <label for="filter-jenjang" class="{{ $labelCls }}">Kategori jenjang</label>
                        <select id="filter-jenjang" name="jenjang" class="{{ $inputCls }}">
                            <option value="">Semua jenjang</option>
                            @foreach ($daftarJenjang as $j)
                                <option value="{{ $j['slug'] }}" @selected($filter['jenjang'] === $j['slug'])>{{ $j['kode'] }} — {{ $j['nama'] }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="space-y-1.5">
                    <label for="filter-tahun" class="{{ $labelCls }}">Tahun Ajaran</label>
                    <select id="filter-tahun" name="tahun_ajaran" class="{{ $inputCls }}">
                        @foreach ($tahunPilihan as $tahun)
                            <option value="{{ $tahun }}" @selected($filter['tahun'] === $tahun)>{{ $tahun }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label for="filter-semester" class="{{ $labelCls }}">Semester</label>
                    <select id="filter-semester" name="semester" class="{{ $inputCls }}">
                        @foreach (Akademik::SEMESTER as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['semester'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.akademik.transkrip.index') }}"
                        class="flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-center text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        Reset
                    </a>
                    <button type="submit"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-800">
                        <i class="fa-solid fa-filter"></i> Terapkan
                    </button>
                </div>
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-400">
                <p>Filter periode berlaku untuk data kelas dan panel unggah PDF transkrip kelas.</p>
                <p class="inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-calendar-days text-emerald-500"></i>
                    Periode panel unggah: <b class="text-slate-600 dark:text-slate-300">{{ $filter['tahun'] }} · Semester {{ Akademik::labelSemester($filter['semester']) }}</b>
                </p>
            </div>
        </form>

        @php
            $tabAwal = 0;
            foreach ($kelasPerJenjang as $i => $j) {
                if ($filter['jenjang'] === $j['slug']) {
                    $tabAwal = $i;
                    break;
                }
            }
        @endphp

        {{-- UNGGAH TRANSKRIP PDF PER KELAS — DIKATEGORIKAN PER JENJANG --}}
        <section id="transkrip-kelas" class="scroll-mt-24 space-y-4"
            x-data="{
                tab: {{ (int) $tabAwal }},
                uploadOpen: false,
                kelasOpen: false,
                kelasMode: 'tambah',
                form: { jenjang: '', jenjangKode: '', kelas: '', judul: '' },
                kelasForm: { id: null, jenjang: '', jenjangKode: '', nama: '', namaLama: '', tingkat: '', tahun: '{{ $filter['tahun'] }}' },
                bukaUnggah(jenjang, jenjangKode, kelas, judul) {
                    this.kelasOpen = false;
                    this.form = { jenjang, jenjangKode, kelas, judul };
                    this.uploadOpen = true;
                },
                tutupUnggah() { this.uploadOpen = false; },
                bukaTambahKelas(jenjang, jenjangKode) {
                    this.uploadOpen = false;
                    this.kelasMode = 'tambah';
                    this.kelasForm = { id: null, jenjang, jenjangKode, nama: '', namaLama: '', tingkat: '', tahun: '{{ $filter['tahun'] }}' };
                    this.kelasOpen = true;
                },
                bukaEditKelas(id, jenjang, jenjangKode, nama, tingkat) {
                    this.uploadOpen = false;
                    this.kelasMode = 'edit';
                    this.kelasForm = { id: id ?? null, jenjang, jenjangKode, nama, namaLama: nama, tingkat: tingkat ?? '', tahun: '{{ $filter['tahun'] }}' };
                    this.kelasOpen = true;
                },
                tutupKelas() { this.kelasOpen = false; }
            }">
            <div
                class="flex flex-col gap-4 rounded-3xl border border-emerald-200/80 bg-gradient-to-r from-emerald-50 via-white to-emerald-50/60 p-5 shadow-sm dark:border-emerald-500/20 dark:from-emerald-500/10 dark:via-slate-900 dark:to-emerald-500/10 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <span
                        class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-100 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-300">
                        <i class="fa-solid fa-cloud-arrow-up text-lg"></i>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">Unggah Transkrip PDF per Kelas</h3>
                        <p class="mt-1 max-w-3xl text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                            Pilih kategori jenjang, lalu kelola kelas (tambah, edit, hapus) dan PDF per kelas di dalamnya.
                            Setelah diunggah, PDF berstatus <span class="font-bold text-amber-600 dark:text-amber-400">Draft</span> dan belum terlihat wali;
                            tekan <span class="font-bold text-emerald-700 dark:text-emerald-400">Kirim ke Wali Santri</span> agar tampil serta bisa diunduh di portal wali.
                        </p>
                    </div>
                </div>
                <span
                    class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border border-emerald-200 bg-white/80 px-3 py-2 text-[10px] font-black text-emerald-700 dark:border-emerald-500/30 dark:bg-slate-900/60 dark:text-emerald-300 sm:self-center">
                    <i class="fa-solid fa-file-pdf"></i>
                    {{ $filter['tahun'] }} · {{ Akademik::labelSemester($filter['semester']) }}
                </span>
            </div>

            @if (! $bisaUbah)
                <div
                    class="flex items-start gap-2.5 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-[11px] font-bold text-slate-500 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                    <i class="fa-solid fa-eye mt-0.5"></i>
                    <span>Mode monitoring — hanya admin dengan izin ubah akademik yang dapat menambah/mengubah/menghapus kelas serta mengunggah atau mengirim PDF transkrip kelas.</span>
                </div>
            @endif

            @if (empty($kelasPerJenjang))
                <div
                    class="rounded-3xl border border-dashed border-slate-300 bg-slate-50/60 px-5 py-10 text-center dark:border-slate-700 dark:bg-slate-900/40">
                    <i class="fa-solid fa-school text-2xl text-slate-300 dark:text-slate-600"></i>
                    <p class="mt-2 text-xs font-bold text-slate-500 dark:text-slate-400">
                        Belum ada jenjang yang dapat Anda kelola.
                    </p>
                </div>
            @else
                {{-- KATEGORI JENJANG --}}
                <div class="rounded-3xl border border-slate-200 bg-white p-2 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:flex-wrap sm:overflow-visible sm:pb-0" role="tablist"
                        aria-label="Kategori jenjang transkrip">
                        @foreach ($kelasPerJenjang as $idx => $jenjang)
                            @php
                                $jumlahTerkirim = collect($jenjang['kelas'])
                                    ->filter(fn ($k) => ($k['dokumen']['status'] ?? null) === 'published')
                                    ->count();
                            @endphp
                            <button type="button" role="tab" @click="tab = {{ $idx }}"
                                :aria-selected="tab === {{ $idx }} ? 'true' : 'false'"
                                :class="tab === {{ $idx }}
                                    ? 'border-emerald-600 bg-emerald-600 text-white shadow-sm'
                                    : 'border-transparent bg-slate-50 text-slate-600 hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700 dark:bg-slate-800/60 dark:text-slate-300 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300'"
                                class="inline-flex shrink-0 items-center gap-2 rounded-2xl border px-3.5 py-2.5 text-[11px] font-black transition">
                                <i class="fa-solid {{ $jenjang['ikon'] }} text-[11px]"></i>
                                <span>{{ $jenjang['kode'] }}</span>
                                <span class="rounded-full px-1.5 py-0.5 text-[9px] font-black"
                                    :class="tab === {{ $idx }} ? 'bg-white/20 text-white' : 'bg-white text-slate-500 dark:bg-slate-900 dark:text-slate-400'">
                                    {{ count($jenjang['kelas']) }}
                                </span>
                                @if ($jumlahTerkirim > 0)
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-1.5 py-0.5 text-[9px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                        <i class="fa-solid fa-circle-check text-[7px]"></i> {{ $jumlahTerkirim }}
                                    </span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- DAFTAR KELAS PER KATEGORI JENJANG --}}
                @foreach ($kelasPerJenjang as $idx => $jenjang)
                    @php
                        $jumlahTerkirim = collect($jenjang['kelas'])
                            ->filter(fn ($k) => ($k['dokumen']['status'] ?? null) === 'published')
                            ->count();
                    @endphp
                    <div x-show="tab === {{ $idx }}" @if ($idx !== $tabAwal) style="display: none" @endif
                        class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div
                            class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div class="flex items-center gap-3">
                                <span
                                    class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20">
                                    <i class="fa-solid {{ $jenjang['ikon'] }}"></i>
                                </span>
                                <div class="min-w-0">
                                    <h4 class="text-sm font-black text-slate-900 dark:text-white">
                                        {{ $jenjang['kode'] }}
                                        <span class="font-semibold text-slate-400">· {{ $jenjang['nama'] }}</span>
                                    </h4>
                                    <p class="mt-0.5 text-[10px] text-slate-400">
                                        {{ count($jenjang['kelas']) }} kelas · {{ $jumlahTerkirim }} PDF terkirim ke wali
                                    </p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-black text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    Kategori {{ $jenjang['kode'] }}
                                </span>
                                @if ($bisaUbah)
                                    <button type="button"
                                        @click="bukaTambahKelas(@js($jenjang['slug']), @js($jenjang['kode']))"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[10px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                                        <i class="fa-solid fa-plus"></i> Tambah Kelas
                                    </button>
                                @endif
                            </div>
                        </div>

                        @if (empty($jenjang['kelas']))
                            <div class="px-5 py-8 text-center text-xs italic text-slate-400 dark:text-slate-500">
                                Belum ada kelas pada jenjang ini.
                                @if ($bisaUbah)
                                    Klik <b>Tambah Kelas</b> untuk menambahkan.
                                @endif
                            </div>
                        @else
                            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($jenjang['kelas'] as $kelas)
                                    @php
                                        $dok = $kelas['dokumen'];
                                        $statusDok = $dok['status'] ?? null;
                                        $urlPdf = $dok ? Storage::disk('public')->url($dok['file_path']) : null;
                                        $judulUnggah = $dok['judul'] ?? 'Transkrip Nilai '.$kelas['nama'];
                                    @endphp
                                    <div
                                        class="flex flex-col gap-3 px-4 py-3.5 transition hover:bg-slate-50/70 dark:hover:bg-slate-800/30 lg:flex-row lg:items-center lg:justify-between">
                                        {{-- NAMA KELAS --}}
                                        <div class="flex items-center gap-3 lg:w-48 lg:shrink-0">
                                            <span
                                                class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                                <i class="fa-solid fa-users text-xs"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate text-xs font-black text-slate-800 dark:text-slate-100">
                                                    Kelas {{ $kelas['nama'] }}
                                                </p>
                                                <p class="mt-0.5 text-[10px] text-slate-400">
                                                    {{ $kelas['jumlah'] }} santri
                                                </p>
                                            </div>
                                        </div>

                                        {{-- STATUS & BERKAS PDF --}}
                                        <div class="min-w-0 flex-1">
                                            @if (! $dok)
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[9px] font-black text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                                    <i class="fa-solid fa-minus text-[8px]"></i> Belum ada PDF
                                                </span>
                                                <p class="mt-1 text-[10px] text-slate-400">
                                                    Unggah PDF transkrip kelas ini untuk mulai.
                                                </p>
                                            @else
                                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                                    @if ($statusDok === 'published')
                                                        <span
                                                            class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[9px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                                            <i class="fa-solid fa-circle-check text-[8px]"></i> Terkirim ke wali
                                                        </span>
                                                        @if ($dok['dikirim_pada'])
                                                            <span class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400">
                                                                Dikirim {{ $dok['dikirim_pada']->translatedFormat('d M Y H:i') }}
                                                            </span>
                                                        @endif
                                                    @else
                                                        <span
                                                            class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-[9px] font-black text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                                            <i class="fa-solid fa-clock text-[8px]"></i> Draft — belum dikirim
                                                        </span>
                                                    @endif
                                                </div>
                                                <p class="mt-1 truncate text-[11px] font-bold text-slate-700 dark:text-slate-200"
                                                    title="{{ $dok['judul'] }}">{{ $dok['judul'] }}</p>
                                                <p class="mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[9px] text-slate-400">
                                                    <span class="max-w-[220px] truncate" title="{{ $dok['file_name'] }}">{{ $dok['file_name'] }}</span>
                                                    <span>·</span>
                                                    <span>{{ $dok['ukuran'] }}</span>
                                                    <span>·</span>
                                                    <span>{{ $dok['pengunggah'] ? 'oleh '.$dok['pengunggah'] : 'Admin' }}</span>
                                                    @if ($dok['diunggah_pada'])
                                                        <span>·</span>
                                                        <span>{{ $dok['diunggah_pada']->translatedFormat('d M Y') }}</span>
                                                    @endif
                                                </p>
                                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                                    <a href="{{ $urlPdf }}" target="_blank" rel="noopener"
                                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2 py-1 text-[9px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                                        <i class="fa-solid fa-up-right-from-square text-[8px]"></i> Buka
                                                    </a>
                                                    <a href="{{ $urlPdf }}" download
                                                        class="inline-flex items-center gap-1 rounded-lg bg-emerald-700 px-2 py-1 text-[9px] font-black text-white transition hover:bg-emerald-800">
                                                        <i class="fa-solid fa-download text-[8px]"></i> Unduh PDF
                                                    </a>
                                                </div>
                                            @endif
                                        </div>

                                        {{-- AKSI --}}
                                        @if ($bisaUbah)
                                            <div class="flex shrink-0 flex-wrap items-center gap-1.5 lg:justify-end">
                                                <button type="button"
                                                    @click="bukaEditKelas(@js($kelas['id']), @js($jenjang['slug']), @js($jenjang['kode']), @js($kelas['nama']), @js($kelas['tingkat']))"
                                                    title="Edit kelas {{ $kelas['nama'] }}"
                                                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[10px] font-black text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:text-emerald-300">
                                                    <i class="fa-solid fa-pen"></i> Edit Kelas
                                                </button>
                                                <form method="POST"
                                                    action="{{ route('admin.akademik.transkrip.kelas.destroy') }}"
                                                    onsubmit="return confirm(@js('Hapus kelas '.$kelas['nama'].'? Kelas yang masih memiliki santri akan ditolak.'));">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="kelas_id" value="{{ $kelas['id'] }}">
                                                    <input type="hidden" name="jenjang" value="{{ $jenjang['slug'] }}">
                                                    <input type="hidden" name="nama" value="{{ $kelas['nama'] }}">
                                                    <input type="hidden" name="tahun_ajaran" value="{{ $filter['tahun'] }}">
                                                    <button type="submit" title="Hapus kelas {{ $kelas['nama'] }}"
                                                        aria-label="Hapus kelas {{ $kelas['nama'] }}"
                                                        class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-rose-50 text-[10px] text-rose-600 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>

                                                @if ($dok && $statusDok !== 'published')
                                                    <form method="POST"
                                                        action="{{ route('admin.akademik.transkrip.kelas.kirim') }}"
                                                        onsubmit="return confirm('Kirim PDF transkrip kelas ini ke wali santri? Setelah dikirim, wali dapat membuka dan mengunduhnya.');">
                                                        @csrf
                                                        <input type="hidden" name="jenjang" value="{{ $jenjang['slug'] }}">
                                                        <input type="hidden" name="kelas" value="{{ $kelas['nama'] }}">
                                                        <input type="hidden" name="tahun_ajaran" value="{{ $filter['tahun'] }}">
                                                        <input type="hidden" name="semester" value="{{ $filter['semester'] }}">
                                                        <button type="submit"
                                                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2 text-[10px] font-black text-white shadow-sm transition hover:bg-emerald-700">
                                                            <i class="fa-solid fa-paper-plane"></i> Kirim ke Wali
                                                        </button>
                                                    </form>
                                                @endif

                                                <button type="button"
                                                    @click="bukaUnggah(@js($jenjang['slug']), @js($jenjang['kode']), @js($kelas['nama']), @js($judulUnggah))"
                                                    class="inline-flex items-center gap-1.5 rounded-xl border {{ $dok ? 'border-slate-200 bg-white text-slate-600 hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' : 'border-emerald-600 bg-emerald-600 text-white hover:bg-emerald-700' }} px-3 py-2 text-[10px] font-black transition">
                                                    <i class="fa-solid fa-{{ $dok ? 'arrows-rotate' : 'cloud-arrow-up' }}"></i>
                                                    {{ $dok ? 'Ganti PDF' : 'Unggah PDF' }}
                                                </button>

                                                @if ($dok)
                                                    <form method="POST"
                                                        action="{{ route('admin.akademik.transkrip.kelas.hapus') }}"
                                                        onsubmit="return confirm('Hapus PDF transkrip kelas ini? Wali tidak dapat mengunduhnya lagi.');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="jenjang" value="{{ $jenjang['slug'] }}">
                                                        <input type="hidden" name="kelas" value="{{ $kelas['nama'] }}">
                                                        <input type="hidden" name="tahun_ajaran" value="{{ $filter['tahun'] }}">
                                                        <input type="hidden" name="semester" value="{{ $filter['semester'] }}">
                                                        <button type="submit" title="Hapus PDF kelas"
                                                            aria-label="Hapus PDF kelas {{ $kelas['nama'] }}"
                                                            class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-rose-50 text-[10px] text-rose-600 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif

            {{-- MODAL UNGGAH PDF --}}
            @if ($bisaUbah)
                <div x-show="uploadOpen" x-cloak x-transition.opacity
                    class="fixed inset-0 z-[80] flex items-end justify-center p-0 sm:items-center sm:p-4"
                    role="dialog" aria-modal="true" @keydown.escape.window="tutupUnggah()">
                    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="tutupUnggah()"></div>
                    <div
                        class="relative max-h-[92vh] w-full max-w-md overflow-y-auto rounded-t-3xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900 sm:rounded-3xl">
                        <div
                            class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div class="flex items-start gap-3">
                                <span
                                    class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                </span>
                                <div>
                                    <h4 class="text-sm font-black text-slate-900 dark:text-white">Unggah PDF Transkrip Kelas</h4>
                                    <p class="mt-0.5 text-[10px] text-slate-400">
                                        <span class="font-black text-emerald-700 dark:text-emerald-300"
                                            x-text="form.jenjangKode + ' · Kelas ' + form.kelas"></span>
                                        · {{ $filter['tahun'] }} · Semester {{ Akademik::labelSemester($filter['semester']) }}
                                    </p>
                                </div>
                            </div>
                            <button type="button" @click="tutupUnggah()" aria-label="Tutup"
                                class="grid h-8 w-8 shrink-0 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                        <form method="POST" action="{{ route('admin.akademik.transkrip.kelas.unggah') }}"
                            enctype="multipart/form-data" class="space-y-3.5 p-5">
                            @csrf
                            <input type="hidden" name="jenjang" :value="form.jenjang">
                            <input type="hidden" name="kelas" :value="form.kelas">
                            <input type="hidden" name="tahun_ajaran" value="{{ $filter['tahun'] }}">
                            <input type="hidden" name="semester" value="{{ $filter['semester'] }}">
                            <div>
                                <label for="modal-judul" class="{{ $labelCls }}">Judul PDF (opsional)</label>
                                <input id="modal-judul" type="text" name="judul" maxlength="150" x-model="form.judul"
                                    class="{{ $inputCls }}" placeholder="Transkrip Nilai">
                            </div>
                            <div>
                                <label for="modal-file" class="{{ $labelCls }}">Berkas PDF</label>
                                <input id="modal-file" type="file" name="file" accept=".pdf,application/pdf" required
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-[10px] file:font-black file:text-emerald-700 hover:file:bg-emerald-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:file:bg-emerald-500/10 dark:file:text-emerald-300">
                                <p class="mt-1 text-[9px] leading-relaxed text-slate-400">
                                    PDF maks. {{ $batasUnggah }}. Setelah diunggah statusnya Draft; tekan Kirim ke Wali Santri agar wali dapat membukanya.
                                </p>
                            </div>
                            <div class="flex items-center justify-end gap-2 pt-1">
                                <button type="button" @click="tutupUnggah()"
                                    class="rounded-xl border border-slate-200 px-4 py-2.5 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                                    Batal
                                </button>
                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2.5 text-[11px] font-black text-white transition hover:bg-emerald-800">
                                    <i class="fa-solid fa-cloud-arrow-up"></i> Simpan sebagai Draft
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            {{-- MODAL TAMBAH / EDIT KELAS --}}
            @if ($bisaUbah)
                <div x-show="kelasOpen" x-cloak x-transition.opacity
                    class="fixed inset-0 z-[80] flex items-end justify-center p-0 sm:items-center sm:p-4"
                    role="dialog" aria-modal="true" @keydown.escape.window="tutupKelas()">
                    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="tutupKelas()"></div>
                    <div
                        class="relative max-h-[92vh] w-full max-w-md overflow-y-auto rounded-t-3xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900 sm:rounded-3xl">
                        <div
                            class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div class="flex items-start gap-3">
                                <span
                                    class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                    <i class="fa-solid fa-chalkboard-user"></i>
                                </span>
                                <div>
                                    <h4 class="text-sm font-black text-slate-900 dark:text-white"
                                        x-text="kelasMode === 'edit' ? 'Edit Kelas' : 'Tambah Kelas'"></h4>
                                    <p class="mt-0.5 text-[10px] text-slate-400">
                                        <span class="font-black text-emerald-700 dark:text-emerald-300"
                                            x-text="kelasForm.jenjangKode"></span>
                                        &middot; Tahun ajaran
                                        <span class="font-bold text-slate-500 dark:text-slate-300" x-text="kelasForm.tahun"></span>
                                    </p>
                                </div>
                            </div>
                            <button type="button" @click="tutupKelas()" aria-label="Tutup"
                                class="grid h-8 w-8 shrink-0 place-items-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                        <form method="POST"
                            :action="kelasMode === 'edit' ? '{{ route('admin.akademik.transkrip.kelas.update') }}' : '{{ route('admin.akademik.transkrip.kelas.store') }}'"
                            class="space-y-3.5 p-5">
                            @csrf
                            <input type="hidden" name="_method" :value="kelasMode === 'edit' ? 'PUT' : 'POST'">
                            <input type="hidden" name="kelas_id" :value="kelasForm.id">
                            <input type="hidden" name="jenjang" :value="kelasForm.jenjang">
                            <input type="hidden" name="nama_lama" :value="kelasForm.namaLama">
                            <input type="hidden" name="tahun_ajaran" :value="kelasForm.tahun">
                            <div>
                                <label for="modal-kelas-nama" class="{{ $labelCls }}">Nama Kelas</label>
                                <input id="modal-kelas-nama" type="text" name="nama" maxlength="50" required
                                    x-model="kelasForm.nama" class="{{ $inputCls }}" placeholder="Contoh: 1A">
                            </div>
                            <div>
                                <label for="modal-kelas-tingkat" class="{{ $labelCls }}">Tingkat (opsional)</label>
                                <input id="modal-kelas-tingkat" type="number" name="tingkat" min="1" max="12"
                                    x-model="kelasForm.tingkat" class="{{ $inputCls }}" placeholder="Contoh: 1">
                            </div>
                            <p class="rounded-xl border border-emerald-100 bg-emerald-50/60 px-3 py-2 text-[10px] leading-relaxed text-slate-500 dark:border-emerald-500/20 dark:bg-emerald-500/5 dark:text-slate-400">
                                <i class="fa-solid fa-circle-info mr-1 text-emerald-600 dark:text-emerald-400"></i>
                                Mengubah nama kelas ikut menyesuaikan data santri dan transkrip pada jenjang ini.
                                Kelas yang masih memiliki santri tidak dapat dihapus.
                            </p>
                            <div class="flex items-center justify-end gap-2 pt-1">
                                <button type="button" @click="tutupKelas()"
                                    class="rounded-xl border border-slate-200 px-4 py-2.5 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                                    Batal
                                </button>
                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2.5 text-[11px] font-black text-white transition hover:bg-emerald-800">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    <span x-text="kelasMode === 'edit' ? 'Simpan Perubahan' : 'Simpan Kelas'"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </section>

    </div>
@endsection
