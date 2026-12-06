<?php

namespace Tests\Feature\Korwil;

use App\Models\LaporanBulanan;
use App\Models\LaporanInventaris;
use App\Models\LaporanPegawai;
use App\Models\LaporanSiswa;
use App\Models\Pegawai;
use App\Models\Periode;
use App\Models\RefGolongan;
use App\Models\RefItemInventaris;
use App\Models\RefJabatan;
use App\Models\RefStatusKepegawaian;
use App\Models\RiwayatJabatan;
use App\Models\Sekolah;
use App\Models\User;
use App\Services\Periode\BukaPeriodeService;
use Database\Seeders\RefGolonganSeeder;
use Database\Seeders\RefStatusKepegawaianSeeder;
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

    /**
     * Konfirmasi bulan lalu baru diterapkan ke data induk saat divalidasi, jadi
     * kalau periode baru dibuka sebelum itu, isinya harus tetap konsisten.
     */
    public function test_konfirmasi_bulan_lalu_yang_belum_divalidasi_tetap_terbawa_ke_periode_baru(): void
    {
        $this->seed([RefGolonganSeeder::class, RefStatusKepegawaianSeeder::class]);
        $sekolah = Sekolah::factory()->create();
        $golonganIIIa = RefGolongan::where('kode', 'III/a')->value('id');
        $golonganIIIb = RefGolongan::where('kode', 'III/b')->value('id');
        $pppk = RefStatusKepegawaian::where('kode', 'pppk')->value('id');

        $pensiun = RiwayatJabatan::factory()->create(['sekolah_id' => $sekolah->id]);
        $naikPangkat = RiwayatJabatan::factory()->create(['sekolah_id' => $sekolah->id, 'golongan_id' => $golonganIIIa]);
        $pegawaiBaru = Pegawai::factory()->create(['is_aktif' => false]);
        $jabatanBaru = RefJabatan::factory()->create();

        $layanan = app(BukaPeriodeService::class);
        $juni = $layanan->buka(6, 2026, '2026-07-05', null);
        $laporanJuni = LaporanBulanan::where('periode_id', $juni->id)->firstOrFail();
        $laporanJuni->pegawai()->where('pegawai_id', $pensiun->pegawai_id)->update(['status_konfirmasi' => 'pensiun']);
        $laporanJuni->pegawai()->where('pegawai_id', $naikPangkat->pegawai_id)->update([
            'status_konfirmasi' => 'tetap',
            'golongan_baru_id' => $golonganIIIb,
            'status_kepegawaian_id' => $pppk,
        ]);
        $laporanJuni->pegawai()->create([
            'pegawai_id' => $pegawaiBaru->id,
            'status_kepegawaian_id' => $pppk,
            'jabatan_baru_id' => $jabatanBaru->id,
            'status_konfirmasi' => 'baru',
            'alasan' => 'cpns_pppk_baru',
        ]);

        $juli = $layanan->buka(7, 2026, '2026-08-05', null);
        $barisJuli = LaporanBulanan::where('periode_id', $juli->id)->firstOrFail()->pegawai()->get()->keyBy('pegawai_id');

        $this->assertFalse($barisJuli->has($pensiun->pegawai_id));
        $this->assertSame($golonganIIIb, $barisJuli[$naikPangkat->pegawai_id]->golongan_baru_id);
        $this->assertSame($pppk, $barisJuli[$naikPangkat->pegawai_id]->status_kepegawaian_id);
        $this->assertTrue($barisJuli->has($pegawaiBaru->id));
        $this->assertSame($jabatanBaru->id, $barisJuli[$pegawaiBaru->id]->jabatan_baru_id);
        $this->assertNull($barisJuli[$pegawaiBaru->id]->status_konfirmasi);
    }
}
