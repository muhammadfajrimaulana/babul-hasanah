<?php

namespace App\Http\Controllers\Admin\Akademik;

use App\Http\Controllers\Controller;
use App\Models\DokumenNilai;
use App\Models\NilaiSantri;
use App\Models\Pelanggaran;
use App\Models\PrestasiSantri;
use App\Models\RaporSantri;
use App\Models\Santri;
use App\Models\TugasHarian as ModelTugasHarian;
use App\Support\Akademik;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use App\Support\Rapor;
use App\Support\TugasHarian;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Halaman detail satu santri pada menu Akademik → Nilai Santri.
 *
 * Detail ini menjadi pusat input nilai semesteran, prestasi, tugas harian,
 * catatan admin jenjang, dokumen final, transkrip PDF, dan catatan
 * pelanggaran. Semua data yang diterbitkan langsung tampil di portal wali.
 */
class NilaiDetailController extends Controller
{
    private const TINGKAT = ['Kecamatan', 'Kabupaten', 'Provinsi', 'Nasional', 'Internasional'];

    /* ============================================================== Detail */

    public function show(Request $request, Santri $santri)
    {
        $this->pastikanAkses($santri);

        $periode = $this->periode($request, $santri);

        $nilai = NilaiSantri::query()
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran', $periode['tahun'])
            ->where('semester', $periode['semester'])
            ->get()
            ->keyBy(fn (NilaiSantri $row) => $row->mata_pelajaran_id.'|'.$row->kategori);

        $rapor = Rapor::siap()
            ? RaporSantri::query()
                ->where('santri_id', $santri->id)
                ->where('tahun_ajaran', $periode['tahun'])
                ->where('semester', $periode['semester'])
                ->first()
            : null;

        $tugas = TugasHarian::untukSantri($santri->id)
            ->latest('created_at')
            ->get();

        $pelanggaran = Pelanggaran::query()
            ->where('santri_id', $santri->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $ringkasan = [
            'rata' => $nilai->avg('nilai'),
            'mapel_terisi' => $nilai->pluck('mata_pelajaran_id')->unique()->count(),
            'tugas_belum' => $tugas->filter(fn ($t) => $t->label !== TugasHarian::SELESAI)->count(),
            'tugas_selesai' => $tugas->where('label', TugasHarian::SELESAI)->count(),
            'poin' => $pelanggaran->sum('poin'),
        ];

        // Rekap per santri hanya menghitung nilai berstatus terbit agar sama
        // dengan yang tampil di portal wali dan transkrip.
        $nilaiTerbit = $nilai->where('status', 'published');
        $rataTerbit = $nilaiTerbit->avg('nilai');
        $rekap = [
            'mapel' => $nilaiTerbit->pluck('mata_pelajaran_id')->unique()->count(),
            'rata' => $rataTerbit,
            'predikat' => Akademik::predikat($rataTerbit),
        ];

        $dokumenPdf = DokumenNilai::siap()
            ? DokumenNilai::query()
                ->where('santri_id', $santri->id)
                ->where('tahun_ajaran', $periode['tahun'])
                ->where('semester', $periode['semester'])
                ->where('status', 'published')
                ->first()
            : null;

        return view('dashboard.akademik.nilai.detail', [
            'santri' => $santri->load(['kelasModel.waliKelas']),
            'periode' => $periode,
            'nilai' => $nilai,
            'rapor' => $rapor,
            'tugas' => $tugas,
            'pelanggaran' => $pelanggaran,
            'ringkasan' => $ringkasan,
            'rekap' => $rekap,
            'dokumenPdf' => $dokumenPdf,
            'tahunPilihan' => Akademik::tahunAjaranPilihan(),
        ]);
    }

    /* =============================================================== Nilai */

    public function simpanNilai(Request $request, Santri $santri)
    {
        $this->pastikanAkses($santri);
        abort_unless($request->user()->bisa('akademik.ubah'), 403);

        $data = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
            'nilai' => ['required', 'array'],
            'nilai.*' => ['array'],
            'nilai.*.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
            'nilai.*.*.numeric' => 'Nilai harus berupa angka.',
            'nilai.*.*.min' => 'Nilai minimal 0.',
            'nilai.*.*.max' => 'Nilai maksimal 100.',
        ]);

        $idMapel = $this->mapel($santri)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $user = $request->user();
        $jumlah = 0;

