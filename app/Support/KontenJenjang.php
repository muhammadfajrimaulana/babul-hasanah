<?php

namespace App\Support;

use App\Models\Konten;

/**
 * Sumber data halaman jenjang yang bisa diedit dari dashboard.
 *
 * Nilai bawaan berasal dari App\Support\DataJenjang untuk tujuh jenjang
 * bawaan, dan dari data tabel `jenjang` untuk jenjang tambahan. Admin hanya
 * menyimpan bagian yang diubah, dengan key `jenjang_{slug}_{field}` di
 * tabel `konten`, sehingga tidak perlu migrasi baru dan halaman publik
 * tetap tampil walau belum pernah diedit.
 */
class KontenJenjang
{
    public const SLUGS = DataJenjang::SLUGS;

    public const LABELS = [
        'mdta' => 'Madrasah Diniyah Takmiliyah (MDTA)',
        'pps-wustha' => 'Pendidikan Pesantren Salafiyah Wustha',
        'mts' => 'Madrasah Tsanawiyah (MTs)',
        'ma' => 'Madrasah Aliyah (MA)',
        'pdf-wustha' => 'Pendidikan Diniyah Formal Wustha',
        'pdf-ulya' => 'Pendidikan Diniyah Formal Ulya',
        'mahad-aly' => 'Ma’had ‘Aly',
    ];

    /**
     * Semua slug yang punya halaman publik: tujuh jenjang bawaan ditambah
     * jenjang tambahan dari Dashboard Jenjang (tabel `jenjang`).
     *
     * @return array<int, string>
     */
    public static function semuaSlug(): array
    {
        return array_values(array_map(
            static fn (array $jenjang): string => (string) $jenjang['slug'],
            Jenjang::daftarLengkap()
        ));
    }

    /** Cek apakah slug termasuk jenjang yang dikenal (bawaan atau tambahan). */
    public static function ada(string $slug): bool
    {
        return in_array($slug, self::semuaSlug(), true);
    }

    /**
     * Section halaman publik yang bisa ditampilkan/disembunyikan admin.
     * Menyembunyikan section tidak menghapus isinya, sehingga bisa
     * ditampilkan kembali kapan saja.
     */
    public const SECTIONS = [
        'profil' => [
            'label' => 'Profil Program',
            'ikon' => 'fa-circle-info',
            'desc' => 'Paragraf "Tentang program" beserta tombol baca selengkapnya.',
        ],
        'sambutan' => [
            'label' => 'Sambutan Ketua',
            'ikon' => 'fa-user-tie',
            'desc' => 'Kartu foto, nama, jabatan, dan kutipan sambutan ketua jenjang.',
        ],
        'fakta' => [
            'label' => 'Informasi Program',
            'ikon' => 'fa-list',
            'desc' => 'Kartu ringkas berisi fakta dan data singkat program.',
        ],
        'visi' => [
            'label' => 'Visi, Misi, Tujuan & Strategi',
            'ikon' => 'fa-bullseye',
            'desc' => 'Tab arah, tujuan, dan strategi pembelajaran.',
        ],
        'keunggulan' => [
            'label' => 'Kenapa Memilih',
            'ikon' => 'fa-star',
            'desc' => 'Kartu alasan santri dan orang tua memilih jenjang ini.',
        ],
        'kurikulum' => [
            'label' => 'Fokus Kurikulum',
            'ikon' => 'fa-book-open',
            'desc' => 'Kelompok mata pelajaran dan fokus pembelajaran.',
        ],
        'capaian' => [
            'label' => 'Capaian & Kegiatan',
            'ikon' => 'fa-list-check',
            'desc' => 'Capaian lulusan dan kegiatan khas jenjang.',
        ],
        'prospek' => [
            'label' => 'Prospek Karir Lulusan',
            'ikon' => 'fa-briefcase',
            'desc' => 'Kartu peluang dan peran lulusan di masyarakat.',
        ],
        'cta' => [
            'label' => 'Ajakan Pendaftaran (CTA)',
            'ikon' => 'fa-bullhorn',
            'desc' => 'Kotak ajakan mendaftar beserta dua tombolnya.',
        ],
    ];

