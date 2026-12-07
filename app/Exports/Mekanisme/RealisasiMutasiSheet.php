<?php

namespace App\Exports\Mekanisme;

class RealisasiMutasiSheet extends SheetMekanisme
{
    public function title(): string
    {
        return '2. REALISASI MUTASI';
    }

    protected function susun(): void
    {
        $data = $this->penyaji->realisasiMutasi($this->rekap, true);
        $jumlahPns = count(\App\Services\Mekanisme\KolomMekanisme::golonganPns());
        $this->jumlahKolom = 3 + count($data['kolom']) + 1;
        $akhir = $this->kolom($this->jumlahKolom);

        $this->tambah(['LAPORAN REALISASI MUTASI PNS']);
        $this->tambah([config('mekanisme.instansi.kabupaten')]);
        $this->tambah(['INSTANSI : '.config('mekanisme.instansi.dinas')]);
        $this->tambah(['KEADAAN : BULAN '.str_replace(' ', ' TAHUN ', $this->bulanTahun())]);
        foreach ([1, 2, 3, 4] as $r) {
            $this->gabungkan("A{$r}:{$akhir}{$r}");
        }
        $this->tambah();

        $kepala = array_fill(0, $this->jumlahKolom, '');
        [$kepala[0], $kepala[1], $kepala[2], $kepala[3]] = ['NO', 'URAIAN UNSUR MUTASI', 'JUMLAH', 'GOLONGAN / RUANG'];
        $kepala[3 + $jumlahPns] = 'PPPK';
        $kepala[$this->jumlahKolom - 1] = 'KET.';
        $b6 = $this->tambah($kepala);
        $b7 = $this->tambah(array_merge(['', '', ''], $data['kolom'], ['']));
        $this->tambah(range(1, $this->jumlahKolom));

        foreach (['A', 'B', 'C', $akhir] as $k) {
            $this->gabungkan("{$k}{$b6}:{$k}{$b7}");
        }
        $this->gabungkan('D'.$b6.':'.$this->kolom(3 + $jumlahPns).$b6);
        if (count($data['kolom']) - $jumlahPns > 1) {
            $this->gabungkan($this->kolom(4 + $jumlahPns).$b6.':'.$this->kolom(3 + count($data['kolom'])).$b6);
        }
        $this->rentangKepala = "A{$b6}:{$akhir}".($b7 + 1);

        foreach ($data['baris'] as $baris) {
            $this->tambah(array_merge(
                [$baris['nomor'].'.', $baris['nama'], $baris['jumlah']],
                array_map(fn ($k) => $this->strip($baris['sel'][$k]), $data['kolom']),
                ['']
            ));
        }
        $terakhir = $this->tambah(array_merge(
            ['', 'J U M L A H', $data['total']['jumlah']],
            array_map(fn ($k) => $this->strip($data['total']['sel'][$k]), $data['kolom']),
            ['']
        ));

        $this->rentangTabel = "A{$b6}:{$akhir}{$terakhir}";
        $this->lebar = ['A' => 5, 'B' => 48, 'C' => 8];

        $this->tandaTangan($this->kolom(3 + $jumlahPns - 5), 'Koordinator Wilayah Kecamatan', 'Bidang Pendidikan Kecamatan '.config('mekanisme.instansi.kecamatan'));
    }
}
