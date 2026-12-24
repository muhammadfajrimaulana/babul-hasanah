<?php

namespace App\Http\Controllers\Guru;

use App\Models\AbsensiMengajarGuru;
use App\Models\JadwalPelajaran;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Absensi mengajar guru berbasis bukti.
 *
 * Alur:
 * 1. Guru absen masuk dalam jendela waktu (20 menit sebelum jam mulai s.d.
 *    jadwal berakhir) + unggah foto bukti mengajar.
 * 2. Guru mengajar; absen selesai baru dibuka setelah durasi minimum tercapai.
 * 3. Saat absen selesai guru mengisi materi yang diajarkan dan jumlah santri
 *    hadir. Sistem mencatat durasi mengajar aktual.
 * 4. Admin jenjang memeriksa bukti lalu menyetujui / menolak. Absensi yang
 *    buktinya belum lengkap tidak dapat disetujui.
 */
class AbsensiController extends BaseGuruController
{
    public function index(Request $request)
    {
        $this->modul($request, 'guru.absensi');

        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! AbsensiMengajarGuru::siap()) {
            return view('dashboard.guru.belum-siap', [
                'judul' => 'Absensi Mengajar',
                'keterangan' => 'Tabel absensi_mengajar_guru belum tersedia. Jalankan migrasi terlebih dahulu.',
            ]);
        }

        $hari = $this->hariIni();
        $user = $request->user();
        $jadwalHariIni = collect();

        if ($this->jadwalSiap()) {
            $nilaiJenjang = Akses::nilaiJenjangDb($user, JadwalPelajaran::class, 'jenjang')
                ?: ['__tidak_ada__'];

            $jadwalHariIni = JadwalPelajaran::query()
                ->with('mataPelajaran')
                ->where('guru_id', $guru->id)
                ->whereIn('jenjang', $nilaiJenjang)
                ->where('hari', $hari)
                ->where('tahun_ajaran', Akademik::tahunAjaranSekarang())
                ->where('semester', Akademik::semesterSekarang())
                ->orderBy('jam_mulai')
                ->orderBy('urutan')
                ->get();
        }

        $absensiHariIni = AbsensiMengajarGuru::query()
            ->with('verifikator')
            ->where('guru_id', $guru->id)
            ->whereDate('tanggal', today()->toDateString())
            ->get()
            ->keyBy('jadwal_pelajaran_id');

        // Informasi jendela absen masuk & durasi minimum per jadwal.
        $infoJadwal = [];
        foreach ($jadwalHariIni as $jadwal) {
            $absensi = $absensiHariIni->get($jadwal->id);

            $infoJadwal[$jadwal->id] = [
                'masuk' => AbsensiMengajarGuru::infoMasuk($jadwal),
                'selesai' => $absensi
                    && in_array($absensi->status, ['hadir', 'terlambat'], true)
                    && ! $absensi->jam_selesai
                        ? $absensi->infoSelesai($jadwal)
                        : null,
                'durasi_minimal' => AbsensiMengajarGuru::durasiMinimal($jadwal),
                'jendela' => AbsensiMengajarGuru::jendelaMasuk($jadwal),
            ];
        }

        $riwayat = AbsensiMengajarGuru::query()
            ->with(['jadwalPelajaran.mataPelajaran', 'verifikator'])
            ->where('guru_id', $guru->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $base = AbsensiMengajarGuru::query()->where('guru_id', $guru->id);

        $stats = [
            'total' => (clone $base)->count(),
            'hadir' => (clone $base)->where('status', 'hadir')->count(),
            'terlambat' => (clone $base)->where('status', 'terlambat')->count(),
            'izin_sakit' => (clone $base)->whereIn('status', ['izin', 'sakit'])->count(),
            'menunggu' => (clone $base)->where('status_verifikasi', 'menunggu')->count(),
            'ditolak' => (clone $base)->where('status_verifikasi', 'ditolak')->count(),
        ];

        return view('dashboard.guru.absensi.index', [
            'guru' => $guru,
            'jenjangSlug' => $slug,
            'jenjangInfo' => $this->jenjangInfo($request),
            'hari' => $hari,
            'tanggal' => today(),
            'jadwalHariIni' => $jadwalHariIni,
            'absensiHariIni' => $absensiHariIni,
            'infoJadwal' => $infoJadwal,
            'siapBukti' => AbsensiMengajarGuru::siapBukti(),
            'riwayat' => $riwayat,
            'stats' => $stats,
        ]);
    }

