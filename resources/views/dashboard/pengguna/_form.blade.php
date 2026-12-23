@php
    $in = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
    $inError = 'w-full rounded-xl border border-rose-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/20 dark:border-rose-500/50 dark:bg-slate-800 dark:text-slate-200';
    $lb = 'mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400';
    $hint = 'mt-1.5 text-[10px] text-slate-400';
    $err = 'mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400';
    $v = fn ($f) => old($f, $pengguna->$f ?? '');
    $edit = ! empty($pengguna);

    // Pengelola selain Super Admin hanya boleh membuat/mengubah akun wali santri.
    $hanyaWali = count($roles) === 1 && array_key_exists('wali_santri', $roles);
    $roleAwal = $v('role') ?: ($hanyaWali ? 'wali_santri' : '');

    $santriAwal = array_map('strval', (array) old('santri_ids', $santriTertaut ?? []));
    $sudahTertaut = ! empty($santriTertaut);
    $wajibSantri = ($wajibSantri ?? false) && ! $sudahTertaut;
    $guruAwal = (string) old('guru_id', $guruTertaut ?? '');
@endphp

@if ($errors->any())
    <div
        class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
        <i class="fa-solid fa-triangle-exclamation mt-0.5 shrink-0"></i>
        <span>Periksa kembali isian yang bertanda merah.</span>
    </div>
