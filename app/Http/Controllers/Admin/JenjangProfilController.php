<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Konten;
use App\Support\GambarPublik;
use App\Support\KontenJenjang;
use Illuminate\Http\Request;

/**
 * Pengelolaan konten halaman jenjang (MDTA, MTs, MA, dst.).
 *
 * Nilai disimpan di tabel `konten` dengan key `jenjang_{slug}_{field}`.
 * Field yang belum pernah disimpan otomatis memakai nilai bawaan
 * App\Support\DataJenjang, jadi halaman publik tetap utuh.
 */
class JenjangProfilController extends Controller
{
    private const GAMBAR = ['logo' => 'Logo', 'banner' => 'Banner', 'ketua_foto' => 'Foto ketua'];

    public function index()
    {
        $daftar = [];

        foreach (KontenJenjang::semuaSlug() as $slug) {
            $p = KontenJenjang::untuk($slug);

            if ($p === null) {
                continue;
            }

            $daftar[] = [
                'slug' => $slug,
                'label' => KontenJenjang::LABELS[$slug] ?? $p['nama'],
                'nama' => $p['nama'],
                'kode' => $p['kode'],
                'ikon' => $p['ikon'],
                'tagline' => $p['tagline'],
                'logo_url' => $p['logo_url'],
                'banner_url' => $p['banner_url'],
                'diubah' => KontenJenjang::jumlahDiubah($slug),
                'disembunyikan' => count(array_filter($p['tampil'], fn ($tampil) => ! $tampil)),
            ];
        }

        return view('dashboard.jenjang-profil.index', compact('daftar'));
    }

    public function edit(string $slug)
    {
        $p = $this->data($slug);
        $mentah = KontenJenjang::mentah($slug);
        $bidang = KontenJenjang::bidang();
        $sections = KontenJenjang::SECTIONS;
        $tampil = $p['tampil'];

        // Panel unggah gambar utama: logo, banner, dan foto ketua.
        $gambar = [
            'logo' => [
                'label' => 'Logo jenjang',
                'hint' => 'Tampil di kartu beranda dan hero halaman jenjang.',
                'url' => $p['logo_url'],
                'kotak' => 'aspect-square',
                'gambar' => 'object-contain p-3',
                'tersimpan' => trim((string) ($mentah['logo'] ?? '')) !== '',
            ],
            'banner' => [
                'label' => 'Foto banner',
                'hint' => 'Tampil di bagian atas halaman jenjang dan daftar jenjang.',
                'url' => $p['banner_url'],
                'kotak' => 'aspect-video',
                'gambar' => 'object-cover',
                'tersimpan' => trim((string) ($mentah['banner'] ?? '')) !== '',
            ],
            'ketua_foto' => [
                'label' => 'Foto ketua jenjang',
                'hint' => 'Tampil di kartu sambutan dan struktur organisasi.',
                'url' => $p['ketua']['foto_url'],
                'kotak' => 'aspect-square',
                'gambar' => 'object-cover object-top',
                'tersimpan' => trim((string) ($mentah['ketua_foto'] ?? '')) !== '',
            ],
        ];

        return view('dashboard.jenjang-profil.edit', compact('p', 'mentah', 'bidang', 'slug', 'sections', 'tampil', 'gambar'));
    }

