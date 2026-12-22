@extends('layouts.admin')

@section('title', 'Naik / Tinggal Kelas - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $user = auth()->user();
        $bisaRollback = $bisaRollback ?? \App\Support\Akses::superAdmin($user);
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $cardCls = 'rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
        $jenjangTerpilih = collect($daftarJenjang)->firstWhere('slug', $jenjang);
        $labelJenjang = $jenjang ? ($jenjangTerpilih['kode'] ?? \App\Support\Jenjang::label($jenjang)) : 'Semua jenjang';
        $kelasTerpilih = $kelasFilter ?? '';
        $totalSantri = $santris->count();
        $config = [
            'santri' => $santriJs ?? [],
            'oldStatus' => old('status', []),
            'oldSantri' => old('santri_id', []),
            'tahunAjaran' => old('tahun_ajaran', $tahunAjaran),
            'semester' => old('semester', '1'),
        ];
        $filterConfig = [
            'kelasPerJenjang' => (object) ($kelasPerJenjang ?? []),
            'semuaKelas' => array_values($semuaKelas ?? []),
        ];
    @endphp

    <script>
        window.naikKelasPageConfig = @js($config);
        window.naikKelasFilterConfig = @js($filterConfig);

        function naikKelasPage(config) {
            const sumber = config || {};
            const daftarSantri = sumber.santri || [];
            const oldStatus = sumber.oldStatus || {};
            const oldSantri = Array.isArray(sumber.oldSantri)
                ? sumber.oldSantri.map(function (id) { return String(id); })
                : [];
            const pilihan = {};

            daftarSantri.forEach(function (s) {
                pilihan[s.id] = oldStatus[s.id] === 'tinggal' ? 'tinggal' : 'naik';
            });

            const semuaId = daftarSantri.map(function (s) { return String(s.id); });
            const dipilihAwal = oldSantri.length
                ? semuaId.filter(function (id) { return oldSantri.includes(id); })
                : semuaId;

            return {
                santri: daftarSantri,
                pilihan: pilihan,
                dipilih: dipilihAwal,
                tahunAjaran: sumber.tahunAjaran || '',
                semester: String(sumber.semester || '1'),
                modalTerbuka: false,

                get jumlahDipilih() {
                    return this.dipilih.length;
                },
                get semuaDipilih() {
                    return daftarSantri.length > 0 && this.dipilih.length === daftarSantri.length;
                },
                get adaDipilih() {
                    return this.dipilih.length > 0;
                },
                get jumlahNaik() {
                    return this.dipilih.filter((id) => this.pilihan[id] === 'naik').length;
                },
                get jumlahTinggal() {
                    return this.dipilih.filter((id) => this.pilihan[id] === 'tinggal').length;
                },

                toggleSemua(event) {
                    this.dipilih = event.target.checked ? daftarSantri.map(function (s) { return String(s.id); }) : [];
                },
                tandaiSemua(status) {
                    this.santri.forEach(function (s) {
                        if (this.dipilih.includes(String(s.id))) {
                            this.pilihan[s.id] = status;
                        }
                    }, this);
                },
                barisDipilih(id) {
                    return this.dipilih.includes(String(id));
                },
                bukaKonfirmasi() {
                    if (!this.adaDipilih) return;
                    this.modalTerbuka = true;
                },
                submitForm() {
                    this.modalTerbuka = false;
                    if (this.$refs.formProses) {
                        this.$refs.formProses.submit();
                    }
                }
            };
        }
    </script>

    <div class="space-y-5" x-data="naikKelasPage(window.naikKelasPageConfig)">

        {{-- HERO --}}
        <section class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6 lg:px-8 lg:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex items-start gap-4">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-arrow-up-right-dots"></i>
                    </span>
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-graduation-cap"></i> Akademik
                        </span>
                        <h1 class="mt-2 text-xl font-black leading-tight tracking-tight sm:text-2xl lg:text-3xl">Naik / Tinggal Kelas</h1>
                        <p class="mt-1.5 max-w-2xl text-[11px] leading-relaxed text-emerald-100/80 sm:text-xs">
                            Proses massal per kelas untuk menentukan kenaikan atau tinggal kelas. Nilai dan riwayat lama tetap tersimpan.
                        </p>
                    </div>
                </div>

                <div class="flex flex-col gap-3 xl:items-end">
                    <div class="flex flex-wrap items-stretch gap-2">
                        <span class="inline-flex max-w-full items-center gap-2 rounded-xl bg-white/10 px-3.5 py-2 text-[11px] font-bold text-white ring-1 ring-white/20">
                            <i class="fa-solid fa-layer-group text-emerald-200"></i>
                            <span>
                                <span class="block text-[9px] font-black uppercase tracking-wider text-emerald-200/70">Jenjang</span>
                                <span class="block break-words">{{ $labelJenjang }}</span>
                            </span>
                        </span>
                        <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3.5 py-2 text-[11px] font-bold text-white ring-1 ring-white/20">
                            <i class="fa-solid fa-calendar-days text-emerald-200"></i>
                            <span>
                                <span class="block text-[9px] font-black uppercase tracking-wider text-emerald-200/70">Tahun Ajaran</span>
                                {{ $tahunAjaran }}
                            </span>
                        </span>
                    </div>

                    <a href="{{ route('admin.santri.index') }}"
                        class="inline-flex items-center justify-center gap-2 self-start rounded-xl bg-white/10 px-4 py-2.5 text-xs font-bold text-white ring-1 ring-white/20 transition hover:bg-white/20 focus:outline-none focus:ring-4 focus:ring-white/20">
                        <i class="fa-solid fa-arrow-left"></i> Kembali ke Data Santri
                    </a>
                </div>
            </div>
        </section>

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div class="flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check text-sm text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-center gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-triangle-exclamation text-sm text-rose-600 dark:text-rose-400"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2 font-black">
                    <i class="fa-solid fa-circle-exclamation"></i> Periksa kembali isian yang ditandai.
                </p>
                <ul class="mt-2 list-disc space-y-1 pl-5 font-semibold">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- FILTER --}}
        <form method="GET" action="{{ route('admin.santri.naik-kelas') }}" class="{{ $cardCls }} p-4 sm:p-5">
            <div>
                <h2 class="text-sm font-black text-slate-900 dark:text-white">Pilih Kelas</h2>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    Pilih jenjang dan kelas untuk menampilkan santri aktif yang akan diproses.
                </p>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto] lg:items-end">
                @if ($bisaPilihJenjang)
                    <div>
                        <label for="filterJenjang" class="{{ $labelCls }}">Jenjang</label>
                        <select name="jenjang" id="filterJenjang" class="{{ $inputCls }}">
                            <option value="">Semua jenjang</option>
                            @foreach ($daftarJenjang as $j)
                                <option value="{{ $j['slug'] }}" @selected($jenjang === $j['slug'])>
                                    {{ $j['kode'] }} — {{ $j['nama'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div>
                        <label class="{{ $labelCls }}">Jenjang</label>
                        <div class="flex min-h-[42px] items-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                            {{ $labelJenjang }}
                        </div>
                    </div>
                @endif

                <div>
                    <label for="filterKelas" class="{{ $labelCls }}">Kelas</label>
                    <select name="kelas" id="filterKelas" class="{{ $inputCls }}">
                        <option value="">— Pilih kelas —</option>
                        @foreach ($daftarKelas as $k)
                            <option value="{{ $k }}" @selected($kelasTerpilih === (string) $k)>{{ $k }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit"
                    class="inline-flex min-h-[42px] items-center justify-center gap-2 rounded-xl bg-[#0F5C43] px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-500/20">
                    <i class="fa-solid fa-magnifying-glass"></i> Tampilkan Santri
                </button>
            </div>
        </form>

        @if ($santris->isEmpty())
            <div class="{{ $cardCls }} px-5 py-12 text-center">
                <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-slate-50 text-xl text-slate-300 ring-1 ring-slate-100 dark:bg-slate-800 dark:ring-slate-700">
                    <i class="fa-solid fa-arrow-up-right-dots"></i>
                </span>
                <h3 class="mt-4 text-sm font-black text-slate-800 dark:text-slate-100">
                    @if (count($daftarKelas) === 0)
                        Belum ada kelas aktif
                    @elseif ($kelasTerpilih === '')
                        Pilih kelas terlebih dahulu
                    @else
                        Tidak ada santri di kelas {{ $kelasTerpilih }}
                    @endif
                </h3>
                <p class="mx-auto mt-1.5 max-w-md text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                    @if (count($daftarKelas) === 0)
                        Belum ada santri aktif yang memiliki data kelas pada jenjang ini. Pastikan data kelas santri sudah diisi.
                    @elseif ($kelasTerpilih === '')
                        Gunakan filter di atas untuk memilih kelas. Setelah ditampilkan, Anda dapat memilih santri dan menentukan keputusan naik atau tinggal kelas.
                    @else
                        Semua santri pada kelas ini mungkin sudah tidak aktif atau sudah dipindahkan ke kelas lain.
                    @endif
                </p>
            </div>
        @else
            <form method="POST" action="{{ route('admin.santri.naik-kelas.proses') }}" class="{{ $cardCls }} overflow-hidden"
                x-ref="formProses" @submit.prevent="bukaKonfirmasi">
                @csrf
                <input type="hidden" name="jenjang" value="{{ $jenjang }}">
                <input type="hidden" name="kelas" value="{{ $kelasTerpilih }}">

                {{-- KONFIGURASI PROSES --}}
                <div class="border-b border-slate-100 p-5 dark:border-slate-800">
                    <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                        <div class="flex items-start gap-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-sm text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                <i class="fa-solid fa-users"></i>
                            </span>
                            <div>
                                <h2 class="text-sm font-black text-slate-900 dark:text-white">
                                    Proses Santri Kelas {{ $kelasTerpilih }}
                                </h2>
                                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                                    Tentukan periode, centang santri yang diproses, lalu pilih keputusan naik atau tinggal kelas.
                                </p>
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2 xl:w-[430px]">
                            <div>
                                <label for="tahunAjaran" class="{{ $labelCls }}">Tahun Ajaran Tujuan</label>
                                <input type="text" id="tahunAjaran" name="tahun_ajaran" list="daftarTahunAjaran"
                                    x-model="tahunAjaran" value="{{ old('tahun_ajaran', $tahunAjaran) }}" required pattern="\d{4}/\d{4}"
                                    placeholder="2026/2027" class="{{ $inputCls }}">
                                <datalist id="daftarTahunAjaran">
                                    @foreach ($tahunPilihan as $tp)
                                        <option value="{{ $tp }}"></option>
                                    @endforeach
                                </datalist>
                                @error('tahun_ajaran')
                                    <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="semester" class="{{ $labelCls }}">Semester</label>
                                <select id="semester" name="semester" x-model="semester" required class="{{ $inputCls }}">
                                    <option value="1" @selected(old('semester', '1') === '1')>Semester 1</option>
                                    <option value="2" @selected(old('semester') === '2')>Semester 2</option>
                                </select>
                                @error('semester')
                                    <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TOOLBAR SELEKSI --}}
                <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-4 dark:border-slate-800 dark:bg-slate-800/30">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <label class="inline-flex cursor-pointer select-none items-center gap-2.5 text-xs font-bold text-slate-700 dark:text-slate-200">
                            <input type="checkbox" :checked="semuaDipilih" @change="toggleSemua($event)"
                                class="h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-500 dark:border-slate-600">
                            <span>Pilih semua santri ({{ $totalSantri }})</span>
                        </label>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="tandaiSemua('naik')"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-white px-3 py-2 text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300 dark:hover:bg-emerald-500/10">
                                <i class="fa-solid fa-arrow-up text-[10px]"></i> Tandai Naik
                            </button>
                            <button type="button" @click="tandaiSemua('tinggal')"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-amber-200 bg-white px-3 py-2 text-[11px] font-bold text-amber-700 transition hover:bg-amber-50 dark:border-amber-500/30 dark:bg-slate-900 dark:text-amber-300 dark:hover:bg-amber-500/10">
                                <i class="fa-solid fa-pause text-[10px]"></i> Tandai Tinggal
                            </button>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-[10px] font-black text-slate-700 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-200 dark:ring-slate-700">
                            <i class="fa-solid fa-check-double text-emerald-600"></i> Dipilih: <span x-text="jumlahDipilih"></span> / {{ $totalSantri }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-black text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                            <i class="fa-solid fa-arrow-up text-[9px]"></i> Naik: <span x-text="jumlahNaik"></span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-black text-amber-700 ring-1 ring-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20">
                            <i class="fa-solid fa-pause text-[9px]"></i> Tinggal: <span x-text="jumlahTinggal"></span>
                        </span>
                    </div>
                </div>

                {{-- TABEL SANTRI --}}
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 bg-white text-[10px] uppercase tracking-wider text-slate-400 dark:border-slate-800 dark:bg-slate-900">
                                <th class="w-10 px-4 py-3.5 font-extrabold">
                                    <span class="sr-only">Pilih</span>
                                </th>
                                <th class="w-12 px-3 py-3.5 font-extrabold">#</th>
                                <th class="px-3 py-3.5 font-extrabold">Nama Santri</th>
                                <th class="px-3 py-3.5 font-extrabold">Jenjang</th>
                                <th class="px-3 py-3.5 font-extrabold">Kelas Saat Ini</th>
                                <th class="px-3 py-3.5 font-extrabold">Kelas Tujuan</th>
                                <th class="px-3 py-3.5 font-extrabold">Keputusan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($santris as $i => $s)
                                @php
                                    $info = $infoSantri[$s->id] ?? null;
                                    $tujuanNaik = $info['tujuan']['naik'] ?? null;
                                    $tujuanTinggal = $info['tujuan']['tinggal'] ?? null;
                                @endphp
                                <tr class="transition hover:bg-slate-50/70 dark:hover:bg-slate-800/30"
                                    :class="!barisDipilih('{{ $s->id }}') ? 'opacity-50' : ''">
                                    <td class="px-4 py-3.5 align-top">
                                        <input type="checkbox" name="santri_id[]" value="{{ $s->id }}" x-model="dipilih" checked
                                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-500 dark:border-slate-600"
                                            aria-label="Pilih {{ $s->nama_lengkap }}">
                                    </td>
                                    <td class="px-3 py-3.5 align-top text-slate-400">{{ $i + 1 }}</td>
                                    <td class="px-3 py-3.5 align-top">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $s->nama_lengkap }}</p>
                                        <p class="mt-0.5 font-mono text-[10px] text-slate-400">{{ $s->nomor_induk ?: '-' }}</p>
                                        @if ($s->kamar)
                                            <p class="mt-0.5 text-[10px] text-slate-400"><i class="fa-solid fa-bed mr-1"></i>Kamar {{ $s->kamar }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5 align-top">
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            {{ \App\Support\Jenjang::label($s->jenjang_pendidikan) ?: '-' }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3.5 align-top">
                                        <span class="inline-flex items-center rounded-lg bg-emerald-50 px-2.5 py-1 text-[11px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            {{ $s->kelas ?: '-' }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3.5 align-top">
                                        {{-- Tujuan bila naik --}}
                                        <div x-show="pilihan['{{ $s->id }}'] === 'naik'">
                                            @if ($tujuanNaik)
                                                <p class="text-[11px] font-black text-slate-800 dark:text-slate-100">
                                                    <i class="fa-solid fa-arrow-right-long mr-1 text-[10px] text-emerald-600"></i>{{ $tujuanNaik['nama'] }}
                                                </p>
                                                @if (! ($info['naik_otomatis'] ?? true))
                                                    <p class="mt-1 text-[10px] font-bold text-amber-600 dark:text-amber-400">
                                                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>Nama kelas belum memiliki angka tingkat
                                                    </p>
                                                @elseif ($tujuanNaik['penuh'])
                                                    <p class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-400">
                                                        <i class="fa-solid fa-circle-xmark mr-1"></i>Kelas penuh ({{ $tujuanNaik['terisi'] }}/{{ $tujuanNaik['kapasitas'] }})
                                                    </p>
                                                @elseif (! $tujuanNaik['ada'])
                                                    <p class="mt-1 text-[10px] font-semibold text-amber-600 dark:text-amber-400">
                                                        <i class="fa-solid fa-wand-magic-sparkles mr-1"></i>Kelas baru dibuat otomatis
                                                    </p>
                                                @else
                                                    <p class="mt-1 text-[10px] text-slate-400">
                                                        Sisa {{ $tujuanNaik['tersisa'] }} kursi · {{ $tujuanNaik['terisi'] }}/{{ $tujuanNaik['kapasitas'] }} terisi
                                                    </p>
                                                @endif
                                            @else
                                                <p class="text-[11px] text-slate-400">-</p>
                                            @endif
                                        </div>

                                        {{-- Tujuan bila tinggal --}}
                                        <div x-show="pilihan['{{ $s->id }}'] === 'tinggal'" style="display: none">
                                            @if ($tujuanTinggal)
                                                <p class="text-[11px] font-black text-slate-800 dark:text-slate-100">
                                                    <i class="fa-solid fa-pause mr-1 text-[10px] text-amber-600"></i>{{ $tujuanTinggal['nama'] }}
                                                </p>
                                                @if ($tujuanTinggal['penuh'])
                                                    <p class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-400">
                                                        <i class="fa-solid fa-circle-xmark mr-1"></i>Kelas penuh ({{ $tujuanTinggal['terisi'] }}/{{ $tujuanTinggal['kapasitas'] }})
                                                    </p>
                                                @elseif (! $tujuanTinggal['ada'])
                                                    <p class="mt-1 text-[10px] font-semibold text-amber-600 dark:text-amber-400">
                                                        <i class="fa-solid fa-wand-magic-sparkles mr-1"></i>Kelas baru dibuat otomatis
                                                    </p>
                                                @else
                                                    <p class="mt-1 text-[10px] text-slate-400">
                                                        Sisa {{ $tujuanTinggal['tersisa'] }} kursi · {{ $tujuanTinggal['terisi'] }}/{{ $tujuanTinggal['kapasitas'] }} terisi
                                                    </p>
                                                @endif
                                            @else
                                                <p class="text-[11px] text-slate-400">-</p>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-3 py-3.5 align-top">
                                        <select name="status[{{ $s->id }}]" x-model="pilihan['{{ $s->id }}']" required
                                            class="w-40 rounded-xl border px-3 py-2 text-[11px] font-bold shadow-sm transition focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:bg-slate-900 dark:text-white"
                                            :class="pilihan['{{ $s->id }}'] === 'naik'
                                                ? 'border-emerald-200 bg-emerald-50/60 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200'
                                                : 'border-amber-200 bg-amber-50/60 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200'">
                                            <option value="naik" @selected(old('status.'.$s->id, 'naik') === 'naik')>Naik Kelas</option>
                                            <option value="tinggal" @selected(old('status.'.$s->id) === 'tinggal')>Tinggal Kelas</option>
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @error('santri_id')
                    <p class="px-5 py-3 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                @enderror

                <div class="flex flex-col gap-3 border-t border-slate-100 bg-slate-50/60 px-5 py-4 dark:border-slate-800 dark:bg-slate-800/20 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                        <i class="fa-solid fa-circle-info mr-1 text-emerald-600"></i>
                        Proses ini mencatat riwayat kelas baru, mengubah kelas santri, dan tidak mengubah nilai lama.
                        Santri yang sudah diproses pada tahun ajaran dan semester yang sama akan dilewati.
                    </p>
                    <button type="submit"
                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-[#0F5C43] px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-500/20 disabled:cursor-not-allowed disabled:opacity-50"
                        x-bind:disabled="!adaDipilih">
                        <i class="fa-solid fa-arrow-up-right-dots"></i>
                        Proses <span x-text="jumlahDipilih"></span> Santri
                    </button>
                </div>
            </form>
        @endif

        {{-- RIWAYAT PROSES TERBARU --}}
        @if (($riwayatTerbaru ?? collect())->isNotEmpty())
            <section class="{{ $cardCls }} overflow-hidden">
                <div class="flex flex-col gap-1 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-sm text-amber-700 ring-1 ring-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Riwayat Proses Terakhir</h2>
                            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                Catatan kenaikan/tinggal kelas terbaru{{ $bisaRollback ? '. Rollback hanya oleh Superadmin dan wajib alasan.' : '.' }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[820px] text-left text-xs">
                        <thead>
                            <tr class="bg-slate-50/80 text-[10px] uppercase tracking-wider text-slate-400 dark:bg-slate-800/40">
                                <th class="px-5 py-3 font-extrabold">Santri</th>
                                <th class="px-3 py-3 font-extrabold">Jenjang</th>
                                <th class="px-3 py-3 font-extrabold">Kelas</th>
                                <th class="px-3 py-3 font-extrabold">Periode</th>
                                <th class="px-3 py-3 font-extrabold">Status</th>
                                <th class="px-3 py-3 font-extrabold">Diproses</th>
                                @if ($bisaRollback)
                                    <th class="px-5 py-3 text-right font-extrabold">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($riwayatTerbaru as $r)
                                @php
                                    $badgeStatus = match ($r->status) {
                                        'naik' => 'bg-emerald-50 text-emerald-700 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20',
                                        'tinggal' => 'bg-amber-50 text-amber-700 ring-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20',
                                        default => 'bg-slate-100 text-slate-500 ring-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:ring-slate-700',
                                    };
                                @endphp
                                <tr class="align-top hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                    <td class="px-5 py-3.5">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $r->santri?->nama_lengkap ?? 'Santri tidak ditemukan' }}</p>
                                        <p class="mt-0.5 font-mono text-[10px] text-slate-400">{{ $r->santri?->nomor_induk ?: '-' }}</p>
                                    </td>
                                    <td class="px-3 py-3.5 text-slate-500 dark:text-slate-400">{{ \App\Support\Jenjang::label($r->jenjang) ?: '-' }}</td>
                                    <td class="px-3 py-3.5 font-bold text-slate-700 dark:text-slate-200">{{ $r->kelas ?: '-' }}</td>
                                    <td class="px-3 py-3.5 text-slate-500 dark:text-slate-400">
                                        {{ $r->tahun_ajaran }} · Smt {{ $r->semester }}
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[9px] font-black ring-1 {{ $badgeStatus }}">
                                            {{ $r->labelStatus() }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3.5 text-[10px] text-slate-500 dark:text-slate-400">
                                        <p class="font-bold text-slate-700 dark:text-slate-200">{{ $r->pemroses?->name ?? '-' }}</p>
                                        <p class="mt-0.5">{{ $r->created_at?->format('d/m/Y H:i') ?? '-' }}</p>
                                    </td>
                                    @if ($bisaRollback)
                                        <td class="px-5 py-3.5 align-top">
                                            @if ($r->status !== 'dibatalkan')
                                                <form action="{{ route('admin.riwayat.rollback', $r) }}" method="POST"
                                                    class="flex flex-col items-stretch gap-1.5 sm:flex-row sm:items-center sm:justify-end"
                                                    onsubmit="return confirm('Rollback kenaikan ini? Wajib alasan dan akan tercatat di log.');">
                                                    @csrf
                                                    <input type="text" name="alasan" required maxlength="500" placeholder="Alasan rollback"
                                                        class="w-full rounded-lg border border-amber-200 px-2.5 py-1.5 text-[10px] dark:border-amber-500/30 dark:bg-slate-900 dark:text-white sm:w-40">
                                                    <button type="submit"
                                                        class="shrink-0 rounded-lg bg-amber-500 px-3 py-1.5 text-[10px] font-black text-white transition hover:bg-amber-600">
                                                        Rollback
                                                    </button>
                                                </form>
                                            @else
                                                <p class="text-right text-[10px] font-semibold text-slate-400">Sudah dibatalkan</p>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        {{-- MODAL KONFIRMASI --}}
        <div x-show="modalTerbuka" x-cloak @keydown.escape.window="modalTerbuka = false"
            class="fixed inset-0 z-[90] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="modalTerbuka = false"></div>
            <div class="relative w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-700 dark:bg-slate-900 sm:p-6"
                role="dialog" aria-modal="true" aria-labelledby="judulKonfirmasiNaikKelas">
                <div class="flex items-start gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-amber-50 text-amber-600 ring-1 ring-amber-100 dark:bg-amber-500/10 dark:ring-amber-500/20">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </span>
                    <div>
                        <h3 id="judulKonfirmasiNaikKelas" class="text-sm font-black text-slate-900 dark:text-white">Konfirmasi Proses Kenaikan Kelas</h3>
                        <p class="mt-1 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                            Periksa ringkasan berikut sebelum memproses data santri.
                        </p>
                    </div>
                </div>

                <div class="mt-5 space-y-2 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 text-[11px] dark:border-slate-700 dark:bg-slate-800/40">
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Kelas</span>
                        <span class="font-black text-slate-800 dark:text-slate-100">{{ $kelasTerpilih }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Tahun Ajaran</span>
                        <span class="font-black text-slate-800 dark:text-slate-100" x-text="tahunAjaran || '-'"></span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Semester</span>
                        <span class="font-black text-slate-800 dark:text-slate-100">Semester <span x-text="semester"></span></span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Santri Dipilih</span>
                        <span class="font-black text-slate-800 dark:text-slate-100"><span x-text="jumlahDipilih"></span> santri</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Naik Kelas</span>
                        <span class="font-black text-emerald-700 dark:text-emerald-300"><span x-text="jumlahNaik"></span> santri</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Tinggal Kelas</span>
                        <span class="font-black text-amber-700 dark:text-amber-300"><span x-text="jumlahTinggal"></span> santri</span>
                    </div>
                </div>

                <p class="mt-4 rounded-xl border border-amber-100 bg-amber-50/70 px-3.5 py-2.5 text-[10px] font-semibold leading-relaxed text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200">
                    <i class="fa-solid fa-circle-info mr-1"></i>
                    Proses akan mengubah kelas santri dan mencatat riwayat baru. Nilai lama tidak berubah.
                </p>

                <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="modalTerbuka = false"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                        Batal
                    </button>
                    <button type="button" @click="submitForm"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0F5C43] px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800">
                        <i class="fa-solid fa-check"></i> Ya, Proses Sekarang
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const data = window.naikKelasFilterConfig || {};
            const selectJenjang = document.getElementById('filterJenjang');
            const selectKelas = document.getElementById('filterKelas');

            if (!selectJenjang || !selectKelas) return;

            selectJenjang.addEventListener('change', function () {
                const slug = selectJenjang.value;
                const daftar = slug
                    ? ((data.kelasPerJenjang && data.kelasPerJenjang[slug]) || [])
                    : (data.semuaKelas || []);

                selectKelas.innerHTML = '';
                const kosong = document.createElement('option');
                kosong.value = '';
                kosong.textContent = daftar.length ? '— Pilih kelas —' : 'Belum ada kelas';
                selectKelas.appendChild(kosong);

                daftar.forEach(function (nama) {
                    const opsi = document.createElement('option');
                    opsi.value = nama;
                    opsi.textContent = nama;
                    selectKelas.appendChild(opsi);
                });
            });
        })();
    </script>
@endsection
