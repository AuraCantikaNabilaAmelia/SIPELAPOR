<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanPegawai extends Model
{
    use HasFactory;

    protected $table = 'laporan_pegawai';

    protected $fillable = [
        'laporan_bulanan_id', 'pegawai_id', 'riwayat_jabatan_id', 'status_kepegawaian_id',
        'status_konfirmasi', 'alasan', 'nomor_sk', 'tanggal_sk',
        'kelas_diajar', 'mapel_id', 'jam_mengajar', 'absen_s', 'absen_i', 'absen_a', 'is_dikonfirmasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_sk' => 'date',
            'is_dikonfirmasi' => 'boolean',
        ];
    }

    public function laporanBulanan(): BelongsTo
    {
        return $this->belongsTo(LaporanBulanan::class);
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function riwayatJabatan(): BelongsTo
    {
        return $this->belongsTo(RiwayatJabatan::class);
    }

    public function statusKepegawaian(): BelongsTo
    {
        return $this->belongsTo(RefStatusKepegawaian::class, 'status_kepegawaian_id');
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(RefMapel::class, 'mapel_id');
    }
}
