<?php

namespace App\Exports\Sheets;

use App\Models\Sekolah;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DaftarSekolahSheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    public function title(): string
    {
        return 'Daftar Sekolah';
    }

    public function array(): array
    {
        $baris = [['NPSN', 'Nama Sekolah']];

        foreach (Sekolah::orderBy('nama')->get(['npsn', 'nama']) as $sekolah) {
            $baris[] = [$sekolah->npsn, $sekolah->nama];
        }

        return $baris;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
