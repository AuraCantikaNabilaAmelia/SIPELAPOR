<?php

namespace Tests\Feature\Korwil;

use App\Models\PerubahanPegawai;
use App\Models\RefJenisMutasi;
use App\Models\Sekolah;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataLaporanPegawai;
use Tests\TestCase;

class RingkasanPerubahanTest extends TestCase
{
    use BuatDataLaporanPegawai, RefreshDatabase;

    private User $korwil;

    private Sekolah $a;

    private Sekolah $b;

    private int $juli;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->siapkanReferensi();

        $this->korwil = User::factory()->create();
        $this->korwil->assignRole('operator_korwil');

        $this->a = Sekolah::factory()->create(['nama' => 'SD Negeri Contoh A']);
        $this->b = Sekolah::factory()->create(['nama' => 'SD Negeri Contoh B']);

        $laporanA = $this->laporan($this->a, 7);
        $laporanA->update(['status' => 'divalidasi']);
        $this->laporan($this->b, 7)->update(['status' => 'dikirim']);
        $this->juli = $laporanA->periode_id;

        $this->perubahan('Naik Satu', 'naik_pangkat', $this->a, $this->a, [
            'golongan_lama_id' => $this->golonganId('III/a'), 'golongan_baru_id' => $this->golonganId('III/b'),
            'jenis_mutasi_id' => $this->jenisMutasiId(RefJenisMutasi::KENAIKAN_PANGKAT), 'nomor_sk' => '800/12',
        ]);
        $this->perubahan('Keluar Satu', 'keluar', $this->a, null, ['alasan' => 'Pensiun']);
        $this->perubahan('Tetap Satu', 'tetap', $this->a, $this->a);
        // Laporan B belum divalidasi: tidak boleh ikut.
        $this->perubahan('Belum Valid', 'masuk', null, $this->b);
    }

    private function perubahan(string $nama, string $jenis, ?Sekolah $asal, ?Sekolah $tujuan, array $atribut = []): void
    {
        PerubahanPegawai::create([
            'pegawai_id' => $this->pegawaiBerstatus('pns', ['nama' => $nama])->id,
            'periode_id' => $this->juli,
            'jenis_perubahan' => $jenis,
            'sekolah_asal_id' => $asal?->id,
            'sekolah_tujuan_id' => $tujuan?->id,
        ] + $atribut);
    }

    public function test_hanya_menampilkan_perubahan_dari_laporan_divalidasi_tanpa_tetap(): void
    {
        $this->actingAs($this->korwil)->get('/korwil/perubahan-pegawai')
            ->assertOk()
            ->assertSee('Naik Satu')
            ->assertSee('Golongan III/a → III/b')
            ->assertSee('Surat Keputusan Kenaikan Pangkat')
            ->assertSee('Keluar Satu')
            ->assertDontSee('Tetap Satu')
            ->assertDontSee('Belum Valid')
            ->assertSee('Berdasarkan 1 dari 2 laporan Juli 2026 yang sudah divalidasi')
            ->assertViewHas('jumlahPerJenis', fn ($j) => $j['naik_pangkat'] === 1 && $j['keluar'] === 1 && $j['masuk'] === 0);
    }

    public function test_filter_jenis_dan_sekolah(): void
    {
        $this->actingAs($this->korwil)->get("/korwil/perubahan-pegawai?periode_id={$this->juli}&jenis=keluar")
            ->assertSee('Keluar Satu')
            ->assertDontSee('Naik Satu')
            // Angka per jenis tetap utuh meski tabel difilter per jenis.
            ->assertViewHas('jumlahPerJenis', fn ($j) => $j['naik_pangkat'] === 1);

        $this->actingAs($this->korwil)->get("/korwil/perubahan-pegawai?periode_id={$this->juli}&sekolah_id={$this->b->id}")
            ->assertDontSee('Naik Satu')
            ->assertDontSee('Belum Valid')
            ->assertSee('Tidak ada perubahan pegawai');
    }

    public function test_hanya_untuk_operator_korwil(): void
    {
        foreach (['korwilcam', 'admin', 'operator_sekolah', 'kepala_sekolah'] as $peran) {
            $user = User::factory()->create(['sekolah_id' => $this->a->id]);
            $user->assignRole($peran);
            $this->actingAs($user)->get('/korwil/perubahan-pegawai')->assertForbidden();
        }
    }
}
