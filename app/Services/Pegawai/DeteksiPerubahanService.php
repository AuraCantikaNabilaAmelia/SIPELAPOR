<?php

namespace App\Services\Pegawai;

use App\Models\LaporanBulanan;
use App\Models\LaporanPegawai;
use App\Models\PerubahanPegawai;
use App\Models\RefJenisMutasi;
use App\Models\RefStatusKepegawaian;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

/**
 * Membandingkan snapshot laporan_pegawai satu sekolah di periode ini dengan
 * periode sebelumnya. Konvensi sekolah pada perubahan_pegawai:
 * - masuk: tujuan = sekolah; keluar: asal = sekolah; mutasi: asal → tujuan
 * - perubahan di tempat (tetap/naik_pangkat/ganti_*): asal = tujuan = sekolah
 */
class DeteksiPerubahanService
{
    private array $jenisMutasiId = [];

    private ?SupportCollection $kodeStatus = null;

    /**
     * Pratinjau read-only (tidak menulis DB) untuk ringkasan di halaman laporan.
     *
     * @return Collection<int, PerubahanPegawai>
     */
    public function pratinjauUntukSekolah(LaporanBulanan $laporan): Collection
    {
        return new Collection(array_map(
            fn (array $atribut) => new PerubahanPegawai($atribut),
            $this->hitung($laporan)
        ));
    }

    /**
     * Hasil resmi yang sudah tersimpan untuk sekolah & periode laporan ini.
     *
     * @return Collection<int, PerubahanPegawai>
     */
    public function tersimpanUntukLaporan(LaporanBulanan $laporan): Collection
    {
        return PerubahanPegawai::where('periode_id', $laporan->periode_id)
            ->where(fn ($q) => $q->where('sekolah_asal_id', $laporan->sekolah_id)->orWhere('sekolah_tujuan_id', $laporan->sekolah_id))
            ->orderBy('id')
            ->get();
    }

