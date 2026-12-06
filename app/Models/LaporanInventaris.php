<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanInventaris extends Model
{
    use HasFactory;

    protected $table = 'laporan_inventaris';

    protected $fillable = ['laporan_bulanan_id', 'item_id', 'jumlah'];

    public function laporanBulanan(): BelongsTo
    {
        return $this->belongsTo(LaporanBulanan::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(RefItemInventaris::class, 'item_id');
    }
}
