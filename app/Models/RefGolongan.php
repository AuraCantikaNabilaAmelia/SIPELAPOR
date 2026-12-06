<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RefGolongan extends Model
{
    use HasFactory;

    protected $table = 'ref_golongan';

    protected $fillable = ['kode', 'jenis', 'urutan'];

    public function scopeUrut($query)
    {
        return $query->orderBy('urutan');
    }
}
