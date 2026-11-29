<div class="space-y-2 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/5">
    <div class="min-w-0">
        <label for="{{ $ringkas['field'] }}"
            class="block text-sm font-semibold leading-snug text-slate-800 dark:text-slate-100">
            Isi {{ $sectionName }}
        </label>
        <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
            Tulis seluruh isi bagian ini sebagai satu paragraf panjang. Teks yang Anda ketik akan tampil apa adanya di halaman profil.
        </p>
    </div>

    <textarea id="{{ $ringkas['field'] }}" name="items[{{ $ringkas['field'] }}]" rows="10"
        placeholder="Tulis isi {{ $sectionName }} di sini..."
        class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-xs leading-relaxed text-slate-900 dark:text-white shadow-sm transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">{{ old('items.'.$ringkas['field'], $ringkas['text']) }}</textarea>

    <p class="text-[10px] leading-relaxed text-slate-400 dark:text-slate-500">
        Tidak perlu dibagi ke sub-bab A, B, atau C. Cukup simpan setelah selesai menulis.
    </p>
</div>
