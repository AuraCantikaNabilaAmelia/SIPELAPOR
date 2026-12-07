<?php

namespace App\Exports\Mekanisme;

class RekapAsnSheet extends SheetMekanisme
{
    public function title(): string
    {
        return '3. REKAP ASN';
    }

    protected function susun(): void
    {
        $data = $this->penyaji->rekapAsn($this->rekap, true);
        $golongan = config('mekanisme.golongan_pns');
        $pendidikan = $data['kolomPendidikan'];

        // Urutan kunci nilai = urutan kolom C dst. di format asli.
        $kunci = ['total'];
        foreach ($golongan as $kelompok => $daftar) {
            $kunci[] = "pns_{$kelompok}_jml";
            foreach ($daftar as $kode) {
                $kunci[] = "pns_{$kode}";
            }
        }
        array_push($kunci, 'cpns_jml', 'cpns_III/a', 'cpns_III/b', 'pppk_jml', 'pppk_I', 'pppk_V', 'pppk_IX', 'pppk_paruh_waktu');
        foreach ($pendidikan as $p) {
            $kunci[] = "pend_{$p}";
        }
        array_push($kunci, 'L', 'P');
        $this->jumlahKolom = 2 + count($kunci);
        $akhir = $this->kolom($this->jumlahKolom);

        $this->tambah();
        $this->tambah([config('mekanisme.instansi.dinas')]);
        $this->tambah([config('mekanisme.instansi.korwil')]);
        $this->tambah(['Keadaan: '.$this->bulanTahun()]);
        foreach ([2, 3, 4] as $r) {
            $this->gabungkan("A{$r}:{$akhir}{$r}");
        }
        $this->tambah();

        $posisi = fn (string $k) => array_search($k, $kunci, true) + 3; // indeks kolom 1-based
        $mulaiPend = $posisi('pend_'.$pendidikan[0]);

        $b6 = $this->tambah($this->isi([
            2 => 'Unit', 3 => 'Jumlah', 4 => 'Pegawai Negeri',
            $posisi('cpns_III/a') => 'CPNS', $posisi('pppk_I') => 'PPPK', $mulaiPend => 'Tingkat Pendidikan', $posisi('L') => 'Jenis',
        ]));
        $baris7 = [1 => 'No', 2 => 'Organisasi', 3 => '(Gol. I+II+III+IV+CPNS+PPPK)', $posisi('cpns_jml') => 'Jml', $posisi('cpns_III/a') => 'Gol.III',
            $posisi('pppk_jml') => 'Jml', $posisi('pppk_I') => 'I', $posisi('pppk_V') => 'V', $posisi('pppk_IX') => 'IX', $posisi('pppk_paruh_waktu') => 'PARUH WAKTU',
            $posisi('L') => 'Kelamin'];
        $baris8 = [$posisi('cpns_III/a') => 'a', $posisi('cpns_III/b') => 'b', $posisi('L') => 'L', $posisi('P') => 'P'];
        foreach ($golongan as $kelompok => $daftar) {
            $baris7[$posisi("pns_{$kelompok}_jml")] = 'Jml';
            $baris7[$posisi("pns_{$daftar[0]}")] = "Gol. {$kelompok}";
            foreach ($daftar as $kode) {
                $baris8[$posisi("pns_{$kode}")] = substr($kode, strpos($kode, '/') + 1);
            }
            $this->gabungkan($this->kolom($posisi("pns_{$daftar[0]}")).'7:'.$this->kolom($posisi('pns_'.end($daftar))).'7');
        }
        foreach ($pendidikan as $p) {
            $baris7[$posisi("pend_{$p}")] = $p;
        }
        $this->tambah($this->isi($baris7));
        $b8 = $this->tambah($this->isi($baris8));
        $b9 = $this->tambah(range(1, $this->jumlahKolom));

        $this->gabungkan('D'.$b6.':'.$this->kolom($posisi('pns_IV/e')).$b6);
        $this->gabungkan($this->kolom($posisi('cpns_III/a')).$b6.':'.$this->kolom($posisi('cpns_III/b')).$b6);
        $this->gabungkan($this->kolom($posisi('pppk_I')).$b6.':'.$this->kolom($posisi('pppk_paruh_waktu')).$b6);
        $this->gabungkan($this->kolom($mulaiPend).$b6.':'.$this->kolom($posisi('pend_'.end($pendidikan))).$b6);
        $this->gabungkan($this->kolom($posisi('L')).$b6.':'.$akhir.$b6);
        $this->gabungkan($this->kolom($posisi('cpns_III/a')).'7:'.$this->kolom($posisi('cpns_III/b')).'7');
        $this->gabungkan($this->kolom($posisi('L')).'7:'.$akhir.'7');
        $this->rentangKepala = "A{$b6}:{$akhir}{$b9}";

        $nilai = fn (array $n) => array_map(
            fn ($k) => $k === 'total' || str_ends_with($k, '_jml') ? ($n[$k] ?? 0) : (($n[$k] ?? 0) ?: ''),
            $kunci
        );

        $terakhir = $b9;
        foreach ($data['kelompok'] as $kelompok) {
            if ($kelompok['judul']) {
                $this->tambah([$kelompok['nomor'], $kelompok['judul']]);
            }
            foreach ($kelompok['baris'] as $i => $baris) {
                $nomor = ! $kelompok['judul'] && $i === 0 ? $kelompok['nomor'] : '';
                $terakhir = $this->tambah(array_merge([$nomor, $baris['label']], $nilai($baris['nilai'])));
            }
            if ($kelompok['jumlah']) {
                $terakhir = $this->tambah(array_merge(['', 'JUMLAH :'], $nilai($kelompok['jumlah'])));
            }
        }
        $terakhir = $this->tambah(array_merge(['', 'JUMLAH  :'], $nilai($data['jumlahBawah'])));

        $this->rentangTabel = "A{$b6}:{$akhir}{$terakhir}";
        $this->lebar = ['A' => 4, 'B' => 18, 'C' => 8];

        $this->tandaTangan($this->kolom($posisi('cpns_III/a')), 'Korwilcam  Bidang Pendidikan', 'Kecamatan '.config('mekanisme.instansi.kecamatan'));
    }

    /**
     * Baris dengan isi pada indeks kolom 1-based.
     */
    private function isi(array $sel): array
    {
        $baris = array_fill(0, $this->jumlahKolom, '');
        foreach ($sel as $kolom => $teks) {
            $baris[$kolom - 1] = $teks;
        }

        return $baris;
    }
}
