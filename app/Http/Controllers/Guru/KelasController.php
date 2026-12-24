<?php

namespace App\Http\Controllers\Guru;

use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pengelolaan kelas pada jenjang guru.
 *
 * Guru hanya dapat mengelola kelas yang berada pada jenjangnya. Kelas yang
 * masih berisi santri atau dipakai jadwal tidak dapat dihapus/diubah namanya.
 */
class KelasController extends BaseGuruController
{
    public function index(Request $request)
    {
        $this->modul($request, 'guru.kelas');

        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);
        $user = $request->user();

        if (! Kelas::siap()) {
            return view('dashboard.guru.belum-siap', [
                'judul' => 'Kelola Kelas',
                'keterangan' => 'Tabel kelas belum tersedia. Jalankan migrasi terlebih dahulu.',
            ]);
        }

        $tahunPilihan = Akademik::tahunAjaranPilihan();
        $tahun = trim((string) $request->input('tahun_ajaran', ''));
        if ($tahun === '' || ! in_array($tahun, $tahunPilihan, true)) {
            $tahun = Akademik::tahunAjaranAktif();
        }

        $nilaiJenjang = Akses::nilaiJenjangDb($user, Kelas::class, 'jenjang') ?: [$slug];

        $daftarKelas = Kelas::query()
            ->with('waliKelas')
            ->withCount('santri')
            ->whereIn('jenjang', $nilaiJenjang)
            ->where('tahun_ajaran', $tahun)
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $kapasitas = Jenjang::kapasitasKelas($slug);

        $kelasData = $daftarKelas->map(function (Kelas $kelas) use ($kapasitas) {
            $jumlah = (int) ($kelas->santri_count ?? 0);

            return [
                'model' => $kelas,
                'id' => $kelas->id,
                'nama' => $kelas->nama,
                'tingkat' => $kelas->tingkat,
                'tahun_ajaran' => $kelas->tahun_ajaran,
                'wali_nama' => $kelas->waliKelas?->nama ?? 'Belum ditentukan',
                'santri_count' => $jumlah,
                'kapasitas' => $kapasitas,
                'persen' => $kapasitas > 0 ? min(100, (int) round(($jumlah / $kapasitas) * 100)) : 0,
                'aktif' => (bool) $kelas->aktif,
            ];
        });

        $daftarGuru = $this->daftarGuruJenjang($request);

        $stats = [
            'total' => $kelasData->count(),
            'aktif' => $kelasData->where('aktif', true)->count(),
            'santri' => $kelasData->sum('santri_count'),
            'kosong' => $kelasData->where('santri_count', 0)->count(),
        ];

