@extends('layouts.admin')

@section('title', 'Catatan Wali Kelas - Rapor')

@use('App\Support\Akademik')

@section('content')
    @php
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs leading-relaxed text-slate-700 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
    @endphp

    <div class="w-full space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.akademik.rapor.index', [
                'jenjang' => $rapor->jenjang,
                'kelas' => $rapor->kelas,
                'tahun_ajaran' => $rapor->tahun_ajaran,
                'semester' => $rapor->semester,
            ]) }}"
                class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-500 shadow-sm transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                <i class="fa-solid fa-arrow-left text-[10px]"></i> Kembali ke daftar rapor
            </a>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-[10px] font-black text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/30">
                <i class="fa-solid fa-comment-dots"></i> Catatan Wali Kelas
            </span>
        </div>

        {{-- HERO --}}
        <div class="relative w-full overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 px-6 py-6 text-white shadow-lg sm:px-8 sm:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-teal-300/10 blur-3xl"></div>
            <div class="relative flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-lg ring-1 ring-white/20">
                    <i class="fa-solid fa-comment-dots"></i>
                </div>
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-200 ring-1 ring-emerald-300/25">
                        <i class="fa-solid fa-graduation-cap"></i> Akademik
                    </span>
                    <h2 class="mt-2 text-xl font-black tracking-tight sm:text-2xl">Catatan Wali Kelas</h2>
                    <p class="mt-1 max-w-2xl text-[11px] leading-relaxed text-emerald-100/80">
                        Catatan ini ditampilkan di portal wali setelah rapor diterbitkan.
                    </p>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="w-full space-y-1.5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800 shadow-sm dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="flex items-center gap-2 text-[11px] font-black uppercase tracking-wider text-rose-700 dark:text-rose-300">
                    <i class="fa-solid fa-circle-exclamation"></i> Periksa kembali isian berikut
                </p>
                @foreach ($errors->all() as $error)
                    <p class="flex items-start gap-2 leading-relaxed"><i class="fa-solid fa-angle-right mt-0.5 text-[9px]"></i> {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="grid w-full grid-cols-1 items-start gap-5 lg:grid-cols-12">
            {{-- KOLOM KIRI: FORM CATATAN --}}
            <div class="lg:col-span-8">
                <form method="POST" action="{{ route('admin.akademik.rapor.update', $rapor) }}"
                    class="space-y-4 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                    @csrf
                    @method('PUT')

                    <div class="flex items-center gap-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-xs text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-black text-slate-900 dark:text-white">Tulis Catatan</h3>
                            <p class="text-[10px] text-slate-400">Ringkasan perkembangan akademik, kehadiran, dan saran untuk orang tua.</p>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="catatan-wali-kelas" class="block text-[11px] font-bold text-slate-600 dark:text-slate-300">Catatan Wali Kelas</label>
                            <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Maks. 2000 karakter</span>
                        </div>
                        <textarea id="catatan-wali-kelas" name="catatan_wali_kelas" rows="8" maxlength="2000"
                            placeholder="Tulis ringkasan perkembangan akademik, kehadiran, dan saran untuk orang tua..."
                            class="{{ $inputCls }}">{{ old('catatan_wali_kelas', $rapor->catatan_wali_kelas) }}</textarea>
                        <p class="text-[10px] text-slate-400">Maksimal 2000 karakter. Kosongkan bila tidak ada catatan.</p>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                        <p class="flex items-center gap-2 text-[10px] font-bold text-slate-400">
                            <i class="fa-solid fa-shield-halved text-emerald-500"></i>
                            Catatan tampil di portal wali setelah rapor diterbitkan.
                        </p>
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-6 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-800">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Catatan
                        </button>
                    </div>
                </form>
            </div>

            {{-- KOLOM KANAN: RINGKASAN RAPOR --}}
            <div class="space-y-5 lg:col-span-4">
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-xs text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20">
                            <i class="fa-solid fa-square-poll-vertical"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-black text-slate-900 dark:text-white">Ringkasan Rapor</h3>
                            <p class="text-[10px] text-slate-400">Data santri pada periode ini.</p>
                        </div>
                    </div>
                    <dl class="space-y-3 p-5 text-[11px]">
                        <div class="rounded-xl bg-slate-50 px-3.5 py-2.5 dark:bg-slate-800/60">
                            <dt class="font-bold text-slate-500 dark:text-slate-400">Santri</dt>
                            <dd class="mt-0.5 text-xs font-black text-slate-800 dark:text-slate-100">{{ $rapor->santri?->nama_lengkap ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5 dark:bg-slate-800/60">
                            <dt class="font-bold text-slate-500 dark:text-slate-400">Kelas</dt>
                            <dd class="font-black text-slate-800 dark:text-slate-100">{{ $rapor->kelas }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-emerald-50 px-3.5 py-2.5 dark:bg-emerald-500/10">
                            <dt class="font-bold text-emerald-700 dark:text-emerald-300">Rata-rata</dt>
                            <dd class="font-black text-emerald-700 dark:text-emerald-400">{{ Akademik::formatNilai($rapor->rata_rata) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5 dark:bg-slate-800/60">
                            <dt class="font-bold text-slate-500 dark:text-slate-400">Peringkat</dt>
                            <dd class="font-black text-slate-800 dark:text-slate-100">{{ $rapor->peringkat ?? '—' }} / {{ $rapor->jumlah_santri }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-3xl border border-emerald-200 bg-emerald-50/60 p-5 text-[11px] leading-relaxed text-emerald-900/80 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-100/80">
                    <p class="flex items-center gap-2 text-xs font-black text-emerald-900 dark:text-emerald-200">
                        <i class="fa-solid fa-lightbulb text-emerald-600 dark:text-emerald-400"></i> Saran Penulisan
                    </p>
                    <p class="mt-2">
                        Gunakan bahasa yang membangun, sebutkan kekuatan ananda, lalu berikan satu atau dua saran praktis
                        yang bisa dilakukan orang tua di rumah.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
