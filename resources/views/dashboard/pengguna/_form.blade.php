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

    <div x-show="role === 'admin'" x-cloak>
        <label for="jenjang" class="{{ $lb }}">Jenjang yang ditangani *</label>
        <select id="jenjang" name="jenjang" class="{{ $errors->has('jenjang') ? $inError : $in }}">
            <option value="">- Pilih jenjang -</option>
            @foreach (($jenjangList ?? []) as $slug => $nama)
                <option value="{{ $slug }}" @selected($v('jenjang') === $slug)>{{ $nama }}</option>
            @endforeach
        </select>
        <p class="{{ $hint }}">Menentukan data yang tampil di dashboard Admin Jenjang.</p>
        @error('jenjang')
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

    <div>
        <label for="password" class="{{ $lb }}">
            Kata sandi {{ $edit ? '(kosongkan jika tidak diubah)' : '*' }}
        </label>
        <input id="password" type="password" name="password"
            class="{{ $errors->has('password') ? $inError : $in }}" autocomplete="new-password"
            @required(! $edit)>
        @error('password')
            <p class="{{ $err }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password_confirmation" class="{{ $lb }}">Konfirmasi kata sandi</label>
        <input id="password_confirmation" type="password" name="password_confirmation"
            class="{{ $in }}" autocomplete="new-password" @required(! $edit)>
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
                <li><b>Wali Santri</b> — hanya portal wali, tidak bisa masuk panel admin.</li>
                <li><b>Alumni</b> — hanya melihat data diri &amp; mengunduh dokumen.</li>
                <li>Guru &amp; Wali Kelas <b>tidak memiliki akun login</b>; keduanya data jabatan/tenaga pendidik.</li>
            </ul>
        @endif
    </div>
</div>
