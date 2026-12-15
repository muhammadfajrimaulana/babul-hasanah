@extends('layouts.admin')

@section('title', 'Dashboard Pengurus - Pondok Pesantren Babul Hasanah')

@section('content')
    <div class="space-y-6">

        @include('dashboard.roles._hero', [
            'badge' => 'Pengurus',
            'ikon' => 'fa-mosque',
            'judul' => 'Dashboard Operasional Pesantren',
            'deskripsi' => 'Pantau perkembangan pesantren secara menyeluruh: jumlah santri, pendaftar baru, alumni, prestasi, dan sebaran per jenjang. Pengurus juga mengelola konten website (berita, galeri, info harian), menambah Data Santri, serta menambah/mengubah Data Alumni.',
        ])

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @include('dashboard.roles._stat', [
                'label' => 'Total Santri',
                'nilai' => number_format($totalSantri, 0, ',', '.'),
                'sub' => 'Seluruh jenjang',
                'ikon' => 'fa-people-group',
                'href' => route('admin.santri.index'),
            ])
            @include('dashboard.roles._stat', [
                'label' => 'Pendaftar Baru',
                'nilai' => number_format($totalPendaftar, 0, ',', '.'),
                'sub' => $pendaftarMenunggu.' menunggu verifikasi',
                'ikon' => 'fa-address-book',
                'ikonBg' => 'bg-sky-50 text-sky-600 dark:bg-sky-950/50 dark:text-sky-400',
                'href' => route('admin.pendaftaran.index'),
            ])
            @include('dashboard.roles._stat', [
                'label' => 'Alumni',
                'nilai' => number_format($totalAlumni, 0, ',', '.'),
                'sub' => 'Lulusan tercatat',
                'ikon' => 'fa-user-graduate',
                'ikonBg' => 'bg-violet-50 text-violet-600 dark:bg-violet-950/50 dark:text-violet-400',
                'href' => route('admin.alumni.index'),
            ])
            @include('dashboard.roles._stat', [
                'label' => 'Prestasi Santri',
                'nilai' => number_format($totalPrestasi, 0, ',', '.'),
                'sub' => 'Seluruh jenjang',
                'ikon' => 'fa-trophy',
                'ikonBg' => 'bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400',
                'href' => route('admin.prestasi.index'),
            ])
            @include('dashboard.roles._stat', [
                'label' => 'Berita Terbit',
                'nilai' => number_format($totalBerita, 0, ',', '.'),
                'sub' => 'Website pesantren',
                'ikon' => 'fa-newspaper',
                'ikonBg' => 'bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400',
                'href' => route('admin.berita.index'),
            ])
        </div>

        {{-- Akses cepat mengelola konten website --}}
        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-3">
                <h2 class="text-sm font-black text-slate-900 dark:text-white">Kelola Konten Website</h2>
                <p class="text-[10px] text-slate-400">Unggah berita, album galeri, dan info harian seperti Superadmin.</p>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <a href="{{ route('admin.berita.create') }}"
                    class="flex items-center gap-3 rounded-xl border border-slate-100 bg-slate-50/60 px-4 py-3 transition hover:border-emerald-200 hover:bg-white dark:border-slate-800 dark:bg-slate-800/40 dark:hover:bg-slate-800">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400">
                        <i class="fa-solid fa-newspaper text-xs"></i>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[11px] font-black text-slate-800 dark:text-slate-100">Tulis Berita</span>
                        <span class="block text-[10px] text-slate-400">Tambah &amp; unggah gambar</span>
                    </span>
                </a>
                <a href="{{ route('admin.galeri.create') }}"
                    class="flex items-center gap-3 rounded-xl border border-slate-100 bg-slate-50/60 px-4 py-3 transition hover:border-emerald-200 hover:bg-white dark:border-slate-800 dark:bg-slate-800/40 dark:hover:bg-slate-800">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-sky-50 text-sky-600 dark:bg-sky-950/50 dark:text-sky-400">
                        <i class="fa-solid fa-photo-film text-xs"></i>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[11px] font-black text-slate-800 dark:text-slate-100">Unggah Galeri</span>
                        <span class="block text-[10px] text-slate-400">Album foto &amp; video</span>
                    </span>
                </a>
                <a href="{{ route('admin.info.create', ['jenis' => 'info']) }}"
                    class="flex items-center gap-3 rounded-xl border border-slate-100 bg-slate-50/60 px-4 py-3 transition hover:border-emerald-200 hover:bg-white dark:border-slate-800 dark:bg-slate-800/40 dark:hover:bg-slate-800">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400">
                        <i class="fa-solid fa-bullhorn text-xs"></i>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[11px] font-black text-slate-800 dark:text-slate-100">Input Info Harian</span>
                        <span class="block text-[10px] text-slate-400">Info &amp; jadwal kegiatan</span>
                    </span>
                </a>
            </div>
        </div>

        {{-- Grafik pengumuman yang diunggah --}}
        @php
            $maksPengumuman = max(1, (int) $pengumumanBulanan->max('total'));
        @endphp
        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400">
                        <i class="fa-solid fa-bullhorn text-sm"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Pengumuman Diunggah</h2>
                        <p class="text-[10px] text-slate-400">Jumlah pengumuman yang dibuat per bulan (6 bulan terakhir).</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-1.5 text-center dark:border-slate-800 dark:bg-slate-800/40">
                        <p class="text-base font-black leading-tight text-amber-600 dark:text-amber-400">{{ number_format($jumlahPengumuman, 0, ',', '.') }}</p>
                        <p class="text-[8.5px] font-bold uppercase tracking-wider text-slate-400">Total</p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-1.5 text-center dark:border-slate-800 dark:bg-slate-800/40">
                        <p class="text-base font-black leading-tight text-emerald-600 dark:text-emerald-400">{{ number_format($pengumumanBulanIni, 0, ',', '.') }}</p>
                        <p class="text-[8.5px] font-bold uppercase tracking-wider text-slate-400">Bulan ini</p>
                    </div>
                    <a href="{{ route('admin.pengumuman.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 px-3.5 py-2 text-[10px] font-black text-white shadow-sm transition hover:bg-amber-600">
                        <i class="fa-solid fa-gear"></i> Kelola
                    </a>
                </div>
            </div>

            <div class="flex items-end gap-2 sm:gap-3">
                @foreach ($pengumumanBulanan as $bulan)
                    @php
                        $tinggi = $bulan['total'] > 0 ? max(6, round(($bulan['total'] / $maksPengumuman) * 100)) : 0;
                    @endphp
                    <div class="flex min-w-0 flex-1 flex-col items-center gap-1.5">
                        <span class="text-[10px] font-black text-slate-600 dark:text-slate-300">{{ $bulan['total'] }}</span>
                        <div class="flex h-36 w-full items-end" title="{{ $bulan['penuh'] }}: {{ $bulan['total'] }} pengumuman">
                            <div class="w-full rounded-t-lg bg-gradient-to-t from-amber-500 to-amber-300 transition-all duration-300 dark:from-amber-500 dark:to-amber-400"
                                style="height: {{ $tinggi }}%"></div>
                        </div>
                        <span class="truncate text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ $bulan['label'] }}</span>
                    </div>
                @endforeach
            </div>

            @if ($jumlahPengumuman === 0)
                <p class="mt-3 text-center text-[10px] text-slate-400">
                    Belum ada pengumuman yang diunggah. Gunakan tombol <b>Kelola</b> untuk membuat pengumuman pertama.
                </p>
            @endif
        </div>

        {{-- Sebaran per jenjang --}}
        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Sebaran per Jenjang</h2>
                    <p class="text-[10px] text-slate-400">Santri, pendaftar, dan alumni pada {{ count($jenjangStats) }} jenjang resmi.</p>
                </div>
                <a href="{{ route('admin.dashboard.jenjang') }}" class="text-[10px] font-bold text-emerald-600 hover:underline">Dashboard jenjang</a>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($jenjangStats as $j)
                    <a href="{{ route('admin.dashboard.jenjang', ['jenjang' => $j['slug']]) }}"
                        class="rounded-xl border border-slate-100 bg-slate-50/60 p-4 transition hover:border-emerald-200 hover:bg-white dark:border-slate-800 dark:bg-slate-800/40 dark:hover:bg-slate-800">
                        <div class="flex items-center gap-2">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg text-white" style="background: {{ $j['warna'] }}">
                                <i class="fa-solid {{ $j['ikon'] }} text-[11px]"></i>
                            </span>
                            <p class="text-[11px] font-black text-slate-800 dark:text-slate-100">{{ $j['kode'] }}</p>
                        </div>
                        <div class="mt-3 grid grid-cols-3 gap-1 text-center">
                            <div>
                                <p class="text-sm font-black text-slate-900 dark:text-white">{{ number_format($j['santri'], 0, ',', '.') }}</p>
                                <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Santri</p>
                            </div>
                            <div>
                                <p class="text-sm font-black text-slate-900 dark:text-white">{{ number_format($j['pendaftar'], 0, ',', '.') }}</p>
                                <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Daftar</p>
                            </div>
                            <div>
                                <p class="text-sm font-black text-slate-900 dark:text-white">{{ number_format($j['alumni'], 0, ',', '.') }}</p>
                                <p class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Alumni</p>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Komponen akses cepat per jenjang --}}
        @include('dashboard.roles._jenjang-akses', [
            'judul' => 'Akses Cepat per Jenjang',
            'deskripsi' => 'Lihat nilai, prestasi, data santri, dan alumni pada tiap jenjang (hanya baca).',
        ])

        {{-- Pendaftar terbaru --}}
        <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Pendaftar Terbaru</h2>
                    <p class="text-[10px] text-slate-400">Seluruh jenjang</p>
                </div>
                <a href="{{ route('admin.pendaftaran.index') }}" class="text-[10px] font-bold text-emerald-600 hover:underline">Lihat semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-[10px] uppercase tracking-wider text-slate-400 dark:bg-slate-800/50">
                            <th class="px-5 py-3 font-extrabold">Nama</th>
                            <th class="px-5 py-3 font-extrabold">Jenjang Tujuan</th>
                            <th class="px-5 py-3 font-extrabold">Status</th>
                            <th class="px-5 py-3 font-extrabold">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($pendaftarTerbaru as $p)
                            @php
                                $status = strtolower((string) ($p->status_pendaftaran ?? 'menunggu'));
                                $statusClass = match (true) {
                                    in_array($status, ['diterima', 'lulus'], true) => 'bg-emerald-50 text-emerald-700',
                                    in_array($status, ['ditolak', 'gagal'], true) => 'bg-red-50 text-red-600',
                                    default => 'bg-amber-50 text-amber-700',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                <td class="px-5 py-3 font-bold text-slate-700 dark:text-slate-200">{{ $p->nama_lengkap ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $p->jenjang_tujuan ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-lg px-2 py-1 text-[10px] font-bold {{ $statusClass }}">{{ ucfirst($status ?: 'menunggu') }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-500">{{ $p->created_at?->translatedFormat('d M Y') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-[11px] text-slate-400">Belum ada data pendaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                <i class="fa-solid fa-circle-info mr-1 text-emerald-600"></i>
                <b>Batas akses Pengurus:</b> membaca data pendaftaran, santri, prestasi, dan jenjang; membuat pengumuman yayasan;
                mengelola konten website (berita, galeri, info harian); menambah santri baru; serta menambah/mengubah/hapus
                Data Alumni termasuk unggah nilai/transkrip. Tombol ubah/hapus/import data santri tidak tersedia;
                percobaan membuka aksi tersebut akan ditolak (403).
            </p>
        </div>
    </div>
@endsection