        DB::transaction(function () use ($data, $santri, $idMapel, $user, &$jumlah) {
            foreach ($data['nilai'] as $mapelId => $kategoriNilai) {
                $mapelId = (int) $mapelId;

                if (! in_array($mapelId, $idMapel, true) || ! is_array($kategoriNilai)) {
                    continue;
                }

                foreach (array_keys(Akademik::KATEGORI) as $kategori) {
                    $kunci = [
                        'santri_id' => $santri->id,
                        'mata_pelajaran_id' => $mapelId,
                        'tahun_ajaran' => $data['tahun_ajaran'],
                        'semester' => $data['semester'],
                        'kategori' => $kategori,
                    ];

                    $angka = $kategoriNilai[$kategori] ?? null;

                    if ($angka === null || $angka === '') {
                        NilaiSantri::where($kunci)->delete();

                        continue;
                    }

                    $row = NilaiSantri::firstOrNew($kunci);
                    $baru = ! $row->exists;

                    $row->fill([
                        'jenjang' => $santri->jenjang_pendidikan,
                        'kelas' => $santri->kelas ?: '-',
                        'nilai' => $angka,
                        'status' => 'published',
                        'published_at' => now(),
                        'diterbitkan_oleh' => $user->id,
                        'diperbarui_oleh' => $user->id,
                    ]);

                    if ($baru) {
                        $row->created_by = $user->id;
                    }

                    $row->save();
                    $jumlah++;
                }
            }
        });

        if (Rapor::siap()) {
            Rapor::terbitkanRekap(
                $data['tahun_ajaran'],
                $data['semester'],
                $user,
                $santri->jenjang_pendidikan,
                $santri->kelas ?: '-'
            );
        }

        CatatanAktivitas::catat('nilai_semesteran_disimpan', $santri, [
            'santri_id' => $santri->id,
            'tahun_ajaran' => $data['tahun_ajaran'],
            'semester' => $data['semester'],
            'jumlah_nilai' => $jumlah,
        ]);

