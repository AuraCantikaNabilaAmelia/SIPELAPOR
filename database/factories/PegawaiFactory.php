<?php

namespace Database\Factories;

use App\Models\Pegawai;
use App\Models\RefStatusKepegawaian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pegawai>
 */
class PegawaiFactory extends Factory
{
    protected $model = Pegawai::class;

    public function definition(): array
    {
        return [
            'nip' => $this->faker->unique()->numerify('##################'),
            'nuptk' => null,
            'nama' => $this->faker->name(),
            'l_p' => $this->faker->randomElement(['L', 'P']),
            'agama' => $this->faker->randomElement(['Islam', 'Kristen', 'Katolik', 'Hindu', 'Budha']),
            'tempat_lahir' => $this->faker->city(),
            'tanggal_lahir' => $this->faker->dateTimeBetween('-58 years', '-23 years'),
            'tingkat_pendidikan' => 'S1',
            'jurusan_gelar' => null,
            'tahun_ijazah' => $this->faker->numberBetween(1995, 2022),
            'status_kepegawaian_id' => RefStatusKepegawaian::factory(),
            'mulai_bekerja_pertama' => $this->faker->dateTimeBetween('-25 years', '-1 years'),
            'is_aktif' => true,
        ];
    }
}
