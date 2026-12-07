<?php

namespace Tests\Feature\Laporan;

use App\Models\LaporanBulanan;
use App\Models\LaporanStatusLog;
use App\Models\Sekolah;
use App\Models\User;
use App\Notifications\StatusLaporanBerubah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuatDataLaporanPegawai;
use Tests\TestCase;

class AlurPersetujuanTest extends TestCase
{
    use BuatDataLaporanPegawai, RefreshDatabase;

    private Sekolah $sekolah;

    private Sekolah $sekolahLain;

    private LaporanBulanan $laporanJuni;

    private LaporanBulanan $laporan;

    /** @var array<string, User> */
    private array $pengguna;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->siapkanReferensi();

        $this->sekolah = Sekolah::factory()->create();
        $this->sekolahLain = Sekolah::factory()->create();

        $this->pengguna = [
            'operator_sekolah' => $this->buatPengguna('operator_sekolah', $this->sekolah),
            'kepala_sekolah' => $this->buatPengguna('kepala_sekolah', $this->sekolah),
            'kepala_sekolah_lain' => $this->buatPengguna('kepala_sekolah', $this->sekolahLain),
            'operator_korwil' => $this->buatPengguna('operator_korwil'),
        ];

        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayat = $this->penempatan($pegawai, $this->sekolah);
        $this->laporanJuni = $this->laporan($this->sekolah, 6);
        $this->laporanJuni->update(['status' => 'divalidasi']);
        $this->baris($this->laporanJuni, $pegawai, $riwayat);
        $this->laporan = $this->laporan($this->sekolah, 7);
        $this->baris($this->laporan, $pegawai, $riwayat);
    }

    private function buatPengguna(string $peran, ?Sekolah $sekolah = null): User
    {
        $user = User::factory()->create(['sekolah_id' => $sekolah?->id]);
        $user->assignRole($peran);

        return $user;
    }

    private function aksi(string $peran, string $aksi, array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->pengguna[$peran])->post("/laporan/{$this->laporan->id}/{$aksi}", $data);
    }

    public function test_alur_lengkap_ajukan_setujui_validasi_tercatat_di_riwayat(): void
    {
        $this->aksi('operator_sekolah', 'ajukan')->assertSessionHasNoErrors();
        $this->aksi('kepala_sekolah', 'setujui')->assertSessionHasNoErrors();
        $this->aksi('operator_korwil', 'validasi')->assertSessionHasNoErrors();

        $laporan = $this->laporan->fresh();
        $this->assertSame('divalidasi', $laporan->status);
        $this->assertNotNull($laporan->diajukan_pada);
        $this->assertNotNull($laporan->dikirim_pada);
        $this->assertNotNull($laporan->divalidasi_pada);

        $log = $laporan->statusLog;
        $this->assertSame([['draft', 'diajukan_ke_ks'], ['diajukan_ke_ks', 'dikirim'], ['dikirim', 'divalidasi']],
            $log->map(fn ($l) => [$l->status_dari, $l->status_ke])->all());
        $this->assertSame(
            [$this->pengguna['operator_sekolah']->id, $this->pengguna['kepala_sekolah']->id, $this->pengguna['operator_korwil']->id],
            $log->pluck('oleh')->all()
        );

        $this->actingAs($this->pengguna['operator_sekolah'])->get("/laporan/{$this->laporan->id}")
            ->assertOk()
            ->assertSee('Disetujui Kepala Sekolah, dikirim ke Korwil')
            ->assertSee('Divalidasi Korwil');
    }

    public function test_dikembalikan_kepala_sekolah_kembali_draft_bisa_diedit_dan_diajukan_ulang(): void
    {
        $this->aksi('operator_sekolah', 'ajukan');

        $this->aksi('kepala_sekolah', 'kembalikan', ['catatan' => 'Jam mengajar belum diisi.'])->assertSessionHasNoErrors();

        $laporan = $this->laporan->fresh();
        $this->assertSame('draft', $laporan->status);
        $this->assertSame('Jam mengajar belum diisi.', $laporan->catatan_pengembalian);
        $this->assertTrue($laporan->statusLog->last()->isPengembalian());

        $baris = $laporan->pegawai()->first();
        $this->actingAs($this->pengguna['operator_sekolah'])->put("/sekolah-saya/laporan/{$laporan->id}/pegawai", [
            'pegawai' => [$baris->id => [
                'status_konfirmasi' => 'tetap',
                'status_kepegawaian_id' => $baris->status_kepegawaian_id,
                'jam_mengajar' => 24,
                'absen_s' => 0, 'absen_i' => 0, 'absen_a' => 0,
            ]],
        ])->assertSessionHasNoErrors();
        $this->assertSame(24, $baris->fresh()->jam_mengajar);

        $this->actingAs($this->pengguna['operator_sekolah'])->get("/laporan/{$laporan->id}")
            ->assertSee('Jam mengajar belum diisi.');

        $this->aksi('operator_sekolah', 'ajukan')->assertSessionHasNoErrors();
        $this->assertSame('diajukan_ke_ks', $this->laporan->fresh()->status);
        $this->assertNull($this->laporan->fresh()->catatan_pengembalian);
    }

    public function test_dikembalikan_korwil_kembali_draft(): void
    {
        $this->laporan->update(['status' => 'dikirim']);

        $this->aksi('operator_korwil', 'kembalikan', ['catatan' => 'Data siswa tidak cocok.'])->assertSessionHasNoErrors();

        $this->assertSame('draft', $this->laporan->fresh()->status);
        $this->assertSame('Dikembalikan oleh Korwil', $this->laporan->statusLog()->first()->labelAksi());
    }

    public function test_catatan_pengembalian_wajib_diisi(): void
    {
        $this->laporan->update(['status' => 'diajukan_ke_ks']);

        $this->aksi('kepala_sekolah', 'kembalikan', ['catatan' => '  '])->assertSessionHasErrors('status');

        $this->assertSame('diajukan_ke_ks', $this->laporan->fresh()->status);
        $this->assertSame(0, LaporanStatusLog::count());
    }

    #[DataProvider('transisiTerlarang')]
    public function test_transisi_yang_tidak_boleh_terjadi_ditolak(string $statusAwal, string $peran, string $aksi, string $hasil): void
    {
        $this->laporan->update(['status' => $statusAwal]);

        $respons = $this->aksi($peran, $aksi, ['catatan' => 'catatan']);

        $hasil === 'terlarang' ? $respons->assertForbidden() : $respons->assertSessionHasErrors('status');
        $this->assertSame($statusAwal, $this->laporan->fresh()->status);
        $this->assertSame(0, LaporanStatusLog::count());
    }

    public static function transisiTerlarang(): array
    {
        return [
            'KS menyetujui laporan draft' => ['draft', 'kepala_sekolah', 'setujui', 'gagal'],
            'KS menyetujui laporan yang sudah dikirim' => ['dikirim', 'kepala_sekolah', 'setujui', 'gagal'],
            'KS mengembalikan laporan yang sudah dikirim' => ['dikirim', 'kepala_sekolah', 'kembalikan', 'gagal'],
            'Korwil memvalidasi laporan yang belum disetujui KS' => ['diajukan_ke_ks', 'operator_korwil', 'validasi', 'gagal'],
            'Korwil mengembalikan laporan yang belum disetujui KS' => ['diajukan_ke_ks', 'operator_korwil', 'kembalikan', 'gagal'],
            'Korwil memvalidasi dua kali' => ['divalidasi', 'operator_korwil', 'validasi', 'gagal'],
            'Korwil mengembalikan laporan yang sudah divalidasi' => ['divalidasi', 'operator_korwil', 'kembalikan', 'gagal'],
            'operator mengajukan ulang laporan yang sudah diajukan' => ['diajukan_ke_ks', 'operator_sekolah', 'ajukan', 'gagal'],
            'operator menyetujui laporannya sendiri' => ['diajukan_ke_ks', 'operator_sekolah', 'setujui', 'terlarang'],
            'operator memvalidasi' => ['dikirim', 'operator_sekolah', 'validasi', 'terlarang'],
            'operator mengembalikan' => ['diajukan_ke_ks', 'operator_sekolah', 'kembalikan', 'terlarang'],
            'KS sekolah lain menyetujui' => ['diajukan_ke_ks', 'kepala_sekolah_lain', 'setujui', 'terlarang'],
            'KS memvalidasi' => ['dikirim', 'kepala_sekolah', 'validasi', 'terlarang'],
            'Korwil mengajukan' => ['draft', 'operator_korwil', 'ajukan', 'terlarang'],
        ];
    }

    public function test_validasi_ditolak_bila_laporan_bulan_lalu_belum_divalidasi(): void
    {
        $this->laporanJuni->update(['status' => 'dikirim']);
        $this->laporan->update(['status' => 'dikirim']);

        $this->aksi('operator_korwil', 'validasi')
            ->assertSessionHasErrors(['status' => 'Laporan belum bisa divalidasi: laporan periode Juni 2026 di sekolah ini belum divalidasi. Validasi sesuai urutan bulan.']);
        $this->assertSame('dikirim', $this->laporan->fresh()->status);

        $this->actingAs($this->pengguna['operator_korwil'])->post("/laporan/{$this->laporanJuni->id}/validasi")->assertSessionHasNoErrors();
        $this->aksi('operator_korwil', 'validasi')->assertSessionHasNoErrors();
        $this->assertSame('divalidasi', $this->laporan->fresh()->status);
    }

    public function test_plt_kepala_sekolah_memproses_laporan_kedua_sekolahnya_lewat_sekolah_aktif(): void
    {
        $plt = $this->buatPengguna('kepala_sekolah');
        $plt->sekolahTerkait()->attach([
            $this->sekolah->id => ['is_plt' => true],
            $this->sekolahLain->id => ['is_plt' => true],
        ]);
        $this->laporan->update(['status' => 'diajukan_ke_ks']);
        $laporanLain = $this->laporan($this->sekolahLain, 7);
        $laporanLain->update(['status' => 'diajukan_ke_ks']);

        $this->actingAs($plt)->get('/sekolah-saya/laporan-masuk')
            ->assertViewHas('laporan', fn ($daftar) => $daftar->pluck('id')->all() === [$this->laporan->id]);

        $this->actingAs($plt)->put('/sekolah-aktif', ['sekolah_id' => $this->sekolahLain->id]);
        $this->actingAs($plt)->get('/sekolah-saya/laporan-masuk')
            ->assertViewHas('laporan', fn ($daftar) => $daftar->pluck('id')->all() === [$laporanLain->id]);

        $this->actingAs($plt)->post("/laporan/{$laporanLain->id}/setujui")->assertSessionHasNoErrors();
        $this->actingAs($plt)->post("/laporan/{$this->laporan->id}/setujui")->assertSessionHasNoErrors();

        $this->assertSame('dikirim', $laporanLain->fresh()->status);
        $this->assertSame('dikirim', $this->laporan->fresh()->status);
    }

    public function test_notifikasi_dikirim_ke_penerima_yang_tepat(): void
    {
        Notification::fake();
        [$operator, $ks, $ksLain, $korwil] = array_values($this->pengguna);

        $this->aksi('operator_sekolah', 'ajukan');
        Notification::assertSentTo($ks, StatusLaporanBerubah::class);
        Notification::assertNotSentTo([$operator, $ksLain, $korwil], StatusLaporanBerubah::class);

        $this->aksi('kepala_sekolah', 'setujui');
        Notification::assertSentTo([$korwil, $operator], StatusLaporanBerubah::class);

        $this->aksi('operator_korwil', 'kembalikan', ['catatan' => 'Perbaiki absen.']);
        Notification::assertSentToTimes($operator, StatusLaporanBerubah::class, 2);
        Notification::assertSentToTimes($ks, StatusLaporanBerubah::class, 2);

        Notification::assertSentTo($operator, StatusLaporanBerubah::class,
            fn (StatusLaporanBerubah $n) => str_contains($n->toArray($operator)['pesan'], 'dikembalikan oleh Korwil: Perbaiki absen.'));
        Notification::assertNotSentTo($ksLain, StatusLaporanBerubah::class);
    }

    public function test_notifikasi_dibuka_menandai_dibaca_dan_menuju_laporan(): void
    {
        $this->aksi('operator_sekolah', 'ajukan');
        $ks = $this->pengguna['kepala_sekolah'];
        $notifikasi = $ks->unreadNotifications()->firstOrFail();

        $this->actingAs($ks)->get('/dashboard')->assertSee('menunggu persetujuan Anda');

        $this->actingAs($ks)->get("/notifikasi/{$notifikasi->id}")
            ->assertRedirect(route('laporan.show', $this->laporan->id));
        $this->assertNotNull($notifikasi->fresh()->read_at);
    }

    public function test_halaman_validasi_korwil_menampilkan_laporan_dikirim(): void
    {
        $this->laporan->update(['status' => 'dikirim', 'dikirim_pada' => now()]);
        $laporanLain = $this->laporan($this->sekolahLain, 7);

        $this->actingAs($this->pengguna['operator_korwil'])->get('/korwil/validasi?periode_id='.$this->laporan->periode_id)
            ->assertOk()
            ->assertSee($this->sekolah->nama)
            ->assertViewHas('laporan', fn ($daftar) => $daftar->pluck('id')->all() === [$this->laporan->id]);

        $this->actingAs($this->pengguna['operator_korwil'])->get('/korwil/validasi?status=semua&periode_id='.$laporanLain->periode_id)
            ->assertSee($this->sekolahLain->nama);
    }
}
