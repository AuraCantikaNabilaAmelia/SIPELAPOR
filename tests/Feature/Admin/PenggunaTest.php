<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\PastikanAkunAktif;
use App\Models\Periode;
use App\Models\Sekolah;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenggunaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->admin = $this->buat('admin');
    }

    private function buat(string $peran, array $atribut = []): User
    {
        $user = User::factory()->create($atribut);
        $user->assignRole($peran);

        return $user;
    }

    private function data(array $ubah = []): array
    {
        return array_merge([
            'name' => 'Pengguna Contoh', 'email' => 'contoh@sipelapor.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'peran' => 'operator_korwil',
        ], $ubah);
    }

    public function test_tambah_operator_sekolah_wajib_memilih_sekolah(): void
    {
        $sekolah = Sekolah::factory()->create();

        $this->actingAs($this->admin)->post('/admin/pengguna', $this->data(['peran' => 'operator_sekolah']))
            ->assertSessionHasErrors(['sekolah_id' => 'Sekolah wajib dipilih untuk operator sekolah dan kepala sekolah.']);

        $this->actingAs($this->admin)->post('/admin/pengguna', $this->data(['peran' => 'operator_sekolah', 'sekolah_id' => $sekolah->id]))
            ->assertRedirect('/admin/pengguna')->assertSessionHasNoErrors();

        $user = User::where('email', 'contoh@sipelapor.test')->firstOrFail();
        $this->assertTrue($user->hasRole('operator_sekolah'));
        $this->assertSame($sekolah->id, $user->sekolah_id);
        $this->assertTrue($user->is_aktif);
        $this->assertSame(0, $user->sekolahTerkait()->count());
    }

    public function test_kepala_sekolah_plt_di_dua_sekolah_bisa_memilih_sekolah_aktif(): void
    {
        [$a, $b] = Sekolah::factory()->count(2)->create();

        $this->actingAs($this->admin)->post('/admin/pengguna', $this->data([
            'peran' => 'kepala_sekolah', 'sekolah_id' => $a->id, 'sekolah_plt' => [$b->id], 'plt_utama' => 1,
        ]))->assertSessionHasNoErrors();

        $ks = User::where('email', 'contoh@sipelapor.test')->firstOrFail();
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $ks->sekolahList()->pluck('id')->all());
        $this->assertTrue($ks->isPltKepalaSekolah());

        $this->actingAs($ks)->get('/dashboard')->assertOk()->assertSee($b->nama);
    }

    public function test_ganti_peran_membersihkan_sekolah_yang_tidak_relevan(): void
    {
        [$a, $b] = Sekolah::factory()->count(2)->create();
        $ks = $this->buat('kepala_sekolah', ['sekolah_id' => $a->id]);
        $ks->aturSekolah('kepala_sekolah', $a->id, [$b->id], true);
        $this->assertSame(2, $ks->sekolahTerkait()->count());

        // KS → operator sekolah: hanya sekolah_id yang tersisa.
        $this->actingAs($this->admin)->put("/admin/pengguna/{$ks->id}", $this->data([
            'email' => $ks->email, 'password' => '', 'password_confirmation' => '', 'peran' => 'operator_sekolah', 'sekolah_id' => $a->id,
        ]))->assertSessionHasNoErrors();
        $ks->refresh();
        $this->assertSame([$a->id, 0], [$ks->sekolah_id, $ks->sekolahTerkait()->count()]);
        $this->assertSame(['operator_sekolah'], $ks->getRoleNames()->all());

        // → operator Korwil: tidak terhubung ke sekolah mana pun, walau form masih mengirim sekolah.
        $ks->aturSekolah('kepala_sekolah', $a->id, [$b->id]);
        $this->actingAs($this->admin)->put("/admin/pengguna/{$ks->id}", $this->data([
            'email' => $ks->email, 'password' => '', 'password_confirmation' => '', 'peran' => 'operator_korwil', 'sekolah_id' => $a->id, 'sekolah_plt' => [$b->id],
        ]))->assertSessionHasNoErrors();
        $ks->refresh();
        $this->assertNull($ks->sekolah_id);
        $this->assertSame(0, $ks->sekolahTerkait()->count());
        $this->assertTrue($ks->sekolahList()->isEmpty());
    }

    public function test_kata_sandi_opsional_saat_ubah(): void
    {
        $user = $this->buat('korwilcam');
        $hashLama = $user->password;

        $this->actingAs($this->admin)->put("/admin/pengguna/{$user->id}", $this->data([
            'email' => $user->email, 'password' => '', 'password_confirmation' => '', 'peran' => 'korwilcam',
        ]))->assertSessionHasNoErrors();

        $this->assertSame($hashLama, $user->fresh()->password);
        $this->assertSame('Pengguna Contoh', $user->fresh()->name);
    }

    public function test_pengguna_berriwayat_tidak_bisa_dihapus_dan_hanya_bisa_dinonaktifkan(): void
    {
        $korwil = $this->buat('operator_korwil');
        Periode::create(['bulan' => 7, 'tahun' => 2026, 'tenggat_setor' => '2026-08-10', 'dibuka_oleh' => $korwil->id]);

        $this->actingAs($this->admin)->delete("/admin/pengguna/{$korwil->id}")->assertSessionHasErrors('status');
        $this->assertModelExists($korwil);
        $this->actingAs($this->admin)->get('/admin/pengguna')->assertSee('Nonaktifkan');

        $this->actingAs($this->admin)->patch("/admin/pengguna/{$korwil->id}/status", ['is_aktif' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($korwil->fresh()->is_aktif);

        // Tidak bisa login...
        auth()->logout();
        $this->post('/login', ['email' => $korwil->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => PastikanAkunAktif::PESAN]);
        $this->assertGuest();

        // ...dan sesi yang masih berjalan diputus.
        $this->actingAs($korwil->fresh())->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();

        $this->actingAs($this->admin)->patch("/admin/pengguna/{$korwil->id}/status", ['is_aktif' => 1]);
        $this->assertTrue($korwil->fresh()->is_aktif);
    }

    public function test_pengguna_tanpa_riwayat_bisa_dihapus(): void
    {
        $user = $this->buat('operator_korwil');

        $this->actingAs($this->admin)->delete("/admin/pengguna/{$user->id}")->assertRedirect('/admin/pengguna');
        $this->assertModelMissing($user);
    }

    public function test_admin_tidak_bisa_menghapus_menonaktifkan_atau_menurunkan_dirinya_sendiri(): void
    {
        $this->actingAs($this->admin)->delete("/admin/pengguna/{$this->admin->id}")
            ->assertSessionHasErrors(['status' => 'Anda tidak bisa menghapus akun Anda sendiri.']);
        $this->actingAs($this->admin)->patch("/admin/pengguna/{$this->admin->id}/status", ['is_aktif' => 0])
            ->assertSessionHasErrors('status');
        $this->actingAs($this->admin)->put("/admin/pengguna/{$this->admin->id}", $this->data([
            'email' => $this->admin->email, 'password' => '', 'password_confirmation' => '', 'peran' => 'korwilcam',
        ]))->assertSessionHasErrors('peran');

        $this->assertTrue($this->admin->fresh()->hasRole('admin'));
        $this->assertTrue($this->admin->fresh()->is_aktif);
    }

    public function test_admin_aktif_terakhir_tidak_bisa_dihilangkan(): void
    {
        $adminLain = $this->buat('admin');
        $this->admin->update(['is_aktif' => false]);

        // $adminLain satu-satunya admin aktif; dikelola oleh admin kedua yang baru dibuat.
        $pengelola = $this->buat('admin');
        $this->actingAs($pengelola)->patch("/admin/pengguna/{$adminLain->id}/status", ['is_aktif' => 0])->assertSessionHasNoErrors();
        $this->actingAs($pengelola)->get('/dashboard')->assertOk();

        $this->actingAs($pengelola)->patch("/admin/pengguna/{$pengelola->id}/status", ['is_aktif' => 0])->assertSessionHasErrors('status');

        // Bila pengelola satu-satunya admin aktif, admin lain pun tidak bisa menurunkan perannya.
        $adminLain->update(['is_aktif' => true]);
        $pengelola->update(['is_aktif' => false]);
        $this->actingAs($adminLain)->put("/admin/pengguna/{$adminLain->id}", $this->data([
            'email' => $adminLain->email, 'password' => '', 'password_confirmation' => '', 'peran' => 'korwilcam',
        ]))->assertSessionHasErrors('peran');
    }

    public function test_email_unik_dan_hanya_admin_yang_boleh_mengelola(): void
    {
        $lain = $this->buat('korwilcam', ['email' => 'dipakai@sipelapor.test']);

        $this->actingAs($this->admin)->post('/admin/pengguna', $this->data(['email' => 'dipakai@sipelapor.test']))
            ->assertSessionHasErrors(['email' => 'Email ini sudah dipakai pengguna lain.']);

        $this->actingAs($lain)->get('/admin/pengguna')->assertForbidden();
        $this->actingAs($lain)->post('/admin/pengguna', $this->data())->assertForbidden();
        $this->actingAs($lain)->delete("/admin/pengguna/{$this->admin->id}")->assertForbidden();
    }
}
