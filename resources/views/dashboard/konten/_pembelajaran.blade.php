@php
    $get = fn (string $key) => (string) old('items.' . $key, $rowMap[$key]['value'] ?? '');

    $parse = function (string $key, int $parts = 2) use ($get): array {
        $hasil = [];

        foreach (preg_split('/\R+/', $get($key)) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $cells = array_map('trim', explode('|', $line, $parts));

            if ($parts === 2) {
                $hasil[] = ['judul' => $cells[0] ?? '', 'ket' => $cells[1] ?? ''];
            } else {
                $hasil[] = [
                    'judul' => $cells[0] ?? '',
                    'ket' => $cells[1] ?? '',
                    'kitab' => $cells[2] ?? '',
                ];
            }
        }

        return $hasil;
    };

    $daftar = [
        'pembelajaran_jalur' => [
            'judul' => 'Jalur Belajar',
            'ikon' => 'fa-route',
            'helper' => 'Jelaskan sistem pembelajaran dan daftar jalur yang ditempuh santri.',
            'pengantar_key' => 'pembelajaran_jalur_desc',
            'pengantar_label' => 'Pengantar jalur belajar',
            'pengantar_placeholder' => 'Tuliskan gambaran umum sistem pembelajaran di pesantren...',
            'field_judul' => 'Nama jalur',
            'placeholder_judul' => 'Contoh: Kajian kitab kuning',
            'placeholder_ket' => 'Jelaskan jalur ini secara singkat...',
            'kitab' => false,
            'tambah' => 'Tambah jalur',
            'kosong' => 'Belum ada jalur. Klik tombol di bawah untuk menambah.',
        ],
        'pembelajaran_kajian' => [
            'judul' => 'Kajian & Kitab',
            'ikon' => 'fa-book-open-reader',
            'helper' => 'Daftar bidang ilmu yang dipelajari santri beserta kitabnya.',
            'pengantar_key' => 'pembelajaran_kajian_desc',
            'pengantar_label' => 'Pengantar kajian',
            'pengantar_placeholder' => 'Tuliskan pengantar singkat bagian kajian...',
            'field_judul' => 'Bidang kajian',
            'placeholder_judul' => 'Contoh: Fiqih',
            'placeholder_ket' => 'Jelaskan bidang kajian ini secara singkat...',
            'placeholder_kitab' => 'Contoh: Safinatun Najah, Fathul Qorib',
            'kitab' => true,
            'tambah' => 'Tambah bidang kajian',
            'kosong' => 'Belum ada bidang kajian. Klik tombol di bawah untuk menambah.',
        ],
        'pembelajaran_metode' => [
            'judul' => 'Metode Pembelajaran',
            'ikon' => 'fa-chalkboard-user',
            'helper' => 'Cara-cara santri belajar di pesantren.',
            'pengantar_key' => 'pembelajaran_metode_desc',
            'pengantar_label' => 'Pengantar metode',
            'pengantar_placeholder' => 'Tuliskan pengantar singkat metode pembelajaran...',
            'field_judul' => 'Nama metode',
            'placeholder_judul' => 'Contoh: Sorogan',
            'placeholder_ket' => 'Jelaskan metode ini secara singkat...',
            'kitab' => false,
            'tambah' => 'Tambah metode',
            'kosong' => 'Belum ada metode. Klik tombol di bawah untuk menambah.',
        ],
    ];
@endphp

<div class="space-y-5">

    {{-- ============ JALUR, KAJIAN, METODE ============ --}}
    @foreach ($daftar as $key => $meta)
        @php $parts = $meta['kitab'] ? 3 : 2; @endphp

        <section class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-900 sm:p-6"
            x-data="{
                withKitab: {{ $meta['kitab'] ? 'true' : 'false' }},
                items: @js($parse($key, $parts)),
                tambah() {
                    this.items.push({ judul: '', ket: '', kitab: '' });
                },
                hapus(i) { this.items.splice(i, 1); },
                serialize() {
                    return this.items
                        .map(row => {
                            let cells = [(row.judul || '').trim(), (row.ket || '').trim()];
                            if (this.withKitab) cells.push((row.kitab || '').trim());
                            return cells.join(' | ');
                        })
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

            {{-- Pengantar --}}
            <label class="mt-4 block">
                <span class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">{{ $meta['pengantar_label'] }}</span>
                <textarea name="items[{{ $meta['pengantar_key'] }}]" rows="2" maxlength="20000"
                    placeholder="{{ $meta['pengantar_placeholder'] }}"
                    class="w-full resize-y rounded-xl border border-slate-300 bg-slate-50/40 px-3.5 py-2.5 text-xs leading-relaxed text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-600 dark:bg-slate-800/60 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:bg-slate-800">{{ $get($meta['pengantar_key']) }}</textarea>
            </label>

            {{-- Daftar item --}}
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

                        <div class="grid gap-2.5 sm:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)]">
                            <label class="block">
                                <span class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">{{ $meta['field_judul'] }}</span>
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

                        @if ($meta['kitab'])
                            <label class="mt-2.5 block">
                                <span class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">Kitab yang dikaji <span class="font-normal text-slate-400">(pisahkan dengan koma)</span></span>
                                <input type="text" x-model="item.kitab" maxlength="1000"
                                    placeholder="{{ $meta['placeholder_kitab'] }}"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            </label>
                        @endif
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

    {{-- ============ AJAKAN PENDAFTARAN (CTA) ============ --}}
    <section class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-900 sm:p-6">
        <div class="flex items-start gap-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20">
                <i class="fa-solid fa-bullhorn"></i>
            </span>
            <div class="min-w-0">
                <h3 class="text-sm font-black text-slate-900 dark:text-white">Ajakan Pendaftaran</h3>
                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                    Kartu hijau di bagian bawah halaman Pembelajaran.
                </p>
            </div>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <label class="block sm:col-span-2">
                <span class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">Judul ajakan</span>
                <input type="text" name="items[pembelajaran_cta_title]" value="{{ $get('pembelajaran_cta_title') }}" maxlength="200"
                    placeholder="Contoh: Siap belajar bersama kami?"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
            </label>
            <label class="block sm:col-span-2">
                <span class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">Deskripsi ajakan</span>
                <textarea name="items[pembelajaran_cta_desc]" rows="2" maxlength="1000"
                    placeholder="Contoh: Mulai langkah pertama menuju ilmu yang bermanfaat dan akhlak yang mulia."
                    class="w-full resize-y rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs leading-relaxed text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">{{ $get('pembelajaran_cta_desc') }}</textarea>
            </label>
            <label class="block">
                <span class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">Teks tombol</span>
                <input type="text" name="items[pembelajaran_cta_button]" value="{{ $get('pembelajaran_cta_button') }}" maxlength="100"
                    placeholder="Contoh: Daftar online"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
            </label>
            <label class="block">
                <span class="mb-1 block text-[10px] font-bold text-slate-500 dark:text-slate-400">Tautan tombol</span>
                <input type="text" name="items[pembelajaran_cta_url]" value="{{ $get('pembelajaran_cta_url') }}" maxlength="255"
                    placeholder="Contoh: /pendaftaran"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 shadow-sm transition placeholder:font-normal placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
            </label>
        </div>
    </section>
</div>
