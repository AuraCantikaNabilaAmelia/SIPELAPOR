<?php

namespace Database\Seeders;

use App\Models\RefJabatan;
use Illuminate\Database\Seeder;

class RefJabatanSeeder extends Seeder
{
    private const JABATAN = [
        // Unit sekolah
        ['kode' => 'KS', 'nama' => 'Kepala Sekolah', 'kategori' => 'sekolah'],
        ['kode' => 'GK', 'nama' => 'Guru Kelas', 'kategori' => 'sekolah'],
        ['kode' => 'GPAI', 'nama' => 'Guru Pendidikan Agama Islam', 'kategori' => 'sekolah'],
        ['kode' => 'GPAK', 'nama' => 'Guru Pendidikan Agama Kristen', 'kategori' => 'sekolah'],
        ['kode' => 'GPAKAT', 'nama' => 'Guru Pendidikan Agama Katolik', 'kategori' => 'sekolah'],
        ['kode' => 'GPAH', 'nama' => 'Guru Pendidikan Agama Hindu', 'kategori' => 'sekolah'],
        ['kode' => 'GPAB', 'nama' => 'Guru Pendidikan Agama Budha', 'kategori' => 'sekolah'],
        ['kode' => 'PJOK', 'nama' => 'Guru PJOK', 'kategori' => 'sekolah'],
        ['kode' => 'MULOK', 'nama' => 'Guru Muatan Lokal', 'kategori' => 'sekolah'],
        ['kode' => 'PNJ', 'nama' => 'Penjaga Sekolah', 'kategori' => 'sekolah'],
        ['kode' => 'TDK', 'nama' => 'Tenaga Kependidikan (Tendik)', 'kategori' => 'sekolah'],

        // Unit kantor Korwil
        ['kode' => 'KORWILCAM', 'nama' => 'Korwilcam', 'kategori' => 'korwil'],
        ['kode' => 'KASUBAG', 'nama' => 'Kasubag', 'kategori' => 'korwil'],
        ['kode' => 'PENGTK', 'nama' => 'Pengawas TK', 'kategori' => 'korwil'],
        ['kode' => 'PENGSD', 'nama' => 'Pengawas SD', 'kategori' => 'korwil'],
        ['kode' => 'STAF', 'nama' => 'Staf Korwil', 'kategori' => 'korwil'],
    ];

    public function run(): void
    {
        foreach (self::JABATAN as $data) {
            RefJabatan::updateOrCreate(['kode' => $data['kode']], $data);
        }
    }
}
