<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanPramuka extends Model
{
    use HasFactory;

    protected $table = 'laporan_pramuka';

    protected $fillable = ['laporan_bulanan_id', 'golongan', 'jumlah_l', 'jumlah_p'];

    public function laporanBulanan(): BelongsTo
    {
        return $this->belongsTo(LaporanBulanan::class);
    }
}
