<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\Legalisir;
use App\Models\User;
use App\Support\Akademik;
use App\Support\Akses;
use App\Support\CatatanAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Proses pengajuan legalisir alumni oleh Admin Jenjang. */
class LegalisirController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        Gate::authorize('viewAny', Legalisir::class);

        $filterStatus = trim((string) $request->input('status', ''));
        if (! array_key_exists($filterStatus, Legalisir::STATUS)) {
            $filterStatus = '';
        }

        $cari = trim((string) $request->input('q', ''));

        // Hitungan per status mengikuti scope jenjang user (sebelum filter
        // status/pencarian) agar chip filter menampilkan jumlah yang benar.
        $statusCounts = (clone $this->queryTerlihat($user))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $query = $this->queryTerlihat($user)
            ->with(['alumni.santri', 'pemroses'])
            ->latest();

        if ($cari !== '') {
            $query->where(function ($q) use ($cari) {
                $q->where('jenis_dokumen', 'like', '%'.$cari.'%')
                    ->orWhereHas('alumni', function ($a) use ($cari) {
                        $a->where('nama', 'like', '%'.$cari.'%')
                            ->orWhere('nisn', 'like', '%'.$cari.'%')
                            ->orWhere('nomor_ijazah', 'like', '%'.$cari.'%')
                            ->orWhere('email', 'like', '%'.$cari.'%')
                            ->orWhere('no_hp', 'like', '%'.$cari.'%')
                            ->orWhereHas('santri', function ($s) use ($cari) {
                                $s->where('nama_lengkap', 'like', '%'.$cari.'%')
                                    ->orWhere('nis', 'like', '%'.$cari.'%');
                            });
                    });
            });
        }

        if ($filterStatus !== '') {
            $query->where('status', $filterStatus);
        }

        return view('dashboard.legalisir.index', [
            'legalisir' => $query->paginate(10)->withQueryString(),
            'status' => Legalisir::STATUS,
            'statusCounts' => $statusCounts,
            'totalPengajuan' => (int) $statusCounts->sum(),
            'filterStatus' => $filterStatus,
            'cari' => $cari,
        ]);
    }

    /**
     * Query pengajuan legalisir yang boleh dilihat user.
     *
     * Admin Jenjang hanya melihat pengajuan alumni pada jenjangnya: alumni
     * yang tertaut santri mengikuti scope santri, alumni manual (tanpa
     * santri_id) mengikuti jenjang datanya. Role global melihat semua.
     */
    private function queryTerlihat(User $user)
    {
        $query = Legalisir::query();

        if (Akses::dibatasiJenjang($user)) {
            $santriIds = Akademik::santriQuery($user)->select('id');
            $jenjangDb = Akses::nilaiJenjangDb($user, Alumni::class, 'jenjang') ?: ['__tidak_ada__'];

            $query->whereHas('alumni', function ($a) use ($santriIds, $jenjangDb) {
                $a->where(function ($q) use ($santriIds, $jenjangDb) {
                    $q->whereIn('santri_id', $santriIds)
                        ->orWhere(function ($manual) use ($jenjangDb) {
                            $manual->whereNull('santri_id')->whereIn('jenjang', $jenjangDb);
                        });
                });
            });
        }

        return $query;
    }

    /**
     * Ajukan legalisir atas nama alumni dari halaman detail santri/alumni.
     *
     * Alur ini melengkapi pengajuan mandiri alumni di Portal Alumni agar
     * admin dapat mencatat pengajuan yang diajukan secara langsung.
     */
    public function ajukan(Request $request, Alumni $alumni)
    {
        abort_unless($request->user()->bisa('legalisir.ubah'), 403);
        $this->pastikanBerwenangAlumni($alumni);

        $data = $request->validate([
            'jenis_dokumen' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:10'],
        ], [
            'jenis_dokumen.required' => 'Pilih dokumen yang akan dilegalisir.',
            'jumlah.required' => 'Jumlah salinan wajib diisi.',
            'jumlah.max' => 'Maksimal 10 salinan per pengajuan.',
        ]);

        $legalisir = Legalisir::create([
            'alumni_id' => $alumni->id,
            'jenis_dokumen' => $data['jenis_dokumen'],
            'jumlah' => $data['jumlah'],
            'status' => 'menunggu',
        ]);

        CatatanAktivitas::catat('ajukan_legalisir', $legalisir, [
            'alumni_id' => $alumni->id,
            'jenis_dokumen' => $legalisir->jenis_dokumen,
            'jumlah' => $legalisir->jumlah,
        ]);

        return back()->with(
            'success',
            'Pengajuan legalisir untuk '.($alumni->nama ?: 'alumni').' berhasil dibuat.'
        );
    }

    public function proses(Request $request, Legalisir $legalisir)
    {
        abort_unless($request->user()->bisa('legalisir.ubah'), 403);
        $this->pastikanBerwenang($legalisir);
        Gate::authorize('proses', $legalisir);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Legalisir::STATUS))],
            'catatan' => [
                Rule::requiredIf(fn () => $request->input('status') === 'ditolak'),
                'nullable',
                'string',
                'max:1000',
            ],
            'file_hasil' => [
                Rule::requiredIf(fn () => $request->input('status') === 'selesai' && blank($legalisir->file_hasil)),
                'nullable',
                'file',
                'mimes:pdf',
                'max:10240',
            ],
        ], [
            'status.required' => 'Status pengajuan wajib dipilih.',
            'status.in' => 'Status pengajuan tidak dikenali.',
            'catatan.required' => 'Catatan wajib diisi bila menolak pengajuan agar alumni tahu alasannya.',
            'file_hasil.required' => 'Unggah berkas legalisir (PDF) sebelum status Selesai agar dapat diunduh alumni.',
            'file_hasil.mimes' => 'Berkas legalisir harus berformat PDF.',
            'file_hasil.max' => 'Ukuran berkas legalisir maksimal 10 MB.',
            'file_hasil.uploaded' => 'Berkas gagal diunggah. Pastikan ukuran berkas tidak melebihi batas upload server.',
        ]);

        $path = $legalisir->file_hasil;

        if ($request->hasFile('file_hasil')) {
            if (filled($path)) {
                Storage::disk('public')->delete($path);
            }

            $path = $request->file('file_hasil')->store('legalisir/'.$legalisir->alumni_id, 'public');
        }

        $legalisir->update([
            'status' => $data['status'],
            'catatan' => $data['catatan'] ?? null,
            'file_hasil' => $path,
            'diproses_oleh' => auth()->id(),
        ]);

        CatatanAktivitas::catat('proses_legalisir', $legalisir, [
            'alumni_id' => $legalisir->alumni_id,
            'status' => $legalisir->status,
        ], $data['catatan'] ?? null);

        $nama = $legalisir->alumni?->nama ?: 'alumni';
        $pesan = match ($legalisir->status) {
            'diproses' => 'Pengajuan legalisir '.$nama.' mulai diproses.',
            'selesai' => 'Berkas legalisir '.$nama.' berhasil dikirim ke akun alumni dan siap diunduh.',
            'ditolak' => 'Pengajuan legalisir '.$nama.' ditolak.',
            default => 'Pengajuan legalisir '.$nama.' dikembalikan ke status Menunggu.',
        };

        return back()->with('success', $pesan);
    }

    private function pastikanBerwenang(Legalisir $legalisir): void
    {
        $alumni = $legalisir->alumni;

        abort_unless($alumni, 404, 'Data alumni tidak ditemukan.');

        $this->pastikanBerwenangAlumni($alumni);
    }

    private function pastikanBerwenangAlumni(Alumni $alumni): void
    {
        $user = auth()->user();

        if ($alumni->santri_id) {
            abort_unless(
                Akademik::santriQuery($user)->whereKey($alumni->santri_id)->exists(),
                403,
                'Data alumni ini bukan milik jenjang yang Anda tangani.'
            );

            return;
        }

        abort_unless(
            Akses::cocokJenjang($user, $alumni->jenjang),
            403,
            'Data alumni ini berada di luar jenjang yang Anda tangani.'
        );
    }
}
