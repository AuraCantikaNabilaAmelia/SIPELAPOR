<?php

namespace Tests\Feature\Mekanisme;

use App\Models\Pegawai;
use App\Models\PerubahanPegawai;
use App\Services\Mekanisme\AlurRekapService;
use App\Services\Mekanisme\GenerateRekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SkenarioMekanisme;
use Tests\TestCase;

class KeseimbanganRekapTest extends TestCase
{
    use RefreshDatabase, SkenarioMekanisme;

    public function test_data_seeder_normal_seimbang_dan_bisa_langsung_diajukan(): void
    {
        $this->siapkanSeeder();
        $this->bukaDanValidasi(6);
        $juli = $this->bukaDanValidasi(7, fn ($p) => $this->perubahanJuli($p));
        $rekap = $this->generate($juli);

        $this->assertSame([], app(GenerateRekapService::class)->cekKeseimbangan($rekap));
        $this->assertNull(app(AlurRekapService::class)->hambatanAjukan($rekap));

        $this->actingAs($this->korwil)->get('/korwil/rekap-mekanisme?periode_id='.$juli->id)
            ->assertOk()
            ->assertDontSee('tidak seimbang');
    }

    public function test_pengurangan_yang_hilang_memunculkan_peringatan_dan_ajukan_harus_dikonfirmasi(): void
    {
        $this->siapkanSeeder();
        $this->bukaDanValidasi(6);
        $juli = $this->bukaDanValidasi(7, fn ($p) => $this->perubahanJuli($p));

        // Manipulasi: catatan pensiun Dewi (III/a) dihapus, padahal ia sudah keluar dari data akhir.
        $dewi = Pegawai::where('nama', 'Dewi Lestari, S.Pd')->firstOrFail();
        PerubahanPegawai::where('periode_id', $juli->id)->where('pegawai_id', $dewi->id)->delete();

        $rekap = $this->generate($juli);
        $alur = app(AlurRekapService::class);

        $this->assertSame(
            [['kolom' => 'III/a', 'label' => 'III/a', 'harapan' => $rekap->fresh()->perkembangan->where('kolom', 'III/a')->sum('jumlah'), 'akhir' => app(GenerateRekapService::class)->akhirPerKolom($rekap)['III/a'], 'selisih' => -1]],
            app(GenerateRekapService::class)->cekKeseimbangan($rekap)
        );
        $this->assertStringContainsString('tidak seimbang', $alur->hambatanAjukan($rekap));

        $this->actingAs($this->korwil)->get('/korwil/rekap-mekanisme?periode_id='.$juli->id)
            ->assertSee('Perkembangan tidak seimbang dengan Rekap ASN')
            ->assertSee('III/a')
            ->assertSee('Saya sudah memeriksa ketidakseimbangan ini');

        $this->actingAs($this->korwil)->post("/korwil/rekap-mekanisme/{$rekap->id}/ajukan")->assertSessionHasErrors('status');
        $this->assertSame('draft', $rekap->fresh()->status);

        $this->actingAs($this->korwil)->post("/korwil/rekap-mekanisme/{$rekap->id}/konfirmasi-keseimbangan")->assertSessionHasNoErrors();
        $this->assertNull($alur->hambatanAjukan($rekap->fresh()));

        // Generate ulang mereset konfirmasi.
        $rekap = $this->generate($juli);
        $this->assertNull($rekap->ketidakseimbangan_dikonfirmasi_pada);
        $this->assertNotNull($alur->hambatanAjukan($rekap));

        $this->actingAs($this->korwil)->post("/korwil/rekap-mekanisme/{$rekap->id}/konfirmasi-keseimbangan");
        $this->actingAs($this->korwil)->post("/korwil/rekap-mekanisme/{$rekap->id}/ajukan")->assertSessionHasNoErrors();
        $this->assertSame('menunggu_persetujuan', $rekap->fresh()->status);
    }
}
