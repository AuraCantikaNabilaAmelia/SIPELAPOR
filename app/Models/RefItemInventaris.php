<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RefItemInventaris extends Model
{
    protected $table = 'ref_item_inventaris';

    protected $fillable = ['nama', 'satuan', 'urutan', 'aktif'];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }
}
