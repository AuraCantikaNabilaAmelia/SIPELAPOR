<?php

namespace App\Exports\Sheets;

use App\Models\RefGolongan;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DaftarGolonganSheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    public function title(): string
    {
        return 'Golongan';
    }

    public function array(): array
    {
        $baris = [['Kode Golongan (isi persis seperti ini)', 'Jenis']];

        foreach (RefGolongan::urut()->get() as $golongan) {
            $baris[] = [$golongan->kode, strtoupper($golongan->jenis)];
        }

        return $baris;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
