<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class AbsensiMengajarGuru extends Model
{
    protected $table = 'absensi_mengajar_guru';

    public const STATUS = ['hadir', 'terlambat', 'izin', 'sakit', 'alpa'];

    public const STATUS_LABEL = [
        'hadir' => 'Hadir',
        'terlambat' => 'Terlambat',
        'izin' => 'Izin',
        'sakit' => 'Sakit',
        'alpa' => 'Alpa',
    ];

    public const VERIFIKASI = [
        'menunggu' => 'Menunggu',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ];

    /** Absen masuk dibuka sekian menit sebelum jam mulai. */
    public const JENDELA_AWAL_MENIT = 20;

    /** Durasi mengajar minimum (menit) sebagai batas bawah. */
    public const DURASI_MINIMUM_MENIT = 15;

    /** Persentase minimal dari durasi jadwal yang harus ditempuh. */
    public const PERSEN_DURASI_MINIMUM = 0.5;

    /** Ukuran maksimal foto bukti (KB). */
    public const FOTO_MAKS_KB = 2048;

    /** Cache hasil pengecekan kolom bukti per proses/permintaan. */
    private static ?bool $siapBuktiCache = null;

    protected $fillable = [
        'jadwal_pelajaran_id',
        'guru_id',
        'tanggal',
        'status',
        'status_verifikasi',
        'jam_masuk',
        'jam_selesai',
        'menit_terlambat',
        'catatan',
        'catatan_verifikasi',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'sumber_input',
        'bukti_foto',
        'materi',
        'jumlah_santri_hadir',
        'durasi_menit',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'menit_terlambat' => 'integer',
        'jumlah_santri_hadir' => 'integer',
        'durasi_menit' => 'integer',
        'diverifikasi_pada' => 'datetime',
    ];

    public static function siap(): bool
    {
        try {
            return Schema::hasTable('absensi_mengajar_guru');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Kolom bukti mengajar sudah tersedia di database?
     * Aman dipanggil sebelum migrasi dijalankan.
     */
    public static function siapBukti(): bool
    {
        if (self::$siapBuktiCache !== null) {
            return self::$siapBuktiCache;
        }

        try {
            return self::$siapBuktiCache = self::siap()
                && Schema::hasColumn('absensi_mengajar_guru', 'bukti_foto')
                && Schema::hasColumn('absensi_mengajar_guru', 'materi')
                && Schema::hasColumn('absensi_mengajar_guru', 'jumlah_santri_hadir')
                && Schema::hasColumn('absensi_mengajar_guru', 'durasi_menit');
        } catch (\Throwable $e) {
            return self::$siapBuktiCache = false;
        }
    }

    public function jadwalPelajaran(): BelongsTo
    {
        return $this->belongsTo(JadwalPelajaran::class, 'jadwal_pelajaran_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function labelStatus(): string
    {
        return self::STATUS_LABEL[$this->status] ?? ucfirst((string) $this->status);
    }

    public function labelVerifikasi(): string
    {
        return self::VERIFIKASI[$this->status_verifikasi] ?? ucfirst((string) $this->status_verifikasi);
    }

    public function jamMasukLabel(): string
    {
        return $this->jam_masuk ? substr((string) $this->jam_masuk, 0, 5) : '-';
    }

    public function jamSelesaiLabel(): string
    {
        return $this->jam_selesai ? substr((string) $this->jam_selesai, 0, 5) : '-';
    }

    /** URL foto bukti mengajar; null bila belum diunggah. */
    public function buktiUrl(): ?string
    {
        if (blank($this->bukti_foto)) {
            return null;
        }

        try {
            return Storage::disk('public')->url((string) $this->bukti_foto);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Durasi mengajar dalam menit (label tampilan). */
    public function labelDurasi(): string
    {
        $menit = $this->durasi_menit;

        if ($menit === null && filled($this->jam_selesai)) {
            $menit = $this->hitungDurasiMenit();
        }

        return $menit !== null ? ((int) $menit).' menit' : '-';
    }

    // ---------------------------------------------------------------------
    // Perhitungan jadwal & waktu
    // ---------------------------------------------------------------------

    /** Gabungkan jam (HH:MM[:SS]) dengan tanggal menjadi Carbon. */
    public static function jamPadaTanggal(?string $jam, ?Carbon $tanggal = null): ?Carbon
    {
        if (blank($jam)) {
            return null;
        }

        $tanggal = $tanggal ?: now();

        try {
            return Carbon::parse($tanggal->toDateString().' '.$jam);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Jendela waktu absen masuk: dibuka 20 menit sebelum jam mulai hingga
     * jadwal berakhir (atau 45 menit setelah mulai bila jam selesai kosong).
     *
     * @return array{buka: ?Carbon, tutup: ?Carbon}
     */
    public static function jendelaMasuk(JadwalPelajaran $jadwal, ?Carbon $tanggal = null): array
    {
        $tanggal = $tanggal ?: now();
        $mulai = self::jamPadaTanggal($jadwal->jam_mulai, $tanggal);

        if (! $mulai) {
            return ['buka' => null, 'tutup' => null];
        }

        $selesai = self::jamPadaTanggal($jadwal->jam_selesai, $tanggal);
        $buka = $mulai->copy()->subMinutes(self::JENDELA_AWAL_MENIT);
        $tutup = $selesai && $selesai->greaterThan($mulai)
            ? $selesai->copy()
            : $mulai->copy()->addMinutes(45);

        return ['buka' => $buka, 'tutup' => $tutup];
    }

    /**
     * Status boleh-tidaknya absen masuk saat ini beserta alasannya.
     *
     * @return array{boleh: bool, pesan: ?string, buka: ?Carbon, tutup: ?Carbon}
     */
    public static function infoMasuk(JadwalPelajaran $jadwal, ?Carbon $tanggal = null): array
    {
        $jendela = self::jendelaMasuk($jadwal, $tanggal);
        $buka = $jendela['buka'];
        $tutup = $jendela['tutup'];

        if (! $buka || ! $tutup) {
            return ['boleh' => true, 'pesan' => null, 'buka' => null, 'tutup' => null];
        }

        $sekarang = now();

        if ($sekarang->lt($buka)) {
            return [
                'boleh' => false,
                'pesan' => 'Absen masuk belum dibuka. Dibuka pukul '.$buka->format('H:i')
                    .' ('.self::JENDELA_AWAL_MENIT.' menit sebelum jadwal).',
                'buka' => $buka,
                'tutup' => $tutup,
            ];
        }

        if ($sekarang->gt($tutup)) {
            return [
                'boleh' => false,
                'pesan' => 'Waktu absen masuk sudah berakhir pukul '.$tutup->format('H:i').'.',
                'buka' => $buka,
                'tutup' => $tutup,
            ];
        }

        return ['boleh' => true, 'pesan' => null, 'buka' => $buka, 'tutup' => $tutup];
    }

    /** Durasi jadwal dalam menit (0 bila jam tidak lengkap). */
    public static function durasiJadwalMenit(JadwalPelajaran $jadwal): int
    {
        $mulai = self::jamPadaTanggal($jadwal->jam_mulai);
        $selesai = self::jamPadaTanggal($jadwal->jam_selesai);

        if (! $mulai || ! $selesai) {
            return 0;
        }

        $menit = (int) round($mulai->diffInMinutes($selesai, false));

        return max(0, $menit);
    }

    /**
     * Durasi mengajar minimum: max(15 menit, 50% durasi jadwal),
     * dan tidak melebihi durasi jadwal itu sendiri.
     */
    public static function durasiMinimal(JadwalPelajaran $jadwal): int
    {
        $rencana = self::durasiJadwalMenit($jadwal);
        $minimal = max(
            self::DURASI_MINIMUM_MENIT,
            (int) ceil($rencana * self::PERSEN_DURASI_MINIMUM)
        );

        if ($rencana > 0 && $minimal > $rencana) {
            $minimal = $rencana;
        }

        return max(1, $minimal);
    }

    /** Waktu aktual guru mulai mengajar (jam masuk, fallback jam mulai jadwal). */
    public function waktuMasuk(?JadwalPelajaran $jadwal = null): ?Carbon
    {
        $jadwal = $jadwal ?: $this->jadwalPelajaran;
        $tanggal = $this->tanggal ?: now();
        $jam = $this->jam_masuk ?: $jadwal?->jam_mulai;

        if (blank($jam)) {
            return null;
        }

        return self::jamPadaTanggal((string) $jam, $tanggal);
    }

    /** Durasi mengajar aktual dari jam masuk ke jam selesai. */
    public function hitungDurasiMenit(): int
    {
        $mulai = $this->waktuMasuk();

        if (! $mulai || blank($this->jam_selesai)) {
            return 0;
        }

        $selesai = self::jamPadaTanggal((string) $this->jam_selesai, $this->tanggal ?: now());

        if (! $selesai) {
            return 0;
        }

        return max(0, (int) floor($mulai->diffInMinutes($selesai, false)));
    }

    /**
     * Status boleh-tidaknya absen selesai saat ini.
     *
     * @return array{boleh: bool, minimal: int, tercapai: int, sisa: int, jam_minimal: ?Carbon, pesan: ?string}
     */
    public function infoSelesai(JadwalPelajaran $jadwal): array
    {
        $minimal = self::durasiMinimal($jadwal);
        $mulai = $this->waktuMasuk($jadwal);

        if (! $mulai) {
            return [
                'boleh' => true,
                'minimal' => $minimal,
                'tercapai' => 0,
                'sisa' => 0,
                'jam_minimal' => null,
                'pesan' => null,
            ];
        }

        $sekarang = now();
        $tercapai = max(0, (int) floor($mulai->diffInMinutes($sekarang, false)));
        $jamMinimal = $mulai->copy()->addMinutes($minimal);
        $boleh = $sekarang->greaterThanOrEqualTo($jamMinimal);
        $sisa = max(0, $minimal - $tercapai);

        return [
            'boleh' => $boleh,
            'minimal' => $minimal,
            'tercapai' => $tercapai,
            'sisa' => $sisa,
            'jam_minimal' => $jamMinimal,
            'pesan' => $boleh
                ? null
                : 'Durasi mengajar minimum '.$minimal.' menit belum tercapai (baru '.$tercapai
                    .' menit). Absen selesai dapat dilakukan pukul '.$jamMinimal->format('H:i')
                    .' ('.$sisa.' menit lagi).',
        ];
    }

    // ---------------------------------------------------------------------
    // Kelengkapan bukti untuk verifikasi admin jenjang
    // ---------------------------------------------------------------------

    /**
     * Daftar alasan absensi belum layak disetujui.
     * Kosong berarti bukti sudah lengkap (termasuk izin/sakit/alpa).
     *
     * @return array<int, string>
     */
    public function alasanBelumLengkap(): array
    {
        if (in_array($this->status, ['izin', 'sakit', 'alpa'], true)) {
            return [];
        }

        $alasan = [];

        if (blank($this->jam_selesai)) {
            $alasan[] = 'Absen selesai mengajar belum dicatat.';
        }

        if (self::siapBukti()) {
            if (blank($this->bukti_foto)) {
                $alasan[] = 'Foto bukti mengajar belum diunggah.';
            }

            if (blank($this->materi)) {
                $alasan[] = 'Materi yang diajarkan belum diisi.';
            }

            if ($this->jumlah_santri_hadir === null) {
                $alasan[] = 'Jumlah santri hadir belum diisi.';
            }

            if (filled($this->jam_selesai)) {
                $minimal = $this->jadwalPelajaran
                    ? self::durasiMinimal($this->jadwalPelajaran)
                    : self::DURASI_MINIMUM_MENIT;
                $durasi = $this->durasi_menit ?? $this->hitungDurasiMenit();

                if ((int) $durasi < $minimal) {
                    $alasan[] = 'Durasi mengajar belum memenuhi batas minimum '.$minimal.' menit.';
                }
            }
        }

        return $alasan;
    }

    public function buktiLengkap(): bool
    {
        return $this->alasanBelumLengkap() === [];
    }
}
