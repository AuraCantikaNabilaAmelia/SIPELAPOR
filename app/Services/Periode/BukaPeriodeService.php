<?php

namespace App\Services\Periode;

use App\Models\LaporanAgamaSiswa;
use App\Models\LaporanBulanan;
use App\Models\LaporanInventaris;
use App\Models\LaporanPegawai;
use App\Models\LaporanPramuka;
use App\Models\LaporanSiswa;
use App\Models\Periode;
use App\Models\RefItemInventaris;
use App\Models\RiwayatJabatan;
use App\Models\Sekolah;
use Illuminate\Support\Facades\DB;

class BukaPeriodeService
{
    public const DAFTAR_GOLONGAN_PRAMUKA = ['siaga', 'penggalang', 'pembina'];

    /**
     * Buka periode baru dan buat draft laporan_bulanan untuk semua sekolah,
     * terisi otomatis dari periode sebelumnya (siswa, inventaris, pegawai aktif).
     */
    public function buka(int $bulan, int $tahun, string $tenggatSetor, ?int $dibukaOleh): Periode
    {
        return DB::transaction(function () use ($bulan, $tahun, $tenggatSetor, $dibukaOleh) {
            $periode = Periode::create([
                'bulan' => $bulan,
                'tahun' => $tahun,
                'tenggat_setor' => $tenggatSetor,
                'status' => 'dibuka',
                'dibuka_oleh' => $dibukaOleh,
            ]);

            $periodeSebelumnya = $periode->periodeSebelumnya();

            foreach (Sekolah::all() as $sekolah) {
                $this->buatLaporanUntukSekolah($sekolah, $periode, $periodeSebelumnya, $dibukaOleh);
            }

            return $periode;
        });
    }

    private function buatLaporanUntukSekolah(
        Sekolah $sekolah,
        Periode $periode,
        ?Periode $periodeSebelumnya,
        ?int $dibuatOleh,
    ): void {
        $laporan = LaporanBulanan::create([
            'sekolah_id' => $sekolah->id,
            'periode_id' => $periode->id,
            'status' => 'draft',
            'dibuat_oleh' => $dibuatOleh,
        ]);

        $laporanSebelumnya = $periodeSebelumnya
            ? LaporanBulanan::where('sekolah_id', $sekolah->id)
                ->where('periode_id', $periodeSebelumnya->id)
                ->first()
            : null;

        $this->isiSiswa($laporan, $laporanSebelumnya);
        $this->isiAgama($laporan);
        $this->isiPramuka($laporan);
        $this->isiInventaris($laporan, $laporanSebelumnya);
        $this->isiPegawai($sekolah, $laporan, $laporanSebelumnya);
    }

    private function isiSiswa(LaporanBulanan $laporan, ?LaporanBulanan $laporanSebelumnya): void
    {
        $siswaSebelumnya = $laporanSebelumnya
            ? LaporanSiswa::where('laporan_bulanan_id', $laporanSebelumnya->id)->get()->keyBy('kelas')
            : collect();

        for ($kelas = 1; $kelas <= 6; $kelas++) {
            $prev = $siswaSebelumnya->get($kelas);

            LaporanSiswa::create([
                'laporan_bulanan_id' => $laporan->id,
                'kelas' => $kelas,
                'akhir_lalu_l' => $prev->akhir_ini_l ?? 0,
                'akhir_lalu_p' => $prev->akhir_ini_p ?? 0,
                'akhir_lalu_terkunci' => $laporanSebelumnya !== null,
                'akhir_ini_l' => $prev->akhir_ini_l ?? 0,
                'akhir_ini_p' => $prev->akhir_ini_p ?? 0,
            ]);
        }
    }

    private function isiAgama(LaporanBulanan $laporan): void
    {
        for ($kelas = 1; $kelas <= 6; $kelas++) {
            foreach (LaporanAgamaSiswa::URUTAN_AGAMA as $agama) {
                LaporanAgamaSiswa::create([
                    'laporan_bulanan_id' => $laporan->id,
                    'kelas' => $kelas,
                    'agama' => $agama,
                ]);
            }
        }
    }

