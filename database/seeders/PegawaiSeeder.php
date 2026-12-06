<?php

namespace Database\Seeders;

use App\Models\Pegawai;
use App\Models\RefGolongan;
use App\Models\RefJabatan;
use App\Models\RefStatusKepegawaian;
use App\Models\RiwayatJabatan;
use App\Models\Sekolah;
use Illuminate\Database\Seeder;

/**
 * Data pegawai contoh (nama & NIP seluruhnya dummy) untuk menguji CRUD
 * pegawai + riwayat jabatan, termasuk kasus Plt Kepala Sekolah di 2 sekolah.
 */
class PegawaiSeeder extends Seeder
{
    private array $golongan = [];

    private array $jabatan = [];

    private int $statusPns;

    private int $statusPppk;

    private int $statusPppkPw;

    private int $statusNonAsn;

    public function run(): void
    {
        $sekolah = Sekolah::orderBy('id')->take(5)->get()->values();
        if ($sekolah->count() < 5) {
            return;
        }

        $this->golongan = RefGolongan::pluck('id', 'kode')->all();
        $this->jabatan = RefJabatan::pluck('id', 'kode')->all();
        $this->statusPns = RefStatusKepegawaian::where('kode', 'pns')->firstOrFail()->id;
        $this->statusPppk = RefStatusKepegawaian::where('kode', 'pppk')->firstOrFail()->id;
        $this->statusPppkPw = RefStatusKepegawaian::where('kode', 'pppk_paruh_waktu')->firstOrFail()->id;
        $this->statusNonAsn = RefStatusKepegawaian::where('kode', 'non_asn')->firstOrFail()->id;

        $nip = 198000000000000000;

        // Sekolah 1: KS definitif + guru + penjaga.
        $ks1 = $this->buatPegawai(++$nip, 'Siti Rahma, S.Pd', 'P', $this->statusPns, 'S1');
        $this->buatRiwayat($ks1, 'sekolah', $sekolah[0]->id, 'KS', 'IV/a', false);
        $this->buatRiwayat($this->buatPegawai(++$nip, 'Agus Prasetyo, S.Pd.SD', 'L', $this->statusPns, 'S1'), 'sekolah', $sekolah[0]->id, 'GK', 'III/b');
        $this->buatRiwayat($this->buatPegawai(++$nip, 'Dewi Lestari, S.Pd', 'P', $this->statusPns, 'S1'), 'sekolah', $sekolah[0]->id, 'GK', 'III/a');
        $this->buatRiwayat($this->buatPegawai(++$nip, 'Muhammad Fauzi, S.Pd.I', 'L', $this->statusPns, 'S1'), 'sekolah', $sekolah[0]->id, 'GPAI', 'III/c');
        $this->buatRiwayat($this->buatPegawai(null, 'Karsono', 'L', $this->statusNonAsn, 'SMA'), 'sekolah', $sekolah[0]->id, 'PNJ', null);

        // Sekolah 2: KS definitif + guru + PPPK.
        $this->buatRiwayat($this->buatPegawai(++$nip, 'Bambang Wijaya, S.Pd', 'L', $this->statusPns, 'S1'), 'sekolah', $sekolah[1]->id, 'KS', 'III/d');
        $this->buatRiwayat($this->buatPegawai(++$nip, 'Rina Marlina, S.Pd.SD', 'P', $this->statusPns, 'S1'), 'sekolah', $sekolah[1]->id, 'GK', 'III/b');
        $this->buatRiwayat($this->buatPegawai(++$nip, 'Hendra Gunawan, S.Pd.SD', 'L', $this->statusPns, 'S1'), 'sekolah', $sekolah[1]->id, 'GK', 'II/d');
        $this->buatRiwayat($this->buatPegawai(++$nip, 'Lina Kurniawati, S.Pd', 'P', $this->statusPppk, 'S1'), 'sekolah', $sekolah[1]->id, 'PJOK', 'IX');

        // Sekolah 3 & 4: Plt Kepala Sekolah yang sama di 2 sekolah.
        $pltKs = $this->buatPegawai(++$nip, 'Dwi Hartono, S.Pd.SD', 'L', $this->statusPns, 'S1');
        $this->buatRiwayat($pltKs, 'sekolah', $sekolah[2]->id, 'KS', 'III/c', true);
        $this->buatRiwayat($pltKs, 'sekolah', $sekolah[3]->id, 'KS', 'III/c', true);

        $this->buatRiwayat($this->buatPegawai(++$nip, 'Wahyu Setiawan, S.Pd.SD', 'L', $this->statusPns, 'S1'), 'sekolah', $sekolah[2]->id, 'GK', 'III/a');
        $this->buatRiwayat($this->buatPegawai(++$nip, 'Yuni Astuti, S.Pd', 'P', $this->statusPns, 'S1'), 'sekolah', $sekolah[2]->id, 'GK', 'II/c');
        $this->buatRiwayat($this->buatPegawai(null, 'Slamet Riyadi', 'L', $this->statusNonAsn, 'SMA'), 'sekolah', $sekolah[2]->id, 'TDK', null);

        $this->buatRiwayat($this->buatPegawai(++$nip, 'Indah Permatasari, S.Pd.SD', 'P', $this->statusPns, 'S1'), 'sekolah', $sekolah[3]->id, 'GK', 'III/b');
        $this->buatRiwayat($this->buatPegawai(++$nip, 'Yusuf Maulana, S.Pd', 'L', $this->statusPns, 'S1'), 'sekolah', $sekolah[3]->id, 'GK', 'III/a');
        $this->buatRiwayat($this->buatPegawai(null, 'Paimin', 'L', $this->statusNonAsn, 'SMA'), 'sekolah', $sekolah[3]->id, 'PNJ', null);

        // Sekolah 5: guru PPPK paruh waktu.
        $this->buatRiwayat($this->buatPegawai(++$nip, 'Ayu Wulandari, S.Pd', 'P', $this->statusPppkPw, 'S1'), 'sekolah', $sekolah[4]->id, 'GK', 'V');

        // Pegawai kantor Korwil.
        $this->buatRiwayat($this->buatPegawai(++$nip, 'Hartati, S.Pd, M.Pd', 'P', $this->statusPns, 'S2'), 'korwil', null, 'KORWILCAM', 'IV/b');
        $this->buatRiwayat($this->buatPegawai(++$nip, 'Sugeng Riyanto, S.Pd', 'L', $this->statusPns, 'S1'), 'korwil', null, 'PENGSD', 'IV/a');
        $this->buatRiwayat($this->buatPegawai(null, 'Warsito', 'L', $this->statusNonAsn, 'SMA'), 'korwil', null, 'STAF', null);

        // Tambahan dummy sekitar 180 pegawai tersebar di 20 SD, komposisi
        // jabatan & golongan mengikuti proporsi data asli (lihat
        // docs/konteks-wawancara.md: 181 ASN di SD dari total 187).
        $this->buatPegawaiTambahan(Sekolah::orderBy('id')->get()->values(), $nip);
    }

