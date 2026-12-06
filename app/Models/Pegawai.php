<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pegawai extends Model
{
    use HasFactory;

    protected $table = 'pegawai';

    protected $fillable = [
        'nip',
        'nuptk',
        'nama',
        'l_p',
        'agama',
        'tempat_lahir',
        'tanggal_lahir',
        'tingkat_pendidikan',
        'jurusan_gelar',
        'tahun_ijazah',
        'status_kepegawaian_id',
        'mulai_bekerja_pertama',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'mulai_bekerja_pertama' => 'date',
            'is_aktif' => 'boolean',
        ];
    }

    public function statusKepegawaian(): BelongsTo
    {
        return $this->belongsTo(RefStatusKepegawaian::class, 'status_kepegawaian_id');
    }

    public function riwayatJabatan(): HasMany
    {
        return $this->hasMany(RiwayatJabatan::class);
    }

    public function riwayatJabatanAktif(): HasMany
    {
        return $this->riwayatJabatan()->where('is_aktif', true);
    }
}
