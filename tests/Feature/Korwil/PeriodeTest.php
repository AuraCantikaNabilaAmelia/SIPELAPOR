<?php

namespace Tests\Feature\Korwil;

use App\Models\LaporanBulanan;
use App\Models\LaporanInventaris;
use App\Models\LaporanPegawai;
use App\Models\LaporanSiswa;
use App\Models\Periode;
use App\Models\RefItemInventaris;
use App\Models\RefJabatan;
use App\Models\RiwayatJabatan;
use App\Models\Sekolah;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function operatorKorwil(): User
    {
        $user = User::factory()->create();
        $user->assignRole('operator_korwil');

        return $user;
    }

    public function test_operator_korwil_bisa_membuka_periode_dan_draft_dibuat_untuk_semua_sekolah(): void
    {
        Sekolah::factory()->count(3)->create();
        RefItemInventaris::create(['nama' => 'Meja', 'satuan' => 'buah', 'urutan' => 1, 'aktif' => true]);
        RefItemInventaris::create(['nama' => 'Kursi', 'satuan' => 'buah', 'urutan' => 2, 'aktif' => true]);

        $response = $this->actingAs($this->operatorKorwil())->post('/korwil/periode', [
            'bulan' => 7,
            'tahun' => 2026,
            'tenggat_setor' => '2026-08-05',
        ]);

        $periode = Periode::where('bulan', 7)->where('tahun', 2026)->firstOrFail();
        $response->assertRedirect(route('korwil.periode'));

        $this->assertSame(3, LaporanBulanan::where('periode_id', $periode->id)->count());

        $laporan = LaporanBulanan::where('periode_id', $periode->id)->first();
        $this->assertSame('draft', $laporan->status);
        $this->assertSame(6, LaporanSiswa::where('laporan_bulanan_id', $laporan->id)->count());
        $this->assertSame(36, $laporan->agamaSiswa()->count());
        $this->assertSame(3, $laporan->pramuka()->count());
        $this->assertSame(2, LaporanInventaris::where('laporan_bulanan_id', $laporan->id)->count());
    }

    public function test_tidak_bisa_membuka_periode_bulan_tahun_yang_sama_dua_kali(): void
    {
        Periode::factory()->create(['bulan' => 7, 'tahun' => 2026]);

        $response = $this->actingAs($this->operatorKorwil())->post('/korwil/periode', [
            'bulan' => 7,
            'tahun' => 2026,
            'tenggat_setor' => '2026-08-05',
        ]);

        $response->assertSessionHasErrors('bulan');
    }

    public function test_draft_periode_baru_terisi_otomatis_dari_periode_sebelumnya(): void
    {
        $sekolah = Sekolah::factory()->create();
        $item = RefItemInventaris::create(['nama' => 'Komputer', 'satuan' => 'unit', 'urutan' => 1, 'aktif' => true]);
        $jabatan = RefJabatan::factory()->create();
        $riwayat = RiwayatJabatan::factory()->create([
            'sekolah_id' => $sekolah->id,
            'jabatan_id' => $jabatan->id,
            'is_aktif' => true,
        ]);

        $korwil = $this->operatorKorwil();

        $this->actingAs($korwil)->post('/korwil/periode', ['bulan' => 6, 'tahun' => 2026, 'tenggat_setor' => '2026-07-05']);
        $periodeJuni = Periode::where('bulan', 6)->where('tahun', 2026)->first();
        $laporanJuni = LaporanBulanan::where('periode_id', $periodeJuni->id)->where('sekolah_id', $sekolah->id)->first();

        LaporanSiswa::where('laporan_bulanan_id', $laporanJuni->id)->where('kelas', 1)->update([
            'akhir_ini_l' => 15,
            'akhir_ini_p' => 10,
        ]);
        LaporanInventaris::where('laporan_bulanan_id', $laporanJuni->id)->where('item_id', $item->id)->update(['jumlah' => 5]);
        LaporanPegawai::where('laporan_bulanan_id', $laporanJuni->id)->where('pegawai_id', $riwayat->pegawai_id)->update([
            'jam_mengajar' => 24,
            'kelas_diajar' => '1',
        ]);

        $this->actingAs($korwil)->post('/korwil/periode', ['bulan' => 7, 'tahun' => 2026, 'tenggat_setor' => '2026-08-05']);
        $periodeJuli = Periode::where('bulan', 7)->where('tahun', 2026)->first();
        $laporanJuli = LaporanBulanan::where('periode_id', $periodeJuli->id)->where('sekolah_id', $sekolah->id)->first();

        $siswaKelas1 = LaporanSiswa::where('laporan_bulanan_id', $laporanJuli->id)->where('kelas', 1)->first();
        $this->assertSame(15, $siswaKelas1->akhir_lalu_l);
        $this->assertSame(10, $siswaKelas1->akhir_lalu_p);
        $this->assertSame(15, $siswaKelas1->akhir_ini_l);

        $inventarisJuli = LaporanInventaris::where('laporan_bulanan_id', $laporanJuli->id)->where('item_id', $item->id)->first();
        $this->assertEquals(5, $inventarisJuli->jumlah);

        $pegawaiJuli = LaporanPegawai::where('laporan_bulanan_id', $laporanJuli->id)->where('pegawai_id', $riwayat->pegawai_id)->first();
        $this->assertSame(24, $pegawaiJuli->jam_mengajar);
        $this->assertSame('1', $pegawaiJuli->kelas_diajar);
    }

    public function test_bukan_operator_korwil_tidak_bisa_membuka_periode(): void
    {
        $user = User::factory()->create();
        $user->assignRole('operator_sekolah');

        $response = $this->actingAs($user)->post('/korwil/periode', [
            'bulan' => 7,
            'tahun' => 2026,
            'tenggat_setor' => '2026-08-05',
        ]);

        $response->assertForbidden();
    }
}
