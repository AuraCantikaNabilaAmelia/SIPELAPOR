<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BahasaIndonesiaTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(string $peran): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->assignRole($peran);

        return $user;
    }

    public function test_login_gagal_berbahasa_indonesia(): void
    {
        $this->post('/login', ['email' => 'tidak.ada@sipelapor.test', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->post('/login', [])->assertSessionHasErrors(['email' => 'Email wajib diisi.', 'password' => 'Kata sandi wajib diisi.']);
    }

    public function test_pesan_validasi_bawaan_memakai_nama_atribut_indonesia(): void
    {
        $admin = $this->pengguna('admin');

        $this->actingAs($admin)->post('/sekolah', ['npsn' => '', 'nama' => str_repeat('a', 151)])
            ->assertSessionHasErrors([
                'npsn' => 'NPSN wajib diisi.',
                'nama' => 'Nama tidak boleh lebih dari 150 karakter.',
            ]);
    }

    public function test_halaman_error_berbahasa_indonesia(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('Halaman yang Anda cari tidak ada');

        $operator = $this->pengguna('operator_korwil');
        $this->actingAs($operator)->get('/admin/pengguna')->assertForbidden()->assertSee('Anda tidak punya akses ke halaman ini');
    }
}
