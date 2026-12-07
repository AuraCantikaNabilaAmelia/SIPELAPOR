<?php

namespace Tests\Feature\Arsip;

use App\Models\Pegawai;
use App\Models\Periode;
use App\Services\Arsip\UjiDeteksiArsipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Arsip tiruan (nama dummy) yang meniru keanehan arsip asli: pasangan sheet
 * guru/siswa, nama sheet salah, judul siswa salah salin, 2 baris per pegawai,
 * non-ASN tanpa NIP yang lalu diangkat PPPK, dan satu bulan bolong.
 */
class UjiDeteksiArsipTest extends TestCase
{
    use RefreshDatabase;

    private const NIP = [
        'budi' => '198001012005011001',
        'citra' => '197902022003122002',
        'dodi' => '199003032025211003',
        'eka' => '196504041990031004',
        'fani' => '199505052025212005',
    ];

    private string $path;

    protected function setUp(): void
    {
        parent::setUp();
        $this->path = sys_get_temp_dir().'/arsip-tiruan-'.uniqid().'.xlsx';
        $this->buatArsipTiruan($this->path);
    }

    protected function tearDown(): void
    {
        @unlink($this->path);
        parent::tearDown();
    }

    public function test_deteksi_dari_arsip_tiruan_sesuai_skenario(): void
    {
        $hasil = app(UjiDeteksiArsipService::class)->uji($this->path, 'SD Negeri Contoh');

        // Bulan dari tanda tangan, bukan nama sheet "Mar 2" atau judul siswa yang salah salin.
        $this->assertSame(['Januari 2026', 'Februari 2026', 'April 2026'], array_column($hasil['sheet'], 'periode'));
        $this->assertSame(['tanda tangan', 'tanda tangan', 'tanda tangan'], array_column($hasil['sheet'], 'sumber'));
        $this->assertSame(['nama sheet menyebut Maret', 'judul sheet siswa di sebelahnya: Januari 2026'], $hasil['sheet'][1]['catatan']);
        $this->assertSame(['Maret 2026'], $hasil['celah']);
        $this->assertSame([4, 4, 5], array_column($hasil['sheet'], 'jumlah'));

        $ringkasan = collect($hasil['ringkasan'])->mapWithKeys(fn ($r) => [$r['periode'].'|'.$r['jenis'] => $r['jumlah']])->all();
        $this->assertEquals([
            'Februari 2026|naik_pangkat' => 1,
            'Februari 2026|ganti_status' => 1,
            'Februari 2026|masuk' => 1,
            'Februari 2026|keluar' => 1,
            'April 2026|naik_pangkat' => 1,
            'April 2026|ganti_jabatan' => 1,
            'April 2026|masuk' => 1,
        ], $ringkasan);

        $rinci = collect($hasil['rinci']);
        $naik = $rinci->where('jenis', 'naik_pangkat')->map(fn ($r) => [$r['pegawai'], $r['golongan_lama'], $r['golongan_baru']])->values()->all();
        $this->assertSame([['BS-1001', 'III/a', 'III/b'], ['CD-2002', 'III/d', 'IV/a']], $naik);

        // Non-ASN tanpa NIP dikenali lewat nama saat diangkat PPPK, bukan dianggap keluar + masuk.
        $angkat = $rinci->firstWhere('jenis', 'ganti_status');
        $this->assertSame(['D-1003', 'non_asn', 'pppk', 'IX', 'Surat Keputusan Pengangkatan PPPK'],
            [$angkat['pegawai'], $angkat['status_lama'], $angkat['status_baru'], $angkat['golongan_baru'], $angkat['jenis_mutasi']]);
        // "GK&GAB" dibaca bagian pertamanya (GK), jadi baru di April terdeteksi ganti jabatan ke GPAB.
        $this->assertSame('GK -> GPAB', $rinci->firstWhere('jenis', 'ganti_jabatan')['dari_ke']);
        $this->assertSame('PNS IV/a PJOK ->', $rinci->firstWhere('jenis', 'keluar')['dari_ke']);
        $this->assertSame('Tidak dikonfirmasi', $rinci->firstWhere('jenis', 'keluar')['alasan']);
        $this->assertSame(['FN-2005', 'G (tanpa NIP)'], $rinci->where('jenis', 'masuk')->pluck('pegawai')->values()->all());

        // Isolasi: database aplikasi tidak tersentuh dan koneksi default kembali.
        $this->assertSame('sqlite', DB::getDefaultConnection());
        $this->assertSame(0, Pegawai::count());
        $this->assertSame(0, Periode::count());
    }

