<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RefJabatan extends Model
{
    use HasFactory;

    public const KODE_KEPALA_SEKOLAH = 'KS';

    protected $table = 'ref_jabatan';

    protected $fillable = ['kode', 'nama', 'kategori'];

    public function isKepalaSekolah(): bool
    {
        return $this->kode === self::KODE_KEPALA_SEKOLAH;
    }
}
