<?php

namespace Database\Factories;

use App\Models\LaporanBulanan;
use App\Models\Periode;
use App\Models\Sekolah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LaporanBulanan>
 */
class LaporanBulananFactory extends Factory
{
    protected $model = LaporanBulanan::class;

    public function definition(): array
    {
        return [
            'sekolah_id' => Sekolah::factory(),
            'periode_id' => Periode::factory(),
            'status' => 'draft',
        ];
    }
}
