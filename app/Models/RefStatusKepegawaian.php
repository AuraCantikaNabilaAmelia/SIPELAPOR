<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RefStatusKepegawaian extends Model
{
    use HasFactory;

    protected $table = 'ref_status_kepegawaian';

    protected $fillable = ['kode', 'nama', 'is_asn'];

    protected function casts(): array
    {
        return [
            'is_asn' => 'boolean',
        ];
    }

    public function pegawai(): HasMany
    {
        return $this->hasMany(Pegawai::class, 'status_kepegawaian_id');
    }
}