    private function buatPegawaiTambahan($semuaSekolah, int $nip): void
    {
        $namaDepanL = ['Agus', 'Budi', 'Joko', 'Slamet', 'Hadi', 'Eko', 'Bambang', 'Sutrisno', 'Wahyu', 'Teguh', 'Hendra', 'Supriyadi', 'Yusuf', 'Dedi', 'Rudi', 'Fajar', 'Arief', 'Heru', 'Nanang', 'Sugiarto'];
        $namaDepanP = ['Siti', 'Dewi', 'Sri', 'Ani', 'Rina', 'Yuni', 'Wati', 'Indah', 'Nur', 'Endang', 'Titik', 'Umi', 'Fitri', 'Diah', 'Kartika', 'Ratna', 'Puji', 'Tutik', 'Dwi', 'Lestari'];
        $namaBelakang = ['Setiawan', 'Wijaya', 'Kurniawan', 'Prasetyo', 'Susanto', 'Handayani', 'Lestari', 'Pratama', 'Wahyuni', 'Astuti', 'Mulyani', 'Nugroho', 'Saputra', 'Rahayu', 'Hidayat', 'Purnomo', 'Wulandari', 'Kusuma', 'Santoso', 'Marlina'];
        $golonganGuruPns = ['II/a', 'II/b', 'II/c', 'II/d', 'III/a', 'III/b', 'III/c', 'III/d', 'IV/a'];
        $golonganPppk = ['I', 'V', 'IX'];

        $namaAcak = function (string $lp) use ($namaDepanL, $namaDepanP, $namaBelakang) {
            $depan = $lp === 'L' ? $namaDepanL[array_rand($namaDepanL)] : $namaDepanP[array_rand($namaDepanP)];
            $belakang = $namaBelakang[array_rand($namaBelakang)];

            return "{$depan} {$belakang}, S.Pd.SD";
        };

        foreach ($semuaSekolah as $i => $sekolahSatu) {
            // 4 sekolah pertama sudah punya KS dari data kurasi di atas.
            if ($i >= 4) {
                $lp = random_int(0, 1) ? 'L' : 'P';
                $nip++;
                $this->buatRiwayat(
                    $this->buatPegawaiBaru($nip, $namaAcak($lp), $lp, $this->statusPns, 'S1'),
                    'sekolah', $sekolahSatu->id, 'KS', $golonganGuruPns[array_rand($golonganGuruPns)]
                );
            }

            foreach (range(1, random_int(3, 5)) as $ignore) {
                $lp = random_int(0, 1) ? 'L' : 'P';
                $nip++;
                $acakStatus = random_int(1, 100);
                [$statusId, $golongan] = match (true) {
                    $acakStatus <= 80 => [$this->statusPns, $golonganGuruPns[array_rand($golonganGuruPns)]],
                    $acakStatus <= 95 => [$this->statusPppk, $golonganPppk[array_rand($golonganPppk)]],
                    default => [$this->statusPppkPw, $golonganPppk[array_rand($golonganPppk)]],
                };
                $this->buatRiwayat(
                    $this->buatPegawaiBaru($nip, $namaAcak($lp), $lp, $statusId, 'S1'),
                    'sekolah', $sekolahSatu->id, 'GK', $golongan
                );
            }

            if (random_int(1, 100) <= 90) {
                $lp = random_int(0, 1) ? 'L' : 'P';
                $nip++;
                $this->buatRiwayat(
                    $this->buatPegawaiBaru($nip, $namaAcak($lp), $lp, $this->statusPns, 'S1'),
                    'sekolah', $sekolahSatu->id, 'GPAI', $golonganGuruPns[array_rand($golonganGuruPns)]
                );
            }

            if (random_int(1, 100) <= 35) {
                $lp = random_int(0, 1) ? 'L' : 'P';
                $nip++;
                $this->buatRiwayat(
                    $this->buatPegawaiBaru($nip, $namaAcak($lp), $lp, $this->statusPns, 'S1'),
                    'sekolah', $sekolahSatu->id, 'PJOK', $golonganGuruPns[array_rand($golonganGuruPns)]
                );
            }

            if (random_int(1, 100) <= 10) {
                $lp = random_int(0, 1) ? 'L' : 'P';
                $nip++;
                $this->buatRiwayat(
                    $this->buatPegawaiBaru($nip, $namaAcak($lp), $lp, $this->statusPns, 'S1'),
                    'sekolah', $sekolahSatu->id, 'GPAK', $golonganGuruPns[array_rand($golonganGuruPns)]
                );
            }

            if (random_int(1, 100) <= 55) {
                $lp = random_int(0, 1) ? 'L' : 'P';
                $iniPns = random_int(1, 100) <= 40;
                $nip = $iniPns ? $nip + 1 : $nip;
                $this->buatRiwayat(
                    $this->buatPegawaiBaru(
                        $iniPns ? $nip : null,
                        $namaAcak($lp),
                        $lp,
                        $iniPns ? $this->statusPns : $this->statusNonAsn,
                        'SMA'
                    ),
                    'sekolah', $sekolahSatu->id, 'TDK', $iniPns ? 'I/d' : null
                );
            }

            if (random_int(1, 100) <= 70) {
                $lp = random_int(0, 1) ? 'L' : 'P';
                $this->buatRiwayat(
                    $this->buatPegawaiBaru(null, $namaAcak($lp), $lp, $this->statusNonAsn, 'SMA'),
                    'sekolah', $sekolahSatu->id, 'PNJ', null
                );
            }
        }
    }

