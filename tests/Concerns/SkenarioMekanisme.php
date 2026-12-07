<?php

namespace Tests\Concerns;

use App\Models\LaporanBulanan;
use App\Models\LaporanPegawai;
use App\Models\Pegawai;
use App\Models\Periode;
use App\Models\RefGolongan;
use App\Models\RefJabatan;
use App\Models\RefStatusKepegawaian;
use App\Models\RekapMekanisme;
use App\Models\Sekolah;
use App\Models\User;
use App\Services\Laporan\AlurLaporanService;
use App\Services\Mekanisme\AlurRekapService;
use App\Services\Periode\BukaPeriodeService;
use Database\Seeders\DatabaseSeeder;

/**
 * Skenario dari data seeder: Juni semua tetap & divalidasi (data dasar), lalu
 * Juli dengan perubahan terskrip pada pegawai kurasi PegawaiSeeder.
 */
trait SkenarioMekanisme
{
    protected User $korwil;

    protected User $korwilcam;

    protected function siapkanSeeder(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->korwil = User::role('operator_korwil')->firstOrFail();
        $this->korwilcam = User::role('korwilcam')->firstOrFail();
    }

    protected function bukaDanValidasi(int $bulan, ?callable $ubah = null): Periode
    {
        $periode = app(BukaPeriodeService::class)->buka($bulan, 2026, '2026-12-31', null);

        LaporanPegawai::whereHas('laporanBulanan', fn ($q) => $q->where('periode_id', $periode->id))
            ->update(['status_konfirmasi' => 'tetap', 'is_dikonfirmasi' => true]);

        if ($ubah) {
            $ubah($periode);
        }

        $alur = app(AlurLaporanService::class);
        foreach (LaporanBulanan::where('periode_id', $periode->id)->orderBy('sekolah_id')->get() as $laporan) {
            $alur->ajukan($laporan, $this->korwil);
            $alur->setujui($laporan, $this->korwil);
            $alur->validasi($laporan, $this->korwil);
        }

        return $periode;
    }

    /**
     * Juli: Agus naik pangkat III/b→III/c, Dewi pensiun (III/a), 2 PPPK baru (IX & V),
     * Yusuf (III/a) mutasi dari sekolah ke-4 ke sekolah ke-5.
     */
    protected function perubahanJuli(Periode $juli): void
    {
        $this->baris($juli, 'Agus Prasetyo, S.Pd.SD')->update([
            'golongan_baru_id' => $this->gol('III/c'), 'nomor_sk' => '800/1', 'tanggal_sk' => '2026-07-01',
        ]);
        $this->baris($juli, 'Dewi Lestari, S.Pd')->update(['status_konfirmasi' => 'pensiun', 'alasan' => 'BUP']);

        $this->pegawaiBaru($juli, 1, 'PPPK Contoh Sembilan', 'IX');
        $this->pegawaiBaru($juli, 4, 'PPPK Contoh Lima', 'V');

        $yusuf = $this->baris($juli, 'Yusuf Maulana, S.Pd');
        $yusuf->update(['status_konfirmasi' => 'mutasi_keluar', 'alasan' => 'SK Bupati']);
        $this->laporanSekolah($juli, 4)->pegawai()->create([
            'pegawai_id' => $yusuf->pegawai_id,
            'status_kepegawaian_id' => $yusuf->status_kepegawaian_id,
            'golongan_baru_id' => $this->gol('III/a'),
            'jabatan_baru_id' => RefJabatan::where('kode', 'GK')->value('id'),
            'status_konfirmasi' => 'baru',
            'alasan' => 'pindahan_masuk',
            'is_dikonfirmasi' => true,
        ]);
    }

    protected function generate(Periode $periode): RekapMekanisme
    {
        return app(AlurRekapService::class)->generate($periode, $this->korwil);
    }

    protected function baris(Periode $periode, string $nama): LaporanPegawai
    {
        return LaporanPegawai::whereHas('laporanBulanan', fn ($q) => $q->where('periode_id', $periode->id))
            ->whereHas('pegawai', fn ($q) => $q->where('nama', $nama))
            ->firstOrFail();
    }

    protected function laporanSekolah(Periode $periode, int $urutan): LaporanBulanan
    {
        $sekolah = Sekolah::orderBy('id')->skip($urutan)->firstOrFail();

        return LaporanBulanan::where('periode_id', $periode->id)->where('sekolah_id', $sekolah->id)->firstOrFail();
    }

    protected function gol(string $kode): int
    {
        return RefGolongan::where('kode', $kode)->value('id');
    }

    private function pegawaiBaru(Periode $periode, int $urutanSekolah, string $nama, string $golongan): void
    {
        $pppk = RefStatusKepegawaian::where('kode', 'pppk')->value('id');
        $pegawai = Pegawai::create([
            'nama' => $nama, 'l_p' => 'P', 'tingkat_pendidikan' => 'S1', 'status_kepegawaian_id' => $pppk, 'is_aktif' => false,
        ]);

        $this->laporanSekolah($periode, $urutanSekolah)->pegawai()->create([
            'pegawai_id' => $pegawai->id,
            'status_kepegawaian_id' => $pppk,
            'golongan_baru_id' => $this->gol($golongan),
            'jabatan_baru_id' => RefJabatan::where('kode', 'GK')->value('id'),
            'status_konfirmasi' => 'baru',
            'alasan' => 'cpns_pppk_baru',
            'is_dikonfirmasi' => true,
        ]);
    }
}
