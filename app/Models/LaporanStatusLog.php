<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanStatusLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'laporan_status_log';

    protected $fillable = ['laporan_bulanan_id', 'status_dari', 'status_ke', 'catatan', 'oleh'];

    public function laporanBulanan(): BelongsTo
    {
        return $this->belongsTo(LaporanBulanan::class);
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'oleh');
    }

    public function isPengembalian(): bool
    {
        return $this->status_ke === 'draft' && $this->status_dari !== null;
    }

    public function labelAksi(): string
    {
        return match (true) {
            $this->isPengembalian() && $this->status_dari === 'diajukan_ke_ks' => 'Dikembalikan oleh Kepala Sekolah',
            $this->isPengembalian() => 'Dikembalikan oleh Korwil',
            $this->status_ke === 'diajukan_ke_ks' => 'Diajukan ke Kepala Sekolah',
            $this->status_ke === 'dikirim' => 'Disetujui Kepala Sekolah, dikirim ke Korwil',
            $this->status_ke === 'divalidasi' => 'Divalidasi Korwil',
            default => $this->status_ke,
        };
    }
}
