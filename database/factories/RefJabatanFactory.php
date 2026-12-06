<?php

namespace Database\Factories;

use App\Models\RefJabatan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RefJabatan>
 */
class RefJabatanFactory extends Factory
{
    protected $model = RefJabatan::class;

    public function definition(): array
    {
        return [
            'kode' => strtoupper($this->faker->unique()->lexify('???')),
            'nama' => $this->faker->jobTitle(),
            'kategori' => 'sekolah',
        ];
    }

    public function kepalaSekolah(): self
    {
        return $this->state(['kode' => 'KS', 'nama' => 'Kepala Sekolah']);
    }
}
