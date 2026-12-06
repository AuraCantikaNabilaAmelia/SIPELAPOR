<?php

namespace Tests\Concerns;

use App\Models\LaporanBulanan;
use App\Models\LaporanPegawai;
use App\Models\Pegawai;
use App\Models\Periode;
use App\Models\RefGolongan;
use App\Models\RefJabatan;
use App\Models\RefJenisMutasi;
use App\Models\RefStatusKepegawaian;
use App\Models\RiwayatJabatan;
use App\Models\Sekolah;
use Database\Seeders\RefGolonganSeeder;
use Database\Seeders\RefJenisMutasiSeeder;
use Database\Seeders\RefStatusKepegawaianSeeder;

trait BuatDataLaporanPegawai
{
    protected function siapkanReferensi(): void
    {
        $this->seed([RefGolonganSeeder::class, RefStatusKepegawaianSeeder::class, RefJenisMutasiSeeder::class]);
    }

    protected function statusId(string $kode): int
    {
        return RefStatusKepegawaian::where('kode', $kode)->value('id');
    }

    protected function golonganId(string $kode): int
    {
        return RefGolongan::where('kode', $kode)->value('id');
    }

    protected function jenisMutasiId(string $nama): int
    {
        return RefJenisMutasi::where('nama', $nama)->value('id');
    }

    protected function pegawaiBerstatus(string $kodeStatus, array $atribut = []): Pegawai
    {
        return Pegawai::factory()->create(['status_kepegawaian_id' => $this->statusId($kodeStatus)] + $atribut);
    }

    protected function laporan(Sekolah $sekolah, int $bulan): LaporanBulanan
    {
        $periode = Periode::firstOrCreate(
            ['bulan' => $bulan, 'tahun' => 2026],
            ['tenggat_setor' => '2026-12-31', 'status' => 'dibuka']
        );

        return LaporanBulanan::create(['sekolah_id' => $sekolah->id, 'periode_id' => $periode->id, 'status' => 'draft']);
    }

    protected function penempatan(Pegawai $pegawai, Sekolah $sekolah, array $atribut = []): RiwayatJabatan
    {
        return RiwayatJabatan::factory()->create(array_merge([
            'pegawai_id' => $pegawai->id,
            'sekolah_id' => $sekolah->id,
            'golongan_id' => $this->golonganId('III/a'),
        ], $atribut));
    }

    protected function pltKepalaSekolah(Pegawai $pegawai, Sekolah $sekolah): RiwayatJabatan
    {
        $ks = RefJabatan::where('kode', RefJabatan::KODE_KEPALA_SEKOLAH)->first()
            ?? RefJabatan::factory()->kepalaSekolah()->create();

        return $this->penempatan($pegawai, $sekolah, ['jabatan_id' => $ks->id, 'is_plt' => true]);
    }

    protected function baris(LaporanBulanan $laporan, Pegawai $pegawai, ?RiwayatJabatan $riwayat, array $atribut = []): LaporanPegawai
    {
        return LaporanPegawai::create(array_merge([
            'laporan_bulanan_id' => $laporan->id,
            'pegawai_id' => $pegawai->id,
            'riwayat_jabatan_id' => $riwayat?->id,
            'status_kepegawaian_id' => $pegawai->status_kepegawaian_id,
            'status_konfirmasi' => 'tetap',
            'is_dikonfirmasi' => true,
        ], $atribut));
    }
}
