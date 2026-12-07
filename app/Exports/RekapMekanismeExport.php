<?php

namespace App\Exports;

use App\Exports\Mekanisme\ApelSheet;
use App\Exports\Mekanisme\PerkembanganSheet;
use App\Exports\Mekanisme\RealisasiMutasiSheet;
use App\Exports\Mekanisme\RekapAsnSheet;
use App\Models\RekapMekanisme;
use App\Services\Mekanisme\PenyajiMekanisme;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\Export;

class RekapMekanismeExport implements Export, WithMultipleSheets
{
    use Exportable;

    public function __construct(private RekapMekanisme $rekap) {}

    public function sheets(): array
    {
        $rekap = $this->rekap->load(['periode', 'realisasiMutasi', 'asn', 'perkembangan']);
        $penyaji = app(PenyajiMekanisme::class);

        return [
            new ApelSheet($rekap, $penyaji),
            new RealisasiMutasiSheet($rekap, $penyaji),
            new RekapAsnSheet($rekap, $penyaji),
            new PerkembanganSheet($rekap, $penyaji),
        ];
    }
}
