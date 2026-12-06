<?php

namespace Database\Seeders;

use App\Models\RefGolongan;
use Illuminate\Database\Seeder;

class RefGolonganSeeder extends Seeder
{
    public function run(): void
    {
        $urutan = 1;
        foreach (['I', 'II', 'III'] as $pangkat) {
            foreach (['a', 'b', 'c', 'd'] as $ruang) {
                RefGolongan::firstOrCreate(
                    ['kode' => "{$pangkat}/{$ruang}"],
                    ['jenis' => 'pns', 'urutan' => $urutan++]
                );
            }
        }
        foreach (['a', 'b', 'c', 'd', 'e'] as $ruang) {
            RefGolongan::firstOrCreate(
                ['kode' => "IV/{$ruang}"],
                ['jenis' => 'pns', 'urutan' => $urutan++]
            );
        }

        $urutan = 1;
        foreach (['I', 'V', 'IX'] as $kode) {
            RefGolongan::firstOrCreate(
                ['kode' => $kode],
                ['jenis' => 'pppk', 'urutan' => $urutan++]
            );
        }
    }
}
