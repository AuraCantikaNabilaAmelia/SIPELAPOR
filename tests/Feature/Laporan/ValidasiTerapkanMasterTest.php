<?php

namespace Tests\Feature\Laporan;

use App\Models\LaporanBulanan;
use App\Models\LaporanStatusLog;
use App\Models\PerubahanPegawai;
use App\Models\RefJabatan;
use App\Models\RiwayatJabatan;
use App\Models\Sekolah;
use App\Models\User;
use App\Services\Periode\BukaPeriodeService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataLaporanPegawai;
use Tests\TestCase;

class ValidasiTerapkanMasterTest extends TestCase
{
    use BuatDataLaporanPegawai, RefreshDatabase;

    private Sekolah $sekolah;

    private User $korwil;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->siapkanReferensi();

        $this->sekolah = Sekolah::factory()->create();
        $this->korwil = User::factory()->create();
        $this->korwil->assignRole('operator_korwil');
    }

    private function validasi(LaporanBulanan $laporan): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->korwil)->post("/laporan/{$laporan->id}/validasi");
    }

    public function test_validasi_mencatat_perubahan_dan_menerapkannya_ke_data_induk(): void
    {
        $naikPangkat = $this->pegawaiBerstatus('pns');
        $riwayatNaik = $this->penempatan($naikPangkat, $this->sekolah);
        $pensiun = $this->pegawaiBerstatus('pns');
        $riwayatPensiun = $this->penempatan($pensiun, $this->sekolah);
        $pegawaiBaru = $this->pegawaiBerstatus('pppk', ['is_aktif' => false]);

        $juni = $this->laporan($this->sekolah, 6);
        $juni->update(['status' => 'divalidasi']);
        $this->baris($juni, $naikPangkat, $riwayatNaik);
        $this->baris($juni, $pensiun, $riwayatPensiun);

        $juli = $this->laporan($this->sekolah, 7);
        $juli->update(['status' => 'dikirim']);
        $this->baris($juli, $naikPangkat, $riwayatNaik, ['golongan_baru_id' => $this->golonganId('III/b'), 'nomor_sk' => '800/1', 'tanggal_sk' => '2026-07-01']);
        $this->baris($juli, $pensiun, $riwayatPensiun, ['status_konfirmasi' => 'pensiun', 'alasan' => 'BUP']);
        $this->baris($juli, $pegawaiBaru, null, [
            'status_konfirmasi' => 'baru',
            'alasan' => 'cpns_pppk_baru',
            'jabatan_baru_id' => RefJabatan::factory()->create()->id,
            'golongan_baru_id' => $this->golonganId('IX'),
        ]);

        $this->validasi($juli)->assertSessionHasNoErrors();

        $this->assertSame('divalidasi', $juli->fresh()->status);
        $this->assertFalse($riwayatNaik->fresh()->is_aktif);
        $this->assertSame([$this->golonganId('III/b')], $naikPangkat->riwayatJabatanAktif()->pluck('golongan_id')->all());
        $this->assertFalse($riwayatPensiun->fresh()->is_aktif);
        $this->assertFalse($pensiun->fresh()->is_aktif);
        $this->assertTrue($pegawaiBaru->fresh()->is_aktif);
        $this->assertTrue($pegawaiBaru->riwayatJabatanAktif()->where('sekolah_id', $this->sekolah->id)->exists());

        $this->assertEqualsCanonicalizing(
            ['naik_pangkat', 'keluar', 'masuk'],
            PerubahanPegawai::where('periode_id', $juli->periode_id)->pluck('jenis_perubahan')->all()
        );
    }

    public function test_penerapan_gagal_membatalkan_seluruh_validasi(): void
    {
        $sekolahLain = Sekolah::factory()->create();
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayatLain = $this->penempatan($pegawai, $sekolahLain);

        $this->laporan($this->sekolah, 6)->update(['status' => 'divalidasi']);
        $juli = $this->laporan($this->sekolah, 7);
        $juli->update(['status' => 'dikirim']);
        $this->baris($juli, $pegawai, null, [
            'status_konfirmasi' => 'baru',
            'alasan' => 'pindahan_masuk',
            'jabatan_baru_id' => $riwayatLain->jabatan_id,
        ]);

        $this->validasi($juli)->assertSessionHasErrors('status');

        $this->assertSame('dikirim', $juli->fresh()->status);
        $this->assertSame(0, LaporanStatusLog::count());
        $this->assertSame(0, PerubahanPegawai::count());
        $this->assertSame(1, RiwayatJabatan::where('pegawai_id', $pegawai->id)->count());
    }

    public function test_usulan_naik_pangkat_yang_terbawa_ke_bulan_berikutnya_tidak_diterapkan_dua_kali(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayatAwal = $this->penempatan($pegawai, $this->sekolah);
        $layanan = app(BukaPeriodeService::class);

        $periodeJuni = $layanan->buka(6, 2026, '2026-07-05', null);
        $juni = LaporanBulanan::where('periode_id', $periodeJuni->id)->firstOrFail();
        $juni->pegawai()->update([
            'status_konfirmasi' => 'tetap',
            'is_dikonfirmasi' => true,
            'golongan_baru_id' => $this->golonganId('III/b'),
            'nomor_sk' => '800/2',
            'tanggal_sk' => '2026-06-01',
        ]);

        // Juli dibuka sebelum Juni divalidasi, jadi usulan III/b ikut terbawa.
        $periodeJuli = $layanan->buka(7, 2026, '2026-08-05', null);
        $juli = LaporanBulanan::where('periode_id', $periodeJuli->id)->firstOrFail();
        $this->assertSame($this->golonganId('III/b'), $juli->pegawai()->first()->golongan_baru_id);
        $juli->pegawai()->update(['status_konfirmasi' => 'tetap', 'is_dikonfirmasi' => true]);

        $juni->update(['status' => 'dikirim']);
        $this->validasi($juni)->assertSessionHasNoErrors();
        $juli->update(['status' => 'dikirim']);
        $this->validasi($juli)->assertSessionHasNoErrors();

        $aktif = $pegawai->riwayatJabatanAktif()->get();
        $this->assertCount(1, $aktif);
        $this->assertSame($this->golonganId('III/b'), $aktif->first()->golongan_id);
        $this->assertFalse($riwayatAwal->fresh()->is_aktif);
        $this->assertSame(2, RiwayatJabatan::where('pegawai_id', $pegawai->id)->count());

        $this->assertSame(
            ['tetap'],
            PerubahanPegawai::where('periode_id', $periodeJuli->id)->where('pegawai_id', $pegawai->id)->pluck('jenis_perubahan')->all()
        );
    }
}
