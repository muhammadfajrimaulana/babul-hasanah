@php
    $uploadConfig = [
        'csrf' => csrf_token(),
        'adminJenjang' => $slugAdmin ?? null,
        'filter' => [
            'tahun' => $filter['tahun'] ?? \App\Support\Akademik::tahunAjaranAktif(),
            'semester' => $filter['semester'] ?? \App\Support\Akademik::semesterSekarang(),
            'jenjang' => $filter['jenjang'] ?? '',
            'kelas' => $filter['kelas'] ?? '',
            'mapel_id' => ! empty($filter['mapel_id']) ? (string) $filter['mapel_id'] : '',
        ],
        'urls' => [
            'konteks' => route('admin.akademik.nilai-tugas.konteks'),
            'santri' => route('admin.akademik.nilai-tugas.santri-kelas'),
            'template' => route('admin.akademik.nilai-tugas.template-excel'),
            'tugas' => route('admin.akademik.nilai-tugas.tugas.store'),
            'preview' => route('admin.akademik.nilai-tugas.preview'),
            'import' => route('admin.akademik.nilai-tugas.import-excel'),
            'simpanSantri' => route('admin.akademik.nilai-tugas.simpan-santri'),
        ],
        'skala' => \App\Support\Akademik::skalaNilai(),
    ];
@endphp

