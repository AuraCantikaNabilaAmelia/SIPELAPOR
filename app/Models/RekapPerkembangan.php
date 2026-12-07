<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RekapPerkembangan extends Model
{
    public $timestamps = false;

    protected $table = 'rekap_perkembangan';

    protected $fillable = ['rekap_mekanisme_id', 'jenis', 'alasan', 'kolom', 'jumlah'];
}
