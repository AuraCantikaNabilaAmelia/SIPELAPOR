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

        mt_srand(2026);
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

    /**
     * Pegawai dummy tambahan dengan sebaran mengikuti angka agregat Rekap ASN
     * asli (± 28% PNS terkumpul di III/b–III/c, ± 72% PPPK mayoritas IX, tendik
     * & penjaga PPPK paruh waktu; golongan II sedikit, golongan I hampir nihil).
     * Acak memakai seed tetap (mt_srand di run) supaya data demo sama setiap seed ulang.
     */
    private function buatPegawaiTambahan($semuaSekolah, int $nip): void
    {
        $namaDepanL = ['Agus', 'Budi', 'Joko', 'Slamet', 'Hadi', 'Eko', 'Bambang', 'Sutrisno', 'Wahyu', 'Teguh', 'Hendra', 'Supriyadi', 'Yusuf', 'Dedi', 'Rudi', 'Fajar', 'Arief', 'Heru', 'Nanang', 'Sugiarto'];
        $namaDepanP = ['Siti', 'Dewi', 'Sri', 'Ani', 'Rina', 'Yuni', 'Wati', 'Indah', 'Nur', 'Endang', 'Titik', 'Umi', 'Fitri', 'Diah', 'Kartika', 'Ratna', 'Puji', 'Tutik', 'Dwi', 'Lestari'];
        $namaBelakang = ['Setiawan', 'Wijaya', 'Kurniawan', 'Prasetyo', 'Susanto', 'Handayani', 'Lestari', 'Pratama', 'Wahyuni', 'Astuti', 'Mulyani', 'Nugroho', 'Saputra', 'Rahayu', 'Hidayat', 'Purnomo', 'Wulandari', 'Kusuma', 'Santoso', 'Marlina'];

        $golKs = ['III/b' => 15, 'III/c' => 40, 'III/d' => 15, 'IV/a' => 15, 'IV/b' => 15];
        $golGuruPns = ['II/d' => 3, 'III/a' => 12, 'III/b' => 35, 'III/c' => 28, 'III/d' => 10, 'IV/a' => 7, 'IV/b' => 5];
        $golPppk = ['IX' => 97, 'V' => 2, 'I' => 1];

        $acak = fn (array $daftar) => $daftar[mt_rand(0, count($daftar) - 1)];
        $peluang = fn (int $persen) => mt_rand(1, 100) <= $persen;
        $tambah = function (string $jabatan, int $sekolahId, string $status, ?string $golongan, string $pendidikan = 'S1') use (&$nip, $acak, $namaDepanL, $namaDepanP, $namaBelakang) {
            $lp = mt_rand(0, 1) ? 'L' : 'P';
            $nama = ($lp === 'L' ? $acak($namaDepanL) : $acak($namaDepanP)).' '.$acak($namaBelakang).($pendidikan === 'S1' ? ', S.Pd.SD' : '');
            $statusId = ['pns' => $this->statusPns, 'pppk' => $this->statusPppk, 'pppk_pw' => $this->statusPppkPw, 'non_asn' => $this->statusNonAsn][$status];

            $this->buatRiwayat(
                $this->buatPegawaiBaru($status === 'non_asn' ? null : ++$nip, $nama, $lp, $statusId, $pendidikan),
                'sekolah', $sekolahId, $jabatan, $golongan
            );
        };
        // Guru: PNS dengan golongan PNS, PPPK penuh/paruh waktu dengan golongan PPPK.
        $guru = function (string $jabatan, int $sekolahId, int $persenPns, int $persenPw = 0) use ($tambah, $golGuruPns, $golPppk) {
            $acakStatus = mt_rand(1, 100);
            match (true) {
                $acakStatus <= $persenPns => $tambah($jabatan, $sekolahId, 'pns', $this->pilihBerbobot($golGuruPns)),
                $acakStatus <= $persenPns + $persenPw => $tambah($jabatan, $sekolahId, 'pppk_pw', 'IX'),
                default => $tambah($jabatan, $sekolahId, 'pppk', $this->pilihBerbobot($golPppk)),
            };
        };

        foreach ($semuaSekolah as $i => $sekolahSatu) {
            $id = $sekolahSatu->id;

            // 4 sekolah pertama sudah punya KS dari data kurasi di atas.
            if ($i >= 4) {
                $tambah('KS', $id, 'pns', $this->pilihBerbobot($golKs));
            }

            foreach (range(1, mt_rand(4, 6)) as $ignore) {
                $guru('GK', $id, persenPns: 28, persenPw: 6);
            }
            if ($peluang(90)) {
                $guru('GPAI', $id, persenPns: 25);
            }
            if ($peluang(35)) {
                $guru('PJOK', $id, persenPns: 20);
            }
            if ($peluang(8)) {
                $guru('GPAK', $id, persenPns: 30);
            }
            if ($peluang(5)) {
                $guru('GPAB', $id, persenPns: 0);
            }

            if ($peluang(55)) {
                match ($this->pilihBerbobot(['pppk_pw' => 70, 'non_asn' => 25, 'pns' => 5])) {
                    'pppk_pw' => $tambah('TDK', $id, 'pppk_pw', 'V', 'SMA'),
                    'non_asn' => $tambah('TDK', $id, 'non_asn', null, 'SMA'),
                    'pns' => $tambah('TDK', $id, 'pns', 'II/b', 'SMA'),
                };
            }
            if ($peluang(70)) {
                $status = $this->pilihBerbobot(['pppk_pw' => 65, 'pppk' => 10, 'non_asn' => 25]);
                $tambah('PNJ', $id, $status, $status === 'non_asn' ? null : 'V', 'SMA');
            }
        }
    }

    /**
     * @param  array<string, int>  $bobot  nilai => bobot
     */
    private function pilihBerbobot(array $bobot): string
    {
        $titik = mt_rand(1, array_sum($bobot));
        foreach ($bobot as $nilai => $b) {
            if (($titik -= $b) <= 0) {
                return (string) $nilai;
            }
        }

        return (string) array_key_last($bobot);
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
                'nomor_sk' => '800/'.mt_rand(100, 999).'/2022',
                'tanggal_sk' => '2022-04-01',
                'is_plt' => $isPlt,
                'is_aktif' => true,
            ]
        );
    }
}