<div x-data="uploadNilaiTugas(@js($uploadConfig))" @buka-upload-nilai.window="buka()" @keydown.escape.window="if (open) tutup()">

    {{-- ===================================================== MODAL ===================================================== --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-[90] flex items-stretch justify-center bg-slate-900/55 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="judul-upload-nilai">
        <div class="absolute inset-0" @click="tutup()"></div>

        <div class="relative flex h-full max-h-none w-full flex-col overflow-hidden bg-white shadow-2xl dark:bg-slate-900 sm:h-auto sm:max-h-[94vh] sm:max-w-[960px] sm:rounded-3xl sm:border sm:border-slate-200 sm:dark:border-slate-700" @click.stop>

            {{-- HEADER --}}
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                <div class="flex items-start gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                    </span>
                    <div class="min-w-0">
                        <h3 id="judul-upload-nilai" class="text-lg font-black tracking-tight text-slate-900 dark:text-white">Upload Nilai Tugas</h3>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Unggah nilai tugas untuk satu kelas sekaligus atau per santri</p>
                    </div>
                </div>
                <button type="button" @click="tutup()" aria-label="Tutup modal"
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-slate-100 text-slate-500 transition hover:bg-slate-200 hover:text-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            {{-- TABS --}}
            <div class="border-b border-slate-100 px-5 py-3 dark:border-slate-800 sm:px-6">
                <div class="grid grid-cols-2 gap-1 rounded-2xl bg-emerald-50/80 p-1 dark:bg-slate-800/70" role="tablist">
                    <button type="button" role="tab" :aria-selected="tab === 'kelas'" @click="pilihTab('kelas')"
                        :class="tab === 'kelas' ? 'bg-[#0F5C43] text-white shadow-sm' : 'text-slate-600 hover:bg-white/80 dark:text-slate-300 dark:hover:bg-slate-700/60'"
                        class="inline-flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-xs font-bold transition">
                        <i class="fa-solid fa-users text-[11px]"></i>
                        <span>Upload Per Kelas</span>
                        <i class="fa-solid fa-circle-check ml-1 text-[11px]" x-show="tab === 'kelas'"></i>
                    </button>
                    <button type="button" role="tab" :aria-selected="tab === 'santri'" @click="pilihTab('santri')"
                        :class="tab === 'santri' ? 'bg-[#0F5C43] text-white shadow-sm' : 'text-slate-600 hover:bg-white/80 dark:text-slate-300 dark:hover:bg-slate-700/60'"
                        class="inline-flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-xs font-bold transition">
                        <i class="fa-solid fa-user text-[11px]"></i>
                        <span>Upload Per Santri</span>
                        <i class="fa-solid fa-circle-check ml-1 text-[11px]" x-show="tab === 'santri'"></i>
                    </button>
                </div>
            </div>

            {{-- BODY --}}
            <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5 custom-scrollbar sm:px-6">

                <div x-show="konteksError" class="mb-4 flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-[11px] font-semibold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <span x-text="konteksError"></span>
                </div>

                {{-- ============================================ TAB: PER KELAS ============================================ --}}
                <div x-show="tab === 'kelas'" class="grid grid-cols-1 gap-5 lg:grid-cols-12">

                    {{-- KOLOM KIRI --}}
                    <div class="min-w-0 space-y-5 lg:col-span-8">

                        @include('dashboard.akademik.nilai-santri._modal-upload-dropdowns')

                        {{-- KARTU TEMPLATE --}}
                        <div class="rounded-2xl border p-4 transition"
                            :class="semuaLengkap ? 'border-emerald-100 bg-emerald-50/70 dark:border-emerald-500/20 dark:bg-emerald-500/5' : 'border-slate-200 bg-slate-50/70 dark:border-slate-700 dark:bg-slate-800/40'">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex min-w-0 items-start gap-3">
                                    <div class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white shadow-sm ring-1 ring-emerald-100 dark:bg-slate-900 dark:ring-emerald-500/10"
                                        :class="semuaLengkap ? 'text-rose-600' : 'text-slate-400 dark:text-slate-500'">
                                        <i class="fa-solid fa-file-excel text-lg"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold" :class="semuaLengkap ? 'text-slate-800 dark:text-slate-100' : 'text-slate-500 dark:text-slate-400'">Download Template Excel</p>
                                        <p class="mt-0.5 truncate text-[11px] font-semibold text-slate-600 dark:text-slate-300" x-text="semuaLengkap ? namaTemplate : 'Lengkapi empat pilihan di atas untuk mengunduh template'"></p>
                                        <p class="mt-0.5 text-[10px] text-slate-400" x-show="semuaLengkap" x-text="ukuranTemplateTeks"></p>
                                    </div>
                                </div>
                                <a :href="semuaLengkap ? templateUrl : null" @click="if (!semuaLengkap) $event.preventDefault()"
                                    :class="semuaLengkap ? 'border-emerald-300 bg-white text-emerald-700 hover:bg-emerald-50 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300' : 'pointer-events-none border-slate-200 bg-slate-100 text-slate-400 opacity-70 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500'"
                                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border px-4 py-2.5 text-xs font-bold transition"
                                    :aria-disabled="!semuaLengkap">
                                    <i class="fa-solid fa-download"></i> Download Template
                                </a>
                            </div>
                        </div>

                        {{-- DROPZONE --}}
                        <div>
                            <input type="file" x-ref="fileInput" accept=".xlsx,.xls" class="hidden" @change="pilihFile($event)">

                            <div class="relative rounded-2xl border-2 border-dashed p-5 transition"
                                :class="dragOver ? 'border-emerald-600 bg-emerald-100/70 dark:border-emerald-400 dark:bg-emerald-500/15' : 'border-emerald-300 bg-emerald-50/40 hover:border-emerald-400 dark:border-emerald-500/30 dark:bg-emerald-500/5'"
                                @dragover.prevent="dragOver = true"
                                @dragleave.prevent="dragOver = false"
                                @drop.prevent="seretFile($event)"
                                @click="if (!file) $refs.fileInput.click()"
                                :class="file ? '' : 'cursor-pointer'">

                                {{-- Belum ada file --}}
                                <template x-if="!file">
                                    <div class="pointer-events-none text-center">
                                        <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-white text-emerald-600 shadow-sm ring-1 ring-emerald-100 dark:bg-slate-900 dark:ring-emerald-500/20">
                                            <i class="fa-solid fa-cloud-arrow-up text-lg"></i>
                                        </div>
                                        <p class="mt-3 text-sm font-bold text-slate-800 dark:text-slate-100">Seret &amp; Letakkan File Excel di sini</p>
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">atau klik untuk memilih file dari perangkat Anda</p>
                                        <span class="mt-3 inline-flex rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                                            Format didukung: .xlsx, .xls &bull; Maks. 5 MB
                                        </span>
                                    </div>
                                </template>

                                {{-- File sudah dipilih --}}
                                <template x-if="file">
                                    <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-700 dark:bg-slate-900" @click.stop>
                                        <div class="flex flex-wrap items-center justify-between gap-3">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                                    <i class="fa-solid fa-file-excel"></i>
                                                </div>
                                                <div class="min-w-0">
                                                    <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-100" x-text="fileName"></p>
                                                    <p class="text-[10px] text-slate-500 dark:text-slate-400" x-text="formatBytes(fileSize) + (previewLoading ? ' • Membaca file...' : (preview ? ' • Selesai dibaca' : ''))"></p>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <button type="button" @click.stop="$refs.fileInput.value = ''; $refs.fileInput.click()" :disabled="menyimpan || previewLoading"
                                                    class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-[10px] font-bold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                                                    <i class="fa-solid fa-rotate mr-1 text-[9px]"></i>Ganti file
                                                </button>
                                                <button type="button" @click.stop="hapusFile()" :disabled="menyimpan || previewLoading"
                                                    class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 disabled:opacity-50 dark:border-rose-500/30 dark:text-rose-300 dark:hover:bg-rose-500/10">
                                                    <i class="fa-solid fa-trash mr-1 text-[9px]"></i>Hapus
                                                </button>
                                            </div>
                                        </div>
                                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                            <div class="h-full rounded-full bg-emerald-500 transition-all duration-300" :style="'width:' + uploadProgress + '%'"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <p x-show="uploadError" class="mt-2 flex items-start gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-semibold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                                <i class="fa-solid fa-circle-exclamation mt-0.5"></i><span x-text="uploadError"></span>
                            </p>
                        </div>

                        {{-- PREVIEW --}}
                        <div class="overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700">
                            <div class="flex flex-col gap-2 border-b border-slate-100 bg-slate-50/70 px-4 py-3 dark:border-slate-700 dark:bg-slate-800/40 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-white text-emerald-700 shadow-sm ring-1 ring-emerald-100 dark:bg-slate-900 dark:text-emerald-300 dark:ring-emerald-500/20">
                                        <i class="fa-solid fa-table-list text-xs"></i>
                                    </span>
                                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Preview Data Nilai</p>
                                </div>
                                <span class="inline-flex w-fit items-center rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20"
                                    x-text="jumlahSantriKelas + ' santri • Kelas ' + (form.kelas || '-')"></span>
                            </div>

                            {{-- Loading --}}
                            <template x-if="previewLoading">
                                <div class="flex flex-col items-center gap-2 px-4 py-10 text-center">
                                    <i class="fa-solid fa-spinner fa-spin text-lg text-emerald-600"></i>
                                    <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">Membaca dan memvalidasi file Excel...</p>
                                </div>
                            </template>

                            {{-- Kosong --}}
                            <template x-if="!previewLoading && !preview">
                                <div class="px-4 py-10 text-center">
                                    <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                        <i class="fa-regular fa-file-lines"></i>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-slate-700 dark:text-slate-200">Unggah file untuk melihat preview</p>
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Preview membaca kolom NIS, Nama Santri, dan Nilai Tugas dari file Excel.</p>
                                </div>
                            </template>

                            {{-- Isi preview --}}
                            <template x-if="!previewLoading && preview">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-4 py-3 dark:border-slate-700">
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300" x-text="ringkasan.valid + ' baris valid'"></span>
                                        <span class="rounded-full bg-rose-50 px-2.5 py-1 text-[10px] font-bold text-rose-700 dark:bg-rose-500/10 dark:text-rose-300" x-text="ringkasan.error + ' error'"></span>
                                        <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700 dark:bg-amber-500/10 dark:text-amber-300" x-text="ringkasan.kosong + ' kosong'"></span>
                                        <button type="button" @click="toggleHanyaError()" :disabled="ringkasan.error === 0"
                                            class="ml-auto rounded-lg border border-slate-200 px-2.5 py-1 text-[10px] font-bold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                            :class="hanyaError && ringkasan.error > 0 ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-500/10 dark:text-rose-300 dark:border-rose-500/30' : ''"
                                            x-text="hanyaError ? 'Tampilkan semua' : 'Hanya tampilkan error'"></button>
                                    </div>

                                    {{-- Pilihan nilai yang sudah ada --}}
                                    <template x-if="ringkasan.existing_count > 0">
                                        <div class="mx-4 mt-3 rounded-xl border border-amber-200 bg-amber-50/70 p-3 dark:border-amber-500/20 dark:bg-amber-500/5">
                                            <p class="text-[11px] font-bold text-amber-900 dark:text-amber-200">
                                                <i class="fa-solid fa-circle-info mr-1"></i>
                                                <span x-text="ringkasan.existing_count + ' nilai sudah ada untuk tugas ini'"></span>
                                            </p>
                                            <p class="mt-0.5 text-[10px] text-amber-700 dark:text-amber-300">
                                                Pilih cara memproses nilai yang sudah ada. <span x-text="ringkasan.existing_published > 0 ? '(' + ringkasan.existing_published + ' di antaranya sudah terbit)' : ''"></span>
                                            </p>
                                            <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                                <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-2.5 py-2 text-[11px] font-semibold transition"
                                                    :class="modeTimpa === 'timpa' ? 'border-emerald-500 bg-white text-emerald-800 shadow-sm dark:bg-slate-900 dark:text-emerald-200' : 'border-amber-200 bg-white/60 text-slate-600 dark:border-slate-700 dark:bg-slate-900/40 dark:text-slate-300'">
                                                    <input type="radio" value="timpa" x-model="modeTimpa" class="text-emerald-600 focus:ring-emerald-500">
                                                    Timpa nilai yang sudah ada
                                                </label>
                                                <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-2.5 py-2 text-[11px] font-semibold transition"
                                                    :class="modeTimpa === 'lewati' ? 'border-emerald-500 bg-white text-emerald-800 shadow-sm dark:bg-slate-900 dark:text-emerald-200' : 'border-amber-200 bg-white/60 text-slate-600 dark:border-slate-700 dark:bg-slate-900/40 dark:text-slate-300'">
                                                    <input type="radio" value="lewati" x-model="modeTimpa" class="text-emerald-600 focus:ring-emerald-500">
                                                    Lewati yang sudah ada
                                                </label>
                                            </div>
                                        </div>
                                    </template>

                                    {{-- Tabel --}}
                                    <div class="overflow-x-auto" :class="tampilSemua ? 'max-h-80 overflow-y-auto custom-scrollbar' : ''">
                                        <table class="min-w-[660px] w-full text-left text-[11px]">
                                            <thead class="sticky top-0 z-10 bg-white text-slate-500 shadow-[0_1px_0_0_rgba(226,232,240,1)] dark:bg-slate-900 dark:text-slate-400">
                                                <tr>
                                                    <th class="px-3 py-2.5 font-bold">No</th>
                                                    <th class="px-3 py-2.5 font-bold">Santri</th>
                                                    <th class="px-3 py-2.5 font-bold">NIS</th>
                                                    <th class="px-3 py-2.5 font-bold">Kelas</th>
                                                    <th class="px-3 py-2.5 text-center font-bold">Nilai Tugas</th>
                                                    <th class="px-3 py-2.5 font-bold">Keterangan</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                                <template x-if="barisTampil.length === 0">
                                                    <tr>
                                                        <td colspan="6" class="px-4 py-8 text-center text-[11px] text-slate-500 dark:text-slate-400">
                                                            <span x-text="hanyaError ? 'Tidak ada baris error pada file ini.' : 'Tidak ada baris data yang bisa ditampilkan.'"></span>
                                                        </td>
                                                    </tr>
                                                </template>
                                                <template x-for="(r, idx) in barisTampil" :key="'pv-' + r.no + '-' + r.nis + '-' + idx">
                                                    <tr :class="r.status === 'error' ? 'bg-rose-50/80 dark:bg-rose-500/10' : (r.status === 'kosong' ? 'bg-amber-50/50 dark:bg-amber-500/5' : '')"
                                                        :style="(!tampilSemua && sisaBaris > 0 && idx === barisTampil.length - 1) ? 'opacity: .55' : ''">
                                                        <td class="px-3 py-2.5 text-slate-500 dark:text-slate-400" x-text="r.no"></td>
                                                        <td class="px-3 py-2.5">
                                                            <div class="flex items-center gap-2">
                                                                <template x-if="r.foto_url">
                                                                    <img :src="r.foto_url" alt="" class="h-7 w-7 rounded-full object-cover ring-2 ring-white dark:ring-slate-800">
                                                                </template>
                                                                <template x-if="!r.foto_url">
                                                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-emerald-100 text-[9px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300" x-text="r.inisial"></span>
                                                                </template>
                                                                <span class="font-semibold text-slate-700 dark:text-slate-200" x-text="r.nama || '-'"></span>
                                                                <span x-show="r.status === 'error'" class="group relative inline-flex shrink-0" :title="r.pesan">
                                                                    <i class="fa-solid fa-triangle-exclamation text-[11px] text-rose-600 dark:text-rose-300"></i>
                                                                    <span class="pointer-events-none absolute left-1/2 top-full z-30 mt-1 hidden w-max max-w-[220px] -translate-x-1/2 rounded-lg bg-slate-900 px-2.5 py-1.5 text-[10px] font-semibold leading-snug text-white shadow-lg group-hover:block dark:bg-slate-700" x-text="r.pesan"></span>
                                                                </span>
                                                            </div>
                                                        </td>
                                                        <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300" x-text="r.nis || '-'"></td>
                                                        <td class="px-3 py-2.5">
                                                            <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20" x-text="r.kelas_label || '-'"></span>
                                                        </td>
                                                        <td class="px-3 py-2.5 text-center">
                                                            <span class="text-xs font-black text-slate-900 dark:text-white" x-text="r.nilai_label || '-'"></span>
                                                        </td>
                                                        <td class="px-3 py-2.5">
                                                            <template x-if="r.status === 'valid'">
                                                                <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold" :class="kelasKeterangan(r.keterangan?.warna)" x-text="r.keterangan?.label || '-'"></span>
                                                            </template>
                                                            <template x-if="r.status === 'error'">
                                                                <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300" :title="r.pesan">
                                                                    <i class="fa-solid fa-triangle-exclamation text-[9px]"></i><span x-text="r.pesan"></span>
                                                                </span>
                                                            </template>
                                                            <template x-if="r.status === 'kosong'">
                                                                <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">Nilai kosong</span>
                                                            </template>
                                                        </td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>

                                    {{-- Tautan lihat semua baris --}}
                                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-4 py-2.5 dark:border-slate-700">
                                        <button type="button" x-show="sisaBaris > 0 && !tampilSemua" @click="tampilSemua = true"
                                            class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 transition hover:text-emerald-900 dark:text-emerald-300 dark:hover:text-emerald-200">
                                            <span x-text="'dan ' + sisaBaris + ' santri lainnya'"></span>
                                            <i class="fa-solid fa-chevron-down text-[9px]"></i>
                                        </button>
                                        <button type="button" x-show="tampilSemua && barisTerfilter.length > 5" @click="tampilSemua = false"
                                            class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 transition hover:text-emerald-900 dark:text-emerald-300 dark:hover:text-emerald-200">
                                            <span>Tampilkan lebih sedikit</span>
                                            <i class="fa-solid fa-chevron-up text-[9px]"></i>
                                        </button>
                                        <span class="ml-auto text-[10px] text-slate-400" x-show="barisTerfilter.length > 0" x-text="barisTerfilter.length + ' baris'"></span>
                                    </div>

                                    {{-- Peringatan santri belum ada nilai --}}
                                    <template x-if="ringkasan.belum_ada > 0">
                                        <div class="border-t border-amber-100 bg-amber-50/70 px-4 py-2.5 dark:border-amber-500/20 dark:bg-amber-500/10" :title="(ringkasan.belum_ada_nama || []).join(', ')">
                                            <p class="flex items-start gap-2 text-[11px] font-bold text-amber-800 dark:text-amber-200">
                                                <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                                                <span x-text="ringkasan.belum_ada + ' santri belum ada nilainya'"></span>
                                            </p>
                                            <p class="mt-0.5 pl-5 text-[10px] font-medium text-amber-700 dark:text-amber-300" x-show="(ringkasan.belum_ada_nama || []).length > 0"
                                                x-text="(ringkasan.belum_ada_nama || []).slice(0, 4).join(', ') + (ringkasan.belum_ada > 4 ? ', dan lainnya' : '')"></p>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>

                        {{-- INFO BOX --}}
                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 px-4 py-3 text-[11px] leading-relaxed text-emerald-900 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-200">
                            <div class="flex items-start gap-2.5">
                                <i class="fa-solid fa-circle-info mt-0.5 text-emerald-600 dark:text-emerald-300"></i>
                                <p>
                                    <span class="font-bold" x-text="'1x upload langsung untuk ' + infoJumlah + ' santri.'"></span>
                                    <span x-text="' Nilai akan langsung terisi untuk seluruh santri di kelas ' + (form.kelas || '-') + ' sesuai template.'"></span>
                                </p>
                            </div>
                        </div>

                        {{-- OPSI LEWATI ERROR --}}
                        <template x-if="preview && ringkasan.error > 0">
                            <div class="rounded-2xl border border-amber-200 bg-amber-50/60 px-4 py-3 dark:border-amber-500/20 dark:bg-amber-500/5">
                                <button type="button" role="checkbox" :aria-checked="skipErrors" @click="toggleLewatiError()"
                                    class="inline-flex items-start gap-2 text-left text-[11px] font-semibold text-slate-700 dark:text-slate-200">
                                    <span class="mt-0.5 grid h-4 w-4 shrink-0 place-items-center rounded border transition"
                                        :class="skipErrors ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white dark:border-slate-600 dark:bg-slate-900'">
                                        <i class="fa-solid fa-check text-[8px]" x-show="skipErrors"></i>
                                    </span>
                                    <span>Lewati baris error, proses yang valid saja</span>
                                </button>

                                <div x-show="konfirmasiSkip" x-transition class="mt-3 rounded-xl border border-amber-200 bg-white p-3 dark:border-amber-500/20 dark:bg-slate-900">
                                    <p class="text-[11px] font-semibold text-slate-700 dark:text-slate-200">
                                        Lewati <span class="font-black text-rose-600 dark:text-rose-300" x-text="ringkasan.error"></span> baris error dan proses
                                        <span class="font-black text-emerald-700 dark:text-emerald-300" x-text="ringkasan.valid"></span> baris valid?
                                    </p>
                                    <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">Baris yang bermasalah tidak akan disimpan. Pastikan baris valid sudah benar.</p>
                                    <div class="mt-2 flex flex-wrap items-center gap-2">
                                        <button type="button" @click="konfirmasiSkipYa()" class="rounded-lg bg-amber-600 px-3 py-1.5 text-[10px] font-bold text-white transition hover:bg-amber-700">Ya, lanjutkan</button>
                                        <button type="button" @click="konfirmasiSkip = false" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[10px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">Batal</button>
                                    </div>
                                </div>

                                <p x-show="skipErrors" class="mt-2 text-[10px] font-medium text-amber-700 dark:text-amber-300">
                                    <span x-text="ringkasan.error"></span> baris error akan dilewati saat disimpan.
                                </p>
                            </div>
                        </template>
                    </div>

                    {{-- KOLOM KANAN --}}
                    <div class="min-w-0 lg:col-span-4">
                        <div class="rounded-3xl border border-amber-100 bg-amber-50/70 p-4 dark:border-amber-500/20 dark:bg-amber-500/5">
                            <div class="flex items-start gap-3">
                                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                    <i class="fa-solid fa-user-pen"></i>
                                </div>
                                <div>
                                    <h4 class="text-sm font-black text-slate-900 dark:text-white">Per Santri Satu-Satu</h4>
                                    <p class="mt-1 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">Hanya untuk perbaikan nilai 1 santri.</p>
                                </div>
                            </div>

                            <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Contoh:</p>
                                <div class="mt-3 flex items-center gap-3">
                                    <div class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-emerald-100 text-[11px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">AF</div>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-slate-800 dark:text-slate-100">Ahmad Fauzi <span class="font-medium text-slate-400">&bull; 2025001</span></p>
                                        <p class="text-[10px] text-slate-500 dark:text-slate-400">Ilustrasi tampilan nilai santri</p>
                                    </div>
                                </div>
                                <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px]">
                                    <span class="text-slate-500 dark:text-slate-400">Nilai lama</span>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">90</span>
                                    <i class="fa-solid fa-arrow-right text-slate-400"></i>
                                    <span class="text-slate-500 dark:text-slate-400">Nilai baru</span>
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 font-bold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">92</span>
                                </div>
                                <p class="mt-3 text-[10px] leading-relaxed text-slate-400">Perubahan nilai tercatat dan dapat diterbitkan ulang.</p>
                            </div>

                            <div class="mt-4 rounded-2xl border border-emerald-100 bg-emerald-50 px-3 py-3 text-[11px] leading-relaxed text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-200">
                                <div class="flex items-start gap-2">
                                    <i class="fa-solid fa-pen mt-0.5"></i>
                                    <p>Gunakan tab ini jika ada koreksi nilai individual.</p>
                                </div>
                            </div>

                            <button type="button" @click="pilihTab('santri')"
                                class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-emerald-300 bg-white px-4 py-2.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300 dark:hover:bg-emerald-500/10">
                                <i class="fa-solid fa-pen text-[11px]"></i> Edit Per Santri
                            </button>
                        </div>
                    </div>
                </div>

                {{-- ============================================ TAB: PER SANTRI ============================================ --}}
                <div x-show="tab === 'santri'" class="space-y-5">

                    <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900/40">
                        <div class="mb-4">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Pilih Konteks Nilai</p>
                            <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Tentukan jenjang, kelas, mata pelajaran, dan nama tugas yang akan dikoreksi.</p>
                        </div>
                        @include('dashboard.akademik.nilai-santri._modal-upload-dropdowns')
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900/40">
                        <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Cari Santri</p>
                                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Ketik nama atau NIS santri. Hasil hanya memuat santri dari kelas yang dipilih.</p>
                            </div>
                            <span x-show="memuatSantri" class="inline-flex items-center gap-1.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">
                                <i class="fa-solid fa-spinner fa-spin"></i> Memuat santri...
                            </span>
                        </div>

                        <div class="relative mt-3" @click.outside="showSuggest = false">
                            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                            <input type="text" x-model="santriQuery" @focus="showSuggest = true" @input="showSuggest = true"
                                :disabled="!semuaLengkap || memuatSantri"
                                :placeholder="semuaLengkap ? 'Cari nama atau NIS santri...' : 'Lengkapi pilihan konteks terlebih dahulu'"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 pl-9 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:disabled:bg-slate-800/60">

                            <div x-show="showSuggest && santriQuery.trim().length > 0" x-transition x-cloak
                                class="absolute left-0 right-0 z-30 mt-1 max-h-64 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl dark:border-slate-700 dark:bg-slate-900">
                                <template x-if="kandidatSantri.length === 0">
                                    <p class="px-3 py-3 text-[11px] text-slate-500 dark:text-slate-400">Santri tidak ditemukan di kelas ini atau sudah ditambahkan.</p>
                                </template>
                                <template x-for="s in kandidatSantri" :key="'cand-' + s.id">
                                    <button type="button" @click="pilihSantri(s)"
                                        class="flex w-full items-center justify-between gap-3 rounded-lg px-2.5 py-2 text-left transition hover:bg-emerald-50 dark:hover:bg-emerald-500/10">
                                        <div class="flex min-w-0 items-center gap-2.5">
                                            <template x-if="s.foto_url">
                                                <img :src="s.foto_url" alt="" class="h-8 w-8 rounded-full object-cover">
                                            </template>
                                            <template x-if="!s.foto_url">
                                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-emerald-100 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300" x-text="s.inisial"></span>
                                            </template>
                                            <div class="min-w-0">
                                                <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-100" x-text="s.nama"></p>
                                                <p class="text-[10px] text-slate-500 dark:text-slate-400" x-text="'NIS ' + (s.nis || '-') + (s.nilai_lama !== null && s.nilai_lama !== undefined ? ' • Nilai lama ' + s.nilai_lama_label : '')"></p>
                                            </div>
                                        </div>
                                        <span class="shrink-0 rounded-lg bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">Pilih</span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-2">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Daftar Perubahan Nilai</p>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300" x-text="editRows.length + ' santri'"></span>
                        </div>

                        <div class="mt-3 space-y-3">
                            <template x-if="editRows.length === 0">
                                <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-8 text-center dark:border-slate-700">
                                    <div class="mx-auto grid h-11 w-11 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                        <i class="fa-regular fa-user"></i>
                                    </div>
                                    <p class="mt-3 text-xs font-semibold text-slate-600 dark:text-slate-300">Belum ada santri yang ditambahkan</p>
                                    <p class="mt-1 text-[11px] text-slate-400">Cari nama atau NIS santri di atas, lalu pilih untuk dikoreksi nilainya.</p>
                                </div>
                            </template>

                            <template x-for="(row, idx) in editRows" :key="'edit-' + row.santri_id">
                                <div class="rounded-2xl border p-3.5 transition dark:border-slate-700"
                                    :class="barisBerubah(row) && barisSantriValid(row) ? 'border-emerald-200 bg-emerald-50/30 dark:border-emerald-500/20 dark:bg-emerald-500/5' : 'border-slate-200 bg-white dark:bg-slate-900/40'">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <template x-if="row.foto_url">
                                                <img :src="row.foto_url" alt="" class="h-9 w-9 rounded-full object-cover ring-2 ring-white dark:ring-slate-800">
                                            </template>
                                            <template x-if="!row.foto_url">
                                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-emerald-100 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300" x-text="row.inisial"></span>
                                            </template>
                                            <div class="min-w-0">
                                                <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-100" x-text="row.nama"></p>
                                                <p class="text-[10px] text-slate-500 dark:text-slate-400">
                                                    <span x-text="'NIS ' + (row.nis || '-')"></span>
                                                    <span x-show="row.old_status === 'published'">
                                                        &bull; <span class="font-semibold text-emerald-700 dark:text-emerald-300">Sudah terbit</span>
                                                    </span>
                                                </p>
                                            </div>
                                        </div>
                                        <button type="button" @click="hapusSantri(idx)" :disabled="menyimpan"
                                            class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 disabled:opacity-50 dark:hover:bg-rose-500/10"
                                            aria-label="Hapus santri dari daftar">
                                            <i class="fa-solid fa-trash text-xs"></i>
                                        </button>
                                    </div>

                                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        <div>
                                            <p class="mb-1 text-[10px] font-bold uppercase tracking-wide text-slate-400">Nilai Lama</p>
                                            <div class="flex h-[38px] items-center rounded-xl border border-slate-200 bg-slate-50 px-3 dark:border-slate-700 dark:bg-slate-800/60">
                                                <span class="rounded-full bg-slate-200 px-2.5 py-1 text-[11px] font-bold text-slate-700 dark:bg-slate-700 dark:text-slate-200" x-text="row.old_nilai !== null && row.old_nilai !== undefined ? row.old_label : '-'"></span>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Nilai Baru <span class="text-rose-500">*</span></label>
                                            <input type="number" min="0" max="100" step="0.01" inputmode="decimal" x-model="row.nilai_baru"
                                                :disabled="menyimpan" placeholder="0-100"
                                                class="h-[38px] w-full rounded-xl border bg-white px-3 text-xs font-bold text-slate-800 placeholder:font-medium placeholder:text-slate-400 focus:outline-none focus:ring-2 dark:bg-slate-900 dark:text-slate-100"
                                                :class="row.nilai_baru === '' ? 'border-slate-200 focus:border-emerald-500 focus:ring-emerald-500/20 dark:border-slate-700' : (nilaiValid(row.nilai_baru) ? 'border-emerald-300 focus:border-emerald-500 focus:ring-emerald-500/20 dark:border-emerald-500/30' : 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20 dark:border-rose-500/40')">
                                            <p x-show="row.nilai_baru !== '' && !nilaiValid(row.nilai_baru)" class="mt-1 text-[10px] font-semibold text-rose-600 dark:text-rose-300">Nilai harus angka 0-100.</p>
                                        </div>
                                        <div>
                                            <p class="mb-1 text-[10px] font-bold uppercase tracking-wide text-slate-400">Keterangan</p>
                                            <div class="flex h-[38px] items-center">
                                                <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold" :class="kelasKeterangan(keteranganUntuk(row.nilai_baru).warna)" x-text="keteranganUntuk(row.nilai_baru).label"></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-3">
                                        <label class="mb-1 flex items-center gap-1 text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                            Alasan Perubahan
                                            <span x-show="alasanWajib(row)" class="text-rose-500">*</span>
                                        </label>
                                        <input type="text" maxlength="255" x-model="row.alasan" :disabled="menyimpan"
                                            :placeholder="alasanWajib(row) ? 'Wajib diisi karena nilai sebelumnya sudah terbit' : 'Opsional, catat alasan koreksi nilai'"
                                            class="w-full rounded-xl border bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 placeholder:font-medium placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:bg-slate-900 dark:text-slate-200"
                                            :class="alasanWajib(row) && !String(row.alasan || '').trim() ? 'border-rose-300 dark:border-rose-500/40' : 'border-slate-200 dark:border-slate-700'">
                                        <p x-show="alasanWajib(row) && !String(row.alasan || '').trim()" class="mt-1 text-[10px] font-semibold text-rose-600 dark:text-rose-300">Alasan perubahan wajib diisi untuk nilai yang sudah terbit.</p>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- FOOTER --}}
            <div class="border-t border-slate-100 bg-slate-50/70 px-5 py-4 dark:border-slate-800 dark:bg-slate-800/30 sm:px-6">
                <div x-show="menyimpan" class="mb-3">
                    <div class="mb-1 flex items-center justify-between text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                        <span>Menyimpan nilai...</span>
                        <span x-text="simpanProgress + '%'"></span>
                    </div>
                    <div class="h-1.5 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                        <div class="h-full rounded-full bg-emerald-500 transition-all duration-300" :style="'width:' + simpanProgress + '%'"></div>
                    </div>
                </div>

                <p x-show="pesanError" class="mb-3 flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-semibold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i><span x-text="pesanError"></span>
                </p>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="flex items-start gap-2 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400 sm:max-w-[300px]">
                        <i class="fa-solid fa-shield-halved mt-0.5 text-emerald-600 dark:text-emerald-400"></i>
                        <span>Pastikan file Excel sesuai template agar data tidak gagal diunggah.</span>
                    </p>

                    <div class="flex w-full flex-col-reverse gap-2 sm:w-auto sm:flex-row sm:items-center">
                        <button type="button" @click="tutup()" :disabled="menyimpan"
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 sm:w-auto">Batal</button>

                        <button type="button" @click="simpanDraft()" x-show="tab === 'kelas'"
                            :disabled="menyimpan || !bisaUpload"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-emerald-300 bg-white px-4 py-2.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300 dark:hover:bg-emerald-500/10 sm:w-auto">
                            <i class="fa-solid" :class="menyimpan ? 'fa-spinner fa-spin' : 'fa-floppy-disk'"></i> Simpan sebagai Draft
                        </button>
                        <button type="button" @click="simpanDraft()" x-show="tab === 'santri'"
                            :disabled="menyimpan || !bisaSimpanSantri"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-emerald-300 bg-white px-4 py-2.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300 dark:hover:bg-emerald-500/10 sm:w-auto">
                            <i class="fa-solid" :class="menyimpan ? 'fa-spinner fa-spin' : 'fa-floppy-disk'"></i> Simpan sebagai Draft
                        </button>

                        <button type="button" @click="mintaTerbit()" x-show="tab === 'kelas'"
                            :disabled="menyimpan || !bisaUpload"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#0F5C43] px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">
                            <i class="fa-solid" :class="menyimpan ? 'fa-spinner fa-spin' : 'fa-cloud-arrow-up'"></i> Upload dan Terbitkan
                        </button>
                        <button type="button" @click="simpanPerSantri('published')" x-show="tab === 'santri'"
                            :disabled="menyimpan || !bisaSimpanSantri"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#0F5C43] px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">
                            <i class="fa-solid" :class="menyimpan ? 'fa-spinner fa-spin' : 'fa-cloud-arrow-up'"></i> Simpan Perubahan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===================================================== KONFIRMASI TUTUP ===================================================== --}}
    <div x-show="konfirmasiTutup" x-cloak class="fixed inset-0 z-[96] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm">
        <div class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-slate-900" @click.stop>
            <div class="flex items-start gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </span>
                <div>
                    <h4 class="text-base font-black text-slate-900 dark:text-white">Tutup form upload?</h4>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">File atau perubahan yang belum disimpan akan hilang. Lanjutkan menutup form?</p>
                </div>
            </div>
            <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" @click="konfirmasiTutup = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">Lanjut mengisi</button>
                <button type="button" @click="tutupPaksa()" class="rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-rose-700">Ya, tutup</button>
            </div>
        </div>
    </div>

    {{-- ===================================================== KONFIRMASI TERBIT ===================================================== --}}
    <div x-show="konfirmasiTerbit" x-cloak class="fixed inset-0 z-[96] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm">
        <div class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-slate-900" @click.stop>
            <div class="flex items-start gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                </span>
                <div>
                    <h4 class="text-base font-black text-slate-900 dark:text-white">Terbitkan nilai tugas?</h4>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                        <span class="font-bold text-slate-700 dark:text-slate-200" x-text="(ringkasan?.valid || 0) + ' nilai'"></span>
                        akan disimpan dan diterbitkan untuk
                        <span class="font-semibold text-slate-700 dark:text-slate-200" x-text="(form.kelas || '-') + ' • ' + (selectedMapel?.nama || '-') + ' • ' + (selectedTugas?.nama || '-')"></span>.
                    </p>
                    <p x-show="ringkasan && ringkasan.existing_count > 0 && modeTimpa === 'timpa'" class="mt-2 text-[11px] font-semibold text-amber-700 dark:text-amber-300">
                        <span x-text="ringkasan?.existing_count"></span> nilai lama akan ditimpa.
                    </p>
                </div>
            </div>
            <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" @click="konfirmasiTerbit = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">Periksa lagi</button>
                <button type="button" @click="konfirmasiTerbitYa()" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0F5C43] px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800">
                    <i class="fa-solid fa-cloud-arrow-up"></i> Ya, simpan &amp; terbitkan
                </button>
            </div>
        </div>
    </div>

    {{-- ===================================================== NOTIFIKASI ===================================================== --}}
    <div x-show="toast.show" x-cloak x-transition
        class="fixed right-4 top-20 z-[120] w-[min(24rem,calc(100vw-2rem))]">
        <div class="flex items-start gap-3 rounded-2xl border bg-white p-4 shadow-xl dark:bg-slate-900"
            :class="toast.tipe === 'error' ? 'border-rose-200 shadow-rose-950/10 dark:border-rose-500/30' : 'border-emerald-200 shadow-emerald-950/10 dark:border-emerald-500/30'">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl"
                :class="toast.tipe === 'error' ? 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'">
                <i class="fa-solid text-sm" :class="toast.tipe === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check'"></i>
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-black text-slate-900 dark:text-white" x-text="toast.judul"></p>
                <p class="mt-0.5 text-[11px] font-medium leading-relaxed text-slate-600 dark:text-slate-300" x-text="toast.pesan"></p>
            </div>
            <button type="button" @click="toast.show = false" aria-label="Tutup notifikasi" class="text-slate-400 transition hover:text-slate-600 dark:hover:text-slate-200">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>
    </div>
