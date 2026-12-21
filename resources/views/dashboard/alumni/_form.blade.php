@php
    $user = auth()->user();
    $labelCls = 'mb-1.5 block text-[11px] font-bold text-slate-600 dark:text-slate-300';
    $inputCls = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200';
    $cardCls = 'rounded-3xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5';
    $iconBoxCls = 'grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-sm text-emerald-700 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20';
    $errCls = 'mt-1 text-[10px] font-bold text-rose-600 dark:text-rose-400';

    $v = fn ($f) => old($f, $alumni?->$f ?? '');
    $jenjangTerpilih = (string) $v('jenjang');
    $batasiJenjang = \App\Support\Akses::dibatasiJenjang($user);
    $opsiJenjang = $jenjangList ?? \App\Support\Jenjang::namaSemua();
@endphp

{{-- 1. DATA PRIBADI & AKADEMIK --}}
<section class="{{ $cardCls }}">
    <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
        <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-id-card"></i></span>
        <div>
            <h2 class="text-sm font-black text-slate-900 dark:text-white">1. Data Pribadi &amp; Akademik</h2>
            <p class="text-[10px] text-slate-400">Identitas dan riwayat pendidikan alumni</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="nama" class="{{ $labelCls }}">Nama Lengkap <span class="text-rose-500">*</span></label>
            <input id="nama" type="text" name="nama" value="{{ $v('nama') }}" class="{{ $inputCls }}"
                maxlength="255" required>
            @error('nama') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="nisn" class="{{ $labelCls }}">NISN</label>
            <input id="nisn" type="text" name="nisn" value="{{ $v('nisn') }}" class="{{ $inputCls }} font-mono"
                maxlength="30" placeholder="Nomor Induk Siswa Nasional">
            @error('nisn') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="jenis_kelamin" class="{{ $labelCls }}">Jenis Kelamin</label>
            <select id="jenis_kelamin" name="jenis_kelamin" class="{{ $inputCls }}">
                <option value="">— Belum diisi —</option>
                <option value="L" @selected($v('jenis_kelamin') === 'L')>Laki-laki</option>
                <option value="P" @selected($v('jenis_kelamin') === 'P')>Perempuan</option>
            </select>
            @error('jenis_kelamin') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="tahun_masuk" class="{{ $labelCls }}">Tahun Masuk</label>
            <input id="tahun_masuk" type="number" name="tahun_masuk" value="{{ $v('tahun_masuk') }}"
                min="1998" max="{{ now()->year + 1 }}" class="{{ $inputCls }}"
                placeholder="{{ now()->year - 6 }}">
            @error('tahun_masuk') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="tahun_lulus" class="{{ $labelCls }}">Tahun Lulus (Angkatan) <span class="text-rose-500">*</span></label>
            <input id="tahun_lulus" type="number" name="tahun_lulus" value="{{ $v('tahun_lulus') }}"
                min="1998" max="{{ now()->year + 1 }}" class="{{ $inputCls }}" required>
            @error('tahun_lulus') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="jenjang" class="{{ $labelCls }}">Jenjang Terakhir</label>
            @if ($batasiJenjang && count($opsiJenjang) === 1)
                <input type="hidden" name="jenjang" value="{{ $opsiJenjang[0] }}">
                <div class="flex min-h-[42px] w-full items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 text-xs font-bold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                    <i class="fa-solid fa-lock text-[10px]"></i>
                    <span>{{ $opsiJenjang[0] }}</span>
                </div>
                <p class="mt-1 text-[10px] text-slate-400">Jenjang otomatis mengikuti akun Admin Jenjang Anda.</p>
            @else
                <select id="jenjang" name="jenjang" class="{{ $inputCls }}">
                    <option value="">— Belum diisi —</option>
                    @if ($jenjangTerpilih !== '' && \App\Support\Jenjang::normalisasi($jenjangTerpilih) === null)
                        <option value="{{ $jenjangTerpilih }}" selected>{{ $jenjangTerpilih }}</option>
                    @endif
                    @foreach ($opsiJenjang as $j)
                        <option value="{{ $j }}" @selected(\App\Support\Jenjang::normalisasi($jenjangTerpilih) === \App\Support\Jenjang::normalisasi($j))>
                            {{ $j }}
                        </option>
                    @endforeach
                </select>
            @endif
            @error('jenjang') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
        </div>
    </div>
</section>

{{-- 2. KEGIATAN SETELAH LULUS --}}
<section class="{{ $cardCls }}">
    <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
        <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-briefcase"></i></span>
        <div>
            <h2 class="text-sm font-black text-slate-900 dark:text-white">2. Kegiatan Setelah Lulus</h2>
            <p class="text-[10px] text-slate-400">Kuliah, bekerja, wirausaha, atau mengabdi</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="kegiatan" class="{{ $labelCls }}">Kegiatan Sekarang</label>
            <select id="kegiatan" name="kegiatan" class="{{ $inputCls }}">
                <option value="">— Belum diisi —</option>
                @foreach (\App\Models\Alumni::KEGIATAN as $k)
                    <option value="{{ $k }}" @selected($v('kegiatan') === $k)>{{ $k }}</option>
                @endforeach
            </select>
            @error('kegiatan') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="instansi" class="{{ $labelCls }}">Kampus / Tempat Kerja / Usaha</label>
            <input id="instansi" type="text" name="instansi" value="{{ $v('instansi') }}" class="{{ $inputCls }}"
                maxlength="255" placeholder="Contoh: Universitas Negeri Malang, PT Maju Jaya">
            @error('instansi') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="pekerjaan" class="{{ $labelCls }}">Pekerjaan / Jabatan</label>
            <input id="pekerjaan" type="text" name="pekerjaan" value="{{ $v('pekerjaan') }}" class="{{ $inputCls }}"
                maxlength="150" placeholder="Contoh: Guru, Mahasiswa, Wirausaha">
            @error('pekerjaan') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
        </div>
    </div>
