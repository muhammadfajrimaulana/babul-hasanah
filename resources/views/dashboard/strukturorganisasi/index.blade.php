@extends('layouts.admin')

@section('title', 'Struktur Organisasi - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $kategoriLabel = \App\Models\StrukturOrganisasi::KATEGORI;
        $labelAktif = $kategoriLabel[$kategori] ?? 'Struktur Organisasi';
        $totalSemua = collect($jumlah)->sum();
        $aktifCount = $items->filter(fn ($it) => (bool) $it->aktif)->count();
        $nonaktifCount = $items->count() - $aktifCount;

        $statusInfo = fn ($it) => $it->aktif
            ? ['label' => 'Tampil', 'kunci' => 'tampil',
                'kelas' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                'ikon' => 'fa-eye']
            : ['label' => 'Disembunyikan', 'kunci' => 'disembunyikan',
                'kelas' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                'ikon' => 'fa-eye-slash'];
    @endphp

    <div class="space-y-6 pb-8" x-data="{ statusAktif: 'semua' }">
        <span id="statusStrukturAktif" x-text="statusAktif" class="hidden"></span>

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-sitemap"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-200">Profil pesantren</p>
                        <h1 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">Struktur Organisasi</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Kelola bagan pengurus, ketua jenjang, dan bidang pelayanan yang tampil di halaman publik.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-users-gear"></i> {{ $items->count() }} di kategori ini
                    </span>
                    <a href="{{ route('profil.struktur-organisasi') }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/30">
                        <i class="fa-solid fa-up-right-from-square"></i> Lihat Publik
                    </a>
                    <a href="{{ route('admin.struktur.create', ['kategori' => $kategori]) }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white/50">
                        <i class="fa-solid fa-plus"></i> Tambah
                    </a>
                </div>
            </div>
        </section>

        {{-- TAB KATEGORI --}}
        <section class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            @foreach ($kategoriLabel as $key => $label)
                <a href="{{ route('admin.struktur.index', ['kategori' => $key]) }}"
                    @class([
                        'flex items-center justify-between gap-3 rounded-2xl border px-4 py-4 transition',
                        'border-emerald-500 bg-emerald-600 text-white shadow-sm' => $kategori === $key,
                        'border-slate-100 bg-white text-slate-600 hover:border-emerald-200 hover:bg-emerald-50/50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300' => $kategori !== $key,
                    ])>
                    <span class="flex min-w-0 items-center gap-2.5">
                        <span @class([
                            'grid h-8 w-8 shrink-0 place-items-center rounded-xl text-xs',
                            'bg-white/15 text-white' => $kategori === $key,
                            'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400' => $kategori !== $key,
                        ])>
                            <i class="fa-solid {{ $key === 'bagan' ? 'fa-sitemap' : ($key === 'jenjang' ? 'fa-graduation-cap' : 'fa-hand-holding-heart') }}"></i>
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate text-xs font-black">{{ $label }}</span>
                            <span @class([
                                'text-[10px]',
                                'text-emerald-100' => $kategori === $key,
                                'text-slate-400' => $kategori !== $key,
                            ])>{{ $kategori === $key ? 'Sedang dibuka' : 'Klik untuk membuka' }}</span>
                        </span>
                    </span>
                    <span @class([
                        'shrink-0 rounded-lg px-2.5 py-1 text-[11px] font-black',
                        'bg-white/15 text-white' => $kategori === $key,
                        'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' => $kategori !== $key,
                    ])>{{ (int) ($jumlah[$key] ?? 0) }}</span>
                </a>
            @endforeach
        </section>

        {{-- RINGKASAN --}}
        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Kategori ini</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $items->count() }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">{{ $labelAktif }}</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-sitemap"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Tampil</p>
                        <p class="mt-1 text-2xl font-black text-emerald-700 dark:text-emerald-400">{{ $aktifCount }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Terlihat di publik</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-eye"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Disembunyikan</p>
                        <p class="mt-1 text-2xl font-black text-slate-700 dark:text-slate-300">{{ $nonaktifCount }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Tersimpan, tidak tayang</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                        <i class="fa-solid fa-eye-slash"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total seluruh</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $totalSemua }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Semua kategori</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-400">
                        <i class="fa-solid fa-layer-group"></i>
                    </span>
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

        @if (session('error'))
            <div
                class="flex items-center gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-triangle-exclamation text-sm text-rose-600 dark:text-rose-400"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- PENCARIAN & FILTER --}}
        <section
            class="rounded-3xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Cari struktur</h2>
                    <p class="text-[10px] text-slate-400">Cari nama, jabatan, kode jenjang, atau keterangan.</p>
                </div>
                <span
                    class="rounded-lg bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    Menampilkan <span id="jumlah-terlihat">{{ $items->count() }}</span> dari {{ $items->count() }}
                </span>
            </div>

            <div class="relative">
                <i
                    class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                <input id="liveSearchInput" type="text" onkeyup="filterStrukturData()" placeholder="Ketik kata kunci..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-3 text-xs text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-1.5">
                <button type="button" @click="statusAktif = 'semua'; $nextTick(() => filterStrukturData())"
                    :class="statusAktif === 'semua'
                        ? 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900'
                        : 'bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400'"
                    class="rounded-xl px-3 py-2 text-[11px] font-bold transition">
                    Semua
                </button>
                <button type="button" @click="statusAktif = 'tampil'; $nextTick(() => filterStrukturData())"
                    :class="statusAktif === 'tampil'
                        ? 'bg-emerald-600 text-white'
                        : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300'"
                    class="rounded-xl px-3 py-2 text-[11px] font-bold transition">
                    Tampil <span class="opacity-70">{{ $aktifCount }}</span>
                </button>
                <button type="button" @click="statusAktif = 'disembunyikan'; $nextTick(() => filterStrukturData())"
                    :class="statusAktif === 'disembunyikan'
                        ? 'bg-slate-700 text-white dark:bg-slate-200 dark:text-slate-900'
                        : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300'"
                    class="rounded-xl px-3 py-2 text-[11px] font-bold transition">
                    Disembunyikan <span class="opacity-70">{{ $nonaktifCount }}</span>
                </button>
                <button type="button"
                    @click="statusAktif = 'semua'; document.getElementById('liveSearchInput').value = ''; $nextTick(() => filterStrukturData())"
                    title="Reset pencarian dan filter"
                    class="grid h-8 w-8 place-items-center rounded-xl border border-slate-200 text-slate-400 transition hover:text-slate-700 dark:border-slate-700 dark:hover:text-slate-200">
                    <i class="fa-solid fa-rotate-left text-xs"></i>
                </button>
            </div>
        </section>

        {{-- DAFTAR STRUKTUR --}}
        <section
            class="overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div
                class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span
                        class="grid h-9 w-9 place-items-center rounded-xl bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                        <i class="fa-solid fa-table-list"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Daftar {{ strtolower($labelAktif) }}</h2>
                        <p class="text-[10px] text-slate-400">Klik ikon pensil untuk mengubah, tong sampah untuk menghapus.</p>
                    </div>
                </div>
                <span
                    class="self-start rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300 sm:self-center">
                    {{ $items->count() }} data tersimpan
                </span>
            </div>

            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($items as $it)
                    @php
                        $info = $statusInfo($it);
                        $level = $kategori === 'bagan' ? min((int) ($it->level ?? 0), 4) : 0;
                        $keyword = implode(' ', array_filter([
                            $it->nama, $it->jabatan, $it->kode, $it->keterangan,
                        ]));

                        if ($kategori === 'bagan') {
                            $keterangan = $it->jabatan ?: '-';
                        } elseif ($kategori === 'jenjang') {
                            $keterangan = 'Ketua '.$it->kode.($it->keterangan ? ' · '.$it->keterangan : '');
                        } else {
                            $keterangan = $it->keterangan ?: '-';
                        }
                    @endphp
                    <div class="flex items-center gap-3 px-4 py-3.5 transition hover:bg-emerald-50/40 dark:hover:bg-slate-800/40 sm:gap-4 sm:px-5 struktur-search-row"
                        data-id="{{ $it->id }}" data-status="{{ $info['kunci'] }}"
                        data-keyword="{{ strtolower($keyword) }}"
                        @if ($level > 0) style="margin-left: {{ $level * 20 }}px" @endif>

                        @if ($kategori === 'bagan' && $level > 0)
                            <span class="hidden shrink-0 text-slate-300 dark:text-slate-600 sm:inline">
                                <i class="fa-solid fa-turn-up fa-rotate-90 text-xs"></i>
                            </span>
                        @endif

                        <div
                            class="relative grid h-11 w-11 shrink-0 place-items-center overflow-hidden rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <i class="fa-solid {{ $it->ikon ?: 'fa-user' }}"></i>
                            @if ($it->foto_url)
                                <img src="{{ $it->foto_url }}" alt="{{ $it->nama }}"
                                    class="absolute inset-0 h-full w-full object-cover">
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-black text-slate-900 dark:text-white">{{ $it->nama }}</p>
                            <p class="mt-0.5 truncate text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $keterangan }}
                            </p>
                        </div>

                        <div class="hidden shrink-0 items-center gap-2.5 sm:flex">
                            <span class="text-[10px] font-bold text-slate-400">Urutan {{ $it->urutan }}</span>
                            <span
                                class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $info['kelas'] }}">
                                <i class="fa-solid {{ $info['ikon'] }} text-[9px]"></i> {{ $info['label'] }}
                            </span>
                        </div>

                        <div class="flex shrink-0 items-center gap-1.5">
                            <a href="{{ route('admin.struktur.edit', $it) }}" title="Ubah"
                                class="grid h-9 w-9 place-items-center rounded-xl bg-amber-50 text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300">
                                <i class="fa-solid fa-pen text-xs"></i>
                            </a>
                            <form action="{{ route('admin.struktur.destroy', $it) }}" method="POST"
                                onsubmit="return confirm(@js('Hapus ' . $it->nama . '?'))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Hapus"
                                    class="grid h-9 w-9 place-items-center rounded-xl bg-rose-50 text-rose-700 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                    <i class="fa-solid fa-trash text-xs"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-14 text-center">
                        <span
                            class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                            <i class="fa-solid fa-sitemap text-lg"></i>
                        </span>
                        <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">Belum ada data di kategori ini</p>
                        <a href="{{ route('admin.struktur.create', ['kategori' => $kategori]) }}"
                            class="mt-4 inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-700">
                            <i class="fa-solid fa-plus"></i> Tambah sekarang
                        </a>
                    </div>
                @endforelse
            </div>

            <div id="noStrukturResult"
                class="hidden border-t border-slate-100 px-5 py-12 text-center text-xs text-slate-400 dark:border-slate-800 dark:text-slate-500">
                <i class="fa-regular fa-face-frown mb-2 block text-2xl text-slate-300 dark:text-slate-600"></i>
                <p class="font-bold">Data yang dicari tidak ditemukan.</p>
                <p class="mt-1">Coba kata kunci lain atau ubah filter status.</p>
            </div>

            @if ($kategori === 'bagan')
                <p class="border-t border-slate-100 px-5 py-4 text-[11px] leading-relaxed text-slate-400 dark:border-slate-800">
                    <i class="fa-solid fa-circle-info mr-1"></i>
                    Susunan bagan mengikuti pilihan <b>Atasan</b>. Data tanpa atasan menjadi puncak bagan. Bawahan dari data
                    yang disembunyikan ikut tidak tampil di halaman publik.
                </p>
            @endif
        </section>
    </div>

    <script>
        function filterStrukturData() {
            const input = document.getElementById('liveSearchInput').value.toLowerCase().trim();
            const penanda = document.getElementById('statusStrukturAktif');
            const status = penanda ? penanda.textContent.trim() : 'semua';
            const items = document.querySelectorAll('.struktur-search-row');
            const ditemukan = new Set();

            items.forEach(function (item) {
                const keyword = (item.getAttribute('data-keyword') || '').toLowerCase();
                const statusItem = item.getAttribute('data-status') || 'tampil';
                const cocok = keyword.includes(input) && (status === 'semua' || statusItem === status);

                item.style.display = cocok ? '' : 'none';
                if (cocok) {
                    ditemukan.add(item.getAttribute('data-id'));
                }
            });

            const jumlah = document.getElementById('jumlah-terlihat');
            if (jumlah) {
                jumlah.textContent = ditemukan.size;
            }

            const kosong = document.getElementById('noStrukturResult');
            if (kosong) {
                if (ditemukan.size === 0 && items.length > 0) {
                    kosong.classList.remove('hidden');
                } else {
                    kosong.classList.add('hidden');
                }
            }
        }
    </script>
@endsection
