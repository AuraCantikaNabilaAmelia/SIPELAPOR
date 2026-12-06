<?php

namespace Database\Seeders;

use App\Models\RefMapel;
use Illuminate\Database\Seeder;

class RefMapelSeeder extends Seeder
{
    private const MAPEL = [
        'Guru Kelas (Tematik)',
        'Pendidikan Agama Islam',
        'Pendidikan Agama Kristen',
        'Pendidikan Agama Katolik',
        'Pendidikan Agama Hindu',
        'Pendidikan Agama Budha',
        'PJOK',
        'Muatan Lokal',
        'Bahasa Inggris',
    ];

    public function run(): void
    {
        foreach (self::MAPEL as $nama) {
            RefMapel::firstOrCreate(['nama' => $nama]);
        }
    }
}
