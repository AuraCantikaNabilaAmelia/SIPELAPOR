<?php

namespace Database\Seeders;

use App\Models\RefItemInventaris;
use Illuminate\Database\Seeder;

class RefItemInventarisSeeder extends Seeder
{
    private const ITEM = [
        ['nama' => 'Luas Tanah', 'satuan' => 'm2'],
        ['nama' => 'Luas Halaman', 'satuan' => 'm2'],
        ['nama' => 'Ruang Belajar', 'satuan' => 'ruang'],
        ['nama' => 'Ruang UKS', 'satuan' => 'ruang'],
        ['nama' => 'Ruang Perpustakaan', 'satuan' => 'ruang'],
        ['nama' => 'Ruang Kantor/Guru', 'satuan' => 'ruang'],
        ['nama' => 'Meja Guru', 'satuan' => 'buah'],
        ['nama' => 'Kursi Guru', 'satuan' => 'buah'],
        ['nama' => 'Meja Murid', 'satuan' => 'buah'],
        ['nama' => 'Kursi Murid', 'satuan' => 'buah'],
        ['nama' => 'Almari', 'satuan' => 'buah'],
        ['nama' => 'Rak Buku', 'satuan' => 'buah'],
        ['nama' => 'Papan Tulis', 'satuan' => 'buah'],
        ['nama' => 'Komputer', 'satuan' => 'unit'],
        ['nama' => 'LCD/Proyektor', 'satuan' => 'unit'],
        ['nama' => 'Televisi', 'satuan' => 'unit'],
        ['nama' => 'MCK/WC', 'satuan' => 'ruang'],
    ];

    public function run(): void
    {
        foreach (self::ITEM as $i => $data) {
            RefItemInventaris::firstOrCreate(
                ['nama' => $data['nama']],
                ['satuan' => $data['satuan'], 'urutan' => $i + 1, 'aktif' => true]
            );
        }
    }
}
