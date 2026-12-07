<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RekapMekanisme extends Model
{
    protected $table = 'rekap_mekanisme';

    public const STATUS = [
        'draft' => 'Draft',
        'menunggu_persetujuan' => 'Menunggu Persetujuan Korwilcam',
        'disetujui' => 'Disetujui',
    ];

    protected $fillable = [
        'periode_id', 'status', 'catatan', 'awal_dari_periode_lalu', 'digenerate_pada', 'dibuat_oleh',
        'ketidakseimbangan_dikonfirmasi_oleh', 'ketidakseimbangan_dikonfirmasi_pada',
        'diajukan_pada', 'disetujui_oleh', 'disetujui_pada',
    ];

    protected function casts(): array
    {
        return [
            'awal_dari_periode_lalu' => 'boolean',
            'digenerate_pada' => 'datetime',
            'ketidakseimbangan_dikonfirmasi_pada' => 'datetime',
            'diajukan_pada' => 'datetime',
            'disetujui_pada' => 'datetime',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function realisasiMutasi(): HasMany
    {
        return $this->hasMany(RekapRealisasiMutasi::class);
    }

    public function asn(): HasMany
    {
        return $this->hasMany(RekapAsn::class);
    }

    public function perkembangan(): HasMany
    {
        return $this->hasMany(RekapPerkembangan::class);
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isDisetujui(): bool
    {
        return $this->status === 'disetujui';
    }
}
