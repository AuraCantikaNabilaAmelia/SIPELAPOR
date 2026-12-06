<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanSiswa extends Model
{
    use HasFactory;

    protected $table = 'laporan_siswa';

    protected $fillable = [
        'laporan_bulanan_id', 'kelas',
        'akhir_lalu_l', 'akhir_lalu_p', 'akhir_lalu_terkunci', 'masuk_l', 'masuk_p', 'keluar_l', 'keluar_p',
        'akhir_ini_l', 'akhir_ini_p', 'absen_s', 'absen_i', 'absen_a',
    ];

    protected function casts(): array
    {
        return [
            'akhir_lalu_terkunci' => 'boolean',
        ];
    }

    public function laporanBulanan(): BelongsTo
    {
        return $this->belongsTo(LaporanBulanan::class);
    }

    public function totalAkhirIni(): int
    {
        return $this->akhir_ini_l + $this->akhir_ini_p;
    }
}
