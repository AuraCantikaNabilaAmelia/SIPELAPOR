<?php

namespace Tests\Feature\Arsip;

use App\Services\Arsip\PemindaiKebocoranData;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Mencegah NIP/NUPTK/nama dari arsip asli (docs/data) terbawa ke kode.
 */
class CekKebocoranDataTest extends TestCase
{
    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/cek-bocor-'.uniqid();
        mkdir($this->tmp.'/sumber', 0777, true);
        mkdir($this->tmp.'/kode/app', 0777, true);
    }

    protected function tearDown(): void
    {
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->tmp, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            $f->isDir() ? rmdir($f) : unlink($f);
        }
        rmdir($this->tmp);
        parent::tearDown();
    }

    public function test_repo_tidak_memuat_nip_atau_nama_dari_arsip_asli(): void
    {
        $sumber = base_path('docs/data');
        if (! is_dir($sumber)) {
            $this->markTestSkipped('Arsip asli tidak tersedia (docs/data tidak ikut Git).');
        }

        ini_set('memory_limit', '1G');
        $hasil = app(PemindaiKebocoranData::class)->pindai($sumber, base_path());

        $this->assertGreaterThan(0, $hasil['sumber']['nomor']);
        $this->assertSame([], $hasil['temuan'], 'Data asli terbawa ke kode: '.collect($hasil['temuan'])
            ->map(fn ($t) => "{$t['path']}:{$t['baris']} ({$t['jenis']})")->implode(', '));
    }

    public function test_menangkap_nip_berspasi_nuptk_dan_nama_tanpa_gelar_tapi_bukan_label(): void
    {
        $this->arsipTiruan();
        file_put_contents($this->tmp.'/kode/app/Bocor.php', implode("\n", [
            '<?php',
            "\$nip = '19910101 202001 1 005';",       // baris 2: NIP berspasi
            "\$nuptk = '1234567812345678';",          // baris 3: NUPTK
            "\$nama = 'budi contoh wijaya';",         // baris 4: nama tabel, huruf kecil tanpa gelar
            "\$ttd = 'Dra. Sri Lestari Contoh';",     // baris 5: nama tanda tangan
            "\$label = 'Guru Kelas';",                // baris 6: label di kolom Nama, bukan nama orang
            "\$lain = '199912312022031009';",          // baris 7: NIP dummy lain
        ]));
        file_put_contents($this->tmp.'/kode/app/Bersih.php', "<?php\n\$x = 'Budi';\n");

        $hasil = app(PemindaiKebocoranData::class)->pindai($this->tmp.'/sumber', $this->tmp.'/kode', ['app']);

        $this->assertSame(['file' => 1, 'nomor' => 3, 'nama' => 2], $hasil['sumber']);
        $this->assertSame([
            ['path' => 'app/Bocor.php', 'baris' => 2, 'jenis' => 'NIP 18 digit'],
            ['path' => 'app/Bocor.php', 'baris' => 3, 'jenis' => 'NUPTK 16 digit'],
            ['path' => 'app/Bocor.php', 'baris' => 4, 'jenis' => 'nama'],
            ['path' => 'app/Bocor.php', 'baris' => 5, 'jenis' => 'nama'],
        ], $hasil['temuan']);

        // Hasil hanya lokasi: tidak ada nilai arsip di dalamnya.
        $teks = json_encode($hasil);
        foreach (['199101012020011005', '1234567812345678', 'BUDI', 'LESTARI'] as $nilai) {
            $this->assertStringNotContainsStringIgnoringCase($nilai, $teks);
        }
    }

    public function test_command_dilewati_bila_folder_sumber_tidak_ada(): void
    {
        $this->artisan('data:cek-kebocoran', ['--sumber' => 'folder/tidak-ada'])
            ->expectsOutputToContain('tidak ada; pengecekan dilewati')
            ->assertExitCode(0);
    }

    /**
     * Workbook dummy: tabel pegawai (nama + NIP di baris bawahnya) dan blok tanda tangan.
     */
    private function arsipTiruan(): void
    {
        $buku = new Spreadsheet;
        $sheet = $buku->getActiveSheet();
        $sheet->fromArray([['No', 'Nama / NIP', 'NUPTK', 'Jabatan']], null, 'A3');
        $sheet->fromArray([[1, 'BUDI CONTOH WIJAYA, S.Pd', null, 'GK']], null, 'A5');
        $sheet->setCellValueExplicit('B6', '19910101 202001 1 005', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('C5', '1234567812345678', DataType::TYPE_STRING);
        $sheet->fromArray([[2, 'Guru Kelas', null, null]], null, 'A7');

        $sheet->setCellValue('F10', 'Kepala Sekolah');
        $sheet->setCellValue('F13', 'Dra. SRI LESTARI CONTOH, M.Pd');
        $sheet->setCellValue('F14', 'Pembina');
        $sheet->setCellValueExplicit('F15', 'NIP. 197501012000032002', DataType::TYPE_STRING);

        (new Xlsx($buku))->save($this->tmp.'/sumber/laporan-tiruan.xlsx');
    }
}
