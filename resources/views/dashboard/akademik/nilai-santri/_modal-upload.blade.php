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
            'kembali' => route('admin.akademik.nilai-tugas.index', array_filter([
                'tahun_ajaran' => $filter['tahun'] ?? '',
                'semester' => $filter['semester'] ?? '',
                'jenjang' => $filter['jenjang'] ?? '',
                'kelas' => $filter['kelas'] ?? '',
                'mata_pelajaran_id' => $filter['mapel_id'] ?? '',
            ], fn ($v) => $v !== '' && $v !== null)),
        ],
        'skala' => \App\Support\Akademik::skalaNilai(),
    ];
@endphp

<div x-data="uploadNilaiTugas(@js($uploadConfig))"
    @beforeunload.window="if (adaPerubahanBelumDisimpan() && !menyimpan) { $event.preventDefault(); $event.returnValue = ''; }">

    {{-- ===================================================== KARTU HALAMAN ===================================================== --}}
    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">

        {{-- HEADER --}}
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div class="flex items-start gap-3">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                </span>
                <div class="min-w-0">
                    <h2 id="judul-upload-nilai" class="text-lg font-black tracking-tight text-slate-900 dark:text-white">Form Upload Nilai Tugas</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Pilih metode upload, lengkapi konteks nilai, lalu simpan sebagai draft atau terbitkan.</p>
                </div>
            </div>
            <span class="inline-flex w-fit shrink-0 items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                <i class="fa-solid fa-lock text-[9px]"></i> Halaman upload
            </span>
        </div>

        {{-- TABS METODE (kartu besar agar perbedaan jelas) --}}
        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" role="tablist" aria-label="Metode upload nilai">
                <button type="button" role="tab" :aria-selected="tab === 'kelas'" @click="pilihTab('kelas')"
                    :class="tab === 'kelas' ? 'border-[#0F5C43] bg-emerald-50/80 ring-2 ring-[#0F5C43]/15 dark:border-emerald-400 dark:bg-emerald-500/10' : 'border-slate-200 bg-white hover:border-emerald-200 hover:bg-emerald-50/40 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-emerald-500/30 dark:hover:bg-emerald-500/5'"
                    class="flex items-start gap-3 rounded-2xl border p-4 text-left transition">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl transition"
                        :class="tab === 'kelas' ? 'bg-[#0F5C43] text-white' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'">
                        <i class="fa-solid fa-file-arrow-up text-base"></i>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center justify-between gap-2">
                            <span class="text-sm font-black text-slate-900 dark:text-white">Upload File per Kelas</span>
                            <i class="fa-solid fa-circle-check text-emerald-600 dark:text-emerald-300" x-show="tab === 'kelas'"></i>
                        </span>
                        <span class="mt-1 block text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">Impor nilai seluruh santri satu kelas sekaligus dari file Excel/PDF.</span>
                        <span class="mt-2 inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-[10px] font-bold"
                            :class="tab === 'kelas' ? 'bg-[#0F5C43] text-white' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'">
                            <i class="fa-solid fa-layer-group text-[9px]"></i> 1 file untuk banyak santri
                        </span>
                    </span>
                </button>

                <button type="button" role="tab" :aria-selected="tab === 'santri'" @click="pilihTab('santri')"
                    :class="tab === 'santri' ? 'border-amber-500 bg-amber-50/80 ring-2 ring-amber-500/15 dark:border-amber-400 dark:bg-amber-500/10' : 'border-slate-200 bg-white hover:border-amber-200 hover:bg-amber-50/40 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-amber-500/30 dark:hover:bg-amber-500/5'"
                    class="flex items-start gap-3 rounded-2xl border p-4 text-left transition">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl transition"
                        :class="tab === 'santri' ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'">
                        <i class="fa-solid fa-user-pen text-base"></i>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center justify-between gap-2">
                            <span class="text-sm font-black text-slate-900 dark:text-white">Upload PDF/Excel per Santri</span>
                            <i class="fa-solid fa-circle-check text-amber-600 dark:text-amber-300" x-show="tab === 'santri'"></i>
                        </span>
                        <span class="mt-1 block text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">Pilih satu santri, unggah file PDF/Excel nilai tugasnya, pratinjau, lalu simpan agar tampil di akun wali santri.</span>
                        <span class="mt-2 inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-[10px] font-bold"
                            :class="tab === 'santri' ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'">
                            <i class="fa-solid fa-file-upload text-[9px]"></i> 1 file untuk 1 santri
                        </span>
                    </span>
                </button>
            </div>
        </div>

        {{-- BODY --}}
        <div class="px-5 py-5 sm:px-6">

            {{-- BANNER SUKSES --}}
            <div x-show="hasilSukses" x-cloak class="mb-4 flex flex-col gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                        <i class="fa-solid fa-circle-check"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-black text-slate-900 dark:text-white" x-text="hasilSukses?.judul"></p>
                        <p class="mt-0.5 text-[11px] font-medium leading-relaxed text-slate-600 dark:text-slate-300" x-text="hasilSukses?.pesan"></p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <button type="button" @click="hasilSukses = null"
                        class="rounded-xl border border-emerald-200 bg-white px-3 py-2 text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300 dark:hover:bg-emerald-500/10">Tutup</button>
                    <a :href="urls.kembali"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#0F5C43] px-3 py-2 text-[11px] font-bold text-white transition hover:bg-emerald-800">
                        Lihat Daftar Nilai <i class="fa-solid fa-arrow-right text-[9px]"></i>
                    </a>
                </div>
            </div>

            <div x-show="konteksError" class="mb-4 flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-[11px] font-semibold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                <span x-text="konteksError"></span>
            </div>

            {{-- KONTEKS BERSAMA (dipakai oleh kedua metode) --}}
            <div class="mb-5 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-800/40">
                <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Konteks Nilai</p>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Tentukan jenjang, kelas, mata pelajaran, dan nama tugas. Pilihan ini berlaku untuk kedua metode.</p>
                    </div>
                    <span class="inline-flex w-fit shrink-0 items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-[10px] font-bold text-slate-500 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:ring-slate-700">
                        <i class="fa-solid fa-share-nodes text-[9px]"></i> Dipakai bersama
                    </span>
                </div>
                @include('dashboard.akademik.nilai-santri._modal-upload-dropdowns')
            </div>

            {{-- ============================================ TAB: PER KELAS ============================================ --}}
            <div x-show="tab === 'kelas'" class="space-y-5">

                <div class="flex flex-col gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 dark:border-emerald-500/20 dark:bg-emerald-500/10 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white text-emerald-700 shadow-sm ring-1 ring-emerald-100 dark:bg-slate-900 dark:text-emerald-300 dark:ring-emerald-500/20">
                            <i class="fa-solid fa-file-excel"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-black text-slate-900 dark:text-white">Upload File per Kelas — isi nilai banyak santri sekaligus</p>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">Unduh template sesuai kelas &amp; tugas, isi nilai seluruh santri di file Excel/PDF, lalu unggah. Sistem membaca dan memvalidasi setiap baris sebelum disimpan.</p>
                        </div>
                    </div>
                    <span class="inline-flex w-fit shrink-0 items-center gap-1.5 rounded-full bg-[#0F5C43] px-2.5 py-1 text-[10px] font-bold text-white">
                        <i class="fa-solid fa-cloud-arrow-up text-[9px]"></i> Excel / PDF
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">

                    {{-- KOLOM KIRI --}}
                    <div class="min-w-0 space-y-5 lg:col-span-8">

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
                            <input type="file" x-ref="fileInput" accept=".xlsx,.xls,.pdf" class="hidden" @change="pilihFile($event)">

                            <div class="relative rounded-2xl border-2 border-dashed p-5 transition"
                                :class="[dragOver ? 'border-emerald-600 bg-emerald-100/70 dark:border-emerald-400 dark:bg-emerald-500/15' : 'border-emerald-300 bg-emerald-50/40 hover:border-emerald-400 dark:border-emerald-500/30 dark:bg-emerald-500/5', file ? '' : 'cursor-pointer']"
                                @dragover.prevent="dragOver = true"
                                @dragleave.prevent="dragOver = false"
                                @drop.prevent="seretFile($event)"
                                @click="if (!file) $refs.fileInput.click()">

                                {{-- Belum ada file --}}
                                <template x-if="!file">
                                    <div class="pointer-events-none text-center">
                                        <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-white text-emerald-600 shadow-sm ring-1 ring-emerald-100 dark:bg-slate-900 dark:ring-emerald-500/20">
                                            <i class="fa-solid fa-cloud-arrow-up text-lg"></i>
                                        </div>
                                        <p class="mt-3 text-sm font-bold text-slate-800 dark:text-slate-100">Seret &amp; Letakkan File Excel atau PDF di sini</p>
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">atau klik untuk memilih file dari perangkat Anda</p>
                                        <span class="mt-3 inline-flex rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                                            Format didukung: .xlsx, .xls, .pdf &bull; Maks. 5 MB
                                        </span>
                                    </div>
                                </template>

                                {{-- File sudah dipilih --}}
                                <template x-if="file">
                                    <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-700 dark:bg-slate-900" @click.stop>
                                        <div class="flex flex-wrap items-center justify-between gap-3">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl"
                                                    :class="filePdf ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'">
                                                    <i class="fa-solid" :class="filePdf ? 'fa-file-pdf' : 'fa-file-excel'"></i>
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
                                    <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">Membaca dan memvalidasi file Excel/PDF...</p>
                                </div>
                            </template>

                            {{-- Kosong --}}
                            <template x-if="!previewLoading && !preview">
                                <div class="px-4 py-10 text-center">
                                    <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                        <i class="fa-regular fa-file-lines"></i>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-slate-700 dark:text-slate-200">Unggah file untuk melihat preview</p>
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Preview membaca kolom NIS, Nama Santri, dan Nilai Tugas dari file Excel atau PDF.</p>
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
                                    <i class="fa-solid fa-file-upload"></i>
                                </div>
                                <div>
                                    <h4 class="text-sm font-black text-slate-900 dark:text-white">Upload PDF/Excel per Santri</h4>
                                    <p class="mt-1 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">Khusus 1 santri — unggah file nilai tugas mingguan untuk satu santri.</p>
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
                                    <span class="text-slate-500 dark:text-slate-400">Nilai tugas</span>
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 font-bold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">92</span>
                                </div>
                                <p class="mt-3 text-[10px] leading-relaxed text-slate-400">Nilai yang diterbitkan tampil di akun wali santri.</p>
                            </div>

                            <div class="mt-4 rounded-2xl border border-emerald-100 bg-emerald-50 px-3 py-3 text-[11px] leading-relaxed text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-200">
                                <div class="flex items-start gap-2">
                                    <i class="fa-solid fa-file-arrow-up mt-0.5"></i>
                                    <p>Gunakan tab ini untuk upload nilai tugas mingguan 1 santri.</p>
                                </div>
                            </div>

                            <button type="button" @click="pilihTab('santri')"
                                class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-emerald-300 bg-white px-4 py-2.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300 dark:hover:bg-emerald-500/10">
                                <i class="fa-solid fa-file-upload text-[11px]"></i> Buka Upload PDF/Excel per Santri
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ============================================ TAB: PER SANTRI ============================================ --}}
            <div x-show="tab === 'santri'" class="space-y-5">

                <div class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 px-4 py-3 dark:border-amber-500/20 dark:bg-amber-500/10 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white text-amber-700 shadow-sm ring-1 ring-amber-100 dark:bg-slate-900 dark:text-amber-300 dark:ring-amber-500/20">
                            <i class="fa-solid fa-user-pen"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-black text-slate-900 dark:text-white">Upload PDF/Excel Khusus 1 Santri — nilai tugas mingguan</p>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">Pilih satu santri dari data kelas, unggah file PDF/Excel berisi nilai tugas mingguan santri tersebut, cek pratinjau, lalu simpan atau terbitkan. Nilai yang diterbitkan akan tampil di akun wali santri.</p>
                        </div>
                    </div>
                    <span class="inline-flex w-fit shrink-0 items-center gap-1.5 rounded-full bg-amber-500 px-2.5 py-1 text-[10px] font-bold text-white">
                        <i class="fa-solid fa-file-upload text-[9px]"></i> PDF / Excel
                    </span>
                </div>

                {{-- TUJUAN PENYIMPANAN --}}
                <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 dark:border-amber-500/20 dark:bg-amber-500/5">
                    <div class="flex items-start gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                            <i class="fa-solid fa-map-location-dot"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-black text-slate-900 dark:text-white">Tujuan Penyimpanan Nilai</p>
                            <template x-if="semuaLengkap">
                                <div class="mt-1 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">
                                    <p>Nilai yang Anda input akan dikirim ke data nilai tugas santri di:</p>
                                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center gap-1 rounded-lg bg-white px-2 py-1 text-[10px] font-bold text-slate-700 ring-1 ring-amber-200 dark:bg-slate-900 dark:text-slate-200 dark:ring-amber-500/20">
                                            <i class="fa-solid fa-school text-[9px] text-amber-600"></i>
                                            <span x-text="'Kelas ' + labelKelasAktif"></span>
                                        </span>
                                        <span class="inline-flex items-center gap-1 rounded-lg bg-white px-2 py-1 text-[10px] font-bold text-slate-700 ring-1 ring-amber-200 dark:bg-slate-900 dark:text-slate-200 dark:ring-amber-500/20">
                                            <i class="fa-solid fa-book text-[9px] text-amber-600"></i>
                                            <span x-text="selectedMapel?.nama || '-'"></span>
                                        </span>
                                        <span class="inline-flex items-center gap-1 rounded-lg bg-white px-2 py-1 text-[10px] font-bold text-slate-700 ring-1 ring-amber-200 dark:bg-slate-900 dark:text-slate-200 dark:ring-amber-500/20">
                                            <i class="fa-solid fa-file-lines text-[9px] text-amber-600"></i>
                                            <span x-text="selectedTugas?.nama || '-'"></span>
                                        </span>
                                        <span class="inline-flex items-center gap-1 rounded-lg bg-white px-2 py-1 text-[10px] font-semibold text-slate-500 ring-1 ring-amber-200 dark:bg-slate-900 dark:text-slate-300 dark:ring-amber-500/20">
                                            <i class="fa-solid fa-calendar-days text-[9px]"></i>
                                            <span x-text="'TA ' + tahunAktif + ' • Semester ' + semesterAktif"></span>
                                        </span>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!semuaLengkap">
                                <p class="mt-1 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">
                                    Lengkapi pilihan <span class="font-bold">Konteks Nilai</span> di atas (jenjang, kelas, mata pelajaran, nama tugas) agar daftar santri dan tujuan penyimpanan nilai muncul.
                                </p>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900/40">
                    {{-- TAHAP 1: PILIH SATU SANTRI --}}
                    <div x-show="!santriTerpilih">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <p class="text-sm font-bold text-slate-800 dark:text-slate-100">1. Pilih 1 Santri dari Data Kelas</p>
                                <p x-show="semuaLengkap" class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                    <span x-text="'Menampilkan ' + santriTersedia.length + ' dari ' + santriList.length + ' santri di kelas ' + labelKelasAktif + '.'"></span>
                                </p>
                                <p x-show="!semuaLengkap" class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Pilih konteks nilai di atas terlebih dahulu untuk memuat data santri.</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span x-show="memuatSantri" class="inline-flex items-center gap-1.5 text-[10px] font-semibold text-amber-700 dark:text-amber-300">
                                    <i class="fa-solid fa-spinner fa-spin"></i> Memuat santri...
                                </span>
                                <button type="button" x-show="semuaLengkap" @click="muatSantri()" :disabled="memuatSantri"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                                    <i class="fa-solid fa-rotate text-[9px]" :class="memuatSantri ? 'animate-spin' : ''"></i> Muat ulang
                                </button>
                            </div>
                        </div>

                        <div class="relative mt-3">
                            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                            <input type="text" x-model="santriQuery"
                                :disabled="!semuaLengkap || memuatSantri"
                                :placeholder="semuaLengkap ? 'Filter nama atau NIS santri di kelas ini...' : 'Lengkapi pilihan konteks terlebih dahulu'"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 pl-9 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:disabled:bg-slate-800/60">
                        </div>

                        <p x-show="santriError" x-cloak class="mt-2 flex items-start gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-semibold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                            <i class="fa-solid fa-circle-exclamation mt-0.5"></i><span x-text="santriError"></span>
                        </p>

                        <div class="mt-3">
                            <template x-if="!semuaLengkap">
                                <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-6 text-center dark:border-slate-700">
                                    <div class="mx-auto grid h-11 w-11 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                        <i class="fa-solid fa-users"></i>
                                    </div>
                                    <p class="mt-3 text-xs font-semibold text-slate-600 dark:text-slate-300">Data santri belum dapat dimuat</p>
                                    <p class="mt-1 text-[11px] text-slate-400">Lengkapi jenjang, kelas, mata pelajaran, dan nama tugas di bagian Konteks Nilai.</p>
                                </div>
                            </template>

                            <template x-if="semuaLengkap && memuatSantri">
                                <div class="flex flex-col items-center gap-2 rounded-2xl border border-slate-200 px-4 py-8 text-center dark:border-slate-700">
                                    <i class="fa-solid fa-spinner fa-spin text-lg text-amber-600"></i>
                                    <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">Memuat data santri kelas...</p>
                                </div>
                            </template>

                            <template x-if="semuaLengkap && !memuatSantri">
                                <div>
                                    <template x-if="santriTersedia.length === 0">
                                        <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-6 text-center dark:border-slate-700">
                                            <div class="mx-auto grid h-11 w-11 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                                <i class="fa-solid fa-user-slash"></i>
                                            </div>
                                            <p class="mt-3 text-xs font-semibold text-slate-600 dark:text-slate-300"
                                                x-text="santriList.length === 0 ? 'Belum ada data santri di kelas ini.' : 'Tidak ada santri yang cocok dengan pencarian.'"></p>
                                            <p class="mt-1 text-[11px] text-slate-400" x-show="santriList.length > 0">Kosongkan filter pencarian atau klik &quot;Muat ulang&quot; untuk memuat data terbaru.</p>
                                        </div>
                                    </template>

                                    <div x-show="santriTersedia.length > 0" class="max-h-72 overflow-y-auto rounded-2xl border border-slate-200 dark:border-slate-700">
                                        <template x-for="s in santriTersedia" :key="'list-' + s.id">
                                            <button type="button" @click="pilihSantri(s)"
                                                class="flex w-full items-center justify-between gap-3 border-b border-slate-100 px-3 py-2.5 text-left transition last:border-b-0 hover:bg-amber-50/70 dark:border-slate-800 dark:hover:bg-amber-500/10">
                                                <div class="flex min-w-0 items-center gap-2.5">
                                                    <template x-if="s.foto_url">
                                                        <img :src="s.foto_url" alt="" class="h-8 w-8 rounded-full object-cover">
                                                    </template>
                                                    <template x-if="!s.foto_url">
                                                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-amber-100 text-[10px] font-black text-amber-700 dark:bg-amber-500/20 dark:text-amber-300" x-text="s.inisial"></span>
                                                    </template>
                                                    <div class="min-w-0">
                                                        <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-100" x-text="s.nama"></p>
                                                        <p class="flex flex-wrap items-center gap-x-1.5 text-[10px] text-slate-500 dark:text-slate-400">
                                                            <span x-text="'NIS ' + (s.nis || '-')"></span>
                                                            <span>&bull;</span>
                                                            <span x-text="'Kelas ' + (s.kelas_label || s.kelas || '-')"></span>
                                                            <span>&bull;</span>
                                                            <span :class="s.nilai_lama !== null && s.nilai_lama !== undefined ? 'font-semibold text-emerald-700 dark:text-emerald-300' : 'text-slate-400'"
                                                                x-text="s.nilai_lama !== null && s.nilai_lama !== undefined ? 'Nilai lama ' + s.nilai_lama_label : 'Belum ada nilai'"></span>
                                                        </p>
                                                    </div>
                                                </div>
                                                <span class="shrink-0 rounded-lg bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-700 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20">Pilih</span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- TAHAP 2: SANTRI TERPILIH + UPLOAD --}}
                    <template x-if="santriTerpilih">
                        <div class="space-y-4">

                            {{-- SANTRI TERPILIH --}}
                            <div class="rounded-2xl border border-amber-200 bg-amber-50/50 p-4 dark:border-amber-500/20 dark:bg-amber-500/5">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <template x-if="santriTerpilih.foto_url">
                                            <img :src="santriTerpilih.foto_url" alt="" class="h-11 w-11 rounded-full object-cover ring-2 ring-white dark:ring-slate-800">
                                        </template>
                                        <template x-if="!santriTerpilih.foto_url">
                                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-amber-100 text-xs font-black text-amber-700 dark:bg-amber-500/20 dark:text-amber-300" x-text="santriTerpilih.inisial"></span>
                                        </template>
                                        <div class="min-w-0">
                                            <p class="text-[10px] font-black uppercase tracking-wider text-amber-700 dark:text-amber-300">Santri Terpilih</p>
                                            <p class="truncate text-sm font-black text-slate-900 dark:text-white" x-text="santriTerpilih.nama"></p>
                                            <p class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-[10px] text-slate-500 dark:text-slate-400">
                                                <span x-text="'NIS ' + (santriTerpilih.nis || '-')"></span>
                                                <span>&bull;</span>
                                                <span x-text="'Kelas ' + (santriTerpilih.kelas_label || santriTerpilih.kelas || '-')"></span>
                                                <span>&bull;</span>
                                                <span :class="santriTerpilih.nilai_lama !== null && santriTerpilih.nilai_lama !== undefined ? 'font-semibold text-emerald-700 dark:text-emerald-300' : 'text-slate-400'"
                                                    x-text="santriTerpilih.nilai_lama !== null && santriTerpilih.nilai_lama !== undefined ? 'Nilai lama ' + santriTerpilih.nilai_lama_label : 'Belum ada nilai'"></span>
                                            </p>
                                        </div>
                                    </div>
                                    <button type="button" @click="gantiSantri()" :disabled="menyimpan || previewLoadingSantri"
                                        class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[10px] font-bold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                                        <i class="fa-solid fa-arrow-right-arrow-left text-[9px]"></i> Ganti Santri
                                    </button>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-x-1.5 gap-y-1 rounded-xl bg-white/80 px-3 py-2 text-[10px] font-semibold text-amber-800 ring-1 ring-amber-100 dark:bg-slate-900/60 dark:text-amber-200 dark:ring-amber-500/20">
                                    <i class="fa-solid fa-location-dot"></i>
                                    <span class="font-black">Tersimpan ke:</span>
                                    <span x-text="(santriTerpilih.nama || '-') + ' (NIS ' + (santriTerpilih.nis || '-') + ')'"></span>
                                    <span>&bull;</span>
                                    <span x-text="'Kelas ' + labelKelasAktif"></span>
                                    <span>&bull;</span>
                                    <span x-text="selectedMapel?.nama || '-'"></span>
                                    <span>&bull;</span>
                                    <span x-text="selectedTugas?.nama || '-'"></span>
                                </div>
                            </div>

                            {{-- UPLOAD FILE SANTRI --}}
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900/40">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="flex min-w-0 items-start gap-3">
                                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-700 ring-1 ring-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20">
                                            <i class="fa-solid fa-file-arrow-up"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-sm font-black text-slate-900 dark:text-white">2. Upload PDF/Excel Nilai Santri</p>
                                            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                                                Unggah file nilai tugas untuk <span class="font-bold text-slate-700 dark:text-slate-200" x-text="santriTerpilih.nama"></span>.
                                                File cukup memuat baris NIS dan nilai santri terpilih.
                                            </p>
                                        </div>
                                    </div>
                                    <a :href="templateUrlSantri"
                                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-amber-300 bg-white px-3.5 py-2.5 text-[11px] font-bold text-amber-700 transition hover:bg-amber-50 dark:border-amber-500/30 dark:bg-slate-900 dark:text-amber-300 dark:hover:bg-amber-500/10">
                                        <i class="fa-solid fa-download"></i> Unduh Template Santri
                                    </a>
                                </div>

                                <div class="mt-4">
                                    <input type="file" x-ref="fileSantriInput" accept=".xlsx,.xls,.pdf" class="hidden" @change="pilihFileSantri($event)">

                                    <div class="relative rounded-2xl border-2 border-dashed p-4 transition"
                                        :class="[dragOverSantri ? 'border-amber-600 bg-amber-100/70 dark:border-amber-400 dark:bg-amber-500/15' : 'border-amber-300 bg-amber-50/40 hover:border-amber-400 dark:border-amber-500/30 dark:bg-amber-500/5', fileSantri ? '' : 'cursor-pointer']"
                                        @dragover.prevent="dragOverSantri = true"
                                        @dragleave.prevent="dragOverSantri = false"
                                        @drop.prevent="seretFileSantri($event)"
                                        @click="if (!fileSantri) $refs.fileSantriInput.click()">

                                        <template x-if="!fileSantri">
                                            <div class="pointer-events-none text-center">
                                                <div class="mx-auto grid h-10 w-10 place-items-center rounded-2xl bg-white text-amber-600 shadow-sm ring-1 ring-amber-100 dark:bg-slate-900 dark:ring-amber-500/20">
                                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                                </div>
                                                <p class="mt-2 text-xs font-bold text-slate-800 dark:text-slate-100">Seret &amp; Letakkan File PDF/Excel di sini</p>
                                                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">atau klik untuk memilih file nilai santri</p>
                                                <span class="mt-2 inline-flex rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                                                    Format: .xlsx, .xls, .pdf &bull; Maks. 5 MB
                                                </span>
                                            </div>
                                        </template>

                                        <template x-if="fileSantri">
                                            <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-700 dark:bg-slate-900" @click.stop>
                                                <div class="flex flex-wrap items-center justify-between gap-3">
                                                    <div class="flex min-w-0 items-center gap-3">
                                                        <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl"
                                                            :class="filePdfSantri ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'">
                                                            <i class="fa-solid" :class="filePdfSantri ? 'fa-file-pdf' : 'fa-file-excel'"></i>
                                                        </div>
                                                        <div class="min-w-0">
                                                            <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-100" x-text="fileNameSantri"></p>
                                                            <p class="text-[10px] text-slate-500 dark:text-slate-400" x-text="formatBytes(fileSizeSantri) + (previewLoadingSantri ? ' • Membaca file...' : (previewSantri ? ' • Selesai dibaca' : ''))"></p>
                                                        </div>
                                                    </div>
                                                    <div class="flex items-center gap-2">
                                                        <button type="button" @click.stop="$refs.fileSantriInput.value = ''; $refs.fileSantriInput.click()" :disabled="menyimpan || previewLoadingSantri"
                                                            class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-[10px] font-bold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                                                            <i class="fa-solid fa-rotate mr-1 text-[9px]"></i>Ganti file
                                                        </button>
                                                        <button type="button" @click.stop="hapusFileSantri()" :disabled="menyimpan || previewLoadingSantri"
                                                            class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 disabled:opacity-50 dark:border-rose-500/30 dark:text-rose-300 dark:hover:bg-rose-500/10">
                                                            <i class="fa-solid fa-trash mr-1 text-[9px]"></i>Hapus
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                                    <div class="h-full rounded-full bg-amber-500 transition-all duration-300" :style="'width:' + uploadProgressSantri + '%'"></div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    <p x-show="uploadErrorSantri" x-cloak class="mt-2 flex items-start gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-semibold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                                        <i class="fa-solid fa-circle-exclamation mt-0.5"></i><span x-text="uploadErrorSantri"></span>
                                    </p>

                                    <template x-if="previewLoadingSantri">
                                        <div class="mt-3 flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50/70 px-3 py-2.5 text-[11px] font-semibold text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200">
                                            <i class="fa-solid fa-spinner fa-spin"></i>
                                            Membaca dan memvalidasi file nilai santri...
                                        </div>
                                    </template>

                                    <template x-if="!previewLoadingSantri && previewSantri && barisSantriTerpilih">
                                        <div class="mt-3 rounded-2xl border p-3.5"
                                            :class="barisSantriTerpilih.status === 'valid' ? 'border-emerald-200 bg-emerald-50/50 dark:border-emerald-500/20 dark:bg-emerald-500/5' : 'border-rose-200 bg-rose-50/50 dark:border-rose-500/20 dark:bg-rose-500/5'">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <p class="text-[11px] font-black text-slate-900 dark:text-white">
                                                    <i class="fa-solid fa-table-list mr-1 text-amber-600"></i> Preview Nilai Santri
                                                </p>
                                                <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold"
                                                    :class="barisSantriTerpilih.status === 'valid' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                                                    x-text="barisSantriTerpilih.status === 'valid' ? 'Valid' : (barisSantriTerpilih.status === 'kosong' ? 'Nilai kosong' : 'Error')"></span>
                                            </div>
                                            <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                                                <div class="rounded-xl bg-white px-3 py-2 ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-700">
                                                    <p class="text-[9px] font-bold uppercase tracking-wider text-slate-400">NIS</p>
                                                    <p class="mt-0.5 text-xs font-bold text-slate-800 dark:text-slate-100" x-text="barisSantriTerpilih.nis || santriTerpilih.nis || '-'"></p>
                                                </div>
                                                <div class="rounded-xl bg-white px-3 py-2 ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-700">
                                                    <p class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Nilai Lama</p>
                                                    <p class="mt-0.5 text-xs font-bold text-slate-800 dark:text-slate-100" x-text="barisSantriTerpilih.ada_nilai ? barisSantriTerpilih.nilai_lama : '-'"></p>
                                                </div>
                                                <div class="rounded-xl bg-white px-3 py-2 ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-700">
                                                    <p class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Nilai dari File</p>
                                                    <p class="mt-0.5 text-xs font-black text-emerald-700 dark:text-emerald-300" x-text="barisSantriTerpilih.nilai_label || '-'"></p>
                                                </div>
                                                <div class="rounded-xl bg-white px-3 py-2 ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-slate-700">
                                                    <p class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Keterangan</p>
                                                    <p class="mt-0.5 text-xs font-bold text-slate-800 dark:text-slate-100" x-text="barisSantriTerpilih.keterangan?.label || '-'"></p>
                                                </div>
                                            </div>
                                            <p x-show="barisSantriTerpilih.status !== 'valid'" class="mt-2 flex items-start gap-1.5 text-[11px] font-semibold text-rose-700 dark:text-rose-300">
                                                <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                                                <span x-text="barisSantriTerpilih.pesan || 'Nilai pada file tidak valid.'"></span>
                                            </p>
                                            <p x-show="barisSantriTerpilih.status === 'valid'" class="mt-2 text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">
                                                <i class="fa-solid fa-circle-check mr-1"></i>Nilai dari file sudah dimasukkan ke kolom Nilai Tugas di bawah. Periksa kembali lalu simpan atau terbitkan.
                                            </p>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- NILAI & SIMPAN --}}
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900/40">
                                <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <p class="text-sm font-bold text-slate-800 dark:text-slate-100">3. Nilai Tugas Santri</p>
                                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Nilai dari file akan terisi otomatis dan masih bisa diperiksa sebelum disimpan.</p>
                                    </div>
                                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20">
                                        <i class="fa-solid fa-eye text-[9px]"></i> Tampil di akun wali setelah terbit
                                    </span>
                                </div>

                                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div>
                                        <p class="mb-1 text-[10px] font-bold uppercase tracking-wide text-slate-400">Nilai Lama</p>
                                        <div class="flex h-[38px] items-center rounded-xl border border-slate-200 bg-slate-50 px-3 dark:border-slate-700 dark:bg-slate-800/60">
                                            <span class="rounded-full bg-slate-200 px-2.5 py-1 text-[11px] font-bold text-slate-700 dark:bg-slate-700 dark:text-slate-200" x-text="santriTerpilih.nilai_lama !== null && santriTerpilih.nilai_lama !== undefined ? santriTerpilih.nilai_lama_label : '-'"></span>
                                            <span x-show="santriTerpilih.status_lama === 'published'" class="ml-2 text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">Sudah terbit</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Nilai Tugas <span class="text-rose-500">*</span></label>
                                        <input type="number" min="0" max="100" step="0.01" inputmode="decimal" x-model="nilaiBaruSantri"
                                            :disabled="menyimpan" placeholder="0-100"
                                            class="h-[38px] w-full rounded-xl border bg-white px-3 text-xs font-bold text-slate-800 placeholder:font-medium placeholder:text-slate-400 focus:outline-none focus:ring-2 dark:bg-slate-900 dark:text-slate-100"
                                            :class="nilaiBaruSantri === '' ? 'border-slate-200 focus:border-emerald-500 focus:ring-emerald-500/20 dark:border-slate-700' : (nilaiValid(nilaiBaruSantri) ? 'border-emerald-300 focus:border-emerald-500 focus:ring-emerald-500/20 dark:border-emerald-500/30' : 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20 dark:border-rose-500/40')">
                                        <p x-show="nilaiBaruSantri !== '' && !nilaiValid(nilaiBaruSantri)" class="mt-1 text-[10px] font-semibold text-rose-600 dark:text-rose-300">Nilai harus angka 0-100.</p>
                                        <p x-show="nilaiValid(nilaiBaruSantri) && !barisBerubahSantri" class="mt-1 text-[10px] font-semibold text-amber-600 dark:text-amber-300">Nilai sama dengan nilai lama. Ubah nilai agar bisa disimpan.</p>
                                    </div>
                                    <div>
                                        <p class="mb-1 text-[10px] font-bold uppercase tracking-wide text-slate-400">Keterangan</p>
                                        <div class="flex h-[38px] items-center">
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold" :class="kelasKeterangan(keteranganUntuk(nilaiBaruSantri).warna)" x-text="keteranganUntuk(nilaiBaruSantri).label"></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-3">
                                    <label class="mb-1 flex items-center gap-1 text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                        Alasan / Catatan
                                        <span x-show="alasanWajibSantri" class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" maxlength="255" x-model="alasanSantri" :disabled="menyimpan"
                                        :placeholder="alasanWajibSantri ? 'Wajib diisi karena nilai sebelumnya sudah terbit' : 'Opsional, catatan bila memperbarui nilai yang sudah terbit'"
                                        class="w-full rounded-xl border bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 placeholder:font-medium placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:bg-slate-900 dark:text-slate-200"
                                        :class="alasanWajibSantri && !String(alasanSantri || '').trim() ? 'border-rose-300 dark:border-rose-500/40' : 'border-slate-200 dark:border-slate-700'">
                                    <p x-show="alasanWajibSantri && !String(alasanSantri || '').trim()" class="mt-1 text-[10px] font-semibold text-rose-600 dark:text-rose-300">Catatan wajib diisi karena nilai sebelumnya sudah diterbitkan.</p>
                                </div>

                                <div class="mt-3 flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-2.5 text-[10px] font-semibold leading-relaxed text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-200">
                                    <i class="fa-solid fa-circle-info mt-0.5"></i>
                                    <span>Nilai yang disimpan sebagai <span class="font-black">terbit</span> akan masuk ke rincian nilai tugas mingguan dan tampil di akun wali santri.</span>
                                </div>
                            </div>
                        </div>
                    </template>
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
                    <p x-show="tab === 'kelas'" class="flex items-start gap-2 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400 sm:max-w-[340px]">
                        <i class="fa-solid fa-shield-halved mt-0.5 text-emerald-600 dark:text-emerald-400"></i>
                        <span>Pastikan file Excel/PDF sesuai template. Nilai akan disimpan atau diterbitkan setelah validasi.</span>
                    </p>
                    <p x-show="tab === 'santri'" x-cloak class="flex items-start gap-2 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400 sm:max-w-[340px]">
                        <i class="fa-solid fa-shield-halved mt-0.5 text-amber-600 dark:text-amber-400"></i>
                        <span>Hanya 1 santri terpilih yang disimpan. Nilai berstatus terbit akan tampil di akun wali santri.</span>
                    </p>

                    <div class="flex w-full flex-col-reverse gap-2 sm:w-auto sm:flex-row sm:items-center">
                        <button type="button" @click="tutup()" :disabled="menyimpan"
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 sm:w-auto"><i class="fa-solid fa-arrow-left mr-1.5 text-[10px]"></i>Kembali</button>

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
                            <i class="fa-solid" :class="menyimpan ? 'fa-spinner fa-spin' : 'fa-cloud-arrow-up'"></i> Simpan &amp; Terbitkan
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
                    <h4 class="text-base font-black text-slate-900 dark:text-white">Tinggalkan halaman upload?</h4>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">File atau isian yang belum disimpan akan hilang. Lanjutkan kembali ke daftar nilai?</p>
                </div>
            </div>
            <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" @click="konfirmasiTutup = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">Tetap di sini</button>
                <button type="button" @click="tutupPaksa()" class="rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-rose-700">Ya, kembali</button>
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
            tab: 'kelas',
            hasilSukses: null,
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
            santriError: '',
            _santriSeq: 0,
            santriQuery: '',
            showSuggest: false,
            santriTerpilih: null,
            fileSantri: null,
            fileNameSantri: '',
            fileSizeSantri: 0,
            uploadProgressSantri: 0,
            previewLoadingSantri: false,
            uploadErrorSantri: '',
            previewSantri: null,
            dragOverSantri: false,
            nilaiBaruSantri: '',
            alasanSantri: '',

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
            get tahunAktif() {
                return (this.config && this.config.filter && this.config.filter.tahun) || '';
            },
            get semesterAktif() {
                return (this.config && this.config.filter && this.config.filter.semester) || '';
            },
            get labelKelasAktif() {
                const kode = this.selectedJenjang?.kode || this.form.jenjang || '';
                return ((kode ? kode + ' ' : '') + (this.form.kelas || '-')).trim();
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
            get templateUrlSantri() {
                if (!this.semuaLengkap || !this.santriTerpilih) return null;
                return this.urlDenganKonteks(this.urls.template, { santri_id: this.santriTerpilih.id });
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
            get santriTersedia() {
                const q = this.santriQuery.trim().toLowerCase();
                return (this.santriList || []).filter(s => {
                    if (!q) return true;
                    const nama = String(s.nama || '').toLowerCase();
                    const nis = String(s.nis || '').toLowerCase();
                    return nama.includes(q) || nis.includes(q);
                });
            },
            get filePdfSantri() {
                return String(this.fileNameSantri || '').toLowerCase().endsWith('.pdf');
            },
            get barisSantriTerpilih() {
                const rows = (this.previewSantri && this.previewSantri.baris) || [];
                if (!this.santriTerpilih) return null;
                return rows.find(r => Number(r.santri_id) === Number(this.santriTerpilih.id)) || rows[0] || null;
            },
            get barisBerubahSantri() {
                if (!this.santriTerpilih) return false;
                const baru = this.nilaiAngka(this.nilaiBaruSantri);
                if (baru === null || baru < 0 || baru > 100) return false;
                const lama = this.santriTerpilih.nilai_lama;
                if (lama === null || lama === undefined || lama === '') return true;
                return Math.abs(Number(lama) - baru) > 0.0001;
            },
            get alasanWajibSantri() {
                return !!(this.santriTerpilih && this.santriTerpilih.status_lama === 'published' && this.barisBerubahSantri);
            },
            get bisaSimpanSantri() {
                if (!this.semuaLengkap || !this.santriTerpilih) return false;
                if (!this.nilaiValid(this.nilaiBaruSantri)) return false;
                if (!this.barisBerubahSantri) return false;
                if (this.alasanWajibSantri && !String(this.alasanSantri || '').trim()) return false;
                return true;
            },

            /* ------------------------------------------------ Siklus halaman */
            async init() {
                this.skala = (this.konteks && this.konteks.skala) || cfg.skala || [];
                await this.buka();
            },
            async buka() {
                this.resetTransien();
                this.konteksError = '';
                this.pesanError = '';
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
                this.kembaliKeDaftar();
            },
            tutupPaksa() {
                this.konfirmasiTutup = false;
                this.bersihkanFilePreview();
                this.kembaliKeDaftar();
            },
            kembaliKeDaftar() {
                window.location.href = this.urls.kembali || '/admin/akademik/nilai-tugas';
            },
            adaPerubahanBelumDisimpan() {
                return !!this.file || !!(this.preview && (this.preview.baris || []).length)
                    || !!this.fileSantri || !!this.previewSantri
                    || String(this.nilaiBaruSantri || '') !== '' || String(this.alasanSantri || '') !== ''
                    || !!(this.formTugasBaru && this.formTugasBaru.nama);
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
            resetUploadSantri() {
                this.fileSantri = null;
                this.fileNameSantri = '';
                this.fileSizeSantri = 0;
                this.uploadProgressSantri = 0;
                this.previewLoadingSantri = false;
                this.uploadErrorSantri = '';
                this.previewSantri = null;
                this.dragOverSantri = false;
                this.nilaiBaruSantri = '';
                this.alasanSantri = '';
                if (this.$refs && this.$refs.fileSantriInput) this.$refs.fileSantriInput.value = '';
            },
            resetTransien() {
                this.hasilSukses = null;
                this.bersihkanFilePreview();
                this.santriList = [];
                this.memuatSantri = false;
                this.santriError = '';
                this._santriSeq++;
                this.santriQuery = '';
                this.showSuggest = false;
                this.santriTerpilih = null;
                this.resetUploadSantri();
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
            get filePdf() {
                return String(this.fileName || '').toLowerCase().endsWith('.pdf');
            },
            validasiFileClient(file) {
                const name = String(file.name || '').toLowerCase();
                if (!name.endsWith('.xlsx') && !name.endsWith('.xls') && !name.endsWith('.pdf')) {
                    return 'Format file tidak didukung. Gunakan file Excel (.xlsx/.xls) atau PDF (.pdf).';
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
                this.fileName = file.name || 'file';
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
                    this.uploadError = e.message || 'Gagal membaca file Excel/PDF.';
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

            /* ------------------------------------------------ Upload per santri */
            pilihFileSantri(e) {
                const file = e.target?.files?.[0];
                if (file) this.setFileSantri(file);
            },
            seretFileSantri(e) {
                this.dragOverSantri = false;
                const file = e.dataTransfer?.files?.[0];
                if (file) this.setFileSantri(file);
            },
            async setFileSantri(file) {
                if (this.menyimpan || this.previewLoadingSantri) return;
                if (!this.semuaLengkap || !this.santriTerpilih) {
                    this.uploadErrorSantri = 'Lengkapi konteks nilai dan pilih 1 santri terlebih dahulu.';
                    if (this.$refs && this.$refs.fileSantriInput) this.$refs.fileSantriInput.value = '';
                    return;
                }
                const err = this.validasiFileClient(file);
                if (err) {
                    this.resetUploadSantri();
                    this.uploadErrorSantri = err;
                    return;
                }

                this.resetUploadSantri();
                this.fileSantri = file;
                this.fileNameSantri = file.name || 'file';
                this.fileSizeSantri = file.size || 0;
                this.uploadProgressSantri = 20;
                this.previewLoadingSantri = true;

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
                    fd.append('santri_id', this.santriTerpilih.id);

                    setTimeout(() => { if (this.fileSantri === file && this.previewLoadingSantri) this.uploadProgressSantri = Math.max(this.uploadProgressSantri, 55); }, 150);
                    const res = await fetch(this.urls.preview, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: fd,
                    });
                    this.uploadProgressSantri = 80;
                    const data = await this.ambilJson(res);
                    if (this.fileSantri !== file) return;
                    this.previewSantri = data;
                    this.uploadProgressSantri = 100;
                    const row = this.barisSantriTerpilih;
                    if (row && row.status === 'valid' && row.nilai !== null && row.nilai !== undefined) {
                        this.nilaiBaruSantri = String(row.nilai);
                    }
                } catch (e) {
                    if (this.fileSantri !== file) return;
                    this.uploadErrorSantri = e.message || 'Gagal membaca file nilai santri.';
                    this.previewSantri = null;
                    this.uploadProgressSantri = 0;
                } finally {
                    if (this.fileSantri === file) this.previewLoadingSantri = false;
                }
            },
            hapusFileSantri() {
                if (this.menyimpan) return;
                this.resetUploadSantri();
            },

            /* ------------------------------------------------ Santri per-santri */
            async muatSantri() {
                if (!this.semuaLengkap) {
                    this.santriList = [];
                    this.santriError = '';
                    return;
                }
                const seq = ++this._santriSeq;
                this.memuatSantri = true;
                this.santriError = '';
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
                    this.santriError = '';
                    if (data.skala) this.skala = data.skala;
                    if (this.santriTerpilih) {
                        const segar = this.santriList.find(s => Number(s.id) === Number(this.santriTerpilih.id));
                        if (segar) this.santriTerpilih = segar;
                    }
                } catch (e) {
                    if (seq !== this._santriSeq) return;
                    this.santriList = [];
                    this.santriError = e.message || 'Gagal memuat data santri kelas. Coba lagi beberapa saat.';
                    this.tampilkanToast('error', 'Gagal memuat santri', this.santriError);
                } finally {
                    if (seq === this._santriSeq) this.memuatSantri = false;
                }
            },
            pilihSantri(s) {
                if (this.menyimpan || this.previewLoadingSantri) return;
                this.santriTerpilih = s;
                this.santriQuery = '';
                this.showSuggest = false;
                this.resetUploadSantri();
            },
            gantiSantri() {
                if (this.menyimpan || this.previewLoadingSantri) return;
                this.santriTerpilih = null;
                this.resetUploadSantri();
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
                    const judul = status === 'published' ? 'Nilai berhasil diterbitkan' : 'Draft tersimpan';
                    this.resetTransien();
                    this.hasilSukses = { judul: judul, pesan: pesan };
                    this.tampilkanToast('success', judul, pesan);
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
                    const items = [{
                        santri_id: this.santriTerpilih.id,
                        nilai: String(this.nilaiBaruSantri).replace(',', '.'),
                        alasan: String(this.alasanSantri || '').trim(),
                    }];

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
                    const tujuan = data.tujuan || {};
                    const namaSantri = (data.santri || []).map(s => s.nama).filter(Boolean);
                    let pesan = data.message || ((data.disimpan || 0) + ' nilai berhasil disimpan, ' + (data.dilewati || 0) + ' dilewati');
                    if (tujuan.kelas || tujuan.mapel || tujuan.tugas) {
                        pesan += ' • Tersimpan di Kelas ' + (tujuan.kelas || '-') + ', ' + (tujuan.mapel || '-') + ', ' + (tujuan.tugas || '-') + '.';
                    }
                    if (namaSantri.length) {
                        pesan += ' Santri: ' + namaSantri.slice(0, 5).join(', ') + '.';
                    }
                    if (mode === 'published') {
                        pesan += ' Nilai tugas sudah tampil di akun wali santri.';
                    }
                    const judul = mode === 'published' ? 'Nilai santri berhasil diterbitkan' : 'Draft nilai santri tersimpan';
                    this.resetTransien();
                    this.hasilSukses = { judul: judul, pesan: pesan };
                    if (this.tab === 'santri' && this.semuaLengkap) this.muatSantri();
                    this.tampilkanToast('success', judul, pesan);
                    window.dispatchEvent(new CustomEvent('nilai-tugas-diperbarui', { detail: data }));
                } catch (e) {
                    this.menyimpan = false;
                    this.simpanProgress = 0;
                    this.pesanError = e.message || 'Gagal menyimpan nilai santri. Silakan coba lagi.';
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