    /**
     * Simpan hasil resmi untuk satu sekolah (dipanggil saat diajukan, dan bisa
     * dipanggil ulang saat validasi Korwil). Idempoten.
     */
    public function simpanUntukLaporan(LaporanBulanan $laporan): void
    {
        $hasil = $this->hitung($laporan);
        $periodeId = $laporan->periode_id;
        $sekolahId = $laporan->sekolah_id;

        DB::transaction(function () use ($hasil, $periodeId, $sekolahId) {
            PerubahanPegawai::where('periode_id', $periodeId)
                ->where(fn ($q) => $q->where('sekolah_asal_id', $sekolahId)->orWhere('sekolah_tujuan_id', $sekolahId))
                ->delete();

            foreach ($hasil as $atribut) {
                if ($atribut['jenis_perubahan'] === 'mutasi_antar_sekolah') {
                    // Buang baris keluar/masuk tunggal yang mungkin sudah disimpan sekolah pasangan lebih dulu.
                    $sekolahTerlibat = [$atribut['sekolah_asal_id'], $atribut['sekolah_tujuan_id']];

                    PerubahanPegawai::where('periode_id', $periodeId)
                        ->where('pegawai_id', $atribut['pegawai_id'])
                        ->whereIn('jenis_perubahan', ['keluar', 'masuk', 'mutasi_antar_sekolah'])
                        ->where(fn ($q) => $q->whereIn('sekolah_asal_id', $sekolahTerlibat)
                            ->orWhereIn('sekolah_tujuan_id', $sekolahTerlibat))
                        ->delete();
                }

                PerubahanPegawai::create($atribut);
            }
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function hitung(LaporanBulanan $laporan): array
    {
        $laporanLalu = $laporan->laporanSebelumnya();

        // Periode pertama sekolah: seluruh pegawai adalah data dasar.
        if (! $laporanLalu) {
            return [];
        }

        $periodeId = $laporan->periode_id;
        $sekolahId = $laporan->sekolah_id;
        $barisIni = $laporan->pegawai()->with('riwayatJabatan')->get();
        $barisLalu = $laporanLalu->pegawai()->with('riwayatJabatan')->get()->keyBy('pegawai_id');

        $hasil = [];

        foreach ($barisIni as $baris) {
            if ($baris->isKeluar()) {
                $tujuan = $this->barisLainDiPeriode($baris, $periodeId, $sekolahId, fn ($q) => $q->where('status_konfirmasi', 'baru'));

                $hasil[] = $tujuan
                    ? $this->mutasi($baris, $tujuan, $sekolahId, $tujuan->laporanBulanan->sekolah_id, $periodeId)
                    : $this->keluar($baris, $sekolahId, $periodeId);
            } elseif ($baris->status_konfirmasi === 'baru') {
                $asal = $this->barisLainDiPeriode($baris, $periodeId, $sekolahId, fn ($q) => $q->whereIn('status_konfirmasi', array_keys(LaporanPegawai::KONFIRMASI_KELUAR)));

                $hasil[] = $asal
                    ? $this->mutasi($asal, $baris, $asal->laporanBulanan->sekolah_id, $sekolahId, $periodeId)
                    : $this->masuk($baris, $sekolahId, $periodeId);
            } elseif ($baris->status_konfirmasi === 'tetap' && $barisLalu->has($baris->pegawai_id)) {
                array_push($hasil, ...$this->perubahanDiTempat($barisLalu[$baris->pegawai_id], $baris, $sekolahId, $periodeId));
            }
        }

        array_push($hasil, ...$this->hilangTanpaKonfirmasi($barisLalu, $periodeId, $sekolahId));

        return $hasil;
    }

    private function barisLainDiPeriode(LaporanPegawai $baris, int $periodeId, int $sekolahId, callable $filterStatus): ?LaporanPegawai
    {
        return LaporanPegawai::where('pegawai_id', $baris->pegawai_id)
            ->where($filterStatus)
            ->whereHas('laporanBulanan', fn ($q) => $q->where('periode_id', $periodeId)->where('sekolah_id', '!=', $sekolahId))
            ->with(['riwayatJabatan', 'laporanBulanan'])
            ->first();
    }

    private function perubahanDiTempat(LaporanPegawai $lalu, LaporanPegawai $ini, int $sekolahId, int $periodeId): array
    {
        $dasar = $this->dasar($ini, 'tetap', $periodeId) + [
            'sekolah_asal_id' => $sekolahId,
            'sekolah_tujuan_id' => $sekolahId,
        ];
        $sk = ['nomor_sk' => $ini->nomor_sk, 'tanggal_sk' => $ini->tanggal_sk];
        $golongan = ['golongan_lama_id' => $lalu->golonganEfektifId(), 'golongan_baru_id' => $ini->golonganEfektifId()];
        $hasil = [];

        // Ganti status mengalahkan naik pangkat: golongan tetap dicatat di baris ganti_status.
        if ($lalu->status_kepegawaian_id != $ini->status_kepegawaian_id) {
            $hasil[] = array_merge($dasar, $sk, $golongan, [
                'jenis_perubahan' => 'ganti_status',
                'status_kepegawaian_lama_id' => $lalu->status_kepegawaian_id,
                'status_kepegawaian_baru_id' => $ini->status_kepegawaian_id,
                'jenis_mutasi_id' => $this->jenisMutasiPengangkatan($ini->status_kepegawaian_id, keCpns: false),
            ]);
        } elseif ($golongan['golongan_lama_id'] != $golongan['golongan_baru_id']) {
            $hasil[] = array_merge($dasar, $sk, $golongan, [
                'jenis_perubahan' => 'naik_pangkat',
                'jenis_mutasi_id' => $this->jenisMutasi(RefJenisMutasi::KENAIKAN_PANGKAT),
            ]);
        }

        if ($lalu->jabatanEfektifId() != $ini->jabatanEfektifId()) {
            $hasil[] = array_merge($dasar, $sk, [
                'jenis_perubahan' => 'ganti_jabatan',
                'jabatan_lama_id' => $lalu->jabatanEfektifId(),
                'jabatan_baru_id' => $ini->jabatanEfektifId(),
                'jenis_mutasi_id' => $this->jenisMutasi(RefJenisMutasi::PENGANGKATAN_PEMBERHENTIAN_JABATAN),
            ]);
        }

        return $hasil ?: [$dasar];
    }

    private function keluar(LaporanPegawai $baris, int $sekolahId, int $periodeId): array
    {
        $jenisMutasi = [
            'pensiun' => RefJenisMutasi::PENSIUN,
            'meninggal' => RefJenisMutasi::MENINGGAL_DUNIA,
            'berhenti' => RefJenisMutasi::PEMBERHENTIAN_ASN,
            'mutasi_keluar' => RefJenisMutasi::PERPINDAHAN_ANTAR_INSTANSI,
        ][$baris->status_konfirmasi];

        return array_merge($this->dasar($baris, 'keluar', $periodeId), $this->posisiLama($baris), [
            'sekolah_asal_id' => $sekolahId,
            'jenis_mutasi_id' => $this->jenisMutasi($jenisMutasi),
            'nomor_sk' => $baris->nomor_sk,
            'tanggal_sk' => $baris->tanggal_sk,
            'alasan' => $this->gabungAlasan(LaporanPegawai::KONFIRMASI_KELUAR[$baris->status_konfirmasi], $baris->alasan),
        ]);
    }

    private function masuk(LaporanPegawai $baris, int $sekolahId, int $periodeId): array
    {
        $jenisMutasiId = $baris->alasan === 'cpns_pppk_baru'
            ? $this->jenisMutasiPengangkatan($baris->status_kepegawaian_id, keCpns: true)
            : null;

        return array_merge($this->dasar($baris, 'masuk', $periodeId), $this->posisiBaru($baris), [
            'sekolah_tujuan_id' => $sekolahId,
            'jenis_mutasi_id' => $jenisMutasiId,
            'nomor_sk' => $baris->nomor_sk,
            'tanggal_sk' => $baris->tanggal_sk,
            'alasan' => LaporanPegawai::ALASAN_MASUK[$baris->alasan] ?? $baris->alasan,
        ]);
    }

    private function mutasi(LaporanPegawai $asal, LaporanPegawai $tujuan, int $sekolahAsalId, int $sekolahTujuanId, int $periodeId): array
    {
        return array_merge($this->dasar($asal, 'mutasi_antar_sekolah', $periodeId), $this->posisiLama($asal), $this->posisiBaru($tujuan), [
            'sekolah_asal_id' => $sekolahAsalId,
            'sekolah_tujuan_id' => $sekolahTujuanId,
            'jenis_mutasi_id' => $this->jenisMutasi(RefJenisMutasi::PEMINDAHAN_WILAYAH_KERJA),
            'nomor_sk' => $asal->nomor_sk ?? $tujuan->nomor_sk,
            'tanggal_sk' => $asal->tanggal_sk ?? $tujuan->tanggal_sk,
            'alasan' => $asal->alasan,
        ]);
    }

    /**
     * Pegawai yang periode lalu masih tercatat (bukan keluar) tapi kini tidak
     * ada di laporan sekolah mana pun, tanpa konfirmasi keluar.
     */
    private function hilangTanpaKonfirmasi(SupportCollection $barisLalu, int $periodeId, int $sekolahId): array
    {
        $kandidat = $barisLalu->reject(fn (LaporanPegawai $baris) => $baris->isKeluar());

        if ($kandidat->isEmpty()) {
            return [];
        }

        $masihAda = LaporanPegawai::whereIn('pegawai_id', $kandidat->pluck('pegawai_id'))
            ->whereHas('laporanBulanan', fn ($q) => $q->where('periode_id', $periodeId))
            ->pluck('pegawai_id')
            ->all();

        return $kandidat->reject(fn (LaporanPegawai $baris) => in_array($baris->pegawai_id, $masihAda))
            ->map(fn (LaporanPegawai $baris) => array_merge($this->dasar($baris, 'keluar', $periodeId), $this->posisiLama($baris), [
                'sekolah_asal_id' => $sekolahId,
                'alasan' => 'Tidak dikonfirmasi',
            ]))
            ->values()
            ->all();
    }

    private function dasar(LaporanPegawai $baris, string $jenis, int $periodeId): array
    {
        return [
            'pegawai_id' => $baris->pegawai_id,
            'periode_id' => $periodeId,
            'jenis_perubahan' => $jenis,
        ];
    }

    private function posisiLama(LaporanPegawai $baris): array
    {
        return [
            'golongan_lama_id' => $baris->golonganEfektifId(),
            'jabatan_lama_id' => $baris->jabatanEfektifId(),
            'status_kepegawaian_lama_id' => $baris->status_kepegawaian_id,
        ];
    }

    private function posisiBaru(LaporanPegawai $baris): array
    {
        return [
            'golongan_baru_id' => $baris->golonganEfektifId(),
            'jabatan_baru_id' => $baris->jabatanEfektifId(),
            'status_kepegawaian_baru_id' => $baris->status_kepegawaian_id,
        ];
    }

    private function gabungAlasan(string $label, ?string $keterangan): string
    {
        return $keterangan ? "{$label}: {$keterangan}" : $label;
    }

    /**
     * Masuk sebagai CPNS → SK pengangkatan CPNS; ganti status ke PNS → SK CPNS
     * menjadi PNS; ke PPPK (penuh/paruh waktu) → SK pengangkatan PPPK.
     */
    private function jenisMutasiPengangkatan(?int $statusId, bool $keCpns): ?int
    {
        $kode = $this->kodeStatus($statusId);

        return match (true) {
            $kode === 'pns' => $this->jenisMutasi($keCpns ? RefJenisMutasi::PENGANGKATAN_CPNS : RefJenisMutasi::CPNS_MENJADI_PNS),
            in_array($kode, ['pppk', 'pppk_paruh_waktu'], true) => $this->jenisMutasi(RefJenisMutasi::PENGANGKATAN_PPPK),
            default => null,
        };
    }

    private function kodeStatus(?int $statusId): ?string
    {
        $this->kodeStatus ??= RefStatusKepegawaian::pluck('kode', 'id');

        return $statusId ? $this->kodeStatus->get($statusId) : null;
    }

    private function jenisMutasi(string $nama): ?int
    {
        return $this->jenisMutasiId[$nama] ??= RefJenisMutasi::cari($nama);
    }
}
