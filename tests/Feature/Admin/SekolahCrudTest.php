<?php

namespace Tests\Feature\Admin;

use App\Models\Sekolah;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SekolahCrudTest extends TestCase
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

    public function test_admin_bisa_menambah_sekolah(): void
    {
        $response = $this->actingAs($this->admin())->post('/sekolah', [
            'npsn' => '99999999',
            'nama' => 'SD Negeri Contoh 01',
            'dabin' => 'Dabin I',
            'alamat' => 'Jalan Contoh',
        ]);

        $sekolah = Sekolah::where('npsn', '99999999')->firstOrFail();
        $response->assertRedirect(route('sekolah.show', $sekolah->id));
        $this->assertDatabaseHas('sekolah', ['npsn' => '99999999', 'nama' => 'SD Negeri Contoh 01']);
    }

    public function test_npsn_wajib_unik(): void
    {
        $sekolah = Sekolah::factory()->create(['npsn' => '11112222']);

        $response = $this->actingAs($this->admin())->post('/sekolah', [
            'npsn' => '11112222',
            'nama' => 'SD Negeri Lain',
        ]);

        $response->assertSessionHasErrors('npsn');
    }

    public function test_admin_bisa_mengubah_dan_menghapus_sekolah(): void
    {
        $sekolah = Sekolah::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->put("/sekolah/{$sekolah->id}", [
            'npsn' => $sekolah->npsn,
            'nama' => 'Nama Baru',
        ])->assertRedirect(route('sekolah.show', $sekolah->id));

        $this->assertSame('Nama Baru', $sekolah->fresh()->nama);

        $this->actingAs($admin)->delete("/sekolah/{$sekolah->id}")
            ->assertRedirect(route('sekolah.index'));

        $this->assertDatabaseMissing('sekolah', ['id' => $sekolah->id]);
    }

    public function test_peran_lain_tidak_bisa_tambah_ubah_hapus_sekolah(): void
    {
        $sekolah = Sekolah::factory()->create();
        $operatorKorwil = User::factory()->create();
        $operatorKorwil->assignRole('operator_korwil');

        $this->actingAs($operatorKorwil)->get('/sekolah/baru')->assertForbidden();
        $this->actingAs($operatorKorwil)->post('/sekolah', ['npsn' => '1', 'nama' => 'x'])->assertForbidden();
        $this->actingAs($operatorKorwil)->get("/sekolah/{$sekolah->id}/ubah")->assertForbidden();
        $this->actingAs($operatorKorwil)->delete("/sekolah/{$sekolah->id}")->assertForbidden();
    }
}
