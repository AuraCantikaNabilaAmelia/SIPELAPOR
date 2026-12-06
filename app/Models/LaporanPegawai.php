<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanPegawai extends Model
{
    use HasFactory;

    protected $table = 'laporan_pegawai';

    public const KONFIRMASI_KELUAR = [
        'mutasi_keluar' => 'Mutasi Keluar',
        'pensiun' => 'Pensiun',
        'meninggal' => 'Meninggal',
        'berhenti' => 'Berhenti',
    ];

    public const ALASAN_MASUK = [
        'pindahan_masuk' => 'Pindahan masuk',
        'cpns_pppk_baru' => 'CPNS/PPPK baru',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'laporan_bulanan_id', 'pegawai_id', 'riwayat_jabatan_id', 'status_kepegawaian_id',
        'golongan_baru_id', 'jabatan_baru_id', 'is_plt',
        'status_konfirmasi', 'alasan', 'nomor_sk', 'tanggal_sk',
        'kelas_diajar', 'mapel_id', 'jam_mengajar', 'absen_s', 'absen_i', 'absen_a', 'is_dikonfirmasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_sk' => 'date',
            'is_plt' => 'boolean',
            'is_dikonfirmasi' => 'boolean',
        ];
    }

    public function laporanBulanan(): BelongsTo
    {
        return $this->belongsTo(LaporanBulanan::class);
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function riwayatJabatan(): BelongsTo
    {
        return $this->belongsTo(RiwayatJabatan::class);
    }

    public function statusKepegawaian(): BelongsTo
    {
        return $this->belongsTo(RefStatusKepegawaian::class, 'status_kepegawaian_id');
    }

    public function golonganBaru(): BelongsTo
    {
        return $this->belongsTo(RefGolongan::class, 'golongan_baru_id');
    }

    public function jabatanBaru(): BelongsTo
    {
        return $this->belongsTo(RefJabatan::class, 'jabatan_baru_id');
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(RefMapel::class, 'mapel_id');
    }

    public function isKeluar(): bool
    {
        return array_key_exists((string) $this->status_konfirmasi, self::KONFIRMASI_KELUAR);
    }

    /**
     * Golongan/jabatan yang berlaku periode ini: usulan baru (belum diterapkan
     * ke master) kalau ada, kalau tidak ikut snapshot riwayat_jabatan.
     */
    public function golonganEfektifId(): ?int
    {
        return $this->golongan_baru_id ?? $this->riwayatJabatan?->golongan_id;
    }

    public function jabatanEfektifId(): ?int
    {
        return $this->jabatan_baru_id ?? $this->riwayatJabatan?->jabatan_id;
    }

    public function isPltEfektif(): bool
    {
        return $this->riwayatJabatan ? $this->riwayatJabatan->is_plt : $this->is_plt;
    }

    /**
     * Versi RiwayatJabatan::bolehDitambahkan() yang dicek terhadap laporan_pegawai
     * periode berjalan, karena riwayat_jabatan baru diubah saat laporan divalidasi.
     */
    public static function bolehDitambahkanDiPeriode(
        int $pegawaiId,
        int $periodeId,
        int $sekolahId,
        int $jabatanId,
        bool $isPlt,
    ): bool {
        $aktifDiSekolahLain = self::query()
            ->where('pegawai_id', $pegawaiId)
            ->where(fn ($q) => $q->whereNull('status_konfirmasi')
                ->orWhereNotIn('status_konfirmasi', array_keys(self::KONFIRMASI_KELUAR)))
            ->whereHas('laporanBulanan', fn ($q) => $q
                ->where('periode_id', $periodeId)
                ->where('sekolah_id', '!=', $sekolahId))
            ->with('riwayatJabatan')
            ->get();

        if ($aktifDiSekolahLain->isEmpty()) {
            return true;
        }

        if ($aktifDiSekolahLain->count() > 1) {
            return false;
        }

        $jabatanBaruKs = RefJabatan::find($jabatanId)?->isKepalaSekolah() ?? false;

        if (! ($isPlt && $jabatanBaruKs)) {
            return false;
        }

        return $aktifDiSekolahLain->every(fn (self $baris) => $baris->isPltEfektif()
            && RefJabatan::find($baris->jabatanEfektifId())?->isKepalaSekolah());
    }
}
