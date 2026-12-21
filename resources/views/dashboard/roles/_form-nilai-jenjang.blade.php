{{--
    Kartu unggah nilai cepat untuk satu jenjang.

    Dipakai di Dashboard Jenjang, dashboard Super Admin, dan halaman
    /admin/jenjang/{slug} agar tampilannya selalu sama. Input nilai tidak
    lagi dilakukan manual di sini; semua melalui unggah berkas di menu
    Akademik -> Nilai Santri.
--}}
@php
    $cardCls = $cardCls ?? 'rounded-2xl border border-slate-100 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 space-y-4';
    $bolehNilai = $bolehNilai ?? auth()->user()->bisa('akademik.ubah');
    $tautanUnggah = route('admin.akademik.nilai.index', array_filter(['jenjang' => $jenjangPilihan ?? null])) . '#unggah-nilai';
    $tautanRapor = route('admin.akademik.nilai.index', array_filter(['jenjang' => $jenjangPilihan ?? null])) . '#unggah-rapor';
@endphp

<div class="{{ $cardCls }}">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 class="text-sm font-black text-slate-900 dark:text-white">
                <i class="fa-solid fa-cloud-arrow-up mr-1 text-emerald-600"></i> Unggah Nilai Santri
            </h2>
            <p class="text-[10px] text-slate-400 mt-0.5">
                Unggah nilai CSV dan rapor PDF, lalu terbitkan agar tampil serta bisa diunduh di portal wali.
            </p>
        </div>
        <div class="flex shrink-0 flex-col items-end gap-1">
            @if (auth()->user()->bisa('akademik.lihat'))
                <a href="{{ route('admin.akademik.nilai.index', array_filter(['jenjang' => $jenjangPilihan ?? null])) }}"
                    class="text-[10px] font-bold text-slate-400 hover:underline whitespace-nowrap">Nilai lengkap</a>
            @endif
        </div>
    </div>

    @if (! $jenjang && empty($modeAgregat))
        <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-[11px] text-sky-800">
            Pilih jenjang di menu atas untuk mengunggah nilai. Data di bawah menampilkan nilai terbaru
            @if (! empty($modeAgregat)) dari seluruh jenjang @endif.
        </div>
    @elseif (! $bolehNilai)
        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-[11px] text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
            <i class="fa-solid fa-eye mr-1"></i> Mode hanya baca. Unggah nilai hanya untuk Super Admin dan Admin Jenjang.
        </div>
    @elseif (! $akademikSiap)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] text-amber-800">
            Modul akademik belum siap. Jalankan migrasi akademik terlebih dahulu.
        </div>
    @else
        <div class="grid gap-2 sm:grid-cols-2">
            <a href="{{ $tautanUnggah }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-3 py-2.5 text-[11px] font-black text-white transition">
                <i class="fa-solid fa-file-csv"></i> Unggah Nilai (CSV)
            </a>
            <a href="{{ $tautanRapor }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 px-3 py-2.5 text-[11px] font-black text-rose-700 transition dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-file-pdf"></i> Unggah Rapor PDF
            </a>
        </div>
        <p class="text-[10px] leading-relaxed text-slate-400">
            Nilai hasil unggah tersimpan sebagai draft. Buka halaman Nilai Santri untuk memilih
            kelas &amp; mapel, mengunggah berkas, lalu menekan <b>Terbitkan</b>.
        </p>
    @endif

    @if (! empty($nilaiTerbaru) && $nilaiTerbaru->isNotEmpty())
        <div class="border-t border-slate-100 dark:border-slate-800 pt-3">
            <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-2">Nilai terbaru</p>
            <div class="space-y-2">
                @foreach ($nilaiTerbaru as $n)
                    <div class="flex items-center justify-between gap-3 text-[11px]">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-700 dark:text-slate-200 truncate">{{ $n->santri?->nama_lengkap ?? '-' }}</p>
                            <p class="text-slate-400 truncate">{{ $n->mataPelajaran?->nama ?? '-' }} &middot; {{ ucfirst($n->kategori) }}</p>
                        </div>
                        <span class="shrink-0 rounded-lg bg-emerald-50 px-2 py-1 font-black text-emerald-700">{{ $n->nilai }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