    /** Pemetaan kelompok form admin ke field yang direset bersamanya. */
    public const GRUP_FIELDS = [
        'identitas' => ['nama', 'kode', 'ikon', 'tagline', 'logo', 'banner', 'deskripsi'],
        'visi' => ['visi', 'misi', 'tujuan', 'strategi'],
        'fakta' => ['fakta', 'keunggulan'],
        'kurikulum' => ['kurikulum_intro', 'kurikulum', 'capaian', 'kegiatan'],
        'prospek' => ['prospek', 'cta_note'],
        'ketua' => ['ketua_nama', 'ketua_jabatan', 'ketua_foto', 'ketua_sambutan'],
    ];

    /** Field teks tunggal yang disimpan apa adanya. */
    private const TEKS = [
        'nama', 'kode', 'ikon', 'tagline', 'logo', 'banner', 'kurikulum_intro',
        'visi', 'cta_note', 'ketua_nama', 'ketua_jabatan', 'ketua_foto', 'ketua_sambutan',
    ];

    /** Field daftar baris (satu baris = satu butir / paragraf). */
    private const BARIS = ['deskripsi', 'capaian', 'kegiatan', 'misi', 'tujuan', 'strategi'];

    /** Field tabel berpemisah pipa. */
    private const TABEL = ['fakta', 'kurikulum', 'keunggulan', 'prospek'];

    /** Semua field yang bisa diedit, untuk validasi & reset. */
    public const FIELDS = [
        'nama', 'kode', 'ikon', 'tagline', 'logo', 'banner', 'deskripsi',
        'visi', 'misi', 'tujuan', 'strategi',
        'fakta', 'keunggulan',
        'kurikulum_intro', 'kurikulum', 'capaian', 'kegiatan',
        'prospek', 'cta_note',
        'ketua_nama', 'ketua_jabatan', 'ketua_foto', 'ketua_sambutan',
    ];

    public static function key(string $slug, string $field): string
    {
        return 'jenjang_'.$slug.'_'.$field;
    }

    /**
     * Key konten yang benar-benar milik satu jenjang.
     *
     * Prefix memakai `LIKE` hanya sebagai penyaring awal karena underscore
     * adalah wildcard. Contohnya `pdf-wustha` bisa ikut mencocokkan
     * `pdf-wustha-2`, sehingga hasilnya difilter ulang secara persis di PHP.
     *
     * @return array<int, string>
     */
    public static function semuaKey(string $slug): array
    {
        $prefix = self::key($slug, '');

        return Konten::query()
            ->where('key', 'like', 'jenjang_%')
            ->pluck('key')
            ->filter(static fn ($key): bool => str_starts_with((string) $key, $prefix))
            ->values()
            ->all();
    }

    /**
     * Cocokkan kode jenjang pada Struktur Organisasi (mis. "PPS Wustha")
     * dengan slug halaman jenjang (mis. "pps-wustha").
     */
    public static function slugDariKode(?string $kode): ?string
    {
        $kode = strtolower(trim((string) $kode));
        $kode = str_replace(['’', '‘', "'", '`', '"'], '', $kode);
        $kode = trim((string) preg_replace('/[^a-z0-9]+/', '-', $kode), '-');

        return in_array($kode, self::SLUGS, true) ? $kode : null;
    }

    /**
     * URL foto ketua yang benar-benar diunggah admin untuk halaman jenjang.
     * Null bila belum ada unggahan, agar pemanggil bisa memakai foto lain.
     */
    public static function fotoKetuaUpload(string $slug): ?string
    {
        $stored = Konten::getVal(self::key($slug, 'ketua_foto'));

        return $stored ? GambarPublik::dariStorage($stored) : null;
    }

