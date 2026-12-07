<?php

namespace Tests\Feature\Mekanisme;

use App\Models\Pegawai;
use App\Models\RefJenisMutasi;
use App\Services\Mekanisme\GenerateRekapService;
use App\Services\Mekanisme\PenyajiMekanisme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SkenarioMekanisme;
use Tests\TestCase;

class AkurasiRekapTest extends TestCase
{
    use RefreshDatabase, SkenarioMekanisme;

    /**
     * Pemetaan jabatan → baris Rekap ASN ditulis ulang di sini (bukan dibaca dari
     * config) supaya hitungan pembanding benar-benar independen.
     */
    private const BARIS = [
        'KORWILCAM' => 'Korwilcam', 'KASUBAG' => 'Kasubag', 'PENGTK' => 'Pengawas TK', 'PENGSD' => 'Penilik', 'STAF' => 'Staf',
        'KS' => 'Ka. SD Negeri', 'GK' => 'Guru Kelas', 'MULOK' => 'Guru Kelas', 'PJOK' => 'Guru OR', 'GPAI' => 'Guru PAI',
        'GPAK' => 'Guru A. Kristen', 'GPAKAT' => 'Guru A.Katolik', 'GPAH' => 'Guru A. Hindu', 'GPAB' => 'Guru A. Budha',
        'TDK' => 'Teknis SD', 'PNJ' => 'Penjaga SD',
    ];

    public function test_hasil_generate_sesuai_hitungan_manual_dari_data_seeder(): void
    {
        $this->siapkanSeeder();
        $this->bukaDanValidasi(6);
        $asnJuni = $this->hitungManual()['jumlah'];

        $juli = $this->bukaDanValidasi(7, fn ($p) => $this->perubahanJuli($p));
        $rekap = $this->generate($juli);
        $penyaji = app(PenyajiMekanisme::class);

        // Lampiran 2 — dihitung tangan dari perubahan terskrip.
        $realisasi = collect($penyaji->realisasiMutasi($rekap, false)['baris'])->keyBy('nama');
        $sel = fn (string $jenis) => array_filter($realisasi[$jenis]['sel']);
        $this->assertSame(['III/c' => 1], $sel(RefJenisMutasi::KENAIKAN_PANGKAT));
        $this->assertSame(['III/a' => 1], $sel(RefJenisMutasi::PENSIUN));
        $this->assertSame(['V' => 1, 'IX' => 1], $sel(RefJenisMutasi::PENGANGKATAN_PPPK));
        $this->assertSame(['III/a' => 1], $sel(RefJenisMutasi::PEMINDAHAN_WILAYAH_KERJA));
        $this->assertSame(5, $realisasi->sum('jumlah'));

        // Lampiran 3 — bagian kurasi seeder yang deterministik.
        $asn = $this->barisAsn($penyaji->rekapAsn($rekap, true));
        $this->assertSame(1, $asn['Korwilcam']['total']);
        $this->assertSame([1, 1, 1], [$asn['Korwilcam']['pns_IV/b'], $asn['Korwilcam']['pend_S2'], $asn['Korwilcam']['P']]);
        $this->assertSame([1, 1, 1, 1], [$asn['Penilik']['total'], $asn['Penilik']['pns_IV/a'], $asn['Penilik']['pend_S1'], $asn['Penilik']['L']]);
        $this->assertSame(0, $asn['Staf']['total'], 'Staf kantor non-ASN tidak dihitung.');
        $this->assertSame(19, $asn['Ka. SD Negeri']['total'], '20 SD, satu Plt KS memegang 2 sekolah: dihitung sekali.');

        // Lampiran 3 — seluruh baris dibanding hitungan manual dari data induk setelah validasi.
        $manual = $this->hitungManual();
        foreach ($manual['baris'] as $label => $nilai) {
            foreach ($nilai as $kunci => $jumlah) {
                $this->assertSame($jumlah, $asn[$label][$kunci], "Rekap ASN {$label} kolom {$kunci}");
            }
        }
        $this->assertSame($manual['jumlah'], collect($asn)->sum('total'));

        // Lampiran 4.
        $perkembangan = $penyaji->perkembangan($rekap);
        $this->assertSame($asnJuni, $perkembangan['awal']['jml']);
        $this->assertSame(['IX' => 1, 'V' => 1], array_filter($perkembangan['penambahan']['pppk']['sel']));
        $this->assertSame(0, $perkembangan['penambahan']['pemindahan_masuk']['jml'], 'Mutasi antar SD di kecamatan tidak dihitung.');
        $this->assertSame(['III/a' => 1], array_filter($perkembangan['pengurangan']['pensiun']['sel']));
        $this->assertSame($asnJuni + 2 - 1, $perkembangan['akhir']['jml']);
        $this->assertSame($manual['jumlah'], $perkembangan['akhir']['jml']);

        $this->assertSame([], app(GenerateRekapService::class)->cekKeseimbangan($rekap));
    }

    /**
     * Hitungan pembanding langsung dari data induk: pegawai aktif, ASN, punya penempatan aktif.
     */
    private function hitungManual(): array
    {
        $baris = array_fill_keys(array_unique(self::BARIS), []);
        $jumlah = 0;

        $pegawai = Pegawai::where('is_aktif', true)
            ->with(['statusKepegawaian', 'riwayatJabatanAktif.jabatan', 'riwayatJabatanAktif.golongan'])
            ->get();

        foreach ($pegawai as $p) {
            $riwayat = $p->riwayatJabatanAktif->first();
            if (! $p->statusKepegawaian->is_asn || ! $riwayat) {
                continue;
            }

            $label = self::BARIS[$riwayat->jabatan->kode];
            $kolom = match ($p->statusKepegawaian->kode) {
                'pns' => 'pns_'.$riwayat->golongan->kode,
                'pppk_paruh_waktu' => 'pppk_paruh_waktu',
                default => 'pppk_'.$riwayat->golongan->kode,
            };

            foreach (['total', $kolom, 'pend_'.$p->tingkat_pendidikan, $p->l_p] as $kunci) {
                $baris[$label][$kunci] = ($baris[$label][$kunci] ?? 0) + 1;
            }
            $jumlah++;
        }

        return ['baris' => $baris, 'jumlah' => $jumlah];
    }

    private function barisAsn(array $data): array
    {
        return collect($data['kelompok'])->flatMap(fn ($k) => collect($k['baris'])->mapWithKeys(fn ($b) => [$b['label'] => $b['nilai']]))->all();
    }
}
