<?php

namespace App\Http\Controllers;

use App\Models\Periode;
use App\Services\Laporan\MonitoringPeriodeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Monitoring Setor 20 SD (operator_korwil) dan Laporan Sekolah (korwilcam, lihat saja).
 */
class MonitoringController extends Controller
{
    public function index(Request $request, MonitoringPeriodeService $monitoring): View
    {
        return view('monitoring.index', [
            'judul' => $request->user()->hasRole('korwilcam') ? 'Laporan Sekolah' : 'Monitoring Setor Laporan',
            ...self::dataMonitoring($request, $monitoring),
        ]);
    }

    /**
     * Data untuk komponen x-monitoring-periode; dipakai juga di dasbor.
     */
    public static function dataMonitoring(Request $request, MonitoringPeriodeService $monitoring): array
    {
        $daftarPeriode = Periode::terbaruDulu()->get();
        $periode = $daftarPeriode->firstWhere('id', (int) $request->input('periode_id')) ?? $daftarPeriode->first();

        return [
            'ringkasan' => $periode ? $monitoring->ringkasan($periode) : null,
            'opsiPeriode' => $daftarPeriode->mapWithKeys(fn (Periode $p) => [$p->id => $p->label()]),
            'periodeId' => $periode?->id,
        ];
    }
}