    private function buatPegawai(?int $nip, string $nama, string $lp, int $statusId, string $tingkatPendidikan): Pegawai
    {
        return Pegawai::firstOrCreate(
            ['nama' => $nama],
            [
                'nip' => $nip,
                'nuptk' => null,
                'l_p' => $lp,
                'agama' => 'Islam',
                'tempat_lahir' => 'Pati',
                'tanggal_lahir' => '1985-01-01',
                'tingkat_pendidikan' => $tingkatPendidikan,
                'jurusan_gelar' => null,
                'tahun_ijazah' => 2008,
                'status_kepegawaian_id' => $statusId,
                'mulai_bekerja_pertama' => '2010-01-01',
                'is_aktif' => true,
            ]
        );
    }

    /**
     * Dipakai untuk data tambahan hasil generate acak: selalu bikin baris
     * baru (nama acak bisa kebetulan sama antar orang, beda dengan NIP/ID).
     */
    private function buatPegawaiBaru(?int $nip, string $nama, string $lp, int $statusId, string $tingkatPendidikan): Pegawai
    {
        return Pegawai::create([
            'nip' => $nip,
            'nuptk' => null,
            'nama' => $nama,
            'l_p' => $lp,
            'agama' => 'Islam',
            'tempat_lahir' => 'Pati',
            'tanggal_lahir' => '1985-01-01',
            'tingkat_pendidikan' => $tingkatPendidikan,
            'jurusan_gelar' => null,
            'tahun_ijazah' => 2008,
            'status_kepegawaian_id' => $statusId,
            'mulai_bekerja_pertama' => '2010-01-01',
            'is_aktif' => true,
        ]);
    }

    private function buatRiwayat(
        Pegawai $pegawai,
        string $unit,
        ?int $sekolahId,
        string $kodeJabatan,
        ?string $kodeGolongan,
        bool $isPlt = false,
    ): void {
        RiwayatJabatan::firstOrCreate(
            [
                'pegawai_id' => $pegawai->id,
                'unit' => $unit,
                'sekolah_id' => $sekolahId,
                'jabatan_id' => $this->jabatan[$kodeJabatan],
            ],
            [
                'golongan_id' => $kodeGolongan ? ($this->golongan[$kodeGolongan] ?? null) : null,
                'tmt_golongan' => '2022-04-01',
                'nomor_sk' => '800/'.random_int(100, 999).'/2022',
                'tanggal_sk' => '2022-04-01',
                'is_plt' => $isPlt,
                'is_aktif' => true,
            ]
        );
    }
}
