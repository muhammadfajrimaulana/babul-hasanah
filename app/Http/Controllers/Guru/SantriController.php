<?php

namespace App\Http\Controllers\Guru;

use App\Support\Akademik;
use Illuminate\Http\Request;

class SantriController extends BaseGuruController
{
    public function index(Request $request)
    {
        $this->modul($request, 'guru.santri');

        $guru = $this->guruAktif($request);
        $slug = $this->jenjang($request);
        $user = $request->user();

        $daftarKelas = Akademik::daftarKelas($user, $slug);
        $q = mb_substr(trim((string) $request->input('q', '')), 0, 100);
        $kelas = trim((string) $request->input('kelas', ''));

        if ($kelas !== '' && ! $daftarKelas->contains($kelas)) {
            $kelas = '';
        }

        $base = Akademik::santriQuery($user, $slug);

        $stats = [
            'total' => (clone $base)->count(),
            'laki' => (clone $base)->where('jenis_kelamin', 'L')->count(),
            'perempuan' => (clone $base)->where('jenis_kelamin', 'P')->count(),
            'kelas' => $daftarKelas->count(),
        ];

        $santris = (clone $base)
            ->when($kelas !== '', fn ($query) => $query->where('kelas', $kelas))
            ->when($q !== '', function ($query) use ($q) {
                $needle = '%'.$q.'%';
                $query->where(function ($w) use ($needle) {
                    $w->where('nama_lengkap', 'like', $needle)
                        ->orWhere('nomor_induk', 'like', $needle);
                });
            })
            ->orderBy('nama_lengkap')
            ->paginate(12)
            ->withQueryString();

        return view('dashboard.guru.santri.index', [
            'guru' => $guru,
            'jenjangSlug' => $slug,
            'jenjangInfo' => $this->jenjangInfo($request),
            'filter' => ['q' => $q, 'kelas' => $kelas],
            'daftarKelas' => $daftarKelas,
            'santris' => $santris,
            'stats' => $stats,
        ]);
    }
}
