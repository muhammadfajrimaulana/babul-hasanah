@php
    $get = fn (string $key) => (string) old('items.' . $key, $rowMap[$key]['value'] ?? '');

    $parse = function (string $key) use ($get): array {
        $hasil = [];

        foreach (preg_split('/\R+/', $get($key)) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $cells = array_map('trim', explode('|', $line, 2));
            $hasil[] = ['judul' => $cells[0] ?? '', 'ket' => $cells[1] ?? ''];
        }

        return $hasil;
    };

    $daftar = [
        'visi_page_misi' => [
            'judul' => 'Misi Pesantren',
            'ikon' => 'fa-list-check',
            'helper' => 'Tuliskan langkah-langkah pesantren untuk mewujudkan visi.',
            'label_judul' => 'Judul misi',
            'placeholder_judul' => 'Contoh: Pendalaman Ilmu Agama',
            'placeholder_ket' => 'Jelaskan misi ini secara singkat...',
            'tambah' => 'Tambah misi',
            'kosong' => 'Belum ada misi. Klik tombol di bawah untuk menambah.',
        ],
        'visi_page_nilai' => [
            'judul' => 'Nilai Utama',
            'ikon' => 'fa-gem',
            'helper' => 'Nilai-nilai yang ditanamkan dalam keseharian santri.',
            'label_judul' => 'Nama nilai',
            'placeholder_judul' => 'Contoh: Religius',
            'placeholder_ket' => 'Jelaskan nilai ini secara singkat...',
            'tambah' => 'Tambah nilai',
            'kosong' => 'Belum ada nilai. Klik tombol di bawah untuk menambah.',
        ],
    ];
@endphp

