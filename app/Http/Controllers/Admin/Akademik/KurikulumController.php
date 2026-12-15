<?php

namespace App\Http\Controllers\Admin\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Kurikulum;
use App\Models\KurikulumItem;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use App\Support\Jenjang;
use App\Support\Unggah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * CRUD kurikulum dan item mata pelajarannya.
 *
 * Status `draft` tidak ditampilkan di portal wali; Admin Jenjang/Superadmin
 * dapat menerbitkan kurikulum setelah isi kurikulum diperiksa.
 */
class KurikulumController extends Controller
{
    public function index(Request $request)
    {
        if (! Akademik::siap() || ! $this->siap()) {
            return view('dashboard.akademik.belum-siap');
        }

        $user = $request->user();
        $slugAdmin = Akses::jenjangSlug($user);
        $jenjang = $slugAdmin
            ?: Jenjang::normalisasi($request->query('jenjang'));
        $tahun = trim((string) $request->query('tahun_ajaran')) ?: Akademik::tahunAjaranSekarang();
        $semester = strtolower((string) $request->query('semester')) ?: Akademik::semesterSekarang();

        if (! array_key_exists($semester, Akademik::SEMESTER)) {
            $semester = Akademik::semesterSekarang();
        }

        $query = Kurikulum::query()->withCount('item');

        if (Akses::adminTanpaJenjang($user)) {
            $query->whereRaw('1 = 0');
        } elseif ($slugAdmin) {
            $query->where('jenjang', $slugAdmin);
        } elseif ($jenjang) {
            $query->where('jenjang', $jenjang);
        }

        return view('dashboard.akademik.kurikulum.index', [
            'kurikulum' => $query
                ->where('tahun_ajaran', $tahun)
                ->where('semester', $semester)
                ->orderBy('nama')
                ->get(),
            'filter' => [
                'jenjang' => $jenjang,
                'tahun' => $tahun,
                'semester' => $semester,
            ],
            'daftarJenjang' => $this->daftarJenjang($user),
            'bisaUbah' => $this->bisaUbah($user),
            'bisaTerbit' => $this->bisaUbah($user) && $user->bisa('akademik.terbit'),
        ]);
    }

