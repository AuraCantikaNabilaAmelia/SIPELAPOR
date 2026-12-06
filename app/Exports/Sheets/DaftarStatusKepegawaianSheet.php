<?php

namespace App\Exports\Sheets;

use App\Models\RefStatusKepegawaian;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DaftarStatusKepegawaianSheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    public function title(): string
    {
        return 'Status Kepegawaian';
    }

    public function array(): array
    {
        $baris = [['Nama Status (isi persis seperti ini)']];

        foreach (RefStatusKepegawaian::orderBy('nama')->pluck('nama') as $nama) {
            $baris[] = [$nama];
        }

        return $baris;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