    public function update(Request $request, string $slug)
    {
        $this->data($slug);

        $request->validate([
            'items' => ['nullable', 'array'],
            'items.*' => ['nullable', 'string', 'max:20000'],
            'sections' => ['nullable', 'array'],
            'sections.*' => ['nullable', 'boolean'],
            'reset_group' => ['nullable', 'string', 'in:'.implode(',', array_keys(KontenJenjang::GRUP_FIELDS))],
            'banner_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'ketua_foto_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'logo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'logo_file.image' => 'Logo harus berupa gambar.',
            'logo_file.mimes' => 'Logo harus berformat JPG, PNG, atau WebP.',
            'logo_file.max' => 'Ukuran logo maksimal 3 MB.',
            'banner_file.image' => 'Banner harus berupa gambar.',
            'banner_file.mimes' => 'Banner harus berformat JPG, PNG, atau WebP.',
            'banner_file.max' => 'Ukuran banner maksimal 3 MB.',
            'ketua_foto_file.image' => 'Foto ketua harus berupa gambar.',
            'ketua_foto_file.mimes' => 'Foto ketua harus berformat JPG, PNG, atau WebP.',
            'ketua_foto_file.max' => 'Ukuran foto ketua maksimal 3 MB.',
        ]);

        // Tombol "Reset isi section": kembalikan satu kelompok field ke bawaan.
        if ($request->filled('reset_group')) {
            $this->resetGrup($slug, (string) $request->input('reset_group'));

            return redirect()
                ->route('admin.jenjang-profil.edit', $slug)
                ->with('success', 'Isi section berhasil direset ke nilai bawaan.');
        }

        // Simpan status tampil/sembunyi tiap section.
        $visibilitas = [];

        foreach (array_keys(KontenJenjang::SECTIONS) as $section) {
            $visibilitas[$section] = $request->boolean('sections.'.$section);
        }

        $sectionsKey = KontenJenjang::key($slug, 'sections');

        if (in_array(false, $visibilitas, true)) {
            Konten::updateOrCreate(
                ['key' => $sectionsKey],
                ['value' => json_encode($visibilitas), 'type' => 'json']
            );
        } else {
            // Semua tampil = tidak perlu menyimpan apa pun.
            Konten::where('key', $sectionsKey)->delete();
        }

        $items = (array) $request->input('items', []);

        foreach (KontenJenjang::FIELDS as $field) {
            // Gambar hanya diubah lewat unggahan/hapus di bawah, bukan nilai teks.
            if (array_key_exists($field, self::GAMBAR)) {
                continue;
            }

            if (! array_key_exists($field, $items)) {
                continue;
            }

            $value = trim((string) $items[$field]);

            Konten::updateOrCreate(
                ['key' => KontenJenjang::key($slug, $field)],
                ['value' => $value, 'type' => $this->tipeUntuk($value)]
            );
        }

        // Unggah gambar baru menggantikan nilai teks pada field terkait.
        foreach (self::GAMBAR as $field => $label) {
            $input = $field.'_file';
            $key = KontenJenjang::key($slug, $field);

            if ($request->hasFile($input)) {
                $this->hapusGambarLama($key);

                $path = $request->file($input)->store('konten/jenjang/'.$slug, 'public');

                Konten::updateOrCreate(
                    ['key' => $key],
                    ['value' => $path, 'type' => 'image']
                );

                continue;
            }

            // Tombol hapus: kembali ke gambar bawaan.
            if ($request->boolean('hapus_'.$field)) {
                $this->hapusGambarLama($key);
                Konten::where('key', $key)->delete();
            }
        }

        return redirect()
            ->route('admin.jenjang-profil.edit', $slug)
            ->with('success', 'Konten jenjang berhasil disimpan.');
    }

    public function reset(string $slug)
    {
        $this->data($slug);

        $rows = Konten::query()
            ->whereIn('key', KontenJenjang::semuaKey($slug))
            ->get();

        foreach ($rows as $row) {
            $field = substr($row->key, strlen(KontenJenjang::key($slug, '')));

            if (array_key_exists($field, self::GAMBAR)) {
                GambarPublik::hapus($row->value);
            }

            $row->delete();
        }

        return redirect()
            ->route('admin.jenjang-profil.edit', $slug)
            ->with('success', 'Konten jenjang dikembalikan ke nilai bawaan.');
    }

    /** Hapus simpanan satu kelompok field agar kembali ke nilai bawaan. */
    private function resetGrup(string $slug, string $grup): void
    {
        foreach (KontenJenjang::GRUP_FIELDS[$grup] ?? [] as $field) {
            $key = KontenJenjang::key($slug, $field);

            if (array_key_exists($field, self::GAMBAR)) {
                $this->hapusGambarLama($key);
            }

            Konten::where('key', $key)->delete();
        }
    }

    /** Pastikan slug valid, lalu kembalikan data tampilan publiknya. */
    private function data(string $slug): array
    {
        abort_unless(KontenJenjang::ada($slug), 404);

        $p = KontenJenjang::untuk($slug);

        abort_unless($p, 404);

        return $p;
    }

    /** Hapus gambar lama hanya bila tersimpan di disk `public`. */
    private function hapusGambarLama(string $key): void
    {
        $lama = Konten::getVal($key);

        if ($lama) {
            GambarPublik::hapus($lama);
        }
    }

    private function tipeUntuk(string $value): string
    {
        return (str_contains($value, "\n") || mb_strlen($value) > 120) ? 'textarea' : 'text';
    }
}
