<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekapAsn extends Model
{
    public $timestamps = false;

    protected $table = 'rekap_asn';

    protected $fillable = ['rekap_mekanisme_id', 'jabatan_id', 'golongan_id', 'status_kepegawaian_id', 'tingkat_pendidikan', 'l_p', 'jumlah'];

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(RefJabatan::class, 'jabatan_id');
    }

    public function golongan(): BelongsTo
    {
        return $this->belongsTo(RefGolongan::class, 'golongan_id');
    }

    public function statusKepegawaian(): BelongsTo
    {
        return $this->belongsTo(RefStatusKepegawaian::class, 'status_kepegawaian_id');
    }
}
