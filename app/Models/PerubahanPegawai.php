<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerubahanPegawai extends Model
{
    protected $table = 'perubahan_pegawai';

    public const JENIS = [
        'masuk' => 'Masuk',
        'keluar' => 'Keluar',
        'mutasi_antar_sekolah' => 'Mutasi Antar Sekolah',
        'naik_pangkat' => 'Naik Pangkat',
        'ganti_jabatan' => 'Ganti Jabatan',
        'ganti_status' => 'Ganti Status',
        'tetap' => 'Tetap',
    ];

    protected $fillable = [
        'pegawai_id', 'periode_id', 'jenis_perubahan',
        'sekolah_asal_id', 'sekolah_tujuan_id',
        'golongan_lama_id', 'golongan_baru_id',
        'jabatan_lama_id', 'jabatan_baru_id',
        'status_kepegawaian_lama_id', 'status_kepegawaian_baru_id',
        'jenis_mutasi_id', 'nomor_sk', 'tanggal_sk', 'alasan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_sk' => 'date',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function sekolahAsal(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class, 'sekolah_asal_id');
    }

    public function sekolahTujuan(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class, 'sekolah_tujuan_id');
    }

    public function golonganLama(): BelongsTo
    {
        return $this->belongsTo(RefGolongan::class, 'golongan_lama_id');
    }

    public function golonganBaru(): BelongsTo
    {
        return $this->belongsTo(RefGolongan::class, 'golongan_baru_id');
    }

    public function jabatanLama(): BelongsTo
    {
        return $this->belongsTo(RefJabatan::class, 'jabatan_lama_id');
    }

    public function jabatanBaru(): BelongsTo
    {
        return $this->belongsTo(RefJabatan::class, 'jabatan_baru_id');
    }

    public function statusKepegawaianLama(): BelongsTo
    {
        return $this->belongsTo(RefStatusKepegawaian::class, 'status_kepegawaian_lama_id');
    }

    public function statusKepegawaianBaru(): BelongsTo
    {
        return $this->belongsTo(RefStatusKepegawaian::class, 'status_kepegawaian_baru_id');
    }

    public function jenisMutasi(): BelongsTo
    {
        return $this->belongsTo(RefJenisMutasi::class, 'jenis_mutasi_id');
    }
}
