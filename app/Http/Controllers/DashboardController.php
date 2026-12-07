<?php

namespace App\Http\Controllers;

use App\Models\LaporanBulanan;
use App\Models\Pegawai;
use App\Models\RefStatusKepegawaian;
use App\Models\Sekolah;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $peran = $user->getRoleNames()->first();

        $jumlahSekolah = null;
        if ($user->hasAnyRole(['admin', 'operator_korwil', 'korwilcam'])) {
            $jumlahSekolah = Sekolah::count();
        }

        $jumlahPegawaiPerStatus = null;
        $jumlahPegawai = null;
        if ($user->hasRole('admin')) {
            $jumlahPegawaiPerStatus = RefStatusKepegawaian::withCount('pegawai')->orderBy('nama')->get();
            $jumlahPegawai = Pegawai::count();
        }

        $laporanAktif = null;
        if ($user->hasRole('operator_sekolah') && $user->sekolah) {
            $laporanAktif = LaporanBulanan::where('sekolah_id', $user->sekolah->id)
                ->whereHas('periode', fn ($q) => $q->where('status', 'dibuka'))
                ->with('periode')
                ->get()
                ->sortByDesc(fn (LaporanBulanan $l) => $l->periode->tahun * 100 + $l->periode->bulan)
                ->first();
        }

        $jumlahMenungguValidasi = $user->hasRole('operator_korwil')
            ? LaporanBulanan::where('status', 'dikirim')->count()
            : null;

        $jumlahLaporanMasuk = $user->hasRole('kepala_sekolah') && $user->sekolahAktif()
            ? LaporanBulanan::where('sekolah_id', $user->sekolahAktif()->id)->where('status', 'diajukan_ke_ks')->count()
            : null;

        return view('dashboard', [
            'jumlahMenungguValidasi' => $jumlahMenungguValidasi,
            'jumlahLaporanMasuk' => $jumlahLaporanMasuk,
            'peran' => $peran,
            'jumlahSekolah' => $jumlahSekolah,
            'jumlahPegawai' => $jumlahPegawai,
            'jumlahPegawaiPerStatus' => $jumlahPegawaiPerStatus,
            'laporanAktif' => $laporanAktif,
        ]);
    }
}
