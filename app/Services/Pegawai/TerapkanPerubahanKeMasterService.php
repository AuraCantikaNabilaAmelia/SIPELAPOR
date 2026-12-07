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
 *
 * Acuannya riwayat_jabatan yang AKTIF saat ini di sekolah itu, bukan snapshot
 * di laporan_pegawai, supaya usulan yang terbawa ke bulan berikutnya (atau
 * penerapan ulang) tidak diterapkan dua kali.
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
        $aktif = RiwayatJabatan::where('pegawai_id', $baris->pegawai_id)
            ->where('unit', 'sekolah')
            ->where('sekolah_id', $laporan->sekolah_id)
            ->where('is_aktif', true)
            ->first();

        if ($baris->isKeluar()) {
            $aktif?->update(['is_aktif' => false]);

            $berhentiBekerja = $baris->status_konfirmasi !== 'mutasi_keluar';

            if ($berhentiBekerja && ! $baris->pegawai->riwayatJabatanAktif()->exists()) {
                $baris->pegawai->update(['is_aktif' => false]);
            }

            return;
        }

        $riwayat = match (true) {
            ! $aktif => $this->buatPenempatanBaru($laporan, $baris),
            ! $baris->riwayat_jabatan_id => $aktif,
            default => $this->sesuaikanRiwayat($baris, $aktif),
        };

        if ($baris->riwayat_jabatan_id !== $riwayat->id) {
            $baris->update(['riwayat_jabatan_id' => $riwayat->id]);
        }

        // Pegawai yang dibuat dari form laporan baru diaktifkan setelah divalidasi.
        if (! $baris->pegawai->is_aktif) {
            $baris->pegawai->update(['is_aktif' => true]);
        }

        if ($baris->status_kepegawaian_id && $baris->pegawai->status_kepegawaian_id != $baris->status_kepegawaian_id) {
            $baris->pegawai->update(['status_kepegawaian_id' => $baris->status_kepegawaian_id]);
        }
    }

    private function sesuaikanRiwayat(LaporanPegawai $baris, RiwayatJabatan $aktif): RiwayatJabatan
    {
        $golongan = $baris->golongan_baru_id ?? $aktif->golongan_id;
        $jabatan = $baris->jabatan_baru_id ?? $aktif->jabatan_id;

        if ($golongan == $aktif->golongan_id && $jabatan == $aktif->jabatan_id) {
            return $aktif;
        }

        $aktif->update(['is_aktif' => false]);

        return RiwayatJabatan::create([
            'pegawai_id' => $aktif->pegawai_id,
            'unit' => $aktif->unit,
            'sekolah_id' => $aktif->sekolah_id,
            'jabatan_id' => $jabatan,
            'golongan_id' => $golongan,
            // Form laporan tidak meminta TMT terpisah, jadi TMT golongan baru diambil dari tanggal SK.
            'tmt_golongan' => $golongan != $aktif->golongan_id ? $baris->tanggal_sk : $aktif->tmt_golongan,
            'nomor_sk' => $baris->nomor_sk ?? $aktif->nomor_sk,
            'tanggal_sk' => $baris->tanggal_sk ?? $aktif->tanggal_sk,
            'is_plt' => $aktif->is_plt,
            'is_aktif' => true,
        ]);
    }

    private function buatPenempatanBaru(LaporanBulanan $laporan, LaporanPegawai $baris): RiwayatJabatan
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

        // Tanpa riwayat aktif: pakai usulan di laporan, atau snapshot kalau penempatan lama sudah ditutup.
        $jabatan = $baris->jabatanEfektifId();
        $isPlt = $baris->isPltEfektif();

        if (! RiwayatJabatan::bolehDitambahkan($baris->pegawai_id, 'sekolah', $laporan->sekolah_id, $jabatan, $isPlt)) {
            throw new DomainException("Pegawai {$baris->pegawai->nama} masih aktif di sekolah lain.");
        }

        return RiwayatJabatan::create([
            'pegawai_id' => $baris->pegawai_id,
            'unit' => 'sekolah',
            'sekolah_id' => $laporan->sekolah_id,
            'jabatan_id' => $jabatan,
            'golongan_id' => $baris->golonganEfektifId(),
            'tmt_golongan' => $baris->golongan_baru_id ? $baris->tanggal_sk : $baris->riwayatJabatan?->tmt_golongan,
            'nomor_sk' => $baris->nomor_sk,
            'tanggal_sk' => $baris->tanggal_sk,
            'is_plt' => $isPlt,
            'is_aktif' => true,
        ]);
    }
}
