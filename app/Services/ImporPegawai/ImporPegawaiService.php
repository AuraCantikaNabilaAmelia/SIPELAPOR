<?php

namespace App\Services\ImporPegawai;

use App\Models\Pegawai;
use App\Models\RefGolongan;
use App\Models\RefJabatan;
use App\Models\RefStatusKepegawaian;
use App\Models\RiwayatJabatan;
use App\Models\Sekolah;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Validasi & simpan hasil impor Excel data pegawai.
 * Urutan kolom tetap (lihat TemplatePegawaiExport): 0 NPSN, 1 NIP, 2 NUPTK,
 * 3 Nama, 4 L/P, 5 Agama, 6 Tempat Lahir, 7 Tanggal Lahir, 8 Tingkat
 * Pendidikan, 9 Jurusan/Gelar, 10 Tahun Ijazah, 11 Status Kepegawaian,
 * 12 Jabatan, 13 Golongan, 14 TMT Golongan, 15 Nomor SK, 16 Tanggal SK,
 * 17 Mulai Bekerja Pertama.
 */
class ImporPegawaiService
{
    private const TINGKAT_PENDIDIKAN = ['SD', 'SMP', 'SMA', 'D1', 'D2', 'D3', 'S1', 'S2', 'S3'];

    /** @var array<string, int> npsn => sekolah_id */
    private array $sekolah;

    /** @var array<string, int> nama jabatan (huruf kecil) => jabatan_id */
    private array $jabatan;

    /** @var array<string, int> kode golongan (huruf besar) => golongan_id */
    private array $golongan;

    /** @var array<string, int> nama status (huruf kecil) => status_id */
    private array $status;

    public function __construct()
    {
        $this->sekolah = Sekolah::pluck('id', 'npsn')->all();
        $this->jabatan = RefJabatan::where('kategori', 'sekolah')
            ->get()->mapWithKeys(fn ($j) => [mb_strtolower($j->nama) => $j->id])->all();
        // Kode golongan di database sudah dalam format yang sama dengan
        // keluaran Normalisasi::golongan() ("III/a", "IX", dst), jadi tidak
        // perlu diubah lagi di sini.
        $this->golongan = RefGolongan::pluck('id', 'kode')->all();
        $this->status = RefStatusKepegawaian::pluck('id', 'nama')
            ->mapWithKeys(fn ($id, $nama) => [mb_strtolower($nama) => $id])->all();
    }

    /**
     * @param  array<int, array>  $barisMentah  daftar baris (tanpa header), tiap baris array 18 kolom
     * @return array<int, array>
     */
    public function pratinjau(array $barisMentah): array
    {
        $hasil = [];
        $nipDalamBerkas = [];

        foreach ($barisMentah as $i => $baris) {
            $nomorBaris = $i + 2; // baris 1 = header
            $satu = $this->validasiSatuBaris($baris, $nomorBaris, $nipDalamBerkas);

            if ($satu['nip']) {
                $nipDalamBerkas[$satu['nip']] = $nomorBaris;
            }

            $hasil[] = $satu;
        }

        return $hasil;
    }

