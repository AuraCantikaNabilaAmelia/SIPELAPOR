<?php

namespace App\Services\Mekanisme;

use App\Models\LaporanBulanan;
use App\Models\LaporanPegawai;
use App\Models\Periode;
use App\Models\RefGolongan;
use App\Models\RefJabatan;
use App\Models\RefStatusKepegawaian;
use App\Models\RiwayatJabatan;
use Illuminate\Support\Collection;

/**
 * Daftar ASN pada akhir sebuah periode, satu entri per pegawai:
 * pegawai SD dari laporan yang divalidasi + pegawai kantor Korwil dari data induk.
 */
class AsnPeriodeService
{
    /**
     * @return Collection<int, array{pegawai_id:int, unit:string, jabatan_id:int, jabatan_kode:?string, golongan_id:?int,
     *     golongan_kode:?string, status_kepegawaian_id:int, status_kode:string, tingkat_pendidikan:?string, l_p:string}>
     */
    public function daftar(Periode $periode): Collection
    {
        $jabatan = RefJabatan::pluck('kode', 'id');
        $golongan = RefGolongan::pluck('kode', 'id');
        $status = RefStatusKepegawaian::all()->keyBy('id');

        $laporanIds = LaporanBulanan::where('periode_id', $periode->id)->where('status', 'divalidasi')->pluck('id');

        $sekolah = LaporanPegawai::whereIn('laporan_bulanan_id', $laporanIds)
            ->where(fn ($q) => $q->whereNull('status_konfirmasi')
                ->orWhereNotIn('status_konfirmasi', array_keys(LaporanPegawai::KONFIRMASI_KELUAR)))
            ->with(['riwayatJabatan', 'pegawai'])
            ->orderBy('id')
            ->get()
            ->filter(fn (LaporanPegawai $baris) => $status->get($baris->status_kepegawaian_id)?->is_asn)
            // Plt KS tercatat di dua sekolah: cukup dihitung sekali.
            ->unique('pegawai_id')
            ->map(fn (LaporanPegawai $baris) => $this->entri(
                'sekolah', $baris->pegawai_id, $baris->jabatanEfektifId(), $baris->golonganEfektifId(),
                $baris->status_kepegawaian_id, $baris->pegawai, $jabatan, $golongan, $status
            ));

        $kantor = RiwayatJabatan::where('unit', 'korwil')
            ->where('is_aktif', true)
            ->whereHas('pegawai', fn ($q) => $q->where('is_aktif', true))
            ->with('pegawai')
            ->orderBy('id')
            ->get()
            ->filter(fn (RiwayatJabatan $riwayat) => $status->get($riwayat->pegawai->status_kepegawaian_id)?->is_asn)
            ->unique('pegawai_id')
            ->map(fn (RiwayatJabatan $riwayat) => $this->entri(
                'korwil', $riwayat->pegawai_id, $riwayat->jabatan_id, $riwayat->golongan_id,
                $riwayat->pegawai->status_kepegawaian_id, $riwayat->pegawai, $jabatan, $golongan, $status
            ));

        return $sekolah->values()->concat($kantor->values());
    }

    /**
     * Jumlah ASN per kunci kolom golongan (lihat KolomMekanisme).
     *
     * @return array<string, int>
     */
    public function perKolom(Collection $daftar): array
    {
        return $daftar
            ->countBy(fn (array $entri) => KolomMekanisme::untuk($entri['status_kode'], $entri['golongan_kode']))
            ->all();
    }

    private function entri(string $unit, int $pegawaiId, ?int $jabatanId, ?int $golonganId, int $statusId, $pegawai, $jabatan, $golongan, $status): array
    {
        return [
            'pegawai_id' => $pegawaiId,
            'unit' => $unit,
            'jabatan_id' => $jabatanId,
            'jabatan_kode' => $jabatan->get($jabatanId),
            'golongan_id' => $golonganId,
            'golongan_kode' => $golonganId ? $golongan->get($golonganId) : null,
            'status_kepegawaian_id' => $statusId,
            'status_kode' => $status->get($statusId)->kode,
            'tingkat_pendidikan' => $pegawai->tingkat_pendidikan,
            'l_p' => $pegawai->l_p,
        ];
    }
}
