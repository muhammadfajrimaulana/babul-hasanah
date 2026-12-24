<?php

namespace App\Http\Controllers\Guru;

use App\Models\JadwalPelajaran;
use App\Support\Akademik;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pengelolaan jadwal mengajar milik guru pada jenjangnya.
 *
 * Guru hanya dapat membuat, mengubah, dan menghapus jadwal yang tertaut ke
 * data gurunya sendiri. Bentrok jam kelas maupun bentrok jam guru dicegah.
 */
class JadwalController extends BaseGuruController
{
    public function index(Request $request)
    {
        $this->modul($request, 'guru.jadwal');

        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! $this->jadwalSiap()) {
            return view('dashboard.guru.belum-siap', [
                'judul' => 'Jadwal Kelas',
                'keterangan' => 'Tabel jadwal_pelajaran belum tersedia. Jalankan migrasi terlebih dahulu.',
            ]);
        }

        $filter = $this->filter($request);

        $daftarJadwal = JadwalPelajaran::query()
            ->with('mataPelajaran')
            ->where('guru_id', $guru->id)
            ->where('jenjang', $slug)
            ->where('tahun_ajaran', $filter['tahun'])
            ->where('semester', $filter['semester'])
            ->when($filter['hari'] !== '', fn ($q) => $q->where('hari', $filter['hari']))
            ->get();

        $urutanHari = array_flip(JadwalPelajaran::HARI);

        $daftarJadwal = $daftarJadwal
            ->sortBy(fn (JadwalPelajaran $j) => sprintf(
                '%d %s %03d',
                $urutanHari[$j->hari] ?? 99,
                (string) $j->jam_mulai,
                (int) $j->urutan
            ))
            ->values();

        $perHari = $daftarJadwal->groupBy('hari');

        $daftarKelas = $this->semuaKelas($request);

