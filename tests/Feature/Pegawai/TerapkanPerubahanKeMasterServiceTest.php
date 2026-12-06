<?php

namespace Tests\Feature\Pegawai;

use App\Models\RefJabatan;
use App\Models\RiwayatJabatan;
use App\Models\Sekolah;
use App\Services\Pegawai\TerapkanPerubahanKeMasterService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataLaporanPegawai;
use Tests\TestCase;

class TerapkanPerubahanKeMasterServiceTest extends TestCase
{
    use BuatDataLaporanPegawai, RefreshDatabase;

    private TerapkanPerubahanKeMasterService $terapkan;

    private Sekolah $sekolahA;

    private Sekolah $sekolahB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanReferensi();
        $this->terapkan = app(TerapkanPerubahanKeMasterService::class);
        $this->sekolahA = Sekolah::factory()->create();
        $this->sekolahB = Sekolah::factory()->create();
    }

    public function test_pensiun_menonaktifkan_riwayat_dan_pegawai(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayat = $this->penempatan($pegawai, $this->sekolahA);
        $laporan = $this->laporan($this->sekolahA, 7);
        $this->baris($laporan, $pegawai, $riwayat, ['status_konfirmasi' => 'pensiun', 'alasan' => 'BUP']);

        $this->terapkan->terapkanUntukLaporan($laporan);

        $this->assertFalse($riwayat->fresh()->is_aktif);
        $this->assertFalse($pegawai->fresh()->is_aktif);
    }

    public function test_mutasi_keluar_menonaktifkan_riwayat_tapi_pegawai_tetap_aktif(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayat = $this->penempatan($pegawai, $this->sekolahA);
        $laporan = $this->laporan($this->sekolahA, 7);
        $this->baris($laporan, $pegawai, $riwayat, ['status_konfirmasi' => 'mutasi_keluar', 'alasan' => 'pindah']);

        $this->terapkan->terapkanUntukLaporan($laporan);

        $this->assertFalse($riwayat->fresh()->is_aktif);
        $this->assertTrue($pegawai->fresh()->is_aktif);
    }

    public function test_usulan_golongan_dan_jabatan_membuat_versi_riwayat_baru(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayatLama = $this->penempatan($pegawai, $this->sekolahA);
        $jabatanBaru = RefJabatan::factory()->create();
        $laporan = $this->laporan($this->sekolahA, 7);
        $baris = $this->baris($laporan, $pegawai, $riwayatLama, [
            'golongan_baru_id' => $this->golonganId('III/b'),
            'jabatan_baru_id' => $jabatanBaru->id,
            'nomor_sk' => '800/77',
            'tanggal_sk' => '2026-07-01',
        ]);

        $this->terapkan->terapkanUntukLaporan($laporan);

        $this->assertFalse($riwayatLama->fresh()->is_aktif);
        $riwayatBaru = RiwayatJabatan::find($baris->fresh()->riwayat_jabatan_id);
        $this->assertNotSame($riwayatLama->id, $riwayatBaru->id);
        $this->assertTrue($riwayatBaru->is_aktif);
        $this->assertSame($this->golonganId('III/b'), $riwayatBaru->golongan_id);
        $this->assertSame($jabatanBaru->id, $riwayatBaru->jabatan_id);
        $this->assertSame('800/77', $riwayatBaru->nomor_sk);
        $this->assertSame('2026-07-01', $riwayatBaru->tmt_golongan->format('Y-m-d'));
    }

    public function test_pegawai_baru_mendapat_penempatan_dan_diaktifkan(): void
    {
        $pegawai = $this->pegawaiBerstatus('pppk', ['is_aktif' => false]);
        $jabatan = RefJabatan::factory()->create();
        $laporan = $this->laporan($this->sekolahA, 7);
        $baris = $this->baris($laporan, $pegawai, null, [
            'status_konfirmasi' => 'baru',
            'alasan' => 'cpns_pppk_baru',
            'jabatan_baru_id' => $jabatan->id,
            'golongan_baru_id' => $this->golonganId('IX'),
        ]);

        $this->terapkan->terapkanUntukLaporan($laporan);

        $riwayat = RiwayatJabatan::find($baris->fresh()->riwayat_jabatan_id);
        $this->assertSame($this->sekolahA->id, $riwayat->sekolah_id);
        $this->assertSame($jabatan->id, $riwayat->jabatan_id);
        $this->assertSame($this->golonganId('IX'), $riwayat->golongan_id);
        $this->assertTrue($riwayat->is_aktif);
        $this->assertTrue($pegawai->fresh()->is_aktif);
    }

    public function test_ganti_status_disinkronkan_ke_pegawai(): void
    {
        $pegawai = $this->pegawaiBerstatus('non_asn');
        $riwayat = $this->penempatan($pegawai, $this->sekolahA, ['golongan_id' => null]);
        $laporan = $this->laporan($this->sekolahA, 7);
        $this->baris($laporan, $pegawai, $riwayat, [
            'status_kepegawaian_id' => $this->statusId('pppk'),
            'golongan_baru_id' => $this->golonganId('IX'),
        ]);

        $this->terapkan->terapkanUntukLaporan($laporan);

        $this->assertSame($this->statusId('pppk'), $pegawai->fresh()->status_kepegawaian_id);
    }

    public function test_pindahan_menutup_penempatan_lama_yang_sudah_dikonfirmasi_mutasi_keluar(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayatA = $this->penempatan($pegawai, $this->sekolahA);
        $this->baris($this->laporan($this->sekolahA, 7), $pegawai, $riwayatA, ['status_konfirmasi' => 'mutasi_keluar', 'alasan' => 'pindah']);
        $laporanB = $this->laporan($this->sekolahB, 7);
        $this->baris($laporanB, $pegawai, null, [
            'status_konfirmasi' => 'baru',
            'alasan' => 'pindahan_masuk',
            'jabatan_baru_id' => $riwayatA->jabatan_id,
        ]);

        $this->terapkan->terapkanUntukLaporan($laporanB);

        $this->assertFalse($riwayatA->fresh()->is_aktif);
        $this->assertTrue($pegawai->riwayatJabatanAktif()->where('sekolah_id', $this->sekolahB->id)->exists());
    }

    public function test_pegawai_baru_yang_masih_aktif_di_sekolah_lain_ditolak(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayatA = $this->penempatan($pegawai, $this->sekolahA);
        $laporanB = $this->laporan($this->sekolahB, 7);
        $this->baris($laporanB, $pegawai, null, [
            'status_konfirmasi' => 'baru',
            'alasan' => 'pindahan_masuk',
            'jabatan_baru_id' => $riwayatA->jabatan_id,
        ]);

        $this->expectException(DomainException::class);

        $this->terapkan->terapkanUntukLaporan($laporanB);
    }

    public function test_plt_kepala_sekolah_di_sekolah_kedua_tetap_diizinkan(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayatA = $this->pltKepalaSekolah($pegawai, $this->sekolahA);
        $laporanB = $this->laporan($this->sekolahB, 7);
        $this->baris($laporanB, $pegawai, null, [
            'status_konfirmasi' => 'baru',
            'alasan' => 'lainnya',
            'jabatan_baru_id' => $riwayatA->jabatan_id,
            'is_plt' => true,
        ]);

        $this->terapkan->terapkanUntukLaporan($laporanB);

        $this->assertTrue($riwayatA->fresh()->is_aktif);
        $this->assertSame(2, $pegawai->riwayatJabatanAktif()->count());
    }
}
