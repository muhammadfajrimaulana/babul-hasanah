@extends('layouts.alumni')

@section('title', 'Dashboard Alumni')

@section('content')
    @php
        $card = 'rounded-[22px] border border-[#e4e0d4] bg-white p-5 shadow-sm sm:p-6';
        $label = 'text-[10px] font-extrabold uppercase tracking-wider text-[#6b756f]';
        $box = 'rounded-2xl border border-[#e4e0d4] bg-[#fbfaf6] p-3.5';
        $kelasTerakhir = $riwayatTerakhir?->kelas ?: ($santri?->kelas ?: '-');
        $kamarTerakhir = $riwayatTerakhir?->kamar ?: ($santri?->kamar ?: '-');
        $jenjangTerakhir = $riwayatTerakhir?->jenjang ?: ($alumni->jenjang ?: ($santri?->jenjang_pendidikan ?: '-'));
        $namaTampil = $alumni->nama ?? $santri?->nama_lengkap ?? Auth::user()->name;
        $fotoAlumni = $alumni->foto_url;
        $inisial = collect(preg_split('/\s+/', trim((string) $namaTampil)))->filter()->take(2)
            ->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
        $legalisirProses = $alumni->legalisir?->whereIn('status', ['menunggu', 'diproses'])->count() ?? 0;
    @endphp

    <div class="space-y-4 sm:space-y-[22px]">
        {{-- HERO --}}
        <section class="relative overflow-hidden rounded-[22px] bg-gradient-to-br from-[#17402f] via-[#1d4d3a] to-[#0b1f17] p-5 text-white shadow-lg sm:p-8">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-20 h-56 w-56 rounded-full bg-[#2fe0a0]/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-8 right-2 text-[130px] leading-none text-white/5">
                <i class="fa-solid fa-user-graduate"></i>
            </div>

            <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-start gap-4">
                    <span class="relative grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-2xl bg-white/10 text-xl font-black text-[#f1eee6] ring-1 ring-white/20 sm:h-16 sm:w-16 sm:text-2xl">
                        @if ($fotoAlumni)
                            <img src="{{ $fotoAlumni }}" alt="Foto {{ $namaTampil }}" loading="lazy"
                                class="absolute inset-0 h-full w-full object-cover" onerror="this.style.display='none'">
                        @endif
                        <span>{{ $inisial ?: 'A' }}</span>
                    </span>
                    <div class="min-w-0">
                        <span class="inline-block rounded-full border border-[#2fe0a0]/30 bg-[#2fe0a0]/15 px-3 py-1 text-[9px] font-extrabold uppercase tracking-wider text-[#2fe0a0]">
                            Alumni
                        </span>
                        <h1 class="mt-1.5 text-xl font-extrabold leading-tight sm:text-3xl">{{ $namaTampil }}</h1>
                        <p class="mt-1 text-[11px] leading-relaxed text-white/70 sm:text-[13px]">
                            {{ \App\Support\Jenjang::label($jenjangTerakhir) ?: '-' }}
                            · Kelas terakhir {{ $kelasTerakhir }}
                            · Kamar {{ $kamarTerakhir }}
                            · Lulus {{ $alumni->tahun_lulus ?: '-' }}
                        </p>
                        <p class="mt-1 font-mono text-[10px] text-[#2fe0a0] sm:text-[11px]">
                            <i class="fa-solid fa-certificate mr-1"></i>
                            No. Ijazah: {{ $alumni->nomor_ijazah ?: 'Belum diinput Admin Jenjang' }}
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('alumni.dokumen') }}"
                        class="inline-flex items-center gap-2 rounded-full bg-[#f1eee6] px-4 py-2.5 text-[11px] font-extrabold text-[#17402f] transition hover:bg-white">
                        <i class="fa-solid fa-download"></i> Unduh Dokumen
                    </a>
                    <a href="{{ route('alumni.profil') }}"
                        class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/5 px-4 py-2.5 text-[11px] font-extrabold text-white transition hover:bg-white/10">
                        <i class="fa-solid fa-id-card"></i> Profil
                    </a>
                </div>
            </div>
        </section>

        {{-- STATS --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-[22px] xl:grid-cols-4">
            <div class="{{ $card }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="{{ $label }}">Total Hafalan</p>
                        <p class="mt-1 text-2xl font-extrabold text-[#0e9f73]">{{ number_format($totalHafalan, 0, ',', '.') }}</p>
                    </div>
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[#eaf7f2] text-sm text-[#0e9f73]">
                        <i class="fa-solid fa-book-quran"></i>
                    </span>
                </div>
                <p class="mt-1 line-clamp-2 text-[10px] text-[#6b756f]">{{ $hafalanTerakhir ? 'Terakhir: '.$hafalanTerakhir->surat : 'Belum ada catatan' }}</p>
            </div>
            <div class="{{ $card }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="{{ $label }}">Mata Pelajaran</p>
                        <p class="mt-1 text-2xl font-extrabold text-[#b7791f]">{{ $nilaiAkhir->count() }}</p>
                    </div>
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-amber-50 text-sm text-[#b7791f]">
                        <i class="fa-solid fa-book-open"></i>
                    </span>
                </div>
                <p class="mt-1 text-[10px] text-[#6b756f]">Nilai final terbit &amp; terkunci</p>
            </div>
            <div class="{{ $card }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="{{ $label }}">Kehadiran</p>
                        <p class="mt-1 text-2xl font-extrabold text-[#0e9f73]">{{ number_format((int) ($presensi['hadir'] ?? 0), 0, ',', '.') }}</p>
                    </div>
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[#eaf7f2] text-sm text-[#0e9f73]">
                        <i class="fa-solid fa-clipboard-check"></i>
                    </span>
                </div>
                <p class="mt-1 text-[10px] text-[#6b756f]">Total presensi hadir tercatat</p>
            </div>
            <div class="{{ $card }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="{{ $label }}">Pelanggaran</p>
                        <p class="mt-1 text-2xl font-extrabold text-[#a02b2b]">{{ $pelanggaran->count() }}</p>
                    </div>
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-rose-50 text-sm text-[#a02b2b]">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </span>
                </div>
                <p class="mt-1 text-[10px] text-[#6b756f]">Bagian dari riwayat pesantren</p>
            </div>
        </div>

        {{-- AKSES CEPAT --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-[22px]">
            @php
                $aksesCepat = [
                    ['label' => 'Nilai & Riwayat', 'desc' => 'Lihat seluruh nilai', 'route' => 'alumni.nilai', 'ikon' => 'fa-book-open', 'warna' => 'bg-[#eaf7f2] text-[#0e9f73]'],
                    ['label' => 'Dokumen', 'desc' => 'Unduh ijazah & SKL', 'route' => 'alumni.dokumen', 'ikon' => 'fa-folder-open', 'warna' => 'bg-amber-50 text-[#b7791f]'],
                    ['label' => 'Legalisir Online', 'desc' => $legalisirProses > 0 ? $legalisirProses.' pengajuan diproses' : 'Ajukan legalisir', 'route' => 'alumni.legalisir', 'ikon' => 'fa-stamp', 'warna' => 'bg-sky-50 text-sky-700'],
                    ['label' => 'Pengumuman', 'desc' => 'Info untuk alumni', 'route' => 'alumni.pengumuman', 'ikon' => 'fa-bullhorn', 'warna' => 'bg-violet-50 text-violet-700'],
                ];
            @endphp
            @foreach ($aksesCepat as $menu)
                <a href="{{ route($menu['route']) }}"
                    class="{{ $card }} group transition hover:-translate-y-0.5 hover:border-[#0e9f73]/40 hover:shadow-md">
                    <span class="grid h-10 w-10 place-items-center rounded-xl text-sm {{ $menu['warna'] }}">
                        <i class="fa-solid {{ $menu['ikon'] }}"></i>
                    </span>
                    <p class="mt-2.5 text-xs font-extrabold text-[#17402f]">{{ $menu['label'] }}</p>
                    <p class="mt-0.5 text-[10px] text-[#6b756f]">{{ $menu['desc'] }}</p>
                </a>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-4 sm:gap-[22px] xl:grid-cols-3">
            {{-- NILAI AKHIR --}}
            <div class="{{ $card }} xl:col-span-2">
                <div class="mb-4 flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-[#17402f]">Ringkasan Nilai Akhir</h2>
                        <p class="text-[11px] text-[#6b756f]">Nilai final yang sudah dikunci saat kelulusan.</p>
                    </div>
                    <a href="{{ route('alumni.nilai') }}" class="shrink-0 rounded-full bg-[#f1eee6] px-3 py-1.5 text-[10px] font-extrabold text-[#17402f] transition hover:bg-[#e4e0d4]">
                        Semua Nilai
                    </a>
                </div>

                @if ($nilaiAkhir->isEmpty())
                    <div class="rounded-2xl border border-dashed border-[#e4e0d4] px-4 py-10 text-center text-[11px] text-[#6b756f]">
                        <i class="fa-solid fa-book-open mb-2 block text-2xl text-[#e4e0d4]"></i>
                        Belum ada nilai final terbit.
                    </div>
                @else
                    <div class="-mx-1 overflow-x-auto">
                        <table class="w-full min-w-[420px] text-left text-xs">
                            <thead>
                                <tr class="bg-[#f1eee6] text-[10px] uppercase tracking-wider text-[#6b756f]">
                                    <th class="rounded-l-lg px-3 py-2.5 font-extrabold">Mata Pelajaran</th>
                                    <th class="px-3 py-2.5 font-extrabold">Rata-rata</th>
                                    <th class="rounded-r-lg px-3 py-2.5 font-extrabold">Data</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#e4e0d4]">
                                @foreach ($nilaiAkhir as $baris)
                                    <tr>
                                        <td class="px-3 py-2.5 font-bold text-[#1f2a24]">{{ $baris['mapel'] }}</td>
                                        <td class="px-3 py-2.5 font-extrabold text-[#0e9f73]">{{ rtrim(rtrim(number_format((float) $baris['rata'], 1, ',', '.'), '0'), ',') }}</td>
                                        <td class="px-3 py-2.5 text-[10px] text-[#6b756f]">{{ $baris['jumlah'] }} nilai</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- DOKUMEN --}}
            <div class="{{ $card }}">
                <div class="mb-3 flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-[#17402f]">Dokumen Tersedia</h2>
                        <p class="text-[11px] text-[#6b756f]">Diunggah Admin Jenjang.</p>
                    </div>
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[#f1eee6] text-sm text-[#17402f]">
                        <i class="fa-solid fa-folder-open"></i>
                    </span>
                </div>
                <div class="space-y-2">
                    @foreach (\App\Models\DokumenSantri::JENIS as $kunci => $teks)
                        @php $d = $dokumen->get($kunci); @endphp
                        <div class="flex items-center justify-between gap-2 rounded-xl border {{ $d ? 'border-[#0e9f73]/30 bg-[#f1eee6]' : 'border-[#e4e0d4] bg-[#fbfaf6]' }} px-3 py-2">
                            <span class="truncate text-[11px] font-bold text-[#1f2a24]">{{ $teks }}</span>
                            @if ($d)
                                <a href="{{ route('alumni.dokumen') }}" aria-label="Unduh {{ $teks }}"
                                    class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-[#0e9f73] text-[10px] text-white transition hover:bg-[#0b8460]">
                                    <i class="fa-solid fa-download"></i>
                                </a>
                            @else
                                <span class="shrink-0 text-[9px] font-bold uppercase text-[#6b756f]">Belum</span>
                            @endif
                        </div>
                    @endforeach
                </div>
                <a href="{{ route('alumni.dokumen') }}"
                    class="mt-3 block rounded-full bg-[#17402f] px-4 py-2.5 text-center text-[11px] font-extrabold text-white transition hover:bg-[#1d4d3a]">
                    Buka Menu Dokumen
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:gap-[22px] xl:grid-cols-2">
            {{-- PELANGGARAN --}}
            <div class="{{ $card }}">
                <h2 class="mb-1 text-base font-extrabold text-[#17402f]">Riwayat Pelanggaran</h2>
                <p class="mb-3 text-[11px] text-[#6b756f]">Tetap ditampilkan sebagai pengingat dan bagian dari riwayat pesantren.</p>
                <div class="space-y-2">
                    @forelse ($pelanggaran as $pel)
                        <div class="rounded-xl border border-rose-100 bg-rose-50/50 px-3 py-2.5">
                            <p class="text-[11px] font-bold text-[#1f2a24]">
                                {{ $pel->jenis }}
                                <span class="ml-1 rounded-full bg-rose-100 px-2 py-0.5 text-[9px] font-extrabold text-[#a02b2b]">{{ $pel->poin }} poin</span>
                            </p>
                            <p class="text-[10px] text-[#6b756f]">{{ $pel->tanggal?->translatedFormat('d M Y') }}</p>
                            @if ($pel->deskripsi)
                                <p class="mt-0.5 text-[10px] text-[#1f2a24]">{{ $pel->deskripsi }}</p>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-[#e4e0d4] px-4 py-8 text-center text-[11px] text-[#6b756f]">
                            Tidak ada catatan pelanggaran.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- PENGUMUMAN --}}
            <div class="{{ $card }}">
                <div class="mb-3 flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-[#17402f]">Pengumuman Alumni</h2>
                        <p class="text-[11px] text-[#6b756f]">Informasi terbaru untuk Anda.</p>
                    </div>
                    <a href="{{ route('alumni.pengumuman') }}" class="shrink-0 rounded-full bg-[#f1eee6] px-3 py-1.5 text-[10px] font-extrabold text-[#17402f] transition hover:bg-[#e4e0d4]">
                        Semua
                    </a>
                </div>
                <div class="space-y-2">
                    @forelse ($pengumuman as $p)
                        <a href="{{ route('alumni.pengumuman') }}"
                            class="block rounded-xl border border-[#e4e0d4] bg-[#fbfaf6] px-3 py-2.5 transition hover:border-[#0e9f73]/40">
                            <p class="text-[11px] font-bold text-[#1f2a24]">{{ $p->judul }}</p>
                            <p class="mt-0.5 text-[10px] text-[#6b756f]">{{ $p->tanggal?->translatedFormat('d M Y') }} · {{ $p->labelTarget() }}</p>
                        </a>
                    @empty
                        <div class="rounded-2xl border border-dashed border-[#e4e0d4] px-4 py-8 text-center text-[11px] text-[#6b756f]">
                            Belum ada pengumuman.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- DATA DIRI RINGKAS --}}
        <div class="{{ $card }}">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-base font-extrabold text-[#17402f]">Data Diri Saat Ini</h2>
                    <p class="text-[11px] text-[#6b756f]">Data kontak, karier, tracer study, &amp; testimoni bisa Anda perbarui sendiri. Riwayat akademik terkunci.</p>
                </div>
                <a href="{{ route('alumni.profil') }}"
                    class="inline-flex shrink-0 items-center justify-center gap-1.5 self-start rounded-full bg-[#17402f] px-4 py-2 text-[10px] font-extrabold text-white transition hover:bg-[#1d4d3a]">
                    <i class="fa-solid fa-pen"></i> Perbarui
                </a>
            </div>
            <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 sm:gap-[22px]">
                <div class="{{ $box }}"><dt class="{{ $label }}">No. HP</dt><dd class="mt-0.5 text-xs font-bold text-[#1f2a24]">{{ $alumni->no_hp ?: '-' }}</dd></div>
                <div class="{{ $box }}"><dt class="{{ $label }}">Email</dt><dd class="mt-0.5 break-all text-xs font-bold text-[#1f2a24]">{{ $alumni->email ?: Auth::user()->email }}</dd></div>
                <div class="{{ $box }}"><dt class="{{ $label }}">Kegiatan</dt><dd class="mt-0.5 text-xs font-bold text-[#1f2a24]">{{ $alumni->kegiatan ?: '-' }}</dd></div>
                <div class="{{ $box }}"><dt class="{{ $label }}">Pekerjaan</dt><dd class="mt-0.5 text-xs font-bold text-[#1f2a24]">{{ $alumni->pekerjaan ?: '-' }}</dd></div>
                <div class="{{ $box }}"><dt class="{{ $label }}">Instansi</dt><dd class="mt-0.5 text-xs font-bold text-[#1f2a24]">{{ $alumni->instansi ?: '-' }}</dd></div>
                <div class="{{ $box }} lg:col-span-2"><dt class="{{ $label }}">Alamat Sekarang</dt><dd class="mt-0.5 text-xs font-medium text-[#1f2a24]">{{ $alumni->alamat ?: '-' }}</dd></div>
                <div class="{{ $box }}"><dt class="{{ $label }}">Tracer Study</dt><dd class="mt-0.5 text-xs font-bold text-[#1f2a24]">{{ $alumni->tracer?->kegiatan ?? 'Belum diisi' }}{{ $alumni->tracer?->instansi ? ' · '.$alumni->tracer->instansi : '' }}</dd></div>
            </dl>
        </div>
    </div>
@endsection