        return view('dashboard.guru.jadwal.index', [
            'guru' => $guru,
            'jenjangSlug' => $slug,
            'jenjangInfo' => $this->jenjangInfo($request),
            'filter' => $filter,
            'daftarJadwal' => $daftarJadwal,
            'perHari' => $perHari,
            'daftarHari' => JadwalPelajaran::HARI,
            'daftarKelas' => $daftarKelas,
            'jumlahKelas' => $daftarKelas->count(),
        ]);
    }

    public function create(Request $request)
    {
        $this->modul($request, 'guru.jadwal');
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! $this->jadwalSiap()) {
            return redirect()->route('guru.jadwal.index')
                ->with('error', 'Tabel jadwal pelajaran belum tersedia.');
        }

        $filter = $this->filter($request);

        return view('dashboard.guru.jadwal.form', $this->dataForm($request, null, $filter));
    }

    public function store(Request $request)
    {
        $this->modul($request, 'guru.jadwal');
        $guru = $this->guruAktif($request);
        $this->jenjang($request);

        if (! $this->jadwalSiap()) {
            return back()->with('error', 'Tabel jadwal pelajaran belum tersedia.');
        }

        $data = $this->validasi($request, null);

        if ($bentrok = $this->bentrok($data, $guru->id, null)) {
            throw ValidationException::withMessages(['jam_mulai' => $bentrok]);
        }

        $data['guru_id'] = $guru->id;
        $data['created_by'] = $request->user()->id;

        $jadwal = JadwalPelajaran::create($data);

        CatatanAktivitas::catat('jadwal_guru_dibuat', $jadwal, $this->ringkasan($jadwal));

        return redirect()
            ->route('guru.jadwal.index', $this->queryIndex($jadwal))
            ->with('success', 'Jadwal mengajar berhasil ditambahkan.');
    }

    public function edit(Request $request, JadwalPelajaran $jadwal)
    {
        $this->modul($request, 'guru.jadwal');
        $guru = $this->guruAktif($request);
        $this->pastikanJadwal($request, $jadwal, $guru);

        if (! $this->jadwalSiap()) {
            return redirect()->route('guru.jadwal.index')
                ->with('error', 'Tabel jadwal pelajaran belum tersedia.');
        }

        return view('dashboard.guru.jadwal.form', $this->dataForm($request, $jadwal, [
            'tahun' => (string) $jadwal->tahun_ajaran,
            'semester' => (string) $jadwal->semester,
            'hari' => (string) $jadwal->hari,
        ]));
    }

    public function update(Request $request, JadwalPelajaran $jadwal)
    {
        $this->modul($request, 'guru.jadwal');
        $guru = $this->guruAktif($request);
        $this->pastikanJadwal($request, $jadwal, $guru);

        if (! $this->jadwalSiap()) {
            return back()->with('error', 'Tabel jadwal pelajaran belum tersedia.');
        }

        $data = $this->validasi($request, $jadwal);

        if ($bentrok = $this->bentrok($data, $guru->id, $jadwal->id)) {
            throw ValidationException::withMessages(['jam_mulai' => $bentrok]);
        }

        $data['guru_id'] = $guru->id;

        $jadwal->update($data);

        CatatanAktivitas::catat('jadwal_guru_diubah', $jadwal, $this->ringkasan($jadwal));

        return redirect()
            ->route('guru.jadwal.index', $this->queryIndex($jadwal))
            ->with('success', 'Jadwal mengajar berhasil diperbarui.');
    }

    public function destroy(Request $request, JadwalPelajaran $jadwal)
    {
        $this->modul($request, 'guru.jadwal');
        $guru = $this->guruAktif($request);
        $this->pastikanJadwal($request, $jadwal, $guru);

        $query = $this->queryIndex($jadwal);
        $ringkasan = $this->ringkasan($jadwal);
        $jadwal->delete();

        CatatanAktivitas::catat('jadwal_guru_dihapus', null, $ringkasan);

        return redirect()
            ->route('guru.jadwal.index', $query)
            ->with('success', 'Jadwal mengajar berhasil dihapus.');
    }

    /* ============================================================ Helper */

    private function filter(Request $request): array
    {
        $tahunPilihan = Akademik::tahunAjaranPilihan();
        $tahun = trim((string) $request->input('tahun_ajaran', ''));

        if ($tahun === '' || ! in_array($tahun, $tahunPilihan, true)) {
            $tahun = Akademik::tahunAjaranAktif();
        }

        $semester = strtolower(trim((string) $request->input('semester', '')));

        if (! array_key_exists($semester, Akademik::SEMESTER)) {
            $semester = Akademik::semesterSekarang();
        }

        $hari = trim((string) $request->input('hari', ''));
        if ($hari !== '' && ! in_array($hari, JadwalPelajaran::HARI, true)) {
            $hari = '';
        }

        return [
            'tahun' => $tahun,
            'semester' => $semester,
            'hari' => $hari,
            'tahun_pilihan' => $tahunPilihan,
        ];
    }

    private function dataForm(Request $request, ?JadwalPelajaran $jadwal, array $filter): array
    {
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);
        $user = $request->user();

        $daftarMapel = Akademik::mapelQuery($user, $slug)
            ->where('aktif', true)
            ->orderBy('nama')
            ->get(['id', 'nama', 'kode']);

        $kelasPerTahun = [];
        foreach (Akademik::tahunAjaranPilihan() as $tahun) {
            $kelasPerTahun[$tahun] = $this->kelasJenjang($request, $tahun)->all();
        }

        return [
            'guru' => $guru,
            'jenjangSlug' => $slug,
            'jenjangInfo' => $this->jenjangInfo($request),
            'item' => $jadwal,
            'daftarMapel' => $daftarMapel,
            'daftarKelas' => $this->semuaKelas($request),
            'kelasPerTahun' => $kelasPerTahun,
            'daftarHari' => JadwalPelajaran::HARI,
            'filter' => $filter,
            'tahunPilihan' => Akademik::tahunAjaranPilihan(),
        ];
    }

    private function semuaKelas(Request $request): Collection
    {
        $kelas = collect();
        foreach (Akademik::tahunAjaranPilihan() as $tahun) {
            $kelas = $kelas->merge($this->kelasJenjang($request, $tahun));
        }

        return $kelas
            ->map(fn ($nama) => trim((string) $nama))
            ->filter()
            ->unique()
            ->sort(fn ($a, $b) => strnatcasecmp($a, $b))
            ->values();
    }

    private function pastikanJadwal(Request $request, JadwalPelajaran $jadwal, $guru): void
    {
        $slug = $this->jenjang($request);

        abort_unless(
            (int) $jadwal->guru_id === (int) $guru->id,
            403,
            'Jadwal ini bukan milik Anda.'
        );

        abort_unless(
            Jenjang::normalisasi($jadwal->jenjang) === $slug,
            403,
            'Jadwal ini berada di luar jenjang yang Anda tangani.'
        );
    }

    private function validasi(Request $request, ?JadwalPelajaran $jadwal): array
    {
        $slug = $this->jenjang($request);
        $user = $request->user();

        $data = $request->validate([
            'kelas' => ['required', 'string', 'max:50'],
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
            'hari' => ['required', Rule::in(JadwalPelajaran::HARI)],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i'],
            'mata_pelajaran_id' => ['required', 'integer'],
            'ruang' => ['nullable', 'string', 'max:50'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:99'],
        ], [
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2025/2026.',
            'jam_mulai.date_format' => 'Format jam mulai harus HH:MM.',
            'jam_selesai.date_format' => 'Format jam selesai harus HH:MM.',
        ]);

        if (strcmp((string) $data['jam_selesai'], (string) $data['jam_mulai']) <= 0) {
            throw ValidationException::withMessages([
                'jam_selesai' => 'Jam selesai harus lebih lambat dari jam mulai.',
            ]);
        }

        $mapelOk = Akademik::mapelQuery($user, $slug)
            ->where('aktif', true)
            ->where('id', (int) $data['mata_pelajaran_id'])
            ->exists();

        abort_unless($mapelOk, 403, 'Mata pelajaran ini berada di luar jenjang yang Anda tangani.');

        $kelasDipilih = trim((string) $data['kelas']);
        $kelasValid = $this->kelasJenjang($request, (string) $data['tahun_ajaran']);

        if ($jadwal) {
            $kelasValid = $kelasValid->push(trim((string) $jadwal->kelas));
        }

        if ($kelasDipilih === '' || ! $kelasValid->contains($kelasDipilih)) {
            throw ValidationException::withMessages([
                'kelas' => 'Kelas '.$kelasDipilih.' belum terdaftar di jenjang '
                    .Jenjang::label($slug).' untuk tahun ajaran '.$data['tahun_ajaran'].'.',
            ]);
        }

        return [
            'jenjang' => $slug,
            'kelas' => $kelasDipilih,
            'tahun_ajaran' => $data['tahun_ajaran'],
            'semester' => $data['semester'],
            'hari' => $data['hari'],
            'jam_mulai' => $data['jam_mulai'].':00',
            'jam_selesai' => $data['jam_selesai'].':00',
            'mata_pelajaran_id' => (int) $data['mata_pelajaran_id'],
            'ruang' => trim((string) ($data['ruang'] ?? '')) ?: null,
            'urutan' => (int) ($data['urutan'] ?? 0),
        ];
    }

    private function bentrok(array $data, int $guruId, ?int $ignoreId): ?string
    {
        $dasar = JadwalPelajaran::query()
            ->where('jenjang', $data['jenjang'])
            ->where('kelas', $data['kelas'])
            ->where('tahun_ajaran', $data['tahun_ajaran'])
            ->where('semester', $data['semester'])
            ->where('hari', $data['hari'])
            ->where('jam_mulai', '<', $data['jam_selesai'])
            ->where('jam_selesai', '>', $data['jam_mulai'])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId));

        if ($dasar->exists()) {
            return 'Kelas ini sudah memiliki jadwal pada jam tersebut. Pilih jam lain atau ubah jadwal yang sudah ada.';
        }

        $guruBentrok = JadwalPelajaran::query()
            ->where('guru_id', $guruId)
            ->where('tahun_ajaran', $data['tahun_ajaran'])
            ->where('semester', $data['semester'])
            ->where('hari', $data['hari'])
            ->where('jam_mulai', '<', $data['jam_selesai'])
            ->where('jam_selesai', '>', $data['jam_mulai'])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($guruBentrok) {
            return 'Anda sudah memiliki jadwal mengajar lain pada jam tersebut. Pilih jam lain.';
        }

        return null;
    }

    private function ringkasan(JadwalPelajaran $jadwal): array
    {
        return [
            'jenjang' => $jadwal->jenjang,
            'kelas' => $jadwal->kelas,
            'hari' => $jadwal->hari,
            'jam' => $jadwal->labelWaktu(),
            'mata_pelajaran_id' => $jadwal->mata_pelajaran_id,
        ];
    }

    private function queryIndex(JadwalPelajaran $jadwal): array
    {
        return [
            'tahun_ajaran' => $jadwal->tahun_ajaran,
            'semester' => $jadwal->semester,
        ];
    }
}