    public static function untuk(string $slug): ?array
    {
        $mentah = self::mentah($slug);

        if ($mentah === null) {
            return null;
        }

        $bawaan = DataJenjang::untuk($slug);

        return [
            'slug' => $slug,
            'tampil' => self::sectionVisibility($slug),
            'judul_halaman' => self::judulHalaman($mentah['nama'], $mentah['kode']),
            'kode' => $mentah['kode'],
            'nama' => $mentah['nama'],
            'ikon' => $mentah['ikon'] ?: 'fa-graduation-cap',
            'logo' => $mentah['logo'],
            'logo_url' => self::gambarLogo($mentah['logo'], $slug),
            'banner' => $mentah['banner'],
            'banner_url' => self::gambarBanner($mentah['banner']),
            'tagline' => $mentah['tagline'],
            'deskripsi' => self::keBaris($mentah['deskripsi']),
            'fakta' => self::keTabel($mentah['fakta'], 3),
            'visi' => $mentah['visi'],
            'misi' => self::keBaris($mentah['misi']),
            'tujuan' => self::keBaris($mentah['tujuan']),
            'strategi' => self::keBaris($mentah['strategi']),
            'keunggulan' => self::keTabel($mentah['keunggulan'], 3),
            'kurikulum_intro' => $mentah['kurikulum_intro'],
            'kurikulum' => self::keKurikulum($mentah['kurikulum']),
            'capaian' => self::keBaris($mentah['capaian']),
            'kegiatan' => self::keBaris($mentah['kegiatan']),
            'prospek' => self::keTabel($mentah['prospek'], 3),
            'cta_note' => $mentah['cta_note'],
            'ketua' => [
                'nama' => $mentah['ketua_nama'],
                'jabatan' => $mentah['ketua_jabatan'],
                'foto' => $mentah['ketua_foto'],
                'foto_url' => self::gambarKetua($mentah['ketua_foto']),
                'sambutan' => $mentah['ketua_sambutan'],
            ],
            'bawaan' => $bawaan,
        ];
    }

    /**
     * Nilai datar (string) untuk prefill form admin.
     * Urutan penggabungan: bawaan DataJenjang → tambahan → simpanan admin.
     */
    public static function mentah(string $slug): ?array
    {
        $dasar = self::bawaanMentah($slug);

        if ($dasar === null) {
            return null;
        }

        $stored = Konten::query()
            ->whereIn('key', self::semuaKey($slug))
            ->pluck('value', 'key');

        foreach (array_keys($dasar) as $field) {
            $key = self::key($slug, $field);

            if ($stored->has($key)) {
                $dasar[$field] = (string) $stored[$key];
            }
        }

        return $dasar;
    }

    /** Jumlah field yang sudah disimpan admin, untuk penanda di daftar. */
    public static function jumlahDiubah(string $slug): int
    {
        return Konten::query()
            ->whereIn('key', self::semuaKey($slug))
            ->where('key', '!=', self::key($slug, 'sections'))
            ->count();
    }

    /**
     * Status tampil tiap section (bawaan: semua tampil).
     * Disimpan sebagai JSON pada key `jenjang_{slug}_sections`.
     */
    public static function sectionVisibility(string $slug): array
    {
        $hasil = array_fill_keys(array_keys(self::SECTIONS), true);
        $raw = Konten::getVal(self::key($slug, 'sections'));

        if (! $raw) {
            return $hasil;
        }

        $simpan = json_decode((string) $raw, true);

        if (! is_array($simpan)) {
            return $hasil;
        }

        foreach ($hasil as $section => $bawaan) {
            if (array_key_exists($section, $simpan)) {
                $hasil[$section] = (bool) $simpan[$section];
            }
        }

        return $hasil;
    }

