<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanBulanan extends Model
{
    use HasFactory;

    protected $table = 'laporan_bulanan';

    protected $fillable = [
        'sekolah_id', 'periode_id', 'status', 'hari_sekolah_efektif', 'mulai_diisi_pada',
        'catatan_pengembalian', 'diajukan_pada', 'dikirim_pada', 'divalidasi_pada', 'dibuat_oleh',
    ];

    /**
     * Status untuk pemantauan setor: memecah 'draft' menjadi belum mulai,
     * draft (sedang diisi), dan dikembalikan.
     */
    public const STATUS_MONITORING = [
        'belum_mulai' => 'Belum Mulai',
        'draft' => 'Draft',
        'dikembalikan' => 'Dikembalikan',
        'diajukan_ke_ks' => 'Diajukan ke KS',
        'dikirim' => 'Dikirim',
        'divalidasi' => 'Divalidasi',
    ];

    protected function casts(): array
    {
        return [
            'mulai_diisi_pada' => 'datetime',
            'diajukan_pada' => 'datetime',
            'dikirim_pada' => 'datetime',
            'divalidasi_pada' => 'datetime',
        ];
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function siswa(): HasMany
    {
        return $this->hasMany(LaporanSiswa::class)->orderBy('kelas');
    }

    public function agamaSiswa(): HasMany
    {
        $urutan = collect(LaporanAgamaSiswa::URUTAN_AGAMA);
        $kasus = $urutan->map(fn ($agama, $i) => "WHEN '{$agama}' THEN {$i}")->implode(' ');

        return $this->hasMany(LaporanAgamaSiswa::class)
            ->orderBy('kelas')
            ->orderByRaw("CASE agama {$kasus} ELSE {$urutan->count()} END");
    }

    public function pramuka(): HasMany
    {
        return $this->hasMany(LaporanPramuka::class);
    }

    public function inventaris(): HasMany
    {
        return $this->hasMany(LaporanInventaris::class);
    }

    public function pegawai(): HasMany
    {
        return $this->hasMany(LaporanPegawai::class);
    }

    public function statusLog(): HasMany
    {
        return $this->hasMany(LaporanStatusLog::class)->orderBy('created_at')->orderBy('id');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function diKembalikan(): bool
    {
        return $this->isDraft() && filled($this->catatan_pengembalian);
    }

    public function statusMonitoring(): string
    {
        return match (true) {
            $this->diKembalikan() => 'dikembalikan',
            $this->isDraft() && ! $this->mulai_diisi_pada => 'belum_mulai',
            default => $this->status,
        };
    }

    public function tandaiMulaiDiisi(): void
    {
        if (! $this->mulai_diisi_pada) {
            $this->update(['mulai_diisi_pada' => now()]);
        }
    }

    public function semuaPegawaiDikonfirmasi(): bool
    {
        return $this->pegawai()->where('is_dikonfirmasi', false)->doesntExist();
    }

    public function laporanSebelumnya(): ?self
    {
        $periodeSebelumnya = $this->periode->periodeSebelumnya();

        return $periodeSebelumnya
            ? self::where('sekolah_id', $this->sekolah_id)->where('periode_id', $periodeSebelumnya->id)->first()
            : null;
    }

    public function adaLaporanSebelumnya(): bool
    {
        return $this->laporanSebelumnya() !== null;
    }
}
