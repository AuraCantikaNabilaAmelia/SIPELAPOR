<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SekolahSeeder::class,
            UserSeeder::class,
            RefGolonganSeeder::class,
            RefJabatanSeeder::class,
            RefMapelSeeder::class,
            RefStatusKepegawaianSeeder::class,
            RefJenisMutasiSeeder::class,
            RefItemInventarisSeeder::class,
            PegawaiSeeder::class,
        ]);
    }
}
