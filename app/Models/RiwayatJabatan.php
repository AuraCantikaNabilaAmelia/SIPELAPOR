<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatJabatan extends Model
{
    use HasFactory;

    protected $table = 'riwayat_jabatan';

    protected $fillable = [
        'pegawai_id',
        'unit',
        'sekolah_id',
        'jabatan_id',
        'golongan_id',
        'tmt_golongan',
        'nomor_sk',
        'tanggal_sk',
        'is_plt',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'tmt_golongan' => 'date',
            'tanggal_sk' => 'date',
            'is_plt' => 'boolean',
            'is_aktif' => 'boolean',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(RefJabatan::class, 'jabatan_id');
    }

    public function golongan(): BelongsTo
    {
        return $this->belongsTo(RefGolongan::class, 'golongan_id');
    }

    /**
     * Aturan inti: satu pegawai hanya boleh aktif di satu sekolah, kecuali
     * sebagai Plt Kepala Sekolah di maksimal 2 sekolah sekaligus.
     */
    public static function bolehDitambahkan(
        int $pegawaiId,
        string $unit,
        ?int $sekolahId,
        int $jabatanId,
        bool $isPlt,
        ?int $kecualiId = null,
    ): bool {
        if ($unit !== 'sekolah') {
            return true;
        }

        $sekolahLainAktif = self::query()
            ->where('pegawai_id', $pegawaiId)
            ->where('unit', 'sekolah')
            ->where('is_aktif', true)
            ->where('sekolah_id', '!=', $sekolahId)
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->with('jabatan')
            ->get();

        if ($sekolahLainAktif->isEmpty()) {
            return true;
        }

        if ($sekolahLainAktif->count() > 1) {
            return false;
        }

        $jabatanBaruKs = RefJabatan::find($jabatanId)?->isKepalaSekolah() ?? false;

        if (! ($isPlt && $jabatanBaruKs)) {
            return false;
        }

        return $sekolahLainAktif->every(
            fn (self $r) => $r->is_plt && $r->jabatan?->isKepalaSekolah()
        );
    }
}
