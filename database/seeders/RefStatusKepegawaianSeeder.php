<?php

namespace Database\Seeders;

use App\Models\RefStatusKepegawaian;
use Illuminate\Database\Seeder;

class RefStatusKepegawaianSeeder extends Seeder
{
    private const STATUS = [
        ['kode' => 'pns', 'nama' => 'PNS', 'is_asn' => true],
        ['kode' => 'pppk', 'nama' => 'PPPK', 'is_asn' => true],
        ['kode' => 'pppk_paruh_waktu', 'nama' => 'PPPK Paruh Waktu', 'is_asn' => true],
        ['kode' => 'non_asn', 'nama' => 'Non-ASN', 'is_asn' => false],
    ];

    public function run(): void
    {
        foreach (self::STATUS as $data) {
            RefStatusKepegawaian::firstOrCreate(['kode' => $data['kode']], $data);
        }
    }
}