        return view('dashboard.guru.kelas.index', [
            'guru' => $guru,
            'jenjangSlug' => $slug,
            'jenjangInfo' => $this->jenjangInfo($request),
            'tahun' => $tahun,
            'tahunPilihan' => $tahunPilihan,
            'kelasData' => $kelasData,
            'daftarGuru' => $daftarGuru,
            'kapasitas' => $kapasitas,
            'stats' => $stats,
        ]);
    }

    public function store(Request $request)
    {
        $this->modul($request, 'guru.kelas');
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);

        if (! Kelas::siap()) {
            return back()->with('error', 'Tabel kelas belum tersedia.');
        }

        $data = $this->validasi($request);

        if ($this->namaSudahAda($slug, $data['tahun_ajaran'], $data['nama'])) {
            return back()->withInput()->with(
                'error',
                'Kelas '.$data['nama'].' sudah ada di jenjang ini untuk tahun ajaran '.$data['tahun_ajaran'].'.'
            );
        }

        $kelas = Kelas::create([
            'jenjang' => $slug,
            'nama' => $data['nama'],
            'tingkat' => $data['tingkat'] ?? null,
            'tahun_ajaran' => $data['tahun_ajaran'],
            'wali_kelas_id' => $data['wali_kelas_id'] ?? null,
            'aktif' => true,
        ]);

        CatatanAktivitas::catat('kelas_guru_dibuat', $kelas, [
            'guru_id' => $guru->id,
            'jenjang' => $kelas->jenjang,
            'nama' => $kelas->nama,
        ]);

        return back()->with('success', 'Kelas '.$kelas->nama.' berhasil ditambahkan.');
    }

    public function update(Request $request, Kelas $kelas)
    {
        $this->modul($request, 'guru.kelas');
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);
        $this->pastikanKelas($kelas, $slug);

        if (! Kelas::siap()) {
            return back()->with('error', 'Tabel kelas belum tersedia.');
        }

        $data = $this->validasi($request);
        $punyaSantri = $kelas->santri()->exists();

        if ($punyaSantri
            && ((string) $kelas->nama !== $data['nama'] || (string) $kelas->tahun_ajaran !== $data['tahun_ajaran'])
        ) {
            return back()->withInput()->with(
                'error',
                'Kelas masih memiliki santri. Nama dan tahun ajaran kelas tidak dapat diubah.'
            );
        }

        if ($this->namaSudahAda($slug, $data['tahun_ajaran'], $data['nama'], $kelas->id)) {
            return back()->withInput()->with(
                'error',
                'Kelas '.$data['nama'].' sudah ada di jenjang ini untuk tahun ajaran '.$data['tahun_ajaran'].'.'
            );
        }

        $kelas->update([
            'tingkat' => $data['tingkat'] ?? null,
            'tahun_ajaran' => $data['tahun_ajaran'],
            'nama' => $data['nama'],
            'wali_kelas_id' => $data['wali_kelas_id'] ?? null,
        ]);

        CatatanAktivitas::catat('kelas_guru_diubah', $kelas, [
            'guru_id' => $guru->id,
            'nama' => $kelas->nama,
        ]);

        return back()->with('success', 'Kelas '.$kelas->nama.' berhasil diperbarui.');
    }

    public function destroy(Request $request, Kelas $kelas)
    {
        $this->modul($request, 'guru.kelas');
        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);
        $this->pastikanKelas($kelas, $slug);

        if (! Kelas::siap()) {
            return back()->with('error', 'Tabel kelas belum tersedia.');
        }

        if ($kelas->santri()->exists()) {
            return back()->with('error', 'Kelas masih memiliki santri. Pindahkan santri terlebih dahulu.');
        }

        $dipakaiJadwal = $this->jadwalSiap() && JadwalPelajaran::query()
            ->where('jenjang', $kelas->jenjang)
            ->where('kelas', $kelas->nama)
            ->exists();

        if ($dipakaiJadwal) {
            return back()->with('error', 'Kelas masih dipakai pada jadwal pelajaran. Hapus jadwalnya terlebih dahulu.');
        }

        $nama = $kelas->nama;
        $kelas->delete();

        CatatanAktivitas::catat('kelas_guru_dihapus', null, [
            'guru_id' => $guru->id,
            'nama' => $nama,
            'jenjang' => $slug,
        ]);

        return back()->with('success', 'Kelas '.$nama.' berhasil dihapus.');
    }

    /* ============================================================ Helper */

    private function validasi(Request $request): array
    {
        $request->merge(['nama' => trim((string) $request->input('nama'))]);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'tingkat' => ['nullable', 'integer', 'min:1', 'max:12'],
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'wali_kelas_id' => ['nullable', 'integer', Rule::exists('guru', 'id')],
        ], [
            'nama.required' => 'Nama kelas wajib diisi.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2025/2026.',
            'wali_kelas_id.exists' => 'Guru yang dipilih tidak terdaftar.',
        ]);

        if (! empty($data['wali_kelas_id'])) {
            $daftar = $this->daftarGuruJenjang($request)->pluck('id')->map(fn ($id) => (int) $id)->all();

            if (! in_array((int) $data['wali_kelas_id'], $daftar, true)) {
                throw ValidationException::withMessages([
                    'wali_kelas_id' => 'Guru wali kelas harus berasal dari jenjang yang sama.',
                ]);
            }
        }

        return $data;
    }

    private function daftarGuruJenjang(Request $request)
    {
        $user = $request->user();
        $slug = $this->jenjang($request);
        $nilaiJenjang = Akses::nilaiJenjangDb($user, Guru::class, 'jenjang') ?: [$slug];

        return Guru::query()
            ->where('aktif', true)
            ->where(function ($q) use ($nilaiJenjang, $request) {
                $q->whereIn('jenjang', $nilaiJenjang)
                    ->orWhere('user_id', $request->user()->id);
            })
            ->orderBy('nama')
            ->get(['id', 'nama', 'jenjang']);
    }

    private function namaSudahAda(string $jenjang, string $tahun, string $nama, ?int $ignoreId = null): bool
    {
        return Kelas::query()
            ->where('jenjang', $jenjang)
            ->where('tahun_ajaran', $tahun)
            ->where('nama', $nama)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    private function pastikanKelas(Kelas $kelas, string $slug): void
    {
        abort_unless(
            Jenjang::normalisasi($kelas->jenjang) === $slug,
            403,
            'Kelas ini berada di luar jenjang yang Anda tangani.'
        );
    }
}
