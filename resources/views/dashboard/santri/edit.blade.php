@extends('layouts.admin')

@section('title', 'Edit Data Santri - ' . $santri->nama_lengkap)

@section('content')
    @php
        $user = auth()->user();
        $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
        $cardCls = 'rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5';
        $iconBoxCls = 'grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-sm text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20';
        $errCls = 'mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-400';

        $infoJenjang = \App\Support\Akses::jenjangInfo($user);
        $batasiJenjang = $infoJenjang !== null;
        $jenjangTerpilih = $jenjangAktif ?: ($infoJenjang['slug'] ?? '');
        $opsiJenjang = $semuaJenjang ?? [];
        $opsiJenjangTersedia = collect($opsiJenjang)->contains(fn ($j) => $j['slug'] === $jenjangTerpilih);

        $profil = $profil ?? [];
        $nilaiProfil = fn (string $kunci) => old($kunci, $profil[$kunci] ?? '');

        $hubunganOpsi = ['ayah' => 'Ayah', 'ibu' => 'Ibu', 'wali' => 'Wali'];
        $hubunganTerpilih = strtolower((string) old('hubungan_wali', $profil['hubungan_wali'] ?? 'wali'));

        $kataNama = array_values(array_filter(preg_split('/\s+/u', trim((string) ($santri->nama_lengkap ?? ''))) ?: [], fn ($k) => $k !== ''));
        $inisial = '?';
        if ($kataNama !== []) {
            $inisial = mb_strtoupper(mb_substr($kataNama[0], 0, 1));
            if (count($kataNama) > 1) {
                $inisial .= mb_strtoupper(mb_substr($kataNama[1], 0, 1));
            }
        }

        $kelasIdTerpilih = (string) old('kelas_id', $santri->kelas_id ?? '');
        $kelasManual = old('kelas', $santri->kelas);
        $jumlahKelas = count($daftarKelas ?? []);
        $profilSiap = \App\Models\Santri::siapKolom('tempat_tanggal_lahir');
    @endphp

    <div class="w-full space-y-5 pb-8">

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

        @if (! $profilSiap)
            <div class="flex items-start gap-2.5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-xs font-bold text-amber-800 shadow-sm dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                <span>Kolom data pribadi &amp; wali belum tersedia di database. Jalankan <b>php artisan migrate</b> agar perubahan TTL, HP, hubungan, HP, dan pekerjaan wali dapat disimpan.</span>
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
                            <i class="fa-solid fa-pen-to-square"></i> Edit Data Santri
                        </span>
                        <h1 class="mt-2 break-words text-xl font-black leading-tight tracking-tight sm:text-2xl lg:text-3xl">{{ $santri->nama_lengkap }}</h1>
                        <p class="mt-2 text-[11px] font-semibold text-emerald-50/90">
                            NIS: {{ $santri->nomor_induk ?: '-' }} &bull; Perbarui data agar sama dengan tampilan halaman detail santri.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                    <a href="{{ route('admin.santri.detail', $santri->id) }}"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-black text-emerald-900 shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-50 focus:outline-none focus:ring-4 focus:ring-white/20 sm:flex-none">
                        <i class="fa-solid fa-eye"></i> Lihat Detail
                    </a>
                    <a href="{{ route('admin.santri.index') }}"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-xs font-bold text-white ring-1 ring-white/20 transition hover:bg-white/20 focus:outline-none focus:ring-4 focus:ring-white/20 sm:flex-none">
                        <i class="fa-solid fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </section>

        <form action="{{ route('admin.santri.update', $santri->id) }}" method="POST" class="space-y-5"
            id="form-edit-santri">
            @csrf
            @method('PUT')

            {{-- 1. DATA PRIBADI SANTRI --}}
            <section class="{{ $cardCls }}">
                <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-user"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">1. Data Pribadi Santri</h2>
                        <p class="text-[10px] text-slate-400">Identitas pokok santri</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="nama_lengkap" class="{{ $labelCls }}">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input id="nama_lengkap" type="text" name="nama_lengkap" required maxlength="255"
                            value="{{ old('nama_lengkap', $santri->nama_lengkap) }}" class="{{ $inputCls }}">
                        @error('nama_lengkap') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="nomor_induk" class="{{ $labelCls }}">Nomor Induk (NIS)</label>
                        <input id="nomor_induk" type="text" name="nomor_induk" maxlength="50"
                            value="{{ old('nomor_induk', $santri->nomor_induk) }}" class="{{ $inputCls }} font-mono">
                        @error('nomor_induk') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="jenis_kelamin" class="{{ $labelCls }}">Jenis Kelamin</label>
                        <select id="jenis_kelamin" name="jenis_kelamin" class="{{ $inputCls }}">
                            <option value="">— Belum diisi —</option>
                            @foreach (\App\Models\Santri::JENIS_KELAMIN as $kode => $label)
                                <option value="{{ $kode }}"
                                    @selected(old('jenis_kelamin', $santri->jenis_kelamin) === $kode)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('jenis_kelamin') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="tempat_tanggal_lahir" class="{{ $labelCls }}">Tempat, Tanggal Lahir</label>
                        <input id="tempat_tanggal_lahir" type="text" name="tempat_tanggal_lahir" maxlength="255"
                            value="{{ $nilaiProfil('tempat_tanggal_lahir') }}" class="{{ $inputCls }}"
                            placeholder="Contoh: Jombang, 12 Mei 2010">
                        @error('tempat_tanggal_lahir') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="no_hp" class="{{ $labelCls }}">No. HP Santri</label>
                        <input id="no_hp" type="text" name="no_hp" maxlength="30"
                            value="{{ $nilaiProfil('no_hp') }}" class="{{ $inputCls }}" placeholder="08xxxxxxxxxx">
                        @error('no_hp') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="email_santri" class="{{ $labelCls }}">Email Santri <span class="font-medium normal-case text-slate-400">(Login Alumni)</span></label>
                        <input id="email_santri" type="email" name="email_santri" maxlength="255"
                            value="{{ old('email_santri', $santri->email_santri) }}" class="{{ $inputCls }}"
                            placeholder="email.santri@gmail.com">
                        <p class="mt-1 text-[10px] text-slate-400">Dipakai sebagai username akun alumni saat santri diluluskan. Kosongkan jika belum ada.</p>
                        @error('email_santri') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="alamat" class="{{ $labelCls }}">Alamat</label>
                        <textarea id="alamat" name="alamat" rows="3" maxlength="2000"
                            class="{{ $inputCls }}">{{ old('alamat', $profil['alamat'] ?? $santri->alamat) }}</textarea>
                        @error('alamat') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- 2. DATA WALI SANTRI --}}
            <section class="{{ $cardCls }}">
                <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-users"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">2. Data Wali Santri</h2>
                        <p class="text-[10px] text-slate-400">Orang tua / wali yang terdaftar</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="nama_wali" class="{{ $labelCls }}">Nama Wali</label>
                        <input id="nama_wali" type="text" name="nama_wali" maxlength="255"
                            value="{{ old('nama_wali', $profil['nama_wali'] ?? $santri->nama_wali) }}" class="{{ $inputCls }}">
                        @error('nama_wali') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="hubungan_wali" class="{{ $labelCls }}">Hubungan dengan Santri</label>
                        <select id="hubungan_wali" name="hubungan_wali" class="{{ $inputCls }}">
                            @foreach ($hubunganOpsi as $kode => $label)
                                <option value="{{ $kode }}" @selected($hubunganTerpilih === $kode)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('hubungan_wali') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="no_hp_wali" class="{{ $labelCls }}">No. HP Wali <span class="font-medium normal-case text-slate-400">(WhatsApp)</span></label>
                        <input id="no_hp_wali" type="text" name="no_hp_wali" maxlength="30"
                            value="{{ $nilaiProfil('no_hp_wali') }}" class="{{ $inputCls }}" placeholder="08xxxxxxxxxx">
                        @error('no_hp_wali') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="pekerjaan_wali" class="{{ $labelCls }}">Pekerjaan Wali</label>
                        <input id="pekerjaan_wali" type="text" name="pekerjaan_wali" maxlength="150"
                            value="{{ $nilaiProfil('pekerjaan_wali') }}" class="{{ $inputCls }}"
                            placeholder="Contoh: Petani, Guru, Wiraswasta">
                        @error('pekerjaan_wali') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                <p class="mt-3 flex items-start gap-2 rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3.5 py-2.5 text-[10px] font-semibold text-slate-500 dark:border-emerald-500/15 dark:bg-emerald-500/5 dark:text-slate-400">
                    <i class="fa-solid fa-circle-info mt-0.5 text-emerald-600 dark:text-emerald-400"></i>
                    <span>Alamat wali ditampilkan sama dengan alamat santri pada kartu Data Pribadi.</span>
                </p>
            </section>

            {{-- 3. DATA AKADEMIK --}}
            <section class="{{ $cardCls }}">
                <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
                    <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-graduation-cap"></i></span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">3. Data Akademik</h2>
                        <p class="text-[10px] text-slate-400">Jenjang dan kelas santri</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="{{ $batasiJenjang ? 'sm:col-span-2' : '' }}">
                        <label for="jenjang_pendidikan" class="{{ $labelCls }}">Jenjang Pendidikan <span class="text-rose-500">*</span></label>

                        @if ($batasiJenjang)
                            <input type="hidden" id="jenjang_pendidikan" name="jenjang_pendidikan" value="{{ $jenjangTerpilih }}">
                            <div class="flex min-h-[42px] w-full items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 text-xs font-bold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <i class="fa-solid fa-lock text-[10px]"></i>
                                <span>{{ $infoJenjang['kode'] ?? $santri->jenjang_pendidikan }} — {{ $infoJenjang['nama'] ?? \App\Support\Jenjang::label($santri->jenjang_pendidikan) }}</span>
                            </div>
                            <p class="mt-1 text-[10px] text-slate-400">Jenjang otomatis mengikuti akun Admin Jenjang Anda.</p>
                        @else
                            <select id="jenjang_pendidikan" name="jenjang_pendidikan" required class="{{ $inputCls }}">
                                @foreach ($opsiJenjang as $j)
                                    <option value="{{ $j['slug'] }}" @selected($jenjangTerpilih === $j['slug'])>
                                        {{ $j['kode'] }} — {{ $j['nama'] }}
                                    </option>
                                @endforeach
                                @if ($santri->jenjang_pendidikan && ! $opsiJenjangTersedia)
                                    <option value="{{ $santri->jenjang_pendidikan }}" selected>
                                        {{ $santri->jenjang_pendidikan }} (data lama)
                                    </option>
                                @endif
                            </select>
                        @endif
                        @error('jenjang_pendidikan') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>

                    @if ($jumlahKelas > 0)
                        <div>
                            <label for="kelas_id" class="{{ $labelCls }}">Kelas <span class="font-medium normal-case text-slate-400">(dari Master Kelas)</span></label>
                            <select id="kelas_id" name="kelas_id" class="{{ $inputCls }}">
                                <option value="">— Pilih dari daftar kelas —</option>
                                @foreach ($daftarKelas as $k)
                                    <option value="{{ $k['id'] }}"
                                        data-jenjang="{{ $k['jenjang'] }}"
                                        data-nama="{{ $k['nama'] }}"
                                        @selected($kelasIdTerpilih === (string) $k['id'])>
                                        {{ $k['nama'] }}@if ($k['tahun_ajaran']) — {{ $k['tahun_ajaran'] }}@endif @if (! $k['aktif']) (Nonaktif)@endif
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-[10px] text-slate-400">Daftar kelas menyesuaikan jenjang yang dipilih.</p>
                            @error('kelas_id') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <div class="flex items-start gap-2 rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-[10px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-800/40 dark:text-slate-400">
                            <i class="fa-solid fa-circle-info mt-0.5 text-emerald-600 dark:text-emerald-400"></i>
                            <span>Belum ada data master kelas. Isi nama kelas secara manual di samping.</span>
                        </div>
                    @endif

                    <div class="{{ $jumlahKelas > 0 ? 'sm:col-span-2' : '' }}">
                        <label for="kelas" class="{{ $labelCls }}">Nama Kelas</label>
                        <input id="kelas" type="text" name="kelas" maxlength="50"
                            value="{{ $kelasManual }}" class="{{ $inputCls }}" placeholder="Contoh: 10A">
                        <p class="mt-1 text-[10px] text-slate-400">
                            @if ($jumlahKelas > 0)
                                Terisi otomatis saat memilih kelas dari master. Bisa juga diisi manual bila kelas belum terdaftar.
                            @else
                                Contoh: 1A, 2B, 10A.
                            @endif
                        </p>
                        @error('kelas') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if ($pendaftaranOnline)
                    <p class="mt-3 flex items-center gap-2 border-t border-slate-100 pt-3 text-[10px] font-semibold text-slate-400 dark:border-slate-800">
                        <i class="fa-solid fa-file-lines text-emerald-600 dark:text-emerald-400"></i>
                        Arsip pendaftaran online <span class="font-mono text-emerald-700 dark:text-emerald-400">{{ $pendaftaranOnline->no_pendaftaran }}</span> tetap tersimpan utuh.
                    </p>
                @endif
            </section>

            {{-- FOOTER AKSI --}}
            <div class="flex flex-col-reverse gap-2 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
                <p class="flex items-center gap-2 text-[10px] font-semibold text-slate-400">
                    <i class="fa-solid fa-shield-halved text-emerald-600 dark:text-emerald-400"></i>
                    Perubahan langsung tampil di halaman detail santri setelah disimpan.
                </p>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <a href="{{ route('admin.santri.detail', $santri->id) }}"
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
    </div>

    <script>
        (function () {
            const form = document.getElementById('form-edit-santri');
            if (!form) return;

            const jenjangSelect = document.getElementById('jenjang_pendidikan');
            const kelasSelect = document.getElementById('kelas_id');
            const kelasInput = document.getElementById('kelas');
            const jenjangTerpilih = @json($jenjangTerpilih);

            function jenjangAktif() {
                if (jenjangSelect) {
                    return jenjangSelect.value || '';
                }
                return jenjangTerpilih || '';
            }

            function filterKelas() {
                if (!kelasSelect) return;

                const aktif = jenjangAktif();
                let masihValid = false;

                Array.from(kelasSelect.options).forEach(function (opt) {
                    if (!opt.value) return;
                    const cocok = opt.dataset.jenjang === aktif;
                    opt.hidden = !cocok;
                    opt.disabled = !cocok;
                    if (cocok && opt.selected) masihValid = true;
                });

                if (kelasSelect.value && !masihValid) {
                    kelasSelect.value = '';
                }
            }

            function syncKelasManual() {
                if (!kelasSelect || !kelasInput) return;
                const opt = kelasSelect.options[kelasSelect.selectedIndex];
                if (opt && opt.value) {
                    kelasInput.value = opt.dataset.nama || '';
                }
            }

            if (jenjangSelect && jenjangSelect.tagName === 'SELECT') {
                jenjangSelect.addEventListener('change', function () {
                    filterKelas();
                    if (kelasSelect && kelasSelect.value === '' && kelasInput) {
                        kelasInput.value = '';
                    }
                    syncKelasManual();
                });
            }

            if (kelasSelect) {
                kelasSelect.addEventListener('change', syncKelasManual);
                filterKelas();
            }
        })();
    </script>
@endsection
