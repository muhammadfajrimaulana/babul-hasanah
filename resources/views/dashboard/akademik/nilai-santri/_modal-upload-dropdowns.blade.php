@php
    $inputDropdown = $inputCls ?? 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
    $labelDropdown = $labelCls ?? 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    {{-- 1. Jenjang --}}
    <div>
        <label class="{{ $labelDropdown }}">
            <span class="mr-1 inline-flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">1</span>
            Pilih Jenjang
        </label>
        <div class="relative">
            <i class="fa-solid fa-layer-group pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
            <select x-model="form.jenjang" @change="ubahJenjang()" class="{{ $inputDropdown }} pl-9 pr-8" :disabled="!!adminJenjang || memuatKonteks">
                <option value="">Pilih jenjang</option>
                <template x-for="j in jenjangOptions" :key="'j-'+j.slug">
                    <option :value="j.slug" x-text="j.kode + ' - ' + j.nama"></option>
                </template>
            </select>
        </div>
        <p x-show="adminJenjang" class="mt-1 flex items-center gap-1 text-[10px] text-slate-400">
            <i class="fa-solid fa-lock text-[9px]"></i> Jenjang terkunci sesuai akun admin.
        </p>
    </div>

    {{-- 2. Kelas --}}
    <div>
        <label class="{{ $labelDropdown }} flex items-center justify-between gap-2">
            <span>
                <span class="mr-1 inline-flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">2</span>
                Pilih Kelas
            </span>
            <span x-show="form.kelas" class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300" x-text="kelasBadge"></span>
        </label>
        <div class="relative">
            <i class="fa-solid fa-school pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
            <select x-model="form.kelas" @change="ubahKelas()" class="{{ $inputDropdown }} pl-9 pr-8" :disabled="!form.jenjang || memuatKonteks">
                <option value="">Pilih kelas</option>
                <template x-for="k in kelasOptions" :key="'k-'+form.jenjang+'-'+k.nama">
                    <option :value="k.nama" x-text="k.nama + ' (' + k.jumlah + ' santri)'"></option>
                </template>
            </select>
        </div>
    </div>

    {{-- 3. Mata pelajaran --}}
    <div>
        <label class="{{ $labelDropdown }}">
            <span class="mr-1 inline-flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">3</span>
            Pilih Mata Pelajaran
        </label>
        <div class="relative">
            <i class="fa-solid fa-book pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
            <select x-model="form.mapel_id" @change="ubahMapel()" class="{{ $inputDropdown }} pl-9 pr-8" :disabled="!form.kelas || memuatKonteks">
                <option value="">Pilih mata pelajaran</option>
                <template x-for="m in mapelOptions" :key="'m-'+m.id">
                    <option :value="String(m.id)" x-text="m.nama"></option>
                </template>
            </select>
        </div>
    </div>

    {{-- 4. Nama tugas --}}
    <div>
        <label class="{{ $labelDropdown }}">
            <span class="mr-1 inline-flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">4</span>
            Pilih Nama Tugas
        </label>
        <div class="relative">
            <i class="fa-solid fa-file-lines pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
            <select x-model="form.tugas_id" @change="pilihTugas()" class="{{ $inputDropdown }} pl-9 pr-8" :disabled="!form.mapel_id || memuatKonteks">
                <option value="">Pilih nama tugas</option>
                <template x-for="t in tugasOptions" :key="'t-'+t.id">
                    <option :value="String(t.id)" x-text="t.nama"></option>
                </template>
            </select>
        </div>
        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
            <button type="button" @click="bukaFormTugas()" :disabled="!form.mapel_id || memuatKonteks"
                class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 transition hover:text-emerald-900 disabled:cursor-not-allowed disabled:opacity-40 dark:text-emerald-300 dark:hover:text-emerald-200">
                <i class="fa-solid fa-plus text-[9px]"></i> Buat tugas baru
            </button>
            <span x-show="konteks && !konteks.tugas_siap" class="text-[10px] font-medium text-amber-600 dark:text-amber-300">Tabel tugas belum siap.</span>
        </div>
        <p x-show="konteks && konteks.tugas_siap && form.mapel_id && tugasOptions.length === 0" class="mt-1 text-[10px] text-slate-400">Belum ada nama tugas untuk mapel ini. Gunakan "+ Buat tugas baru".</p>

        <div x-show="formTugasBaru.open" x-transition class="mt-2 space-y-2 rounded-xl border border-emerald-100 bg-emerald-50/70 p-2.5 dark:border-emerald-500/20 dark:bg-emerald-500/5">
            <input type="text" x-model="formTugasBaru.nama" @keydown.enter.prevent="simpanTugasBaru()" maxlength="150"
                placeholder="Ketik nama tugas baru..." class="{{ $inputDropdown }} py-2">
            <p x-show="formTugasBaru.error" class="text-[10px] font-semibold text-rose-600 dark:text-rose-300" x-text="formTugasBaru.error"></p>
            <div class="flex items-center gap-2">
                <button type="button" @click="simpanTugasBaru()" :disabled="formTugasBaru.menyimpan || !formTugasBaru.nama.trim()"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-[#0F5C43] px-3 py-1.5 text-[10px] font-bold text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-50">
                    <i class="fa-solid" :class="formTugasBaru.menyimpan ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                    <span x-text="formTugasBaru.menyimpan ? 'Menyimpan...' : 'Simpan tugas'"></span>
                </button>
                <button type="button" @click="tutupFormTugas()" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[10px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">Batal</button>
            </div>
        </div>
    </div>
</div>
