<?php

namespace App\Http\Controllers;

use App\Models\LaporanBulanan;
use App\Models\Periode;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ValidasiLaporanController extends Controller
{
    private const STATUS = [
        'dikirim' => 'Menunggu validasi',
        'divalidasi' => 'Divalidasi',
        'diajukan_ke_ks' => 'Masih di Kepala Sekolah',
        'draft' => 'Draft',
        'semua' => 'Semua status',
    ];

    public function index(Request $request): View
    {
        $daftarPeriode = Periode::orderByDesc('tahun')->orderByDesc('bulan')->get();
        $periodeId = (int) $request->input('periode_id', $daftarPeriode->first()?->id);
        $status = array_key_exists($request->input('status'), self::STATUS) ? $request->input('status') : 'dikirim';

        $laporan = LaporanBulanan::where('periode_id', $periodeId)
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->with(['sekolah', 'periode'])
            ->get()
            ->sortBy('sekolah.nama');

        return view('korwil.validasi', [
            'laporan' => $laporan,
            'opsiPeriode' => $daftarPeriode->mapWithKeys(fn (Periode $p) => [$p->id => $p->label()]),
            'opsiStatus' => self::STATUS,
            'periodeId' => $periodeId,
            'status' => $status,
        ]);
    }
}
