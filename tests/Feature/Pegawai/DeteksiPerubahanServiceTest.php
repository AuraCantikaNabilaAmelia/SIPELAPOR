<?php

namespace Tests\Feature\Pegawai;

use App\Models\PerubahanPegawai;
use App\Models\RefJabatan;
use App\Models\RefJenisMutasi;
use App\Models\Sekolah;
use App\Services\Pegawai\DeteksiPerubahanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuatDataLaporanPegawai;
use Tests\TestCase;

class DeteksiPerubahanServiceTest extends TestCase
{
    use BuatDataLaporanPegawai, RefreshDatabase;

    private DeteksiPerubahanService $deteksi;

    private Sekolah $sekolahA;

    private Sekolah $sekolahB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanReferensi();
        $this->deteksi = app(DeteksiPerubahanService::class);
        $this->sekolahA = Sekolah::factory()->create();
        $this->sekolahB = Sekolah::factory()->create();
    }

    public function test_pegawai_tanpa_perubahan_tercatat_tetap(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayat = $this->penempatan($pegawai, $this->sekolahA);
        $this->baris($this->laporan($this->sekolahA, 6), $pegawai, $riwayat);
        $laporanJuli = $this->laporan($this->sekolahA, 7);
        $this->baris($laporanJuli, $pegawai, $riwayat);

        $hasil = $this->deteksi->pratinjauUntukSekolah($laporanJuli);

        $this->assertCount(1, $hasil);
        $this->assertSame('tetap', $hasil[0]->jenis_perubahan);
        $this->assertSame($this->sekolahA->id, $hasil[0]->sekolah_asal_id);
        $this->assertSame($this->sekolahA->id, $hasil[0]->sekolah_tujuan_id);
    }

    public function test_golongan_berubah_tercatat_naik_pangkat(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayat = $this->penempatan($pegawai, $this->sekolahA);
        $this->baris($this->laporan($this->sekolahA, 6), $pegawai, $riwayat);
        $laporanJuli = $this->laporan($this->sekolahA, 7);
        $this->baris($laporanJuli, $pegawai, $riwayat, [
            'golongan_baru_id' => $this->golonganId('III/b'),
            'nomor_sk' => '800/123',
            'tanggal_sk' => '2026-07-01',
        ]);

        $hasil = $this->deteksi->pratinjauUntukSekolah($laporanJuli);

        $this->assertCount(1, $hasil);
        $this->assertSame('naik_pangkat', $hasil[0]->jenis_perubahan);
        $this->assertSame($this->golonganId('III/a'), $hasil[0]->golongan_lama_id);
        $this->assertSame($this->golonganId('III/b'), $hasil[0]->golongan_baru_id);
        $this->assertSame('800/123', $hasil[0]->nomor_sk);
        $this->assertSame($this->jenisMutasiId(RefJenisMutasi::KENAIKAN_PANGKAT), $hasil[0]->jenis_mutasi_id);
    }

    public function test_jabatan_berubah_tercatat_ganti_jabatan(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayat = $this->penempatan($pegawai, $this->sekolahA);
        $jabatanBaru = RefJabatan::factory()->create();
        $this->baris($this->laporan($this->sekolahA, 6), $pegawai, $riwayat);
        $laporanJuli = $this->laporan($this->sekolahA, 7);
        $this->baris($laporanJuli, $pegawai, $riwayat, ['jabatan_baru_id' => $jabatanBaru->id]);

        $hasil = $this->deteksi->pratinjauUntukSekolah($laporanJuli);

        $this->assertCount(1, $hasil);
        $this->assertSame('ganti_jabatan', $hasil[0]->jenis_perubahan);
        $this->assertSame($riwayat->jabatan_id, $hasil[0]->jabatan_lama_id);
        $this->assertSame($jabatanBaru->id, $hasil[0]->jabatan_baru_id);
        $this->assertSame($this->jenisMutasiId(RefJenisMutasi::PENGANGKATAN_PEMBERHENTIAN_JABATAN), $hasil[0]->jenis_mutasi_id);
    }

    public function test_non_asn_jadi_pppk_ix_hanya_tercatat_ganti_status_bukan_naik_pangkat(): void
    {
        $pegawai = $this->pegawaiBerstatus('non_asn');
        $riwayat = $this->penempatan($pegawai, $this->sekolahA, ['golongan_id' => null]);
        $this->baris($this->laporan($this->sekolahA, 6), $pegawai, $riwayat);
        $laporanJuli = $this->laporan($this->sekolahA, 7);
        $this->baris($laporanJuli, $pegawai, $riwayat, [
            'status_kepegawaian_id' => $this->statusId('pppk'),
            'golongan_baru_id' => $this->golonganId('IX'),
        ]);

        $hasil = $this->deteksi->pratinjauUntukSekolah($laporanJuli);

        $this->assertCount(1, $hasil);
        $this->assertSame('ganti_status', $hasil[0]->jenis_perubahan);
        $this->assertSame($this->statusId('non_asn'), $hasil[0]->status_kepegawaian_lama_id);
        $this->assertSame($this->statusId('pppk'), $hasil[0]->status_kepegawaian_baru_id);
        $this->assertNull($hasil[0]->golongan_lama_id);
        $this->assertSame($this->golonganId('IX'), $hasil[0]->golongan_baru_id);
        $this->assertSame($this->jenisMutasiId(RefJenisMutasi::PENGANGKATAN_PPPK), $hasil[0]->jenis_mutasi_id);
    }

    #[DataProvider('alasanKeluar')]
    public function test_konfirmasi_keluar_tercatat_keluar_di_periode_itu_juga(string $status, string $jenisMutasi): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayat = $this->penempatan($pegawai, $this->sekolahA);
        $this->baris($this->laporan($this->sekolahA, 6), $pegawai, $riwayat);
        $laporanJuli = $this->laporan($this->sekolahA, 7);
        $this->baris($laporanJuli, $pegawai, $riwayat, ['status_konfirmasi' => $status, 'alasan' => 'keterangan']);

        $hasil = $this->deteksi->pratinjauUntukSekolah($laporanJuli);

        $this->assertCount(1, $hasil);
        $this->assertSame('keluar', $hasil[0]->jenis_perubahan);
        $this->assertSame($this->sekolahA->id, $hasil[0]->sekolah_asal_id);
        $this->assertStringContainsString('keterangan', $hasil[0]->alasan);
        $this->assertSame($this->jenisMutasiId($jenisMutasi), $hasil[0]->jenis_mutasi_id);
    }

    public static function alasanKeluar(): array
    {
        return [
            'pensiun' => ['pensiun', RefJenisMutasi::PENSIUN],
            'meninggal' => ['meninggal', RefJenisMutasi::MENINGGAL_DUNIA],
            'berhenti' => ['berhenti', RefJenisMutasi::PEMBERHENTIAN_ASN],
            'mutasi keluar tanpa sekolah tujuan' => ['mutasi_keluar', RefJenisMutasi::PERPINDAHAN_ANTAR_INSTANSI],
        ];
    }

    #[DataProvider('alasanMasuk')]
    public function test_pegawai_baru_tercatat_masuk(string $alasan, string $kodeStatus, ?string $jenisMutasi): void
    {
        $lama = $this->pegawaiBerstatus('pns');
        $riwayatLama = $this->penempatan($lama, $this->sekolahA);
        $this->baris($this->laporan($this->sekolahA, 6), $lama, $riwayatLama);
        $laporanJuli = $this->laporan($this->sekolahA, 7);
        $this->baris($laporanJuli, $lama, $riwayatLama);

        $baru = $this->pegawaiBerstatus($kodeStatus);
        $this->baris($laporanJuli, $baru, null, [
            'status_konfirmasi' => 'baru',
            'alasan' => $alasan,
            'jabatan_baru_id' => RefJabatan::factory()->create()->id,
        ]);

        $masuk = $this->deteksi->pratinjauUntukSekolah($laporanJuli)->firstWhere('jenis_perubahan', 'masuk');

        $this->assertSame($baru->id, $masuk->pegawai_id);
        $this->assertSame($this->sekolahA->id, $masuk->sekolah_tujuan_id);
        $this->assertSame($jenisMutasi ? $this->jenisMutasiId($jenisMutasi) : null, $masuk->jenis_mutasi_id);
    }

    public static function alasanMasuk(): array
    {
        return [
            'CPNS baru' => ['cpns_pppk_baru', 'pns', RefJenisMutasi::PENGANGKATAN_CPNS],
            'PPPK baru' => ['cpns_pppk_baru', 'pppk', RefJenisMutasi::PENGANGKATAN_PPPK],
            'lainnya' => ['lainnya', 'non_asn', null],
        ];
    }

    public function test_keluar_di_sekolah_asal_dan_baru_di_sekolah_lain_jadi_satu_mutasi_antar_sekolah(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayat = $this->penempatan($pegawai, $this->sekolahA);
        $this->baris($this->laporan($this->sekolahA, 6), $pegawai, $riwayat);
        $this->laporan($this->sekolahB, 6);
        $laporanJuliA = $this->laporan($this->sekolahA, 7);
        $laporanJuliB = $this->laporan($this->sekolahB, 7);
        $this->baris($laporanJuliA, $pegawai, $riwayat, ['status_konfirmasi' => 'mutasi_keluar', 'alasan' => 'SK Bupati']);
        $this->baris($laporanJuliB, $pegawai, null, [
            'status_konfirmasi' => 'baru',
            'alasan' => 'pindahan_masuk',
            'jabatan_baru_id' => $riwayat->jabatan_id,
        ]);

        foreach ([$laporanJuliA, $laporanJuliB] as $laporan) {
            $hasil = $this->deteksi->pratinjauUntukSekolah($laporan);
            $this->assertCount(1, $hasil);
            $this->assertSame('mutasi_antar_sekolah', $hasil[0]->jenis_perubahan);
            $this->assertSame($this->sekolahA->id, $hasil[0]->sekolah_asal_id);
            $this->assertSame($this->sekolahB->id, $hasil[0]->sekolah_tujuan_id);
            $this->assertSame($this->jenisMutasiId(RefJenisMutasi::PEMINDAHAN_WILAYAH_KERJA), $hasil[0]->jenis_mutasi_id);
        }

        $this->deteksi->simpanUntukLaporan($laporanJuliA);
        $this->deteksi->simpanUntukLaporan($laporanJuliB);

        $this->assertSame(1, PerubahanPegawai::where('pegawai_id', $pegawai->id)->count());
        $this->assertSame('mutasi_antar_sekolah', PerubahanPegawai::where('pegawai_id', $pegawai->id)->value('jenis_perubahan'));
    }

    public function test_simpan_sekolah_tujuan_belakangan_mengganti_keluar_yang_sudah_tersimpan(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayat = $this->penempatan($pegawai, $this->sekolahA);
        $this->baris($this->laporan($this->sekolahA, 6), $pegawai, $riwayat);
        $this->laporan($this->sekolahB, 6);
        $laporanJuliA = $this->laporan($this->sekolahA, 7);
        $laporanJuliB = $this->laporan($this->sekolahB, 7);
        $this->baris($laporanJuliA, $pegawai, $riwayat, ['status_konfirmasi' => 'mutasi_keluar', 'alasan' => 'pindah']);

        $this->deteksi->simpanUntukLaporan($laporanJuliA);
        $this->assertSame('keluar', PerubahanPegawai::where('pegawai_id', $pegawai->id)->value('jenis_perubahan'));

        $this->baris($laporanJuliB, $pegawai, null, [
            'status_konfirmasi' => 'baru',
            'alasan' => 'pindahan_masuk',
            'jabatan_baru_id' => $riwayat->jabatan_id,
        ]);
        $this->deteksi->simpanUntukLaporan($laporanJuliB);

        $this->assertSame(['mutasi_antar_sekolah'], PerubahanPegawai::where('pegawai_id', $pegawai->id)->pluck('jenis_perubahan')->all());
    }

    public function test_plt_kepala_sekolah_di_dua_sekolah_tetap_bukan_mutasi_atau_ganda(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayatA = $this->pltKepalaSekolah($pegawai, $this->sekolahA);
        $riwayatB = $this->pltKepalaSekolah($pegawai, $this->sekolahB);

        foreach ([6, 7] as $bulan) {
            $this->baris($this->laporan($this->sekolahA, $bulan), $pegawai, $riwayatA);
            $this->baris($this->laporan($this->sekolahB, $bulan), $pegawai, $riwayatB);
        }

        $laporanJuli = fn (Sekolah $sekolah) => $sekolah->laporanBulanan()->whereHas('periode', fn ($q) => $q->where('bulan', 7))->first();

        foreach ([$this->sekolahA, $this->sekolahB] as $sekolah) {
            $hasil = $this->deteksi->pratinjauUntukSekolah($laporanJuli($sekolah));
            $this->assertSame(['tetap'], $hasil->pluck('jenis_perubahan')->all());
            $this->deteksi->simpanUntukLaporan($laporanJuli($sekolah));
        }

        $tersimpan = PerubahanPegawai::where('pegawai_id', $pegawai->id)->get();
        $this->assertSame(['tetap', 'tetap'], $tersimpan->pluck('jenis_perubahan')->all());
        $this->assertEqualsCanonicalizing([$this->sekolahA->id, $this->sekolahB->id], $tersimpan->pluck('sekolah_tujuan_id')->all());
    }

    public function test_periode_pertama_sekolah_tidak_menghasilkan_perubahan_apa_pun(): void
    {
        $laporanJuli = $this->laporan($this->sekolahA, 7);
        $pegawai = $this->pegawaiBerstatus('pns');
        $this->baris($laporanJuli, $pegawai, $this->penempatan($pegawai, $this->sekolahA));
        $this->baris($laporanJuli, $this->pegawaiBerstatus('pppk'), null, [
            'status_konfirmasi' => 'baru',
            'alasan' => 'cpns_pppk_baru',
            'jabatan_baru_id' => RefJabatan::factory()->create()->id,
        ]);

        $this->assertCount(0, $this->deteksi->pratinjauUntukSekolah($laporanJuli));
    }

    public function test_pegawai_hilang_tanpa_konfirmasi_tercatat_keluar_tidak_dikonfirmasi(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $this->baris($this->laporan($this->sekolahA, 6), $pegawai, $this->penempatan($pegawai, $this->sekolahA));
        $laporanJuli = $this->laporan($this->sekolahA, 7);

        $hasil = $this->deteksi->pratinjauUntukSekolah($laporanJuli);

        $this->assertCount(1, $hasil);
        $this->assertSame('keluar', $hasil[0]->jenis_perubahan);
        $this->assertSame('Tidak dikonfirmasi', $hasil[0]->alasan);
        $this->assertNull($hasil[0]->jenis_mutasi_id);
    }

    public function test_pegawai_pensiun_periode_1_tidak_menghasilkan_perubahan_lagi_di_periode_2(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayat = $this->penempatan($pegawai, $this->sekolahA);
        $this->baris($this->laporan($this->sekolahA, 5), $pegawai, $riwayat);
        $this->baris($this->laporan($this->sekolahA, 6), $pegawai, $riwayat, ['status_konfirmasi' => 'pensiun', 'alasan' => 'BUP']);
        $laporanJuli = $this->laporan($this->sekolahA, 7);

        $this->assertCount(0, $this->deteksi->pratinjauUntukSekolah($laporanJuli)->where('pegawai_id', $pegawai->id));
    }

    public function test_pratinjau_tidak_menulis_ke_database_dan_simpan_idempoten(): void
    {
        $pegawai = $this->pegawaiBerstatus('pns');
        $riwayat = $this->penempatan($pegawai, $this->sekolahA);
        $this->baris($this->laporan($this->sekolahA, 6), $pegawai, $riwayat);
        $laporanJuli = $this->laporan($this->sekolahA, 7);
        $this->baris($laporanJuli, $pegawai, $riwayat, ['golongan_baru_id' => $this->golonganId('III/b')]);

        $this->deteksi->pratinjauUntukSekolah($laporanJuli);
        $this->assertSame(0, PerubahanPegawai::count());

        $this->deteksi->simpanUntukLaporan($laporanJuli);
        $this->deteksi->simpanUntukLaporan($laporanJuli);
        $this->assertSame(1, PerubahanPegawai::count());
    }
}