    private function validasiSatuBaris(array $baris, int $nomorBaris, array $nipDalamBerkas): array
    {
        $catatan = [];
        $status = 'ok';

        $ambil = fn (int $kolom) => isset($baris[$kolom]) && trim((string) $baris[$kolom]) !== ''
            ? trim((string) $baris[$kolom]) : null;

        $npsn = $ambil(0);
        $nip = Normalisasi::nip($ambil(1));
        $nuptk = Normalisasi::nuptk($ambil(2));
        $nama = $ambil(3);
        $lp = $ambil(4) ? strtoupper($ambil(4)) : null;
        $agama = $ambil(5);
        $tempatLahir = $ambil(6);
        $tanggalLahir = $this->tanggal($ambil(7));
        $tingkatPendidikan = $ambil(8) ? strtoupper($ambil(8)) : null;
        $jurusanGelar = $ambil(9);
        $tahunIjazah = $ambil(10);
        $namaStatus = $ambil(11);
        $namaJabatan = Normalisasi::jabatan($ambil(12));
        $kodeGolongan = Normalisasi::golongan($ambil(13));
        $tmtGolongan = $this->tanggal($ambil(14));
        $nomorSk = $ambil(15);
        $tanggalSk = $this->tanggal($ambil(16));
        $mulaiBekerja = $this->tanggal($ambil(17));

        $sekolahId = $npsn ? ($this->sekolah[$npsn] ?? null) : null;
        if (! $npsn) {
            $catatan[] = 'NPSN sekolah wajib diisi.';
            $status = 'error';
        } elseif (! $sekolahId) {
            $catatan[] = "Sekolah dengan NPSN {$npsn} tidak ditemukan.";
            $status = 'error';
        }

        if (! $nama) {
            $catatan[] = 'Nama wajib diisi.';
            $status = 'error';
        }

        if (! in_array($lp, ['L', 'P'], true)) {
            $catatan[] = 'L/P harus diisi "L" atau "P".';
            $status = 'error';
        }

        $statusId = $namaStatus ? ($this->status[mb_strtolower($namaStatus)] ?? null) : null;
        if (! $namaStatus) {
            $catatan[] = 'Status kepegawaian wajib diisi.';
            $status = 'error';
        } elseif (! $statusId) {
            $catatan[] = "Status kepegawaian \"{$namaStatus}\" tidak dikenali.";
            $status = 'error';
        }

        $jabatanId = $namaJabatan ? ($this->jabatan[mb_strtolower($namaJabatan)] ?? null) : null;
        if (! $namaJabatan) {
            $catatan[] = 'Jabatan wajib diisi.';
            $status = 'error';
        } elseif (! $jabatanId) {
            $catatan[] = "Jabatan \"{$namaJabatan}\" tidak dikenali.";
            $status = 'error';
        }

        $golonganId = null;
        if ($kodeGolongan) {
            $golonganId = $this->golongan[$kodeGolongan] ?? null;
            if (! $golonganId) {
                $catatan[] = "Golongan \"{$kodeGolongan}\" tidak dikenali.";
                $status = 'error';
            }
        }

        if ($tingkatPendidikan && ! in_array($tingkatPendidikan, self::TINGKAT_PENDIDIKAN, true)) {
            $catatan[] = "Tingkat pendidikan \"{$tingkatPendidikan}\" tidak dikenali.";
            $status = 'error';
        }

        if ($nip) {
            if (strlen($nip) !== 18) {
                $catatan[] = 'NIP setelah dirapikan harus 18 digit.';
                $status = 'error';
            } elseif (isset($nipDalamBerkas[$nip])) {
                $catatan[] = "NIP sama dengan baris {$nipDalamBerkas[$nip]} dalam berkas ini.";
                $status = 'error';
            } elseif (Pegawai::where('nip', $nip)->exists()) {
                $catatan[] = 'NIP sudah terdaftar di data pegawai.';
                $status = 'error';
            }
        }

        if ($nuptk && strlen($nuptk) !== 16) {
            $catatan[] = 'NUPTK bukan 16 digit, mohon dicek kembali.';
            if ($status !== 'error') {
                $status = 'peringatan';
            }
        }

        return [
            'baris' => $nomorBaris,
            'npsn' => $npsn,
            'nip' => $nip,
            'nuptk' => $nuptk,
            'nama' => $nama,
            'l_p' => $lp,
            'agama' => $agama,
            'tempat_lahir' => $tempatLahir,
            'tanggal_lahir' => $tanggalLahir,
            'tingkat_pendidikan' => $tingkatPendidikan,
            'jurusan_gelar' => $jurusanGelar,
            'tahun_ijazah' => $tahunIjazah,
            'nama_status' => $namaStatus,
            'nama_jabatan' => $namaJabatan,
            'kode_golongan' => $kodeGolongan,
            'tmt_golongan' => $tmtGolongan,
            'nomor_sk' => $nomorSk,
            'tanggal_sk' => $tanggalSk,
            'mulai_bekerja_pertama' => $mulaiBekerja,
            'sekolah_id' => $sekolahId,
            'jabatan_id' => $jabatanId,
            'golongan_id' => $golonganId,
            'status_kepegawaian_id' => $statusId,
            'status' => $status,
            'catatan' => $catatan,
        ];
    }

    /**
     * Simpan baris yang tidak berstatus "error" (ok & peringatan).
     *
     * @param  array<int, array>  $hasilValidasi
     * @return array{disimpan: int, dilewati: int}
     */
    public function simpan(array $hasilValidasi): array
    {
        $disimpan = 0;
        $dilewati = 0;

        foreach ($hasilValidasi as $baris) {
            if ($baris['status'] === 'error') {
                $dilewati++;

                continue;
            }

            DB::transaction(function () use ($baris) {
                $pegawai = Pegawai::create([
                    'nip' => $baris['nip'],
                    'nuptk' => $baris['nuptk'],
                    'nama' => $baris['nama'],
                    'l_p' => $baris['l_p'],
                    'agama' => $baris['agama'],
                    'tempat_lahir' => $baris['tempat_lahir'],
                    'tanggal_lahir' => $baris['tanggal_lahir'],
                    'tingkat_pendidikan' => $baris['tingkat_pendidikan'],
                    'jurusan_gelar' => $baris['jurusan_gelar'],
                    'tahun_ijazah' => $baris['tahun_ijazah'],
                    'status_kepegawaian_id' => $baris['status_kepegawaian_id'],
                    'mulai_bekerja_pertama' => $baris['mulai_bekerja_pertama'],
                ]);

                RiwayatJabatan::create([
                    'pegawai_id' => $pegawai->id,
                    'unit' => 'sekolah',
                    'sekolah_id' => $baris['sekolah_id'],
                    'jabatan_id' => $baris['jabatan_id'],
                    'golongan_id' => $baris['golongan_id'],
                    'tmt_golongan' => $baris['tmt_golongan'],
                    'nomor_sk' => $baris['nomor_sk'],
                    'tanggal_sk' => $baris['tanggal_sk'],
                    'is_plt' => false,
                    'is_aktif' => true,
                ]);
            });

            $disimpan++;
        }

        return ['disimpan' => $disimpan, 'dilewati' => $dilewati];
    }

    private function tanggal(?string $nilai): ?string
    {
        if (! $nilai) {
            return null;
        }

        if (is_numeric($nilai)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $nilai)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        foreach (['d-m-Y', 'd/m/Y', 'Y-m-d'] as $format) {
            try {
                return Carbon::createFromFormat($format, $nilai)?->format('Y-m-d');
            } catch (\Throwable) {
                continue;
            }
        }

        try {
            return Carbon::parse($nilai)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
