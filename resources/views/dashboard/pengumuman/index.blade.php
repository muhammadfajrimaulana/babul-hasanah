@extends('layouts.admin')

@section('title', 'Pengumuman - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $user = auth()->user();
        $bisaPilihJenjang = ! $jenjangAdmin;
        $card = 'rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
        $in = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
        $lb = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $modeForm = old('form_mode');
        $buatError = $modeForm === 'buat';
        $editId = $modeForm === 'ubah' ? (string) old('form_id') : null;
        $buatTerbuka = $buatError || ($errors->any() && $modeForm !== 'ubah');
        $filterAktif = ($targetTerpilih ?? '') !== ''
            || ($penerimaTerpilih ?? '') !== ''
            || ($cari ?? '') !== '';
        $gridFilterCls = $bisaPilihJenjang
            ? 'lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)_auto]'
            : 'lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_auto]';
    @endphp

    <div class="space-y-5 pb-8" x-data="{ formBuka: @js($buatTerbuka) }"
        @pengumuman-tulis.window="
            formBuka = true;
            $nextTick(() => {
                const tgl = document.getElementById('tanggalBaru');
                if (tgl && $event.detail) tgl.value = $event.detail;
                document.getElementById('form-pengumuman')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        ">

        {{-- HERO --}}
        <section class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-4">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                        <i class="fa-solid fa-bullhorn"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                                <i class="fa-solid fa-bullhorn"></i> Pengumuman
                            </span>
                            @if ($jenjangAdmin)
                                <span class="inline-flex items-center gap-1 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-bold text-emerald-100 ring-1 ring-white/15">
                                    <i class="fa-solid fa-lock"></i> {{ \App\Support\Jenjang::label($jenjangAdmin) }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-bold text-emerald-100 ring-1 ring-white/15">
                                    <i class="fa-solid fa-layer-group"></i> Semua jenjang
                                </span>
                            @endif
                            @unless ($bolehUbah)
                                <span class="inline-flex items-center gap-1 rounded-full bg-white/10 px-2.5 py-1 text-[10px] font-bold text-white/90 ring-1 ring-white/15">
                                    <i class="fa-solid fa-eye"></i> Mode monitoring
                                </span>
                            @endunless
                        </div>
                        <h1 class="mt-2 text-xl font-black leading-tight tracking-tight sm:text-2xl lg:text-3xl">Pengumuman</h1>
                        <p class="mt-1.5 max-w-2xl text-[11px] leading-relaxed text-emerald-100/80 sm:text-xs">
                            Kelola informasi untuk wali santri, alumni, guru, dan admin jenjang. Pengumuman langsung tampil di portal sesuai target.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                    <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3.5 py-2 text-[11px] font-bold text-white ring-1 ring-white/20">
                        <i class="fa-solid fa-list text-emerald-200"></i>
                        <span>
                            <span class="block text-[9px] font-black uppercase tracking-wider text-emerald-200/70">Ditampilkan</span>
                            {{ $pengumuman->total() }} pengumuman
                        </span>
                    </span>
                    @if ($bolehUbah)
                        <a href="#form-pengumuman"
                            @click.prevent="formBuka = true; $nextTick(() => document.getElementById('form-pengumuman')?.scrollIntoView({ behavior: 'smooth', block: 'start' }))"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-4 focus:ring-white/20">
                            <i class="fa-solid fa-plus"></i> Tulis Pengumuman
                        </a>
                    @endif
                </div>
            </div>
        </section>

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mt-0.5 shrink-0 text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0 text-rose-600 dark:text-rose-400"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2 font-black">
                    <i class="fa-solid fa-circle-exclamation"></i> Periksa kembali isian pengumuman.
                </p>
                <ul class="mt-2 list-disc space-y-1 pl-5 font-semibold">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- KALENDER KEGIATAN TERPADU (PENGUMUMAN + JADWAL) --}}
        <script>
            window.__kalenderPengumumanEvents = @json($kalenderEvents ?? []);
        </script>
        <section class="{{ $card }} overflow-hidden"
            x-data="kalenderPengumuman(window.__kalenderPengumumanEvents || [])">
            <div
                class="flex flex-col gap-3 border-b border-slate-100 px-4 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div class="flex items-start gap-3">
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-sm text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                        <i class="fa-solid fa-calendar-days"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Kalender Kegiatan</h2>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                            Pengumuman dan jadwal pesantren dalam satu tampilan.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="prevMonth()" aria-label="Bulan sebelumnya"
                        class="grid h-9 w-9 place-items-center rounded-xl border border-slate-200 bg-white text-xs text-slate-500 transition hover:bg-slate-50 hover:text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>
                    <span
                        class="min-w-[130px] rounded-xl bg-slate-50 px-3 py-2 text-center text-[11px] font-black text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <span x-text="namaBulan"></span>
                        <span class="text-slate-400" x-text="tanggal.getFullYear()"></span>
                    </span>
                    <button type="button" @click="nextMonth()" aria-label="Bulan berikutnya"
                        class="grid h-9 w-9 place-items-center rounded-xl border border-slate-200 bg-white text-xs text-slate-500 transition hover:bg-slate-50 hover:text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                    <button type="button" @click="keHariIni()"
                        class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-[#0F5C43] px-3 text-[11px] font-black text-white transition hover:bg-emerald-800">
                        <i class="fa-solid fa-location-crosshairs text-[10px]"></i> Hari ini
                    </button>
                </div>
            </div>

            <div class="grid lg:grid-cols-[minmax(0,1fr)_330px]">
                {{-- GRID KALENDER --}}
                <div class="p-4 sm:p-5">
                    <div
                        class="grid grid-cols-7 gap-1 text-center text-[10px] font-black uppercase tracking-wider text-slate-400">
                        <div class="py-1 text-rose-500">Min</div>
                        <div class="py-1">Sen</div>
                        <div class="py-1">Sel</div>
                        <div class="py-1">Rab</div>
                        <div class="py-1">Kam</div>
                        <div class="py-1">Jum</div>
                        <div class="py-1 text-rose-500">Sab</div>
                    </div>
                    <div class="mt-1 grid grid-cols-7 gap-1">
                        <template x-for="i in hariSebelum" :key="'kosong-' + i">
                            <div class="min-h-[50px]"></div>
                        </template>
                        <template x-for="i in jumlahHari" :key="'hari-' + i">
                            <button type="button" @click="pilihHari(i)" :aria-label="labelHari(i)"
                                class="relative flex min-h-[50px] flex-col items-center justify-center rounded-xl border text-[11px] font-bold transition"
                                :class="isSelected(i) ?
                                    'border-emerald-600 bg-emerald-600 text-white shadow-sm' :
                                    (isToday(i) ?
                                        'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-500/40 dark:bg-emerald-500/10 dark:text-emerald-200' :
                                        'border-transparent text-slate-600 hover:border-slate-200 hover:bg-slate-50 dark:text-slate-300 dark:hover:border-slate-700 dark:hover:bg-slate-800')">
                                <span x-text="i"></span>
                                <span class="mt-1 flex h-1.5 items-center justify-center gap-0.5"
                                    x-show="jumlahEvent(i) > 0">
                                    <template x-for="warna in warnaHari(i)" :key="warna">
                                        <span class="h-1.5 w-1.5 rounded-full"
                                            :style="'background:' + (isSelected(i) ? '#ffffff' : warna)"></span>
                                    </template>
                                </span>
                            </button>
                        </template>
                    </div>

                    <div
                        class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-slate-100 pt-3 text-[10px] font-semibold text-slate-500 dark:border-slate-800 dark:text-slate-400">
                        <span class="inline-flex items-center gap-1.5"><span
                                class="h-2 w-2 rounded-full bg-[#2563eb]"></span> Pengumuman</span>
                        <span class="inline-flex items-center gap-1.5"><span
                                class="h-2 w-2 rounded-full bg-[#12a67a]"></span> Jadwal</span>
                        <span class="inline-flex items-center gap-1.5"><span
                                class="h-2 w-2 rounded-full bg-[#c08a1c]"></span> Agenda</span>
                        <span class="inline-flex items-center gap-1.5"><span
                                class="h-2 w-2 rounded-full bg-[#d6525a]"></span> Libur</span>
                    </div>
                </div>

                {{-- DETAIL TANGGAL & AGENDA --}}
                <div
                    class="border-t border-slate-100 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-800/30 sm:p-5 lg:border-l lg:border-t-0">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                                Detail Tanggal</p>
                            <p class="mt-0.5 text-xs font-black text-slate-800 dark:text-slate-100" x-text="judulTanggal"></p>
                        </div>
                        @if ($bolehUbah)
                            <button type="button" x-show="dipilih" x-cloak @click="tulisDiTanggal(dipilih)"
                                class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[10px] font-black text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <i class="fa-solid fa-plus text-[9px]"></i> Tulis
                            </button>
                        @endif
                    </div>

                    <template x-if="!dipilih">
                        <p class="mt-3 rounded-xl border border-dashed border-slate-200 px-3 py-4 text-center text-[11px] text-slate-400 dark:border-slate-700">
                            Pilih tanggal pada kalender untuk melihat detail.
                        </p>
                    </template>

                    <template x-if="dipilih && eventTanggal.length === 0">
                        <p class="mt-3 rounded-xl border border-dashed border-slate-200 px-3 py-4 text-center text-[11px] text-slate-400 dark:border-slate-700">
                            Tidak ada kegiatan pada tanggal ini.
                        </p>
                    </template>

                    <div class="mt-3 space-y-2" x-show="eventTanggal.length > 0">
                        <template x-for="ev in eventTanggal" :key="ev.id">
                            <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                                <div class="flex items-start gap-2">
                                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full" :style="'background:' + ev.color"></span>
                                    <div class="min-w-0">
                                        <p class="text-[11.5px] font-black leading-snug text-slate-800 dark:text-slate-100"
                                            x-text="ev.title"></p>
                                        <p class="mt-1 text-[10px] font-semibold text-slate-400">
                                            <span x-text="ev.category"></span> &middot; <span
                                                x-text="ev.sumber || '-'"></span>
                                        </p>
                                        <p class="mt-1 text-[10.5px] leading-relaxed text-slate-500 dark:text-slate-400"
                                            x-show="ev.desc" x-text="ev.desc"></p>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="mt-4 border-t border-slate-200 pt-3 dark:border-slate-700">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Agenda Mendatang</p>
                        <template x-if="agendaMendatang.length === 0">
                            <p class="mt-2 text-[11px] text-slate-400">Belum ada agenda mendatang.</p>
                        </template>
                        <div class="mt-2 space-y-1.5">
                            <template x-for="ev in agendaMendatang" :key="'agenda-' + ev.id">
                                <button type="button" @click="bukaTanggal(ev.date)"
                                    class="flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-left transition hover:bg-white dark:hover:bg-slate-800">
                                    <span class="h-2 w-2 shrink-0 rounded-full" :style="'background:' + ev.color"></span>
                                    <span class="min-w-0 flex-1 truncate text-[11px] font-bold text-slate-700 dark:text-slate-200"
                                        x-text="ev.title"></span>
                                    <span class="shrink-0 text-[9.5px] font-semibold text-slate-400"
                                        x-text="formatTanggal(ev.date)"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid gap-5 transition-all" :class="formBuka ? 'xl:grid-cols-[400px_minmax(0,1fr)]' : 'xl:grid-cols-1'">

            {{-- FORM TULIS PENGUMUMAN --}}
            @if ($bolehUbah)
                <section id="form-pengumuman" class="scroll-mt-24 {{ $card }} p-4 sm:p-5" x-show="formBuka" x-cloak x-transition.opacity>
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-sm text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </span>
                            <div>
                                <h2 class="text-sm font-black text-slate-900 dark:text-white">Tulis Pengumuman</h2>
                                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Isi data lalu publikasikan.</p>
                            </div>
                        </div>
                        <button type="button" @click="formBuka = false" aria-label="Tutup form"
                            class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('admin.pengumuman.store') }}" class="mt-5 space-y-4">
                        @csrf
                        <input type="hidden" name="form_mode" value="buat">

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="judulBaru" class="{{ $lb }}">Judul <span class="text-rose-500">*</span></label>
                                <input type="text" id="judulBaru" name="judul"
                                    value="{{ $buatError ? old('judul') : '' }}" required maxlength="180"
                                    class="{{ $in }} @if ($buatError && $errors->has('judul')) border-rose-400 @endif"
                                    placeholder="Contoh: Jadwal Ujian Akhir Semester">
                                @if ($buatError)
                                    @error('judul')
                                        <p class="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div>
                                <label for="tanggalBaru" class="{{ $lb }}">Tanggal <span class="text-rose-500">*</span></label>
                                <input type="date" id="tanggalBaru" name="tanggal"
                                    value="{{ $buatError ? old('tanggal', now()->toDateString()) : now()->toDateString() }}" required
                                    class="{{ $in }} @if ($buatError && $errors->has('tanggal')) border-rose-400 @endif">
                                @if ($buatError)
                                    @error('tanggal')
                                        <p class="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div>
                                <label for="targetJenjangBaru" class="{{ $lb }}">Target Jenjang</label>
                                @if ($bisaPilihJenjang)
                                    <select id="targetJenjangBaru" name="target_jenjang" class="{{ $in }}">
                                        <option value="">Semua Jenjang</option>
                                        @foreach ($daftarJenjang as $j)
                                            <option value="{{ $j['slug'] }}"
                                                @selected(($buatError ? old('target_jenjang') : '') === $j['slug'])>
                                                {{ $j['kode'] }} — {{ $j['nama'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <div class="flex min-h-[42px] items-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                                        {{ \App\Support\Jenjang::label($jenjangAdmin) }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div>
                            <label class="{{ $lb }}">Sebarkan Ke <span class="text-rose-500">*</span></label>
                            @php $penerimaBaru = $buatError ? (array) old('target_penerima', ['wali', 'alumni']) : ['wali', 'alumni']; @endphp
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach ($daftarPenerima as $nilai => $label)
                                    @php
                                        $ikonPenerima = match ($nilai) {
                                            'wali' => 'fa-user-group',
                                            'alumni' => 'fa-graduation-cap',
                                            'guru' => 'fa-chalkboard-user',
                                            default => 'fa-user-shield',
                                        };
                                    @endphp
                                    <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50/40 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10">
                                        <input type="checkbox" name="target_penerima[]" value="{{ $nilai }}"
                                            @checked(in_array($nilai, $penerimaBaru, true))
                                            class="h-4 w-4 shrink-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-600 dark:bg-slate-700">
                                        <i class="fa-solid {{ $ikonPenerima }} text-[10px] text-slate-400"></i>
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @if ($buatError)
                                @error('target_penerima')
                                    <p class="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-2">
                                <label for="isiBaru" class="block text-[11px] font-bold text-slate-600 dark:text-slate-300">Isi Pengumuman <span class="text-rose-500">*</span></label>
                                <span class="text-[10px] text-slate-400">Maks. 5.000 karakter</span>
                            </div>
                            <textarea id="isiBaru" name="isi" rows="5" required maxlength="5000"
                                class="{{ $in }} resize-y @if ($buatError && $errors->has('isi')) border-rose-400 @endif"
                                placeholder="Tuliskan informasi yang ingin disampaikan kepada wali, alumni, guru, atau admin...">{{ $buatError ? old('isi') : '' }}</textarea>
                            @if ($buatError)
                                @error('isi')
                                    <p class="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-[10px] leading-relaxed text-slate-400">
                                <i class="fa-solid fa-circle-info mr-1 text-emerald-600"></i> Langsung tampil di portal sesuai target.
                            </p>
                            <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0F5C43] px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-500/20">
                                <i class="fa-solid fa-paper-plane"></i> Publikasikan
                            </button>
                        </div>
                    </form>
                </section>
            @endif

            {{-- DAFTAR PENGUMUMAN --}}
            <div class="min-w-0 space-y-4">

                {{-- HEADER + FILTER --}}
                <section class="{{ $card }} p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-50 text-xs text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                                <i class="fa-solid fa-list"></i>
                            </span>
                            <div>
                                <h2 class="text-sm font-black text-slate-900 dark:text-white">Daftar Pengumuman</h2>
                                <p class="text-[10px] text-slate-400">{{ $pengumuman->total() }} pengumuman ditemukan</p>
                            </div>
                        </div>
                        @if ($bolehUbah)
                            <button type="button"
                                @click="formBuka = true; $nextTick(() => document.getElementById('form-pengumuman')?.scrollIntoView({ behavior: 'smooth', block: 'start' }))"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-[#0F5C43] px-3.5 py-2 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                                <i class="fa-solid fa-plus text-[10px]"></i> Tulis
                            </button>
                        @endif
                    </div>

                    <form method="GET" action="{{ route('admin.pengumuman.index') }}" class="mt-4 grid gap-2 sm:grid-cols-2 {{ $gridFilterCls }} sm:items-center">
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                            <input type="text" name="q" value="{{ $cari ?? '' }}" maxlength="100"
                                placeholder="Cari judul atau isi..."
                                class="{{ $in }} pl-8">
                        </div>

                        @if ($bisaPilihJenjang)
                            <select name="jenjang" aria-label="Filter jenjang" class="{{ $in }}">
                                <option value="">Semua jenjang</option>
                                @foreach ($daftarJenjang as $j)
                                    <option value="{{ $j['slug'] }}" @selected(($targetTerpilih ?? '') === $j['slug'])>
                                        {{ $j['kode'] }}
                                    </option>
                                @endforeach
                            </select>
                        @endif

                        <select name="penerima" aria-label="Filter penerima" class="{{ $in }}">
                            <option value="">Semua penerima</option>
                            @foreach ($daftarPenerima as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(($penerimaTerpilih ?? '') === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>

                        <div class="flex items-center gap-2">
                            <button type="submit"
                                class="inline-flex min-h-[42px] flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#0F5C43] px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800 sm:flex-none">
                                <i class="fa-solid fa-filter text-[10px]"></i> Terapkan
                            </button>
                            @if ($filterAktif)
                                <a href="{{ route('admin.pengumuman.index') }}" title="Reset filter"
                                    class="grid h-[42px] w-[42px] shrink-0 place-items-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50 hover:text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                                    <i class="fa-solid fa-rotate-left text-xs"></i>
                                </a>
                            @endif
                        </div>
                    </form>
                </section>

                {{-- ARTIKEL PENGUMUMAN --}}
                <div class="space-y-3">
                    @forelse ($pengumuman as $item)
                        @php
                            $dapatKelola = $bolehUbah && (! $jenjangAdmin || $item->target_jenjang === $jenjangAdmin);
                            $sedangEdit = $dapatKelola && $editId === (string) $item->id;
                            $isiPanjang = mb_strlen((string) $item->isi) > 260;
                        @endphp
                        <article class="{{ $card }} p-4 sm:p-5"
                            x-data="{ edit: @js($sedangEdit), bukaIsi: false }">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            <i class="fa-solid fa-layer-group text-[9px]"></i> {{ $item->labelTarget() }}
                                        </span>
                                        @foreach ($item->penerimaKode() as $kodePenerima)
                                            @php
                                                $kelasPenerima = match ($kodePenerima) {
                                                    'wali' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-500/20 dark:bg-sky-500/10 dark:text-sky-300',
                                                    'alumni' => 'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-500/20 dark:bg-violet-500/10 dark:text-violet-300',
                                                    'guru' => 'border-teal-200 bg-teal-50 text-teal-700 dark:border-teal-500/20 dark:bg-teal-500/10 dark:text-teal-300',
                                                    default => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300',
                                                };
                                                $ikonPenerima = match ($kodePenerima) {
                                                    'wali' => 'fa-user-group',
                                                    'alumni' => 'fa-graduation-cap',
                                                    'guru' => 'fa-chalkboard-user',
                                                    default => 'fa-user-shield',
                                                };
                                            @endphp
                                            <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider {{ $kelasPenerima }}">
                                                <i class="fa-solid {{ $ikonPenerima }} text-[9px]"></i>
                                                {{ \App\Models\Pengumuman::PENERIMA[$kodePenerima] ?? $kodePenerima }}
                                            </span>
                                        @endforeach
                                    </div>

                                    <h3 class="mt-2.5 text-base font-black leading-snug text-slate-900 dark:text-white">{{ $item->judul }}</h3>

                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[10px] font-semibold text-slate-400">
                                        <span class="inline-flex items-center gap-1">
                                            <i class="fa-regular fa-calendar text-slate-400"></i>
                                            {{ $item->tanggal?->translatedFormat('d M Y') ?? '-' }}
                                        </span>
                                        <span class="inline-flex items-center gap-1">
                                            <i class="fa-regular fa-user text-slate-400"></i>
                                            {{ $item->pembuat?->name ?? 'Sistem' }}
                                        </span>
                                    </div>
                                </div>

                                @if ($dapatKelola)
                                    <div class="flex shrink-0 items-center gap-1.5 self-start">
                                        <button type="button" @click="edit = !edit"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] font-black text-amber-700 transition hover:bg-amber-100 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20">
                                            <i class="fa-solid fa-pen text-[10px]"></i>
                                            <span x-text="edit ? 'Tutup' : 'Edit'">Edit</span>
                                        </button>
                                        <form method="POST" action="{{ route('admin.pengumuman.destroy', $item) }}"
                                            onsubmit="return confirm('Hapus pengumuman ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus pengumuman"
                                                class="grid h-9 w-9 place-items-center rounded-xl border border-rose-200 bg-rose-50 text-rose-600 transition hover:bg-rose-100 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20">
                                                <i class="fa-solid fa-trash text-[11px]"></i>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>

                            <div class="mt-3">
                                <p class="whitespace-pre-line rounded-xl bg-slate-50 px-3.5 py-3 text-[11.5px] leading-relaxed text-slate-600 dark:bg-slate-800/60 dark:text-slate-300"
                                    @if ($isiPanjang) :class="bukaIsi ? '' : 'line-clamp-4'" @endif>{{ $item->isi }}</p>
                                @if ($isiPanjang)
                                    <button type="button" @click="bukaIsi = !bukaIsi"
                                        class="mt-1.5 text-[10px] font-black text-emerald-700 transition hover:text-emerald-900 dark:text-emerald-300"
                                        x-text="bukaIsi ? 'Tampilkan lebih sedikit' : 'Baca selengkapnya'"></button>
                                @endif
                            </div>

                            @if ($dapatKelola)
                                <form x-show="edit" x-cloak x-transition method="POST"
                                    action="{{ route('admin.pengumuman.update', $item) }}"
                                    class="mt-4 space-y-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-800/40">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="form_mode" value="ubah">
                                    <input type="hidden" name="form_id" value="{{ $item->id }}">

                                    <p class="text-[11px] font-black uppercase tracking-wider text-slate-400">Edit Pengumuman</p>

                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div class="sm:col-span-2">
                                            <label class="{{ $lb }}">Judul <span class="text-rose-500">*</span></label>
                                            <input type="text" name="judul"
                                                value="{{ $sedangEdit ? old('judul') : $item->judul }}" required maxlength="180"
                                                class="{{ $in }} @if ($sedangEdit && $errors->has('judul')) border-rose-400 @endif">
                                            @if ($sedangEdit)
                                                @error('judul')
                                                    <p class="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                                @enderror
                                            @endif
                                        </div>
                                        <div>
                                            <label class="{{ $lb }}">Tanggal <span class="text-rose-500">*</span></label>
                                            <input type="date" name="tanggal"
                                                value="{{ $sedangEdit ? old('tanggal', $item->tanggal?->toDateString()) : $item->tanggal?->toDateString() }}" required
                                                class="{{ $in }} @if ($sedangEdit && $errors->has('tanggal')) border-rose-400 @endif">
                                            @if ($sedangEdit)
                                                @error('tanggal')
                                                    <p class="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                                @enderror
                                            @endif
                                        </div>
                                        <div>
                                            <label class="{{ $lb }}">Target Jenjang</label>
                                            @if ($bisaPilihJenjang)
                                                <select name="target_jenjang" class="{{ $in }}">
                                                    <option value="">Semua Jenjang</option>
                                                    @foreach ($daftarJenjang as $j)
                                                        <option value="{{ $j['slug'] }}"
                                                            @selected(($sedangEdit ? old('target_jenjang') : $item->target_jenjang) === $j['slug'])>
                                                            {{ $j['kode'] }} — {{ $j['nama'] }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <div class="flex min-h-[42px] items-center rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                                    {{ \App\Support\Jenjang::label($jenjangAdmin) }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    <div>
                                        <label class="{{ $lb }}">Sebarkan Ke <span class="text-rose-500">*</span></label>
                                        @php $penerimaEdit = $sedangEdit ? (array) old('target_penerima', $item->penerimaKode()) : $item->penerimaKode(); @endphp
                                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                            @foreach ($daftarPenerima as $nilai => $label)
                                                @php
                                                    $ikonPenerima = match ($nilai) {
                                                        'wali' => 'fa-user-group',
                                                        'alumni' => 'fa-graduation-cap',
                                                        'guru' => 'fa-chalkboard-user',
                                                        default => 'fa-user-shield',
                                                    };
                                                @endphp
                                                <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50/40 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                                    <input type="checkbox" name="target_penerima[]" value="{{ $nilai }}"
                                                        @checked(in_array($nilai, $penerimaEdit, true))
                                                        class="h-4 w-4 shrink-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-600 dark:bg-slate-700">
                                                    <i class="fa-solid {{ $ikonPenerima }} text-[10px] text-slate-400"></i>
                                                    <span>{{ $label }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                        @if ($sedangEdit)
                                            @error('target_penerima')
                                                <p class="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                            @enderror
                                        @endif
                                    </div>

                                    <div>
                                        <label class="{{ $lb }}">Isi Pengumuman <span class="text-rose-500">*</span></label>
                                        <textarea name="isi" rows="4" required maxlength="5000"
                                            class="{{ $in }} resize-y @if ($sedangEdit && $errors->has('isi')) border-rose-400 @endif">{{ $sedangEdit ? old('isi') : $item->isi }}</textarea>
                                        @if ($sedangEdit)
                                            @error('isi')
                                                <p class="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                            @enderror
                                        @endif
                                    </div>

                                    <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:items-center sm:justify-end">
                                        <button type="button" @click="edit = false"
                                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                                            Batal
                                        </button>
                                        <button type="submit"
                                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0F5C43] px-4 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                                            <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </article>
                    @empty
                        <div class="{{ $card }} border-dashed px-6 py-12 text-center">
                            <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-slate-50 text-xl text-slate-300 ring-1 ring-slate-100 dark:bg-slate-800 dark:ring-slate-700">
                                <i class="fa-solid fa-bullhorn"></i>
                            </span>
                            <h3 class="mt-4 text-sm font-black text-slate-800 dark:text-slate-100">
                                {{ $filterAktif ? 'Tidak ada pengumuman yang cocok' : 'Belum ada pengumuman' }}
                            </h3>
                            <p class="mx-auto mt-1.5 max-w-md text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                                {{ $filterAktif
                                    ? 'Coba ubah kata kunci atau reset filter untuk melihat semua pengumuman.'
                                    : 'Pengumuman yang dibuat akan tampil di portal sesuai jenjang dan penerima target.' }}
                            </p>
                            @if ($filterAktif)
                                <a href="{{ route('admin.pengumuman.index') }}"
                                    class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-[#0F5C43] px-4 py-2.5 text-[11px] font-black text-white transition hover:bg-emerald-800">
                                    <i class="fa-solid fa-rotate-left text-[10px]"></i> Reset Filter
                                </a>
                            @endif
                        </div>
                    @endforelse
                </div>

                <div>{{ $pengumuman->links() }}</div>
            </div>
        </div>
    </div>

    <script>
        window.kalenderPengumuman = function (eventsServer) {
            const pad = (n) => String(n).padStart(2, '0');
            const ymd = (d) => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
            const parseYmd = (s) => {
                const p = String(s || '').split('-').map(Number);
                return (p.length === 3 && !isNaN(p[0]) && !isNaN(p[1]) && !isNaN(p[2]))
                    ? new Date(p[0], p[1] - 1, p[2])
                    : null;
            };

            const events = (eventsServer || []).map((e, i) => ({
                id: e.id || 'ev-' + i,
                title: e.title || 'Kegiatan',
                date: e.date || '',
                time: e.time || '-',
                category: e.category || 'Jadwal',
                desc: e.desc || '',
                color: e.color || '#12a67a',
                sumber: e.sumber || '',
            })).filter((e) => e.date);

            return {
                tanggal: new Date(),
                dipilih: null,
                events,

                get todayKey() {
                    return ymd(new Date());
                },
                get namaBulan() {
                    return this.tanggal.toLocaleDateString('id-ID', { month: 'long' });
                },
                get hariSebelum() {
                    return new Date(this.tanggal.getFullYear(), this.tanggal.getMonth(), 1).getDay();
                },
                get jumlahHari() {
                    return new Date(this.tanggal.getFullYear(), this.tanggal.getMonth() + 1, 0).getDate();
                },
                get eventTanggal() {
                    if (!this.dipilih) return [];
                    return this.events
                        .filter((e) => e.date === this.dipilih)
                        .sort((a, b) => (a.time || '').localeCompare(b.time || ''));
                },
                get agendaMendatang() {
                    return this.events
                        .filter((e) => e.date && e.date >= this.todayKey)
                        .sort((a, b) => (a.date + (a.time || '')).localeCompare(b.date + (b.time || '')))
                        .slice(0, 5);
                },
                get judulTanggal() {
                    const d = parseYmd(this.dipilih);
                    if (!d) return 'Pilih tanggal';
                    return d.toLocaleDateString('id-ID', {
                        weekday: 'long',
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric'
                    });
                },

                tanggalKey(d) {
                    return ymd(new Date(this.tanggal.getFullYear(), this.tanggal.getMonth(), d));
                },
                eventPada(key) {
                    return this.events.filter((e) => e.date === key);
                },
                jumlahEvent(d) {
                    return this.eventPada(this.tanggalKey(d)).length;
                },
                warnaHari(d) {
                    const unik = [];
                    this.eventPada(this.tanggalKey(d)).forEach((e) => {
                        if (e.color && !unik.includes(e.color)) unik.push(e.color);
                    });
                    return unik.slice(0, 4);
                },
                isToday(d) {
                    return this.tanggalKey(d) === this.todayKey;
                },
                isSelected(d) {
                    return this.tanggalKey(d) === this.dipilih;
                },
                labelHari(d) {
                    const tgl = new Date(this.tanggal.getFullYear(), this.tanggal.getMonth(), d);
                    const teks = tgl.toLocaleDateString('id-ID', {
                        weekday: 'long',
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric'
                    });
                    const n = this.jumlahEvent(d);
                    return teks + (n ? ' — ' + n + ' kegiatan' : '');
                },

                prevMonth() {
                    this.tanggal = new Date(this.tanggal.getFullYear(), this.tanggal.getMonth() - 1, 1);
                    this.dipilih = null;
                },
                nextMonth() {
                    this.tanggal = new Date(this.tanggal.getFullYear(), this.tanggal.getMonth() + 1, 1);
                    this.dipilih = null;
                },
                keHariIni() {
                    const now = new Date();
                    this.tanggal = new Date(now.getFullYear(), now.getMonth(), 1);
                    this.dipilih = ymd(now);
                },
                pilihHari(d) {
                    this.dipilih = this.tanggalKey(d);
                },
                bukaTanggal(key) {
                    const d = parseYmd(key);
                    if (!d) return;
                    this.tanggal = new Date(d.getFullYear(), d.getMonth(), 1);
                    this.dipilih = key;
                },
                formatTanggal(dateStr) {
                    const d = parseYmd(dateStr);
                    return d ? d.toLocaleDateString('id-ID', {
                        day: 'numeric',
                        month: 'short'
                    }) : (dateStr || '-');
                },
                tulisDiTanggal(key) {
                    if (!key) return;
                    window.dispatchEvent(new CustomEvent('pengumuman-tulis', {
                        detail: key
                    }));
                },
            };
        };
    </script>
@endsection