    public function masuk(Request $request, JadwalPelajaran $jadwal)
    {
        $this->modul($request, 'guru.absensi');
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! AbsensiMengajarGuru::siap()) {
            return back()->with('error', 'Tabel absensi mengajar belum tersedia.');
        }

        $this->pastikanJadwalHariIni($request, $jadwal, $guru, $slug);

        $tanggal = today()->toDateString();
        $existing = AbsensiMengajarGuru::query()
            ->where('jadwal_pelajaran_id', $jadwal->id)
            ->whereDate('tanggal', $tanggal)
            ->first();

        if ($existing) {
            if (in_array($existing->status, ['izin', 'sakit'], true)) {
                return back()->with('error', 'Jadwal ini sudah ditandai '.$existing->labelStatus().'.');
            }

            return back()->with('error', 'Absensi masuk untuk jadwal ini sudah tercatat.');
        }

        $infoMasuk = AbsensiMengajarGuru::infoMasuk($jadwal);
        if (! $infoMasuk['boleh']) {
            return back()->with('error', (string) $infoMasuk['pesan']);
        }

        $siapBukti = AbsensiMengajarGuru::siapBukti();

        $rules = [
            'catatan' => ['nullable', 'string', 'max:500'],
        ];

        if ($siapBukti) {
            $rules['bukti_foto'] = [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:'.AbsensiMengajarGuru::FOTO_MAKS_KB,
            ];
        }

        $data = $request->validate($rules, [
            'bukti_foto.required' => 'Unggah foto bukti mengajar terlebih dahulu.',
            'bukti_foto.image' => 'Foto bukti harus berupa gambar.',
            'bukti_foto.mimes' => 'Foto bukti harus berformat JPG, PNG, atau WEBP.',
            'bukti_foto.max' => 'Ukuran foto bukti maksimal '
                .number_format(AbsensiMengajarGuru::FOTO_MAKS_KB / 1024, 0).' MB.',
        ]);

        $pathFoto = null;

        if ($siapBukti) {
            try {
                $pathFoto = $request->file('bukti_foto')->store('absensi-guru/'.$guru->id, 'public');
            } catch (\Throwable $e) {
                return back()->withInput()->with('error', 'Gagal menyimpan foto bukti. Silakan coba lagi.');
            }
        }

        [$status, $menit] = $this->statusMasuk($jadwal);

        $simpan = [
            'jadwal_pelajaran_id' => $jadwal->id,
            'guru_id' => $guru->id,
            'tanggal' => $tanggal,
            'status' => $status,
            'status_verifikasi' => 'menunggu',
            'jam_masuk' => now()->format('H:i:s'),
            'menit_terlambat' => $menit,
            'catatan' => filled($data['catatan'] ?? null) ? trim((string) $data['catatan']) : null,
            'sumber_input' => 'guru',
        ];

        if ($siapBukti) {
            $simpan['bukti_foto'] = $pathFoto;
        }

        try {
            $absensi = AbsensiMengajarGuru::create($simpan);
        } catch (\Throwable $e) {
            if ($pathFoto) {
                Storage::disk('public')->delete($pathFoto);
            }

            throw $e;
        }

        CatatanAktivitas::catat('absensi_guru_masuk', $absensi, [
            'guru_id' => $guru->id,
            'jadwal_pelajaran_id' => $jadwal->id,
            'tanggal' => $tanggal,
            'status' => $status,
            'menit_terlambat' => $menit,
            'ada_foto' => filled($pathFoto),
        ]);

        $pesan = 'Absensi masuk tercatat: '.$absensi->labelStatus();
        $pesan .= $menit ? " ({$menit} menit terlambat)." : '.';
        $pesan .= ' Setelah selesai mengajar, lakukan Absen Selesai dan isi laporan materi.';

