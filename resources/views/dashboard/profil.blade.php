@extends('layouts.admin')

@section('title', 'Pengaturan Akun | Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $user = auth()->user();
        $dashboardUrl = route(\App\Support\Akses::dashboardRoute($user));

        $card = 'rounded-3xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6';
        $in =
            'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
        $lb = 'mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400';
        $error = 'mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400';
        $input = fn (string $field) => $in .
            ($errors->has($field) ? ' border-rose-400 focus:border-rose-400 focus:ring-rose-500/20' : '');
    @endphp

    <div class="space-y-6 pb-8">

        {{-- HEADER --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <span
                    class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-user-gear"></i>
                </span>
                <div class="min-w-0">
                    <h1 class="text-xl font-black tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                        Pengaturan Akun
                    </h1>
                    <p class="mt-1 max-w-2xl text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                        Kelola foto profil, nama, email, dan password akun Anda. Perubahan langsung berlaku pada sesi
                        berikutnya.
                    </p>
                </div>
            </div>

            <a href="{{ $dashboardUrl }}"
                class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 shadow-sm transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-emerald-500/50 dark:hover:text-emerald-300 sm:self-auto">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-xs font-bold text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mt-0.5 shrink-0 text-emerald-600 dark:text-emerald-400"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0 text-rose-600 dark:text-rose-400"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div
                class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs font-bold text-rose-800 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0 text-rose-600 dark:text-rose-400"></i>
                <span>Periksa kembali isian yang ditandai merah.</span>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            {{-- KARTU FOTO PROFIL --}}
            <div class="{{ $card }} flex h-fit flex-col items-center text-center">
                <div class="relative">
                    @include('partials.avatar', [
                        'user' => $user,
                        'class' => 'h-28 w-28 text-3xl shadow-lg',
                        'ring' => 'ring-4 ring-white dark:ring-slate-800',
                    ])
                    <label for="avatarInput" title="Ubah foto profil"
                        class="absolute -bottom-1 -right-1 grid h-9 w-9 cursor-pointer place-items-center rounded-full border-4 border-white bg-emerald-700 text-white shadow-md transition hover:bg-emerald-800 dark:border-slate-900">
                        <i class="fa-solid fa-camera text-[11px]"></i>
                    </label>
                </div>

                <h2 class="mt-4 truncate text-base font-black text-slate-900 dark:text-white">{{ $user->name }}</h2>
                <p class="mt-0.5 break-all text-xs text-slate-500 dark:text-slate-400">{{ $user->email }}</p>
                <span
                    class="mt-2 rounded-full bg-emerald-50 px-3 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                    {{ \App\Support\Akses::label($user->role) }}
                </span>

                <form method="POST" action="{{ route('admin.profil.avatar') }}" enctype="multipart/form-data"
                    class="mt-5 w-full space-y-2 border-t border-slate-100 pt-5 dark:border-slate-800">
                    @csrf
                    <input type="file" id="avatarInput" name="avatar" accept="image/jpeg,image/png,image/webp"
                        class="sr-only" onchange="this.form.submit()">
                    <label for="avatarInput"
                        class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-700 dark:bg-slate-800 dark:hover:bg-emerald-700">
                        <i class="fa-solid fa-image"></i> Pilih Foto Baru
                    </label>
                    <noscript>
                        <button type="submit"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white">
                            <i class="fa-solid fa-upload"></i> Unggah Foto
                        </button>
                    </noscript>
                    <p class="text-[10px] leading-relaxed text-slate-400">JPG, PNG, atau WEBP &middot; maks. 2 MB</p>
                    @error('avatar')
                        <p class="{{ $error }}">{{ $message }}</p>
                    @enderror
                </form>

                <p class="mt-4 text-[10px] text-slate-400">
                    <i class="fa-regular fa-clock mr-1"></i>
                    Terdaftar sejak
                    {{ $user->created_at?->locale('id')->translatedFormat('d M Y') ?? '-' }}
                </p>
            </div>

            {{-- KOLOM FORM --}}
            <div class="space-y-6 lg:col-span-2">

                {{-- INFORMASI AKUN --}}
                <form method="POST" action="{{ route('admin.profil.update') }}" class="{{ $card }} space-y-5">
                    @csrf
                    @method('PUT')

                    <div class="flex items-start gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                        <span
                            class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <i class="fa-solid fa-user-pen"></i>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Informasi Akun</h2>
                            <p class="mt-0.5 text-[10px] leading-relaxed text-slate-400">Nama dan email ini digunakan untuk
                                masuk ke panel admin.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="name" class="{{ $lb }}">Nama Lengkap <span
                                    class="text-rose-500">*</span></label>
                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}"
                                maxlength="255" required autocomplete="name" class="{{ $input('name') }}"
                                placeholder="Nama lengkap">
                            @error('name')
                                <p class="{{ $error }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="{{ $lb }}">Email Login <span
                                    class="text-rose-500">*</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}"
                                maxlength="255" required autocomplete="email" class="{{ $input('email') }}"
                                placeholder="nama@email.com">
                            @error('email')
                                <p class="{{ $error }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <span class="{{ $lb }}">Peran Akun</span>
                            <div
                                class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50/60 px-3.5 py-2.5 dark:border-slate-800 dark:bg-slate-800/40">
                                <span class="text-xs font-bold text-slate-700 dark:text-slate-200">
                                    <i class="fa-solid fa-shield-halved mr-1.5 text-emerald-600 dark:text-emerald-400"></i>
                                    {{ \App\Support\Akses::label($user->role) }}
                                </span>
                                <span class="text-[10px] text-slate-400">Peran hanya dapat diubah oleh Super Admin.</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/40">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>

                {{-- KEAMANAN AKUN --}}
                <div class="{{ $card }} space-y-5">
                    <div class="flex items-start gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
                        <span
                            class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">Keamanan Akun</h2>
                            <p class="mt-0.5 text-[10px] leading-relaxed text-slate-400">Gunakan password yang kuat dan
                                tidak dipakai di layanan lain.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.profil.password') }}" class="space-y-5">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="password" class="{{ $lb }}">Password Baru <span
                                        class="text-rose-500">*</span></label>
                                <div x-data="{ tampil: false }" class="relative">
                                    <input :type="tampil ? 'text' : 'password'" id="password" name="password"
                                        required minlength="6" autocomplete="new-password"
                                        class="{{ $input('password') }} pr-10" placeholder="Minimal 6 karakter">
                                    <button type="button" @click="tampil = !tampil"
                                        class="absolute right-2 top-1/2 grid h-7 w-7 -translate-y-1/2 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-700 dark:hover:text-slate-200"
                                        :aria-label="tampil ? 'Sembunyikan password' : 'Tampilkan password'">
                                        <i class="fa-solid text-[11px]" :class="tampil ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </div>
                                @error('password')
                                    <p class="{{ $error }}">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password_confirmation" class="{{ $lb }}">Konfirmasi Password <span
                                        class="text-rose-500">*</span></label>
                                <div x-data="{ tampil: false }" class="relative">
                                    <input :type="tampil ? 'text' : 'password'" id="password_confirmation"
                                        name="password_confirmation" required minlength="6" autocomplete="new-password"
                                        class="{{ $input('password_confirmation') }} pr-10"
                                        placeholder="Ulangi password baru">
                                    <button type="button" @click="tampil = !tampil"
                                        class="absolute right-2 top-1/2 grid h-7 w-7 -translate-y-1/2 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-700 dark:hover:text-slate-200"
                                        :aria-label="tampil ? 'Sembunyikan password' : 'Tampilkan password'">
                                        <i class="fa-solid text-[11px]" :class="tampil ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div
                            class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-[11px] leading-relaxed text-amber-800 dark:border-amber-900/40 dark:bg-amber-950/20 dark:text-amber-300">
                            <i class="fa-solid fa-circle-info mt-0.5 shrink-0"></i>
                            <span>Setelah password diubah, Anda mungkin perlu login ulang pada sesi berikutnya.</span>
                        </div>

                        <div class="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/40 dark:bg-slate-800 dark:hover:bg-emerald-700">
                                <i class="fa-solid fa-key"></i> Perbarui Password
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>
@endsection
