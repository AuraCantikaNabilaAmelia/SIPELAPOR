<?php

namespace Tests\Feature\Admin;

use App\Models\RefGolongan;
use App\Models\RefJenisMutasi;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferensiCrudTest extends TestCase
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

    public function test_admin_bisa_tambah_ubah_hapus_golongan(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/referensi/golongan', [
            'kode' => 'III/c',
            'jenis' => 'pns',
            'urutan' => 11,
        ])->assertRedirect(route('admin.referensi.index', 'golongan'));

        $golongan = RefGolongan::where('kode', 'III/c')->firstOrFail();

        $this->actingAs($admin)->put("/admin/referensi/golongan/{$golongan->id}", [
            'kode' => 'III/c',
            'jenis' => 'pns',
            'urutan' => 12,
        ])->assertRedirect(route('admin.referensi.index', 'golongan'));

        $this->assertSame(12, $golongan->fresh()->urutan);

        $this->actingAs($admin)->delete("/admin/referensi/golongan/{$golongan->id}")
            ->assertRedirect(route('admin.referensi.index', 'golongan'));

        $this->assertDatabaseMissing('ref_golongan', ['id' => $golongan->id]);
    }

    public function test_kode_golongan_wajib_unik(): void
    {
        RefGolongan::factory()->create(['kode' => 'IV/a']);

        $this->actingAs($this->admin())->post('/admin/referensi/golongan', [
            'kode' => 'IV/a',
            'jenis' => 'pns',
            'urutan' => 1,
        ])->assertSessionHasErrors('kode');
    }

    public function test_admin_bisa_kelola_jenis_mutasi(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/referensi/jenis-mutasi', [
            'nomor_urut' => 40,
            'nama' => 'Jenis mutasi tambahan',
        ])->assertRedirect(route('admin.referensi.index', 'jenis-mutasi'));

        $this->assertDatabaseHas('ref_jenis_mutasi', ['nomor_urut' => 40, 'nama' => 'Jenis mutasi tambahan']);
    }

    public function test_jenis_tidak_dikenal_ditolak(): void
    {
        $this->actingAs($this->admin())->get('/admin/referensi/tidak-ada')->assertNotFound();
    }

    public function test_peran_lain_tidak_bisa_akses_referensi(): void
    {
        $operatorKorwil = User::factory()->create();
        $operatorKorwil->assignRole('operator_korwil');

        $this->actingAs($operatorKorwil)->get('/admin/referensi/golongan')->assertForbidden();
    }
}
