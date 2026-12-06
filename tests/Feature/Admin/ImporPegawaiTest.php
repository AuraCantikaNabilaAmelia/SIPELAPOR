<?php

namespace Tests\Feature\Admin;

use App\Exports\TemplatePegawaiExport;
use App\Models\Pegawai;
use App\Models\Sekolah;
use App\Models\User;
use Database\Seeders\RefGolonganSeeder;
use Database\Seeders\RefJabatanSeeder;
use Database\Seeders\RefStatusKepegawaianSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImporPegawaiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(RefGolonganSeeder::class);
        $this->seed(RefJabatanSeeder::class);
        $this->seed(RefStatusKepegawaianSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    /**
     * @param  array<int, array>  $barisData  tiap baris 18 kolom sesuai urutan template
     */
    private function buatBerkas(array $barisData): UploadedFile
    {
        $header = [
            'NPSN Sekolah', 'NIP', 'NUPTK', 'Nama', 'L/P', 'Agama', 'Tempat Lahir',
            'Tanggal Lahir', 'Tingkat Pendidikan', 'Jurusan/Gelar', 'Tahun Ijazah',
            'Status Kepegawaian', 'Jabatan', 'Golongan', 'TMT Golongan',
            'Nomor SK', 'Tanggal SK', 'Mulai Bekerja Pertama',
        ];

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($header as $kolom => $nilai) {
            $sheet->setCellValueExplicit([$kolom + 1, 1], $nilai, DataType::TYPE_STRING);
        }

        foreach ($barisData as $baris => $satuBaris) {
            foreach ($satuBaris as $kolom => $nilai) {
                $sheet->setCellValueExplicit([$kolom + 1, $baris + 2], (string) $nilai, DataType::TYPE_STRING);
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'impor_test_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, 'impor.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function ambilToken(string $html): string
    {
        preg_match('/name="token" value="([^"]+)"/', $html, $cocok);

        return $cocok[1] ?? '';
    }

    public function test_admin_bisa_mengunduh_template(): void
    {
        $this->actingAs($this->admin())->get('/admin/impor/template')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_template_berisi_sheet_referensi_dan_contoh_yang_lolos_pratinjau(): void
    {
        $sekolahSatu = Sekolah::factory()->create();
        $sekolahDua = Sekolah::factory()->create();

        $mentah = Excel::raw(new TemplatePegawaiExport, ExcelFormat::XLSX);
        $path = tempnam(sys_get_temp_dir(), 'template_').'.xlsx';
        file_put_contents($path, $mentah);

        $spreadsheet = IOFactory::load($path);
        $this->assertSame(
            ['Data Pegawai', 'Daftar Sekolah', 'Jabatan', 'Golongan', 'Status Kepegawaian'],
            $spreadsheet->getSheetNames()
        );

        $sheetSekolah = $spreadsheet->getSheetByName('Daftar Sekolah');
        $daftarDiSheet = [
            (string) $sheetSekolah->getCell('A2')->getValue().'|'.$sheetSekolah->getCell('B2')->getValue(),
            (string) $sheetSekolah->getCell('A3')->getValue().'|'.$sheetSekolah->getCell('B3')->getValue(),
        ];
        $this->assertContains($sekolahSatu->npsn.'|'.$sekolahSatu->nama, $daftarDiSheet);
        $this->assertContains($sekolahDua->npsn.'|'.$sekolahDua->nama, $daftarDiSheet);

        $sheetData = $spreadsheet->getSheetByName('Data Pegawai');
        $npsnContoh1 = (string) $sheetData->getCell('A2')->getValue();
        $npsnContoh2 = (string) $sheetData->getCell('A3')->getValue();
        $npsnValid = [(string) $sekolahSatu->npsn, (string) $sekolahDua->npsn];
        $this->assertContains($npsnContoh1, $npsnValid);
        $this->assertContains($npsnContoh2, $npsnValid);

        // Ambil 2 baris contoh dari sheet "Data Pegawai" dan pastikan keduanya
        // lolos pratinjau tanpa error (ini contoh resmi yang dilihat admin).
        $barisContoh = [];
        foreach ([2, 3] as $nomorBaris) {
            $barisContoh[] = array_map(
                fn ($kolom) => (string) $sheetData->getCell([$kolom, $nomorBaris])->getValue(),
                range(1, 18)
            );
        }

        $hasil = (new \App\Services\ImporPegawai\ImporPegawaiService)->pratinjau($barisContoh);

        foreach ($hasil as $baris) {
            $this->assertNotSame('error', $baris['status'], 'Baris contoh di template seharusnya tidak error: '.implode('; ', $baris['catatan']));
        }
    }

    public function test_unggah_template_asli_hanya_membaca_sheet_data_pegawai(): void
    {
        Sekolah::factory()->create();
        Sekolah::factory()->create();

        $mentah = Excel::raw(new TemplatePegawaiExport, ExcelFormat::XLSX);
        $path = tempnam(sys_get_temp_dir(), 'template_asli_').'.xlsx';
        file_put_contents($path, $mentah);

        $berkas = new UploadedFile($path, 'template-impor-pegawai.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $response = $this->actingAs($this->admin())
            ->post('/admin/impor/preview', ['berkas' => $berkas]);

        $response->assertOk();
        $response->assertSee('Total baris: 2');
        $response->assertSee('Siap disimpan: 2');
        $response->assertSee('Error: 0');
        $response->assertDontSee('tidak ditemukan');
        $response->assertDontSee('tidak dikenali');
    }

    public function test_preview_menandai_baris_ok_peringatan_dan_error(): void
    {
        $sekolah = Sekolah::factory()->create(['npsn' => '20331712']);

        $berkas = $this->buatBerkas([
            // Baris 2: valid, dengan NIP berspasi, golongan & jabatan tidak baku.
            [
                '20331712', '19900101 202001 1 001', '', 'Contoh Satu, S.Pd', 'L',
                'Islam', 'Pati', '1985-01-01', 'S1', '', '', 'PNS', 'G KLS', 'III A',
                '', '', '', '',
            ],
            // Baris 3: NIP tidak valid (kurang dari 18 digit).
            [
                '20331712', '12345', '', 'Contoh Dua, S.Pd', 'P',
                'Islam', 'Pati', '1985-01-01', 'S1', '', '', 'PNS', 'Guru Kelas', 'III/b',
                '', '', '', '',
            ],
            // Baris 4: NUPTK tidak 16 digit -> peringatan, tetap bisa disimpan.
            [
                '20331712', '198506152010012003', '12345', 'Contoh Tiga, S.Pd', 'P',
                'Islam', 'Pati', '1985-01-01', 'S1', '', '', 'PNS', 'Guru Kelas', 'III/a',
                '', '', '', '',
            ],
        ]);

        $response = $this->actingAs($this->admin())
            ->post('/admin/impor/preview', ['berkas' => $berkas]);

        $response->assertOk();
        $response->assertSee('Guru Kelas');
        $response->assertSee('III/a');
        $response->assertSee('Ok', false);
        $response->assertSee('Error', false);
        $response->assertSee('Peringatan', false);
        $response->assertSee('NIP setelah dirapikan harus 18 digit.');
        $response->assertSee('NUPTK bukan 16 digit');
        $response->assertSee('Siap disimpan: 2');
        $response->assertSee('Error: 1');
    }

    public function test_tombol_simpan_nonaktif_saat_semua_baris_error(): void
    {
        $sekolah = Sekolah::factory()->create(['npsn' => '20331712']);

        $berkas = $this->buatBerkas([
            [
                '20331712', '123', '', 'Contoh Gagal, S.Pd', 'L',
                'Islam', 'Pati', '1985-01-01', 'S1', '', '', 'PNS', 'Guru Kelas', 'III/a',
                '', '', '', '',
            ],
        ]);

        $response = $this->actingAs($this->admin())
            ->post('/admin/impor/preview', ['berkas' => $berkas]);

        $response->assertOk();
        $response->assertSee('Siap disimpan: 0');
        $response->assertSee('disabled', false);
        $response->assertSee('Tidak ada baris yang siap disimpan');
    }

    public function test_simpan_hanya_menyimpan_baris_tanpa_error(): void
    {
        $sekolah = Sekolah::factory()->create(['npsn' => '20331712']);
        $admin = $this->admin();

        $berkas = $this->buatBerkas([
            [
                '20331712', '198506152010012001', '', 'Contoh Simpan Satu, S.Pd', 'L',
                'Islam', 'Pati', '1985-01-01', 'S1', '', '', 'PNS', 'Guru Kelas', 'III/a',
                '', '', '', '',
            ],
            [
                '20331712', '12345', '', 'Contoh Simpan Dua, S.Pd', 'P',
                'Islam', 'Pati', '1985-01-01', 'S1', '', '', 'PNS', 'Guru Kelas', 'III/b',
                '', '', '', '',
            ],
        ]);

        $preview = $this->actingAs($admin)->post('/admin/impor/preview', ['berkas' => $berkas]);
        $token = $this->ambilToken($preview->getContent());
        $this->assertNotEmpty($token);

        $response = $this->actingAs($admin)->post('/admin/impor/simpan', ['token' => $token]);

        $response->assertRedirect(route('admin.pegawai.index'));
        $this->assertDatabaseHas('pegawai', ['nip' => '198506152010012001']);
        $this->assertDatabaseMissing('pegawai', ['nama' => 'Contoh Simpan Dua, S.Pd']);
        $this->assertSame(1, Pegawai::count());
    }

    public function test_peran_lain_tidak_bisa_akses_halaman_impor(): void
    {
        $operatorKorwil = User::factory()->create();
        $operatorKorwil->assignRole('operator_korwil');

        $this->actingAs($operatorKorwil)->get('/admin/impor')->assertForbidden();
    }
}
