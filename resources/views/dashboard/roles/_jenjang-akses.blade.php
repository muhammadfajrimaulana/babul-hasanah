@php
    $pengguna = auth()->user();
    $bolehNilai = $pengguna->bisa('akademik.ubah');
    $bolehPrestasi = $pengguna->bisa('prestasi.ubah');
    $peran = \App\Support\Akses::normalisasi($pengguna->role);
    // Pengurus tetap boleh membuka form dalam mode baca seperti sebelumnya.
    $bolehFormNilai = $bolehNilai || $peran === 'pengurus';
    $bolehFormPrestasi = $bolehPrestasi || $peran === 'pengurus';
    $bolehAlumni = $pengguna->bisa('alumni.lihat');
    $statistik = $jenjangStats ?? \App\Support\RekapJenjang::ringkasan();
    $judul = $judul ?? 'Akses Cepat per Jenjang';
    $deskripsi = $deskripsi ?? 'Input nilai & prestasi serta lihat data santri dan alumni pada tiap jenjang.';
@endphp

<section id="akses-jenjang"
    class="overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
    {{-- HEADER --}}
    <div
        class="relative overflow-hidden border-b border-slate-100 bg-gradient-to-r from-emerald-50 via-white to-white px-5 py-4 dark:border-slate-800 dark:from-emerald-500/10 dark:via-slate-900 dark:to-slate-900 sm:px-6">
        <div
            class="pointer-events-none absolute -right-8 -top-12 text-[110px] leading-none text-emerald-900/5 dark:text-emerald-300/5">
            <i class="fa-solid fa-layer-group"></i>
        </div>

        <div class="relative flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex min-w-0 items-start gap-3">
                <span
                    class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-700 text-white shadow-sm shadow-emerald-900/20">
                    <i class="fa-solid fa-layer-group text-sm"></i>
                </span>
                <div class="min-w-0">
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">{{ $judul }}</h2>
                    <div class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                        {{ $deskripsi }}
                    </div>
                </div>
            </div>

            @unless ($bolehNilai)
                <span
                    class="inline-flex shrink-0 items-center gap-1.5 self-start rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-[10px] font-black text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 sm:self-auto">
                    <i class="fa-solid fa-eye text-emerald-600 dark:text-emerald-400"></i> Hanya baca
                </span>
            @endunless
        </div>
    </div>

    {{-- PENCARIAN --}}
    <div
        class="flex flex-col gap-3 border-b border-slate-100 px-5 py-3 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div class="relative w-full sm:max-w-xs">
            <i
                class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
            <input id="akses-jenjang-cari" type="search" autocomplete="off"
                placeholder="Cari kode atau nama jenjang..."
                class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pl-9 pr-3 text-[11px] font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:placeholder:text-slate-500 dark:focus:bg-slate-800">
        </div>
        <div class="text-[10px] font-semibold text-slate-400">
            <span id="akses-jenjang-hitung">{{ count($statistik) }}</span> jenjang ditampilkan · klik nama jenjang untuk
            membuka dashboard
        </div>
    </div>

    {{-- KARTU JENJANG --}}
    <div id="akses-jenjang-grid" class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-3">
        @forelse ($statistik as $j)
            <article class="akses-jenjang-kartu group rounded-2xl border border-slate-200/80 bg-white p-4 transition duration-200 hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-lg hover:shadow-emerald-900/5 focus-within:border-emerald-400 dark:border-slate-800 dark:bg-slate-800/40 dark:hover:border-emerald-500/40"
                data-cari="{{ mb_strtolower($j['kode'] . ' ' . $j['nama']) }}">
                <div class="flex items-start justify-between gap-3">
                    <a href="{{ route('admin.dashboard.jenjang', ['jenjang' => $j['slug']]) }}"
                        class="flex min-w-0 items-center gap-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500/40"
                        aria-label="Buka dashboard {{ $j['nama'] }}">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-white shadow-sm"
                            style="background: {{ $j['warna'] }}">
                            <i class="fa-solid {{ $j['ikon'] }} text-xs"></i>
                        </span>
                        <span class="min-w-0">
                            <span
                                class="block truncate text-[12px] font-black text-slate-900 transition group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300">{{ $j['kode'] }}</span>
                            <span class="block truncate text-[10px] text-slate-400" title="{{ $j['nama'] }}">{{ $j['nama'] }}</span>
                        </span>
                    </a>
                    <span
                        class="shrink-0 rounded-xl bg-emerald-50 px-2.5 py-1 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                        {{ number_format($j['santri'], 0, ',', '.') }} santri
                    </span>
                </div>

                <div class="mt-3 grid grid-cols-3 gap-2 rounded-xl bg-slate-50 p-2.5 dark:bg-slate-900/50">
                    <div class="text-center">
                        <div class="text-[13px] font-black text-slate-800 dark:text-slate-100">
                            {{ number_format($j['santri'], 0, ',', '.') }}</div>
                        <div class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Santri</div>
                    </div>
                    <div class="border-x border-slate-200 text-center dark:border-slate-700">
                        <div class="text-[13px] font-black text-slate-800 dark:text-slate-100">
                            {{ number_format($j['pendaftar'], 0, ',', '.') }}</div>
                        <div class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Pendaftar</div>
                    </div>
                    <div class="text-center">
                        <div class="text-[13px] font-black text-slate-800 dark:text-slate-100">
                            {{ number_format($j['alumni'], 0, ',', '.') }}</div>
                        <div class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Alumni</div>
                    </div>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-2">
                    @if ($bolehFormNilai)
                        <a href="{{ route('admin.dashboard.jenjang.nilai.form', ['jenjang' => $j['slug']]) }}"
                            class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-2 py-2 transition hover:border-emerald-300 hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:hover:bg-emerald-500/20">
                            <i class="fa-solid {{ $bolehNilai ? 'fa-pen-to-square' : 'fa-book-open-reader' }} text-emerald-700 dark:text-emerald-400"></i>
                            <span
                                class="text-[10px] font-black text-emerald-800 dark:text-emerald-300">{{ $bolehNilai ? 'Input Nilai' : 'Nilai' }}</span>
                        </a>
                    @endif
                    @if ($bolehFormPrestasi)
                        <a href="{{ route('admin.dashboard.jenjang.prestasi.form', ['jenjang' => $j['slug']]) }}"
                            class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50 px-2 py-2 transition hover:border-amber-300 hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-500/30 dark:border-amber-500/30 dark:bg-amber-500/10 dark:hover:bg-amber-500/20">
                            <i class="fa-solid {{ $bolehPrestasi ? 'fa-trophy' : 'fa-medal' }} text-amber-700 dark:text-amber-400"></i>
                            <span
                                class="text-[10px] font-black text-amber-800 dark:text-amber-300">{{ $bolehPrestasi ? 'Input Prestasi' : 'Prestasi' }}</span>
                        </a>
                    @endif
                    <a href="{{ route('admin.dashboard.jenjang', ['jenjang' => $j['slug']]) }}"
                        class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2 py-2 transition hover:border-emerald-300 hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10">
                        <i class="fa-solid fa-people-group text-slate-500 dark:text-slate-400"></i>
                        <span class="text-[10px] font-bold text-slate-700 dark:text-slate-300">Data Santri</span>
                    </a>
                    @if ($bolehAlumni)
                        <a href="{{ route('admin.alumni.index', ['jenjang' => $j['slug']]) }}"
                            class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2 py-2 transition hover:border-emerald-300 hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10">
                            <i class="fa-solid fa-user-graduate text-slate-500 dark:text-slate-400"></i>
                            <span class="text-[10px] font-bold text-slate-700 dark:text-slate-300">Data Alumni</span>
                        </a>
                    @endif
                </div>
            </article>
        @empty
            <div
                class="rounded-2xl border border-dashed border-slate-200 px-4 py-10 text-center text-[11px] text-slate-400 dark:border-slate-700 sm:col-span-2 xl:col-span-3">
                Belum ada data jenjang.
            </div>
        @endforelse
    </div>

    {{-- KOSONG KARENA PENCARIAN --}}
    <div id="akses-jenjang-kosong" hidden
        class="border-t border-slate-100 px-5 py-10 text-center dark:border-slate-800">
        <i class="fa-solid fa-magnifying-glass mb-2 block text-2xl text-emerald-300 dark:text-emerald-500/50"></i>
        <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">Jenjang tidak ditemukan. Coba kata kunci
            lain.</div>
    </div>

    <script>
        (function () {
            const input = document.getElementById('akses-jenjang-cari');
            const grid = document.getElementById('akses-jenjang-grid');
            if (!input || !grid) return;

            const kartu = Array.from(grid.querySelectorAll('.akses-jenjang-kartu'));
            const hitung = document.getElementById('akses-jenjang-hitung');
            const kosong = document.getElementById('akses-jenjang-kosong');

            input.addEventListener('input', function () {
                const cari = this.value.trim().toLowerCase();
                let tampil = 0;

                kartu.forEach(function (el) {
                    const cocok = (el.dataset.cari || '').includes(cari);
                    el.hidden = !cocok;
                    if (cocok) tampil++;
                });

                if (hitung) hitung.textContent = tampil;
                if (kosong) kosong.hidden = tampil !== 0;
            });
        })();
    </script>
</section>
