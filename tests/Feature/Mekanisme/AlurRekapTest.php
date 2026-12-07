<?php

namespace Tests\Feature\Mekanisme;

use App\Models\ApelKorwil;
use App\Models\LaporanBulanan;
use App\Models\RefJabatan;
use App\Models\RekapMekanisme;
use App\Models\RiwayatJabatan;
use App\Models\Sekolah;
use App\Models\User;
use App\Notifications\StatusRekapBerubah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuatDataLaporanPegawai;
use Tests\TestCase;

class AlurRekapTest extends TestCase
{
    use BuatDataLaporanPegawai, RefreshDatabase;

    private User $korwil;

    private User $korwilcam;

    private LaporanBulanan $laporanA;

    private LaporanBulanan $laporanB;

    private RiwayatJabatan $kantor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->siapkanReferensi();

        $this->korwil = User::factory()->create();
        $this->korwil->assignRole('operator_korwil');
        $this->korwilcam = User::factory()->create();
        $this->korwilcam->assignRole('korwilcam');

        $this->laporanA = $this->laporan(Sekolah::factory()->create(['nama' => 'SD Negeri Contoh A']), 7);
        $this->laporanB = $this->laporan(Sekolah::factory()->create(['nama' => 'SD Negeri Contoh B']), 7);
        $this->laporanA->update(['status' => 'divalidasi']);

