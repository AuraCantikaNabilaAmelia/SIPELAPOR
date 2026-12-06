<?php

namespace Database\Factories;

use App\Models\Pegawai;
use App\Models\RefJabatan;
use App\Models\RiwayatJabatan;
use App\Models\Sekolah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RiwayatJabatan>
 */
class RiwayatJabatanFactory extends Factory
{
    protected $model = RiwayatJabatan::class;

    public function definition(): array
    {
        return [
            'pegawai_id' => Pegawai::factory(),
            'unit' => 'sekolah',
            'sekolah_id' => Sekolah::factory(),
            'jabatan_id' => RefJabatan::factory(),
            'golongan_id' => null,
            'tmt_golongan' => null,
            'nomor_sk' => null,
            'tanggal_sk' => null,
            'is_plt' => false,
            'is_aktif' => true,
        ];
    }
}
