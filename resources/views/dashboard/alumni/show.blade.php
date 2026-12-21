@extends('layouts.admin')

@section('title', 'Detail Alumni - ' . $alumni->nama)

@section('content')
    @php
        $user = auth()->user();
        $v = fn ($value) => filled($value) ? $value : '-';

        $labelCls = 'text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400';
        $boxCls = 'rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3.5 py-2.5 dark:border-emerald-500/15 dark:bg-emerald-500/5';
        $cardCls = 'rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5';
        $iconBoxCls = 'grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-sm text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20';

        $bisaUbah = $user->bisa('alumni.ubah');
        $bisaProsesLegal = $user->bisa('legalisir.ubah');
        $santriDokumen = $tautanSiap ? $alumni->santri : null;
        $dokumenTersedia = $santriDokumen ? $santriDokumen->dokumen->keyBy('jenis') : collect();

        $kataNama = array_values(array_filter(
            preg_split('/\s+/u', trim((string) ($alumni->nama ?? ''))) ?: [],
            fn ($k) => $k !== ''
        ));
        $inisial = '?';
        if ($kataNama !== []) {
            $inisial = mb_strtoupper(mb_substr($kataNama[0], 0, 1));
            if (count($kataNama) > 1) {
                $inisial .= mb_strtoupper(mb_substr($kataNama[1], 0, 1));
            }
        }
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

        @if ($errors->any())
            <div class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-triangle-exclamation mt-0.5 text-sm text-rose-600 dark:text-rose-400"></i>
                <div>
                    <p class="font-black">Periksa kembali isian berikut:</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-4 font-semibold">
                        @foreach ($errors->all() as $pesan)
                            <li>{{ $pesan }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{-- HERO --}}
        <section class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6 lg:px-8 lg:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex min-w-0 items-start gap-4">
                    @if ($alumni->foto_url)
                        <img src="{{ $alumni->foto_url }}" alt="Foto {{ $alumni->nama }}"
                            class="h-16 w-16 shrink-0 rounded-2xl object-cover ring-2 ring-white/25 sm:h-20 sm:w-20">
                    @else
                        <span class="relative grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-white/10 text-xl font-black tracking-wide ring-1 ring-white/25 sm:h-20 sm:w-20 sm:text-2xl">
                            {{ $inisial }}
                            <span class="absolute -bottom-1 -right-1 h-4 w-4 rounded-full border-2 border-emerald-800 bg-emerald-300" title="Data Alumni"></span>
                        </span>
                    @endif
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-user-graduate"></i> Data Alumni
                        </span>
                        <h1 class="mt-2 break-words text-xl font-black leading-tight tracking-tight sm:text-2xl lg:text-3xl">{{ $alumni->nama }}</h1>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            @include('dashboard.alumni._status', ['alumni' => $alumni, 'tautanSiap' => $tautanSiap])
                            <span class="text-[11px] font-semibold text-emerald-50/90">
                                {{ $v($alumni->jenjang) }} &bull; Angkatan {{ $v($alumni->tahun_lulus) }}
                                @if ($alumni->nisn)
                                    &bull; NISN {{ $alumni->nisn }}
                                @endif
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                    @if ($bisaUbah)
                        <a href="{{ route('admin.alumni.edit', $alumni) }}"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-4 focus:ring-white/20 sm:flex-none">
                            <i class="fa-solid fa-pen-to-square"></i> Edit Data
                        </a>
                        @if ($akunSiap)
                            <form action="{{ route('admin.alumni.reset-password', $alumni) }}" method="POST" class="flex-1 sm:flex-none"
                                onsubmit="return confirm('{{ $akunAlumni ? 'Reset password' : 'Buat akun' }} alumni {{ $alumni->nama }}? Kredensial dikirim ke {{ $akunAlumni?->email ?: ($alumni->email ?: 'email alumni') }} dan langsung bisa dipakai.');">
                                @csrf
                                <button type="submit"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-xs font-bold text-white ring-1 ring-white/20 transition hover:bg-white/20 focus:outline-none focus:ring-4 focus:ring-white/20">
                                    <i class="fa-solid fa-key"></i>
                                    {{ $akunAlumni ? 'Reset Password' : 'Buat Akun' }}
                                </button>
                            </form>
                        @endif
                    @endif
                    <a href="{{ route('admin.alumni.index') }}"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-xs font-bold text-white ring-1 ring-white/20 transition hover:bg-white/20 focus:outline-none focus:ring-4 focus:ring-white/20 sm:flex-none">
                        <i class="fa-solid fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </section>

        {{-- LOMPATAN CEPAT --}}
        <div class="flex flex-wrap items-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
            <span class="mr-1 text-[10px] font-black uppercase tracking-wider text-slate-400">Lompat ke</span>
            @foreach ([
                '#data-diri' => 'Data Diri',
                '#kontak' => 'Kontak',
                '#akun' => 'Akun',
                '#kegiatan' => 'Kegiatan',
                '#testimoni' => 'Testimoni',
                '#dokumen' => 'Dokumen Kelulusan',
                '#legalisir' => 'Legalisir',
            ] as $target => $label)
                <a href="{{ $target }}"
                    class="rounded-full border border-slate-200 px-3 py-1.5 text-[10px] font-bold text-slate-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        {{-- KARTU 1: DATA PRIBADI & AKADEMIK --}}
        <section class="{{ $cardCls }} scroll-mt-24" id="data-diri">
            <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-id-card"></i></span>
                <div>
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">1. Data Pribadi &amp; Akademik</h2>
                    <p class="text-[10px] text-slate-400">Identitas alumni saat menempuh pendidikan</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                <div class="{{ $boxCls }}">
                    <p class="{{ $labelCls }}">NIS / No. Induk</p>
                    <p class="mt-1 font-mono text-xs font-black text-slate-900 dark:text-slate-100">
                        @if ($tautanSiap && $alumni->santri)
                            <a href="{{ route('admin.santri.detail', $alumni->santri->id) }}"
                                class="text-emerald-700 hover:underline dark:text-emerald-300">
                                {{ $v($alumni->santri->nomor_induk) }}
                            </a>
                        @else
                            -
                        @endif
                    </p>
                </div>

                <div class="{{ $boxCls }}">
                    <p class="{{ $labelCls }}">NISN</p>
                    <p class="mt-1 font-mono text-xs font-black text-slate-900 dark:text-slate-100">{{ $v($alumni->nisn) }}</p>
                </div>

                <div class="{{ $boxCls }}">
                    <p class="{{ $labelCls }}">Jenis Kelamin</p>
                    <p class="mt-1 text-xs font-black text-slate-900 dark:text-slate-100">
                        {{ $alumni->jenis_kelamin === 'L' ? 'Laki-laki' : ($alumni->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
                    </p>
                </div>

                <div class="{{ $boxCls }}">
                    <p class="{{ $labelCls }}">Jenjang Terakhir</p>
                    <span class="mt-1.5 inline-flex w-fit items-center rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-[#0F5C43] dark:bg-emerald-500/15 dark:text-emerald-300">
                        {{ $v($alumni->jenjang) }}
                    </span>
                </div>

                <div class="{{ $boxCls }}">
                    <p class="{{ $labelCls }}">Tahun Masuk</p>
                    <p class="mt-1 text-xs font-black text-slate-900 dark:text-slate-100">{{ $v($alumni->tahun_masuk) }}</p>
                </div>

                <div class="{{ $boxCls }}">
                    <p class="{{ $labelCls }}">Tahun Lulus</p>
                    <p class="mt-1 text-xs font-black text-slate-900 dark:text-slate-100">{{ $v($alumni->tahun_lulus) }}</p>
                </div>

                <div class="{{ $boxCls }} sm:col-span-2 lg:col-span-3">
                    <p class="{{ $labelCls }}">Status Data</p>
                    <div class="mt-1.5">
                        @if ($tautanSiap && $alumni->santri)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-100 px-2.5 py-1 text-[10px] font-black text-indigo-800 dark:bg-indigo-500/20 dark:text-indigo-300">
                                <i class="fa-solid fa-link text-[9px]"></i>
                                Tertaut ke santri {{ $alumni->santri->nama_lengkap }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-black text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                <i class="fa-solid fa-pen text-[9px]"></i> Diinput manual
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">

            {{-- KARTU 2: KONTAK & DOMISILI --}}
            <section class="{{ $cardCls }} scroll-mt-24" id="kontak">
                <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-address-book"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">2. Kontak &amp; Domisili</h2>
                        <p class="text-[10px] text-slate-400">Data yang dibutuhkan untuk menghubungi alumni</p>
                    </div>
                </div>

                <div class="space-y-2.5">
                    <div class="{{ $boxCls }}">
                        <p class="{{ $labelCls }}">No. HP / WhatsApp</p>
                        <p class="mt-1 font-mono text-xs font-black text-slate-900 dark:text-slate-100">{{ $v($alumni->no_hp) }}</p>
                    </div>
                    <div class="{{ $boxCls }}">
                        <p class="{{ $labelCls }}">Email</p>
                        <p class="mt-1 break-all text-xs font-black text-slate-900 dark:text-slate-100">{{ $v($alumni->email) }}</p>
                    </div>
                    <div class="{{ $boxCls }}">
                        <p class="{{ $labelCls }}">Alamat</p>
                        <p class="mt-1 break-words text-xs font-bold leading-relaxed text-slate-900 dark:text-slate-100">{{ $v($alumni->alamat) }}</p>
                    </div>
                </div>
            </section>

            {{-- KARTU 3: AKUN LOGIN ALUMNI --}}
            <section class="{{ $cardCls }} scroll-mt-24" id="akun">
                <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-user-lock"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">3. Akun Login Alumni</h2>
                        <p class="text-[10px] text-slate-400">Username dan status kredensial Portal Alumni</p>
                    </div>
                </div>

                @if (! $akunSiap)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                        <p class="font-black"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Kolom akun alumni belum tersedia.</p>
                        <p class="mt-1">Jalankan <b>php artisan migrate</b> terlebih dahulu.</p>
                    </div>
                @elseif ($akunAlumni)
                    <div class="space-y-2.5">
                        <div class="{{ $boxCls }}">
                            <p class="{{ $labelCls }}">Username (Email)</p>
                            <p class="mt-1 break-all text-xs font-black text-slate-900 dark:text-slate-100">{{ $akunAlumni->email }}</p>
                        </div>
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div class="{{ $boxCls }}">
                                <p class="{{ $labelCls }}">Status Akun</p>
                                <p class="mt-1 text-xs font-black">
                                    @if ($akunAlumni->is_active)
                                        <span class="text-emerald-700 dark:text-emerald-400">Aktif</span>
                                    @else
                                        <span class="text-rose-600 dark:text-rose-400">Nonaktif</span>
                                    @endif
                                </p>
                            </div>
                            <div class="{{ $boxCls }}">
                                <p class="{{ $labelCls }}">Password</p>
                                <div class="mt-1.5">
                                    @if ($akunAlumni->must_change_password)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-black text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">
                                            Sementara{{ $akunAlumni->passwordSementaraKedaluwarsa() ? ' · kedaluwarsa' : '' }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-[#0F5C43] dark:bg-emerald-500/15 dark:text-emerald-300">
                                            Langsung dipakai
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    <p class="mt-4 rounded-xl border border-slate-100 bg-slate-50/70 px-3.5 py-2.5 text-[10px] leading-relaxed text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                        Gunakan tombol <b>Reset Password</b> di atas untuk mengirim password baru ke username di atas.
                        Password langsung bisa dipakai, hanya dikirim lewat email, dan tidak dapat dilihat oleh admin.
                    </p>
                @else
                    <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center text-xs italic text-slate-400 dark:border-slate-700 dark:bg-slate-800/40">
                        <i class="fa-solid fa-user-lock mb-2 block text-lg"></i>
                        Alumni ini belum memiliki akun login. Gunakan tombol <b>Buat Akun</b> di atas atau <b>Buat Akun Massal</b> pada halaman Data Alumni.
                    </div>
                @endif
            </section>

            {{-- KARTU 4: KEGIATAN SETELAH LULUS --}}
            <section class="{{ $cardCls }} scroll-mt-24" id="kegiatan">
                <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-briefcase"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">4. Kegiatan Setelah Lulus</h2>
                        <p class="text-[10px] text-slate-400">Kuliah, bekerja, wirausaha, atau mengabdi</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <div class="{{ $boxCls }}">
                        <p class="{{ $labelCls }}">Kegiatan</p>
                        <div class="mt-1.5">
                            @if ($alumni->kegiatan)
                                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-[#0F5C43] dark:bg-emerald-500/15 dark:text-emerald-300">
                                    {{ $alumni->kegiatan }}
                                </span>
                            @else
                                <span class="text-xs font-black text-slate-900 dark:text-slate-100">-</span>
                            @endif
                        </div>
                    </div>
                    <div class="{{ $boxCls }}">
                        <p class="{{ $labelCls }}">Kampus / Tempat Kerja / Usaha</p>
                        <p class="mt-1 text-xs font-black text-slate-900 dark:text-slate-100">{{ $v($alumni->instansi) }}</p>
                    </div>
                </div>
            </section>

            {{-- KARTU 5: TESTIMONI --}}
            <section class="{{ $cardCls }} scroll-mt-24" id="testimoni">
                <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-quote-left"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">5. Testimoni</h2>
                        <p class="text-[10px] text-slate-400">Kesan dan pesan untuk pesantren</p>
                    </div>
                </div>

                @if (filled($alumni->testimoni))
                    <blockquote class="rounded-xl border border-emerald-100/80 bg-emerald-50/50 p-4 text-xs italic leading-relaxed text-slate-700 dark:border-emerald-500/15 dark:bg-emerald-500/5 dark:text-slate-300">
                        “{{ $alumni->testimoni }}”
                    </blockquote>
                @else
                    <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center text-xs italic text-slate-400 dark:border-slate-700 dark:bg-slate-800/40">
                        <i class="fa-solid fa-quote-left mb-2 block text-lg text-slate-300"></i>
                        Belum ada testimoni.
                    </div>
                @endif
            </section>
        </div>

        {{-- KARTU 6: DOKUMEN KELULUSAN --}}
        <section class="{{ $cardCls }} scroll-mt-24" id="dokumen">
            <div class="mb-4 flex flex-col gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-folder-open"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">6. Dokumen Kelulusan</h2>
                        <p class="text-[10px] leading-relaxed text-slate-400">
                            Ijazah, SKL, transkrip kelulusan final, dan sertifikat. Titipkan berkas setelah santri dinyatakan lulus; alumni hanya mengunduh.
                            Berkas tampil di <b>/portal/dokumen</b> (wali) dan <b>/alumni/dokumen</b> (alumni).
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    @if ($santriDokumen)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-[#0F5C43] dark:bg-emerald-500/15 dark:text-emerald-300">
                            <i class="fa-solid fa-folder-open text-[9px]"></i>
                            {{ $dokumenTersedia->count() }}/{{ count(\App\Models\DokumenSantri::JENIS) }} tersedia
                        </span>
                    @endif
                    @if ($santriDokumen && $bisaUbah)
                        <a href="{{ route('admin.santri.detail', $alumni->santri_id) }}"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2 text-[10px] font-bold text-slate-600 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Detail santri
                        </a>
                    @endif
                </div>
            </div>

            @if ($alumni->nilai_path)
                <div class="mb-4 flex flex-col gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300 sm:flex-row sm:items-center sm:justify-between">
                    <p class="font-bold">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                        Masih ada berkas nilai lama. Unggah ulang sebagai <b>Transkrip Kelulusan (Final)</b> agar tampil di portal.
                    </p>
                    <a href="{{ route('admin.alumni.nilai.unduh', $alumni) }}"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-white px-3 py-2 text-[10px] font-black text-amber-700 shadow-sm hover:bg-amber-100 dark:bg-slate-900 dark:text-amber-300">
                        <i class="fa-solid fa-download"></i> Unduh nilai lama
                    </a>
                </div>
            @endif

            @if (! $tautanSiap || ! $alumni->santri)
                <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                    <p class="font-black"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Alumni belum tertaut ke data santri.</p>
                    <p class="mt-1">Tautkan santri asal terlebih dahulu agar dokumen bisa diunggah dan tampil di portal wali/alumni.</p>
                </div>
            @else
                @php
                    $bolehUnggahDokumen = $bisaUbah && $santriSudahLulus;
                @endphp

                @if (! $santriSudahLulus)
                    <div class="mb-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                        <p class="font-black"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Santri belum dinyatakan lulus.</p>
                        <p class="mt-1">Dokumen akhir dan nilai akhir hanya dapat diunggah setelah status santri diubah menjadi <b>Lulus</b> pada halaman detail santri.</p>
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach (\App\Models\DokumenSantri::JENIS as $jenis => $label)
                        @php $d = $dokumenTersedia->get($jenis); @endphp
                        <div class="rounded-2xl border p-4 {{ $d ? 'border-emerald-200 bg-emerald-50/40 dark:border-emerald-500/20 dark:bg-emerald-500/10' : 'border-dashed border-slate-200 bg-slate-50/40 dark:border-slate-700 dark:bg-slate-800/30' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-black text-slate-800 dark:text-slate-100">{{ $label }}</p>
                                    @if ($d)
                                        <p class="mt-0.5 truncate text-[10px] text-slate-500">{{ $d->file_name ?: 'Berkas' }}</p>
                                        <p class="text-[10px] text-slate-400">
                                            {{ $d->ukuranManusia() }}{{ $d->created_at ? ' · '.$d->created_at->translatedFormat('d M Y') : '' }}
                                        </p>
                                    @else
                                        <p class="mt-0.5 text-[10px] text-slate-400">Belum diunggah.</p>
                                    @endif
                                </div>
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl {{ $d ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-400 dark:bg-slate-700 dark:text-slate-500' }}">
                                    <i class="fa-solid fa-file-pdf text-[11px]"></i>
                                </span>
                            </div>

                            @if ($d)
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <a href="{{ $d->url() }}" target="_blank" rel="noopener" title="Lihat {{ $label }}"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-[10px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                        <i class="fa-solid fa-up-right-from-square"></i> Buka
                                    </a>
                                    @if ($bolehUnggahDokumen)
                                        <form action="{{ route('admin.santri.dokumen.hapus', $d) }}" method="POST" onsubmit="return confirm('Hapus dokumen {{ $label }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-500/30 dark:bg-slate-900 dark:text-rose-300">
                                                <i class="fa-solid fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif

                            @if ($bolehUnggahDokumen)
                                <details class="mt-3">
                                    <summary class="cursor-pointer text-[10px] font-black text-emerald-700 marker:content-none dark:text-emerald-400">
                                        <i class="fa-solid fa-upload mr-1"></i> {{ $d ? 'Edit / Ganti Berkas' : 'Unggah Berkas' }}
                                    </summary>
                                    <form action="{{ route('admin.santri.dokumen.store', $santriDokumen->id) }}" method="POST" enctype="multipart/form-data" class="mt-2 space-y-2">
                                        @csrf
                                        <input type="hidden" name="jenis" value="{{ $jenis }}">
                                        <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-[10px] text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-700 file:px-3 file:py-1.5 file:text-[10px] file:font-black file:text-white dark:border-slate-700 dark:bg-slate-900" required>
                                        <p class="text-[10px] text-slate-400">PDF / JPG / PNG · maks {{ $batasUnggah }}</p>
                                        <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                            <i class="fa-solid fa-floppy-disk"></i> Simpan Berkas
                                        </button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- KARTU 7: LEGALISIR --}}
        <section class="{{ $cardCls }} scroll-mt-24" id="legalisir">
            <div class="mb-4 flex flex-col gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-stamp"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">7. Legalisir</h2>
                        <p class="text-[10px] leading-relaxed text-slate-400">
                            Pengajuan legalisir dokumen alumni. Perbarui status, isi catatan, dan unggah berkas hasil agar dapat diunduh alumni setelah selesai.
                        </p>
                    </div>
                </div>
                <span class="inline-flex w-fit shrink-0 items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-[#0F5C43] dark:bg-emerald-500/15 dark:text-emerald-300">
                    <i class="fa-solid fa-file-lines text-[9px]"></i> {{ $legalisir->count() }} pengajuan
                </span>
            </div>

            @if ($bisaProsesLegal)
                <form action="{{ route('admin.alumni.legalisir.store', $alumni) }}" method="POST"
                    class="mb-4 grid grid-cols-1 items-end gap-3 rounded-2xl border border-emerald-100/80 bg-emerald-50/50 p-4 dark:border-emerald-500/15 dark:bg-emerald-500/5 sm:grid-cols-[1fr_130px_auto]">
                    @csrf
                    <div>
                        <label for="jenis_dokumen_legalisir" class="{{ $labelCls }}">Ajukan Legalisir — Jenis Dokumen</label>
                        <select id="jenis_dokumen_legalisir" name="jenis_dokumen" required
                            class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                            <option value="">— Pilih dokumen —</option>
                            @foreach ($jenisDokumen as $label)
                                <option value="{{ $label }}" @selected(old('jenis_dokumen') === $label)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jumlah_legalisir" class="{{ $labelCls }}">Jumlah Salinan</label>
                        <input id="jumlah_legalisir" type="number" name="jumlah" min="1" max="10"
                            value="{{ old('jumlah', 1) }}" required
                            class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                    </div>
                    <button type="submit"
                        class="inline-flex h-[34px] items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-2 text-[11px] font-black text-white shadow-sm transition hover:bg-emerald-800">
                        <i class="fa-solid fa-stamp"></i> Ajukan Legalisir
                    </button>
                </form>
            @endif

            <div class="space-y-3">
                @forelse ($legalisir as $item)
                    @include('dashboard.alumni._legalisir-item', [
                        'item' => $item,
                        'statusLegal' => $statusLegalisir,
                        'bisaProses' => $bisaProsesLegal,
                        'tampilNama' => false,
                    ])
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center text-xs italic text-slate-400 dark:border-slate-700 dark:bg-slate-800/40">
                        <i class="fa-solid fa-stamp mb-2 block text-lg text-slate-300"></i>
                        Belum ada pengajuan legalisir.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
