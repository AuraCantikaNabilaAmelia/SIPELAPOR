<?php

namespace App\Exports\Mekanisme;

use App\Services\Mekanisme\KolomMekanisme;

class PerkembanganSheet extends SheetMekanisme
{
    public function title(): string
    {
        return '4. PERKEMBANGAN';
    }

    protected function susun(): void
    {
        $data = $this->penyaji->perkembangan($this->rekap);
        $kolom = $data['kolom'];
        $jumlahPns = count(KolomMekanisme::golonganPns());
        $this->jumlahKolom = 5 + count($kolom) + 1;
        $akhir = $this->kolom($this->jumlahKolom);
        $this->barisJudul = 3;

        $periode = $this->rekap->periode;
        $bulan = $periode->label();
        $bulanLalu = $periode->periodeSebelumnya()?->label() ?? $bulan;

        $this->tambah(['LAPORAN PERKEMBANGAN JUMLAH ASN GURU']);
        $this->tambah(['INSTANSI    :   '.config('mekanisme.instansi.korwil')]);
        $this->tambah(['KEADAAN   :  '.$bulan]);
        foreach ([1, 2, 3] as $r) {
            $this->gabungkan("A{$r}:{$akhir}{$r}");
        }
        $this->tambah();

        $kepala = array_fill(0, $this->jumlahKolom, '');
        [$kepala[0], $kepala[1], $kepala[2], $kepala[3], $kepala[4], $kepala[5]] = ['NO', 'URAIAN', 'JML SELURUH', 'PERINCIAN', 'PERINCIAN', 'PNS GOLONGAN RUANG'];
        $kepala[5 + $jumlahPns] = 'PPPK';
        $kepala[$this->jumlahKolom - 1] = 'KET';
        $b5 = $this->tambah($kepala);
        $label = array_map(fn ($k) => $k === KolomMekanisme::PARUH_WAKTU ? 'PARUH WAKTU' : $k, $kolom);
        $b6 = $this->tambah(array_merge(['', '', 'CPNS / PNS /P3K FULL DAN PW', 'KOLOM 3', 'KOLOM 4'], $label, ['']));
        $this->gabungkan('F'.$b5.':'.$this->kolom(5 + $jumlahPns).$b5);
        $this->gabungkan($this->kolom(6 + $jumlahPns).$b5.':'.$this->kolom(5 + count($kolom)).$b5);
        $this->rentangKepala = "A{$b5}:{$akhir}{$b6}";

        $kosong = array_fill_keys($kolom, 0);
        $angka = fn (array $sel) => array_map(fn ($k) => $this->strip($sel[$k] ?? 0), $kolom);
        $baris = fn (string $no, string $uraian, ?int $jml, ?array $sel = null) => $this->tambah(array_merge(
            [$no, $uraian, $jml ?? ''],
            $sel === null ? [] : array_merge(['-', '-'], $angka($sel))
        ));

        // I. CPNS: tidak dibedakan dari PNS di sistem ini, jadi selalu 0.
        $cpns = config('mekanisme.perkembangan.cpns');
        $baris('A.', "Jumlah ASN baru menurut keadaan: Bulan {$bulanLalu}", 0);
        $baris('B.', 'Jumlah penambahan ASN baru dalam', null);
        $baris('', "Bulan : {$bulan} dikarenakan :", 0);
        foreach ($cpns['penambahan'] as $uraian) {
            $baris('', $uraian, 0, $kosong);
        }
        $baris('C.', 'Jumlah Pengurangan Calon ASN dalam', null);
        $baris('', "Bulan : {$bulan} dikarenakan :", 0);
        foreach ($cpns['pengurangan'] as $uraian) {
            $baris('', $uraian, 0, $kosong);
        }
        $baris('', 'Jumlah kekuatan (A+B)-C)', 0, $kosong);

        // II. ASN.
        $this->tambah(['II.']);
        $baris('A.', "Jumlah ASN menurut keadaan : {$bulanLalu} (KORWIL DAN SD)", $data['awal']['jml'], $data['awal']['sel']);
        $baris('B.', 'Jumlah Penambahan ASN dalam', null);
        $baris('', "Bulan : {$bulan}  dikarenakan :", $data['jumlahPenambahan']);
        foreach ($data['penambahan'] as $b) {
            $baris('', $b['uraian'], $b['jml'], $b['sel']);
        }
        $baris('C.', 'Jumlah Pengurangan  ASN dalam', null);
        $baris('', "Bulan :  {$bulan} dikarenakan :", $data['jumlahPengurangan']);
        foreach ($data['pengurangan'] as $b) {
            $baris('', $b['uraian'], $b['jml'], $b['sel']);
        }
        $baris('', 'Jumlah Kekurangan (A+B)-C)', $data['hitungan']['jml'], $data['hitungan']['sel']);
        $terakhir = $baris('', "ASN keadaan tanggal, {$bulan}", $data['akhir']['jml'], $data['akhir']['sel']);

        $this->rentangTabel = "A{$b5}:{$akhir}{$terakhir}";
        $this->lebar = ['A' => 5, 'B' => 46, 'C' => 12];

        $this->tandaTangan($this->kolom(14), 'Korwilcam  Bidang Pendidikan', 'Kecamatan '.config('mekanisme.instansi.kecamatan'));
    }
}
