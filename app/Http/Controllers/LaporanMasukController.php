<?php

namespace App\Http\Controllers;

use App\Models\LaporanBulanan;
use App\Models\LaporanStatusLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman kepala sekolah. Mengikuti sekolah aktif, jadi Plt KS memproses
 * sekolah keduanya dengan mengganti sekolah aktif di topbar.
 */
class LaporanMasukController extends Controller
{
    public function index(Request $request): View
    {
        $sekolah = $request->user()->sekolahAktif();

        $laporan = $sekolah
            ? LaporanBulanan::where('sekolah_id', $sekolah->id)
                ->where('status', 'diajukan_ke_ks')
                ->with('periode')
                ->orderBy('diajukan_pada')
                ->get()
            : collect();

        return view('kepala-sekolah.laporan-masuk', compact('laporan', 'sekolah'));
    }

    public function riwayat(Request $request): View
    {
        $sekolah = $request->user()->sekolahAktif();

        $log = $sekolah
            ? LaporanStatusLog::whereHas('laporanBulanan', fn ($q) => $q->where('sekolah_id', $sekolah->id))
                ->with(['laporanBulanan.periode', 'pengguna'])
                ->latest('created_at')
                ->latest('id')
                ->limit(100)
                ->get()
            : collect();

        return view('kepala-sekolah.riwayat-persetujuan', compact('log', 'sekolah'));
    }
}