    /** Definisi kelompok field untuk form admin. */
    public static function bidang(): array
    {
        return [
            [
                'key' => 'identitas',
                'judul' => 'Identitas & Banner',
                'ikon' => 'fa-id-card',
                'desc' => 'Nama, kode, ikon, tagline, foto banner, dan paragraf pengantar.',
                'fields' => [
                    ['key' => 'nama', 'label' => 'Nama jenjang', 'tipe' => 'text', 'hint' => 'Contoh: Madrasah Diniyah Takmiliyah'],
                    ['key' => 'kode', 'label' => 'Kode singkat', 'tipe' => 'text', 'hint' => 'Singkatan yang tampil di kartu, misalnya MDTA.'],
                    ['key' => 'ikon', 'label' => 'Ikon jenjang', 'tipe' => 'text', 'hint' => 'Pilih ikon yang mewakili jenjang ini.'],
                    ['key' => 'tagline', 'label' => 'Tagline / ringkasan', 'tipe' => 'textarea', 'hint' => 'Satu kalimat yang tampil di bawah judul dan di kartu beranda.'],
                    ['key' => 'logo', 'label' => 'Logo jenjang', 'tipe' => 'image', 'hint' => 'Tampil di kartu beranda dan hero halaman jenjang. Kosongkan untuk memakai logo Dashboard Jenjang.'],
                    ['key' => 'banner', 'label' => 'Foto banner', 'tipe' => 'image', 'hint' => 'Foto mendatar. Kosongkan untuk memakai gambar bawaan.'],
                    ['key' => 'deskripsi', 'label' => 'Deskripsi program', 'tipe' => 'lines', 'hint' => 'Tulis satu paragraf per kotak. Paragraf kedua dan seterusnya bisa dibuka lewat "Baca Selengkapnya".'],
                ],
            ],
            [
                'key' => 'ketua',
                'judul' => 'Sambutan Ketua Jenjang',
                'ikon' => 'fa-user-tie',
                'desc' => 'Foto, nama, jabatan, dan kutipan sambutan yang tampil di bagian Sambutan.',
                'fields' => [
                    ['key' => 'ketua_nama', 'label' => 'Nama ketua', 'tipe' => 'text', 'hint' => 'Contoh: Ust. Ahmad Fauzi'],
                    ['key' => 'ketua_jabatan', 'label' => 'Jabatan', 'tipe' => 'text', 'hint' => 'Contoh: Ketua MDTA'],
                    ['key' => 'ketua_foto', 'label' => 'Foto ketua jenjang', 'tipe' => 'image', 'hint' => 'Foto potret. Foto ini juga tampil di halaman Struktur Organisasi bagian "Ketua jenjang pendidikan".'],
                    ['key' => 'ketua_sambutan', 'label' => 'Sambutan', 'tipe' => 'textarea', 'hint' => 'Kutipan sambutan singkat.'],
                ],
            ],
            [
                'key' => 'visi',
                'judul' => 'Visi, Misi, Tujuan & Strategi',
                'ikon' => 'fa-bullseye',
                'desc' => 'Isi tab arah dan tujuan program.',
                'fields' => [
                    ['key' => 'visi', 'label' => 'Visi', 'tipe' => 'textarea', 'hint' => 'Satu paragraf pernyataan visi.'],
                    ['key' => 'misi', 'label' => 'Misi', 'tipe' => 'lines', 'hint' => 'Tambahkan butir misi satu per satu.'],
                    ['key' => 'tujuan', 'label' => 'Tujuan', 'tipe' => 'lines', 'hint' => 'Tambahkan butir tujuan satu per satu.'],
                    ['key' => 'strategi', 'label' => 'Strategi', 'tipe' => 'lines', 'hint' => 'Tambahkan butir strategi satu per satu.'],
                ],
            ],
            [
                'key' => 'fakta',
                'judul' => 'Fakta & Keunggulan',
                'ikon' => 'fa-star',
                'desc' => 'Kartu informasi singkat dan alasan memilih jenjang.',
                'fields' => [
                    ['key' => 'fakta', 'label' => 'Fakta singkat', 'tipe' => 'rows3', 'hint' => 'Kartu informasi singkat: pilih ikon, tulis judul, lalu isi nilainya.'],
                    ['key' => 'keunggulan', 'label' => 'Kenapa memilih', 'tipe' => 'rows3', 'hint' => 'Kartu alasan memilih jenjang: pilih ikon, tulis judul dan penjelasannya.'],
                ],
            ],
            [
                'key' => 'kurikulum',
                'judul' => 'Kurikulum & Kegiatan',
                'ikon' => 'fa-book-open',
                'desc' => 'Fokus kurikulum, capaian lulusan, dan kegiatan khas.',
                'fields' => [
                    ['key' => 'kurikulum_intro', 'label' => 'Pengantar kurikulum', 'tipe' => 'textarea', 'hint' => 'Kalimat pembuka di bagian Fokus Kurikulum.'],
                    ['key' => 'kurikulum', 'label' => 'Kelompok kurikulum', 'tipe' => 'rows3', 'hint' => 'Kartu mata pelajaran: pilih ikon, tulis judul, lalu tambahkan materi yang dipelajari.'],
                    ['key' => 'capaian', 'label' => 'Capaian lulusan', 'tipe' => 'lines', 'hint' => 'Tambahkan capaian lulusan satu per satu.'],
                    ['key' => 'kegiatan', 'label' => 'Kegiatan khas', 'tipe' => 'lines', 'hint' => 'Tambahkan kegiatan khas satu per satu.'],
                ],
            ],
            [
                'key' => 'prospek',
                'judul' => 'Prospek & Ajakan',
                'ikon' => 'fa-briefcase',
                'desc' => 'Prospek lulusan dan catatan pendaftaran pada kotak ajakan.',
                'fields' => [
                    ['key' => 'prospek', 'label' => 'Prospek karir lulusan', 'tipe' => 'rows3', 'hint' => 'Kartu prospek karier: pilih ikon, tulis judul dan penjelasannya.'],
                    ['key' => 'cta_note', 'label' => 'Catatan pendaftaran', 'tipe' => 'textarea', 'hint' => 'Tampil di kotak ajakan, di bawah judul.'],
                ],
            ],
        ];
    }

