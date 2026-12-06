<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RefJenisMutasi extends Model
{
    protected $table = 'ref_jenis_mutasi';

    protected $fillable = ['nomor_urut', 'nama'];
}