</section>

{{-- 3. KONTAK & DOMISILI --}}
<section class="{{ $cardCls }}">
    <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
        <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-address-book"></i></span>
        <div>
            <h2 class="text-sm font-black text-slate-900 dark:text-white">3. Kontak &amp; Domisili</h2>
            <p class="text-[10px] text-slate-400">Data yang dibutuhkan untuk menghubungi alumni</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="no_hp" class="{{ $labelCls }}">No. HP / WhatsApp</label>
            <input id="no_hp" type="text" name="no_hp" value="{{ $v('no_hp') }}" class="{{ $inputCls }}"
                maxlength="30" placeholder="08xxxxxxxxxx">
            @error('no_hp') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="{{ $labelCls }}">Email</label>
            <input id="email" type="email" name="email" value="{{ $v('email') }}" class="{{ $inputCls }}"
                maxlength="255" placeholder="email@gmail.com">
            @error('email') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="alamat" class="{{ $labelCls }}">Alamat</label>
            <textarea id="alamat" name="alamat" rows="3" maxlength="1000" class="{{ $inputCls }}"
                placeholder="Alamat domisili saat ini">{{ $v('alamat') }}</textarea>
            @error('alamat') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
        </div>
    </div>
</section>

{{-- 4. TESTIMONI & FOTO --}}
<section class="{{ $cardCls }}">
    <div class="mb-4 flex items-center gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800">
        <span class="{{ $iconBoxCls }}"><i class="fa-solid fa-quote-left"></i></span>
        <div>
            <h2 class="text-sm font-black text-slate-900 dark:text-white">4. Testimoni &amp; Foto</h2>
            <p class="text-[10px] text-slate-400">Kesan dan pesan untuk pesantren serta foto profil alumni</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="testimoni" class="{{ $labelCls }}">Testimoni / Pesan untuk Pesantren</label>
            <textarea id="testimoni" name="testimoni" rows="4" maxlength="1000" class="{{ $inputCls }}"
                placeholder="Kesan dan pesan alumni tentang pesantren…">{{ $v('testimoni') }}</textarea>
            <p class="mt-1.5 flex items-start gap-2 rounded-xl border border-emerald-100/80 bg-emerald-50/50 px-3.5 py-2.5 text-[10px] font-semibold leading-relaxed text-slate-500 dark:border-emerald-500/15 dark:bg-emerald-500/5 dark:text-slate-400">
                <i class="fa-solid fa-circle-info mt-0.5 text-emerald-600 dark:text-emerald-400"></i>
                <span>
                    Jika diisi, testimoni ini otomatis tampil pada
                    <a href="{{ route('alumni.index') }}" target="_blank" rel="noopener"
                        class="font-bold text-emerald-700 hover:underline dark:text-emerald-400">halaman Alumni</a>
                    dan slider <b>“Kata Alumni”</b> di beranda. Alumni juga dapat mengubahnya sendiri lewat Portal Alumni &rarr; Profil.
                </span>
            </p>
            @error('testimoni') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="foto" class="{{ $labelCls }}">Foto Profil <span class="font-medium normal-case text-slate-400">(opsional)</span></label>
            <div class="flex flex-col gap-3 rounded-xl border border-emerald-100/80 bg-emerald-50/50 p-3.5 dark:border-emerald-500/15 dark:bg-emerald-500/5 sm:flex-row sm:items-center">
                @if (! empty($alumni?->foto_url))
                    <img src="{{ $alumni->foto_url }}" alt="Foto {{ $alumni->nama }}"
                        class="h-16 w-16 shrink-0 rounded-2xl border border-emerald-200 object-cover dark:border-emerald-500/30">
                @else
                    <span class="grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-white text-slate-300 ring-1 ring-emerald-100 dark:bg-slate-900 dark:ring-emerald-500/20">
                        <i class="fa-solid fa-user text-lg"></i>
                    </span>
                @endif
                <div class="min-w-0 flex-1">
                    <input id="foto" type="file" name="foto" accept=".jpg,.jpeg,.png,.webp"
                        class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-[10px] text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-700 file:px-3 file:py-1.5 file:text-[10px] file:font-black file:text-white dark:border-slate-700 dark:bg-slate-900">
                    <p class="mt-1.5 text-[10px] text-slate-400">JPG / PNG / WEBP · maks. 2 MB. Biarkan kosong bila tidak mengganti foto.</p>
                </div>
            </div>
            @error('foto') <p class="{{ $errCls }}">{{ $message }}</p> @enderror
        </div>
    </div>
</section>