    // ------------------------------------------------------------------
    // Nilai bawaan
    // ------------------------------------------------------------------

    private static function bawaanMentah(string $slug): ?array
    {
        $d = DataJenjang::untuk($slug) ?? self::dataKustom($slug);

        if ($d === null) {
            return null;
        }

        $tambahan = self::tambahan($slug, $d);

        return [
            'nama' => $d['nama'],
            'kode' => $d['kode'],
            'ikon' => $d['ikon'],
            'tagline' => $d['tagline'],
            'logo' => '',
            'banner' => $d['banner'],
            'deskripsi' => implode("\n", $d['deskripsi']),
            'fakta' => self::rangkaiTabel($d['fakta']),
            'kurikulum_intro' => $d['kurikulum_intro'],
            'kurikulum' => implode("\n", array_map(
                fn (array $g) => $g['ikon'].'|'.$g['judul'].'|'.implode(', ', $g['items']),
                $d['kurikulum']
            )),
            'capaian' => implode("\n", $d['capaian']),
            'kegiatan' => implode("\n", $d['kegiatan']),
            'ketua_nama' => $d['ketua']['nama'],
            'ketua_jabatan' => $d['ketua']['jabatan'],
            'ketua_foto' => $d['ketua']['foto'],
            'ketua_sambutan' => $d['ketua']['sambutan'],
        ] + $tambahan;
    }