    public function create(Request $request)
    {
        abort_unless($this->bisaUbah($request->user()), 403);
        $this->pastikanAdminBergenjang($request->user());

        return view('dashboard.akademik.kurikulum.form', [
            'item' => null,
            'jenjang' => Akses::jenjangSlug($request->user())
                ?: Jenjang::normalisasi($request->query('jenjang')),
            'daftarJenjang' => $this->daftarJenjang($request->user()),
            'siapBerkas' => Kurikulum::siapBerkas(),
            'batasUnggah' => Unggah::labelBatas(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($this->bisaUbah($request->user()), 403);

        $data = $this->validasi($request);
        $data['created_by'] = $request->user()->id;
        $data['status'] = 'draft';

        $kurikulum = Kurikulum::create($data);

        $berkasGagal = $request->hasFile('file')
            && ! $this->simpanBerkasKurikulum($kurikulum, $request->file('file'));

        CatatanAktivitas::catat('kurikulum_dibuat', $kurikulum, $this->ringkasan($kurikulum));

        if ($berkasGagal) {
            return redirect()
                ->route('admin.akademik.kurikulum.show', $kurikulum)
                ->with('error', 'Kurikulum berhasil dibuat, tetapi dokumen PDF gagal disimpan. Silakan unggah ulang di halaman detail.');
        }

        $pesan = 'Kurikulum berhasil dibuat. Tambahkan item mata pelajaran lalu terbitkan.';

        if ($request->hasFile('file')) {
            $pesan = 'Kurikulum dan dokumen PDF berhasil disimpan. Dokumen tampil di portal wali setelah kurikulum dikirim ke wali santri.';
        }

        return redirect()
            ->route('admin.akademik.kurikulum.show', $kurikulum)
            ->with('success', $pesan);
    }

    public function show(Request $request, Kurikulum $kurikulum)
    {
        if (! Akademik::siap() || ! $this->siap()) {
            return view('dashboard.akademik.belum-siap');
        }

        abort_unless(
            $request->user()->bisa('akademik.lihat'),
            403
        );
        abort_unless(
            Akses::cocokJenjang($request->user(), $kurikulum->jenjang),
            403,
            'Kurikulum ini di luar jenjang yang Anda tangani.'
        );

        return view('dashboard.akademik.kurikulum.show', [
            'kurikulum' => $kurikulum->load('item.mataPelajaran', 'pembuat'),
            'daftarMapel' => $this->daftarMapel($request->user(), $kurikulum->jenjang, $kurikulum->item->pluck('mata_pelajaran_id')->all()),
            'bisaUbah' => $this->bisaUbah($request->user())
                && Akses::cocokJenjang($request->user(), $kurikulum->jenjang),
            'siapBerkas' => Kurikulum::siapBerkas(),
            'batasUnggah' => Unggah::labelBatas(),
        ]);
    }

    public function edit(Request $request, Kurikulum $kurikulum)
    {
        abort_unless($this->bisaUbah($request->user()), 403);
        $this->pastikanAkses($request->user(), $kurikulum);

        return view('dashboard.akademik.kurikulum.form', [
            'item' => $kurikulum,
            'jenjang' => $kurikulum->jenjang,
            'daftarJenjang' => $this->daftarJenjang($request->user()),
            'siapBerkas' => Kurikulum::siapBerkas(),
            'batasUnggah' => Unggah::labelBatas(),
        ]);
    }

    public function update(Request $request, Kurikulum $kurikulum)
    {
        abort_unless($this->bisaUbah($request->user()), 403);
        $this->pastikanAkses($request->user(), $kurikulum);

        $kurikulum->update($this->validasi($request, $kurikulum));

        $berkasGagal = $request->hasFile('file')
            && ! $this->simpanBerkasKurikulum($kurikulum, $request->file('file'));

        CatatanAktivitas::catat('kurikulum_diubah', $kurikulum, $this->ringkasan($kurikulum));

        if ($berkasGagal) {
            return redirect()
                ->route('admin.akademik.kurikulum.show', $kurikulum)
                ->with('error', 'Kurikulum berhasil diperbarui, tetapi dokumen PDF gagal disimpan. Silakan unggah ulang.');
        }

        return redirect()
            ->route('admin.akademik.kurikulum.show', $kurikulum)
            ->with('success', 'Kurikulum berhasil diperbarui.');
    }

    public function destroy(Request $request, Kurikulum $kurikulum)
    {
        abort_unless($this->bisaUbah($request->user()), 403);
        $this->pastikanAkses($request->user(), $kurikulum);

        $ringkasan = $this->ringkasan($kurikulum);
        $kurikulum->delete();

        CatatanAktivitas::catat('kurikulum_dihapus', null, $ringkasan);

        return redirect()
            ->route('admin.akademik.kurikulum.index')
            ->with('success', 'Kurikulum dan seluruh itemnya berhasil dihapus.');
    }

    public function terbitkan(Request $request, Kurikulum $kurikulum)
    {
        abort_unless($request->user()->bisa('akademik.terbit'), 403);
        $this->pastikanAkses($request->user(), $kurikulum);

        if ($kurikulum->item()->count() === 0) {
            return redirect()
                ->route('admin.akademik.kurikulum.show', $kurikulum)
                ->with('error', 'Tambahkan minimal satu item mata pelajaran sebelum menerbitkan kurikulum.');
        }

        $kurikulum->update(['status' => 'published']);

        CatatanAktivitas::catat(
            'kurikulum_diterbitkan',
            $kurikulum,
            $this->ringkasan($kurikulum),
            null
        );

        return redirect()
            ->route('admin.akademik.kurikulum.show', $kurikulum)
            ->with('success', 'Kurikulum berhasil diterbitkan dan tampil di portal wali.');
    }

    /* ================================================== Berkas kurikulum */

    /** Unggah/ganti dokumen PDF kurikulum. */
    public function unggahBerkas(Request $request, Kurikulum $kurikulum)
    {
        abort_unless($this->bisaUbah($request->user()), 403);
        $this->pastikanAkses($request->user(), $kurikulum);

        if (! Kurikulum::siapBerkas()) {
            return back()->with(
                'error',
                'Kolom berkas kurikulum belum tersedia. Jalankan php artisan migrate terlebih dahulu.'
            );
        }

        $batasKb = Unggah::batasKb();
        $batasLabel = Unggah::label($batasKb);

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:'.$batasKb],
        ], [
            'file.required' => 'Pilih berkas PDF kurikulum yang akan diunggah.',
            'file.uploaded' => 'Berkas gagal diunggah — kemungkinan ukurannya melebihi batas server (maks '.$batasLabel.').',
            'file.mimes' => 'Dokumen kurikulum harus berformat PDF.',
            'file.max' => 'Ukuran dokumen maksimal '.$batasLabel.'.',
        ]);

        if (! $this->simpanBerkasKurikulum($kurikulum, $request->file('file'))) {
            return back()->with('error', 'Berkas PDF gagal disimpan. Silakan coba unggah ulang.');
        }

        CatatanAktivitas::catat('kurikulum_berkas_diunggah', $kurikulum, $this->ringkasan($kurikulum) + [
            'file' => $kurikulum->berkas_nama,
        ]);

        if ($kurikulum->status !== 'published') {
            return redirect()
                ->route('admin.akademik.kurikulum.show', $kurikulum)
                ->with(
                    'success',
                    'Dokumen PDF kurikulum berhasil diunggah. Kurikulum masih berstatus draft; kirim ke wali santri agar dokumen dapat dibuka wali.'
                );
        }

        return redirect()
            ->route('admin.akademik.kurikulum.show', $kurikulum)
            ->with('success', 'Dokumen PDF kurikulum berhasil diunggah dan tampil di portal wali santri.');
    }

    /** Hapus dokumen PDF kurikulum. */
    public function hapusBerkas(Request $request, Kurikulum $kurikulum)
    {
        abort_unless($this->bisaUbah($request->user()), 403);
        $this->pastikanAkses($request->user(), $kurikulum);

        if (! Kurikulum::siapBerkas()) {
            return back()->with(
                'error',
                'Kolom berkas kurikulum belum tersedia. Jalankan php artisan migrate terlebih dahulu.'
            );
        }

        if (blank($kurikulum->berkas_path)) {
            return back()->with('error', 'Kurikulum ini belum memiliki dokumen PDF.');
        }

        $nama = $kurikulum->berkas_nama;
        $path = $kurikulum->berkas_path;

        $kurikulum->update([
            'berkas_path' => null,
            'berkas_nama' => null,
            'berkas_ukuran' => null,
        ]);

        Storage::disk('public')->delete($path);

        CatatanAktivitas::catat('kurikulum_berkas_dihapus', null, $this->ringkasan($kurikulum) + [
            'file' => $nama,
        ]);

        return redirect()
            ->route('admin.akademik.kurikulum.show', $kurikulum)
            ->with('success', 'Dokumen PDF kurikulum berhasil dihapus dan tidak lagi tampil di portal wali.');
    }

    /* ==================================================== Item kurikulum */

    public function itemStore(Request $request, Kurikulum $kurikulum)
    {
        abort_unless($this->bisaUbah($request->user()), 403);
        $this->pastikanAkses($request->user(), $kurikulum);

        $data = $this->validasiItem($request, $kurikulum);

        $this->pastikanMapelBelumDipakai($kurikulum, (int) $data['mata_pelajaran_id']);

        $item = $kurikulum->item()->create($data);

        CatatanAktivitas::catat('kurikulum_item_ditambah', $item, [
            'kurikulum_id' => $kurikulum->id,
            'mata_pelajaran_id' => $item->mata_pelajaran_id,
        ]);

        return redirect()
            ->route('admin.akademik.kurikulum.show', $kurikulum)
            ->with('success', 'Item kurikulum berhasil ditambahkan.');
    }

    public function itemUpdate(Request $request, Kurikulum $kurikulum, KurikulumItem $item)
    {
        abort_unless($this->bisaUbah($request->user()), 403);
        $this->pastikanAkses($request->user(), $kurikulum);

        abort_unless($item->kurikulum_id === $kurikulum->id, 404);

        $data = $this->validasiItem($request, $kurikulum, $item);

        $this->pastikanMapelBelumDipakai($kurikulum, (int) $data['mata_pelajaran_id'], $item->id);

        $item->update($data);

        CatatanAktivitas::catat('kurikulum_item_diubah', $item, [
            'kurikulum_id' => $kurikulum->id,
            'mata_pelajaran_id' => $item->mata_pelajaran_id,
        ]);

        return redirect()
            ->route('admin.akademik.kurikulum.show', $kurikulum)
            ->with('success', 'Item kurikulum berhasil diperbarui.');
    }

    public function itemDestroy(Request $request, Kurikulum $kurikulum, KurikulumItem $item)
    {
        abort_unless($this->bisaUbah($request->user()), 403);
        $this->pastikanAkses($request->user(), $kurikulum);

        abort_unless($item->kurikulum_id === $kurikulum->id, 404);

        $data = [
            'kurikulum_id' => $kurikulum->id,
            'mata_pelajaran_id' => $item->mata_pelajaran_id,
        ];
        $item->delete();

        CatatanAktivitas::catat('kurikulum_item_dihapus', null, $data);

        return redirect()
            ->route('admin.akademik.kurikulum.show', $kurikulum)
            ->with('success', 'Item kurikulum berhasil dihapus.');
    }

    /* ============================================================= Helper */

    private function siap(): bool
    {
        try {
            return Schema::hasTable('kurikulum')
                && Schema::hasTable('kurikulum_item');
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function bisaUbah($user): bool
    {
        return (bool) $user?->bisa('akademik.ubah');
    }

    private function pastikanAdminBergenjang($user): void
    {
        abort_if(
            Akses::adminTanpaJenjang($user),
            403,
            'Akun admin ini belum memiliki jenjang. Hubungi Super Admin.'
        );
    }

    private function pastikanAkses($user, Kurikulum $kurikulum): void
    {
        $this->pastikanAdminBergenjang($user);

        abort_unless(
            Akses::cocokJenjang($user, $kurikulum->jenjang),
            403,
            'Kurikulum ini di luar jenjang yang Anda tangani.'
        );
    }

    private function validasi(Request $request, ?Kurikulum $kurikulum = null): array
    {
        $user = $request->user();
        $this->pastikanAdminBergenjang($user);

        $slugAdmin = Akses::jenjangSlug($user);
        $jenjang = $slugAdmin
            ?: Jenjang::normalisasi($request->input('jenjang'))
            ?: $kurikulum?->jenjang;

        if (! $jenjang || ! Jenjang::cari($jenjang)) {
            throw ValidationException::withMessages(['jenjang' => 'Pilih jenjang yang valid.']);
        }

        abort_unless(Akses::cocokJenjang($user, $jenjang), 403);

        if ($request->hasFile('file') && ! Kurikulum::siapBerkas()) {
            throw ValidationException::withMessages([
                'file' => 'Kolom berkas kurikulum belum tersedia. Jalankan php artisan migrate terlebih dahulu.',
            ]);
        }

        $aturan = [
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(array_keys(Akademik::SEMESTER))],
            'nama' => [
                'required', 'string', 'max:150',
                Rule::unique('kurikulum', 'nama')
                    ->where(fn ($q) => $q
                        ->where('jenjang', $jenjang)
                        ->where('tahun_ajaran', $request->input('tahun_ajaran'))
                        ->where('semester', $request->input('semester')))
                    ->ignore($kurikulum?->id),
            ],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
        ];

        $batasLabel = Unggah::label(Unggah::batasKb());

        if ($request->hasFile('file')) {
            $aturan['file'] = ['file', 'mimes:pdf', 'max:'.Unggah::batasKb()];
        }

        $data = $request->validate($aturan, [
            'nama.unique' => 'Nama kurikulum sudah dipakai pada jenjang, tahun, dan semester ini.',
            'file.uploaded' => 'Berkas gagal diunggah — kemungkinan ukurannya melebihi batas server (maks '.$batasLabel.').',
            'file.mimes' => 'Dokumen kurikulum harus berformat PDF.',
            'file.max' => 'Ukuran dokumen maksimal '.$batasLabel.'.',
        ]);

        return [
            'jenjang' => $jenjang,
            'tahun_ajaran' => $data['tahun_ajaran'],
            'semester' => $data['semester'],
            'nama' => trim($data['nama']),
            'deskripsi' => trim((string) ($data['deskripsi'] ?? '')) ?: null,
        ];
    }

    private function validasiItem(Request $request, Kurikulum $kurikulum, ?KurikulumItem $item = null): array
    {
        $data = $request->validate([
            // Saat edit, mapel boleh tidak dikirim dari form sehingga
            // memakai mapel item yang sudah tersimpan.
            'mata_pelajaran_id' => [$item ? 'nullable' : 'required', 'integer', Rule::exists('mata_pelajaran', 'id')],
            'kkm' => ['required', 'integer', 'min:0', 'max:100'],
            'target_kd' => ['nullable', 'string', 'max:1000'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'mata_pelajaran_id.required' => 'Pilih mata pelajaran terlebih dahulu.',
            'mata_pelajaran_id.exists' => 'Mata pelajaran yang dipilih tidak terdaftar.',
        ]);

        $mapelId = (int) ($data['mata_pelajaran_id'] ?? $item?->mata_pelajaran_id);

        if ($mapelId <= 0) {
            throw ValidationException::withMessages([
                'mata_pelajaran_id' => 'Pilih mata pelajaran terlebih dahulu.',
            ]);
        }

        $mapelOk = Akademik::mapelQuery($request->user(), $kurikulum->jenjang)
            ->where('id', $mapelId)
            ->exists();

        abort_unless($mapelOk, 403, 'Mata pelajaran ini di luar jenjang yang Anda tangani.');

        return [
            'mata_pelajaran_id' => $mapelId,
            'kkm' => (int) $data['kkm'],
            'target_kd' => trim((string) ($data['target_kd'] ?? '')) ?: null,
            'urutan' => (int) ($data['urutan'] ?? 0),
        ];
    }

    /**
     * Simpan berkas PDF kurikulum ke disk `public` dan ganti berkas lama.
     * Mengembalikan false jika penyimpanan berkas gagal.
     */
    private function simpanBerkasKurikulum(Kurikulum $kurikulum, $file): bool
    {
        $folder = 'kurikulum/'.$kurikulum->id;
        $namaSimpan = 'kurikulum-'.$kurikulum->id.'-'.now()->format('YmdHis').'.pdf';
        $path = $file->storeAs($folder, $namaSimpan, 'public');

        if (! $path) {
            return false;
        }

        $lama = $kurikulum->berkas_path;

        $kurikulum->update([
            'berkas_path' => $path,
            'berkas_nama' => mb_substr($file->getClientOriginalName(), 0, 200),
            'berkas_ukuran' => (int) $file->getSize(),
        ]);

        if (filled($lama) && $lama !== $path) {
            Storage::disk('public')->delete($lama);
        }

        return true;
    }

    private function pastikanMapelBelumDipakai(Kurikulum $kurikulum, int $mapelId, ?int $kecualikanItemId = null): void
    {
        $duplikat = $kurikulum->item()
            ->where('mata_pelajaran_id', $mapelId)
            ->when($kecualikanItemId, fn ($q) => $q->whereKeyNot($kecualikanItemId))
            ->exists();

        if ($duplikat) {
            throw ValidationException::withMessages([
                'mata_pelajaran_id' => 'Mata pelajaran ini sudah ada di kurikulum.',
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function ringkasan(Kurikulum $kurikulum): array
    {
        return [
            'jenjang' => $kurikulum->jenjang,
            'tahun_ajaran' => $kurikulum->tahun_ajaran,
            'semester' => $kurikulum->semester,
            'nama' => $kurikulum->nama,
            'status' => $kurikulum->status,
        ];
    }

    private function daftarJenjang($user): array
    {
        if (Akses::adminTanpaJenjang($user)) {
            return [];
        }

        $slug = Akses::jenjangSlug($user);

        if (! $slug) {
            return Jenjang::semua();
        }

        $jenjang = Jenjang::cari($slug);

        return $jenjang ? [$jenjang] : [];
    }

    private function daftarMapel($user, ?string $jenjang, array $kecualikan = [])
    {
        return Akademik::mapelQuery($user, $jenjang)
            ->where('aktif', true)
            ->when($kecualikan, fn ($q) => $q->whereNotIn('id', $kecualikan))
            ->orderBy('nama')
            ->get(['id', 'nama', 'kkm']);
    }
}
