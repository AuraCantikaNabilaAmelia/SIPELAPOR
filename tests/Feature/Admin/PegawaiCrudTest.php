<?php

namespace Tests\Feature\Admin;

use App\Models\Pegawai;
use App\Models\RefJabatan;
use App\Models\RefStatusKepegawaian;
use App\Models\RiwayatJabatan;
use App\Models\Sekolah;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PegawaiCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    private function operatorKorwil(): User
    {
        $user = User::factory()->create();
        $user->assignRole('operator_korwil');

        return $user;
    }

    private function dataDasarPegawai(array $override = []): array
    {
        $status = RefStatusKepegawaian::factory()->create();

        return array_merge([
            'nama' => 'Pegawai Uji Coba',
            'l_p' => 'L',
            'status_kepegawaian_id' => $status->id,
        ], $override);
    }

    public function test_admin_bisa_menambah_pegawai_unit_sekolah(): void
    {
        $sekolah = Sekolah::factory()->create();
        $jabatan = RefJabatan::factory()->create(['kategori' => 'sekolah']);

        $response = $this->actingAs($this->admin())->post('/admin/pegawai', $this->dataDasarPegawai([
            'nip' => '123456789012345678',
            'unit' => 'sekolah',
            'sekolah_id' => $sekolah->id,
            'jabatan_id' => $jabatan->id,
        ]));

        $pegawai = Pegawai::where('nip', '123456789012345678')->firstOrFail();
        $response->assertRedirect(route('admin.pegawai.show', $pegawai->id));

        $this->assertDatabaseHas('riwayat_jabatan', [
            'pegawai_id' => $pegawai->id,
            'unit' => 'sekolah',
            'sekolah_id' => $sekolah->id,
            'jabatan_id' => $jabatan->id,
        ]);
    }

    public function test_nip_harus_18_digit(): void
    {
        $jabatan = RefJabatan::factory()->create(['kategori' => 'korwil']);

        $this->actingAs($this->admin())->post('/admin/pegawai', $this->dataDasarPegawai([
            'nip' => '12345',
            'unit' => 'korwil',
            'jabatan_id' => $jabatan->id,
        ]))->assertSessionHasErrors('nip');
    }

    public function test_nip_opsional_tapi_unik(): void
    {
        Pegawai::factory()->create(['nip' => '111111111111111111']);
        $jabatan = RefJabatan::factory()->create(['kategori' => 'korwil']);

        $this->actingAs($this->admin())->post('/admin/pegawai', $this->dataDasarPegawai([
            'nip' => '111111111111111111',
            'unit' => 'korwil',
            'jabatan_id' => $jabatan->id,
        ]))->assertSessionHasErrors('nip');

        // Tanpa NIP (non-ASN) tetap boleh disimpan.
        $this->actingAs($this->admin())->post('/admin/pegawai', $this->dataDasarPegawai([
            'unit' => 'korwil',
            'jabatan_id' => $jabatan->id,
        ]))->assertSessionHasNoErrors();
    }

    public function test_nuptk_opsional_tapi_harus_16_digit_jika_diisi(): void
    {
        $jabatan = RefJabatan::factory()->create(['kategori' => 'korwil']);

        $this->actingAs($this->admin())->post('/admin/pegawai', $this->dataDasarPegawai([
            'nuptk' => '12345',
            'unit' => 'korwil',
            'jabatan_id' => $jabatan->id,
        ]))->assertSessionHasErrors('nuptk');

        $this->actingAs($this->admin())->post('/admin/pegawai', $this->dataDasarPegawai([
            'nuptk' => '1234567890123456',
            'unit' => 'korwil',
            'jabatan_id' => $jabatan->id,
        ]))->assertSessionHasNoErrors();
    }

    public function test_pegawai_biasa_tidak_boleh_aktif_di_dua_sekolah(): void
    {
        $sekolahA = Sekolah::factory()->create();
        $sekolahB = Sekolah::factory()->create();
        $jabatanGuru = RefJabatan::factory()->create(['kategori' => 'sekolah', 'kode' => 'GK']);
        $status = RefStatusKepegawaian::factory()->create();

        $pegawai = Pegawai::factory()->create(['status_kepegawaian_id' => $status->id]);
        RiwayatJabatan::factory()->create([
            'pegawai_id' => $pegawai->id,
            'unit' => 'sekolah',
            'sekolah_id' => $sekolahA->id,
            'jabatan_id' => $jabatanGuru->id,
            'is_plt' => false,
            'is_aktif' => true,
        ]);

        $response = $this->actingAs($this->admin())->post("/admin/pegawai/{$pegawai->id}/riwayat-jabatan", [
            'unit' => 'sekolah',
            'sekolah_id' => $sekolahB->id,
            'jabatan_id' => $jabatanGuru->id,
            'is_plt' => false,
        ]);

        $response->assertSessionHasErrors('sekolah_id');
        $this->assertSame(1, $pegawai->riwayatJabatan()->count());
    }

    public function test_plt_kepala_sekolah_boleh_aktif_di_dua_sekolah(): void
    {
        $sekolahA = Sekolah::factory()->create();
        $sekolahB = Sekolah::factory()->create();
        $jabatanKs = RefJabatan::factory()->kepalaSekolah()->create();
        $status = RefStatusKepegawaian::factory()->create();

        $pegawai = Pegawai::factory()->create(['status_kepegawaian_id' => $status->id]);
        RiwayatJabatan::factory()->create([
            'pegawai_id' => $pegawai->id,
            'unit' => 'sekolah',
            'sekolah_id' => $sekolahA->id,
            'jabatan_id' => $jabatanKs->id,
            'is_plt' => true,
            'is_aktif' => true,
        ]);

        $response = $this->actingAs($this->admin())->post("/admin/pegawai/{$pegawai->id}/riwayat-jabatan", [
            'unit' => 'sekolah',
            'sekolah_id' => $sekolahB->id,
            'jabatan_id' => $jabatanKs->id,
            'is_plt' => true,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertSame(2, $pegawai->riwayatJabatan()->count());
    }

    public function test_operator_korwil_hanya_bisa_kelola_pegawai_unit_korwil(): void
    {
        $operatorKorwil = $this->operatorKorwil();
        $sekolah = Sekolah::factory()->create();
        $jabatanSekolah = RefJabatan::factory()->create(['kategori' => 'sekolah']);
        $jabatanKorwil = RefJabatan::factory()->create(['kategori' => 'korwil']);
        $status = RefStatusKepegawaian::factory()->create();

        $pegawaiSekolah = Pegawai::factory()->create(['status_kepegawaian_id' => $status->id]);
        RiwayatJabatan::factory()->create([
            'pegawai_id' => $pegawaiSekolah->id,
            'unit' => 'sekolah',
            'sekolah_id' => $sekolah->id,
            'jabatan_id' => $jabatanSekolah->id,
        ]);

        $pegawaiKorwil = Pegawai::factory()->create(['status_kepegawaian_id' => $status->id]);
        RiwayatJabatan::factory()->create([
            'pegawai_id' => $pegawaiKorwil->id,
            'unit' => 'korwil',
            'sekolah_id' => null,
            'jabatan_id' => $jabatanKorwil->id,
        ]);

        // Tidak boleh lihat/ubah pegawai unit sekolah.
        $this->actingAs($operatorKorwil)->get("/admin/pegawai/{$pegawaiSekolah->id}")->assertForbidden();
        $this->actingAs($operatorKorwil)->get("/admin/pegawai/{$pegawaiSekolah->id}/edit")->assertForbidden();

        // Boleh lihat/ubah pegawai unit korwil.
        $this->actingAs($operatorKorwil)->get("/admin/pegawai/{$pegawaiKorwil->id}")->assertOk();

        // Tidak boleh membuat pegawai baru di unit sekolah.
        $this->actingAs($operatorKorwil)->post('/admin/pegawai', $this->dataDasarPegawai([
            'unit' => 'sekolah',
            'sekolah_id' => $sekolah->id,
            'jabatan_id' => $jabatanSekolah->id,
        ]))->assertSessionHasErrors('unit');

        // Boleh membuat pegawai baru di unit korwil.
        $this->actingAs($operatorKorwil)->post('/admin/pegawai', $this->dataDasarPegawai([
            'unit' => 'korwil',
            'jabatan_id' => $jabatanKorwil->id,
        ]))->assertSessionHasNoErrors();
    }

    public function test_peran_selain_admin_dan_operator_korwil_tidak_bisa_akses_pegawai(): void
    {
        $kepalaSekolah = User::factory()->create();
        $kepalaSekolah->assignRole('kepala_sekolah');

        $this->actingAs($kepalaSekolah)->get('/admin/pegawai')->assertForbidden();
    }
}