    /**
     * Data bawaan untuk jenjang tambahan yang dibuat dari Dashboard Jenjang.
     *
     * Admin hanya mengisi identitas singkat (nama, kode, ikon, deskripsi),
     * jadi halaman publik otomatis dibuat dari data itu dengan susunan yang
     * sama seperti jenjang bawaan. Isi lain tetap bisa dilengkapi lewat menu
     * Profil Jenjang.
     */
    private static function dataKustom(string $slug): ?array
    {
        $jenjang = Jenjang::cari($slug);

        if ($jenjang === null || empty($jenjang['kustom'])) {
            return null;
        }

        $nama = trim((string) ($jenjang['nama'] ?? ''));

        if ($nama === '') {
            return null;
        }

        $kode = trim((string) ($jenjang['kode'] ?? ''));
        $kode = $kode !== '' ? $kode : $nama;
        $deskripsi = trim((string) ($jenjang['deskripsi'] ?? ''));

        $paragraf = $deskripsi !== ''
            ? $deskripsi
            : $nama.' merupakan bagian dari jenjang pendidikan Pondok Pesantren Babul Hasanah.';

        return [
            'judul_halaman' => $nama,
            'kode' => $kode,
            'nama' => $nama,
            'ikon' => (string) ($jenjang['ikon'] ?: 'fa-graduation-cap'),
            'banner' => '',
            'tagline' => $deskripsi !== '' ? $deskripsi : $nama,
            'deskripsi' => [$paragraf],
            'fakta' => [
                ['fa-graduation-cap', 'Kode jenjang', $kode],
                ['fa-building-columns', 'Penyelenggara', 'Pondok Pesantren Babul Hasanah'],
                ['fa-book-open', 'Program', 'Pendidikan berbasis pesantren'],
            ],
            'kurikulum_intro' => 'Kurikulum disusun bertahap sesuai kebutuhan dan tingkat perkembangan santri.',
            'kurikulum' => [],
            'capaian' => [],
            'kegiatan' => [],
            'ketua' => [
                'nama' => '',
                'jabatan' => '',
                'foto' => '',
                'sambutan' => '',
            ],
        ];
    }