<div class="space-y-5">

    {{-- VISI --}}
    <section class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-900 sm:p-6">
        <div class="flex items-start gap-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20">
                <i class="fa-solid fa-eye"></i>
            </span>
            <div class="min-w-0">
                <h3 class="text-sm font-black text-slate-900 dark:text-white">Visi Pesantren</h3>
                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                    Tuliskan pernyataan visi pesantren dalam satu kalimat atau paragraf singkat.
                </p>
            </div>
        </div>

        <textarea name="items[visi_page_visi]" rows="4" maxlength="20000"
            placeholder="Contoh: Membangun Generasi Unggul dalam Penguasaan Kitab Kuning, Berakhlak Mulia, dan Berwawasan Luas."
            class="mt-4 w-full resize-y rounded-2xl border border-slate-300 bg-slate-50/40 px-4 py-3.5 text-[13px] font-semibold leading-relaxed text-slate-800 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-600 dark:bg-slate-800/60 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:bg-slate-800">{{ $get('visi_page_visi') }}</textarea>
    </section>

    {{-- MISI & NILAI --}}
    @foreach ($daftar as $key => $meta)
        <section class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-900 sm:p-6"
            x-data="{
                items: @js($parse($key)),
                tambah() { this.items.push({ judul: '', ket: '' }); },
                hapus(i) { this.items.splice(i, 1); },
                serialize() {
                    return this.items
                        .map(row => [(row.judul || '').trim(), (row.ket || '').trim()].join(' | '))
                        .filter(row => row.replace(/\|/g, '').trim() !== '')
                        .join('\n');
                }
            }">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20">
                        <i class="fa-solid {{ $meta['ikon'] }}"></i>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">{{ $meta['judul'] }}</h3>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">{{ $meta['helper'] }}</p>
                    </div>
                </div>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                    <span x-text="items.length"></span> item
                </span>
            </div>

            <div class="mt-4 space-y-3">
                <div x-show="items.length === 0"
                    class="rounded-2xl border border-dashed border-slate-300 px-4 py-6 text-center text-[11px] font-semibold text-slate-400 dark:border-slate-600">
                    {{ $meta['kosong'] }}
                </div>

                <template x-for="(item, index) in items" :key="index">
                    <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3 dark:border-slate-700/60 dark:bg-slate-800/40 sm:p-4">
                        <div class="mb-2.5 flex items-center justify-between gap-2">
                            <span class="text-[10px] font-black uppercase tracking-wider text-slate-400"
                                x-text="'Item ' + (index + 1)"></span>
                            <button type="button" x-on:click="hapus(index)"
                                class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10">
                                <i class="fa-solid fa-xmark text-[9px]"></i> Hapus
                            </button>
                        </div>

                        <div class="grid gap-2.5 sm:grid-cols-[minmax(0,0.9fr)_minmax(0,1.4fr)]">
                            <label class="block">
                                <span class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">{{ $meta['label_judul'] }}</span>
                                <input type="text" x-model="item.judul" maxlength="150"
                                    placeholder="{{ $meta['placeholder_judul'] }}"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">Penjelasan</span>
                                <textarea x-model="item.ket" rows="2" maxlength="1000"
                                    placeholder="{{ $meta['placeholder_ket'] }}"
                                    class="w-full resize-y rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs leading-relaxed text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"></textarea>
                            </label>
                        </div>
                    </div>
                </template>
            </div>

            <button type="button" x-on:click="tambah()"
                class="mt-3 inline-flex w-full items-center justify-center gap-1.5 rounded-2xl border-2 border-dashed border-slate-300 px-4 py-3 text-[11px] font-bold text-slate-500 transition hover:border-emerald-400 hover:bg-emerald-50/60 hover:text-emerald-700 dark:border-slate-600 dark:text-slate-300 dark:hover:border-emerald-500/50 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                <i class="fa-solid fa-plus text-[10px]"></i> {{ $meta['tambah'] }}
            </button>

            <input type="hidden" name="items[{{ $key }}]" value="{{ $get($key) }}" :value="serialize()">
        </section>
    @endforeach

    {{-- HARAPAN & KEBERLANJUTAN --}}
    <section class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-900 sm:p-6">
        <div class="flex items-start gap-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20">
                <i class="fa-solid fa-seedling"></i>
            </span>
            <div class="min-w-0">
                <h3 class="text-sm font-black text-slate-900 dark:text-white">Harapan &amp; Keberlanjutan</h3>
                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                    Tuliskan harapan dan arah pengembangan pesantren. Pisahkan antarbaris untuk membuat paragraf baru.
                </p>
            </div>
        </div>

        <textarea name="items[visi_page_bab5_body]" rows="10" maxlength="20000"
            placeholder="Tuliskan harapan dan keberlanjutan pesantren di sini..."
            class="mt-4 w-full resize-y rounded-2xl border border-slate-300 bg-slate-50/40 px-4 py-3.5 text-[13px] leading-relaxed text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-600 dark:bg-slate-800/60 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:bg-slate-800">{{ $get('visi_page_bab5_body') }}</textarea>
    </section>

    {{-- MOTTO --}}
    <section class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-900 sm:p-6">
        <div class="flex items-start gap-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20">
                <i class="fa-solid fa-star-and-crescent"></i>
            </span>
            <div class="min-w-0">
                <h3 class="text-sm font-black text-slate-900 dark:text-white">Motto Pesantren</h3>
                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                    Semboyan singkat yang tampil besar di bagian bawah halaman Visi &amp; Misi.
                </p>
            </div>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <label class="block">
                <span class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">Baris pertama</span>
                <input type="text" name="items[visi_page_motto]" value="{{ $get('visi_page_motto') }}" maxlength="200"
                    placeholder="Contoh: Berilmu, Beramal,"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
            </label>
            <label class="block">
                <span class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">Baris kedua (aksen emas)</span>
                <input type="text" name="items[visi_page_motto_accent]" value="{{ $get('visi_page_motto_accent') }}" maxlength="200"
                    placeholder="Contoh: Berakhlak Mulia”"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
            </label>
            <label class="block sm:col-span-2">
                <span class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">Label kecil di atas motto</span>
                <input type="text" name="items[visi_page_motto_label]" value="{{ $get('visi_page_motto_label') }}" maxlength="100"
                    placeholder="Contoh: Motto Pesantren"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
            </label>
        </div>
    </section>
</div>
