<?php

namespace App\Exports\Mekanisme;

class ApelSheet extends SheetMekanisme
{
    public function title(): string
    {
        return '1. APEL (Khusus Korwil)';
    }

    protected function susun(): void
    {
        $apel = config('mekanisme.apel');
        $kolomApel = array_keys(array_merge(...array_values($apel)));
        $this->jumlahKolom = 5 + count($kolomApel);
        $akhir = $this->kolom($this->jumlahKolom);
        $this->barisJudul = 3;

        $this->tambah(['REKAPITULASI  KARYAWAN YANG TIDAK MENGIKUTI APEL  ATAU MASUK  KERJA']);
        $this->tambah(['UNIT KERJA    : '.config('mekanisme.instansi.unit_kerja')]);
        $this->tambah(['KEADAAN :  BULAN '.$this->bulanTahun()]);
        foreach ([1, 2, 3] as $r) {
            $this->gabungkan("A{$r}:{$akhir}{$r}");
        }
        $this->tambah();

        // Kolom F = awal "tidak masuk apel"; sisanya berurutan sesuai config.
        $mulaiKetApel = 6 + count($apel['tidak_apel']);
        $kolomKerja = $mulaiKetApel + count($apel['keterangan_apel']);
        $mulaiKetKerja = $kolomKerja + count($apel['tidak_masuk_kerja']);

        $kepala1 = ['NOMOR', 'NAMA', 'JENIS KELAMIN', '', 'JABATAN'];
        $kepala1[5] = 'TIDAK MASUK APEL';
        $kepala1[$mulaiKetApel - 1] = 'KETERANGAN';
        $kepala1[$kolomKerja - 1] = 'TIDAK';
        $kepala1[$mulaiKetKerja - 1] = 'KETERANGAN';
        $baris5 = $this->tambah($this->isiPenuh($kepala1));
        $baris6 = $this->tambah(array_merge(['', 'PANGKAT / GOL.', 'L', 'P', ''], array_values(array_merge(...array_values($apel)))));
        $this->tambah(range(1, $this->jumlahKolom));

        $this->gabungkan("A{$baris5}:A{$baris6}");
        $this->gabungkan("C{$baris5}:D{$baris5}");
        $this->gabungkan("E{$baris5}:E{$baris6}");
        $this->gabungkan('F'.$baris5.':'.$this->kolom($mulaiKetApel - 1).$baris5);
        $this->gabungkan($this->kolom($mulaiKetApel).$baris5.':'.$this->kolom($kolomKerja - 1).$baris5);
        $this->gabungkan($this->kolom($mulaiKetKerja).$baris5.':'.$akhir.$baris5);
        $this->rentangKepala = "A{$baris5}:{$akhir}".($baris6 + 1);

        $terakhir = $baris6 + 1;
        foreach ($this->penyaji->apel($this->rekap->periode) as $i => $pegawai) {
            $nilai = array_map(fn ($kolom) => ($pegawai['nilai'][$kolom] ?? 0) ?: '', $kolomApel);
            $this->tambah(array_merge([$i + 1, $pegawai['nama'], $pegawai['l_p'] === 'L' ? 'L' : '', $pegawai['l_p'] === 'P' ? 'P' : '', $pegawai['jabatan']], $nilai));
            $terakhir = $this->tambah(['', $pegawai['pangkat']]);
        }

        $this->rentangTabel = "A{$baris5}:{$akhir}{$terakhir}";
        $this->lebar = ['A' => 6, 'B' => 32, 'C' => 4, 'D' => 4, 'E' => 26];

        $this->tandaTangan($this->kolom($kolomKerja - 1),'Koordinator Wilayah Kecamatan', 'Bidang Pendidikan Kecamatan '.config('mekanisme.instansi.kecamatan'));
    }

    private function isiPenuh(array $isi): array
    {
        return array_replace(array_fill(0, $this->jumlahKolom, ''), $isi);
    }
}
