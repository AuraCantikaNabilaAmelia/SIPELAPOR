<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Periode extends Model
{
    use HasFactory;

    protected $table = 'periode';

    protected $fillable = ['bulan', 'tahun', 'tenggat_setor', 'status', 'dibuka_oleh'];

    protected function casts(): array
    {
        return [
            'tenggat_setor' => 'date',
        ];
    }

    public function dibukaOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuka_oleh');
    }

    public function laporanBulanan(): HasMany
    {
        return $this->hasMany(LaporanBulanan::class);
    }

    public function rekapMekanisme(): HasOne
    {
        return $this->hasOne(RekapMekanisme::class);
    }

    public function keteranganTenggat(): string
    {
        $sisa = (int) now()->startOfDay()->diffInDays($this->tenggat_setor->copy()->startOfDay(), false);

        return match (true) {
            $sisa > 0 => "{$sisa} hari lagi",
            $sisa === 0 => 'hari ini',
            default => 'lewat '.abs($sisa).' hari',
        };
    }

    public function scopeTerbaruDulu($query)
    {
        return $query->orderByDesc('tahun')->orderByDesc('bulan');
    }

    public function namaBulan(): string
    {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ][$this->bulan] ?? (string) $this->bulan;
    }

    public function label(): string
    {
        return "{$this->namaBulan()} {$this->tahun}";
    }

    /**
     * Periode yang paling akhir sebelum periode ini dibuka (dipakai untuk
     * auto-isi draft dari "laporan bulan lalu").
     */
    public function periodeSebelumnya(): ?self
    {
        return self::where(function ($q) {
            $q->where('tahun', '<', $this->tahun)
                ->orWhere(function ($qq) {
                    $qq->where('tahun', $this->tahun)->where('bulan', '<', $this->bulan);
                });
        })
            ->orderByDesc('tahun')->orderByDesc('bulan')
            ->first();
    }
}
