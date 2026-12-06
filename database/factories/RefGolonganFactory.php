<?php

namespace Database\Factories;

use App\Models\RefGolongan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RefGolongan>
 */
class RefGolonganFactory extends Factory
{
    protected $model = RefGolongan::class;

    public function definition(): array
    {
        return [
            'kode' => $this->faker->unique()->lexify('???/?'),
            'jenis' => 'pns',
            'urutan' => $this->faker->numberBetween(1, 20),
        ];
    }
}
