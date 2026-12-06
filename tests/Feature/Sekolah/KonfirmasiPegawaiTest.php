<?php

namespace Tests\Feature\Sekolah;

use App\Models\LaporanBulanan;
use App\Models\LaporanPegawai;
use App\Models\Pegawai;
use App\Models\PerubahanPegawai;
use App\Models\RefJabatan;
use App\Models\RefMapel;
use App\Models\RiwayatJabatan;
use App\Models\Sekolah;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataLaporanPegawai;
use Tests\TestCase;

class KonfirmasiPegawaiTest extends TestCase
{
    use BuatDataLaporanPegawai, RefreshDatabase;

    private Sekolah $sekolah;

    private User $operator;

    private Pegawai $pegawai;

    private RiwayatJabatan $riwayat;

    private LaporanBulanan $laporanJuni;

    private LaporanBulanan $laporan;

    private LaporanPegawai $baris;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->siapkanReferensi();

        $this->sekolah = Sekolah::factory()->create();
        $this->operator = User::factory()->create(['sekolah_id' => $this->sekolah->id]);
        $this->operator->assignRole('operator_sekolah');

        $this->pegawai = $this->pegawaiBerstatus('pns');
        $this->riwayat = $this->penempatan($this->pegawai, $this->sekolah);
        $this->laporanJuni = $this->laporan($this->sekolah, 6);
        $this->laporanJuni->update(['status' => 'divalidasi']);
        $this->baris($this->laporanJuni, $this->pegawai, $this->riwayat);
        $this->laporan = $this->laporan($this->sekolah, 7);
        $this->baris = $this->baris($this->laporan, $this->pegawai, $this->riwayat, [
            'status_konfirmasi' => null,
            'is_dikonfirmasi' => false,
        ]);
    }

    private function simpanPegawai(array $data): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->operator)->put("/sekolah-saya/laporan/{$this->laporan->id}/pegawai", [
            'pegawai' => [$this->baris->id => array_merge([
                'status_konfirmasi' => 'tetap',
                'status_kepegawaian_id' => $this->pegawai->status_kepegawaian_id,
                'absen_s' => 0,
                'absen_i' => 0,
                'absen_a' => 0,
            ], $data)],
        ]);
    }

    public function test_konfirmasi_tetap_dan_data_mengajar_tersimpan(): void
    {
        $mapel = RefMapel::create(['nama' => 'Matematika']);

        $this->simpanPegawai(['kelas_diajar' => '1', 'mapel_id' => $mapel->id, 'jam_mengajar' => 24, 'absen_s' => 1])
            ->assertSessionHasNoErrors();

        $this->baris->refresh();
        $this->assertSame('tetap', $this->baris->status_konfirmasi);
        $this->assertTrue($this->baris->is_dikonfirmasi);
        $this->assertSame(24, $this->baris->jam_mengajar);
        $this->assertSame($mapel->id, $this->baris->mapel_id);
        $this->assertSame(1, $this->baris->absen_s);
    }

    public function test_status_konfirmasi_wajib_dipilih(): void
    {
        $this->simpanPegawai(['status_konfirmasi' => null])
            ->assertSessionHasErrors("pegawai.{$this->baris->id}.status_konfirmasi");

        $this->assertFalse($this->baris->fresh()->is_dikonfirmasi);
    }

    public function test_konfirmasi_keluar_wajib_alasan(): void
    {
        $this->simpanPegawai(['status_konfirmasi' => 'pensiun'])
            ->assertSessionHasErrors("pegawai.{$this->baris->id}.alasan");

        $this->simpanPegawai(['status_konfirmasi' => 'pensiun', 'alasan' => 'Batas usia pensiun'])
            ->assertSessionHasNoErrors();

        $this->assertSame('pensiun', $this->baris->fresh()->status_konfirmasi);
        $this->assertTrue($this->riwayat->fresh()->is_aktif, 'Data induk baru diubah saat validasi Korwil.');
    }

    public function test_perubahan_golongan_wajib_nomor_dan_tanggal_sk(): void
    {
        $this->simpanPegawai(['golongan_baru_id' => $this->golonganId('III/b')])
            ->assertSessionHasErrors("pegawai.{$this->baris->id}.nomor_sk");

        $this->simpanPegawai([
            'golongan_baru_id' => $this->golonganId('III/b'),
            'nomor_sk' => '800/123',
            'tanggal_sk' => '2026-07-01',
        ])->assertSessionHasNoErrors();

        $this->assertSame($this->golonganId('III/b'), $this->baris->fresh()->golongan_baru_id);
        $this->assertSame($this->golonganId('III/a'), $this->riwayat->fresh()->golongan_id, 'Data induk baru diubah saat validasi Korwil.');
    }

    public function test_pilihan_golongan_sama_dengan_saat_ini_dianggap_tidak_berubah(): void
    {
        $this->simpanPegawai(['golongan_baru_id' => $this->golonganId('III/a')])
            ->assertSessionHasNoErrors();

        $this->assertNull($this->baris->fresh()->golongan_baru_id);
    }

    public function test_tambah_pegawai_baru_dengan_biodata_baru(): void
    {
        $jabatan = RefJabatan::factory()->create();

        $this->actingAs($this->operator)->post("/sekolah-saya/laporan/{$this->laporan->id}/pegawai", [
            'alasan' => 'cpns_pppk_baru',
            'nama' => 'Guru Baru',
            'l_p' => 'P',
            'jabatan_id' => $jabatan->id,
            'golongan_id' => $this->golonganId('IX'),
            'status_kepegawaian_id' => $this->statusId('pppk'),
        ])->assertSessionHasNoErrors();

        $pegawaiBaru = Pegawai::where('nama', 'Guru Baru')->firstOrFail();
        $this->assertFalse($pegawaiBaru->is_aktif);
        $this->assertFalse($pegawaiBaru->riwayatJabatan()->exists());

        $barisBaru = $this->laporan->pegawai()->where('pegawai_id', $pegawaiBaru->id)->firstOrFail();
        $this->assertSame('baru', $barisBaru->status_konfirmasi);
        $this->assertSame('cpns_pppk_baru', $barisBaru->alasan);
        $this->assertSame($jabatan->id, $barisBaru->jabatan_baru_id);
        $this->assertTrue($barisBaru->is_dikonfirmasi);
    }

    public function test_tambah_pegawai_pindahan_memakai_data_pegawai_yang_sudah_terdaftar(): void
    {
        $sekolahAsal = Sekolah::factory()->create();
        $pindahan = $this->pegawaiBerstatus('pns', ['nip' => '198001012005011001']);
        $riwayatAsal = $this->penempatan($pindahan, $sekolahAsal);
        $this->baris($this->laporan($sekolahAsal, 7), $pindahan, $riwayatAsal, ['status_konfirmasi' => 'mutasi_keluar', 'alasan' => 'pindah']);

        $this->actingAs($this->operator)->post("/sekolah-saya/laporan/{$this->laporan->id}/pegawai", [
            'alasan' => 'pindahan_masuk',
            'nip' => '198001012005011001',
            'jabatan_id' => $riwayatAsal->jabatan_id,
            'status_kepegawaian_id' => $pindahan->status_kepegawaian_id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Pegawai::where('nip', '198001012005011001')->count());
        $this->assertTrue($this->laporan->pegawai()->where('pegawai_id', $pindahan->id)->exists());
    }

    public function test_tambah_pegawai_ditolak_kalau_masih_aktif_di_sekolah_lain(): void
    {
        $sekolahLain = Sekolah::factory()->create();
        $pegawaiLain = $this->pegawaiBerstatus('pns', ['nip' => '198001012005011002']);
        $riwayatLain = $this->penempatan($pegawaiLain, $sekolahLain);
        $this->baris($this->laporan($sekolahLain, 7), $pegawaiLain, $riwayatLain);

        $this->actingAs($this->operator)->post("/sekolah-saya/laporan/{$this->laporan->id}/pegawai", [
            'alasan' => 'pindahan_masuk',
            'nip' => '198001012005011002',
            'jabatan_id' => $riwayatLain->jabatan_id,
            'status_kepegawaian_id' => $pegawaiLain->status_kepegawaian_id,
        ])->assertSessionHasErrors('nip');

        $this->assertFalse($this->laporan->pegawai()->where('pegawai_id', $pegawaiLain->id)->exists());
    }

    public function test_pegawai_baru_yang_salah_ditambahkan_bisa_dihapus(): void
    {
        $this->actingAs($this->operator)->post("/sekolah-saya/laporan/{$this->laporan->id}/pegawai", [
            'alasan' => 'lainnya',
            'nama' => 'Salah Input',
            'l_p' => 'L',
            'jabatan_id' => RefJabatan::factory()->create()->id,
            'status_kepegawaian_id' => $this->statusId('non_asn'),
        ]);
        $barisBaru = $this->laporan->pegawai()->where('status_konfirmasi', 'baru')->firstOrFail();
        $pegawaiNonaktif = $barisBaru->pegawai;
        $this->assertFalse($pegawaiNonaktif->is_aktif);

        $this->actingAs($this->operator)->delete("/sekolah-saya/laporan/{$this->laporan->id}/pegawai/{$barisBaru->id}")
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($barisBaru);
        $this->assertModelMissing($pegawaiNonaktif);
    }

    public function test_menghapus_pegawai_pindahan_dari_laporan_tidak_menghapus_data_induknya(): void
    {
        $sekolahAsal = Sekolah::factory()->create();
        $pindahan = $this->pegawaiBerstatus('pns', ['nip' => '198001012005011003']);
        $riwayatAsal = $this->penempatan($pindahan, $sekolahAsal);
        $this->baris($this->laporan($sekolahAsal, 7), $pindahan, $riwayatAsal, ['status_konfirmasi' => 'mutasi_keluar', 'alasan' => 'pindah']);

        $this->actingAs($this->operator)->post("/sekolah-saya/laporan/{$this->laporan->id}/pegawai", [
            'alasan' => 'pindahan_masuk',
            'nip' => '198001012005011003',
            'jabatan_id' => $riwayatAsal->jabatan_id,
            'status_kepegawaian_id' => $pindahan->status_kepegawaian_id,
        ]);
        $barisBaru = $this->laporan->pegawai()->where('pegawai_id', $pindahan->id)->firstOrFail();

        $this->actingAs($this->operator)->delete("/sekolah-saya/laporan/{$this->laporan->id}/pegawai/{$barisBaru->id}")
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($barisBaru);
        $this->assertModelExists($pindahan);
    }

    public function test_laporan_tidak_bisa_diajukan_kalau_laporan_periode_lalu_masih_draft(): void
    {
        $this->laporanJuni->update(['status' => 'draft']);
        $this->simpanPegawai([]);

        $this->actingAs($this->operator)->post("/sekolah-saya/laporan/{$this->laporan->id}/ajukan")
            ->assertSessionHasErrors(['ajukan' => 'Laporan belum bisa diajukan: laporan periode Juni 2026 masih draft. Selesaikan dan ajukan laporan bulan itu terlebih dahulu.']);

        $this->assertSame('draft', $this->laporan->fresh()->status);
        $this->assertSame(0, PerubahanPegawai::count());

        $this->actingAs($this->operator)->get("/sekolah-saya/laporan/{$this->laporan->id}")
            ->assertSee('laporan periode Juni 2026 masih draft');
    }

    public function test_laporan_tidak_bisa_diajukan_sebelum_semua_pegawai_dikonfirmasi(): void
    {
        $this->actingAs($this->operator)->post("/sekolah-saya/laporan/{$this->laporan->id}/ajukan")
            ->assertSessionHasErrors('ajukan');

        $this->assertSame('draft', $this->laporan->fresh()->status);
        $this->assertSame(0, PerubahanPegawai::count());
    }

    public function test_ajukan_mengubah_status_dan_mencatat_perubahan_resmi(): void
    {
        $this->simpanPegawai([
            'golongan_baru_id' => $this->golonganId('III/b'),
            'nomor_sk' => '800/123',
            'tanggal_sk' => '2026-07-01',
        ]);

        $this->actingAs($this->operator)->post("/sekolah-saya/laporan/{$this->laporan->id}/ajukan")
            ->assertSessionHasNoErrors();

        $laporan = $this->laporan->fresh();
        $this->assertSame('diajukan_ke_ks', $laporan->status);
        $this->assertNotNull($laporan->diajukan_pada);
        $this->assertSame('naik_pangkat', PerubahanPegawai::where('pegawai_id', $this->pegawai->id)->value('jenis_perubahan'));

        $this->simpanPegawai([])->assertForbidden();
    }

    public function test_halaman_laporan_menampilkan_ringkasan_pratinjau(): void
    {
        $this->simpanPegawai(['status_konfirmasi' => 'pensiun', 'alasan' => 'Batas usia pensiun']);

        $this->actingAs($this->operator)->get("/sekolah-saya/laporan/{$this->laporan->id}?tab=pegawai")
            ->assertOk()
            ->assertSee('Ringkasan Perubahan Pegawai')
            ->assertSee('Keluar dari '.$this->sekolah->nama);

        $this->assertSame(0, PerubahanPegawai::count(), 'Pratinjau tidak boleh menulis ke database.');
    }
}
