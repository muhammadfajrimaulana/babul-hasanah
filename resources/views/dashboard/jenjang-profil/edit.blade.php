@extends('layouts.admin')

@section('title', 'Ubah Profil Jenjang - '.$p['nama'])

@section('content')
    @php
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs leading-relaxed text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white';
        $selectCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-900 shadow-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white';
        $labelCls = 'mb-1.5 flex items-center justify-between gap-2 text-[11px] font-bold text-slate-700 dark:text-slate-300';
        $subLabelCls = 'mb-1 block text-[10px] font-bold text-slate-600 dark:text-slate-300';
        $kartuCls = 'overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
        $tombolIkonCls = 'grid h-7 w-7 place-items-center rounded-lg border border-slate-200 bg-white text-[10px] text-slate-500 transition hover:border-emerald-300 hover:text-emerald-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300';
        $tombolTambahCls = 'mt-3 inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300';

        // Pilihan ikon dengan nama yang mudah dipahami admin.
        $ikonPilihan = [
            ['nilai' => 'fa-book-quran', 'label' => 'Al-Qur’an'],
            ['nilai' => 'fa-graduation-cap', 'label' => 'Topi Wisuda'],
            ['nilai' => 'fa-book-open', 'label' => 'Buku Terbuka'],
            ['nilai' => 'fa-book', 'label' => 'Buku'],
            ['nilai' => 'fa-scroll', 'label' => 'Gulungan Kitab'],
            ['nilai' => 'fa-feather-pointed', 'label' => 'Bulu Pena'],
            ['nilai' => 'fa-award', 'label' => 'Piala Penghargaan'],
            ['nilai' => 'fa-certificate', 'label' => 'Sertifikat'],
            ['nilai' => 'fa-school', 'label' => 'Bangunan Sekolah'],
            ['nilai' => 'fa-mosque', 'label' => 'Masjid'],
            ['nilai' => 'fa-landmark', 'label' => 'Gedung Pesantren'],
            ['nilai' => 'fa-building-columns', 'label' => 'Gedung Kampus'],
            ['nilai' => 'fa-user-graduate', 'label' => 'Sarjana'],
            ['nilai' => 'fa-user-tie', 'label' => 'Guru / Pemimpin'],
            ['nilai' => 'fa-user-shield', 'label' => 'Perisai Pelindung'],
            ['nilai' => 'fa-people-group', 'label' => 'Kelompok Orang'],
            ['nilai' => 'fa-chalkboard-user', 'label' => 'Pengajar'],
            ['nilai' => 'fa-hands-praying', 'label' => 'Tangan Berdoa'],
            ['nilai' => 'fa-hands-holding', 'label' => 'Tangan Menyambut'],
            ['nilai' => 'fa-hands-holding-heart', 'label' => 'Tangan Peduli'],
            ['nilai' => 'fa-heart', 'label' => 'Hati'],
            ['nilai' => 'fa-heart-pulse', 'label' => 'Hati Sehat'],
            ['nilai' => 'fa-star', 'label' => 'Bintang'],
            ['nilai' => 'fa-bullseye', 'label' => 'Target'],
            ['nilai' => 'fa-flag', 'label' => 'Bendera'],
            ['nilai' => 'fa-route', 'label' => 'Rute Perjalanan'],
            ['nilai' => 'fa-eye', 'label' => 'Mata'],
            ['nilai' => 'fa-clock', 'label' => 'Jam'],
            ['nilai' => 'fa-hourglass-half', 'label' => 'Pasir Waktu'],
            ['nilai' => 'fa-list-check', 'label' => 'Daftar Tugas'],
            ['nilai' => 'fa-language', 'label' => 'Bahasa'],
            ['nilai' => 'fa-flask', 'label' => 'Laboratorium'],
            ['nilai' => 'fa-compass', 'label' => 'Kompas'],
            ['nilai' => 'fa-futbol', 'label' => 'Olahraga'],
            ['nilai' => 'fa-scale-balanced', 'label' => 'Timbangan'],
            ['nilai' => 'fa-spell-check', 'label' => 'Ejaan'],
            ['nilai' => 'fa-briefcase', 'label' => 'Koper Karier'],
            ['nilai' => 'fa-circle-info', 'label' => 'Informasi'],
            ['nilai' => 'fa-list', 'label' => 'Daftar'],
            ['nilai' => 'fa-lightbulb', 'label' => 'Lampu Ide'],
            ['nilai' => 'fa-handshake', 'label' => 'Jabat Tangan'],
            ['nilai' => 'fa-seedling', 'label' => 'Tunas Tumbuh'],
            ['nilai' => 'fa-house', 'label' => 'Rumah'],
        ];

        // Pengaturan editor kartu (ikon + judul + isi).
        $editorKartu = [
            'fakta' => [
                'judul' => 'Judul singkat',
                'teks' => 'Isi / nilai',
                'tambah' => 'Tambah fakta',
                'kosong' => 'Belum ada kartu fakta. Klik tombol di bawah untuk menambahkan.',
                'contohJudul' => 'Contoh: Sasaran',
                'contohTeks' => 'Contoh: Santri tingkat dasar',
            ],
            'keunggulan' => [
                'judul' => 'Judul keunggulan',
                'teks' => 'Penjelasan',
                'tambah' => 'Tambah keunggulan',
                'kosong' => 'Belum ada kartu keunggulan. Klik tombol di bawah untuk menambahkan.',
                'contohJudul' => 'Contoh: Belajar Al-Qur’an dari dasar',
                'contohTeks' => 'Jelaskan singkat keunggulan tersebut...',
            ],
            'prospek' => [
                'judul' => 'Judul prospek',
                'teks' => 'Penjelasan',
                'tambah' => 'Tambah prospek',
                'kosong' => 'Belum ada kartu prospek. Klik tombol di bawah untuk menambahkan.',
                'contohJudul' => 'Contoh: Melanjutkan ke jenjang berikutnya',
                'contohTeks' => 'Jelaskan singkat peluang tersebut...',
            ],
        ];

        // Pengaturan editor daftar butir / paragraf.
        $editorDaftar = [
            'deskripsi' => [
                'tambah' => 'Tambah paragraf',
                'kosong' => 'Belum ada paragraf deskripsi.',
                'contoh' => 'Tulis satu paragraf tentang program ini...',
                'paragraf' => true,
            ],
            'misi' => [
                'tambah' => 'Tambah butir misi',
                'kosong' => 'Belum ada butir misi.',
                'contoh' => 'Contoh: Membiasakan santri membaca Al-Qur’an setiap hari.',
                'paragraf' => false,
            ],
            'tujuan' => [
                'tambah' => 'Tambah butir tujuan',
                'kosong' => 'Belum ada butir tujuan.',
                'contoh' => 'Contoh: Santri lancar membaca Al-Qur’an dengan tajwid dasar.',
                'paragraf' => false,
            ],
            'strategi' => [
                'tambah' => 'Tambah butir strategi',
                'kosong' => 'Belum ada butir strategi.',
                'contoh' => 'Contoh: Setoran bacaan dan hafalan setiap hari.',
                'paragraf' => false,
            ],
            'capaian' => [
                'tambah' => 'Tambah capaian',
                'kosong' => 'Belum ada capaian lulusan.',
                'contoh' => 'Contoh: Santri hafal surat-surat pendek dan doa sehari-hari.',
                'paragraf' => false,
            ],
            'kegiatan' => [
                'tambah' => 'Tambah kegiatan',
                'kosong' => 'Belum ada kegiatan khas.',
                'contoh' => 'Contoh: Muhadharah dan praktik ibadah harian.',
                'paragraf' => false,
            ],
        ];
    @endphp

    <div class="space-y-5 pb-8">
        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <span class="pointer-events-none absolute -right-10 top-0 h-72 w-24 rotate-[24deg] bg-white/5"></span>
            <span class="pointer-events-none absolute -right-24 -top-24 h-64 w-64 rounded-full bg-emerald-400/10 blur-3xl"></span>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <a href="{{ route('admin.jenjang-profil.index') }}"
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur transition hover:bg-white/25"
                        title="Kembali ke daftar jenjang" aria-label="Kembali ke daftar jenjang">
                        <i class="fa-solid fa-arrow-left"></i>
                    </a>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-200">
                            {{ $p['kode'] }} · Profil Jenjang
                        </p>
                        <h1 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">{{ $p['nama'] }}</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Ubah konten dan unggah gambar. Semua perubahan langsung tampil di halaman publik serta
                            kartu <span class="font-bold text-white">“Jenjang Pendidikan”</span> di beranda.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('home') }}#jenjang" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10">
                        <i class="fa-solid fa-house"></i> Lihat di Beranda
                    </a>
                    <a href="{{ route('jenjang.show', $slug) }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50">
                        <i class="fa-solid fa-up-right-from-square"></i> Lihat Publik
                    </a>

                    <form action="{{ route('admin.jenjang-profil.reset', $slug) }}" method="POST"
                        onsubmit='return confirm(@js('Kembalikan seluruh konten '.$p['kode'].' ke nilai bawaan? Perubahan yang sudah disimpan akan hilang.'))'>
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl border border-rose-300/40 bg-rose-500/20 px-4 py-2.5 text-xs font-bold text-rose-50 transition hover:bg-rose-500/30">
                            <i class="fa-solid fa-rotate-left"></i> Kembalikan ke bawaan
                        </button>
                    </form>
                </div>
            </div>
        </section>

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div
                class="flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check text-sm text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div
                class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2 font-bold">
                    <i class="fa-solid fa-triangle-exclamation"></i> Periksa kembali isian berikut:
                </p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.jenjang-profil.update', $slug) }}" method="POST" enctype="multipart/form-data"
            class="space-y-5">
            @csrf
            @method('PUT')

            {{-- NAVIGASI CEPAT --}}
            <nav aria-label="Navigasi bagian form"
                class="flex gap-2 overflow-x-auto rounded-2xl border border-slate-100 bg-white p-2 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <a href="#unggah-gambar"
                    class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-emerald-50 px-3.5 py-2 text-[11px] font-black text-emerald-700 transition hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300">
                    <i class="fa-solid fa-cloud-arrow-up"></i> Gambar
                </a>
                @foreach ($bidang as $grup)
                    <a href="#grup-{{ $grup['key'] }}"
                        class="inline-flex shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-[11px] font-bold text-slate-600 transition hover:bg-slate-100 hover:text-emerald-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        <i class="fa-solid {{ $grup['ikon'] }} text-[10px] text-emerald-500"></i> {{ $grup['judul'] }}
                    </a>
                @endforeach
                <a href="#tampil-section"
                    class="inline-flex shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-[11px] font-bold text-slate-600 transition hover:bg-slate-100 hover:text-emerald-700 dark:text-slate-300 dark:hover:bg-slate-800">
                    <i class="fa-solid fa-eye text-[10px] text-emerald-500"></i> Tampilkan Section
                </a>
            </nav>

            {{-- UNGGAH GAMBAR UTAMA --}}
            <section id="unggah-gambar" class="{{ $kartuCls }} scroll-mt-4">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Gambar Utama Jenjang</h2>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                            Klik atau seret gambar ke kotak unggah. Format JPG, PNG, atau WebP, maksimal 3 MB.
                            Logo dan deskripsi otomatis dipakai pada section beranda.
                        </p>
                    </div>
                </div>

                <div class="grid gap-5 px-5 py-5 md:grid-cols-3 sm:px-6">
                    @foreach ($gambar as $key => $g)
                        @php
                            $inputId = $key.'_file';
                            $hapusId = 'hapus_'.$key;
                        @endphp
                        <div x-data="{
                                pratinjau: null,
                                nama: '',
                                seret: false,
                                salah: '',
                                pilih(e) {
                                    const file = e.target.files && e.target.files[0];
                                    if (!file) {
                                        this.batal();
                                        return;
                                    }
                                    this.proses(file);
                                },
                                lepas(e) {
                                    this.seret = false;
                                    const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
                                    if (!file) return;
                                    const dt = new DataTransfer();
                                    dt.items.add(file);
                                    this.$refs.input.files = dt.files;
                                    this.proses(file);
                                },
                                proses(file) {
                                    this.salah = '';
                                    if (!file.type || !file.type.startsWith('image/')) {
                                        this.salah = 'File harus berupa gambar.';
                                        this.$refs.input.value = '';
                                        return;
                                    }
                                    if (file.size > 3 * 1024 * 1024) {
                                        this.salah = 'Ukuran gambar maksimal 3 MB.';
                                        this.$refs.input.value = '';
                                        return;
                                    }
                                    if (this.pratinjau) URL.revokeObjectURL(this.pratinjau);
                                    this.pratinjau = URL.createObjectURL(file);
                                    this.nama = file.name || 'Gambar terpilih';
                                },
                                batal() {
                                    if (this.pratinjau) URL.revokeObjectURL(this.pratinjau);
                                    this.pratinjau = null;
                                    this.nama = '';
                                    this.salah = '';
                                    if (this.$refs.input) this.$refs.input.value = '';
                                }
                            }"
                            class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-slate-50/50 p-3.5 transition dark:border-slate-700 dark:bg-slate-950/40"
                            :class="seret ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-500/10' : ''">
                            <label for="{{ $inputId }}" class="{{ $labelCls }}">
                                <span>{{ $g['label'] }}</span>
                                @if ($g['tersimpan'])
                                    <span
                                        class="rounded-full bg-emerald-100 px-2 py-0.5 text-[9px] font-black uppercase tracking-wide text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                        Kustom
                                    </span>
                                @else
                                    <span
                                        class="rounded-full bg-slate-200/70 px-2 py-0.5 text-[9px] font-black uppercase tracking-wide text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                        Bawaan
                                    </span>
                                @endif
                            </label>

                            <button type="button" @click="$refs.input.click()"
                                @dragenter.prevent="seret = true" @dragover.prevent="seret = true"
                                @dragleave.prevent="seret = false" @drop.prevent="lepas($event)"
                                aria-label="Pilih {{ strtolower($g['label']) }}"
                                class="relative block h-36 w-full cursor-pointer overflow-hidden rounded-2xl border border-dashed border-slate-300 bg-white text-left outline-none transition hover:border-emerald-400 focus-visible:ring-2 focus-visible:ring-emerald-500/40 dark:border-slate-600 dark:bg-slate-900">
                                @if (! empty($g['url']))
                                    <img x-show="!pratinjau" src="{{ $g['url'] }}" alt="{{ $g['label'] }}"
                                        class="h-full w-full {{ $g['gambar'] }}">
                                @else
                                    <span x-show="!pratinjau"
                                        class="grid h-full w-full place-items-center text-slate-300 dark:text-slate-600">
                                        <i class="fa-solid fa-image text-2xl"></i>
                                    </span>
                                @endif
                                <template x-if="pratinjau">
                                    <img :src="pratinjau" alt="Pratinjau {{ strtolower($g['label']) }}"
                                        class="h-full w-full {{ $g['gambar'] }}">
                                </template>
                                <span x-show="!pratinjau"
                                    class="pointer-events-none absolute inset-x-2 bottom-2 rounded-xl bg-slate-900/65 px-2.5 py-1.5 text-center text-[10px] font-bold text-white backdrop-blur">
                                    <i class="fa-solid fa-arrow-up-from-bracket mr-1"></i> Klik atau seret gambar ke sini
                                </span>
                            </button>

                            <input x-ref="input" id="{{ $inputId }}" type="file" name="{{ $inputId }}"
                                accept="image/png,image/jpeg,image/webp" class="sr-only" @change="pilih($event)">

                            <p class="mt-2 min-h-[16px] text-[10px] font-medium leading-relaxed text-slate-500 dark:text-slate-400">
                                {{ $g['hint'] }}
                            </p>

                            <p x-show="salah" x-text="salah" x-cloak role="alert"
                                class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-300"></p>
                            @error($inputId)
                                <p class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-300">{{ $message }}</p>
                            @enderror

                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <button type="button" @click="$refs.input.click()"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-[10px] font-black text-white transition hover:bg-emerald-700">
                                    <i class="fa-solid fa-upload text-[9px]"></i> Pilih Gambar
                                </button>
                                <span x-show="nama" x-text="nama" x-cloak
                                    class="max-w-[140px] truncate text-[10px] font-semibold text-emerald-700 dark:text-emerald-300"></span>
                                <button type="button" x-show="pratinjau" x-cloak @click="batal()"
                                    class="text-[10px] font-bold text-slate-500 underline-offset-2 transition hover:text-rose-600 hover:underline dark:text-slate-400">
                                    Batalkan
                                </button>
                            </div>

                            @if ($g['tersimpan'])
                                <label
                                    class="mt-2.5 inline-flex cursor-pointer items-center gap-2 text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                                    <input type="checkbox" name="{{ $hapusId }}" value="1"
                                        class="h-3.5 w-3.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                    Kembalikan ke gambar bawaan
                                </label>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- STATUS TAMPIL SECTION --}}
            <section id="tampil-section" class="{{ $kartuCls }} scroll-mt-4">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <i class="fa-solid fa-eye"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Tampilkan / Sembunyikan Section</h2>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                            Hilangkan centang untuk menyembunyikan section dari halaman publik. Isinya tetap tersimpan
                            dan bisa ditampilkan kembali kapan saja.
                        </p>
                    </div>
                </div>

                <div class="grid gap-2.5 px-5 py-5 sm:grid-cols-2 sm:px-6 xl:grid-cols-3">
                    @foreach ($sections as $sectionKey => $section)
                        <label x-data="{ aktif: {{ ($tampil[$sectionKey] ?? true) ? 'true' : 'false' }} }"
                            :class="aktif ? 'border-emerald-300 bg-emerald-50/70 dark:border-emerald-500/40 dark:bg-emerald-500/10' : 'border-slate-200 bg-slate-50/60 opacity-75 dark:border-slate-700 dark:bg-slate-950/40'"
                            class="flex cursor-pointer items-start gap-3 rounded-2xl border p-3.5 transition hover:border-emerald-300 dark:hover:border-emerald-500/40">
                            <input type="checkbox" name="sections[{{ $sectionKey }}]" value="1" x-model="aktif"
                                @checked($tampil[$sectionKey] ?? true)
                                class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span class="min-w-0">
                                <span class="flex items-center gap-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                                    <i class="fa-solid {{ $section['ikon'] }} text-emerald-500"></i>
                                    {{ $section['label'] }}
                                </span>
                                <span class="mt-1 block text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                                    {{ $section['desc'] }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>

            {{-- KELOMPOK FIELD --}}
            @foreach ($bidang as $grup)
                <section id="grup-{{ $grup['key'] }}" class="{{ $kartuCls }} scroll-mt-4">
                    <div
                        class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                        <div class="flex items-start gap-3">
                            <span
                                class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                <i class="fa-solid {{ $grup['ikon'] }}"></i>
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-sm font-black text-slate-900 dark:text-white">{{ $grup['judul'] }}</h2>
                                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                                    {{ $grup['desc'] }}
                                </p>
                            </div>
                        </div>
                        <button type="submit" name="reset_group" value="{{ $grup['key'] }}"
                            onclick='return confirm(@js('Reset isi section '.$grup['judul'].' ke nilai bawaan? Perubahan yang sudah disimpan pada section ini akan hilang.'))'
                            class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-[11px] font-bold text-slate-600 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300 dark:hover:border-rose-500/40 dark:hover:bg-rose-500/10 dark:hover:text-rose-300">
                            <i class="fa-solid fa-rotate-left"></i> Reset isi section
                        </button>
                    </div>

                    <div class="grid gap-5 px-5 py-5 md:grid-cols-2 sm:px-6">
                        @foreach ($grup['fields'] as $field)
                            @continue($field['tipe'] === 'image')

                            @php
                                $key = $field['key'];
                                $tipe = $field['tipe'];
                                $raw = (string) old('items.'.$key, $mentah[$key] ?? '');
                                $hint = $field['hint'] ?? '';
                                $lebar = in_array($tipe, ['textarea', 'lines', 'rows3'], true) ? 'md:col-span-2' : '';
                            @endphp

                            @if ($key === 'ikon')
                                @php
                                    $ikonAwal = $raw !== '' ? $raw : 'fa-graduation-cap';
                                    $opsiUtama = $ikonPilihan;

                                    if (! in_array($ikonAwal, array_column($opsiUtama, 'nilai'), true)) {
                                        array_unshift($opsiUtama, ['nilai' => $ikonAwal, 'label' => 'Ikon tersimpan']);
                                    }
                                @endphp
                                <div class="{{ $lebar }}" x-data="{ ikon: @js($ikonAwal) }">
                                    <label for="{{ $key }}" class="{{ $labelCls }}">{{ $field['label'] }}</label>
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            <i class="fa-solid" :class="ikon"></i>
                                        </span>
                                        <select id="{{ $key }}" name="items[{{ $key }}]" x-model="ikon"
                                            class="{{ $selectCls }}">
                                            @foreach ($opsiUtama as $opsi)
                                                <option value="{{ $opsi['nilai'] }}"
                                                    @selected($ikonAwal === $opsi['nilai'])>{{ $opsi['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @if ($hint)
                                        <p class="mt-1.5 text-[10px] leading-relaxed text-slate-400 dark:text-slate-500">{{ $hint }}</p>
                                    @endif
                                </div>
                            @elseif ($key === 'kurikulum')
                                @php
                                    $barisKurikulum = \App\Support\KontenJenjang::uraiKurikulum($raw);
                                @endphp
                                <div class="{{ $lebar }}"
                                    x-data="editorKurikulum({ baris: @js($barisKurikulum) })">
                                    <div class="mb-2 flex items-center justify-between gap-2">
                                        <label class="{{ $labelCls }} !mb-0">{{ $field['label'] }}</label>
                                        <span class="text-[10px] font-semibold text-slate-400"
                                            x-text="baris.length + ' kelompok'"></span>
                                    </div>
                                    <input type="hidden" name="items[{{ $key }}]" value="{{ $raw }}" :value="serialize()">

                                    <div class="space-y-3">
                                        <template x-for="row in baris" :key="row.id">
                                            <div
                                                class="rounded-2xl border border-slate-200 bg-slate-50/60 p-3.5 dark:border-slate-700 dark:bg-slate-950/40">
                                                <div class="mb-2.5 flex items-center justify-between gap-2">
                                                    <span class="text-[10px] font-black uppercase tracking-wide text-slate-400">
                                                        Kelompok <span x-text="baris.indexOf(row) + 1"></span>
                                                    </span>
                                                    <div class="flex items-center gap-1">
                                                        <button type="button" @click="naik(baris.indexOf(row))"
                                                            x-show="baris.indexOf(row) > 0" title="Naikkan"
                                                            aria-label="Naikkan urutan"
                                                            class="{{ $tombolIkonCls }}">
                                                            <i class="fa-solid fa-arrow-up"></i>
                                                        </button>
                                                        <button type="button" @click="turun(baris.indexOf(row))"
                                                            x-show="baris.indexOf(row) < baris.length - 1"
                                                            title="Turunkan" aria-label="Turunkan urutan"
                                                            class="{{ $tombolIkonCls }}">
                                                            <i class="fa-solid fa-arrow-down"></i>
                                                        </button>
                                                        <button type="button" @click="hapus(baris.indexOf(row))"
                                                            title="Hapus kelompok" aria-label="Hapus kelompok"
                                                            class="{{ $tombolIkonCls }} !text-rose-500 hover:!border-rose-300">
                                                            <i class="fa-solid fa-trash-can"></i>
                                                        </button>
                                                    </div>
                                                </div>

                                                <div class="grid gap-3 sm:grid-cols-[minmax(0,220px)_1fr]">
                                                    <div>
                                                        <span class="{{ $subLabelCls }}">Ikon</span>
                                                        <div class="flex items-center gap-2">
                                                            <span
                                                                class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                                                                <i class="fa-solid" :class="row.ikon"></i>
                                                            </span>
                                                            <select x-model="row.ikon" class="{{ $selectCls }}">
                                                                <template x-for="opsi in opsiIkon" :key="opsi.nilai">
                                                                    <option :value="opsi.nilai" x-text="opsi.label"
                                                                        :selected="opsi.nilai === row.ikon"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <span class="{{ $subLabelCls }}">Judul kelompok</span>
                                                        <input type="text" x-model="row.judul" class="{{ $inputCls }}"
                                                            placeholder="Contoh: Al-Qur’an">
                                                    </div>
                                                </div>

                                                <div class="mt-3">
                                                    <div class="mb-1.5 flex items-center justify-between gap-2">
                                                        <span class="{{ $subLabelCls }} !mb-0">Materi yang dipelajari</span>
                                                        <button type="button" @click="tambahItem(row)"
                                                            class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 hover:underline dark:text-emerald-300">
                                                            <i class="fa-solid fa-plus text-[8px]"></i> Tambah materi
                                                        </button>
                                                    </div>
                                                    <div class="space-y-2">
                                                        <template x-for="item in row.items" :key="item.id">
                                                            <div class="flex items-center gap-2">
                                                                <input type="text" x-model="item.teks"
                                                                    class="{{ $inputCls }}"
                                                                    placeholder="Contoh: Iqra’ dan tilawah">
                                                                <button type="button"
                                                                    @click="hapusItem(row, row.items.indexOf(item))"
                                                                    title="Hapus materi" aria-label="Hapus materi"
                                                                    class="{{ $tombolIkonCls }} shrink-0 !text-rose-500 hover:!border-rose-300">
                                                                    <i class="fa-solid fa-xmark"></i>
                                                                </button>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>

                                        <div x-show="baris.length === 0"
                                            class="rounded-2xl border border-dashed border-slate-300 px-4 py-6 text-center text-[11px] text-slate-400 dark:border-slate-700">
                                            Belum ada kelompok kurikulum. Klik tombol di bawah untuk menambahkan.
                                        </div>
                                    </div>

                                    <button type="button" @click="tambah()" class="{{ $tombolTambahCls }}">
                                        <i class="fa-solid fa-plus text-[10px]"></i> Tambah kelompok kurikulum
                                    </button>
                                    @if ($hint)
                                        <p class="mt-2 text-[10px] leading-relaxed text-slate-400 dark:text-slate-500">{{ $hint }}</p>
                                    @endif
                                </div>
                            @elseif (in_array($key, ['fakta', 'keunggulan', 'prospek'], true))
                                @php
                                    $cfg = $editorKartu[$key];
                                    $barisKartu = array_map(
                                        fn (array $r): array => [
                                            'ikon' => (string) ($r[0] ?? ''),
                                            'judul' => (string) ($r[1] ?? ''),
                                            'teks' => (string) ($r[2] ?? ''),
                                        ],
                                        \App\Support\KontenJenjang::uraiKartu($raw)
                                    );
                                @endphp
                                <div class="{{ $lebar }}" x-data="editorKartu({ baris: @js($barisKartu) })">
                                    <div class="mb-2 flex items-center justify-between gap-2">
                                        <label class="{{ $labelCls }} !mb-0">{{ $field['label'] }}</label>
                                        <span class="text-[10px] font-semibold text-slate-400"
                                            x-text="baris.length + ' kartu'"></span>
                                    </div>
                                    <input type="hidden" name="items[{{ $key }}]" value="{{ $raw }}" :value="serialize()">

                                    <div class="space-y-3">
                                        <template x-for="row in baris" :key="row.id">
                                            <div
                                                class="rounded-2xl border border-slate-200 bg-slate-50/60 p-3.5 dark:border-slate-700 dark:bg-slate-950/40">
                                                <div class="mb-2.5 flex items-center justify-between gap-2">
                                                    <span class="text-[10px] font-black uppercase tracking-wide text-slate-400">
                                                        Kartu <span x-text="baris.indexOf(row) + 1"></span>
                                                    </span>
                                                    <div class="flex items-center gap-1">
                                                        <button type="button" @click="naik(baris.indexOf(row))"
                                                            x-show="baris.indexOf(row) > 0" title="Naikkan"
                                                            aria-label="Naikkan urutan"
                                                            class="{{ $tombolIkonCls }}">
                                                            <i class="fa-solid fa-arrow-up"></i>
                                                        </button>
                                                        <button type="button" @click="turun(baris.indexOf(row))"
                                                            x-show="baris.indexOf(row) < baris.length - 1"
                                                            title="Turunkan" aria-label="Turunkan urutan"
                                                            class="{{ $tombolIkonCls }}">
                                                            <i class="fa-solid fa-arrow-down"></i>
                                                        </button>
                                                        <button type="button" @click="hapus(baris.indexOf(row))"
                                                            title="Hapus kartu" aria-label="Hapus kartu"
                                                            class="{{ $tombolIkonCls }} !text-rose-500 hover:!border-rose-300">
                                                            <i class="fa-solid fa-trash-can"></i>
                                                        </button>
                                                    </div>
                                                </div>

                                                <div class="grid gap-3 sm:grid-cols-[minmax(0,220px)_1fr]">
                                                    <div>
                                                        <span class="{{ $subLabelCls }}">Ikon</span>
                                                        <div class="flex items-center gap-2">
                                                            <span
                                                                class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                                                                <i class="fa-solid" :class="row.ikon"></i>
                                                            </span>
                                                            <select x-model="row.ikon" class="{{ $selectCls }}">
                                                                <template x-for="opsi in opsiIkon" :key="opsi.nilai">
                                                                    <option :value="opsi.nilai" x-text="opsi.label"
                                                                        :selected="opsi.nilai === row.ikon"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <span class="{{ $subLabelCls }}">{{ $cfg['judul'] }}</span>
                                                        <input type="text" x-model="row.judul" class="{{ $inputCls }}"
                                                            placeholder="{{ $cfg['contohJudul'] }}">
                                                    </div>
                                                </div>

                                                <div class="mt-3">
                                                    <span class="{{ $subLabelCls }}">{{ $cfg['teks'] }}</span>
                                                    <textarea x-model="row.teks" rows="2" class="{{ $inputCls }}"
                                                        placeholder="{{ $cfg['contohTeks'] }}"></textarea>
                                                </div>
                                            </div>
                                        </template>

                                        <div x-show="baris.length === 0"
                                            class="rounded-2xl border border-dashed border-slate-300 px-4 py-6 text-center text-[11px] text-slate-400 dark:border-slate-700">
                                            {{ $cfg['kosong'] }}
                                        </div>
                                    </div>

                                    <button type="button" @click="tambah()" class="{{ $tombolTambahCls }}">
                                        <i class="fa-solid fa-plus text-[10px]"></i> {{ $cfg['tambah'] }}
                                    </button>
                                    @if ($hint)
                                        <p class="mt-2 text-[10px] leading-relaxed text-slate-400 dark:text-slate-500">{{ $hint }}</p>
                                    @endif
                                </div>
                            @elseif ($tipe === 'lines')
                                @php
                                    $cfg = $editorDaftar[$key] ?? [
                                        'tambah' => 'Tambah butir',
                                        'kosong' => 'Belum ada isian.',
                                        'contoh' => '',
                                        'paragraf' => false,
                                    ];
                                    $butirAwal = \App\Support\KontenJenjang::uraiBaris($raw);
                                @endphp
                                <div class="{{ $lebar }}"
                                    x-data="editorDaftar({ items: @js($butirAwal), paragraf: @js($cfg['paragraf']) })">
                                    <div class="mb-2 flex items-center justify-between gap-2">
                                        <label class="{{ $labelCls }} !mb-0">{{ $field['label'] }}</label>
                                        <span class="text-[10px] font-semibold text-slate-400"
                                            x-text="items.length + ' {{ $cfg['paragraf'] ? 'paragraf' : 'butir' }}'"></span>
                                    </div>
                                    <input type="hidden" name="items[{{ $key }}]" value="{{ $raw }}" :value="serialize()">

                                    <div class="space-y-2.5">
                                        <template x-for="item in items" :key="item.id">
                                            <div class="flex items-start gap-2">
                                                <span
                                                    class="mt-1 grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-emerald-50 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"
                                                    x-text="items.indexOf(item) + 1"></span>

                                                <template x-if="paragraf">
                                                    <textarea x-model="item.teks" rows="3" class="{{ $inputCls }}"
                                                        placeholder="{{ $cfg['contoh'] }}"></textarea>
                                                </template>
                                                <template x-if="!paragraf">
                                                    <input type="text" x-model="item.teks" class="{{ $inputCls }}"
                                                        placeholder="{{ $cfg['contoh'] }}">
                                                </template>

                                                <div class="flex shrink-0 items-center gap-1">
                                                    <button type="button" @click="naik(items.indexOf(item))"
                                                        x-show="items.indexOf(item) > 0" title="Naikkan"
                                                        aria-label="Naikkan urutan" class="{{ $tombolIkonCls }}">
                                                        <i class="fa-solid fa-arrow-up"></i>
                                                    </button>
                                                    <button type="button" @click="turun(items.indexOf(item))"
                                                        x-show="items.indexOf(item) < items.length - 1"
                                                        title="Turunkan" aria-label="Turunkan urutan"
                                                        class="{{ $tombolIkonCls }}">
                                                        <i class="fa-solid fa-arrow-down"></i>
                                                    </button>
                                                    <button type="button" @click="hapus(items.indexOf(item))"
                                                        title="Hapus" aria-label="Hapus"
                                                        class="{{ $tombolIkonCls }} !text-rose-500 hover:!border-rose-300">
                                                        <i class="fa-solid fa-xmark"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </template>

                                        <div x-show="items.length === 0"
                                            class="rounded-2xl border border-dashed border-slate-300 px-4 py-5 text-center text-[11px] text-slate-400 dark:border-slate-700">
                                            {{ $cfg['kosong'] }}
                                        </div>
                                    </div>

                                    <button type="button" @click="tambah()" class="{{ $tombolTambahCls }}">
                                        <i class="fa-solid fa-plus text-[10px]"></i> {{ $cfg['tambah'] }}
                                    </button>
                                    @if ($hint)
                                        <p class="mt-2 text-[10px] leading-relaxed text-slate-400 dark:text-slate-500">{{ $hint }}</p>
                                    @endif
                                </div>
                            @else
                                <div class="{{ $lebar }}">
                                    <label for="{{ $key }}" class="{{ $labelCls }}">{{ $field['label'] }}</label>

                                    @if ($tipe === 'text')
                                        <input id="{{ $key }}" type="text" name="items[{{ $key }}]"
                                            value="{{ $raw }}" class="{{ $inputCls }}">
                                    @elseif ($tipe === 'textarea')
                                        <textarea id="{{ $key }}" name="items[{{ $key }}]" rows="3"
                                            class="{{ $inputCls }}">{{ $raw }}</textarea>
                                    @endif

                                    @if ($hint)
                                        <p class="mt-1.5 text-[10px] leading-relaxed text-slate-400 dark:text-slate-500">
                                            {{ $hint }}
                                        </p>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endforeach

            {{-- SIMPAN --}}
            <div
                class="flex flex-col gap-3 rounded-3xl border border-slate-100 bg-white px-5 py-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                    <i class="fa-solid fa-circle-info mr-1 text-emerald-500"></i>
                    Perubahan langsung tampil di halaman publik dan kartu beranda setelah disimpan.
                </p>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.jenjang-profil.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        Batal
                    </a>
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-700">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        (function () {
            window.jdOpsiIkon = @js($ikonPilihan);

            function rapikan(teks) {
                return String(teks == null ? '' : teks).replace(/\s+/g, ' ').trim();
            }

            function opsiIkonAwal(daftar) {
                var opsi = (window.jdOpsiIkon || []).map(function (o) {
                    return { nilai: o.nilai, label: o.label };
                });

                (daftar || []).forEach(function (nilai) {
                    if (nilai && !opsi.some(function (o) { return o.nilai === nilai; })) {
                        opsi.push({ nilai: nilai, label: 'Ikon tersimpan' });
                    }
                });

                return opsi;
            }

            window.editorKartu = function (config) {
                var nomor = 0;

                function barisBaru(r) {
                    return {
                        id: ++nomor,
                        ikon: (r && r.ikon) || 'fa-star',
                        judul: (r && r.judul) || '',
                        teks: (r && r.teks) || ''
                    };
                }

                var baris = (config.baris || []).map(barisBaru);

                return {
                    opsiIkon: opsiIkonAwal(baris.map(function (r) { return r.ikon; })),
                    baris: baris,
                    tambah: function () {
                        this.baris.push(barisBaru(null));
                    },
                    hapus: function (i) {
                        this.baris.splice(i, 1);
                    },
                    naik: function (i) {
                        if (i > 0) {
                            var t = this.baris[i - 1];
                            this.baris[i - 1] = this.baris[i];
                            this.baris[i] = t;
                        }
                    },
                    turun: function (i) {
                        if (i < this.baris.length - 1) {
                            var t = this.baris[i + 1];
                            this.baris[i + 1] = this.baris[i];
                            this.baris[i] = t;
                        }
                    },
                    serialize: function () {
                        return this.baris.map(function (r) {
                            return [
                                r.ikon || 'fa-star',
                                rapikan(r.judul).replace(/\|/g, ' '),
                                rapikan(r.teks).replace(/\|/g, ' ')
                            ].join('|');
                        }).join('\n');
                    }
                };
            };

            window.editorKurikulum = function (config) {
                var nomor = 0;

                function itemBaru(teks) {
                    return { id: ++nomor, teks: String(teks == null ? '' : teks) };
                }

                function barisBaru(r) {
                    var items = (r && r.items && r.items.length) ? r.items : [''];
                    return {
                        id: ++nomor,
                        ikon: (r && r.ikon) || 'fa-book-open',
                        judul: (r && r.judul) || '',
                        items: items.map(itemBaru)
                    };
                }

                var baris = (config.baris || []).map(barisBaru);

                return {
                    opsiIkon: opsiIkonAwal(baris.map(function (r) { return r.ikon; })),
                    baris: baris,
                    tambah: function () {
                        this.baris.push(barisBaru(null));
                    },
                    hapus: function (i) {
                        this.baris.splice(i, 1);
                    },
                    naik: function (i) {
                        if (i > 0) {
                            var t = this.baris[i - 1];
                            this.baris[i - 1] = this.baris[i];
                            this.baris[i] = t;
                        }
                    },
                    turun: function (i) {
                        if (i < this.baris.length - 1) {
                            var t = this.baris[i + 1];
                            this.baris[i + 1] = this.baris[i];
                            this.baris[i] = t;
                        }
                    },
                    tambahItem: function (row) {
                        row.items.push(itemBaru(''));
                    },
                    hapusItem: function (row, i) {
                        row.items.splice(i, 1);
                        if (!row.items.length) row.items.push(itemBaru(''));
                    },
                    serialize: function () {
                        return this.baris.map(function (r) {
                            var materi = (r.items || []).map(function (item) {
                                return rapikan(item.teks).replace(/,/g, ' ');
                            }).filter(function (teks) {
                                return teks !== '';
                            }).join(', ');

                            return [r.ikon || 'fa-book-open', rapikan(r.judul).replace(/\|/g, ' '), materi].join('|');
                        }).join('\n');
                    }
                };
            };

            window.editorDaftar = function (config) {
                var nomor = 0;

                function itemBaru(teks) {
                    return { id: ++nomor, teks: String(teks == null ? '' : teks) };
                }

                var items = (config.items || []).map(itemBaru);

                return {
                    items: items,
                    paragraf: !!config.paragraf,
                    tambah: function () {
                        this.items.push(itemBaru(''));
                    },
                    hapus: function (i) {
                        this.items.splice(i, 1);
                    },
                    naik: function (i) {
                        if (i > 0) {
                            var t = this.items[i - 1];
                            this.items[i - 1] = this.items[i];
                            this.items[i] = t;
                        }
                    },
                    turun: function (i) {
                        if (i < this.items.length - 1) {
                            var t = this.items[i + 1];
                            this.items[i + 1] = this.items[i];
                            this.items[i] = t;
                        }
                    },
                    serialize: function () {
                        return this.items.map(function (item) {
                            return rapikan(item.teks);
                        }).filter(function (teks) {
                            return teks !== '';
                        }).join('\n');
                    }
                };
            };
        })();
    </script>
@endsection
