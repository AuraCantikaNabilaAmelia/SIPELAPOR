<?php

namespace App\Services\Pegawai;

use App\Models\LaporanBulanan;
use App\Models\LaporanPegawai;
use App\Models\RiwayatJabatan;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Menerapkan konfirmasi pegawai di laporan_pegawai ke data master
 * (riwayat_jabatan & pegawai). Dipanggil saat laporan divalidasi Korwil.
 */
class TerapkanPerubahanKeMasterService
{
    public function terapkanUntukLaporan(LaporanBulanan $laporan): void
    {
        DB::transaction(function () use ($laporan) {
            $laporan->pegawai()->with(['riwayatJabatan', 'pegawai'])->get()
                ->each(fn (LaporanPegawai $baris) => $this->terapkan($laporan, $baris));
        });
    }

    private function terapkan(LaporanBulanan $laporan, LaporanPegawai $baris): void
    {
        if ($baris->isKeluar()) {
            $baris->riwayatJabatan?->update(['is_aktif' => false]);

            $berhentiBekerja = $baris->status_konfirmasi !== 'mutasi_keluar';

            if ($berhentiBekerja && ! $baris->pegawai->riwayatJabatanAktif()->exists()) {
                $baris->pegawai->update(['is_aktif' => false]);
            }

            return;
        }

        if (! $baris->riwayatJabatan) {
            $this->buatPenempatanBaru($laporan, $baris);
        } elseif ($this->adaUsulanGolonganAtauJabatan($baris)) {
            $this->buatVersiRiwayatBaru($baris);
        }

        if ($baris->status_kepegawaian_id && $baris->pegawai->status_kepegawaian_id != $baris->status_kepegawaian_id) {
            $baris->pegawai->update(['status_kepegawaian_id' => $baris->status_kepegawaian_id]);
        }
    }

    private function adaUsulanGolonganAtauJabatan(LaporanPegawai $baris): bool
    {
        return $baris->golonganEfektifId() != $baris->riwayatJabatan->golongan_id
            || $baris->jabatanEfektifId() != $baris->riwayatJabatan->jabatan_id;
    }

    private function buatVersiRiwayatBaru(LaporanPegawai $baris): void
    {
        $lama = $baris->riwayatJabatan;
        $golonganBerubah = $baris->golonganEfektifId() != $lama->golongan_id;

        $lama->update(['is_aktif' => false]);

        $baru = RiwayatJabatan::create([
            'pegawai_id' => $lama->pegawai_id,
            'unit' => $lama->unit,
            'sekolah_id' => $lama->sekolah_id,
            'jabatan_id' => $baris->jabatanEfektifId(),
            'golongan_id' => $baris->golonganEfektifId(),
            // Form laporan tidak meminta TMT terpisah, jadi TMT golongan baru diambil dari tanggal SK.
            'tmt_golongan' => $golonganBerubah ? $baris->tanggal_sk : $lama->tmt_golongan,
            'nomor_sk' => $baris->nomor_sk ?? $lama->nomor_sk,
            'tanggal_sk' => $baris->tanggal_sk ?? $lama->tanggal_sk,
            'is_plt' => $lama->is_plt,
            'is_aktif' => true,
        ]);

        $baris->update(['riwayat_jabatan_id' => $baru->id]);
    }

    private function buatPenempatanBaru(LaporanBulanan $laporan, LaporanPegawai $baris): void
    {
        // Pindahan dari SD lain yang sudah dikonfirmasi keluar di periode yang sama:
        // penempatan lamanya ditutup dulu supaya aturan satu-sekolah tidak menolak.
        RiwayatJabatan::where('pegawai_id', $baris->pegawai_id)
            ->where('unit', 'sekolah')
            ->where('is_aktif', true)
            ->where('sekolah_id', '!=', $laporan->sekolah_id)
            ->whereIn('id', LaporanPegawai::where('pegawai_id', $baris->pegawai_id)
                ->whereIn('status_konfirmasi', array_keys(LaporanPegawai::KONFIRMASI_KELUAR))
                ->whereHas('laporanBulanan', fn ($q) => $q->where('periode_id', $laporan->periode_id))
                ->select('riwayat_jabatan_id'))
            ->update(['is_aktif' => false]);

        $bolehDitambahkan = RiwayatJabatan::bolehDitambahkan(
            $baris->pegawai_id, 'sekolah', $laporan->sekolah_id, $baris->jabatan_baru_id, $baris->is_plt
        );

        if (! $bolehDitambahkan) {
            throw new DomainException("Pegawai {$baris->pegawai->nama} masih aktif di sekolah lain.");
        }

        $riwayat = RiwayatJabatan::create([
            'pegawai_id' => $baris->pegawai_id,
            'unit' => 'sekolah',
            'sekolah_id' => $laporan->sekolah_id,
            'jabatan_id' => $baris->jabatan_baru_id,
            'golongan_id' => $baris->golongan_baru_id,
            'tmt_golongan' => $baris->golongan_baru_id ? $baris->tanggal_sk : null,
            'nomor_sk' => $baris->nomor_sk,
            'tanggal_sk' => $baris->tanggal_sk,
            'is_plt' => $baris->is_plt,
            'is_aktif' => true,
        ]);

        $baris->update(['riwayat_jabatan_id' => $riwayat->id]);

        // Pegawai yang dibuat dari form laporan baru diaktifkan setelah divalidasi.
        if (! $baris->pegawai->is_aktif) {
            $baris->pegawai->update(['is_aktif' => true]);
        }
    }
}
