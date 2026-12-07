<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApelKorwil extends Model
{
    protected $table = 'apel_korwil';

    protected $fillable = ['periode_id', 'pegawai_id', 'kolom', 'jumlah', 'dicatat_oleh'];

    /**
     * Semua kunci kolom Apel dari config, berurutan seperti format asli.
     *
     * @return array<string, string>
     */
    public static function kolom(): array
    {
        return array_merge(...array_values(config('mekanisme.apel')));
    }
}
