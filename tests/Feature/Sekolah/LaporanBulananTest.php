<?php

namespace Tests\Feature\Sekolah;

use App\Models\LaporanAgamaSiswa;
use App\Models\LaporanBulanan;
use App\Models\LaporanInventaris;
use App\Models\LaporanPegawai;
use App\Models\LaporanPramuka;
use App\Models\LaporanSiswa;
use App\Models\RefItemInventaris;
use App\Models\RefJabatan;
use App\Models\RefMapel;
use App\Models\RiwayatJabatan;
use App\Models\Sekolah;
use App\Models\User;
use App\Services\Periode\BukaPeriodeService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanBulananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function operatorSekolah(Sekolah $sekolah): User
    {
        $user = User::factory()->create(['sekolah_id' => $sekolah->id]);
        $user->assignRole('operator_sekolah');

        return $user;
    }

    private function buatLaporan(Sekolah $sekolah): LaporanBulanan
    {
        $periode = app(BukaPeriodeService::class)->buka(7, 2026, '2026-08-05', null);

        return LaporanBulanan::where('periode_id', $periode->id)->where('sekolah_id', $sekolah->id)->firstOrFail();
    }

    public function test_tab_siswa_bisa_disimpan_dan_akhir_ini_dihitung_otomatis(): void
    {
        $sekolah = Sekolah::factory()->create();
        $laporan = $this->buatLaporan($sekolah);
        $operator = $this->operatorSekolah($sekolah);

        $siswa = LaporanSiswa::where('laporan_bulanan_id', $laporan->id)->orderBy('kelas')->get();

        $payload = [];
        foreach ($siswa as $baris) {
            $payload[$baris->id] = ['masuk_l' => 2, 'masuk_p' => 1, 'keluar_l' => 0, 'keluar_p' => 0, 'absen_s' => 0, 'absen_i' => 0, 'absen_a' => 0];
        }

        $response = $this->actingAs($operator)->put("/sekolah-saya/laporan/{$laporan->id}/siswa", ['siswa' => $payload]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $baris = LaporanSiswa::find($siswa->first()->id);
        $this->assertSame(2, $baris->masuk_l);
        $this->assertSame($baris->akhir_lalu_l + 2, $baris->akhir_ini_l);
        $this->assertSame($baris->akhir_lalu_p + 1, $baris->akhir_ini_p);
    }

    public function test_saldo_awal_bisa_diisi_manual_pada_periode_pertama_sekolah(): void
    {
        $sekolah = Sekolah::factory()->create();
        $laporan = $this->buatLaporan($sekolah);
        $operator = $this->operatorSekolah($sekolah);

        $baris = LaporanSiswa::where('laporan_bulanan_id', $laporan->id)->where('kelas', 1)->first();
        $this->assertFalse($baris->akhir_lalu_terkunci);

        $response = $this->actingAs($operator)->put("/sekolah-saya/laporan/{$laporan->id}/siswa", [
            'siswa' => [$baris->id => [
                'akhir_lalu_l' => 20, 'akhir_lalu_p' => 15,
                'masuk_l' => 1, 'masuk_p' => 0, 'keluar_l' => 0, 'keluar_p' => 0,
                'absen_s' => 0, 'absen_i' => 0, 'absen_a' => 0,
            ]],
        ]);

        $response->assertRedirect();
        $baris->refresh();
        $this->assertSame(20, $baris->akhir_lalu_l);
        $this->assertSame(15, $baris->akhir_lalu_p);
        $this->assertSame(21, $baris->akhir_ini_l);
        $this->assertSame(15, $baris->akhir_ini_p);
    }

    public function test_saldo_awal_terkunci_dan_otomatis_pada_periode_berikutnya(): void
    {
        $sekolah = Sekolah::factory()->create();
        $laporanPertama = $this->buatLaporan($sekolah);
        $operator = $this->operatorSekolah($sekolah);

        $barisPertama = LaporanSiswa::where('laporan_bulanan_id', $laporanPertama->id)->where('kelas', 1)->first();
        $this->actingAs($operator)->put("/sekolah-saya/laporan/{$laporanPertama->id}/siswa", [
            'siswa' => [$barisPertama->id => [
                'akhir_lalu_l' => 20, 'akhir_lalu_p' => 15,
                'masuk_l' => 0, 'masuk_p' => 0, 'keluar_l' => 0, 'keluar_p' => 0,
                'absen_s' => 0, 'absen_i' => 0, 'absen_a' => 0,
            ]],
        ]);

        app(BukaPeriodeService::class)->buka(8, 2026, '2026-09-05', null);
        $laporanKedua = LaporanBulanan::where('sekolah_id', $sekolah->id)->where('id', '!=', $laporanPertama->id)->firstOrFail();
        $barisKedua = LaporanSiswa::where('laporan_bulanan_id', $laporanKedua->id)->where('kelas', 1)->first();

        $this->assertTrue($barisKedua->akhir_lalu_terkunci);
        $this->assertSame(20, $barisKedua->akhir_lalu_l);
        $this->assertSame(15, $barisKedua->akhir_lalu_p);

        $response = $this->actingAs($operator)->put("/sekolah-saya/laporan/{$laporanKedua->id}/siswa", [
            'siswa' => [$barisKedua->id => [
                'akhir_lalu_l' => 999, 'akhir_lalu_p' => 999,
                'masuk_l' => 2, 'masuk_p' => 0, 'keluar_l' => 0, 'keluar_p' => 0,
                'absen_s' => 0, 'absen_i' => 0, 'absen_a' => 0,
            ]],
        ]);

        $response->assertRedirect();
        $barisKedua->refresh();
        $this->assertSame(20, $barisKedua->akhir_lalu_l);
        $this->assertSame(22, $barisKedua->akhir_ini_l);
    }

    public function test_tab_siswa_menolak_angka_negatif(): void
    {
        $sekolah = Sekolah::factory()->create();
        $laporan = $this->buatLaporan($sekolah);
        $operator = $this->operatorSekolah($sekolah);
        $idKelas1 = LaporanSiswa::where('laporan_bulanan_id', $laporan->id)->where('kelas', 1)->first()->id;

        $response = $this->actingAs($operator)->put("/sekolah-saya/laporan/{$laporan->id}/siswa", [
            'siswa' => [$idKelas1 => ['masuk_l' => -1, 'masuk_p' => 0, 'keluar_l' => 0, 'keluar_p' => 0, 'absen_s' => 0, 'absen_i' => 0, 'absen_a' => 0]],
        ]);

        $response->assertSessionHasErrors("siswa.{$idKelas1}.masuk_l");
    }

    public function test_tab_siswa_menolak_keluar_melebihi_jumlah_siswa(): void
    {
        $sekolah = Sekolah::factory()->create();
        $laporan = $this->buatLaporan($sekolah);
        $operator = $this->operatorSekolah($sekolah);
        $baris = LaporanSiswa::where('laporan_bulanan_id', $laporan->id)->where('kelas', 1)->first();

        $response = $this->actingAs($operator)->put("/sekolah-saya/laporan/{$laporan->id}/siswa", [
            'siswa' => [$baris->id => [
                'masuk_l' => 0, 'masuk_p' => 0,
                'keluar_l' => $baris->akhir_lalu_l + 1, 'keluar_p' => 0,
                'absen_s' => 0, 'absen_i' => 0, 'absen_a' => 0,
            ]],
        ]);

        $response->assertSessionHasErrors("siswa.{$baris->id}.keluar_l");
    }

    public function test_tab_agama_harus_sama_dengan_total_siswa_per_kelas(): void
    {
        $sekolah = Sekolah::factory()->create();
        $laporan = $this->buatLaporan($sekolah);
        $operator = $this->operatorSekolah($sekolah);

        $baris = LaporanSiswa::where('laporan_bulanan_id', $laporan->id)->where('kelas', 1)->first();
        $baris->update(['akhir_ini_l' => 5, 'akhir_ini_p' => 5]);

        $agama = LaporanAgamaSiswa::where('laporan_bulanan_id', $laporan->id)->where('kelas', 1)->get();
        $payload = [];
        foreach ($agama as $i => $row) {
            $payload[$row->id] = $i === 0
                ? ['jumlah_l' => 5, 'jumlah_p' => 5]
                : ['jumlah_l' => 0, 'jumlah_p' => 0];
        }

        $response = $this->actingAs($operator)->put("/sekolah-saya/laporan/{$laporan->id}/agama", ['agama' => $payload]);
        $response->assertSessionDoesntHaveErrors();

        $payload[$agama->first()->id] = ['jumlah_l' => 1, 'jumlah_p' => 1];
        $response = $this->actingAs($operator)->put("/sekolah-saya/laporan/{$laporan->id}/agama", ['agama' => $payload]);
        $response->assertSessionHasErrors('agama.kelas_1');
    }

    public function test_tab_pegawai_hanya_menyimpan_jam_mengajar_kelas_mapel_dan_absen(): void
    {
        $sekolah = Sekolah::factory()->create();
        $jabatan = RefJabatan::factory()->create();
        $riwayat = RiwayatJabatan::factory()->create(['sekolah_id' => $sekolah->id, 'jabatan_id' => $jabatan->id, 'is_aktif' => true]);
        $mapel = RefMapel::create(['nama' => 'Matematika']);

        $laporan = $this->buatLaporan($sekolah);
        $operator = $this->operatorSekolah($sekolah);

        $baris = LaporanPegawai::where('laporan_bulanan_id', $laporan->id)->where('pegawai_id', $riwayat->pegawai_id)->first();

        $response = $this->actingAs($operator)->put("/sekolah-saya/laporan/{$laporan->id}/pegawai", [
            'pegawai' => [
                $baris->id => [
                    'kelas_diajar' => '1',
                    'mapel_id' => $mapel->id,
                    'jam_mengajar' => 24,
                    'absen_s' => 1,
                    'absen_i' => 0,
                    'absen_a' => 0,
                ],
            ],
        ]);

        $response->assertRedirect();
        $baris->refresh();
        $this->assertSame('1', $baris->kelas_diajar);
        $this->assertSame($mapel->id, $baris->mapel_id);
        $this->assertSame(24, $baris->jam_mengajar);
        $this->assertSame(1, $baris->absen_s);
        $this->assertNull($baris->status_konfirmasi);
        $this->assertFalse($baris->is_dikonfirmasi);
    }

    public function test_tab_inventaris_pramuka_dan_hari_sekolah_efektif_bisa_disimpan(): void
    {
        $sekolah = Sekolah::factory()->create();
        RefItemInventaris::create(['nama' => 'Meja', 'satuan' => 'buah', 'urutan' => 1, 'aktif' => true]);

        $laporan = $this->buatLaporan($sekolah);
        $operator = $this->operatorSekolah($sekolah);

        $itemBaris = LaporanInventaris::where('laporan_bulanan_id', $laporan->id)->first();
        $pramukaBaris = LaporanPramuka::where('laporan_bulanan_id', $laporan->id)->get();

        $pramukaPayload = [];
        foreach ($pramukaBaris as $p) {
            $pramukaPayload[$p->id] = ['jumlah_l' => 3, 'jumlah_p' => 4];
        }

        $response = $this->actingAs($operator)->put("/sekolah-saya/laporan/{$laporan->id}/inventaris", [
            'hari_sekolah_efektif' => 22,
            'inventaris' => [$itemBaris->id => ['jumlah' => 10]],
            'pramuka' => $pramukaPayload,
        ]);

        $response->assertRedirect();
        $laporan->refresh();
        $this->assertSame(22, $laporan->hari_sekolah_efektif);
        $this->assertEquals(10, $itemBaris->refresh()->jumlah);
        $this->assertSame(3, $pramukaBaris->first()->refresh()->jumlah_l);
    }

    public function test_operator_sekolah_lain_tidak_bisa_mengubah_laporan_sekolah_lain(): void
    {
        $sekolahA = Sekolah::factory()->create();
        $sekolahB = Sekolah::factory()->create();
        $laporanA = $this->buatLaporan($sekolahA);
        $operatorB = $this->operatorSekolah($sekolahB);

        $response = $this->actingAs($operatorB)->get("/sekolah-saya/laporan/{$laporanA->id}");

        $response->assertForbidden();
    }

    public function test_laporan_yang_sudah_tidak_draft_tidak_bisa_diubah(): void
    {
        $sekolah = Sekolah::factory()->create();
        $laporan = $this->buatLaporan($sekolah);
        $laporan->update(['status' => 'dikirim']);
        $operator = $this->operatorSekolah($sekolah);

        $idKelas1 = LaporanSiswa::where('laporan_bulanan_id', $laporan->id)->where('kelas', 1)->first()->id;

        $response = $this->actingAs($operator)->put("/sekolah-saya/laporan/{$laporan->id}/siswa", [
            'siswa' => [$idKelas1 => ['masuk_l' => 1, 'masuk_p' => 0, 'keluar_l' => 0, 'keluar_p' => 0, 'absen_s' => 0, 'absen_i' => 0, 'absen_a' => 0]],
        ]);

        $response->assertForbidden();
    }

    public function test_draft_tersimpan_dan_bisa_dilihat_lagi(): void
    {
        $sekolah = Sekolah::factory()->create();
        $laporan = $this->buatLaporan($sekolah);
        $operator = $this->operatorSekolah($sekolah);
        $baris = LaporanSiswa::where('laporan_bulanan_id', $laporan->id)->where('kelas', 2)->first();

        $this->actingAs($operator)->put("/sekolah-saya/laporan/{$laporan->id}/siswa", [
            'siswa' => [$baris->id => ['masuk_l' => 7, 'masuk_p' => 9, 'keluar_l' => 0, 'keluar_p' => 0, 'absen_s' => 0, 'absen_i' => 0, 'absen_a' => 0]],
        ]);

        $response = $this->actingAs($operator)->get("/sekolah-saya/laporan/{$laporan->id}");

        $response->assertOk();
        $response->assertSee("name=\"siswa[{$baris->id}][masuk_l]\" value=\"7\"", false);
        $response->assertSee("name=\"siswa[{$baris->id}][masuk_p]\" value=\"9\"", false);
    }
}