    public function test_command_menampilkan_tabel_tersamar_dan_gagal_bila_harapan_tidak_terpenuhi(): void
    {
        // Arsip tiruan hanya punya 1 pegawai keluar, jadi pemeriksaan "keluar ≥ 3" gagal → exit code 1.
        $this->artisan('arsip:uji-deteksi', ['path' => $this->path, '--rinci' => true])
            ->expectsOutputToContain('Hasil deteksi perubahan')
            ->expectsOutputToContain('BS-1001')
            ->expectsOutputToContain('Pegawai keluar ≥ 3 (terdeteksi 1)')
            ->doesntExpectOutputToContain('Budi Santoso')
            ->doesntExpectOutputToContain(self::NIP['budi'])
            ->assertExitCode(1);

        $this->assertSame(0, Pegawai::count());
    }

    public function test_path_tidak_ada_memberi_pesan_jelas(): void
    {
        $this->artisan('arsip:uji-deteksi', ['path' => 'tidak/ada.xlsx'])
            ->expectsOutputToContain('File arsip tidak ditemukan: tidak/ada.xlsx')
            ->assertExitCode(1);
    }

    private function buatArsipTiruan(string $path): void
    {
        $buku = new Spreadsheet;
        $buku->removeSheetByIndex(0);

        $budi = ['Budi Santoso, S.Pd', self::NIP['budi'], 'L', 'GK', 'III A', 'PNS'];
        $citra = ['Citra Dewi, S.Pd', self::NIP['citra'], 'P', 'KS', 'III D', 'PNS'];
        $dodiNonAsn = ['DODI', null, 'L', 'GK', '-', 'GWB'];
        $eka = ['Eka Wijaya, S.Pd', self::NIP['eka'], 'L', 'GPJOK', 'IV A', 'PNS'];
        $fani = ['Fani Nurhaliza, S.Pd', self::NIP['fani'], 'P', 'GK', 'IX', 'ASN'];

        // Urutan menurun seperti arsip asli; sheet guru Februari diberi nama "Mar 2".
        $this->siswa($buku, 'Apr 1', 'LAPORAN BULAN : APRIL 2026');
        $this->guru($buku, 'Apr 2', '30 April 2026', [
            ['Budi Santoso,S.Pd', self::NIP['budi'], 'L', 'GK', 'III B', 'PNS'],
            ['Citra Dewi, S.Pd., M.Pd', self::NIP['citra'], 'P', 'KS', 'IV A', 'PNS'],
            ['DODI', self::NIP['dodi'], 'L', 'GPAB', 'IX', 'ASN'],
            $fani,
            ['Gilang', null, 'L', 'Penjaga', '-', 'PWB'],
        ]);
        $this->siswa($buku, 'Feb 1', 'LAOPRAN BULAN : JANUARI 2026');
        $this->guru($buku, 'Mar 2', '28 Februari 2026', [
            ['Budi Santoso, S.Pd', self::NIP['budi'], 'L', 'GK', 'III B', 'PNS'],
            $citra,
            ['DODI', self::NIP['dodi'], 'L', 'GK&GAB', 'IX', 'ASN'],
            $fani,
        ]);
        $this->guru($buku, 'Jan 2', '31 Januari 2026', [$budi, $citra, $dodiNonAsn, $eka]);
        $this->siswa($buku, 'Jan 1', 'LAPORAN BULAN : JANUARI 2026');
        $buku->createSheet()->setTitle('Sheet1');

        (new Xlsx($buku))->save($path);
    }

    private function siswa(Spreadsheet $buku, string $nama, string $judul): void
    {
        $sheet = $buku->createSheet()->setTitle($nama);
        $sheet->setCellValue('A5', $judul);
        $sheet->setCellValue('A7', 'Nama Sekolah');
    }

    /**
     * Kolom sengaja berbeda dari arsip asli: pembaca mencari kolom dari label header.
     */
    private function guru(Spreadsheet $buku, string $nama, string $ttd, array $pegawai): void
    {
        $sheet = $buku->createSheet()->setTitle($nama);
        $sheet->setCellValue('A1', 'ADANYA GURU DAN TENDIK');
        $sheet->fromArray([['No', 'Nama / NIP', 'L/P', 'NUPTK', 'Tempat, Tgl Lahir', 'Jabatan', 'Gol / Ruang', 'Ket']], null, 'A3');
        $sheet->fromArray([range(1, 8)], null, 'A5');

        $baris = 6;
        foreach ($pegawai as $i => [$namaPegawai, $nip, $lp, $jabatan, $golongan, $status]) {
            // Tempat/tanggal lahir sengaja mirip format tanda tangan.
            $sheet->fromArray([[$i + 1, $namaPegawai, $lp, '-', 'Pati, 12 Mei 1980', $jabatan, $golongan, $status]], null, "A{$baris}");
            $sheet->setCellValueExplicit('B'.($baris + 1), $nip ?? '-', DataType::TYPE_STRING);
            $baris += 2;
        }

        $sheet->setCellValue('F'.($baris + 2), "Desa Contoh, {$ttd}");
    }
}
