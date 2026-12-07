<?php

namespace Tests\Feature;

use App\Models\LaporanBulanan;
use App\Models\LaporanStatusLog;
use App\Models\Periode;
use App\Models\PerubahanPegawai;
use App\Models\Sekolah;
use App\Models\User;
use App\Services\Laporan\MonitoringPeriodeService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataLaporanPegawai;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use BuatDataLaporanPegawai, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->siapkanReferensi();
    }

    private function pengguna(string $peran, ?Sekolah $sekolah = null): User
    {
        $user = User::factory()->create(['sekolah_id' => $sekolah?->id]);
        $user->assignRole($peran);

        return $user;
    }

    /**
     * Enam sekolah, masing-masing satu status monitoring berbeda; laporan
     * divalidasi punya 1 pegawai PNS + 1 non-ASN, siswa 10 L / 12 P, dan 1 naik pangkat.
     *
     * @return array{0: Periode, 1: array<string, LaporanBulanan>}
     */
    private function siapkanPeriode(): array
    {
        $daftar = [];

        foreach (['belum_mulai', 'draft', 'dikembalikan', 'diajukan_ke_ks', 'dikirim', 'divalidasi'] as $status) {
            $laporan = $this->laporan(Sekolah::factory()->create(), 7);
            $laporan->update(match ($status) {
                'belum_mulai' => [],
                'draft' => ['mulai_diisi_pada' => now()],
                'dikembalikan' => ['mulai_diisi_pada' => now(), 'catatan_pengembalian' => 'Perbaiki data siswa'],
                default => ['status' => $status, 'mulai_diisi_pada' => now()],
            });
            $daftar[$status] = $laporan;
        }

        $divalidasi = $daftar['divalidasi'];
        $divalidasi->siswa()->create(['kelas' => 1, 'akhir_ini_l' => 10, 'akhir_ini_p' => 12]);

        $pns = $this->pegawaiBerstatus('pns');
        $this->baris($divalidasi, $pns, $this->penempatan($pns, $divalidasi->sekolah));
        $honorer = $this->pegawaiBerstatus('non_asn');
        $this->baris($divalidasi, $honorer, $this->penempatan($honorer, $divalidasi->sekolah));

        PerubahanPegawai::create([
            'pegawai_id' => $pns->id, 'periode_id' => $divalidasi->periode_id, 'jenis_perubahan' => 'naik_pangkat',
            'sekolah_asal_id' => $divalidasi->sekolah_id, 'sekolah_tujuan_id' => $divalidasi->sekolah_id,
        ]);
        // Perubahan dari laporan yang belum divalidasi tidak boleh ikut dihitung.
        PerubahanPegawai::create([
            'pegawai_id' => $pns->id, 'periode_id' => $divalidasi->periode_id, 'jenis_perubahan' => 'keluar',
            'sekolah_asal_id' => $daftar['dikirim']->sekolah_id,
        ]);

        return [$divalidasi->periode, $daftar];
    }

    public function test_ringkasan_periode_menghitung_status_dan_angka_dari_laporan_divalidasi(): void
    {
        [$periode] = $this->siapkanPeriode();
        Sekolah::factory()->create(); // sekolah tanpa laporan sama sekali → belum mulai

        $ringkasan = app(MonitoringPeriodeService::class)->ringkasan($periode);

        $this->assertSame(7, $ringkasan['baris']->count());
        $this->assertSame([
            'belum_mulai' => 2, 'draft' => 1, 'dikembalikan' => 1, 'diajukan_ke_ks' => 1, 'dikirim' => 1, 'divalidasi' => 1,
        ], $ringkasan['jumlahPerStatus']->all());
        $this->assertSame(1, $ringkasan['perubahanPerJenis']['naik_pangkat']);
        $this->assertSame(0, $ringkasan['perubahanPerJenis']['keluar']);
        $this->assertSame(['l' => 10, 'p' => 12, 'total' => 22], $ringkasan['siswa']);
        $this->assertSame(1, $ringkasan['asn']['total']);
        $this->assertSame(['PNS' => 1], $ringkasan['asn']['perStatus']);
    }

    public function test_plt_kepala_sekolah_dihitung_sekali_di_total_asn(): void
    {
        $sekolahA = Sekolah::factory()->create();
        $sekolahB = Sekolah::factory()->create();
        $pegawai = $this->pegawaiBerstatus('pns');

        foreach ([$sekolahA, $sekolahB] as $sekolah) {
            $laporan = $this->laporan($sekolah, 7);
            $laporan->update(['status' => 'divalidasi']);
            $this->baris($laporan, $pegawai, $this->pltKepalaSekolah($pegawai, $sekolah));
        }

        $ringkasan = app(MonitoringPeriodeService::class)->ringkasan(Periode::first());

        $this->assertSame(1, $ringkasan['asn']['total']);
    }

    public function test_menyimpan_tab_pertama_kali_mengubah_belum_mulai_menjadi_draft(): void
    {
        $sekolah = Sekolah::factory()->create();
        $laporan = $this->laporan($sekolah, 7);
        $siswa = $laporan->siswa()->create(['kelas' => 1]);
        $this->assertSame('belum_mulai', $laporan->statusMonitoring());

        $this->actingAs($this->pengguna('operator_sekolah', $sekolah))
            ->put("/sekolah-saya/laporan/{$laporan->id}/siswa", ['siswa' => [$siswa->id => [
                'masuk_l' => 0, 'masuk_p' => 0, 'keluar_l' => 0, 'keluar_p' => 0, 'absen_s' => 0, 'absen_i' => 0, 'absen_a' => 0,
            ]]])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($laporan->fresh()->mulai_diisi_pada);
        $this->assertSame('draft', $laporan->fresh()->statusMonitoring());
    }

    public function test_dasbor_dan_monitoring_korwil_menampilkan_status_setor(): void
    {
        [$periode, $daftar] = $this->siapkanPeriode();
        $korwil = $this->pengguna('operator_korwil');

        foreach (['/dashboard', '/korwil/monitoring'] as $url) {
            $this->actingAs($korwil)->get($url.'?periode_id='.$periode->id)
                ->assertOk()
                ->assertSee($daftar['dikirim']->sekolah->nama)
                ->assertSee('Belum Mulai: 1')
                ->assertSee('Divalidasi: 1')
                ->assertSee('Perbaiki data siswa');
        }
    }

    public function test_halaman_laporan_korwilcam_bisa_dibuka_dan_ditolak_untuk_peran_lain(): void
    {
        [$periode, $daftar] = $this->siapkanPeriode();
        $korwilcam = $this->pengguna('korwilcam');

        $this->actingAs($korwilcam)->get('/korwilcam/laporan')->assertOk()->assertSee('Belum Mulai')->assertSee($daftar['divalidasi']->sekolah->nama);
        $this->actingAs($korwilcam)->get("/laporan/{$daftar['divalidasi']->id}")->assertOk();
        $this->actingAs($korwilcam)->get('/dashboard')->assertOk()->assertSee('Total ASN');

        $this->actingAs($this->pengguna('operator_sekolah', $daftar['draft']->sekolah))->get('/korwil/monitoring')->assertForbidden();
        $this->actingAs($this->pengguna('kepala_sekolah', $daftar['draft']->sekolah))->get('/korwilcam/laporan')->assertForbidden();
    }

    public function test_dasbor_operator_sekolah_menampilkan_status_tenggat_dan_catatan_pengembalian(): void
    {
        $sekolah = Sekolah::factory()->create();
        $laporan = $this->laporan($sekolah, 7);
        $laporan->periode->update(['tenggat_setor' => now()->addDays(3)]);
        $laporan->update(['mulai_diisi_pada' => now(), 'catatan_pengembalian' => 'Absen siswa kelas II belum diisi']);
        $ks = $this->pengguna('kepala_sekolah', $sekolah);
        LaporanStatusLog::create([
            'laporan_bulanan_id' => $laporan->id, 'status_dari' => 'diajukan_ke_ks', 'status_ke' => 'draft',
            'catatan' => 'Absen siswa kelas II belum diisi', 'oleh' => $ks->id,
        ]);

        $this->actingAs($this->pengguna('operator_sekolah', $sekolah))->get('/dashboard')
            ->assertOk()
            ->assertSee('Dikembalikan')
            ->assertSee(now()->addDays(3)->format('d-m-Y'))
            ->assertSee('3 hari lagi')
            ->assertSee('Absen siswa kelas II belum diisi')
            ->assertSee('Dikembalikan oleh Kepala Sekolah');
    }

    public function test_dasbor_plt_kepala_sekolah_menampilkan_laporan_menunggu_di_kedua_sekolah(): void
    {
        $sekolahA = Sekolah::factory()->create(['nama' => 'SD Negeri Contoh A']);
        $sekolahB = Sekolah::factory()->create(['nama' => 'SD Negeri Contoh B']);
        $plt = $this->pengguna('kepala_sekolah');
        $plt->sekolahTerkait()->attach([$sekolahA->id => ['is_plt' => true], $sekolahB->id => ['is_plt' => true]]);

        $this->laporan($sekolahA, 7)->update(['status' => 'diajukan_ke_ks', 'diajukan_pada' => now()]);
        $laporanB = $this->laporan($sekolahB, 7);
        $laporanB->update(['status' => 'diajukan_ke_ks', 'diajukan_pada' => now()]);

        $this->actingAs($plt)->get('/dashboard')
            ->assertOk()
            ->assertSee('SD Negeri Contoh A')
            ->assertSee('SD Negeri Contoh B')
            ->assertSee('Plt Kepala Sekolah di 2 sekolah')
            ->assertSee(route('laporan.show', $laporanB->id))
            ->assertViewHas('sekolahKepala', fn ($data) => $data->pluck('menunggu')->map->count()->all() === [1, 1]);
    }

    public function test_dasbor_admin_menampilkan_ringkasan_master_data(): void
    {
        Sekolah::factory()->count(2)->create();
        $this->pegawaiBerstatus('pns');

        $this->actingAs($this->pengguna('admin'))->get('/dashboard')
            ->assertOk()
            ->assertSee('2 SD')
            ->assertSee('Pegawai aktif')
            ->assertSee('Data referensi')
            ->assertSee('belum ada periode yang dibuka');
    }
}