    /**
     * Isi tambahan (visi/misi/tujuan/strategi/keunggulan/prospek/cta_note).
     * MDTA mendapat salinan khusus; jenjang lain memakai pola umum yang
     * tetap relevan dengan nama dan tagline masing-masing.
     */
    private static function tambahan(string $slug, array $d): array
    {
        $nama = $d['nama'];
        $kode = $d['kode'];

        $umum = [
            'visi' => "Menjadi jenjang {$nama} yang unggul dalam pembinaan ilmu agama, adab, dan pengamalan ibadah.",
            'misi' => implode("\n", [
                "Menyelenggarakan pembelajaran {$nama} yang terarah, bertahap, dan mudah dipahami santri.",
                'Membiasakan santri membaca Al-Qur’an, beribadah, dan beradab dalam kehidupan sehari-hari.',
                'Membina akhlak dan kedisiplinan melalui keteladanan guru serta lingkungan pesantren.',
                'Menyiapkan santri melanjutkan ke jenjang pendidikan berikutnya.',
            ]),
            'tujuan' => implode("\n", [
                'Santri menguasai dasar-dasar ilmu agama sesuai tingkatannya.',
                'Santri terbiasa beribadah dengan tata cara yang benar.',
                'Santri memiliki hafalan dan kebiasaan membaca Al-Qur’an.',
                'Santri berakhlak baik kepada guru, orang tua, dan sesama.',
            ]),
            'strategi' => implode("\n", [
                'Pembelajaran bertahap dengan pengulangan dan praktik langsung.',
                'Bimbingan personal dari ustadz dan ustadzah.',
                'Evaluasi rutin bacaan, hafalan, dan pemahaman santri.',
                'Kolaborasi dengan orang tua dalam pembinaan di rumah.',
            ]),
            'keunggulan' => implode("\n", [
                'fa-book-quran|Pembelajaran Al-Qur’an terarah|Bimbingan tahsin dan tahfidz yang bertahap sesuai kemampuan santri.',
                'fa-user-shield|Pembinaan akhlak harian|Adab dan ibadah dibiasakan setiap hari, bukan hanya di dalam kelas.',
                'fa-people-group|Lingkungan pesantren|Santri tumbuh dalam lingkungan yang mendukung belajar, beribadah, dan bersosial.',
            ]),
            'prospek' => implode("\n", [
                'fa-graduation-cap|Melanjutkan ke jenjang berikutnya|Bekal ilmu dan adab untuk masuk ke jenjang pendidikan yang lebih tinggi.',
                'fa-mosque|Pengurus masjid dan musala|Terbiasa mengurus kegiatan ibadah dan kemasyarakatan di lingkungan rumah.',
                'fa-chalkboard-user|Pengajar Al-Qur’an|Mampu mendampingi anak-anak belajar membaca Al-Qur’an dengan benar.',
                'fa-hands-holding-heart|Penggerak kegiatan keagamaan|Siap membantu kegiatan sosial dan keagamaan di tengah masyarakat.',
            ]),
            'cta_note' => 'Pendaftaran santri baru dibuka setiap tahun ajaran. Hubungi admin untuk informasi syarat, biaya, dan jadwal seleksi.',
        ];

        if ($slug !== 'mdta') {
            return $umum;
        }

        return array_merge($umum, [
            'visi' => 'Menjadi madrasah diniyah dasar yang melahirkan santri lancar membaca Al-Qur’an, tertib beribadah, dan berakhlak mulia.',
            'misi' => implode("\n", [
                'Menanamkan kemampuan membaca Al-Qur’an dengan tajwid yang benar sejak dini.',
                'Membiasakan santri melaksanakan ibadah wajib dengan tata cara yang tepat.',
                'Membentuk adab dan akhlak mulia melalui keteladanan guru dan pembiasaan harian.',
                'Menyiapkan santri melanjutkan ke jenjang diniyah atau madrasah berikutnya.',
            ]),
            'tujuan' => implode("\n", [
                'Santri lancar membaca Al-Qur’an dengan tajwid dasar.',
                'Santri hafal surat-surat pendek dan doa sehari-hari.',
                'Santri menjalankan ibadah wajib dengan tata cara yang benar.',
                'Santri beradab kepada orang tua, guru, dan teman.',
            ]),
            'strategi' => implode("\n", [
                'Setoran bacaan dan hafalan setiap hari dengan bimbingan ustadzah.',
                'Praktik langsung wudhu, shalat, dan doa di kelas maupun musala.',
                'Pengulangan materi secara rutin sampai menjadi kebiasaan.',
                'Komunikasi rutin dengan orang tua tentang perkembangan santri.',
            ]),
            'keunggulan' => implode("\n", [
                'fa-book-quran|Belajar Al-Qur’an dari dasar|Dimulai dari huruf hijaiyah, iqra’, hingga tilawah dengan tajwid yang benar.',
                'fa-hands-praying|Praktik ibadah setiap hari|Wudhu, shalat, dan doa dibiasakan langsung agar santri terbiasa dan percaya diri.',
                'fa-heart|Pembinaan adab yang hangat|Guru mendampingi dengan sabar dan keteladanan, bukan hanya menuntut hafalan.',
            ]),
            'prospek' => implode("\n", [
                'fa-graduation-cap|Melanjutkan ke PPS Wustha|Bekal dasar yang kuat untuk masuk jenjang diniyah berikutnya.',
                'fa-school|Melanjutkan ke MTs|Santri siap mengikuti pendidikan formal dengan bekal agama yang baik.',
                'fa-chalkboard-user|Pengajar Al-Qur’an|Mampu membantu mengajar iqra’ dan tilawah di lingkungan rumah.',
                'fa-mosque|Penggerak kegiatan masjid|Terbiasa membantu kegiatan ibadah dan hari besar Islam di masyarakat.',
            ]),
            'cta_note' => 'Pendaftaran santri baru MDTA dibuka setiap tahun ajaran. Hubungi admin untuk informasi syarat, biaya, dan jadwal masuk.',
        ]);
    }

