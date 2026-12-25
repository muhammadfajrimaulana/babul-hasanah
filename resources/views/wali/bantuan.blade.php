@extends('layouts.wali')

@section('title', 'Pusat Bantuan - Portal Wali Santri')

@section('header')
    @include('wali.partials.header', [
        'judul' => 'Pusat Bantuan',
        'subjudul' => 'Panduan singkat penggunaan aplikasi',
        'kembali' => route('wali.profil.index'),
    ])
@endsection

@section('content')
    <div class="space-y-4 px-4 pt-4">
        <section class="rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm">
            <h2 class="text-base font-bold text-emerald-900">Panduan Singkat</h2>

            <div class="mt-3 space-y-3 text-sm leading-relaxed text-slate-600">
                <div class="rounded-2xl bg-emerald-50/60 p-3.5">
                    <p class="font-semibold text-slate-700"><i class="fa-solid fa-house mr-1.5 text-emerald-600"></i>Beranda</p>
                    <p class="mt-1">Ringkasan anak terpilih, menu lengkap, catatan guru terbaru, dan nilai terbaru tampil di halaman ini. Bila memiliki lebih dari satu anak, ketuk nama anak untuk berganti tampilan.</p>
                </div>

                <div class="rounded-2xl bg-sky-50/60 p-3.5">
                    <p class="font-semibold text-slate-700"><i class="fa-solid fa-chart-column mr-1.5 text-sky-600"></i>Nilai,
                        Tugas &amp; Transkrip</p>
                    <p class="mt-1">Nilai yang tampil hanya nilai yang sudah diterbitkan guru. Buka menu Nilai Terbaru untuk
                        memfilter semester dan mata pelajaran, menu Tugas Harian untuk melihat tenggat tugas, dan menu
                        Transkrip Nilai untuk melihat atau mengunduh dokumen PDF yang sudah terbit.</p>
                </div>

                <div class="rounded-2xl bg-amber-50/60 p-3.5">
                    <p class="font-semibold text-slate-700"><i class="fa-solid fa-bullhorn mr-1.5 text-amber-600"></i>Pengumuman
                        &amp; Notifikasi</p>
                    <p class="mt-1">Pengumuman ditampilkan sesuai jenjang dan kelas anak. Ikon lonceng di Beranda dan tab
                        Notifikasi menampilkan pemberitahuan yang sama: pengumuman baru, nilai baru terbit, catatan guru
                        baru, dan transkrip baru terbit.</p>
                </div>

                <div class="rounded-2xl bg-rose-50/60 p-3.5">
                    <p class="font-semibold text-slate-700"><i class="fa-solid fa-calendar-days mr-1.5 text-rose-500"></i>Jadwal
                        Kelas</p>
                    <p class="mt-1">Jadwal kelas tersedia dalam bentuk PDF untuk tahun ajaran aktif sesuai kelas anak. Ketuk
                        Lihat untuk pratinjau atau Unduh untuk menyimpan berkas.</p>
                </div>
            </div>
        </section>

        <section class="rounded-3xl border border-emerald-900/5 bg-white p-4 shadow-sm">
            <h2 class="text-base font-bold text-emerald-900">Butuh Bantuan Lain?</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                Bila data anak belum tertaut, data terasa tidak sesuai, atau Anda mengalami kendala saat masuk, silakan
                hubungi admin jenjang atau sekretariat Yayasan Babul Hasanah.
            </p>
        </section>
    </div>
@endsection
