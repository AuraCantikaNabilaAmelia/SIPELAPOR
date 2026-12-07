<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RealisasiMutasiManual extends Model
{
    protected $table = 'realisasi_mutasi_manual';

    protected $fillable = ['periode_id', 'jenis_mutasi_id', 'golongan_id', 'jumlah', 'keterangan', 'dicatat_oleh'];

    public function jenisMutasi(): BelongsTo
    {
        return $this->belongsTo(RefJenisMutasi::class, 'jenis_mutasi_id');
    }

    public function golongan(): BelongsTo
    {
        return $this->belongsTo(RefGolongan::class, 'golongan_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
