<?php

namespace App\Http\Controllers;

use App\Models\Periode;
use App\Services\Periode\BukaPeriodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PeriodeController extends Controller
{
    public function index(): View
    {
        $periode = Periode::withCount('laporanBulanan')->orderByDesc('tahun')->orderByDesc('bulan')->get();

        return view('korwil.periode.index', compact('periode'));
    }

    public function store(Request $request, BukaPeriodeService $service): RedirectResponse
    {
        $data = $request->validate([
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'tenggat_setor' => ['required', 'date'],
        ], [], [
            'bulan' => 'bulan',
            'tahun' => 'tahun',
            'tenggat_setor' => 'tenggat setor',
        ]);

        $sudahAda = Periode::where('bulan', $data['bulan'])->where('tahun', $data['tahun'])->exists();

        if ($sudahAda) {
            return back()->withErrors(['bulan' => 'Periode untuk bulan dan tahun ini sudah dibuka.'])->withInput();
        }

        $service->buka($data['bulan'], $data['tahun'], $data['tenggat_setor'], $request->user()->id);

        return redirect()->route('korwil.periode')
            ->with('status', 'Periode berhasil dibuka dan draft laporan 20 sekolah telah dibuat.');
    }
}
