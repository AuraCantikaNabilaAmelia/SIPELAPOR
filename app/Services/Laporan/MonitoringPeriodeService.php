<?php

namespace App\Services\Laporan;

use App\Models\LaporanBulanan;
use App\Models\LaporanPegawai;
use App\Models\LaporanSiswa;
use App\Models\Periode;
use App\Models\PerubahanPegawai;
use App\Models\Sekolah;

/**
 * Ringkasan satu periode untuk Korwil & Korwilcam. Status setor mencakup semua
 * sekolah; angka (perubahan, siswa, ASN) hanya dari laporan yang divalidasi
 * supaya yang tampil sudah final.
 */
class MonitoringPeriodeService
{
    public function ringkasan(Periode $periode): array
    {
        $laporanPerSekolah = LaporanBulanan::where('periode_id', $periode->id)->get()->keyBy('sekolah_id');

        $baris = Sekolah::orderBy('nama')->get()->map(fn (Sekolah $sekolah) => [
            'sekolah' => $sekolah,
            'laporan' => $laporanPerSekolah->get($sekolah->id),
            'status' => $laporanPerSekolah->get($sekolah->id)?->statusMonitoring() ?? 'belum_mulai',
        ]);

        $jumlahPerStatus = collect(LaporanBulanan::STATUS_MONITORING)
            ->map(fn ($label, $status) => $baris->where('status', $status)->count());

        $divalidasi = $laporanPerSekolah->where('status', 'divalidasi');

        return [
            'periode' => $periode,
            'baris' => $baris,
            'jumlahPerStatus' => $jumlahPerStatus,
            'jumlahDivalidasi' => $divalidasi->count(),
            'perubahanPerJenis' => $this->perubahanPerJenis($periode, $divalidasi->pluck('sekolah_id')->all()),
            'siswa' => $this->totalSiswa($divalidasi->pluck('id')->all()),
            'asn' => $this->totalAsn($divalidasi->pluck('id')->all()),
        ];
    }

    /**
     * Perubahan selain 'tetap' yang menyangkut sekolah dengan laporan divalidasi.
     * Mutasi antar sekolah dihitung sekali walau melibatkan dua sekolah.
     */
    private function perubahanPerJenis(Periode $periode, array $sekolahDivalidasi): array
    {
        $jumlah = PerubahanPegawai::where('periode_id', $periode->id)
            ->where('jenis_perubahan', '!=', 'tetap')
            ->where(fn ($q) => $q->whereIn('sekolah_asal_id', $sekolahDivalidasi)->orWhereIn('sekolah_tujuan_id', $sekolahDivalidasi))
            ->selectRaw('jenis_perubahan, count(*) as jumlah')
            ->groupBy('jenis_perubahan')
            ->pluck('jumlah', 'jenis_perubahan');

        return collect(PerubahanPegawai::JENIS)
            ->except('tetap')
            ->map(fn ($label, $jenis) => (int) $jumlah->get($jenis, 0))
            ->all();
    }

    private function totalSiswa(array $laporanIds): array
    {
        $total = LaporanSiswa::whereIn('laporan_bulanan_id', $laporanIds)
            ->selectRaw('coalesce(sum(akhir_ini_l), 0) as l, coalesce(sum(akhir_ini_p), 0) as p')
            ->first();

        return ['l' => (int) $total->l, 'p' => (int) $total->p, 'total' => (int) $total->l + (int) $total->p];
    }

    /**
     * ASN yang masih tercatat di akhir periode (bukan yang dikonfirmasi keluar),
     * per pegawai, jadi Plt KS di dua sekolah dihitung sekali.
     */
    private function totalAsn(array $laporanIds): array
    {
        $perStatus = LaporanPegawai::whereIn('laporan_bulanan_id', $laporanIds)
            ->where(fn ($q) => $q->whereNull('status_konfirmasi')
                ->orWhereNotIn('status_konfirmasi', array_keys(LaporanPegawai::KONFIRMASI_KELUAR)))
            ->whereHas('statusKepegawaian', fn ($q) => $q->where('is_asn', true))
            ->with('statusKepegawaian')
            ->get()
            ->unique('pegawai_id')
            ->countBy(fn (LaporanPegawai $baris) => $baris->statusKepegawaian->nama);

        return ['total' => $perStatus->sum(), 'perStatus' => $perStatus->sortKeys()->all()];
    }
}