@endif

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2" x-data="{ role: '{{ $roleAwal }}' }">

    <div class="sm:col-span-2">
        <label for="name" class="{{ $lb }}">Nama lengkap *</label>
        <input id="name" type="text" name="name" value="{{ $v('name') }}" required
            class="{{ $errors->has('name') ? $inError : $in }}" placeholder="Nama sesuai identitas">
        @error('name')
            <p class="{{ $err }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email" class="{{ $lb }}">Email *</label>
        <input id="email" type="email" name="email" value="{{ $v('email') }}" required
            class="{{ $errors->has('email') ? $inError : $in }}" placeholder="nama@pesantren.id">
        @error('email')
            <p class="{{ $err }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="phone" class="{{ $lb }}">Nomor HP</label>
        <input id="phone" type="text" name="phone" value="{{ $v('phone') }}"
            class="{{ $errors->has('phone') ? $inError : $in }}" placeholder="08xxxxxxxxxx">
        @error('phone')
            <p class="{{ $err }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="role" class="{{ $lb }}">Peran *</label>

        @if ($hanyaWali)
            {{-- Pengelola terbatas: peran dikunci ke Wali Santri. --}}
            <input type="hidden" name="role" value="wali_santri">
            <div
                class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
                <i class="fa-solid fa-lock text-[10px] text-slate-400"></i>
                Wali Santri
            </div>
            <p class="{{ $hint }}">Anda hanya dapat mengelola akun wali santri.</p>
        @else
            <select id="role" name="role" required x-model="role"
                class="{{ $errors->has('role') ? $inError : $in }}">
                <option value="">- Pilih peran -</option>
                @foreach ($roles as $key => $label)
                    <option value="{{ $key }}" @selected($roleAwal === $key)>{{ $label }}</option>
                @endforeach
            </select>
        @endif

        @error('role')
            <p class="{{ $err }}">{{ $message }}</p>
        @enderror
    </div>

    <div x-show="role === 'admin' || role === 'guru'" x-cloak>
        <label for="jenjang" class="{{ $lb }}" x-text="role === 'guru' ? 'Jenjang Mengajar *' : 'Jenjang yang ditangani *'">Jenjang yang ditangani *</label>
        <select id="jenjang" name="jenjang" class="{{ $errors->has('jenjang') ? $inError : $in }}">
            <option value="">- Pilih jenjang -</option>
            @foreach (($jenjangList ?? []) as $slug => $nama)
                <option value="{{ $slug }}" @selected($v('jenjang') === $slug)>{{ $nama }}</option>
            @endforeach
        </select>
        <p class="{{ $hint }}" x-text="role === 'guru' ? 'Menentukan data santri, nilai, dan transkrip yang dikelola guru.' : 'Menentukan data yang tampil di dashboard Admin Jenjang.'"></p>
        @error('jenjang')
            <p class="{{ $err }}">{{ $message }}</p>
        @enderror
    </div>

    <div x-show="role === 'guru'" x-cloak>
        <label for="guru_id" class="{{ $lb }}">Data Guru Tertaut *</label>
        @if (! empty($guruList))
            <select id="guru_id" name="guru_id" :required="role === 'guru'"
                class="{{ $errors->has('guru_id') ? $inError : $in }}">
                <option value="">- Pilih data guru -</option>
                @foreach ($guruList as $id => $label)
                    <option value="{{ $id }}" @selected($guruAwal === (string) $id)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="{{ $hint }}">Menghubungkan akun dengan jadwal mengajar, absensi, dan penilaian guru.</p>
        @else
            <div
                class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-bold text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                Belum ada data guru yang tersedia. Tambahkan melalui menu
                <a href="{{ route('admin.akademik.guru.index') }}" class="underline">Kelola Guru</a>.
            </div>
        @endif
        @error('guru_id')
            <p class="{{ $err }}">{{ $message }}</p>
        @enderror
    </div>

    {{-- Tautan anak untuk akun wali santri --}}
    <div class="sm:col-span-2" x-show="role === 'wali_santri'" x-cloak>
        <label for="santri_ids" class="{{ $lb }}">
            Santri / Anak Tertaut
            @if ($wajibSantri)
                *
            @endif
        </label>

        @if ($sudahTertaut && empty($santriList))
            <div
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[11px] font-bold text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-link mr-1"></i>
                Akun ini sudah tertaut ke santri. Tidak ada santri lain yang bisa ditautkan saat ini.
            </div>
        @elseif (empty($santriList))
            <div
                class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-bold text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                Belum ada santri yang tersedia untuk ditautkan. Tambahkan data santri terlebih dahulu.
            </div>
        @else
            <div
                class="max-h-56 divide-y divide-slate-100 overflow-y-auto rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-700">
                @foreach ($santriList as $id => $label)
                    <label
                        class="flex cursor-pointer items-start gap-2.5 px-4 py-2.5 text-[11px] font-semibold text-slate-600 transition hover:bg-emerald-50/50 dark:text-slate-300 dark:hover:bg-slate-800/60">
                        <input type="checkbox" name="santri_ids[]" value="{{ $id }}"
                            class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                            @checked(in_array((string) $id, $santriAwal, true))>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            <p class="{{ $hint }}">
                Satu akun wali boleh terhubung ke beberapa anak (mis. kakak &amp; adik di jenjang berbeda).
                Satu santri juga boleh memiliki akun ayah dan ibu yang terpisah.
            </p>
        @endif

        @error('santri_ids')
            <p class="{{ $err }}">{{ $message }}</p>
        @enderror
        @error('santri_ids.*')
            <p class="{{ $err }}">{{ $message }}</p>
        @enderror
    </div>

    {{-- Keamanan akun: kata sandi & konfirmasi --}}
    <div
        class="sm:col-span-2 rounded-2xl border border-slate-100 bg-slate-50/80 p-4 dark:border-slate-800 dark:bg-slate-800/50">
        <div class="mb-3.5 flex items-start gap-2.5">
            <span
                class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                <i class="fa-solid fa-shield-halved text-[11px]"></i>
            </span>
            <div class="min-w-0">
                <p class="text-[10px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Keamanan Akun
                </p>
                <p class="mt-0.5 text-[10px] leading-relaxed text-slate-400 dark:text-slate-500">
                    {{ $edit
                        ? 'Kosongkan kedua kolom bila kata sandi tidak ingin diubah.'
                        : 'Tentukan kata sandi untuk akun baru. Minimal 8 karakter.' }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="{{ $lb }}">
                    Kata sandi {{ $edit ? '(opsional)' : '*' }}
                </label>
                <div class="relative">
                    <input id="password" type="password" name="password"
                        class="{{ $errors->has('password') ? $inError : $in }}" style="padding-right: 2.75rem"
                        autocomplete="new-password" data-sandi-utama @required(! $edit)>
                    <button type="button" data-lihat-sandi="password"
                        class="absolute right-1.5 top-1/2 grid h-8 w-8 -translate-y-1/2 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 dark:hover:bg-slate-700 dark:hover:text-emerald-400"
                        aria-label="Tampilkan atau sembunyikan kata sandi" aria-pressed="false">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
                @error('password')
                    <p class="{{ $err }}">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="{{ $lb }}">Konfirmasi kata sandi</label>
                <div class="relative">
                    <input id="password_confirmation" type="password" name="password_confirmation"
                        class="{{ $in }}" style="padding-right: 2.75rem" autocomplete="new-password"
                        data-sandi-ulang @required(! $edit)>
                    <button type="button" data-lihat-sandi="password_confirmation"
                        class="absolute right-1.5 top-1/2 grid h-8 w-8 -translate-y-1/2 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 dark:hover:bg-slate-700 dark:hover:text-emerald-400"
                        aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi" aria-pressed="false">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
                @error('password_confirmation')
                    <p class="{{ $err }}">{{ $message }}</p>
                @enderror
            </div>

            <p id="statusKecocokanSandi"
                class="flex items-center gap-1.5 text-[11px] font-bold text-slate-400 dark:text-slate-500 sm:col-span-2"
                aria-live="polite">
                <i class="fa-solid fa-circle-info"></i>
                <span>Minimal 8 karakter, lalu ulangi kata sandi yang sama.</span>
            </p>
        </div>
    </div>

    <div
        class="sm:col-span-2 rounded-2xl border border-slate-100 bg-slate-50/80 px-4 py-3.5 dark:border-slate-800 dark:bg-slate-800/50">
        <p class="mb-1.5 flex items-center gap-2 text-[10px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
            <i class="fa-solid fa-circle-info text-emerald-600 dark:text-emerald-400"></i> Catatan peran
        </p>

        @if ($hanyaWali)
            <ul class="list-disc space-y-1 pl-4 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                <li><b>Wali Santri</b> — hanya masuk ke portal wali dan memantau data anaknya.</li>
                <li>Data santri hanya bisa diubah oleh Superadmin atau Admin Jenjang.</li>
                @if (\App\Support\Akses::normalisasi(auth()->user()->role) === 'admin')
                    <li>Anda hanya dapat mengelola wali santri pada jenjang <b>{{ auth()->user()->namaJenjang() }}</b>.</li>
                @endif
            </ul>
        @else
            <ul class="list-disc space-y-1 pl-4 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                <li><b>Superadmin</b> — akses penuh + kelola pengguna, master data, dan log aktivitas.</li>
                <li><b>Pengurus</b> — manajemen &amp; operasional; hanya membaca data santri.</li>
                <li><b>Pembina</b> — hafalan, presensi kegiatan, pelanggaran, dan izin.</li>
                <li><b>Admin Jenjang</b> — data operasional, dibatasi ke jenjang yang dipilih.</li>
                <li><b>Guru</b> — absensi mengajar, nilai, transkrip, pengumuman, dan data santri sesuai jenjang.</li>
                <li><b>Wali Santri</b> — hanya portal wali, tidak bisa masuk panel admin.</li>
                <li><b>Alumni</b> — hanya melihat data diri &amp; mengunduh dokumen.</li>
                <li><b>Guru &amp; Wali Kelas</b> memakai data guru yang ditautkan; wali kelas bukan peran login tersendiri.</li>
            </ul>
        @endif
    </div>
</div>

<script>
    (function () {
        // Tombol lihat / sembunyikan kata sandi.
        document.querySelectorAll('[data-lihat-sandi]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                const input = document.getElementById(tombol.dataset.lihatSandi);
                if (!input) return;

                const tampil = input.type === 'password';
                input.type = tampil ? 'text' : 'password';
                tombol.setAttribute('aria-pressed', tampil ? 'true' : 'false');

                const ikon = tombol.querySelector('i');
                if (ikon) {
                    ikon.classList.toggle('fa-eye', !tampil);
                    ikon.classList.toggle('fa-eye-slash', tampil);
                }
            });
        });

        // Verifikasi langsung: kata sandi dan konfirmasinya harus sama.
        const utama = document.querySelector('[data-sandi-utama]');
        const ulang = document.querySelector('[data-sandi-ulang]');
        const status = document.getElementById('statusKecocokanSandi');
        if (!utama || !ulang || !status) return;

        const dasar = 'sm:col-span-2 flex items-center gap-1.5 text-[11px] font-bold';

        const pesan = function (warna, ikon, teks) {
            status.className = dasar + ' ' + warna;
            status.innerHTML = '<i class="fa-solid ' + ikon + '"></i><span>' + teks + '</span>';
        };

        const perbarui = function () {
            ulang.setCustomValidity('');

            if (ulang.value === '') {
                pesan(
                    'text-slate-400 dark:text-slate-500',
                    'fa-circle-info',
                    'Minimal 8 karakter, lalu ulangi kata sandi yang sama.'
                );
                return;
            }

            const cocok = utama.value === ulang.value;
            pesan(
                cocok ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400',
                cocok ? 'fa-circle-check' : 'fa-circle-xmark',
                cocok ? 'Kata sandi cocok.' : 'Konfirmasi kata sandi belum cocok.'
            );
        };

        utama.addEventListener('input', perbarui);
        ulang.addEventListener('input', perbarui);

        const form = utama.closest('form');
        if (form) {
            form.addEventListener('submit', function (e) {
                if (utama.value === '' && ulang.value === '') return;
                if (utama.value === ulang.value) return;

                e.preventDefault();
                perbarui();
                ulang.setCustomValidity('Konfirmasi kata sandi belum cocok.');
                ulang.reportValidity();
                ulang.focus();
            });
        }
    })();
</script>