    // ------------------------------------------------------------------
    // Pengurai nilai
    // ------------------------------------------------------------------

    /** Pecah isian teks per baris untuk ditampilkan di form admin. */
    public static function uraiBaris(string $raw): array
    {
        return self::keBaris($raw);
    }

    /** Pecah isian tiga bagian (ikon, judul, isi) untuk form admin. */
    public static function uraiKartu(string $raw): array
    {
        return self::keTabel($raw, 3);
    }

    /** Pecah isian kelompok kurikulum untuk form admin. */
    public static function uraiKurikulum(string $raw): array
    {
        return self::keKurikulum($raw);
    }

    private static function judulHalaman(string $nama, string $kode): string
    {
        $nama = trim($nama);
        $kode = trim($kode);

        if ($kode === '' || mb_stripos($nama, $kode) !== false) {
            return $nama;
        }

        return $nama.' ('.$kode.')';
    }

    private static function keBaris(string $raw): array
    {
        $hasil = [];

        foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
            $line = trim($line);

            if ($line !== '') {
                $hasil[] = $line;
            }
        }

        return $hasil;
    }

    private static function keTabel(string $raw, int $parts): array
    {
        $hasil = [];

        foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $bagian = array_map('trim', explode('|', $line, $parts));

            while (count($bagian) < $parts) {
                $bagian[] = '';
            }

            $hasil[] = $bagian;
        }

        return $hasil;
    }

    private static function keKurikulum(string $raw): array
    {
        $hasil = [];

        foreach (self::keTabel($raw, 3) as $row) {
            $items = array_values(array_filter(array_map('trim', explode(',', $row[2])), fn ($i) => $i !== ''));

            $hasil[] = [
                'ikon' => $row[0] ?: 'fa-book-open',
                'judul' => $row[1],
                'items' => $items,
            ];
        }

        return $hasil;
    }

    private static function rangkaiTabel(array $rows): string
    {
        return implode("\n", array_map(
            fn (array $r) => implode('|', array_map(fn ($v) => (string) $v, $r)),
            $rows
        ));
    }

    // ------------------------------------------------------------------
    // Gambar
    // ------------------------------------------------------------------

    /**
     * Ringkasan kartu beranda: utamakan isian admin (tagline, lalu paragraf
     * pertama deskripsi). Null bila belum ada perubahan, agar beranda memakai
     * deskripsi bawaan yang sudah tampil sebelumnya.
     */
    public static function ringkasanBeranda(string $slug): ?string
    {
        $tagline = trim((string) Konten::getVal(self::key($slug, 'tagline')));

        if ($tagline !== '') {
            return $tagline;
        }

        $deskripsi = trim((string) Konten::getVal(self::key($slug, 'deskripsi')));

        if ($deskripsi === '') {
            return null;
        }

        $paragraf = self::keBaris($deskripsi);

        return $paragraf[0] ?? null;
    }

    public static function gambarBanner(?string $value): string
    {
        return GambarPublik::dariStorage($value) ?? GambarPublik::banner($value);
    }

    /** Logo halaman/card jenjang: unggahan Profil Jenjang, lalu logo Dashboard Jenjang. */
    public static function gambarLogo(?string $value, string $slug): ?string
    {
        $unggah = GambarPublik::dariStorage($value);

        if ($unggah !== null) {
            return $unggah;
        }

        $jenjang = Jenjang::cari($slug);

        return GambarPublik::dariStorage($jenjang['logo'] ?? null);
    }

    public static function gambarKetua(?string $value): string
    {
        return GambarPublik::dariStorage($value) ?? GambarPublik::ketua($value);
    }
}