</div>

<script>
    function uploadNilaiTugas(config) {
        const cfg = config || {};
        return {
            config: cfg,
            urls: cfg.urls || {},
            csrf: cfg.csrf || '',
            open: false,
            tab: 'kelas',
            adminJenjang: cfg.adminJenjang || null,
            konteks: null,
            memuatKonteks: false,
            konteksError: '',
            form: { jenjang: '', kelas: '', mapel_id: '', tugas_id: '' },
            skala: cfg.skala || [],
            formTugasBaru: { open: false, nama: '', menyimpan: false, error: '' },

            // File & preview
            dragOver: false,
            file: null,
            fileName: '',
            fileSize: 0,
            uploadProgress: 0,
            previewLoading: false,
            uploadError: '',
            preview: null,
            hanyaError: false,
            tampilSemua: false,
            skipErrors: false,
            skipTerkonfirmasi: false,
            konfirmasiSkip: false,
            modeTimpa: 'timpa',

            // Template
            templateMeta: null,
            _metaSeq: 0,

            // Per santri
            santriList: [],
            memuatSantri: false,
            _santriSeq: 0,
            santriQuery: '',
            showSuggest: false,
            editRows: [],

            // Proses & dialog
            menyimpan: false,
            simpanProgress: 0,
            pesanError: '',
            konfirmasiTutup: false,
            konfirmasiTerbit: false,
            toast: { show: false, tipe: 'success', judul: '', pesan: '' },
            _toastTimer: null,

            /* ------------------------------------------------ Getter konteks */
            get jenjangOptions() { return (this.konteks && this.konteks.jenjang) || []; },
            get kelasOptions() {
                if (!this.konteks || !this.konteks.kelas) return [];
                return this.konteks.kelas[this.form.jenjang] || [];
            },
            get mapelOptions() {
                if (!this.konteks || !this.konteks.mapel) return [];
                return this.konteks.mapel[this.form.jenjang] || [];
            },
            get tugasOptions() {
                if (!this.konteks || !Array.isArray(this.konteks.tugas)) return [];
                return this.konteks.tugas.filter(t =>
                    String(t.mata_pelajaran_id) === String(this.form.mapel_id) &&
                    (!this.form.jenjang || t.jenjang === this.form.jenjang)
                );
            },
            get selectedJenjang() { return this.jenjangOptions.find(j => j.slug === this.form.jenjang) || null; },
            get selectedKelas() { return this.kelasOptions.find(k => k.nama === this.form.kelas) || null; },
            get selectedMapel() { return this.mapelOptions.find(m => String(m.id) === String(this.form.mapel_id)) || null; },
            get selectedTugas() { return this.tugasOptions.find(t => String(t.id) === String(this.form.tugas_id)) || null; },
            get kelasBadge() { return this.selectedKelas ? (this.selectedKelas.jumlah + ' santri') : ''; },
            get jumlahSantriKelas() { return this.selectedKelas ? Number(this.selectedKelas.jumlah || 0) : 0; },
            get semuaLengkap() {
                return !!(this.form.jenjang && this.form.kelas && this.form.mapel_id && this.form.tugas_id && this.selectedTugas);
            },

            /* ------------------------------------------------ Getter template */
            get namaTemplate() {
                if (this.templateMeta && this.templateMeta.nama) return this.templateMeta.nama;
                if (!this.semuaLengkap) return '';
                const kode = (this.selectedJenjang?.kode || this.form.jenjang || '').replace(/[^A-Za-z0-9]+/g, '').toUpperCase();
                const kelas = (this.form.kelas || '').replace(/[^A-Za-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
                const mapel = (this.selectedMapel?.nama || '').replace(/[^A-Za-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
                return 'Template_Nilai_' + kode + '_' + kelas + '_' + mapel + '.xlsx';
            },
            get ukuranTemplateTeks() {
                return this.templateMeta ? this.templateMeta.ukuran : 'Menghitung ukuran...';
            },
            get templateUrl() {
                return this.urlDenganKonteks(this.urls.template, {});
            },

            /* ------------------------------------------------ Getter preview */
            get ringkasan() {
                return (this.preview && this.preview.ringkasan) || {
                    total: 0, valid: 0, error: 0, kosong: 0, belum_ada: 0, belum_ada_nama: [],
                    existing_count: 0, existing_published: 0, kelas_jumlah: 0,
                };
            },
            get barisTerfilter() {
                const rows = (this.preview && this.preview.baris) || [];
                if (this.hanyaError) return rows.filter(r => r.status === 'error');
                return rows;
            },
            get barisTampil() {
                const rows = this.barisTerfilter;
                if (this.tampilSemua) return rows;
                return rows.slice(0, 5);
            },
            get sisaBaris() {
                return Math.max(0, this.barisTerfilter.length - 5);
            },
            get infoJumlah() {
                if (this.preview && this.preview.ringkasan) return Number(this.preview.ringkasan.valid || 0);
                return this.jumlahSantriKelas;
            },
            get bisaUpload() {
                if (!this.semuaLengkap || !this.file || !this.preview || this.previewLoading || this.uploadError) return false;
                const r = this.preview.ringkasan || {};
                if (Number(r.valid || 0) < 1) return false;
                if (Number(r.error || 0) > 0 && !(this.skipErrors && this.skipTerkonfirmasi)) return false;
                return true;
            },

            /* ------------------------------------------------ Getter per santri */
            get kandidatSantri() {
                const q = this.santriQuery.trim().toLowerCase();
                if (!q) return [];
                const ada = new Set(this.editRows.map(r => r.santri_id));
                return (this.santriList || []).filter(s => {
                    if (ada.has(s.id)) return false;
                    const nama = String(s.nama || '').toLowerCase();
                    const nis = String(s.nis || '').toLowerCase();
                    return nama.includes(q) || nis.includes(q);
                }).slice(0, 8);
            },
            get bisaSimpanSantri() {
                if (!this.semuaLengkap || !this.editRows.length) return false;
                if (!this.editRows.some(r => this.barisBerubah(r))) return false;
                return this.editRows.every(r => this.barisSantriValid(r));
            },

            /* ------------------------------------------------ Siklus modal */
            init() {
                this.skala = (this.konteks && this.konteks.skala) || cfg.skala || [];
                this.$watch('modeTimpa', () => {});
            },
            async buka() {
                this.resetTransien();
                this.konteksError = '';
                this.pesanError = '';
                this.open = true;
                this.tab = 'kelas';
                this.adminJenjang = cfg.adminJenjang || null;
                const f = cfg.filter || {};
                this.form = {
                    jenjang: this.adminJenjang || f.jenjang || '',
                    kelas: '',
                    mapel_id: '',
                    tugas_id: '',
                };
                this.konteks = null;
                await this.muatKonteks();
                if (!this.open) return;
                if (!this.jenjangOptions.some(j => j.slug === this.form.jenjang)) {
                    this.form.jenjang = this.adminJenjang || '';
                }
                this.form.kelas = (f.kelas && this.kelasOptions.some(k => k.nama === f.kelas)) ? f.kelas : '';
                this.form.mapel_id = (f.mapel_id && this.mapelOptions.some(m => String(m.id) === String(f.mapel_id))) ? String(f.mapel_id) : '';
                if (!this.form.kelas) this.form.mapel_id = '';
                this.form.tugas_id = '';
                this.perbaruiMetaTemplate();
            },
            tutup() {
                if (this.menyimpan) return;
                if (this.adaPerubahanBelumDisimpan()) {
                    this.konfirmasiTutup = true;
                    return;
                }
                this.resetDanTutup();
            },
            tutupPaksa() {
                this.konfirmasiTutup = false;
                this.resetDanTutup();
            },
            resetDanTutup() {
                this.open = false;
                this.bersihkanFilePreview();
                this.resetTransien();
            },
            adaPerubahanBelumDisimpan() {
                return !!this.file || !!(this.preview && (this.preview.baris || []).length) || this.editRows.length > 0 || !!(this.formTugasBaru && this.formTugasBaru.nama);
            },
            bersihkanFilePreview() {
                this.file = null;
                this.fileName = '';
                this.fileSize = 0;
                this.uploadProgress = 0;
                this.previewLoading = false;
                this.uploadError = '';
                this.preview = null;
                this.hanyaError = false;
                this.tampilSemua = false;
                this.skipErrors = false;
                this.skipTerkonfirmasi = false;
                this.konfirmasiSkip = false;
                this.modeTimpa = 'timpa';
                this.pesanError = '';
                if (this.$refs && this.$refs.fileInput) this.$refs.fileInput.value = '';
            },
            resetTransien() {
                this.bersihkanFilePreview();
                this.santriList = [];
                this.memuatSantri = false;
                this._santriSeq++;
                this.santriQuery = '';
                this.showSuggest = false;
                this.editRows = [];
                this.formTugasBaru = { open: false, nama: '', menyimpan: false, error: '' };
                this.templateMeta = null;
                this.konfirmasiTerbit = false;
                this.konfirmasiTutup = false;
                this.dragOver = false;
                this.menyimpan = false;
                this.simpanProgress = 0;
                this.pesanError = '';
            },

            /* ------------------------------------------------ Konteks */
            async muatKonteks() {
                this.memuatKonteks = true;
                this.konteksError = '';
                try {
                    const params = new URLSearchParams({
                        tahun_ajaran: (cfg.filter && cfg.filter.tahun) || '',
                        semester: (cfg.filter && cfg.filter.semester) || '',
                    });
                    const res = await fetch(this.urls.konteks + '?' + params.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const data = await this.ambilJson(res);
                    this.konteks = {
                        jenjang: data.jenjang || [],
                        kelas: data.kelas || {},
                        mapel: data.mapel || {},
                        tugas: data.tugas || [],
                        tugas_siap: !!data.tugas_siap,
                        bisa_terbit: !!data.bisa_terbit,
                    };
                    this.adminJenjang = data.admin_jenjang || this.adminJenjang;
                    this.skala = data.skala || this.skala;
                } catch (e) {
                    this.konteks = { jenjang: [], kelas: {}, mapel: {}, tugas: [], tugas_siap: false };
                    this.konteksError = e.message || 'Gagal memuat data konteks akademik.';
                } finally {
                    this.memuatKonteks = false;
                }
            },
            pilihTab(t) {
                this.tab = t;
                this.showSuggest = false;
                if (t === 'santri' && this.semuaLengkap && !this.santriList.length && !this.memuatSantri) {
                    this.muatSantri();
                }
            },

            /* ------------------------------------------------ Perubahan dropdown */
            ubahJenjang() {
                if (this.adminJenjang) {
                    this.form.jenjang = this.adminJenjang;
                    return;
                }
                this.form.kelas = '';
                this.form.mapel_id = '';
                this.form.tugas_id = '';
                this.resetTransien();
                this.perbaruiMetaTemplate();
            },
            ubahKelas() {
                this.form.mapel_id = '';
                this.form.tugas_id = '';
                this.resetTransien();
                this.perbaruiMetaTemplate();
            },
            ubahMapel() {
                this.form.tugas_id = '';
                this.resetTransien();
                this.perbaruiMetaTemplate();
            },
            pilihTugas() {
                this.resetTransien();
                this.perbaruiMetaTemplate();
                if (this.tab === 'santri' && this.semuaLengkap) this.muatSantri();
            },

            /* ------------------------------------------------ Buat tugas baru */
            bukaFormTugas() {
                if (!this.form.mapel_id) return;
                this.formTugasBaru = { open: true, nama: '', menyimpan: false, error: '' };
                if (this.konteks && !this.konteks.tugas_siap) {
                    this.formTugasBaru.error = 'Tabel tugas belum tersedia. Jalankan migrasi terbaru terlebih dahulu.';
                }
            },
            tutupFormTugas() {
                this.formTugasBaru = { open: false, nama: '', menyimpan: false, error: '' };
            },
            async simpanTugasBaru() {
                const nama = this.formTugasBaru.nama.trim();
                if (!nama) {
                    this.formTugasBaru.error = 'Nama tugas wajib diisi.';
                    return;
                }
                if (!this.form.mapel_id) return;
                this.formTugasBaru.menyimpan = true;
                this.formTugasBaru.error = '';
                try {
                    const fd = new FormData();
                    fd.append('_token', this.csrf);
                    fd.append('jenjang', this.form.jenjang || '');
                    fd.append('mata_pelajaran_id', this.form.mapel_id);
                    fd.append('nama', nama);
                    fd.append('tahun_ajaran', (cfg.filter && cfg.filter.tahun) || '');
                    fd.append('semester', (cfg.filter && cfg.filter.semester) || '');
                    const res = await fetch(this.urls.tugas, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: fd,
                    });
                    const data = await this.ambilJson(res);
                    if (!data.tugas) throw new Error('Respons server tidak lengkap.');
                    if (!this.konteks) this.konteks = { jenjang: [], kelas: {}, mapel: {}, tugas: [], tugas_siap: true };
                    const tugas = data.tugas;
                    const list = (this.konteks.tugas || []).filter(t => String(t.id) !== String(tugas.id));
                    list.push(tugas);
                    this.konteks.tugas = list;
                    this.formTugasBaru = { open: false, nama: '', menyimpan: false, error: '' };
                    this.form.tugas_id = String(tugas.id);
                    this.bersihkanFilePreview();
                    this.templateMeta = null;
                    this.perbaruiMetaTemplate();
                    if (this.tab === 'santri') this.muatSantri();
                    this.tampilkanToast('success', 'Tugas baru dibuat', 'Nama tugas "' + tugas.nama + '" siap digunakan.');
                } catch (e) {
                    this.formTugasBaru.menyimpan = false;
                    this.formTugasBaru.error = e.message || 'Gagal membuat tugas baru.';
                }
            },

            /* ------------------------------------------------ Template */
            urlDenganKonteks(base, extra) {
                const params = new URLSearchParams({
                    jenjang: this.form.jenjang || '',
                    kelas: this.form.kelas || '',
                    mata_pelajaran_id: this.form.mapel_id || '',
                    tugas_id: this.form.tugas_id || '',
                    tahun_ajaran: (cfg.filter && cfg.filter.tahun) || '',
                    semester: (cfg.filter && cfg.filter.semester) || '',
                });
                Object.keys(extra || {}).forEach(k => params.set(k, extra[k]));
                return base + '?' + params.toString();
            },
            async perbaruiMetaTemplate() {
                const seq = ++this._metaSeq;
                this.templateMeta = null;
                if (!this.semuaLengkap) return;
                try {
                    const res = await fetch(this.urlDenganKonteks(this.urls.template, { meta: '1' }), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (seq !== this._metaSeq) return;
                    if (data && data.nama) {
                        this.templateMeta = {
                            nama: data.nama,
                            ukuran: data.ukuran || (Math.max(1, Math.round((data.bytes || 0) / 1024)) + ' KB'),
                        };
                    }
                } catch (e) { /* abaikan, nama file dihitung di klien */ }
            },

            /* ------------------------------------------------ File & preview */
            pilihFile(e) {
                const file = e.target?.files?.[0];
                if (file) this.setFile(file);
            },
            seretFile(e) {
                this.dragOver = false;
                const file = e.dataTransfer?.files?.[0];
                if (file) this.setFile(file);
            },
            validasiFileClient(file) {
                const name = String(file.name || '').toLowerCase();
                if (!name.endsWith('.xlsx') && !name.endsWith('.xls')) {
                    return 'Format file tidak didukung. Gunakan file Excel .xlsx atau .xls.';
                }
                if (file.size > 5 * 1024 * 1024) return 'Ukuran file melebihi 5 MB.';
                return '';
            },
            async setFile(file) {
                if (this.menyimpan || this.previewLoading) return;
                if (!this.semuaLengkap) {
                    this.uploadError = 'Lengkapi pilihan jenjang, kelas, mata pelajaran, dan nama tugas terlebih dahulu.';
                    if (this.$refs && this.$refs.fileInput) this.$refs.fileInput.value = '';
                    return;
                }
                const err = this.validasiFileClient(file);
                if (err) {
                    this.bersihkanFilePreview();
                    this.uploadError = err;
                    return;
                }

                this.bersihkanFilePreview();
                this.file = file;
                this.fileName = file.name || 'file.xlsx';
                this.fileSize = file.size || 0;
                this.uploadProgress = 20;
                this.previewLoading = true;

                try {
                    const fd = new FormData();
                    fd.append('_token', this.csrf);
                    fd.append('file', file);
                    fd.append('jenjang', this.form.jenjang || '');
                    fd.append('kelas', this.form.kelas || '');
                    fd.append('mata_pelajaran_id', this.form.mapel_id || '');
                    fd.append('tugas_id', this.form.tugas_id || '');
                    fd.append('tahun_ajaran', (cfg.filter && cfg.filter.tahun) || '');
                    fd.append('semester', (cfg.filter && cfg.filter.semester) || '');

                    setTimeout(() => { if (this.file === file && this.previewLoading) this.uploadProgress = Math.max(this.uploadProgress, 55); }, 150);
                    const res = await fetch(this.urls.preview, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: fd,
                    });
                    this.uploadProgress = 80;
                    const data = await this.ambilJson(res);
                    if (this.file !== file) return;
                    this.preview = data;
                    this.uploadProgress = 100;
                } catch (e) {
                    if (this.file !== file) return;
                    this.uploadError = e.message || 'Gagal membaca file Excel.';
                    this.preview = null;
                    this.uploadProgress = 0;
                } finally {
                    if (this.file === file) this.previewLoading = false;
                }
            },
            hapusFile() {
                if (this.menyimpan) return;
                this.bersihkanFilePreview();
            },
            toggleHanyaError() {
                if (this.ringkasan.error === 0) return;
                this.hanyaError = !this.hanyaError;
                this.tampilSemua = false;
            },
            toggleLewatiError() {
                if (this.skipErrors) {
                    this.skipErrors = false;
                    this.skipTerkonfirmasi = false;
                    this.konfirmasiSkip = false;
                    return;
                }
                if (this.ringkasan.error > 0) {
                    this.konfirmasiSkip = true;
                    return;
                }
                this.skipErrors = true;
                this.skipTerkonfirmasi = true;
            },
            konfirmasiSkipYa() {
                this.skipErrors = true;
                this.skipTerkonfirmasi = true;
                this.konfirmasiSkip = false;
            },

            /* ------------------------------------------------ Santri per-santri */
            async muatSantri() {
                if (!this.semuaLengkap) {
                    this.santriList = [];
                    return;
                }
                const seq = ++this._santriSeq;
                this.memuatSantri = true;
                try {
                    const params = new URLSearchParams({
                        jenjang: this.form.jenjang || '',
                        kelas: this.form.kelas || '',
                        mata_pelajaran_id: this.form.mapel_id || '',
                        tugas_id: this.form.tugas_id || '',
                        tahun_ajaran: (cfg.filter && cfg.filter.tahun) || '',
                        semester: (cfg.filter && cfg.filter.semester) || '',
                    });
                    const res = await fetch(this.urls.santri + '?' + params.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const data = await this.ambilJson(res);
                    if (seq !== this._santriSeq) return;
                    this.santriList = data.santri || [];
                    if (data.skala) this.skala = data.skala;
                } catch (e) {
                    if (seq !== this._santriSeq) return;
                    this.santriList = [];
                    this.tampilkanToast('error', 'Gagal memuat santri', e.message || 'Coba lagi beberapa saat.');
                } finally {
                    if (seq === this._santriSeq) this.memuatSantri = false;
                }
            },
            pilihSantri(s) {
                if (this.editRows.some(r => r.santri_id === s.id)) return;
                this.editRows.push({
                    santri_id: s.id,
                    nama: s.nama,
                    nis: s.nis,
                    inisial: s.inisial || this.inisial(s.nama),
                    foto_url: s.foto_url || null,
                    old_nilai: (s.nilai_lama === undefined) ? null : s.nilai_lama,
                    old_label: s.nilai_lama_label || '-',
                    old_status: s.status_lama || null,
                    nilai_baru: '',
                    alasan: '',
                });
                this.santriQuery = '';
                this.showSuggest = false;
            },
            hapusSantri(idx) {
                if (this.menyimpan) return;
                this.editRows.splice(idx, 1);
            },
            nilaiAngka(v) {
                if (v === null || v === undefined) return null;
                const teks = String(v).trim().replace(',', '.');
                if (teks === '') return null;
                if (!/^-?\d+(\.\d+)?$/.test(teks)) return null;
                const n = Number(teks);
                return Number.isNaN(n) ? null : n;
            },
            nilaiValid(v) {
                const n = this.nilaiAngka(v);
                return n !== null && n >= 0 && n <= 100;
            },
            barisBerubah(row) {
                const baru = this.nilaiAngka(row.nilai_baru);
                if (baru === null || baru < 0 || baru > 100) return false;
                if (row.old_nilai === null || row.old_nilai === undefined) return true;
                return Math.abs(Number(row.old_nilai) - baru) > 0.0001;
            },
            alasanWajib(row) {
                return row.old_status === 'published' && this.barisBerubah(row);
            },
            barisSantriValid(row) {
                if (!this.nilaiValid(row.nilai_baru)) return false;
                if (this.alasanWajib(row) && !String(row.alasan || '').trim()) return false;
                return true;
            },
            keteranganUntuk(nilai) {
                if (!this.nilaiValid(nilai)) return { label: '-', warna: 'slate' };
                const n = Number(this.nilaiAngka(nilai));
                const skala = this.skala || [];
                for (const band of skala) {
                    if (n >= Number(band.min)) return { label: band.label, warna: band.warna };
                }
                const last = skala.length ? skala[skala.length - 1] : null;
                return last ? { label: last.label, warna: last.warna } : { label: '-', warna: 'slate' };
            },

            /* ------------------------------------------------ Simpan */
            simpanDraft() {
                if (this.menyimpan) return;
                if (this.tab === 'kelas') {
                    if (!this.bisaUpload) return;
                    this.jalankanImport('draft');
                } else {
                    if (!this.bisaSimpanSantri) return;
                    this.simpanPerSantri('draft');
                }
            },
            mintaTerbit() {
                if (this.menyimpan || !this.bisaUpload) return;
                this.konfirmasiTerbit = true;
            },
            konfirmasiTerbitYa() {
                this.konfirmasiTerbit = false;
                if (!this.bisaUpload) return;
                this.jalankanImport('published');
            },
            async jalankanImport(status) {
                if (this.menyimpan || !this.file || !this.bisaUpload) return;
                this.menyimpan = true;
                this.simpanProgress = 20;
                this.pesanError = '';
                try {
                    const fd = new FormData();
                    fd.append('_token', this.csrf);
                    fd.append('file', this.file);
                    fd.append('jenjang', this.form.jenjang || '');
                    fd.append('kelas', this.form.kelas || '');
                    fd.append('mata_pelajaran_id', this.form.mapel_id || '');
                    fd.append('tugas_id', this.form.tugas_id || '');
                    fd.append('tahun_ajaran', (cfg.filter && cfg.filter.tahun) || '');
                    fd.append('semester', (cfg.filter && cfg.filter.semester) || '');
                    fd.append('mode', this.modeTimpa);
                    fd.append('status', status);
                    fd.append('skip_errors', this.skipErrors && this.skipTerkonfirmasi ? '1' : '0');

                    setTimeout(() => { if (this.menyimpan) this.simpanProgress = Math.max(this.simpanProgress, 55); }, 180);
                    const res = await fetch(this.urls.import, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: fd,
                    });
                    this.simpanProgress = 85;
                    const data = await this.ambilJson(res);
                    this.simpanProgress = 100;
                    this.menyimpan = false;
                    const pesan = data.message || ((data.disimpan || 0) + ' nilai berhasil disimpan, ' + (data.dilewati || 0) + ' dilewati');
                    this.tampilkanToast('success', status === 'published' ? 'Nilai berhasil diterbitkan' : 'Draft tersimpan', pesan);
                    this.open = false;
                    this.resetTransien();
                    window.dispatchEvent(new CustomEvent('nilai-tugas-diperbarui', { detail: data }));
                } catch (e) {
                    this.menyimpan = false;
                    this.simpanProgress = 0;
                    this.pesanError = e.message || 'Gagal menyimpan nilai. Silakan coba lagi.';
                }
            },
            async simpanPerSantri(mode) {
                if (this.menyimpan || !this.bisaSimpanSantri) return;
                this.menyimpan = true;
                this.simpanProgress = 20;
                this.pesanError = '';
                try {
                    const items = this.editRows
                        .filter(r => this.nilaiValid(r.nilai_baru))
                        .map(r => ({
                            santri_id: r.santri_id,
                            nilai: String(r.nilai_baru).replace(',', '.'),
                            alasan: String(r.alasan || '').trim(),
                        }));

                    const fd = new FormData();
                    fd.append('_token', this.csrf);
                    fd.append('jenjang', this.form.jenjang || '');
                    fd.append('kelas', this.form.kelas || '');
                    fd.append('mata_pelajaran_id', this.form.mapel_id || '');
                    fd.append('tugas_id', this.form.tugas_id || '');
                    fd.append('tahun_ajaran', (cfg.filter && cfg.filter.tahun) || '');
                    fd.append('semester', (cfg.filter && cfg.filter.semester) || '');
                    fd.append('mode', mode);
                    fd.append('items', JSON.stringify(items));

                    setTimeout(() => { if (this.menyimpan) this.simpanProgress = Math.max(this.simpanProgress, 55); }, 180);
                    const res = await fetch(this.urls.simpanSantri, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: fd,
                    });
                    this.simpanProgress = 85;
                    const data = await this.ambilJson(res);
                    this.simpanProgress = 100;
                    this.menyimpan = false;
                    const pesan = data.message || ((data.disimpan || 0) + ' nilai berhasil disimpan, ' + (data.dilewati || 0) + ' dilewati');
                    this.tampilkanToast('success', 'Perubahan nilai tersimpan', pesan);
                    this.open = false;
                    this.resetTransien();
                    window.dispatchEvent(new CustomEvent('nilai-tugas-diperbarui', { detail: data }));
                } catch (e) {
                    this.menyimpan = false;
                    this.simpanProgress = 0;
                    this.pesanError = e.message || 'Gagal menyimpan perubahan nilai. Silakan coba lagi.';
                }
            },

            /* ------------------------------------------------ Utilitas */
            async ambilJson(res) {
                let data = {};
                try { data = await res.json(); } catch (e) { data = {}; }
                if (!res.ok) {
                    let msg = data.message || '';
                    if (data.errors && typeof data.errors === 'object') {
                        const first = Object.values(data.errors)[0];
                        if (Array.isArray(first) && first.length) msg = first[0];
                    }
                    if (!msg && res.status === 419) msg = 'Sesi Anda telah berakhir. Muat ulang halaman lalu coba lagi.';
                    if (!msg && res.status === 403) msg = 'Anda tidak memiliki izin untuk tindakan ini.';
                    if (!msg) msg = 'Terjadi kesalahan pada server (' + res.status + ').';
                    throw new Error(msg);
                }
                return data;
            },
            tampilkanToast(tipe, judul, pesan) {
                this.toast = { show: true, tipe: tipe, judul: judul, pesan: pesan };
                if (this._toastTimer) clearTimeout(this._toastTimer);
                this._toastTimer = setTimeout(() => { this.toast.show = false; }, 7000);
            },
            kelasKeterangan(warna) {
                const w = String(warna || '').toLowerCase();
                if (w.includes('lime') || w.includes('lightgreen') || w.includes('muda')) return 'bg-lime-100 text-lime-700 dark:bg-lime-500/20 dark:text-lime-300';
                if (w.includes('emerald') || w.includes('green') || w.includes('hijau')) return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300';
                if (w.includes('amber') || w.includes('yellow') || w.includes('kuning')) return 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300';
                if (w.includes('rose') || w.includes('red') || w.includes('pink') || w.includes('merah')) return 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300';
                return 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300';
            },
            formatBytes(bytes) {
                if (!bytes) return '0 KB';
                if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(bytes < 10240 ? 1 : 0).replace('.', ',') + ' KB';
                return (bytes / (1024 * 1024)).toFixed(2).replace('.', ',') + ' MB';
            },
            inisial(name) {
                return String(name || '').trim().split(/\s+/).slice(0, 2).map(p => (p[0] || '').toUpperCase()).join('') || 'S';
            },
        };
    }
</script>