    private function isiPramuka(LaporanBulanan $laporan): void
    {
        foreach (self::DAFTAR_GOLONGAN_PRAMUKA as $golongan) {
            LaporanPramuka::create([
                'laporan_bulanan_id' => $laporan->id,
                'golongan' => $golongan,
            ]);
        }
    }

    private function isiInventaris(LaporanBulanan $laporan, ?LaporanBulanan $laporanSebelumnya): void
    {
        $inventarisSebelumnya = $laporanSebelumnya
            ? LaporanInventaris::where('laporan_bulanan_id', $laporanSebelumnya->id)->pluck('jumlah', 'item_id')
            : collect();

        foreach (RefItemInventaris::where('aktif', true)->orderBy('urutan')->get() as $item) {
            LaporanInventaris::create([
                'laporan_bulanan_id' => $laporan->id,
                'item_id' => $item->id,
                'jumlah' => $inventarisSebelumnya->get($item->id, 0),
            ]);
        }
    }

    private function isiPegawai(Sekolah $sekolah, LaporanBulanan $laporan, ?LaporanBulanan $laporanSebelumnya): void
    {
        $pegawaiSebelumnya = $laporanSebelumnya
            ? LaporanPegawai::where('laporan_bulanan_id', $laporanSebelumnya->id)->get()->keyBy('pegawai_id')
            : collect();

        $riwayatAktif = RiwayatJabatan::where('unit', 'sekolah')
            ->where('sekolah_id', $sekolah->id)
            ->where('is_aktif', true)
            ->with('pegawai')
            ->get();

        $sudahDimuat = [];

        foreach ($riwayatAktif as $riwayat) {
            $prev = $pegawaiSebelumnya->get($riwayat->pegawai_id);

            // Perubahan dari laporan bulan lalu baru diterapkan ke master saat divalidasi,
            // jadi selama belum diterapkan, keluar/usulan golongan-jabatan/status ikut dibawa.
            if ($prev?->isKeluar()) {
                continue;
            }

            LaporanPegawai::create([
                'laporan_bulanan_id' => $laporan->id,
                'pegawai_id' => $riwayat->pegawai_id,
                'riwayat_jabatan_id' => $riwayat->id,
                'status_kepegawaian_id' => $prev->status_kepegawaian_id ?? $riwayat->pegawai->status_kepegawaian_id,
                'golongan_baru_id' => $prev?->golongan_baru_id != $riwayat->golongan_id ? $prev?->golongan_baru_id : null,
                'jabatan_baru_id' => $prev?->jabatan_baru_id != $riwayat->jabatan_id ? $prev?->jabatan_baru_id : null,
                'kelas_diajar' => $prev->kelas_diajar ?? null,
                'mapel_id' => $prev->mapel_id ?? null,
                'jam_mengajar' => $prev->jam_mengajar ?? null,
            ]);

            $sudahDimuat[] = $riwayat->pegawai_id;
        }

        $pegawaiSebelumnya
            ->filter(fn (LaporanPegawai $prev) => $prev->status_konfirmasi === 'baru'
                && ! $prev->riwayat_jabatan_id
                && ! in_array($prev->pegawai_id, $sudahDimuat, true))
            ->each(fn (LaporanPegawai $prev) => LaporanPegawai::create([
                'laporan_bulanan_id' => $laporan->id,
                'pegawai_id' => $prev->pegawai_id,
                'status_kepegawaian_id' => $prev->status_kepegawaian_id,
                'golongan_baru_id' => $prev->golongan_baru_id,
                'jabatan_baru_id' => $prev->jabatan_baru_id,
                'is_plt' => $prev->is_plt,
                'kelas_diajar' => $prev->kelas_diajar,
                'mapel_id' => $prev->mapel_id,
                'jam_mengajar' => $prev->jam_mengajar,
            ]));
    }
}
