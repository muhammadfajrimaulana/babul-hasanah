@extends('layouts.admin')

@section('title', 'Detail Kurikulum - Akademik')

@use('App\Support\Akademik')
@use('App\Support\Jenjang')
@use('Illuminate\Support\Facades\Storage')

@section('content')
    @php $inputCls = 'w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20'; @endphp

    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.akademik.kurikulum.index') }}"
                class="inline-flex items-center gap-1.5 text-[11px] font-bold text-slate-500 hover:text-emerald-700 transition">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke daftar kurikulum
            </a>
            <div class="mt-1 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-black text-slate-900 dark:text-white">{{ $kurikulum->nama }}</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ Jenjang::label($kurikulum->jenjang) }} · {{ $kurikulum->tahun_ajaran }} · {{ Akademik::labelSemester($kurikulum->semester) }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($kurikulum->status === 'published')
                        <span class="rounded-full bg-emerald-100 px-3 py-1.5 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">Terbit</span>
                    @else
                        <span class="rounded-full bg-amber-100 px-3 py-1.5 text-[10px] font-black text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">Draft</span>
                    @endif
                    @if ($bisaUbah)
                        <a href="{{ route('admin.akademik.kurikulum.edit', $kurikulum) }}"
                            class="rounded-xl border border-slate-200 px-3 py-2 text-[11px] font-bold text-slate-600 transition hover:border-emerald-400 hover:text-emerald-700 dark:border-slate-700 dark:text-slate-300">
                            <i class="fa-solid fa-pen mr-1"></i> Edit
                        </a>
                    @endif
                    @if ($bisaUbah && auth()->user()->bisa('akademik.terbit') && $kurikulum->status !== 'published')
                        <form method="POST" action="{{ route('admin.akademik.kurikulum.terbitkan', $kurikulum) }}"
                            onsubmit="return confirm('Terbitkan kurikulum ini ke portal wali?')">
                            @csrf
                            <button type="submit"
                                class="rounded-xl bg-emerald-700 px-4 py-2 text-[11px] font-black text-white transition hover:bg-emerald-800">
                                <i class="fa-solid fa-paper-plane mr-1"></i> Kirim ke Wali Santri
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>


        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                <i class="fa-solid fa-circle-check mr-1.5"></i>{{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-triangle-exclamation mr-1.5"></i>{{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="fa-solid fa-circle-exclamation mr-1.5"></i>{{ $errors->first() }}
            </div>
        @endif

        @if ($kurikulum->deskripsi)
            <div class="rounded-3xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 text-xs leading-relaxed text-slate-600 dark:text-slate-300 shadow-sm">
                {{ $kurikulum->deskripsi }}
            </div>
        @endif

        @if ($siapBerkas)
            <div class="rounded-3xl border border-emerald-200 bg-white p-5 shadow-sm space-y-4 dark:border-emerald-500/30 dark:bg-slate-900">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">
                            <i class="fa-solid fa-file-pdf mr-1.5 text-emerald-600"></i> Dokumen Kurikulum (PDF)
                        </h3>
                        <p class="mt-0.5 text-[10px] text-slate-400">
                            Opsional. Dokumen PDF tampil di portal wali santri setelah kurikulum dikirim ke wali.
                        </p>
                    </div>
                    @if ($kurikulum->status === 'published')
                        <span class="self-start rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">Tampil di Portal Wali</span>
                    @else
                        <span class="self-start rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-black text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">Belum Tampil (Draft)</span>
                    @endif
                </div>

                @if ($kurikulum->punyaBerkas())
                    <div class="flex flex-col gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-emerald-500/20 dark:bg-emerald-500/10">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-black text-slate-800 dark:text-slate-100">{{ $kurikulum->berkas_nama ?: 'Dokumen Kurikulum.pdf' }}</p>
                            <p class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">{{ $kurikulum->ukuranBerkasManusia() }} · PDF</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ Storage::disk('public')->url($kurikulum->berkas_path) }}" target="_blank" rel="noopener"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-white px-3 py-2 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:bg-slate-900 dark:text-emerald-300">
                                <i class="fa-solid fa-up-right-from-square"></i> Buka
                            </a>
                            <a href="{{ Storage::disk('public')->url($kurikulum->berkas_path) }}" download="{{ $kurikulum->berkas_nama ?: 'kurikulum.pdf' }}"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-[10px] font-black text-white transition hover:bg-emerald-800">
                                <i class="fa-solid fa-download"></i> Unduh PDF
                            </a>
                            @if ($bisaUbah)
                                <form method="POST" action="{{ route('admin.akademik.kurikulum.berkas.hapus', $kurikulum) }}"
                                    onsubmit="return confirm('Hapus dokumen PDF kurikulum ini? Wali tidak dapat membukanya lagi.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 px-3 py-2 text-[10px] font-bold text-rose-600 transition hover:bg-rose-50 dark:border-rose-500/30 dark:text-rose-300">
                                        <i class="fa-solid fa-trash"></i> Hapus PDF
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @else
                    <p class="rounded-2xl border border-dashed border-slate-300 px-4 py-3 text-[11px] font-bold text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        Belum ada dokumen PDF untuk kurikulum ini.
                    </p>
                @endif

                @if ($bisaUbah)
                    <form method="POST" action="{{ route('admin.akademik.kurikulum.berkas.unggah', $kurikulum) }}"
                        enctype="multipart/form-data" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        @csrf
                        <div class="flex-1 space-y-1.5">
                            <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300">
                                {{ $kurikulum->punyaBerkas() ? 'Ganti Dokumen PDF' : 'Unggah Dokumen PDF' }}
                            </label>
                            <input type="file" name="file" accept=".pdf,application/pdf" required
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-[11px] text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-[10px] file:font-black file:text-emerald-700 hover:file:bg-emerald-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:file:bg-emerald-500/10 dark:file:text-emerald-300">
                            <p class="text-[10px] leading-relaxed text-slate-400">
                                Format PDF, maks. {{ $batasUnggah }}.
                                @if ($kurikulum->status !== 'published')
                                    Kurikulum masih draft; dokumen baru tampil di portal wali setelah dikirim ke wali santri.
                                @endif
                            </p>
                        </div>
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-black text-white transition hover:bg-emerald-800">
                            <i class="fa-solid fa-upload"></i> {{ $kurikulum->punyaBerkas() ? 'Ganti PDF' : 'Unggah PDF' }}
                        </button>
                    </form>
                @endif
            </div>
        @else
            <div class="rounded-3xl border border-amber-200 bg-amber-50 px-5 py-4 text-[11px] font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                Kolom berkas kurikulum belum tersedia. Jalankan <code class="font-mono">php artisan migrate</code> terlebih dahulu untuk mengaktifkan unggah dokumen PDF kurikulum.
            </div>
        @endif

        <div class="relative rounded-3xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                <h3 class="text-sm font-black text-slate-900 dark:text-white">
                    <i class="fa-solid fa-list-check mr-1.5 text-emerald-600"></i> Item Kurikulum
                </h3>
                <p class="mt-0.5 text-[10px] text-slate-400">Jumlah: {{ $kurikulum->item->count() }} mata pelajaran</p>
            </div>

            @if ($kurikulum->item->isEmpty())
                <div class="px-6 py-10 text-center">
                    <p class="text-xs font-bold text-slate-500 dark:text-slate-400">Belum ada item. Tambahkan mata pelajaran di bawah.</p>
                </div>
            @else
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($kurikulum->item as $row)
                        <div class="grid grid-cols-1 gap-3 px-5 py-4 lg:grid-cols-[1.2fr_1fr_1fr_auto] lg:items-center">
                            <div>
                                <p class="text-xs font-black text-slate-800 dark:text-slate-100">{{ $row->mataPelajaran?->nama ?? '—' }}</p>
                                <p class="text-[10px] text-slate-400">KKM {{ $row->kkm }} · Urutan {{ $row->urutan }}</p>
                            </div>
                            <div class="lg:col-span-2">
                                <p class="text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">
                                    {{ $row->target_kd ?: 'Target kompetensi belum diisi.' }}
                                </p>
                            </div>
                            @if ($bisaUbah)
                                <div class="flex flex-wrap items-center gap-2">
                                    <details class="relative">
                                        <summary class="cursor-pointer rounded-lg border border-slate-200 px-2.5 py-1.5 text-[10px] font-bold text-slate-600 list-none dark:border-slate-700 dark:text-slate-300">
                                            Edit
                                        </summary>
                                        <form method="POST" action="{{ route('admin.akademik.kurikulum.item.update', [$kurikulum, $row]) }}"
                                            class="absolute right-0 z-20 mt-2 w-72 space-y-2 rounded-2xl border border-slate-200 bg-white p-3 shadow-xl dark:border-slate-700 dark:bg-slate-900">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="mata_pelajaran_id" value="{{ $row->mata_pelajaran_id }}">
                                            <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">{{ $row->mataPelajaran?->nama ?? 'Mata pelajaran' }}</p>
                                            <div class="space-y-1">
                                                <label class="text-[10px] font-bold text-slate-500 dark:text-slate-400">KKM</label>
                                                <input type="number" name="kkm" min="0" max="100" required value="{{ $row->kkm }}" class="{{ $inputCls }}" placeholder="KKM">
                                            </div>
                                            <textarea name="target_kd" rows="2" maxlength="1000" class="{{ $inputCls }}" placeholder="Target kompetensi dasar">{{ $row->target_kd }}</textarea>
                                            <input type="number" name="urutan" min="0" max="999" value="{{ $row->urutan }}" class="{{ $inputCls }}" placeholder="Urutan">
                                            <button type="submit" class="w-full rounded-lg bg-emerald-700 px-3 py-2 text-[10px] font-black text-white">Simpan</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="{{ route('admin.akademik.kurikulum.item.destroy', [$kurikulum, $row]) }}"
                                        onsubmit="return confirm('Hapus item ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-[10px] font-bold text-rose-600 hover:bg-rose-50 dark:border-rose-500/30 dark:text-rose-300">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($bisaUbah)
            <form method="POST" action="{{ route('admin.akademik.kurikulum.item.store', $kurikulum) }}"
                class="space-y-4 rounded-3xl border border-emerald-200 dark:border-emerald-500/30 bg-white dark:bg-slate-900 p-5 shadow-sm">
                @csrf
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">
                            <i class="fa-solid fa-plus mr-1.5 text-emerald-600"></i> Tambah Item
                        </h3>
                        <p class="mt-0.5 text-[10px] text-slate-400">
                            Mata pelajaran mengikuti jenjang {{ Jenjang::label($kurikulum->jenjang) }}.
                        </p>
                    </div>
                    <a href="{{ route('admin.akademik.mapel.index') }}"
                        class="self-start rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-100 sm:self-auto dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="fa-solid fa-book mr-1"></i> Kelola Mata Pelajaran
                    </a>
                </div>
                @if ($daftarMapel->isEmpty())
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                        Tidak ada mata pelajaran aktif yang bisa ditambahkan. Semua mapel sudah ada di kurikulum ini
                        atau belum ada mapel aktif untuk jenjang ini. Tambahkan lewat menu Mata Pelajaran terlebih dahulu.
                    </div>
                @endif
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                    <div class="sm:col-span-2 space-y-1.5">
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300">Mata Pelajaran</label>
                        <select name="mata_pelajaran_id" required class="{{ $inputCls }}">
                            <option value="">Pilih mapel</option>
                            @foreach ($daftarMapel as $mapel)
                                <option value="{{ $mapel->id }}">{{ $mapel->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300">KKM</label>
                        <input type="number" name="kkm" min="0" max="100" value="70" required class="{{ $inputCls }}">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300">Urutan</label>
                        <input type="number" name="urutan" min="0" max="999" value="{{ $kurikulum->item->count() + 1 }}" class="{{ $inputCls }}">
                    </div>
                    <div class="space-y-1.5 sm:col-span-4">
                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300">Target Kompetensi Dasar <span class="font-normal text-slate-400">(opsional)</span></label>
                        <textarea name="target_kd" rows="2" maxlength="1000" class="{{ $inputCls }}" placeholder="Contoh: Menghafal dan memahami nahwu dasar"></textarea>
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-black text-white transition hover:bg-emerald-700">
                        <i class="fa-solid fa-plus"></i> Tambah ke Kurikulum
                    </button>
                </div>
            </form>
        @endif
    </div>
@endsection
