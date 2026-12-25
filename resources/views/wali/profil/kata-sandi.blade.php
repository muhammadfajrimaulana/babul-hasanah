@extends('layouts.wali')

@section('title', 'Ubah Kata Sandi - Portal Wali Santri')

@section('header')
    @include('wali.partials.header', [
        'judul' => 'Ubah Kata Sandi',
        'subjudul' => 'Amankan akun wali Anda',
        'kembali' => route('wali.profil.index'),
    ])
@endsection

@section('content')
    @php
        $inputCls = 'min-h-11 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-100';
    @endphp

    <div class="px-4 pt-4">
        <form method="POST" action="{{ route('wali.profil.kata-sandi.update') }}"
            class="space-y-4 rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm">
            @csrf
            @method('PUT')

            <div>
                <label for="password_lama" class="mb-1.5 block text-sm font-semibold text-slate-600">Kata Sandi Saat Ini</label>
                <input id="password_lama" type="password" name="password_lama" required autocomplete="current-password"
                    class="{{ $inputCls }} @error('password_lama') border-rose-300 @enderror"
                    placeholder="Masukkan kata sandi saat ini">
                @error('password_lama')
                    <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-600">Kata Sandi Baru</label>
                <input id="password" type="password" name="password" required autocomplete="new-password"
                    class="{{ $inputCls }} @error('password') border-rose-300 @enderror"
                    placeholder="Minimal 8 karakter">
                @error('password')
                    <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold text-slate-600">Ulangi Kata Sandi Baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required
                    autocomplete="new-password" class="{{ $inputCls }}" placeholder="Masukkan ulang kata sandi baru">
            </div>

            <p class="rounded-2xl bg-emerald-50/70 px-4 py-3 text-sm leading-relaxed text-emerald-800">
                <i class="fa-solid fa-circle-info mr-1"></i>
                Gunakan kata sandi yang kuat dan tidak sama dengan kata sandi sebelumnya.
            </p>

            <button type="submit"
                class="flex min-h-11 w-full items-center justify-center gap-2 rounded-2xl bg-[#0f5c43] px-4 py-3 text-sm font-semibold text-white shadow-sm transition active:scale-[0.98]">
                <i class="fa-solid fa-floppy-disk text-xs"></i> Simpan Kata Sandi
            </button>
        </form>
    </div>
@endsection
