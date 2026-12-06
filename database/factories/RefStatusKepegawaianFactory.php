<?php

namespace Database\Factories;

use App\Models\RefStatusKepegawaian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RefStatusKepegawaian>
 */
class RefStatusKepegawaianFactory extends Factory
{
    protected $model = RefStatusKepegawaian::class;

    public function definition(): array
    {
        return [
            'kode' => $this->faker->unique()->word(),
            'nama' => $this->faker->word(),
            'is_asn' => true,
        ];
    }
}