        $staf = RefJabatan::factory()->create(['kode' => 'STAF', 'kategori' => 'korwil']);
        $this->kantor = RiwayatJabatan::factory()->create([
            'pegawai_id' => $this->pegawaiBerstatus('pns')->id, 'unit' => 'korwil', 'sekolah_id' => null, 'jabatan_id' => $staf->id,
        ]);
    }

    private function generate(): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->korwil)->post("/korwil/rekap-mekanisme/periode/{$this->laporanA->periode_id}/generate");
    }

    private function rekap(): RekapMekanisme
    {
        return RekapMekanisme::where('periode_id', $this->laporanA->periode_id)->firstOrFail();
    }

    public function test_generate_ditolak_selama_ada_laporan_belum_divalidasi(): void
    {
        $this->generate()->assertSessionHasErrors(['status' => 'Rekap belum bisa digenerate: 1 laporan sekolah belum divalidasi (SD Negeri Contoh B).']);
        $this->assertSame(0, RekapMekanisme::count());

        $this->actingAs($this->korwil)->get('/korwil/rekap-mekanisme')->assertSee('SD Negeri Contoh B');
    }

    public function test_alur_generate_ajukan_kembalikan_setujui_ekspor(): void
    {
        Notification::fake();
        $this->laporanB->update(['status' => 'divalidasi']);

        $this->generate()->assertSessionHasNoErrors();
        $rekap = $this->rekap();
        $this->assertSame('draft', $rekap->status);

        $this->actingAs($this->korwil)->get("/rekap-mekanisme/{$rekap->id}/ekspor")->assertSessionHasErrors('status');

        $this->actingAs($this->korwil)->post("/korwil/rekap-mekanisme/{$rekap->id}/ajukan")->assertSessionHasNoErrors();
        $this->assertSame('menunggu_persetujuan', $rekap->fresh()->status);
        Notification::assertSentTo($this->korwilcam, StatusRekapBerubah::class);

        $this->generate()->assertSessionHasErrors('status');
        $this->actingAs($this->korwil)->post("/korwil/rekap-mekanisme/{$rekap->id}/ajukan")->assertSessionHasErrors('status');

        $this->actingAs($this->korwilcam)->post("/korwilcam/rekap-mekanisme/{$rekap->id}/kembalikan", ['catatan' => ''])->assertSessionHasErrors('status');
        $this->actingAs($this->korwilcam)->post("/korwilcam/rekap-mekanisme/{$rekap->id}/kembalikan", ['catatan' => 'Apel belum diisi.'])->assertSessionHasNoErrors();
        $this->assertSame('draft', $rekap->fresh()->status);
        $this->assertSame('Apel belum diisi.', $rekap->fresh()->catatan);
        Notification::assertSentTo($this->korwil, StatusRekapBerubah::class);

        $this->actingAs($this->korwilcam)->post("/korwilcam/rekap-mekanisme/{$rekap->id}/setujui")->assertSessionHasErrors('status');

        $this->actingAs($this->korwil)->post("/korwil/rekap-mekanisme/{$rekap->id}/ajukan");
        $this->actingAs($this->korwilcam)->post("/korwilcam/rekap-mekanisme/{$rekap->id}/setujui")->assertSessionHasNoErrors();
        $rekap = $rekap->fresh();
        $this->assertSame('disetujui', $rekap->status);
        $this->assertSame($this->korwilcam->id, $rekap->disetujui_oleh);

        foreach ([$this->korwil, $this->korwilcam] as $user) {
            $this->actingAs($user)->get("/rekap-mekanisme/{$rekap->id}/ekspor")
                ->assertOk()
                ->assertDownload('MEKANISME_JULI_2026_GUNUNGWUNGKAL.xlsx');
        }
    }

    public function test_hak_akses_per_peran(): void
    {
        $this->laporanB->update(['status' => 'divalidasi']);
        $this->generate();
        $rekap = $this->rekap();

        $this->actingAs($this->korwilcam)->post("/korwil/rekap-mekanisme/periode/{$rekap->periode_id}/generate")->assertForbidden();
        $this->actingAs($this->korwil)->post("/korwilcam/rekap-mekanisme/{$rekap->id}/setujui")->assertForbidden();

        $operator = User::factory()->create(['sekolah_id' => $this->laporanA->sekolah_id]);
        $operator->assignRole('operator_sekolah');
        $this->actingAs($operator)->get('/korwil/rekap-mekanisme')->assertForbidden();
        $this->actingAs($operator)->get("/rekap-mekanisme/{$rekap->id}/ekspor")->assertForbidden();

        $this->actingAs($this->korwilcam)->get('/korwilcam/rekap-mekanisme')->assertOk()->assertDontSee('Generate Ulang');
    }

    public function test_apel_hanya_untuk_pegawai_kantor_dan_terkunci_setelah_diajukan(): void
    {
        $periodeId = $this->laporanA->periode_id;
        $guru = $this->pegawaiBerstatus('pns');
        $this->penempatan($guru, $this->laporanA->sekolah);

        $this->actingAs($this->korwil)->get('/korwil/apel')->assertOk()->assertSee($this->kantor->pegawai->nama)->assertDontSee($guru->nama);

        $this->actingAs($this->korwil)->put('/korwil/apel', ['periode_id' => $periodeId, 'nilai' => [
            $this->kantor->pegawai_id => ['apel_pagi' => 2, 'apel_S' => 2, 'kerja_jumlah' => 1, 'kerja_TB' => 1, 'bukan_kolom' => 5],
            $guru->id => ['apel_pagi' => 3],
        ]])->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(
            ['apel_pagi' => 2, 'apel_S' => 2, 'kerja_jumlah' => 1, 'kerja_TB' => 1],
            ApelKorwil::where('periode_id', $periodeId)->where('pegawai_id', $this->kantor->pegawai_id)->pluck('jumlah', 'kolom')->all()
        );
        $this->assertFalse(ApelKorwil::where('pegawai_id', $guru->id)->exists());

        $this->laporanB->update(['status' => 'divalidasi']);
        $this->generate();
        $this->actingAs($this->korwil)->post("/korwil/rekap-mekanisme/{$this->rekap()->id}/ajukan");

        $this->actingAs($this->korwil)->put('/korwil/apel', ['periode_id' => $periodeId, 'nilai' => [
            $this->kantor->pegawai_id => ['apel_pagi' => 9],
        ]])->assertSessionHasErrors('nilai');
        $this->assertSame(2, ApelKorwil::where('pegawai_id', $this->kantor->pegawai_id)->where('kolom', 'apel_pagi')->value('jumlah'));
    }
}
