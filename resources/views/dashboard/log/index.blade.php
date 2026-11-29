@extends('layouts.admin')

@use('Illuminate\Support\Str')

@section('title', 'Log Aktivitas - Pondok Pesantren Babul Hasanah')

@section('content')
    @php
        $filterAktif = collect($filter)->filter(fn ($nilai) => filled($nilai))->count();
        $aksiUnik = $log->pluck('aksi')->filter()->unique()->count();
        $pelakuUnik = $log->map(fn ($l) => $l->user?->name)->filter()->unique()->count();

        $aksiBadge = function ($aksi) {
            $a = Str::lower((string) $aksi);

            if (Str::contains($a, ['hapus', 'delete', 'tolak', 'reject', 'reset', 'batal', 'cancel'])) {
                return 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300';
            }
            if (Str::contains($a, ['tambah', 'create', 'store', 'setuju', 'approve', 'verifikasi', 'publish'])) {
                return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300';
            }
            if (Str::contains($a, ['ubah', 'update', 'edit', 'pindah', 'naik', 'kelas'])) {
                return 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300';
            }

            return 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300';
        };

        $roleBadge = function ($role) {
            return match ($role) {
                'super_admin' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                'pembina' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                'admin' => 'bg-teal-100 text-teal-700 dark:bg-teal-500/20 dark:text-teal-300',
                'pengurus' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300',
                default => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
            };
        };

        $catatanBaris = function ($data, $prefiks = '') use (&$catatanBaris) {
            if (! is_array($data)) {
                return [[
                    'label' => $prefiks !== '' ? Str::headline(str_replace('_', ' ', $prefiks)) : 'Catatan',
                    'isi' => is_bool($data) ? ($data ? 'Ya' : 'Tidak') : (string) $data,
                ]];
            }

            $baris = [];
            foreach ($data as $kunci => $nilai) {
                $label = is_int($kunci) ? 'Butir '.($kunci + 1) : str_replace(['_', '-'], ' ', (string) $kunci);
                $kunciPenuh = $prefiks !== '' ? $prefiks.'.'.$label : $label;

                if (is_array($nilai)) {
                    $baris = array_merge($baris, $catatanBaris($nilai, $kunciPenuh));
                    continue;
                }
                if ($nilai === null || $nilai === '') {
                    continue;
                }

                $baris[] = [
                    'label' => str_replace('Id', 'ID', Str::headline($kunciPenuh)),
                    'isi' => is_bool($nilai) ? ($nilai ? 'Ya' : 'Tidak') : (string) $nilai,
                ];
            }

            return $baris;
        };
    @endphp

    <div class="space-y-6 pb-8">

        {{-- HEADER --}}
        <section
            class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">
            <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-28 left-24 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-4">
                    <span
                        class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 text-lg ring-1 ring-white/20 backdrop-blur">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-200">Sistem</p>
                        <h1 class="mt-1 text-2xl font-black tracking-tight sm:text-3xl">Log Aktivitas</h1>
                        <p class="mt-2 max-w-2xl text-xs leading-relaxed text-emerald-50/80">
                            Jejak perubahan data penting: nilai, kenaikan kelas, izin, pengumuman, reset password, dan
                            lainnya. Data ini hanya bisa dibaca, tidak diubah.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur">
                        <i class="fa-solid fa-list-check"></i> {{ $log->total() }} entri
                    </span>
                    <span
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-4 py-2.5 text-xs font-bold text-white/90">
                        <i class="fa-solid fa-shield-halved"></i> Superadmin &amp; Pembina
                    </span>
                </div>
            </div>
        </section>

        {{-- RINGKASAN --}}
        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total entri</p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ $log->total() }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Sesuai filter aktif</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-database"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Di halaman ini</p>
                        <p class="mt-1 text-2xl font-black text-emerald-700 dark:text-emerald-400">{{ $log->count() }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Maksimal 30 per halaman</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-file-lines"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Jenis aksi</p>
                        <p class="mt-1 text-2xl font-black text-teal-700 dark:text-teal-400">{{ $aksiUnik }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">Pada halaman ini</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-400">
                        <i class="fa-solid fa-bolt"></i>
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Filter aktif</p>
                        <p class="mt-1 text-2xl font-black text-amber-700 dark:text-amber-400">{{ $filterAktif }}</p>
                        <p class="mt-0.5 text-[10px] text-slate-400">{{ $pelakuUnik }} pengguna di halaman ini</p>
                    </div>
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <i class="fa-solid fa-filter"></i>
                    </span>
                </div>
            </div>
        </section>

        {{-- FILTER --}}
        <form method="GET" action="{{ route('admin.log.index') }}"
            class="rounded-3xl border border-slate-100 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-5">
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <span
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-black text-slate-900 dark:text-white">Filter log</h2>
                    <p class="text-[10px] text-slate-400">Saring berdasarkan aksi, pengguna, dan rentang waktu.</p>
                </div>
                @if ($filterAktif > 0)
                    <span
                        class="rounded-lg bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                        {{ $filterAktif }} filter aktif
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label for="aksi" class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Aksi</label>
                    <input id="aksi" type="text" name="aksi" value="{{ $filter['aksi'] ?? '' }}"
                        placeholder="mis. rollback"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                </div>
                <div>
                    <label for="user" class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Pengguna</label>
                    <select id="user" name="user"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <option value="">Semua pengguna</option>
                        @foreach ($pengguna as $p)
                            <option value="{{ $p->id }}" @selected((string) ($filter['user'] ?? '') === (string) $p->id)>
                                {{ $p->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="dari" class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Dari tanggal</label>
                    <input id="dari" type="date" name="dari" value="{{ $filter['dari'] ?? '' }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                </div>
                <div>
                    <label for="sampai" class="mb-1.5 block text-[10px] font-black uppercase tracking-wider text-slate-400">Sampai tanggal</label>
                    <input id="sampai" type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit"
                        class="flex-1 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-black text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                        <i class="fa-solid fa-filter mr-1"></i> Filter
                    </button>
                    <a href="{{ route('admin.log.index') }}" title="Reset filter"
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-slate-200 text-slate-400 transition hover:text-slate-700 dark:border-slate-700 dark:hover:text-slate-200">
                        <i class="fa-solid fa-rotate-left text-xs"></i>
                    </a>
                </div>
            </div>
        </form>

        {{-- DAFTAR LOG --}}
        <section
            class="overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div
                class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span
                        class="grid h-9 w-9 place-items-center rounded-xl bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Riwayat aktivitas</h2>
                        <p class="text-[10px] text-slate-400">Diurutkan dari yang terbaru. Catatan perubahan ditampilkan dalam bentuk ringkasan.</p>
                    </div>
                </div>
                <span
                    class="self-start rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300 sm:self-center">
                    {{ $log->count() }} entri tampil
                </span>
            </div>

            {{-- MOBILE: KARTU --}}
            <div class="space-y-3 p-4 sm:hidden">
                @forelse ($log as $item)
                    @php($catatan = $catatanBaris($item->data))
                    <div
                        class="rounded-2xl border border-slate-200/70 bg-slate-50/80 p-4 shadow-sm dark:border-slate-700/60 dark:bg-slate-800/50">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-start gap-3">
                                <span
                                    class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                    <i class="fa-solid fa-user-clock"></i>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-black text-slate-900 dark:text-white">
                                        {{ $item->user?->name ?? 'Sistem' }}</p>
                                    <p class="mt-0.5 text-[10px] text-slate-400">
                                        {{ $item->created_at?->translatedFormat('d M Y') }} ·
                                        {{ $item->created_at?->format('H:i:s') }}
                                    </p>
                                    <span
                                        class="mt-1 inline-block rounded-md px-1.5 py-0.5 text-[9px] font-bold {{ $roleBadge($item->user?->role) }}">
                                        {{ \App\Support\Akses::label($item->user?->role) }}
                                    </span>
                                </div>
                            </div>
                            <span
                                class="shrink-0 rounded-lg px-2 py-1 font-mono text-[10px] font-black {{ $aksiBadge($item->aksi) }}">
                                {{ $item->aksi }}
                            </span>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2 text-[10px] text-slate-500 dark:text-slate-400">
                            <span>
                                <i class="fa-solid fa-cube mr-1 text-slate-400"></i>
                                @if ($item->model_type)
                                    {{ class_basename($item->model_type) }}#{{ $item->model_id }}
                                @else
                                    -
                                @endif
                            </span>
                            @if ($item->ip)
                                <span><i class="fa-solid fa-network-wired mr-1 text-slate-400"></i>{{ $item->ip }}</span>
                            @endif
                        </div>

                        @if ($catatan || $item->alasan)
                            <details class="group mt-3 rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-900">
                                <summary
                                    class="cursor-pointer list-none text-[10px] font-black text-emerald-700 dark:text-emerald-400">
                                    <i class="fa-solid fa-chevron-right mr-1 transition group-open:rotate-90"></i> Lihat catatan
                                </summary>
                                @if ($item->alasan)
                                    <p class="mt-2 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">
                                        <b>Alasan:</b> {{ $item->alasan }}
                                    </p>
                                @endif
                                @if ($catatan)
                                    <ul class="mt-2 space-y-1.5">
                                        @foreach ($catatan as $baris)
                                            <li class="flex gap-2 text-[10px] leading-snug text-slate-600 dark:text-slate-300">
                                                <span class="min-w-0 font-bold text-slate-800 dark:text-slate-200">{{ $baris['label'] }}:</span>
                                                <span class="min-w-0 break-words">{{ $baris['isi'] }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </details>
                        @endif
                    </div>
                @empty
                    <div class="py-12 text-center">
                        <span
                            class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                            <i class="fa-regular fa-folder-open text-lg"></i>
                        </span>
                        <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">Belum ada log aktivitas</p>
                        <p class="mt-1 text-[11px] text-slate-400">Coba ubah filter atau reset pencarian.</p>
                    </div>
                @endforelse
            </div>

            {{-- DESKTOP: TABEL --}}
            <div class="hidden overflow-x-auto custom-scrollbar sm:block">
                <table class="w-full min-w-[900px] border-collapse text-left text-xs">
                    <thead
                        class="bg-slate-50/90 text-[10px] uppercase tracking-wider text-slate-400 backdrop-blur dark:bg-slate-800/60">
                        <tr class="border-b border-slate-100 dark:border-slate-800">
                            <th class="w-32 px-4 py-3 font-extrabold">Waktu</th>
                            <th class="px-4 py-3 font-extrabold">Pengguna</th>
                            <th class="px-4 py-3 font-extrabold">Aksi</th>
                            <th class="px-4 py-3 font-extrabold">Objek</th>
                            <th class="px-4 py-3 font-extrabold">Catatan</th>
                            <th class="px-4 py-3 font-extrabold">Alasan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-slate-800 dark:text-slate-300">
                        @forelse ($log as $item)
                            @php($catatan = $catatanBaris($item->data))
                            <tr class="align-top transition hover:bg-emerald-50/40 dark:hover:bg-slate-800/40">
                                <td class="whitespace-nowrap px-4 py-3.5 text-[11px] font-semibold text-slate-500">
                                    {{ $item->created_at?->translatedFormat('d M Y') }}<br>
                                    <span class="text-[10px] text-slate-400">{{ $item->created_at?->format('H:i:s') }}</span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <span
                                            class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                            <i class="fa-solid fa-user text-[10px]"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-black text-slate-900 dark:text-white">
                                                {{ $item->user?->name ?? 'Sistem' }}</p>
                                            <span
                                                class="mt-0.5 inline-block rounded px-1.5 py-0.5 text-[9px] font-bold {{ $roleBadge($item->user?->role) }}">
                                                {{ \App\Support\Akses::label($item->user?->role) }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span
                                        class="inline-flex rounded-lg px-2 py-1 font-mono text-[10px] font-black {{ $aksiBadge($item->aksi) }}">
                                        {{ $item->aksi }}
                                    </span>
                                    @if ($item->ip)
                                        <p class="mt-1 text-[9px] text-slate-400">{{ $item->ip }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-[11px] text-slate-500">
                                    @if ($item->model_type)
                                        {{ class_basename($item->model_type) }}<span class="text-slate-400">#{{ $item->model_id }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($catatan)
                                        <div class="max-w-xs space-y-1">
                                            @foreach (array_slice($catatan, 0, 2) as $baris)
                                                <p class="text-[10px] leading-snug text-slate-600 dark:text-slate-300">
                                                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $baris['label'] }}:</span>
                                                    {{ Str::limit($baris['isi'], 70) }}
                                                </p>
                                            @endforeach
                                            @if (count($catatan) > 2)
                                                <details class="group">
                                                    <summary
                                                        class="cursor-pointer list-none text-[10px] font-bold text-emerald-700 dark:text-emerald-400">
                                                        <i class="fa-solid fa-chevron-right mr-1 transition group-open:rotate-90"></i>
                                                        Lihat {{ count($catatan) - 2 }} catatan lagi
                                                    </summary>
                                                    <ul class="mt-1.5 space-y-1">
                                                        @foreach (array_slice($catatan, 2) as $baris)
                                                            <li class="text-[10px] leading-snug text-slate-600 dark:text-slate-300">
                                                                <span class="font-bold text-slate-800 dark:text-slate-200">{{ $baris['label'] }}:</span>
                                                                {{ $baris['isi'] }}
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </details>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="max-w-xs px-4 py-3.5 text-[11px] text-slate-500">
                                    {{ $item->alasan ?: '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-14 text-center">
                                    <span
                                        class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                        <i class="fa-regular fa-folder-open text-lg"></i>
                                    </span>
                                    <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-300">Belum ada log aktivitas</p>
                                    <p class="mt-1 text-[11px] text-slate-400">Coba ubah filter atau reset pencarian.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                {{ $log->links() }}
            </div>
        </section>
    </div>
@endsection
