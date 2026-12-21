@extends('layouts.admin')

@section('title', 'Detail Data Santri - ' . $santri->nama_lengkap)

@section('content')
    @php
        $user = auth()->user();
        $p = $pendaftaranOnline ?? null;
        $v = fn ($value) => filled($value) ? $value : '-';

        $statusPpdb = strtolower($p->status_pendaftaran ?? 'pending');
        $statusPpdbCls = match ($statusPpdb) {
            'diterima' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300',
            'ditolak' => 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300',
            default => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
        };

        $labelCls = 'mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400';
        $boxCls = 'rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3.5 py-2.5 dark:border-emerald-500/15 dark:bg-emerald-500/5';
        $cardCls = 'rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5';
        $iconBoxCls = 'grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-sm text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20';
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';

        // Status santri
        $statusKey = match (true) {
            $santri->sudah_lulus => 'lulus',
            $santri->status_kelulusan === \App\Models\Santri::STATUS_KELUAR => 'keluar',
            $santri->status_kelulusan === \App\Models\Santri::STATUS_ARSIP => 'arsip',
            default => 'aktif',
        };
        $statusLabel = match ($statusKey) {
            'lulus' => 'Lulus',
            'keluar' => 'Keluar / Berhenti',
            'arsip' => 'Diarsipkan',
            default => 'Aktif',
        };
        $statusBadgeCls = match ($statusKey) {
            'lulus' => 'bg-emerald-500 text-white',
            'keluar' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
            'arsip' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
            default => 'bg-emerald-100 text-[#0F5C43]',
        };
        $statusBadgeIkon = match ($statusKey) {
            'lulus' => 'fa-solid fa-graduation-cap',
            'keluar' => 'fa-solid fa-user-slash',
            'arsip' => 'fa-solid fa-box-archive',
            default => 'fa-solid fa-circle-check',
        };

        $jenjangInfo = \App\Support\Jenjang::cari(\App\Support\Jenjang::normalisasi($santri->jenjang_pendidikan));
        $kodeJenjang = $jenjangInfo['kode'] ?? ($santri->jenjang_pendidikan ?: '-');

        $kataNama = array_values(array_filter(preg_split('/\s+/u', trim((string) ($santri->nama_lengkap ?? ''))) ?: [], fn ($k) => $k !== ''));
        $inisial = '?';
        if ($kataNama !== []) {
            $inisial = mb_strtoupper(mb_substr($kataNama[0], 0, 1));
            if (count($kataNama) > 1) {
                $inisial .= mb_strtoupper(mb_substr($kataNama[1], 0, 1));
            }
        }

        // Data pribadi (kolom santri diutamakan, fallback ke arsip PPDB bila kosong)
        $ttl = trim((string) (($santri->tempat_tanggal_lahir ?: null) ?: ($p->tempat_tanggal_lahir ?? ''))) ?: '-';
        $hpSantri = trim((string) (($santri->no_hp ?: null) ?: ($p->no_hp_aktif ?? ''))) ?: '-';
        $alamat = trim((string) (($santri->alamat ?: null) ?: ($p->alamat_domisili ?? ''))) ?: '-';

        // Data wali
        $namaWali = trim((string) (($santri->nama_wali ?: null)
            ?: ($p->nama_ortu_wali ?? null)
            ?: ($santri->user?->name ?? ''))) ?: '-';

        $hubungan = '';
        $hubunganSantri = strtolower(trim((string) ($santri->hubungan_wali ?? '')));
        if (in_array($hubunganSantri, ['ayah', 'ibu', 'wali'], true)) {
            $hubungan = ucfirst($hubunganSantri);
        }
        if ($hubungan === '' && $santri->relationLoaded('waliUsers')) {
            $waliUtama = $santri->waliUsers
                ->sortByDesc(fn ($u) => (int) ($u->pivot->utama ?? 0))
                ->first();
            if ($waliUtama && filled($waliUtama->pivot->hubungan ?? null)) {
                $hubungan = ucfirst((string) $waliUtama->pivot->hubungan);
            }
        }
        if ($hubungan === '' && $p) {
            $namaWaliKecil = mb_strtolower(trim((string) $namaWali));
            if ($namaWaliKecil !== '' && $namaWaliKecil !== '-'
                && $namaWaliKecil === mb_strtolower(trim((string) ($p->nama_ayah ?? '')))) {
                $hubungan = 'Ayah';
            } elseif ($namaWaliKecil !== '' && $namaWaliKecil !== '-'
                && $namaWaliKecil === mb_strtolower(trim((string) ($p->nama_ibu ?? '')))) {
                $hubungan = 'Ibu';
            }
        }
        $hubungan = $hubungan ?: 'Wali';

        $hpWali = trim((string) (($santri->no_hp_wali ?: null)
            ?: ($p->no_hp_ortu ?? null)
            ?: ($santri->user?->phone ?? ''))) ?: '-';
        $waUrl = null;
        if ($hpWali !== '-') {
            $digit = preg_replace('/\D+/', '', $hpWali);
            if ($digit !== '') {
                if (str_starts_with($digit, '0')) {
                    $digit = '62' . substr($digit, 1);
                }
                $waUrl = 'https://wa.me/' . $digit;
            }
        }
        $pekerjaan = trim((string) (($santri->pekerjaan_wali ?: null) ?: ($p->pekerjaan_ortu ?? ''))) ?: '-';

        // Data akademik
        $waliKelas = trim((string) ($santri->kelasModel?->waliKelas?->nama ?? '')) ?: '-';
        $tahunMasuk = ($p?->created_at ?? $santri->created_at)?->format('Y') ?? '-';

        $kenaikanKey = 'naik';
        $kenaikanLabel = 'Naik Kelas';
        if ($santri->relationLoaded('riwayatKelas') && $santri->riwayatKelas->isNotEmpty()) {
            $riwayatTerakhir = $santri->riwayatKelas->first();
            $kenaikanKey = (string) $riwayatTerakhir->status;
            $kenaikanLabel = \App\Models\RiwayatKelas::STATUS[$kenaikanKey] ?? ($riwayatTerakhir->labelStatus() ?: 'Naik Kelas');
        } elseif ($statusKey === 'lulus') {
            $kenaikanKey = 'lulus';
            $kenaikanLabel = 'Lulus';
        } elseif ($statusKey === 'keluar') {
            $kenaikanKey = 'keluar';
            $kenaikanLabel = 'Keluar / Berhenti';
        } elseif ($statusKey === 'arsip') {
            $kenaikanKey = 'keluar';
            $kenaikanLabel = 'Diarsipkan';
        }
        $kenaikanBadgeCls = match ($kenaikanKey) {
            'lulus' => 'bg-emerald-600 text-white',
            'tinggal' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
            'keluar' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
            'dibatalkan' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
            default => 'bg-emerald-100 text-[#0F5C43] dark:bg-emerald-500/15 dark:text-emerald-300',
        };
        $kenaikanIkon = match ($kenaikanKey) {
            'tinggal' => 'fa-solid fa-arrow-down',
            'keluar' => 'fa-solid fa-user-slash',
            'lulus' => 'fa-solid fa-graduation-cap',
            'dibatalkan' => 'fa-solid fa-rotate-left',
            'pindah' => 'fa-solid fa-right-left',
            default => 'fa-solid fa-arrow-up',
        };

        $rataTeks = $rataNilai !== null ? number_format($rataNilai, 1, ',', '.') : '-';
        $rataPersen = $rataNilai !== null ? max(0, min(100, (int) round($rataNilai))) : 0;
        $diperbarui = $santri->updated_at?->translatedFormat('d F Y, H:i') . ' WIB';
        $alamatSama = $alamat !== '-';
    @endphp

    <div class="w-full space-y-5 pb-8">

        @if (session('success'))
            <div class="flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check text-sm text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div class="flex items-center gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-circle-exclamation text-sm text-rose-600 dark:text-rose-400"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- HERO --}}
        <section class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6 lg:px-8 lg:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex min-w-0 items-start gap-4">
                    <span class="relative grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-white/10 text-xl font-black tracking-wide ring-1 ring-white/25 sm:h-20 sm:w-20 sm:text-2xl">
                        {{ $inisial }}
                        <span class="absolute -bottom-1 -right-1 h-4 w-4 rounded-full border-2 border-emerald-800 bg-emerald-300" title="Data santri"></span>
                    </span>
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-user-graduate"></i> Modul Santri
                        </span>
                        <h1 class="mt-2 break-words text-xl font-black leading-tight tracking-tight sm:text-2xl lg:text-3xl">{{ $santri->nama_lengkap }}</h1>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-black {{ $statusBadgeCls }}">
                                <i class="{{ $statusBadgeIkon }} text-[9px]"></i> {{ $statusLabel }}
                            </span>
                            <span class="text-[11px] font-semibold text-emerald-50/90">
                                NIS: {{ $v($santri->nomor_induk) }} &bull; {{ $kodeJenjang }} &bull; Kelas {{ $v($santri->kelas) }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                    @if ($user->bisa('santri.ubah'))
                        <a href="{{ route('admin.santri.edit', $santri->id) }}"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-4 focus:ring-white/20 sm:flex-none">
                            <i class="fa-solid fa-pen-to-square"></i> Edit Data
                        </a>
                        @if (\App\Support\Akses::superAdmin($user))
                            <form action="{{ route('admin.santri.destroy', $santri->id) }}" method="POST"
                                onsubmit="return confirm('Pindahkan data santri ini ke Tempat Sampah? Tindakan ini hanya untuk Superadmin dan dapat dipulihkan.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-rose-500/90 px-4 py-2.5 text-xs font-bold text-white ring-1 ring-white/20 transition hover:bg-rose-600 focus:outline-none focus:ring-4 focus:ring-white/20 sm:w-auto">
                                    <i class="fa-solid fa-trash"></i> Hapus
                                </button>
                            </form>
                        @endif
                    @endif
                    <a href="{{ route('admin.santri.index') }}"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-xs font-bold text-white ring-1 ring-white/20 transition hover:bg-white/20 focus:outline-none focus:ring-4 focus:ring-white/20 sm:flex-none">
                        <i class="fa-solid fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </section>

        {{-- KARTU 1: DATA PRIBADI SANTRI --}}
        <section class="{{ $cardCls }}">
            <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-user"></i></span>
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">1. Data Pribadi Santri</h2>
                    <p class="text-[10px] text-slate-400">Identitas pokok santri</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <div class="flex flex-col gap-1 rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3.5 py-2.5 dark:border-emerald-500/15 dark:bg-emerald-500/5 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
                    <span class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <i class="fa-solid fa-id-card text-[10px] text-[#0F5C43] dark:text-emerald-400"></i> NIS
                    </span>
                    <span class="text-xs font-black text-slate-900 dark:text-slate-100 sm:text-right sm:font-mono">{{ $v($santri->nomor_induk) }}</span>
                </div>

                <div class="flex flex-col gap-1 rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3.5 py-2.5 dark:border-emerald-500/15 dark:bg-emerald-500/5 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Nama Lengkap</span>
                    <span class="text-xs font-black text-slate-900 dark:text-slate-100 sm:text-right">{{ $santri->nama_lengkap }}</span>
                </div>

                <div class="flex flex-col gap-1 rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3.5 py-2.5 dark:border-emerald-500/15 dark:bg-emerald-500/5 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Jenis Kelamin</span>
                    <span class="text-xs font-black text-slate-900 dark:text-slate-100 sm:text-right">{{ $santri->jenis_kelamin ? $santri->labelJenisKelamin() : '-' }}</span>
                </div>

                <div class="flex flex-col gap-1 rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3.5 py-2.5 dark:border-emerald-500/15 dark:bg-emerald-500/5 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tempat, Tanggal Lahir</span>
                    <span class="text-xs font-black text-slate-900 dark:text-slate-100 sm:text-right">{{ $ttl }}</span>
                </div>

                <div class="flex flex-col gap-1 rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3.5 py-2.5 dark:border-emerald-500/15 dark:bg-emerald-500/5 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">No. HP Santri</span>
                    <span class="text-xs font-black text-slate-900 dark:text-slate-100 sm:text-right">{{ $hpSantri }}</span>
                </div>

                <div class="flex flex-col gap-1 rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3.5 py-2.5 dark:border-emerald-500/15 dark:bg-emerald-500/5 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Email Santri</span>
                    <span class="break-all text-xs font-black text-slate-900 dark:text-slate-100 sm:text-right">{{ $v($santri->email_santri) }}</span>
                </div>

                <div class="flex flex-col gap-1 rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3.5 py-2.5 dark:border-emerald-500/15 dark:bg-emerald-500/5 sm:col-span-2 sm:flex-row sm:items-start sm:justify-between sm:gap-3">
                    <span class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <i class="fa-solid fa-location-dot text-[10px] text-[#0F5C43] dark:text-emerald-400"></i> Alamat
                    </span>
                    <span class="flex min-w-0 items-start justify-end gap-2 sm:max-w-[65%]">
                        <span id="alamat-santri" class="min-w-0 break-words text-left text-xs font-bold leading-relaxed text-slate-900 dark:text-slate-100 sm:text-right">{{ $alamat }}</span>
                        <button type="button" onclick="salinAlamatSantri()" aria-label="Salin alamat santri" title="Salin alamat"
                            class="grid h-7 w-7 shrink-0 place-items-center rounded-lg border border-emerald-200 bg-white text-[#0F5C43] transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300">
                            <i id="ikon-salin-alamat" class="fa-regular fa-copy text-[11px]"></i>
                        </button>
                    </span>
                </div>

                <div class="flex flex-col gap-1 rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3.5 py-2.5 dark:border-emerald-500/15 dark:bg-emerald-500/5 sm:col-span-2 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status</span>
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-black {{ $statusBadgeCls }}">
                        <i class="{{ $statusBadgeIkon }} text-[9px]"></i> {{ $statusLabel }}
                    </span>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">

            {{-- KARTU 2: DATA WALI SANTRI --}}
            <section class="{{ $cardCls }}">
                <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-users"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">2. Data Wali Santri</h2>
                        <p class="text-[10px] text-slate-400">Orang tua / wali yang terdaftar</p>
                    </div>
                </div>

                <div class="space-y-2.5">
                    <div class="{{ $boxCls }}">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Nama Wali</p>
                        <p class="mt-1 text-xs font-black text-slate-900 dark:text-slate-100">{{ $namaWali }}</p>
                    </div>

                    <div class="{{ $boxCls }}">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Hubungan</p>
                        <span class="mt-1.5 inline-flex w-fit items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-[#0F5C43] dark:bg-emerald-500/15 dark:text-emerald-300">
                            {{ $hubungan }}
                        </span>
                    </div>

                    <div class="{{ $boxCls }}">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">No. HP</p>
                        @if ($waUrl)
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                                class="mt-1 inline-flex items-center gap-2 text-xs font-black text-[#0F5C43] hover:underline dark:text-emerald-300">
                                <i class="fa-brands fa-whatsapp text-sm text-emerald-600 dark:text-emerald-400"></i>
                                <span>{{ $hpWali }}</span>
                            </a>
                        @else
                            <p class="mt-1 inline-flex items-center gap-2 text-xs font-black text-slate-900 dark:text-slate-100">
                                <i class="fa-brands fa-whatsapp text-sm text-slate-400"></i>
                                <span>{{ $hpWali }}</span>
                            </p>
                        @endif
                    </div>

                    <div class="{{ $boxCls }}">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pekerjaan</p>
                        <p class="mt-1 text-xs font-black text-slate-900 dark:text-slate-100">{{ $pekerjaan }}</p>
                    </div>

                    <div class="{{ $boxCls }}">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Alamat</p>
                        <p class="mt-1 break-words text-xs font-bold leading-relaxed text-slate-900 dark:text-slate-100">{{ $alamat }}</p>
                        @if ($alamatSama)
                            <span class="mt-1.5 inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[9px] font-black text-[#0F5C43] dark:bg-emerald-500/15 dark:text-emerald-300">
                                <i class="fa-solid fa-link text-[8px]"></i> Sama dengan santri
                            </span>
                        @endif
                    </div>
                </div>
            </section>

            {{-- KARTU 3: DATA AKADEMIK --}}
            <section class="{{ $cardCls }}">
                <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-graduation-cap"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">3. Data Akademik</h2>
                        <p class="text-[10px] text-slate-400">Informasi jenjang dan kelas</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <div class="{{ $boxCls }}">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Jenjang</p>
                        <p class="mt-1 text-xs font-black text-slate-900 dark:text-slate-100">{{ $kodeJenjang }}</p>
                    </div>

                    <div class="{{ $boxCls }}">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kelas</p>
                        <span class="mt-1 inline-flex w-fit items-center rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-[#0F5C43] dark:bg-emerald-500/15 dark:text-emerald-300">
                            {{ $v($santri->kelas) }}
                        </span>
                    </div>

                    <div class="{{ $boxCls }} sm:col-span-2">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Wali Kelas</p>
                        <p class="mt-1 text-xs font-black text-slate-900 dark:text-slate-100">{{ $waliKelas }}</p>
                    </div>

                    <div class="{{ $boxCls }}">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tahun Masuk</p>
                        <p class="mt-1 text-xs font-black text-slate-900 dark:text-slate-100">{{ $tahunMasuk }}</p>
                    </div>

                    <div class="{{ $boxCls }}">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tahun Ajaran</p>
                        <p class="mt-1 text-xs font-black text-slate-900 dark:text-slate-100">{{ $tahunAjaran }}</p>
                    </div>

                    <div class="{{ $boxCls }}">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Rata-rata Nilai</p>
                        <p class="mt-1 text-sm font-black text-slate-900 dark:text-slate-100">{{ $rataTeks }}</p>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-emerald-100 dark:bg-emerald-500/15">
                            <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-[#0F5C43]" style="width: {{ $rataPersen }}%"></div>
                        </div>
                    </div>

                    <div class="{{ $boxCls }}">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status Kenaikan</p>
                        <span class="mt-1.5 inline-flex w-fit items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-black {{ $kenaikanBadgeCls }}">
                            <i class="{{ $kenaikanIkon }} text-[9px]"></i> {{ $kenaikanLabel }}
                        </span>
                    </div>
                </div>
            </section>
        </div>

        {{-- KELULUSAN & DATA ALUMNI --}}
        <section class="{{ $cardCls }}">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-graduation-cap"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Kelulusan &amp; Data Alumni</h2>
                        <p class="text-[10px] text-slate-400">Santri yang ditandai lulus otomatis masuk ke halaman Data Alumni.</p>
                    </div>
                </div>
                @if ($kelulusanSiap && $santri->sudah_lulus)
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-emerald-600 px-3 py-1.5 text-[10px] font-black text-white">
                        <i class="fa-solid fa-circle-check"></i>
                        Lulus{{ $santri->tahun_lulus ? ' '.$santri->tahun_lulus : '' }}
                    </span>
                @endif
            </div>

            @if (! $kelulusanSiap)
                <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                    <p class="font-black"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Kolom kelulusan belum tersedia.</p>
                    <p class="mt-1">Jalankan <b>php artisan migrate</b> agar fitur kelulusan &amp; tautan alumni aktif.</p>
                </div>
            @elseif ($santri->sudah_lulus)
                <dl class="mt-4 grid grid-cols-1 gap-2.5 text-xs sm:grid-cols-2">
                    <div class="{{ $boxCls }}">
                        <dt class="{{ $labelCls }}">Status</dt>
                        <dd class="font-black text-emerald-700 dark:text-emerald-300">Lulus</dd>
                    </div>
                    <div class="{{ $boxCls }}">
                        <dt class="{{ $labelCls }}">Tahun Lulus</dt>
                        <dd class="font-black text-slate-900 dark:text-white">{{ $santri->tahun_lulus ?? '-' }}</dd>
                    </div>
                    <div class="{{ $boxCls }} sm:col-span-2">
                        <dt class="{{ $labelCls }}">Data Alumni</dt>
                        <dd class="font-medium text-slate-900 dark:text-white">
                            @if (! $tautanSiap)
                                Jalankan migrasi agar data alumni dapat ditautkan.
                            @elseif ($alumniTertaut)
                                <span class="font-bold text-emerald-700 dark:text-emerald-400">
                                    <i class="fa-solid fa-link mr-1"></i> Tertaut ke Data Alumni
                                </span>
                                @if ($user->bisa('alumni.lihat'))
                                    <a href="{{ route('admin.alumni.index', ['q' => $santri->nomor_induk]) }}"
                                        class="ml-2 text-[11px] font-bold text-emerald-700 hover:underline dark:text-emerald-400">Lihat</a>
                                    <a href="{{ route('admin.alumni.show', $alumniTertaut) }}#dokumen"
                                        class="ml-2 inline-flex items-center gap-1 rounded-lg bg-emerald-700 px-2.5 py-1 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                        <i class="fa-solid fa-folder-open"></i> Dokumen Kelulusan
                                    </a>
                                @endif
                                @if ($user->bisa('alumni.ubah'))
                                    <a href="{{ route('admin.alumni.edit', $alumniTertaut) }}"
                                        class="ml-1 text-[11px] font-bold text-amber-600 hover:underline">Lengkapi</a>
                                @endif
                            @else
                                <span class="font-bold text-amber-700 dark:text-amber-400">
                                    <i class="fa-solid fa-triangle-exclamation mr-1"></i> Belum ada data alumni tertaut
                                </span>
                                <span class="text-slate-400">— buka Data Alumni lalu klik “Tarik Santri Lulus”.</span>
                            @endif
                        </dd>
                    </div>
                </dl>

                @if ($alumniTertaut && $user->bisa('legalisir.ubah'))
                    <div class="mt-4 rounded-2xl border border-emerald-100/80 bg-emerald-50/50 p-4 dark:border-emerald-500/15 dark:bg-emerald-500/5">
                        <div class="mb-3 flex items-center gap-2">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                <i class="fa-solid fa-stamp text-[11px]"></i>
                            </span>
                            <div>
                                <p class="text-xs font-black text-slate-900 dark:text-white">Ajukan Legalisir</p>
                                <p class="text-[10px] text-slate-400">Catat pengajuan legalisir untuk alumni ini. Proses &amp; unggah hasil di menu Pengajuan Legalisir.</p>
                            </div>
                        </div>
                        <form action="{{ route('admin.alumni.legalisir.store', $alumniTertaut) }}" method="POST"
                            class="grid grid-cols-1 items-end gap-3 sm:grid-cols-[1fr_130px_auto]">
                            @csrf
                            <div>
                                <label for="jenis_dokumen_legalisir" class="{{ $labelCls }}">Jenis Dokumen</label>
                                <select id="jenis_dokumen_legalisir" name="jenis_dokumen" required class="{{ $inputCls }}">
                                    <option value="">— Pilih dokumen —</option>
                                    @foreach (\App\Models\DokumenSantri::JENIS as $labelDokumen)
                                        <option value="{{ $labelDokumen }}" @selected(old('jenis_dokumen') === $labelDokumen)>{{ $labelDokumen }}</option>
                                    @endforeach
                                </select>
                                @error('jenis_dokumen') <p class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="jumlah_legalisir" class="{{ $labelCls }}">Jumlah Salinan</label>
                                <input id="jumlah_legalisir" type="number" name="jumlah" min="1" max="10"
                                    value="{{ old('jumlah', 1) }}" required class="{{ $inputCls }}">
                                @error('jumlah') <p class="mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>
                            <button type="submit"
                                class="inline-flex h-[38px] items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                                <i class="fa-solid fa-paper-plane"></i> Ajukan Legalisir
                            </button>
                        </form>
                        @if ($legalisirAlumni->isNotEmpty())
                            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-emerald-100/80 pt-3 dark:border-emerald-500/15">
                                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Riwayat</span>
                                @foreach ($legalisirAlumni as $itemLegal)
                                    <span class="rounded-lg border border-slate-200 bg-white px-2 py-0.5 text-[10px] font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                        {{ $itemLegal->labelStatus() }} · {{ $itemLegal->jenis_dokumen }} ({{ $itemLegal->jumlah }})
                                    </span>
                                @endforeach
                                <a href="{{ route('admin.legalisir.index') }}"
                                    class="text-[10px] font-bold text-emerald-700 hover:underline dark:text-emerald-300">
                                    Lihat &amp; proses di Pengajuan Legalisir
                                </a>
                            </div>
                        @endif
                    </div>
                @elseif ($alumniTertaut && $user->bisa('alumni.lihat'))
                    <p class="mt-4 rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3.5 py-2.5 text-[11px] font-semibold text-slate-600 dark:border-emerald-500/15 dark:bg-emerald-500/5 dark:text-slate-300">
                        <i class="fa-solid fa-stamp mr-1 text-emerald-600 dark:text-emerald-400"></i>
                        Kelola legalisir alumni di menu Pengajuan Legalisir.
                        <a href="{{ route('admin.legalisir.index') }}"
                            class="font-bold text-emerald-700 hover:underline dark:text-emerald-300">Buka Pengajuan Legalisir</a>
                    </p>
                @endif

                @if ($user->bisa('santri.ubah'))
                    <form action="{{ route('admin.santri.batalkan-kelulusan', $santri->id) }}" method="POST"
                        class="mt-4"
                        onsubmit="return confirm('Batalkan status lulus {{ $santri->nama_lengkap }}? Data alumni yang dibuat otomatis akan ikut dihapus.');">
                        @csrf
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-[11px] font-bold text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                            <i class="fa-solid fa-rotate-left"></i> Batalkan Kelulusan
                        </button>
                    </form>
                @endif
            @elseif ($user->bisa('santri.ubah'))
                <form action="{{ route('admin.santri.luluskan', $santri->id) }}" method="POST"
                    class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end"
                    onsubmit="return confirm('Tandai {{ $santri->nama_lengkap }} sebagai LULUS dan buat data alumni?');">
                    @csrf
                    <div class="sm:w-44">
                        <label for="tahun_lulus" class="{{ $labelCls }}">Tahun Lulus</label>
                        <input id="tahun_lulus" type="number" name="tahun_lulus" min="1998" max="{{ now()->year + 1 }}"
                            value="{{ old('tahun_lulus', now()->year) }}"
                            class="{{ $inputCls }} text-base sm:text-xs">
                    </div>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-500/20">
                        <i class="fa-solid fa-graduation-cap"></i> Tandai Lulus &amp; Masukkan ke Alumni
                    </button>
                </form>
                <p class="mt-2 text-[10px] text-slate-400">
                    Data alumni dibuat dari nama, jenjang, dan kontak santri. Kegiatan setelah lulus bisa dilengkapi di halaman Data Alumni.
                </p>
            @else
                <p class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-[11px] text-slate-500 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
                    <i class="fa-solid fa-eye mr-1"></i>
                    Status kelulusan saat ini aktif. Hanya Super Admin dan Admin Jenjang yang dapat menandai kelulusan.
                </p>
            @endif
        </section>

        {{-- AKUN PORTAL WALI & DATA PENDAFTARAN --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <section class="{{ $cardCls }}">
                <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-user-shield"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Akun Portal Wali</h2>
                        <p class="text-[10px] text-slate-400">Akun login orang tua / wali</p>
                    </div>
                </div>

                @if ($santri->user)
                    <dl class="grid grid-cols-1 gap-2.5 text-xs">
                        <div class="{{ $boxCls }}">
                            <dt class="{{ $labelCls }}">Nama Akun</dt>
                            <dd class="font-black text-slate-900 dark:text-white">{{ $santri->user->name }}</dd>
                        </div>
                        <div class="{{ $boxCls }}">
                            <dt class="{{ $labelCls }}">Email Orang Tua / Wali</dt>
                            <dd class="break-all font-bold text-slate-700 dark:text-slate-300">{{ $santri->user->email }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div class="{{ $boxCls }}">
                                <dt class="{{ $labelCls }}">No. Telepon</dt>
                                <dd class="font-black text-slate-900 dark:text-white">{{ $v($santri->user->phone) }}</dd>
                            </div>
                            <div class="{{ $boxCls }}">
                                <dt class="{{ $labelCls }}">Role</dt>
                                <dd class="font-black text-slate-900 dark:text-white">{{ $santri->user->role }}</dd>
                            </div>
                        </div>
                    </dl>
                @else
                    <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center text-xs italic text-slate-400 dark:border-slate-700 dark:bg-slate-800/40">
                        <i class="fa-solid fa-user-slash mb-2 block text-lg"></i>
                        Santri ini belum terhubung dengan akun portal wali.
                    </div>
                @endif
            </section>

            <section class="{{ $cardCls }}">
                <div class="mb-4 flex flex-col gap-2 border-b border-slate-100 pb-3.5 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-file-lines"></i></span>
                        <div>
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Data Pendaftaran Online</h2>
                            <p class="text-[10px] text-slate-400">Arsip data saat proses pendaftaran</p>
                        </div>
                    </div>
                    @if ($p)
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-lg border border-emerald-500/20 bg-emerald-50 px-2.5 py-1 font-mono text-[11px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                {{ $p->no_pendaftaran }}
                            </span>
                            <span class="{{ $statusPpdbCls }} rounded-full px-2.5 py-1 text-[10px] font-bold">{{ ucfirst($statusPpdb) }}</span>
                        </div>
                    @endif
                </div>

                @if ($p)
                    <dl class="grid grid-cols-1 gap-2.5 text-xs sm:grid-cols-2">
                        <div class="{{ $boxCls }}">
                            <dt class="{{ $labelCls }}">Nama Lengkap</dt>
                            <dd class="font-black text-slate-900 dark:text-white">{{ $v($p->nama_lengkap) }}</dd>
                        </div>
                        <div class="{{ $boxCls }}">
                            <dt class="{{ $labelCls }}">Tempat Tanggal Lahir</dt>
                            <dd class="font-black text-slate-900 dark:text-white">{{ $v($p->tempat_tanggal_lahir) }}</dd>
                        </div>
                        <div class="{{ $boxCls }}">
                            <dt class="{{ $labelCls }}">Nomor Handphone Aktif (WA)</dt>
                            <dd class="font-black text-slate-900 dark:text-white">{{ $v($p->no_hp_aktif) }}</dd>
                        </div>
                        <div class="{{ $boxCls }}">
                            <dt class="{{ $labelCls }}">Nama Orang Tua (Wali)</dt>
                            <dd class="font-black text-slate-900 dark:text-white">{{ $v($p->nama_ortu_wali) }}</dd>
                        </div>
                        <div class="{{ $boxCls }}">
                            <dt class="{{ $labelCls }}">Nomor Handphone Orang Tua</dt>
                            <dd class="font-black text-slate-900 dark:text-white">{{ $v($p->no_hp_ortu) }}</dd>
                        </div>
                        <div class="{{ $boxCls }}">
                            <dt class="{{ $labelCls }}">Email Orang Tua / Wali <span class="font-normal normal-case">(login wali)</span></dt>
                            <dd class="break-all font-bold text-slate-700 dark:text-slate-300">{{ $v($p->email) }}</dd>
                        </div>
                        <div class="{{ $boxCls }} sm:col-span-2">
                            <dt class="{{ $labelCls }}">Alamat Tinggal (Domisili)</dt>
                            <dd class="font-bold leading-relaxed text-slate-900 dark:text-white">{{ $v($p->alamat_domisili) }}</dd>
                        </div>
                        <div class="{{ $boxCls }}">
                            <dt class="{{ $labelCls }}">Pilihan Jenjang</dt>
                            <dd class="font-black text-slate-900 dark:text-white">{{ $v($p->jenjang_tujuan) }}</dd>
                        </div>
                        <div class="{{ $boxCls }}">
                            <dt class="{{ $labelCls }}">Sekolah Asal</dt>
                            <dd class="font-black text-slate-900 dark:text-white">{{ $v($p->asal_sekolah) }}</dd>
                        </div>
                        <div class="{{ $boxCls }}">
                            <dt class="{{ $labelCls }}">Tahun Lulus</dt>
                            <dd class="font-black text-slate-900 dark:text-white">{{ $v($p->tahun_lulus) }}</dd>
                        </div>
                        <div class="{{ $boxCls }}">
                            <dt class="{{ $labelCls }}">NISN</dt>
                            <dd class="font-black text-slate-900 dark:text-white">{{ $v($p->nisn) }}</dd>
                        </div>
                        <div class="{{ $boxCls }} sm:col-span-2">
                            <dt class="{{ $labelCls }}">Alamat Sekolah Asal</dt>
                            <dd class="font-bold leading-relaxed text-slate-900 dark:text-white">{{ $v($p->alamat_sekolah) }}</dd>
                        </div>
                        <div class="{{ $boxCls }} sm:col-span-2">
                            <dt class="{{ $labelCls }}">Tanggal Mendaftar</dt>
                            <dd class="font-black text-slate-900 dark:text-white">{{ optional($p->created_at)->translatedFormat('d F Y, H:i') ?? '-' }}</dd>
                        </div>
                    </dl>
                @else
                    <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center text-xs italic text-slate-400 dark:border-slate-700 dark:bg-slate-800/40">
                        <i class="fa-solid fa-file-circle-xmark mb-2 block text-lg"></i>
                        Santri ini tidak memiliki arsip pendaftaran online.
                    </div>
                @endif
            </section>
        </div>

        @if ($user->bisa('santri.ubah'))
            {{-- AKSI SANTRI --}}
            <section class="{{ $cardCls }}">
                <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-screwdriver-wrench"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Aksi Data Santri</h2>
                        <p class="text-[10px] text-slate-400">Reset akun wali, pindah jenjang, naik kelas, dan arsip. Data tidak dihapus permanen kecuali oleh Superadmin.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                    {{-- Reset password wali --}}
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="text-xs font-black text-slate-800 dark:text-slate-100"><i class="fa-solid fa-key mr-1.5 text-emerald-600"></i> Reset Password Wali</h3>
                        <p class="mt-1 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                            Password baru dikirim ke email wali dan langsung bisa dipakai untuk login. Admin tidak bisa melihat password.
                        </p>
                        @if ($santri->user)
                            <form action="{{ route('admin.santri.reset-wali', $santri->id) }}" method="POST" class="mt-3"
                                onsubmit="return confirm('Reset password akun wali {{ $santri->user->email }}?');">
                                @csrf
                                <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2.5 text-[11px] font-black text-white transition hover:bg-emerald-800">
                                    <i class="fa-solid fa-rotate mr-1"></i> Reset &amp; Kirim Email
                                </button>
                            </form>
                        @else
                            <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-[10px] font-bold text-amber-700">Belum ada akun wali tertaut.</p>
                        @endif
                    </div>

                    {{-- Pindah jenjang --}}
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="text-xs font-black text-slate-800 dark:text-slate-100"><i class="fa-solid fa-right-left mr-1.5 text-emerald-600"></i> Pindah Jenjang</h3>
                        <p class="mt-1 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                            Data, riwayat, dan akun wali tetap sama. Hanya jenjang/kelas yang dilanjutkan.
                        </p>
                        <form action="{{ route('admin.santri.pindah-jenjang', $santri->id) }}" method="POST" class="mt-3 space-y-2">
                            @csrf
                            <select name="jenjang" required class="{{ $inputCls }}">
                                <option value="">— Jenjang tujuan —</option>
                                @foreach (\App\Support\Jenjang::semua() as $j)
                                    @if (\App\Support\Jenjang::normalisasi($santri->jenjang_pendidikan) !== $j['slug'])
                                        <option value="{{ $j['slug'] }}">{{ $j['kode'] }} — {{ $j['nama'] }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <input type="text" name="kelas" required maxlength="50" placeholder="Kelas tujuan (mis. 10A)"
                                class="{{ $inputCls }}">
                            <input type="text" name="alasan" required maxlength="500" placeholder="Alasan pindah jenjang"
                                class="{{ $inputCls }}">
                            <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2.5 text-[11px] font-black text-white transition hover:bg-emerald-800"
                                onclick="return confirm('Pindahkan santri ke jenjang tujuan?')">
                                <i class="fa-solid fa-arrow-right mr-1"></i> Proses Pindah
                            </button>
                        </form>
                    </div>

                    {{-- Naik kelas --}}
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="text-xs font-black text-slate-800 dark:text-slate-100"><i class="fa-solid fa-arrow-up-right-dots mr-1.5 text-emerald-600"></i> Naik / Tinggal Kelas</h3>
                        <p class="mt-1 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                            Proses massal per kelas. Nilai lama tetap terkunci. Rollback hanya oleh Superadmin dengan alasan.
                        </p>
                        <a href="{{ route('admin.santri.naik-kelas') }}"
                            class="mt-3 inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2.5 text-[11px] font-black text-white transition hover:bg-emerald-800">
                            <i class="fa-solid fa-arrow-up-right-dots"></i> Buka Proses Naik Kelas
                        </a>
                    </div>

                    {{-- Arsip --}}
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="text-xs font-black text-slate-800 dark:text-slate-100"><i class="fa-solid fa-box-archive mr-1.5 text-amber-600"></i> Arsipkan (Keluar / Berhenti)</h3>
                        <p class="mt-1 text-[10px] leading-relaxed text-slate-500 dark:text-slate-400">
                            Data tidak dihapus. Akun wali tetap aktif untuk melihat riwayat anak.
                        </p>
                        @if ($santri->sudah_lulus)
                            <p class="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-[10px] font-bold text-emerald-700">Santri sudah lulus — tidak perlu diarsipkan.</p>
                        @else
                            <form action="{{ route('admin.santri.arsipkan', $santri->id) }}" method="POST" class="mt-3 space-y-2"
                                onsubmit="return confirm('Arsipkan data santri ini?');">
                                @csrf
                                <select name="status" required class="{{ $inputCls }}">
                                    <option value="keluar">Keluar / Berhenti</option>
                                    <option value="arsip">Diarsipkan</option>
                                </select>
                                <input type="text" name="alasan" required maxlength="500" placeholder="Alasan keluar/berhenti"
                                    class="{{ $inputCls }}">
                                <button type="submit" class="rounded-xl bg-amber-500 px-4 py-2.5 text-[11px] font-black text-white transition hover:bg-amber-600">
                                    <i class="fa-solid fa-box-archive mr-1"></i> Arsipkan
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </section>

            {{-- RIWAYAT KELAS --}}
            <section class="{{ $cardCls }}">
                <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-clock-rotate-left"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Riwayat Kelas &amp; Jenjang</h2>
                        <p class="text-[10px] text-slate-400">Setiap kenaikan/pindah/keluar tercatat dan tidak terhapus.</p>
                    </div>
                </div>

                <div class="space-y-2">
                    @forelse ($santri->riwayatKelas as $r)
                        <div class="flex flex-col gap-2 rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3.5 py-2.5 dark:border-emerald-500/15 dark:bg-emerald-500/5 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold text-slate-800 dark:text-slate-100">
                                    {{ \App\Support\Jenjang::label($r->jenjang) }} · {{ $r->kelas ?: '-' }}
                                    @if ($r->kamar) · Kamar {{ $r->kamar }} @endif
                                </p>
                                <p class="text-[10px] text-slate-400">{{ $r->tahun_ajaran }} · Semester {{ $r->semester }}{{ $r->keterangan ? ' · '.$r->keterangan : '' }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[9px] font-black text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">{{ $r->labelStatus() }}</span>
                                @if (\App\Support\Akses::superAdmin($user) && $r->status !== 'dibatalkan')
                                    <form action="{{ route('admin.riwayat.rollback', $r) }}" method="POST"
                                        class="flex flex-wrap items-center gap-1"
                                        onsubmit="return confirm('Rollback kenaikan ini? Wajib alasan dan akan tercatat di log.');">
                                        @csrf
                                        <input type="text" name="alasan" required maxlength="500" placeholder="Alasan rollback"
                                            class="w-36 rounded-lg border border-amber-200 px-2 py-1 text-[10px] dark:border-amber-500/30 dark:bg-slate-900 dark:text-white sm:w-40">
                                        <button type="submit" class="rounded-lg bg-amber-500 px-2 py-1 text-[10px] font-black text-white hover:bg-amber-600">Rollback</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 py-6 text-center text-[11px] text-slate-400 dark:border-slate-700 dark:bg-slate-800/40">Belum ada riwayat kelas.</p>
                    @endforelse
                </div>
            </section>
        @endif

        <p class="flex items-center gap-2 px-1 text-[10px] font-semibold text-slate-400">
            <i class="fa-solid fa-clock text-emerald-600 dark:text-emerald-400"></i>
            <span>Terakhir diperbarui: {{ $diperbarui }}</span>
        </p>
    </div>

    <script>
        function salinAlamatSantri() {
            const teks = (document.getElementById('alamat-santri')?.textContent || '').trim();
            if (!teks || teks === '-') return;

            const selesai = function () {
                const ikon = document.getElementById('ikon-salin-alamat');
                if (!ikon) return;
                ikon.className = 'fa-solid fa-check text-[11px]';
                setTimeout(function () {
                    ikon.className = 'fa-regular fa-copy text-[11px]';
                }, 1500);
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(teks).then(selesai).catch(function () {});
                return;
            }

            const area = document.createElement('textarea');
            area.value = teks;
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            try {
                document.execCommand('copy');
                selesai();
            } catch (e) {
                /* Salin tidak didukung browser ini; abaikan. */
            }
            document.body.removeChild(area);
        }
    </script>
@endsection
