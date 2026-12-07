<?php

namespace Tests\Feature\Mekanisme;

use App\Models\RealisasiMutasiManual;
use App\Models\RefJenisMutasi;
use App\Models\RekapMekanisme;
use App\Models\Sekolah;
use App\Models\User;
use App\Services\Mekanisme\GenerateRekapService;
use App\Services\Mekanisme\PenyajiMekanisme;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataLaporanPegawai;
use Tests\TestCase;

class InputManualRealisasiTest extends TestCase
{
    use BuatDataLaporanPegawai, RefreshDatabase;

    private User $korwil;

    private int $periodeId;

    private int $kgb;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->siapkanReferensi();

        $this->korwil = User::factory()->create();
        $this->korwil->assignRole('operator_korwil');

        $laporan = $this->laporan(Sekolah::factory()->create(), 7);
        $laporan->update(['status' => 'divalidasi']);
        $this->periodeId = $laporan->periode_id;
        $this->kgb = RefJenisMutasi::cari('Surat Keputusan Kenaikan Gaji Berkala');
    }

    private function simpan(array $data, ?User $user = null): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($user ?? $this->korwil)->post("/korwil/rekap-mekanisme/periode/{$this->periodeId}/manual", $data);
    }

    private function generate(): RekapMekanisme
    {
        $this->actingAs($this->korwil)->post("/korwil/rekap-mekanisme/periode/{$this->periodeId}/generate")->assertSessionHasNoErrors();

        return RekapMekanisme::where('periode_id', $this->periodeId)->with(['realisasiMutasi', 'asn', 'perkembangan'])->firstOrFail();
    }

    public function test_input_manual_tersimpan_terpisah_ikut_dijumlah_dan_bertahan_saat_generate_ulang(): void
    {
        $this->simpan(['jenis_mutasi_id' => $this->kgb, 'golongan_id' => $this->golonganId('III/a'), 'jumlah' => 2, 'keterangan' => 'KGB kantor'])
            ->assertSessionHasNoErrors();

        $rekap = $this->generate();
        $this->assertSame(0, $rekap->realisasiMutasi()->count(), 'Hasil otomatis tidak mencampur input manual.');

        $kgb = collect(app(PenyajiMekanisme::class)->realisasiMutasi($rekap, false)['baris'])->firstWhere('nama', 'Surat Keputusan Kenaikan Gaji Berkala');
        $this->assertSame(2, $kgb['jumlah']);
        $this->assertSame(2, $kgb['jumlah_manual']);
        $this->assertSame(2, $kgb['manual']['III/a']);

        $this->actingAs($this->korwil)->get("/korwil/rekap-mekanisme?periode_id={$this->periodeId}")->assertSee('input manual: 2');

        $rekap = $this->generate();
        $this->assertSame(1, RealisasiMutasiManual::count());

        // Disimpan lagi untuk jenis & golongan yang sama → mengganti, bukan menambah baris.
        $this->simpan(['jenis_mutasi_id' => $this->kgb, 'golongan_id' => $this->golonganId('III/a'), 'jumlah' => 3]);
        $this->assertSame([3], RealisasiMutasiManual::pluck('jumlah')->all());
    }

    public function test_input_manual_pppk_v_digabung_ke_ix_saat_ekspor_dengan_peringatan(): void
    {
        $this->simpan(['jenis_mutasi_id' => $this->kgb, 'golongan_id' => $this->golonganId('V'), 'jumlah' => 2]);
        $rekap = $this->generate();
        $penyaji = app(PenyajiMekanisme::class);

        $sistem = collect($penyaji->realisasiMutasi($rekap, false)['baris'])->firstWhere('nama', 'Surat Keputusan Kenaikan Gaji Berkala');
        $ekspor = collect($penyaji->realisasiMutasi($rekap, true)['baris'])->firstWhere('nama', 'Surat Keputusan Kenaikan Gaji Berkala');
        $this->assertSame(2, $sistem['sel']['V']);
        $this->assertArrayNotHasKey('V', $ekspor['sel']);
        $this->assertSame(2, $ekspor['sel']['IX']);

        $this->assertContains('Realisasi Mutasi: 2 SK PPPK golongan V digabung ke kolom IX.', app(GenerateRekapService::class)->peringatanPenggabungan($rekap));
    }

    public function test_input_manual_terkunci_setelah_diajukan_dan_hanya_untuk_operator_korwil(): void
    {
        $this->simpan(['jenis_mutasi_id' => $this->kgb, 'jumlah' => 1]);
        $manual = RealisasiMutasiManual::firstOrFail();

        $korwilcam = User::factory()->create();
        $korwilcam->assignRole('korwilcam');
        $this->simpan(['jenis_mutasi_id' => $this->kgb, 'jumlah' => 5], $korwilcam)->assertForbidden();

        $rekap = $this->generate();
        $this->actingAs($this->korwil)->post("/korwil/rekap-mekanisme/{$rekap->id}/ajukan")->assertSessionHasNoErrors();

        $this->simpan(['jenis_mutasi_id' => $this->kgb, 'jumlah' => 4])->assertSessionHasErrors('status');
        $this->actingAs($this->korwil)->delete("/korwil/rekap-mekanisme/manual/{$manual->id}")->assertSessionHasErrors('status');
        $this->assertSame([1], RealisasiMutasiManual::pluck('jumlah')->all());
    }
}
