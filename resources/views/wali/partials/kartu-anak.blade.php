@use('App\Support\Akademik')
@use('App\Support\Wali')

@php
    $ringkasan = $ringkasan ?? null;
    $kehadiran = $kehadiran ?? null;
    $tampilTombolDetail = $tampilTombolDetail ?? true;
    $rata = $ringkasan['rata'] ?? null;
    $rataLabel = $rata !== null ? ($ringkasan['label'] ?? Akademik::formatNilai($rata)) : '-';
    $predikat = $rata !== null ? ($ringkasan['predikat'] ?? Akademik::predikat($rata)) : null;
    $kehadiranAda = is_array($kehadiran);
    $inisial = Wali::inisial($anak->nama_lengkap);
    $waliKelas = Wali::namaWaliKelas($anak);
    $labelKelas = Wali::labelJenjangKelas($anak);
@endphp

<article class="overflow-hidden rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm">
    <div class="flex flex-col gap-3 min-[400px]:flex-row min-[400px]:items-stretch">
        <div class="min-w-0 flex-1">
            <div class="flex items-start gap-3">
                <div
                    class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full border-[2.5px] border-emerald-500 bg-emerald-50 text-base font-extrabold text-emerald-800">
                    {{ $inisial }}
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="truncate text-[16px] font-bold leading-snug text-slate-800">{{ $anak->nama_lengkap }}</h3>
                    <span
                        class="mt-1 inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">{{ $labelKelas }}</span>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-1.5 text-sm text-slate-500">
                <i class="fa-solid fa-user-tie w-4 shrink-0 text-center text-emerald-600"></i>
                <span class="truncate">Wali Kelas: {{ $waliKelas ?? 'Belum diatur' }}</span>
            </div>
        </div>

        <div class="flex shrink-0 items-stretch gap-2 {{ $kehadiranAda ? 'min-[400px]:w-[142px]' : 'min-[400px]:w-[82px]' }}">
            <div class="flex flex-1 flex-col items-center justify-center rounded-2xl bg-emerald-50 px-2 py-2 text-center">
                <span class="text-[11px] font-medium text-emerald-700/80">Rata-rata</span>
                <span class="mt-0.5 text-[22px] font-extrabold leading-none text-emerald-700">{{ $rataLabel }}</span>
                @if ($rata !== null)
                    <span class="mt-1 text-[10px] font-semibold text-emerald-600">Predikat {{ $predikat }}</span>
                @endif
            </div>

            @if ($kehadiranAda)
                <div class="flex flex-1 flex-col items-center justify-center rounded-2xl bg-sky-50 px-2 py-2 text-center">
                    <span class="text-[11px] font-medium text-sky-700/80">Kehadiran</span>
                    <span class="mt-0.5 text-[20px] font-extrabold leading-none text-sky-700">
                        {{ Wali::persen($kehadiran['persen'] ?? null) }}
                    </span>
                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-sky-100">
                        <div class="h-full rounded-full bg-sky-500"
                            style="width: {{ max(0, min(100, (float) ($kehadiran['persen'] ?? 0))) }}%"></div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if ($tampilTombolDetail)
        <a href="{{ route('wali.anak.show', ['santri' => $anak->id]) }}"
            class="mt-4 flex min-h-11 w-full items-center justify-center gap-2 rounded-2xl bg-[#0f5c43] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition active:scale-[0.98]">
            Lihat Detail <i class="fa-solid fa-arrow-right text-xs"></i>
        </a>
    @endif
</article>
