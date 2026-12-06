<?php

namespace App\Exports\Sheets;

use App\Models\RefJabatan;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DaftarJabatanSheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    public function title(): string
    {
        return 'Jabatan';
    }

    public function array(): array
    {
        $baris = [['Nama Jabatan (isi persis seperti ini)']];

        foreach (RefJabatan::where('kategori', 'sekolah')->orderBy('nama')->pluck('nama') as $nama) {
            $baris[] = [$nama];
        }

        return $baris;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
