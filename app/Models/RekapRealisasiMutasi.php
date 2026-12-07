<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekapRealisasiMutasi extends Model
{
    public $timestamps = false;

    protected $table = 'rekap_realisasi_mutasi';

    protected $fillable = ['rekap_mekanisme_id', 'jenis_mutasi_id', 'golongan_id', 'jumlah'];

    public function golongan(): BelongsTo
    {
        return $this->belongsTo(RefGolongan::class, 'golongan_id');
    }
}
