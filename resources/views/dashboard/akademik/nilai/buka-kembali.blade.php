@extends('layouts.admin')

@section('title', 'Buka Kembali Nilai - Akademik')

@use('App\Support\Akademik')

@section('content')
    @php
        $konteks = [
            'jenjang' => $nilai->jenjang,
            'kelas' => $nilai->kelas,
            'mata_pelajaran_id' => $nilai->mata_pelajaran_id,
            'tahun_ajaran' => $nilai->tahun_ajaran,
            'semester' => $nilai->semester,
            'kategori' => $nilai->kategori,
        ];
        $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-slate-700 shadow-sm transition focus:border-amber-500 focus:outline-none focus:ring-4 focus:ring-amber-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
    @endphp

    <div class="w-full space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.akademik.nilai.index', $konteks) }}"
                class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-500 shadow-sm transition hover:border-emerald-300 hover:text-emerald-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                <i class="fa-solid fa-arrow-left text-[10px]"></i> Kembali ke daftar nilai
            </a>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-[10px] font-black text-amber-700 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30">
                <i class="fa-solid fa-triangle-exclamation"></i> Tindakan Sensitif
            </span>
        </div>

        {{-- HERO --}}
        <div class="relative w-full overflow-hidden rounded-3xl bg-gradient-to-br from-amber-500 via-amber-600 to-slate-900 px-6 py-6 text-white shadow-lg sm:px-8 sm:py-7">
            <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-amber-200/20 blur-3xl"></div>
            <div class="relative flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20">
                    <i class="fa-solid fa-lock-open"></i>
                </div>
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-amber-50 ring-1 ring-white/20">
                        <i class="fa-solid fa-graduation-cap"></i> Akademik
                    </span>
                    <h2 class="mt-2 text-xl font-black tracking-tight sm:text-2xl">Buka Kembali Nilai Terbit</h2>
                    <p class="mt-1 max-w-2xl text-[11px] leading-relaxed text-amber-50/90">
                        Nilai akan kembali menjadi draft dan tidak tampil di portal wali sampai diterbitkan ulang. Alasan wajib dicatat di log aktivitas.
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
            {{-- KOLOM KIRI --}}
            <div class="space-y-5 lg:col-span-7 xl:col-span-8">
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:px-6">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-50 text-xs text-amber-700 ring-1 ring-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20">
                            <i class="fa-solid fa-user-graduate"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-black text-slate-900 dark:text-white">Identitas Nilai</h3>
                            <p class="text-[10px] text-slate-400">Pastikan nilai yang dipilih sudah benar sebelum dibuka kembali.</p>
                        </div>
                    </div>
                    <div class="p-5 sm:p-6">
                        <p class="text-sm font-black text-slate-900 dark:text-white">{{ $nilai->santri?->nama_lengkap ?? '—' }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                            NIS {{ $nilai->santri?->nomor_induk }} · Kelas {{ $nilai->kelas }} · {{ $nilai->jenjang }}
                        </p>
                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div class="rounded-2xl bg-slate-50 px-3.5 py-2.5 dark:bg-slate-800/60">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Mata Pelajaran</p>
                                <p class="mt-0.5 text-xs font-bold text-slate-700 dark:text-slate-200">{{ $nilai->mataPelajaran?->nama ?? '—' }}</p>
                            </div>
                            <div class="rounded-2xl bg-slate-50 px-3.5 py-2.5 dark:bg-slate-800/60">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Kategori</p>
                                <p class="mt-0.5 text-xs font-bold text-slate-700 dark:text-slate-200">{{ Akademik::labelKategori($nilai->kategori) }}</p>
                            </div>
                            <div class="rounded-2xl bg-emerald-50 px-3.5 py-2.5 dark:bg-emerald-500/10">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Nilai</p>
                                <p class="mt-0.5 text-sm font-black text-emerald-700 dark:text-emerald-400">{{ Akademik::formatNilai($nilai->nilai) }}</p>
                            </div>
                            <div class="rounded-2xl bg-slate-50 px-3.5 py-2.5 dark:bg-slate-800/60">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Periode</p>
                                <p class="mt-0.5 text-xs font-bold text-slate-700 dark:text-slate-200">{{ $nilai->tahun_ajaran }} · {{ Akademik::labelSemester($nilai->semester) }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.akademik.nilai.buka-kembali', $nilai) }}"
                    class="space-y-4 rounded-3xl border border-amber-200 bg-white p-5 shadow-sm dark:border-amber-500/30 dark:bg-slate-900 sm:p-6">
                    @csrf
                    <div class="flex items-center gap-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-50 text-xs text-amber-700 ring-1 ring-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-black text-slate-900 dark:text-white">Alasan Pembukaan</h3>
                            <p class="text-[10px] text-slate-400">Wajib minimal 5 karakter dan akan tersimpan di log aktivitas.</p>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label for="alasan-buka-kembali" class="block text-[11px] font-bold text-slate-600 dark:text-slate-300">Alasan Pembukaan <span class="text-rose-600">*</span></label>
                        <textarea id="alasan-buka-kembali" name="alasan" rows="4" minlength="5" maxlength="255" required
                            placeholder="Contoh: Koreksi nilai UTS setelah verifikasi panitia"
                            class="{{ $inputCls }} leading-relaxed">{{ old('alasan') }}</textarea>
                    </div>
                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                        <p class="flex items-start gap-1.5 text-[10px] leading-relaxed text-slate-400">
                            <i class="fa-solid fa-triangle-exclamation mt-0.5 text-amber-600"></i>
                            Tindakan ini mengubah data sensitif dan dapat dilihat Superadmin di Log Aktivitas.
                        </p>
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-500 px-6 py-2.5 text-xs font-black text-slate-900 shadow-sm transition hover:bg-amber-600">
                            <i class="fa-solid fa-lock-open"></i> Buka Kembali Nilai
                        </button>
                    </div>
                </form>
            </div>

            {{-- KOLOM KANAN --}}
            <div class="space-y-5 lg:col-span-5 xl:col-span-4">
                <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h3 class="flex items-center gap-2 text-xs font-black text-slate-900 dark:text-white">
                        <i class="fa-solid fa-circle-info text-emerald-600"></i> Yang Terjadi Setelah Ini
                    </h3>
                    <ul class="mt-4 space-y-3">
                        <li class="flex items-start gap-2.5 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">
                            <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-amber-100 text-[9px] font-black text-amber-700">1</span>
                            Nilai berubah status menjadi <b>draft</b> dan hilang dari rekap nilai terbit serta portal wali.
                        </li>
                        <li class="flex items-start gap-2.5 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">
                            <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-amber-100 text-[9px] font-black text-amber-700">2</span>
                            Guru/admin dapat memperbaiki nilai melalui halaman input nilai.
                        </li>
                        <li class="flex items-start gap-2.5 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">
                            <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-amber-100 text-[9px] font-black text-amber-700">3</span>
                            Terbitkan ulang nilai agar kembali tampil di portal wali.
                        </li>
                    </ul>
                </div>

                <div class="rounded-3xl border border-emerald-200 bg-emerald-50/60 p-5 text-[11px] leading-relaxed text-emerald-900/80 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-100/80">
                    <p class="flex items-center gap-2 text-xs font-black text-emerald-900 dark:text-emerald-200">
                        <i class="fa-solid fa-shield-halved text-emerald-600 dark:text-emerald-400"></i> Catatan Audit
                    </p>
                    <p class="mt-2">
                        Setiap pembukaan kembali nilai tercatat beserta nama pengguna, waktu, dan alasan yang Anda tulis.
                        Gunakan hanya untuk koreksi yang sudah diverifikasi.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