        return back()->with('success', $pesan);
    }

    public function selesai(Request $request, JadwalPelajaran $jadwal)
    {
        $this->modul($request, 'guru.absensi');
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! AbsensiMengajarGuru::siap()) {
            return back()->with('error', 'Tabel absensi mengajar belum tersedia.');
        }

        $this->pastikanJadwalHariIni($request, $jadwal, $guru, $slug);

        $existing = AbsensiMengajarGuru::query()
            ->where('jadwal_pelajaran_id', $jadwal->id)
            ->whereDate('tanggal', today()->toDateString())
            ->first();

        if (! $existing) {
            return back()->with('error', 'Catat absen masuk terlebih dahulu sebelum absen selesai.');
        }

        if (! in_array($existing->status, ['hadir', 'terlambat'], true)) {
            return back()->with('error', 'Hanya absensi hadir atau terlambat yang dapat dicatat selesai mengajar.');
        }

        if ($existing->jam_selesai) {
            return back()->with('error', 'Absen selesai untuk jadwal ini sudah tercatat.');
        }

        $infoSelesai = $existing->infoSelesai($jadwal);
        if (! $infoSelesai['boleh']) {
            return back()->with('error', (string) $infoSelesai['pesan']);
        }

        $siapBukti = AbsensiMengajarGuru::siapBukti();
        $rules = [];

        if ($siapBukti) {
            $rules['materi'] = ['required', 'string', 'max:1000'];
            $rules['jumlah_santri_hadir'] = ['required', 'integer', 'min:0', 'max:200'];
        }

        $data = $request->validate($rules, [
            'materi.required' => 'Tuliskan materi yang diajarkan.',
            'materi.max' => 'Materi maksimal 1000 karakter.',
            'jumlah_santri_hadir.required' => 'Isi jumlah santri yang hadir.',
            'jumlah_santri_hadir.integer' => 'Jumlah santri hadir harus berupa angka.',
            'jumlah_santri_hadir.min' => 'Jumlah santri hadir tidak boleh negatif.',
            'jumlah_santri_hadir.max' => 'Jumlah santri hadir maksimal 200.',
        ]);

        $selesaiPada = now();
        $mulai = $existing->waktuMasuk($jadwal);
        $durasi = $mulai
            ? max(0, (int) floor($mulai->diffInMinutes($selesaiPada, false)))
            : 0;

        $update = [
            'jam_selesai' => $selesaiPada->format('H:i:s'),
        ];

        if ($siapBukti) {
            $update['materi'] = trim((string) $data['materi']);
            $update['jumlah_santri_hadir'] = (int) $data['jumlah_santri_hadir'];
            $update['durasi_menit'] = $durasi;
        }

        // Bila sebelumnya ditolak, pengajuan ulang setelah selesai mengajar.
        if ($existing->status_verifikasi === 'ditolak') {
            $update['status_verifikasi'] = 'menunggu';
            $update['catatan_verifikasi'] = null;
            $update['diverifikasi_oleh'] = null;
            $update['diverifikasi_pada'] = null;
        }

        $existing->update($update);

        CatatanAktivitas::catat('absensi_guru_selesai', $existing, [
            'guru_id' => $guru->id,
            'jadwal_pelajaran_id' => $jadwal->id,
            'tanggal' => $existing->tanggal?->toDateString(),
            'jam_selesai' => $existing->jam_selesai,
            'durasi_menit' => $durasi,
            'materi' => $update['materi'] ?? null,
            'jumlah_santri_hadir' => $update['jumlah_santri_hadir'] ?? null,
        ]);

        $pesan = 'Absensi selesai tercatat. Durasi mengajar '.$durasi.' menit.';

        if ($siapBukti) {
            $pesan .= ' Materi dan jumlah santri hadir tersimpan.';
        }

        $pesan .= ' Menunggu verifikasi admin jenjang.';

        return back()->with('success', $pesan);
    }

    /**
     * Perbaiki bukti absensi yang ditolak admin jenjang, lalu ajukan ulang.
     */
    public function perbarui(Request $request, JadwalPelajaran $jadwal)
    {
        $this->modul($request, 'guru.absensi');
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! AbsensiMengajarGuru::siap()) {
            return back()->with('error', 'Tabel absensi mengajar belum tersedia.');
        }

        $this->pastikanJadwalHariIni($request, $jadwal, $guru, $slug);

        $existing = AbsensiMengajarGuru::query()
            ->where('jadwal_pelajaran_id', $jadwal->id)
            ->whereDate('tanggal', today()->toDateString())
            ->first();

        if (! $existing) {
            return back()->with('error', 'Belum ada absensi untuk jadwal ini.');
        }

        if (! in_array($existing->status, ['hadir', 'terlambat'], true)) {
            return back()->with('error', 'Hanya absensi hadir atau terlambat yang dapat diperbaiki.');
        }

        if ($existing->status_verifikasi !== 'ditolak') {
            return back()->with('error', 'Hanya absensi yang ditolak yang dapat diperbaiki.');
        }

        if (! AbsensiMengajarGuru::siapBukti()) {
            return back()->with('error', 'Fitur bukti absensi belum tersedia.');
        }

        $aturanFoto = [
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:'.AbsensiMengajarGuru::FOTO_MAKS_KB,
        ];

        $rules = [
            'bukti_foto' => array_merge(
                [blank($existing->bukti_foto) ? 'required' : 'nullable'],
                $aturanFoto
            ),
        ];

        if (filled($existing->jam_selesai)) {
            $rules['materi'] = ['required', 'string', 'max:1000'];
            $rules['jumlah_santri_hadir'] = ['required', 'integer', 'min:0', 'max:200'];
        }

        $data = $request->validate($rules, [
            'bukti_foto.required' => 'Unggah foto bukti mengajar terlebih dahulu.',
            'bukti_foto.image' => 'Foto bukti harus berupa gambar.',
            'bukti_foto.mimes' => 'Foto bukti harus berformat JPG, PNG, atau WEBP.',
            'bukti_foto.max' => 'Ukuran foto bukti maksimal '
                .number_format(AbsensiMengajarGuru::FOTO_MAKS_KB / 1024, 0).' MB.',
            'materi.required' => 'Tuliskan materi yang diajarkan.',
            'materi.max' => 'Materi maksimal 1000 karakter.',
            'jumlah_santri_hadir.required' => 'Isi jumlah santri yang hadir.',
            'jumlah_santri_hadir.integer' => 'Jumlah santri hadir harus berupa angka.',
            'jumlah_santri_hadir.min' => 'Jumlah santri hadir tidak boleh negatif.',
            'jumlah_santri_hadir.max' => 'Jumlah santri hadir maksimal 200.',
        ]);

        $update = [];
        $pathLama = $existing->bukti_foto;
        $pathBaru = null;

        if ($request->hasFile('bukti_foto')) {
            try {
                $pathBaru = $request->file('bukti_foto')->store('absensi-guru/'.$guru->id, 'public');
            } catch (\Throwable $e) {
                return back()->withInput()->with('error', 'Gagal menyimpan foto bukti. Silakan coba lagi.');
            }

            $update['bukti_foto'] = $pathBaru;
        }

        if (filled($existing->jam_selesai)) {
            $update['materi'] = trim((string) $data['materi']);
            $update['jumlah_santri_hadir'] = (int) $data['jumlah_santri_hadir'];
        }

        $update['status_verifikasi'] = 'menunggu';
        $update['catatan_verifikasi'] = null;
        $update['diverifikasi_oleh'] = null;
        $update['diverifikasi_pada'] = null;

        $existing->update($update);

        if (filled($pathLama) && $pathBaru && $pathLama !== $pathBaru) {
            try {
                Storage::disk('public')->delete((string) $pathLama);
            } catch (\Throwable $e) {
                // Foto lama gagal dihapus tidak menghalangi pengajuan ulang.
            }
        }

        CatatanAktivitas::catat('absensi_guru_diperbarui', $existing, [
            'guru_id' => $guru->id,
            'jadwal_pelajaran_id' => $jadwal->id,
            'tanggal' => $existing->tanggal?->toDateString(),
            'foto_diganti' => $pathBaru !== null,
        ]);

        return back()->with(
            'success',
            'Bukti absensi diperbarui dan diajukan ulang untuk diverifikasi admin jenjang.'
        );
    }

    public function izin(Request $request, JadwalPelajaran $jadwal)
    {
        $this->modul($request, 'guru.absensi');
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! AbsensiMengajarGuru::siap()) {
            return back()->with('error', 'Tabel absensi mengajar belum tersedia.');
        }

        $this->pastikanJadwalHariIni($request, $jadwal, $guru, $slug);

        $data = $request->validate([
            'status' => ['required', Rule::in(['izin', 'sakit'])],
            'catatan' => ['required', 'string', 'max:500'],
        ], [
            'status.required' => 'Pilih status izin atau sakit.',
            'status.in' => 'Status tidak dikenal.',
            'catatan.required' => 'Tuliskan alasan izin atau sakit.',
        ]);

        $tanggal = today()->toDateString();
        $existing = AbsensiMengajarGuru::query()
            ->where('jadwal_pelajaran_id', $jadwal->id)
            ->whereDate('tanggal', $tanggal)
            ->first();

        if ($existing) {
            return back()->with('error', 'Absensi untuk jadwal ini sudah tercatat.');
        }

        $absensi = AbsensiMengajarGuru::create([
            'jadwal_pelajaran_id' => $jadwal->id,
            'guru_id' => $guru->id,
            'tanggal' => $tanggal,
            'status' => $data['status'],
            'status_verifikasi' => 'menunggu',
            'jam_masuk' => null,
            'menit_terlambat' => null,
            'catatan' => trim((string) $data['catatan']),
            'sumber_input' => 'guru',
        ]);

        CatatanAktivitas::catat('absensi_guru_izin', $absensi, [
            'guru_id' => $guru->id,
            'jadwal_pelajaran_id' => $jadwal->id,
            'tanggal' => $tanggal,
            'status' => $data['status'],
            'catatan' => $absensi->catatan,
        ]);

        return back()->with('success', 'Keterangan '.$absensi->labelStatus().' berhasil dicatat dan menunggu verifikasi.');
    }

    private function pastikanJadwalHariIni(Request $request, JadwalPelajaran $jadwal, $guru, string $slug): void
    {
        abort_unless((int) $jadwal->guru_id === (int) $guru->id, 403, 'Jadwal ini bukan milik Anda.');
        abort_unless(Jenjang::normalisasi($jadwal->jenjang) === $slug, 403, 'Jadwal ini berada di luar jenjang Anda.');
        abort_unless($jadwal->hari === $this->hariIni(), 403, 'Absensi hanya dapat dilakukan pada jadwal hari ini.');
        abort_unless(
            (string) $jadwal->tahun_ajaran === Akademik::tahunAjaranSekarang()
                && (string) $jadwal->semester === Akademik::semesterSekarang(),
            403,
            'Jadwal ini bukan jadwal semester aktif.'
        );
    }

    /**
     * Tentukan status kehadiran otomatis: hadir bila belum melewati jam mulai,
     * terlambat beserta menit keterlambatan bila sudah melewati jam mulai.
     *
     * @return array{0: string, 1: int|null}
     */
    private function statusMasuk(JadwalPelajaran $jadwal): array
    {
        if (blank($jadwal->jam_mulai)) {
            return ['hadir', null];
        }

        try {
            $mulai = Carbon::parse(today()->toDateString().' '.$jadwal->jam_mulai);
        } catch (\Throwable $e) {
            return ['hadir', null];
        }

        $selisih = $mulai->diffInMinutes(now(), false);
        $menit = $selisih > 0 ? (int) ceil($selisih) : 0;

        if ($menit > 0) {
            return ['terlambat', $menit];
        }

        return ['hadir', null];
    }
}
