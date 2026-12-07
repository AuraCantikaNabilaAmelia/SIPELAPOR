<?php

namespace App\Http\Controllers;

use App\Models\LaporanBulanan;
use App\Models\Pegawai;
use App\Models\Periode;
use App\Models\RefGolongan;
use App\Models\RefItemInventaris;
use App\Models\RefJabatan;
use App\Models\RefJenisMutasi;
use App\Models\RefMapel;
use App\Models\RefStatusKepegawaian;
use App\Models\Sekolah;
use App\Models\User;
use App\Services\Laporan\MonitoringPeriodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function index(Request $request, MonitoringPeriodeService $monitoring): View
    {
        $user = $request->user();
        $data = ['peran' => $user->getRoleNames()->first()];

        if ($user->hasRole('admin')) {
            $data += $this->dataAdmin();
        }

        if ($user->hasAnyRole(['operator_korwil', 'korwilcam'])) {
            $data += MonitoringController::dataMonitoring($request, $monitoring) + [
                'jumlahMenungguValidasi' => LaporanBulanan::where('status', 'dikirim')->count(),
            ];
        }

        if ($user->hasRole('operator_sekolah')) {
            $data += $this->dataOperatorSekolah($user);
        }

        if ($user->hasRole('kepala_sekolah')) {
            $data['sekolahKepala'] = $this->dataKepalaSekolah($user);
        }

        return view('dashboard', $data);
    }

    private function dataAdmin(): array
    {
        return [
            'jumlahSekolah' => Sekolah::count(),
            'jumlahPegawaiAktif' => Pegawai::where('is_aktif', true)->count(),
            'jumlahPegawaiPerStatus' => RefStatusKepegawaian::withCount(['pegawai' => fn ($q) => $q->where('is_aktif', true)])
                ->orderBy('id')->get(),
            'jumlahPenggunaPerPeran' => Role::withCount('users')->orderBy('name')->get(),
            'jumlahReferensi' => [
                'Golongan' => RefGolongan::count(),
                'Jabatan' => RefJabatan::count(),
                'Mapel' => RefMapel::count(),
                'Jenis mutasi' => RefJenisMutasi::count(),
                'Item inventaris' => RefItemInventaris::where('aktif', true)->count(),
            ],
            'periodeTerbaru' => Periode::terbaruDulu()->first(),
        ];
    }

    private function dataOperatorSekolah(User $user): array
    {
        $laporan = $user->sekolah ? $this->laporanPeriodeAktif($user->sekolah) : null;

        return [
            'sekolahOperator' => $user->sekolah,
            'laporanAktif' => $laporan,
            'pengembalianTerakhir' => $laporan?->statusLog()->with('pengguna')->get()->filter->isPengembalian()->last(),
        ];
    }

    /**
     * Satu entri per sekolah yang dipegang KS (dua untuk Plt).
     */
    private function dataKepalaSekolah(User $user): Collection
    {
        return $user->sekolahList()->map(fn (Sekolah $sekolah) => [
            'sekolah' => $sekolah,
            'menunggu' => LaporanBulanan::where('sekolah_id', $sekolah->id)
                ->where('status', 'diajukan_ke_ks')
                ->with('periode')
                ->orderBy('diajukan_pada')
                ->get(),
            'laporanAktif' => $this->laporanPeriodeAktif($sekolah),
        ]);
    }

    private function laporanPeriodeAktif(Sekolah $sekolah): ?LaporanBulanan
    {
        return LaporanBulanan::where('sekolah_id', $sekolah->id)
            ->whereHas('periode', fn ($q) => $q->where('status', 'dibuka'))
            ->with('periode')
            ->get()
            ->sortByDesc(fn (LaporanBulanan $l) => $l->periode->tahun * 100 + $l->periode->bulan)
            ->first();
    }
}
