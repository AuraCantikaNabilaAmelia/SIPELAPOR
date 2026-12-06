<?php

namespace App\Exports;

use App\Exports\Sheets\DaftarGolonganSheet;
use App\Exports\Sheets\DaftarJabatanSheet;
use App\Exports\Sheets\DaftarSekolahSheet;
use App\Exports\Sheets\DaftarStatusKepegawaianSheet;
use App\Exports\Sheets\DataPegawaiSheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class TemplatePegawaiExport implements Export, WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new DataPegawaiSheet,
            new DaftarSekolahSheet,
            new DaftarJabatanSheet,
            new DaftarGolonganSheet,
            new DaftarStatusKepegawaianSheet,
        ];
    }
}
