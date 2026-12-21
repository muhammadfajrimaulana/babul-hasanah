@extends('layouts.admin')

@section('title', 'Edit Pendaftaran - ' . $pendaftaran->nama_lengkap)

@section('content')
    @php
        $user = auth()->user();
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $cardCls = 'rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5';
        $iconBoxCls = 'grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-sm text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20';
        $errCls = 'mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-400';

        $status = strtolower($pendaftaran->status_pendaftaran ?? 'pending');
        $statusBadge = match ($status) {
            'diterima' => [
                'label' => 'Diterima',
                'kelas' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300',
                'ikon' => 'fa-check',
            ],
            'ditolak' => [
                'label' => 'Ditolak',
                'kelas' => 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300',
                'ikon' => 'fa-xmark',
            ],
            default => [
                'label' => 'Pending',
                'kelas' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
                'ikon' => 'fa-clock',
            ],
        };

        $profil = $profil ?? [];
        $santriTertaut = $santriTertaut ?? null;
        $jenjangTerpilih = (string) old('jenjang_tujuan', $profil['jenjang'] ?? $pendaftaran->jenjang_tujuan);
        $jenjangAda = in_array($jenjangTerpilih, $jenjangList, true);
        $hubunganOpsi = ['ayah' => 'Ayah', 'ibu' => 'Ibu', 'wali' => 'Wali'];
        $hubunganTampil = $hubunganOpsi[$profil['hubungan_wali'] ?? 'wali'] ?? 'Wali';
        $jenisKelaminTerpilih = (string) old('jenis_kelamin', $profil['jenis_kelamin'] ?? $pendaftaran->jenis_kelamin);
        $bisaLihatSantri = $santriTertaut && $user->bisa('santri.lihat')
            && \App\Support\Akses::cocokJenjang($user, $santriTertaut->jenjang_pendidikan);

        $namaTampil = (string) ($profil['nama_lengkap'] ?? $pendaftaran->nama_lengkap ?? '');
        $kataNama = array_values(array_filter(
            preg_split('/\s+/u', trim($namaTampil)) ?: [],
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

        {{-- PESAN ERROR VALIDASI --}}
        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="font-black"><i class="fa-solid fa-circle-exclamation mr-1"></i> Data belum bisa disimpan:</p>
                <ul class="mt-1.5 list-disc space-y-0.5 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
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
                    </span>
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                            <i class="fa-solid fa-pen-to-square"></i> Edit Pendaftaran PPDB
                        </span>
                        <h1 class="mt-2 break-words text-xl font-black leading-tight tracking-tight sm:text-2xl lg:text-3xl">{{ $namaTampil }}</h1>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-black {{ $statusBadge['kelas'] }}">
                                <i class="fa-solid {{ $statusBadge['ikon'] }} text-[9px]"></i> {{ $statusBadge['label'] }}
                            </span>
                            <span class="text-[11px] font-semibold text-emerald-50/90">
                                No. Pendaftaran: <span class="font-mono">{{ $pendaftaran->no_pendaftaran }}</span>
                                @if ($santriTertaut)
                                    &bull; NIS: {{ $santriTertaut->nomor_induk ?: '-' }}
                                @endif
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                    @if ($bisaLihatSantri)
                        <a href="{{ route('admin.santri.detail', $santriTertaut->id) }}"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-4 focus:ring-white/20 sm:flex-none">
                            <i class="fa-solid fa-user-graduate"></i> Lihat Data Santri
                        </a>
                    @endif
                    <a href="{{ route('admin.pendaftaran.index') }}"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-xs font-bold text-white ring-1 ring-white/20 transition hover:bg-white/20 focus:outline-none focus:ring-4 focus:ring-white/20 sm:flex-none">
                        <i class="fa-solid fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </section>

        @if ($santriTertaut)
            <div class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-semibold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-info mt-0.5 text-emerald-600 dark:text-emerald-400"></i>
                <span>
                    Pendaftar ini sudah tertaut ke Data Santri
                    <b>{{ $santriTertaut->nama_lengkap }}</b>
                    (NIS {{ $santriTertaut->nomor_induk ?: '-' }}). Perubahan di sini akan ikut memperbarui
                    Data Santri dan akun Portal Wali yang tertaut.
                </span>
            </div>
        @endif

        @if ($status === 'diterima' && ! $santriTertaut)
            <div class="flex items-start gap-2.5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-xs font-semibold text-amber-800 shadow-sm dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                <span>Status pendaftar sudah diterima, tetapi data santri tertaut belum ditemukan.</span>
            </div>
        @endif

        <form action="{{ route('admin.pendaftaran.update', $pendaftaran->id) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            {{-- 1. DATA CALON SANTRI --}}
            <section class="{{ $cardCls }}">
                <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-user"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">1. Data Calon Santri</h2>
                        <p class="text-[10px] text-slate-400">Identitas pokok calon santri</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="nama_lengkap" class="{{ $labelCls }}">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input id="nama_lengkap" type="text" name="nama_lengkap" required maxlength="255"
                            value="{{ old('nama_lengkap', $profil['nama_lengkap'] ?? $pendaftaran->nama_lengkap) }}" class="{{ $inputCls }}">
                        @error('nama_lengkap') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="jenis_kelamin" class="{{ $labelCls }}">Jenis Kelamin</label>
                        <select id="jenis_kelamin" name="jenis_kelamin" class="{{ $inputCls }}">
                            <option value="">— Belum diisi —</option>
                            @foreach (\App\Models\Santri::JENIS_KELAMIN as $kode => $label)
                                <option value="{{ $kode }}" @selected($jenisKelaminTerpilih === $kode)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('jenis_kelamin') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="tempat_tanggal_lahir" class="{{ $labelCls }}">Tempat, Tanggal Lahir <span class="text-rose-500">*</span></label>
                        <input id="tempat_tanggal_lahir" type="text" name="tempat_tanggal_lahir" required maxlength="255"
                            value="{{ old('tempat_tanggal_lahir', $profil['tempat_tanggal_lahir'] ?? $pendaftaran->tempat_tanggal_lahir) }}"
                            class="{{ $inputCls }}" placeholder="Contoh: Padang Lawas, 12 Januari 2012">
                        @error('tempat_tanggal_lahir') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="no_hp_aktif" class="{{ $labelCls }}">No. HP Santri / Aktif (WA) <span class="text-rose-500">*</span></label>
                        <input id="no_hp_aktif" type="text" name="no_hp_aktif" required maxlength="30"
                            value="{{ old('no_hp_aktif', $profil['no_hp'] ?? $pendaftaran->no_hp_aktif) }}" class="{{ $inputCls }}"
                            placeholder="08xxxxxxxxxx">
                        @error('no_hp_aktif') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="email_santri" class="{{ $labelCls }}">Email Santri <span class="text-rose-500">*</span></label>
                        <input id="email_santri" type="email" name="email_santri" required maxlength="255"
                            value="{{ old('email_santri', $profil['email_santri'] ?? $pendaftaran->email_santri) }}" class="{{ $inputCls }}"
                            placeholder="email.santri@gmail.com">
                        <p class="mt-1 text-[10px] text-slate-400">Harus berbeda dari email wali. Dipakai sebagai akun alumni saat kelulusan.</p>
                        @error('email_santri') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="alamat_domisili" class="{{ $labelCls }}">Alamat Tinggal (Domisili) <span class="text-rose-500">*</span></label>
                        <textarea id="alamat_domisili" name="alamat_domisili" rows="3" required maxlength="1000"
                            class="{{ $inputCls }}">{{ old('alamat_domisili', $profil['alamat'] ?? $pendaftaran->alamat_domisili) }}</textarea>
                        @error('alamat_domisili') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- 2. DATA ORANG TUA / WALI --}}
            <section class="{{ $cardCls }}">
                <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-users"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">2. Data Orang Tua / Wali</h2>
                        <p class="text-[10px] text-slate-400">Wali yang terdaftar dan akun Portal Wali</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="nama_ortu_wali" class="{{ $labelCls }}">Nama Orang Tua / Wali <span class="text-rose-500">*</span></label>
                        <input id="nama_ortu_wali" type="text" name="nama_ortu_wali" required maxlength="255"
                            value="{{ old('nama_ortu_wali', $profil['nama_wali'] ?? $pendaftaran->nama_ortu_wali) }}" class="{{ $inputCls }}">
                        @error('nama_ortu_wali') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="no_hp_ortu" class="{{ $labelCls }}">No. HP Wali (WhatsApp) <span class="text-rose-500">*</span></label>
                        <input id="no_hp_ortu" type="text" name="no_hp_ortu" required maxlength="30"
                            value="{{ old('no_hp_ortu', $profil['no_hp_wali'] ?? $pendaftaran->no_hp_ortu) }}" class="{{ $inputCls }}"
                            placeholder="08xxxxxxxxxx">
                        @error('no_hp_ortu') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="pekerjaan_ortu" class="{{ $labelCls }}">Pekerjaan Wali</label>
                        <input id="pekerjaan_ortu" type="text" name="pekerjaan_ortu" maxlength="150"
                            value="{{ old('pekerjaan_ortu', $profil['pekerjaan_wali'] ?? $pendaftaran->pekerjaan_ortu) }}"
                            class="{{ $inputCls }}" placeholder="Contoh: Petani, Guru, Wiraswasta">
                        @error('pekerjaan_ortu') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="{{ $labelCls }}">Hubungan dengan Santri</label>
                        <div class="flex min-h-[42px] w-full items-center gap-2 rounded-xl border border-emerald-100 bg-emerald-50/60 px-3.5 text-xs font-bold text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <i class="fa-solid fa-user-shield text-[10px]"></i>
                            <span>{{ $hubunganTampil }}</span>
                        </div>
                        <p class="mt-1 text-[10px] text-slate-400">Mengikuti data wali pada Data Santri.</p>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="email" class="{{ $labelCls }}">Email Orang Tua / Wali <span class="text-rose-500">*</span></label>
                        <input id="email" type="email" name="email" required maxlength="255" autocomplete="email"
                            value="{{ old('email', $profil['email_wali'] ?? $pendaftaran->email) }}" class="{{ $inputCls }}"
                            placeholder="email.orangtua@gmail.com">
                        <p class="mt-1 text-[10px] text-slate-400">
                            Email milik orang tua/wali yang dipakai untuk <b>login Portal Wali Santri</b>.
                        </p>
                        @error('email') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- 3. DATA AKADEMIK & SEKOLAH ASAL --}}
            <section class="{{ $cardCls }}">
                <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-graduation-cap"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">3. Data Akademik &amp; Sekolah Asal</h2>
                        <p class="text-[10px] text-slate-400">Jenjang tujuan dan riwayat sekolah</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="jenjang_tujuan" class="{{ $labelCls }}">Pilihan Jenjang <span class="text-rose-500">*</span></label>
                        <select id="jenjang_tujuan" name="jenjang_tujuan" required class="{{ $inputCls }}">
                            <option value="">— Pilih Jenjang —</option>
                            @foreach ($jenjangList as $jenjang)
                                <option value="{{ $jenjang }}" @selected($jenjangTerpilih === $jenjang)>{{ $jenjang }}</option>
                            @endforeach
                            @if ($jenjangTerpilih !== '' && ! $jenjangAda)
                                <option value="{{ $jenjangTerpilih }}" selected>{{ $jenjangTerpilih }} (data lama)</option>
                            @endif
                        </select>
                        @error('jenjang_tujuan') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="asal_sekolah" class="{{ $labelCls }}">Sekolah Asal <span class="text-rose-500">*</span></label>
                        <input id="asal_sekolah" type="text" name="asal_sekolah" required maxlength="255"
                            value="{{ old('asal_sekolah', $pendaftaran->asal_sekolah) }}" class="{{ $inputCls }}">
                        @error('asal_sekolah') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="alamat_sekolah" class="{{ $labelCls }}">Alamat Sekolah Asal <span class="text-rose-500">*</span></label>
                        <textarea id="alamat_sekolah" name="alamat_sekolah" rows="3" required maxlength="1000"
                            class="{{ $inputCls }}">{{ old('alamat_sekolah', $pendaftaran->alamat_sekolah) }}</textarea>
                        @error('alamat_sekolah') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="tahun_lulus" class="{{ $labelCls }}">Tahun Lulus <span class="text-rose-500">*</span></label>
                        <input id="tahun_lulus" type="text" name="tahun_lulus" required inputmode="numeric" maxlength="4"
                            pattern="[0-9]{4}" value="{{ old('tahun_lulus', $pendaftaran->tahun_lulus) }}" class="{{ $inputCls }}">
                        @error('tahun_lulus') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="nisn" class="{{ $labelCls }}">NISN</label>
                        <input id="nisn" type="text" name="nisn" maxlength="20" inputmode="numeric"
                            value="{{ old('nisn', $pendaftaran->nisn) }}" class="{{ $inputCls }}">
                        @error('nisn') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- FOOTER AKSI --}}
            <div class="flex flex-col-reverse gap-2 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
                <p class="flex items-center gap-2 text-[10px] font-semibold text-slate-400">
                    <i class="fa-solid fa-shield-halved text-emerald-600 dark:text-emerald-400"></i>
                    @if ($santriTertaut)
                        Perubahan langsung diselaraskan ke Data Santri &amp; akun Portal Wali.
                    @else
                        Perubahan langsung tampil di halaman Verifikasi PPDB.
                    @endif
                </p>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <a href="{{ route('admin.pendaftaran.index') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-5 py-2.5 text-xs font-bold text-slate-600 transition hover:border-emerald-300 hover:bg-emerald-50/50 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                        <i class="fa-solid fa-xmark text-[10px]"></i> Batal
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-6 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-500/20 active:scale-95">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>

        {{-- ZONA HAPUS / ARSIP --}}
        @if ($user->bisa('pendaftaran.ubah'))
            @if ($santriTertaut)
                <div class="flex flex-col gap-3 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                            <i class="fa-solid fa-box-archive"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Arsip PPDB Terkunci</h2>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                                Data pendaftaran ini sudah tertaut Data Santri sehingga dipertahankan sebagai arsip PPDB
                                dan tidak bisa dihapus. Kelola data santri melalui halaman Data Santri.
                            </p>
                        </div>
                    </div>
                    @if ($bisaLihatSantri)
                        <a href="{{ route('admin.santri.detail', $santriTertaut->id) }}"
                            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <i class="fa-solid fa-user-graduate"></i> Lihat Data Santri
                        </a>
                    @endif
                </div>
            @else
                <div class="flex flex-col gap-3 rounded-3xl border border-rose-200 bg-white p-5 shadow-sm dark:border-rose-500/20 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-black text-rose-700 dark:text-rose-400">Hapus Data Pendaftaran</h2>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                            Data pendaftaran yang belum diverifikasi akan dihapus permanen.
                        </p>
                    </div>
                    <form action="{{ route('admin.pendaftaran.destroy', $pendaftaran->id) }}" method="POST"
                        class="self-start sm:self-center"
                        onsubmit="return confirm('Hapus data pendaftaran ini secara permanen?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-rose-700 active:scale-95">
                            <i class="fa-solid fa-trash"></i> Hapus Pendaftaran
                        </button>
                    </form>
                </div>
            @endif
        @endif
    </div>
@endsection
