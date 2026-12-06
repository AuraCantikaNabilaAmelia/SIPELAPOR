<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanAgamaSiswa extends Model
{
    use HasFactory;

    protected $table = 'laporan_agama_siswa';

    protected $fillable = ['laporan_bulanan_id', 'kelas', 'agama', 'jumlah_l', 'jumlah_p'];

    /**
     * Urutan tampilan tetap (bukan alfabetis), dipakai saat generate draft
     * dan saat menampilkan/mengurutkan data agama.
     */
    public const URUTAN_AGAMA = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Budha', 'Konghucu'];

    public function laporanBulanan(): BelongsTo
    {
        return $this->belongsTo(LaporanBulanan::class);
    }
}
