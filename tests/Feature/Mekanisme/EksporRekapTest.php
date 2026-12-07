<?php

namespace Tests\Feature\Mekanisme;

use App\Models\ApelKorwil;
use App\Models\Pegawai;
use App\Services\Mekanisme\AlurRekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\Concerns\SkenarioMekanisme;
use Tests\TestCase;

class EksporRekapTest extends TestCase
{
    use RefreshDatabase, SkenarioMekanisme;

    public function test_file_excel_berisi_4_sheet_format_asli_dengan_angka_yang_benar(): void
    {
        $this->siapkanSeeder();
        $this->bukaDanValidasi(6);
        $juli = $this->bukaDanValidasi(7, fn ($p) => $this->perubahanJuli($p));

        Pegawai::where('nama', 'Sugeng Riyanto, S.Pd')->update(['tingkat_pendidikan' => 'S3']);
        $kepala = Pegawai::where('nama', 'Hartati, S.Pd, M.Pd')->firstOrFail();
        foreach (['apel_pagi' => 1, 'kerja_TB' => 2] as $kolom => $jumlah) {
            ApelKorwil::create(['periode_id' => $juli->id, 'pegawai_id' => $kepala->id, 'kolom' => $kolom, 'jumlah' => $jumlah, 'dicatat_oleh' => $this->korwil->id]);
        }

        $rekap = $this->generate($juli);
        $alur = app(AlurRekapService::class);
        $alur->ajukan($rekap, $this->korwil);
        $alur->setujui($rekap->fresh(), $this->korwilcam);

        $this->actingAs($this->korwil)->get("/korwil/rekap-mekanisme?periode_id={$juli->id}")
            ->assertSee('Realisasi Mutasi: 1 SK PPPK golongan V digabung ke kolom IX.')
            ->assertSee('Rekap ASN: 1 ASN berpendidikan S3 digabung ke kolom S2.');

        $respons = $this->actingAs($this->korwilcam)->get("/rekap-mekanisme/{$rekap->id}/ekspor");
        $respons->assertOk();
        $buku = IOFactory::load($respons->getFile()->getPathname());

        $this->assertSame(['1. APEL (Khusus Korwil)', '2. REALISASI MUTASI', '3. REKAP ASN', '4. PERKEMBANGAN'], $buku->getSheetNames());

        // Lampiran 2: satu kolom PPPK "IX" saja, PPPK V digabung ke sana.
        $realisasi = $buku->getSheetByName('2. REALISASI MUTASI');
        $this->assertSame('KEADAAN : BULAN JULI TAHUN 2026', $realisasi->getCell('A4')->getValue());
        $kolomRealisasi = $this->kolomBerlabel($realisasi, 7);
        $this->assertArrayNotHasKey('V', $kolomRealisasi);
        $this->assertSame(1, $this->nilai($realisasi, 'Surat Keputusan Kenaikan Pangkat', $kolomRealisasi['III/c']));
        $this->assertSame(2, $this->nilai($realisasi, 'Surat Keputusan Pengangkatan PPPK', $kolomRealisasi['IX']));
        $this->assertSame(2, $this->nilai($realisasi, 'Surat Keputusan Pengangkatan PPPK', 'C'));
        $this->assertSame('-', $this->nilai($realisasi, 'Surat Keputusan Pensiun', $kolomRealisasi['III/b']));
        $this->assertSame(5, $this->nilai($realisasi, 'J U M L A H', 'C'));

        // Lampiran 3: tanpa kolom S3, S3 masuk S2.
        $asn = $buku->getSheetByName('3. REKAP ASN');
        $kolomAsn = $this->kolomBerlabel($asn, 7);
        $this->assertArrayNotHasKey('S3', $kolomAsn);
        $this->assertSame(1, $this->nilai($asn, 'Penilik', $kolomAsn['S2']));
        $this->assertSame(1, $this->nilai($asn, 'Korwilcam', 'C'));

        // Lampiran 1: nilai di kolom kodenya.
        $apel = $buku->getSheetByName('1. APEL (Khusus Korwil)');
        $kolomApel = $this->kolomBerlabel($apel, 6);
        $this->assertSame(1, $this->nilai($apel, 'Hartati, S.Pd, M.Pd', $kolomApel['PAGI']));
        $this->assertSame(2, $this->nilai($apel, 'Hartati, S.Pd, M.Pd', $kolomApel['TB']));

        // Lampiran 4 & tanda tangan dari pegawai berjabatan Korwilcam.
        $perkembangan = $buku->getSheetByName('4. PERKEMBANGAN');
        $this->assertSame($rekap->asn()->sum('jumlah'), $this->nilai($perkembangan, 'ASN keadaan tanggal, Juli 2026', 'C'));
        $this->assertNotNull($this->cari($perkembangan, 'Hartati, S.Pd, M.Pd'));
        $this->assertNotNull($this->cari($realisasi, 'Pembina Tingkat I'));
    }

    /**
     * @return array<string, string> label → huruf kolom
     */
    private function kolomBerlabel(Worksheet $sheet, int $baris): array
    {
        $hasil = [];
        foreach ($sheet->getRowIterator($baris, $baris)->current()->getCellIterator() as $sel) {
            $label = trim((string) $sel->getValue());
            if ($label !== '' && ! isset($hasil[$label])) {
                $hasil[$label] = $sel->getColumn();
            }
        }

        return $hasil;
    }

    private function nilai(Worksheet $sheet, string $labelBaris, string $kolom): mixed
    {
        $baris = $this->cari($sheet, $labelBaris);
        $this->assertNotNull($baris, "Baris '{$labelBaris}' tidak ditemukan di sheet {$sheet->getTitle()}");

        return $sheet->getCell($kolom.$baris)->getValue();
    }

    private function cari(Worksheet $sheet, string $teks): ?int
    {
        foreach ($sheet->getRowIterator() as $baris) {
            foreach ($baris->getCellIterator() as $sel) {
                if (trim((string) $sel->getValue()) === $teks) {
                    return $baris->getRowIndex();
                }
            }
        }

        return null;
    }
}