        return $this->kembaliKeDetail($santri, $data['tahun_ajaran'], $data['semester'])
            ->with('success', $jumlah.' nilai berhasil disimpan dan langsung terbit ke portal wali.');
    }

    public function hapusNilai(Request $request, Santri $santri)
    {
        $this->pastikanAkses($santri);
        abort_unless($request->user()->bisa('akademik.ubah'), 403);

        $data = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
        ], [
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ]);

        $jumlah = NilaiSantri::query()
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran', $data['tahun_ajaran'])
            ->where('semester', $data['semester'])
            ->delete();

        if (Rapor::siap()) {
            Rapor::tarikRekap(
                $data['tahun_ajaran'],
                $data['semester'],
                $request->user(),
                $santri->jenjang_pendidikan,
                $santri->kelas ?: '-'
            );
        }

        CatatanAktivitas::catat('nilai_semesteran_dihapus', $santri, [
            'santri_id' => $santri->id,
            'tahun_ajaran' => $data['tahun_ajaran'],
            'semester' => $data['semester'],
            'jumlah_nilai' => $jumlah,
        ]);

        return $this->kembaliKeDetail($santri, $data['tahun_ajaran'], $data['semester'])
            ->with('success', $jumlah.' nilai pada periode ini berhasil dihapus dari portal wali.');
    }

    /* ============================================================= Prestasi */

    public function simpanPrestasi(Request $request, Santri $santri)
    {
        $this->pastikanAkses($santri);
        abort_unless($request->user()->bisa('akademik.ubah'), 403);

        $data = $this->validasiPrestasi($request);

        $prestasi = PrestasiSantri::create([
            'santri_id' => $santri->id,
            'jenjang' => $this->jenjangSantri($santri),
            'judul' => $data['judul'],
            'nama' => $santri->nama_lengkap,
            'kelas' => $santri->kelas ?: '-',
            'kategori' => $data['kategori'],
            'tingkat' => $data['tingkat'],
            'wilayah' => $data['wilayah'],
            'tahun' => $data['tahun'],
            'peringkat' => $data['peringkat'],
            'label' => $data['peringkat'] > 0 ? 'Juara '.$data['peringkat'] : 'Penghargaan',
            'deskripsi' => $data['deskripsi'] ?? null,
            'dicatat_oleh' => $request->user()->id,
        ]);

        CatatanAktivitas::catat('prestasi_santri_dicatat', $prestasi, [
            'santri_id' => $santri->id,
            'judul' => $prestasi->judul,
        ]);

        return back()->with('success', 'Prestasi santri berhasil ditambahkan dan tampil di portal wali.');
    }

    public function perbaruiPrestasi(Request $request, Santri $santri, PrestasiSantri $prestasi)
    {
        $this->pastikanAkses($santri);
        abort_unless($request->user()->bisa('akademik.ubah'), 403);
        abort_unless((int) $prestasi->santri_id === (int) $santri->id, 404);

        $data = $this->validasiPrestasi($request);

        $prestasi->update([
            'jenjang' => $this->jenjangSantri($santri),
            'judul' => $data['judul'],
            'nama' => $santri->nama_lengkap,
            'kelas' => $santri->kelas ?: '-',
            'kategori' => $data['kategori'],
            'tingkat' => $data['tingkat'],
            'wilayah' => $data['wilayah'],
            'tahun' => $data['tahun'],
            'peringkat' => $data['peringkat'],
            'label' => $data['peringkat'] > 0 ? 'Juara '.$data['peringkat'] : 'Penghargaan',
            'deskripsi' => $data['deskripsi'] ?? null,
        ]);

        CatatanAktivitas::catat('prestasi_santri_diperbarui', $prestasi, [
            'santri_id' => $santri->id,
            'judul' => $prestasi->judul,
        ]);

        return back()->with('success', 'Prestasi berhasil diperbarui dan tampil di portal wali.');
    }

    public function hapusPrestasi(Request $request, Santri $santri, PrestasiSantri $prestasi)
    {
        $this->pastikanAkses($santri);
        abort_unless($request->user()->bisa('akademik.ubah'), 403);
        abort_unless((int) $prestasi->santri_id === (int) $santri->id, 404);

        $judul = $prestasi->judul;
        $prestasi->delete();

        CatatanAktivitas::catat('prestasi_santri_dihapus', null, [
            'santri_id' => $santri->id,
            'judul' => $judul,
        ]);

        return back()->with('success', 'Prestasi berhasil dihapus.');
    }

    /* ========================================================= Tugas harian */

    public function simpanTugas(Request $request, Santri $santri)
    {
        $this->pastikanAkses($santri);
        abort_unless($request->user()->bisa('tugas.ubah'), 403);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'tanggal' => ['required', 'date'],
            'berkas' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'],
        ], [
            'berkas.mimes' => 'Lampiran harus berupa PDF, gambar (JPG/PNG/WebP), atau dokumen Word.',
            'berkas.max' => 'Ukuran lampiran maksimal 10 MB.',
        ]);

        $tanggal = Carbon::parse($data['tanggal'])->endOfDay();
        $berkas = $this->berkasTugas($request, $santri);

        $tugas = ModelTugasHarian::create([
            'santri_id' => $santri->id,
            'jenjang' => $this->jenjangSantri($santri),
            'judul' => $data['judul'],
            'nama' => $santri->nama_lengkap,
            'kelas' => $santri->kelas ?: '-',
            'kategori' => TugasHarian::KATEGORI,
            'tingkat' => 'Harian',
            'wilayah' => '-',
            'tahun' => (int) $tanggal->year,
            'peringkat' => 0,
            'label' => TugasHarian::BELUM,
            'deskripsi' => $data['deskripsi'] ?? null,
            'dicatat_oleh' => $request->user()->id,
        ] + $berkas);

        // Tanggal tugas mengikuti input admin, bukan waktu pembuatan baris.
        $tugas->timestamps = false;
        $tugas->created_at = $tanggal;
        $tugas->save();
        $tugas->timestamps = true;

        CatatanAktivitas::catat('tugas_harian_dibuat', $tugas, [
            'santri_id' => $santri->id,
            'judul' => $tugas->judul,
        ]);

        return back()->with('success', 'Tugas harian berhasil disimpan dan langsung tampil di portal wali.');
    }

    public function perbaruiTugas(Request $request, Santri $santri, ModelTugasHarian $tugas)
    {
        $this->pastikanAkses($santri);
        abort_unless($request->user()->bisa('tugas.ubah'), 403);
        $this->pastikanTugas($santri, $tugas);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'tanggal' => ['required', 'date'],
            'berkas' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'],
        ], [
            'berkas.mimes' => 'Lampiran harus berupa PDF, gambar (JPG/PNG/WebP), atau dokumen Word.',
            'berkas.max' => 'Ukuran lampiran maksimal 10 MB.',
        ]);

        $tanggal = Carbon::parse($data['tanggal'])->endOfDay();
        $berkasBaru = $this->berkasTugas($request, $santri);
        $berkasLama = $tugas->berkas_path;

        $tugas->fill([
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'tahun' => (int) $tanggal->year,
            'jenjang' => $this->jenjangSantri($santri),
            'nama' => $santri->nama_lengkap,
            'kelas' => $santri->kelas ?: '-',
        ] + $berkasBaru);

        // Tanggal tugas mengikuti input admin, bukan waktu pembuatan baris.
        $tugas->timestamps = false;
        $tugas->created_at = $tanggal;
        $tugas->save();
        $tugas->timestamps = true;

        if ($berkasBaru !== [] && filled($berkasLama) && $berkasLama !== $tugas->berkas_path) {
            Storage::disk('public')->delete($berkasLama);
        }

        CatatanAktivitas::catat('tugas_harian_diperbarui', $tugas, [
            'santri_id' => $santri->id,
            'judul' => $tugas->judul,
        ]);

        return back()->with('success', 'Tugas harian berhasil diperbarui dan langsung tampil di portal wali.');
    }

    public function toggleTugas(Request $request, Santri $santri, ModelTugasHarian $tugas)
    {
        $this->pastikanAkses($santri);
        abort_unless($request->user()->bisa('tugas.ubah'), 403);
        $this->pastikanTugas($santri, $tugas);

        $tugas->label = $tugas->label === TugasHarian::SELESAI
            ? TugasHarian::BELUM
            : TugasHarian::SELESAI;
        $tugas->save();

        CatatanAktivitas::catat('tugas_harian_status', $tugas, [
            'santri_id' => $santri->id,
            'judul' => $tugas->judul,
            'status' => $tugas->label,
        ]);

        return back()->with('success', 'Status tugas diubah menjadi '.TugasHarian::labelStatus($tugas->label).'.');
    }

    public function hapusTugas(Request $request, Santri $santri, ModelTugasHarian $tugas)
    {
        $this->pastikanAkses($santri);
        abort_unless($request->user()->bisa('tugas.ubah'), 403);
        $this->pastikanTugas($santri, $tugas);

        $judul = $tugas->judul;
        $berkas = $tugas->berkas_path;
        $tugas->delete();

        if (filled($berkas)) {
            Storage::disk('public')->delete($berkas);
        }

        CatatanAktivitas::catat('tugas_harian_dihapus', null, [
            'santri_id' => $santri->id,
            'judul' => $judul,
        ]);

        return back()->with('success', 'Tugas harian berhasil dihapus.');
    }

    /* ============================================================= Catatan */

    public function simpanCatatan(Request $request, Santri $santri)
    {
        $this->pastikanAkses($santri);
        abort_unless($request->user()->bisa('akademik.ubah'), 403);

        abort_unless(Rapor::siap(), 404, 'Tabel rapor belum tersedia. Hubungi pengelola sistem.');

        $data = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $rata = NilaiSantri::query()
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran', $data['tahun_ajaran'])
            ->where('semester', $data['semester'])
            ->where('status', 'published')
            ->avg('nilai');

        $user = $request->user();
        $rapor = RaporSantri::firstOrNew([
            'santri_id' => $santri->id,
            'tahun_ajaran' => $data['tahun_ajaran'],
            'semester' => $data['semester'],
        ]);

        $baru = ! $rapor->exists;

        $rapor->fill([
            'jenjang' => $santri->jenjang_pendidikan,
            'kelas' => $santri->kelas ?: '-',
            'rata_rata' => round((float) ($rata ?? 0), 2),
            'catatan_wali_kelas' => trim((string) ($data['catatan'] ?? '')) ?: null,
            'status' => 'published',
            'published_at' => now(),
            'diterbitkan_oleh' => $user->id,
            'diperbarui_oleh' => $user->id,
        ]);

        if ($baru) {
            $rapor->created_by = $user->id;
        }

        $rapor->save();

        CatatanAktivitas::catat('catatan_admin_jenjang_disimpan', $rapor, [
            'santri_id' => $santri->id,
            'tahun_ajaran' => $data['tahun_ajaran'],
            'semester' => $data['semester'],
        ]);

        return $this->kembaliKeDetail($santri, $data['tahun_ajaran'], $data['semester'])
            ->with('success', 'Catatan admin jenjang berhasil disimpan dan tampil di portal wali.');
    }

    public function hapusCatatan(Request $request, Santri $santri)
    {
        $this->pastikanAkses($santri);
        abort_unless($request->user()->bisa('akademik.ubah'), 403);

        abort_unless(Rapor::siap(), 404, 'Tabel rapor belum tersedia. Hubungi pengelola sistem.');

        $data = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
        ]);

        $rapor = RaporSantri::query()
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran', $data['tahun_ajaran'])
            ->where('semester', $data['semester'])
            ->first();

        if (! $rapor) {
            return back()->with('info', 'Belum ada catatan admin untuk periode ini.');
        }

        $rapor->catatan_wali_kelas = null;

        // Baris rapor tanpa catatan dan tanpa rata-rata tidak perlu disimpan.
        if (blank($rapor->rata_rata) || (float) $rapor->rata_rata === 0.0) {
            $rapor->delete();
        } else {
            $rapor->diperbarui_oleh = $request->user()->id;
            $rapor->save();
        }

        CatatanAktivitas::catat('catatan_admin_jenjang_dihapus', null, [
            'santri_id' => $santri->id,
            'tahun_ajaran' => $data['tahun_ajaran'],
            'semester' => $data['semester'],
        ]);

        return $this->kembaliKeDetail($santri, $data['tahun_ajaran'], $data['semester'])
            ->with('success', 'Catatan admin jenjang berhasil dihapus.');
    }

    /* ========================================================== Pelanggaran */

    public function simpanPelanggaran(Request $request, Santri $santri)
    {
        $this->pastikanAkses($santri);
        abort_unless($request->user()->bisa('pembinaan.ubah') || $request->user()->bisa('akademik.ubah'), 403);

        $data = $this->validasiPelanggaran($request);

        $pelanggaran = Pelanggaran::create([
            'santri_id' => $santri->id,
            'tanggal' => $data['tanggal'],
            'jenis' => $data['jenis'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'poin' => $data['poin'],
            'tindakan' => $data['tindakan'] ?? null,
            'dicatat_oleh' => $request->user()->id,
        ]);

        CatatanAktivitas::catat('pelanggaran_santri_dicatat', $pelanggaran, [
            'santri_id' => $santri->id,
            'jenis' => $pelanggaran->jenis,
            'poin' => $pelanggaran->poin,
        ]);

        return back()->with('success', 'Catatan pelanggaran berhasil disimpan dan tampil di portal wali.');
    }

    public function hapusPelanggaran(Request $request, Santri $santri, Pelanggaran $pelanggaran)
    {
        $this->pastikanAkses($santri);
        abort_unless($request->user()->bisa('pembinaan.ubah') || $request->user()->bisa('akademik.ubah'), 403);
        abort_unless((int) $pelanggaran->santri_id === (int) $santri->id, 404);

        $jenis = $pelanggaran->jenis;
        $pelanggaran->delete();

        CatatanAktivitas::catat('pelanggaran_santri_dihapus', null, [
            'santri_id' => $santri->id,
            'jenis' => $jenis,
        ]);

        return back()->with('success', 'Catatan pelanggaran berhasil dihapus.');
    }

    public function perbaruiPelanggaran(Request $request, Santri $santri, Pelanggaran $pelanggaran)
    {
        $this->pastikanAkses($santri);
        abort_unless($request->user()->bisa('pembinaan.ubah') || $request->user()->bisa('akademik.ubah'), 403);
        abort_unless((int) $pelanggaran->santri_id === (int) $santri->id, 404);

        $data = $this->validasiPelanggaran($request);

        $pelanggaran->update([
            'tanggal' => $data['tanggal'],
            'jenis' => $data['jenis'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'poin' => $data['poin'],
            'tindakan' => $data['tindakan'] ?? null,
        ]);

        CatatanAktivitas::catat('pelanggaran_santri_diperbarui', $pelanggaran, [
            'santri_id' => $santri->id,
            'jenis' => $pelanggaran->jenis,
            'poin' => $pelanggaran->poin,
        ]);

        return back()->with('success', 'Catatan pelanggaran berhasil diperbarui di portal wali.');
    }

    /* =============================================================== Helper */

    private function pastikanAkses(Santri $santri): void
    {
        $boleh = Akademik::santriQuery(auth()->user())
            ->whereKey($santri->id)
            ->exists();

        abort_unless($boleh, 403, 'Data santri ini di luar jenjang yang Anda tangani.');
    }

    private function pastikanTugas(Santri $santri, ModelTugasHarian $tugas): void
    {
        abort_unless(
            (int) $tugas->santri_id === (int) $santri->id
                && $tugas->kategori === TugasHarian::KATEGORI,
            404,
            'Tugas harian tidak ditemukan untuk santri ini.'
        );
    }

    /**
     * Simpan lampiran tugas (opsional) ke disk `public`.
     *
     * @return array{berkas_path:string,berkas_nama:string,berkas_ukuran:int}|array{}
     */
    private function berkasTugas(Request $request, Santri $santri): array
    {
        if (! $request->hasFile('berkas')) {
            return [];
        }

        $file = $request->file('berkas');
        $folder = 'tugas-harian/'.$santri->id;
        $namaSimpan = 'tugas-'.now()->format('YmdHis').'-'.bin2hex(random_bytes(4)).'.'.strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs($folder, $namaSimpan, 'public');

        return [
            'berkas_path' => $path,
            'berkas_nama' => $file->getClientOriginalName(),
            'berkas_ukuran' => $file->getSize(),
        ];
    }

    /** @return array<string, mixed> */
    private function validasiPrestasi(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string', 'max:60', Rule::notIn([TugasHarian::KATEGORI])],
            'tingkat' => ['required', Rule::in(self::TINGKAT)],
            'wilayah' => ['required', 'string', 'max:100'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:'.(now()->year + 1)],
            'peringkat' => ['required', 'integer', 'min:0', 'max:99'],
            'deskripsi' => ['nullable', 'string', 'max:400'],
        ], [
            'kategori.not_in' => 'Kategori "'.TugasHarian::KATEGORI.'" dipakai untuk menu Tugas Harian, bukan prestasi.',
        ]);
    }

    /** @return array<string, mixed> */
    private function validasiPelanggaran(Request $request): array
    {
        return $request->validate([
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'poin' => ['required', 'integer', 'min:0', 'max:1000'],
            'tindakan' => ['nullable', 'string', 'max:1000'],
        ], [
            'jenis.required' => 'Jenis pelanggaran wajib diisi.',
            'poin.required' => 'Poin pelanggaran wajib diisi.',
        ]);
    }

    /** @return array{tahun:string,semester:string} */
    private function periode(Request $request, Santri $santri): array
    {
        $tahun = trim((string) $request->input('tahun_ajaran'));
        $semester = strtolower((string) $request->input('semester'));

        if ($tahun === '' || ! array_key_exists($semester, Akademik::SEMESTER)) {
            $terakhir = NilaiSantri::query()
                ->where('santri_id', $santri->id)
                ->orderByDesc('tahun_ajaran')
                ->orderByDesc('semester')
                ->first();

            $tahun = $tahun ?: ($terakhir?->tahun_ajaran ?? Akademik::tahunAjaranSekarang());
            $semester = array_key_exists($semester, Akademik::SEMESTER)
                ? $semester
                : ($terakhir?->semester ?? Akademik::semesterSekarang());
        }

        return [
            'tahun' => $tahun ?: Akademik::tahunAjaranSekarang(),
            'semester' => array_key_exists($semester, Akademik::SEMESTER)
                ? $semester
                : Akademik::semesterSekarang(),
        ];
    }

    private function mapel(Santri $santri)
    {
        return Akademik::mapelQuery(auth()->user(), $this->jenjangSantri($santri))
            ->with('guru')
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();
    }

    private function jenjangSantri(Santri $santri): string
    {
        return Jenjang::normalisasi($santri->jenjang_pendidikan)
            ?: (string) $santri->jenjang_pendidikan;
    }

    private function kembaliKeDetail(Santri $santri, string $tahun, string $semester)
    {
        return redirect()->route('admin.akademik.nilai.detail', [
            'santri' => $santri->id,
            'tahun_ajaran' => $tahun,
            'semester' => $semester,
        ]);
    }
}
