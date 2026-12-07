<?php

namespace App\Services\Mekanisme;

use App\Models\Periode;
use App\Models\PerubahanPegawai;
use App\Models\RealisasiMutasiManual;
use App\Models\RefGolongan;
use App\Models\RefJabatan;
use App\Models\RefJenisMutasi;
use App\Models\RefStatusKepegawaian;
use App\Models\RekapMekanisme;
use App\Models\Sekolah;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GenerateRekapService
{
    public function __construct(private AsnPeriodeService $asn) {}

    public function hambatan(Periode $periode): ?string
    {
        $rekap = RekapMekanisme::where('periode_id', $periode->id)->first();

        if ($rekap && ! $rekap->isDraft()) {
            return 'Rekap periode ini sudah diajukan ke Korwilcam sehingga tidak bisa digenerate ulang.';
        }

        $belum = Sekolah::whereDoesntHave('laporanBulanan', fn ($q) => $q->where('periode_id', $periode->id)->where('status', 'divalidasi'))
            ->orderBy('nama')
            ->pluck('nama');

        return $belum->isEmpty()
            ? null
            : "Rekap belum bisa digenerate: {$belum->count()} laporan sekolah belum divalidasi ({$belum->implode(', ')}).";
    }

    public function generate(Periode $periode, User $oleh): RekapMekanisme
    {
        if ($hambatan = $this->hambatan($periode)) {
            throw new DomainException($hambatan);
        }

        return DB::transaction(function () use ($periode, $oleh) {
            $rekap = RekapMekanisme::firstOrCreate(['periode_id' => $periode->id], ['status' => 'draft']);
            $rekap->realisasiMutasi()->delete();
            $rekap->asn()->delete();
            $rekap->perkembangan()->delete();

            $akhir = $this->asn->daftar($periode);
            $perubahan = $this->perubahanAsn($periode, $akhir);

            $this->simpanRealisasi($rekap, $perubahan);
            $this->simpanAsn($rekap, $akhir);
            $awalDariPeriodeLalu = $this->simpanPerkembangan($rekap, $perubahan, $akhir, $periode);

            $rekap->update([
                'awal_dari_periode_lalu' => $awalDariPeriodeLalu,
                'digenerate_pada' => now(),
                'dibuat_oleh' => $oleh->id,
                'ketidakseimbangan_dikonfirmasi_oleh' => null,
                'ketidakseimbangan_dikonfirmasi_pada' => null,
            ]);

            return $rekap->fresh();
        });
    }

    /**
     * Perubahan selain 'tetap' pada periode itu, dilengkapi kode status/golongan.
     * Plt KS yang tercatat di dua sekolah dihitung sekali per jenis perubahan.
     */
    private function perubahanAsn(Periode $periode, Collection $akhir): Collection
    {
        $status = RefStatusKepegawaian::all()->keyBy('id');
        $golongan = RefGolongan::pluck('kode', 'id');
        $akhirPerPegawai = $akhir->keyBy('pegawai_id');

        return PerubahanPegawai::where('periode_id', $periode->id)
            ->where('jenis_perubahan', '!=', 'tetap')
            ->orderBy('id')
            ->get()
            ->unique(fn (PerubahanPegawai $p) => "{$p->pegawai_id}|{$p->jenis_perubahan}")
            ->map(function (PerubahanPegawai $p) use ($status, $golongan, $akhirPerPegawai) {
                $sekarang = $akhirPerPegawai->get($p->pegawai_id);
                // Baris naik pangkat/ganti jabatan tidak menyimpan status; pakai status pegawai di akhir periode.
                $statusLama = $status->get($p->status_kepegawaian_lama_id) ?? ($sekarang ? $status->get($sekarang['status_kepegawaian_id']) : null);
                $statusBaru = $status->get($p->status_kepegawaian_baru_id) ?? ($sekarang ? $status->get($sekarang['status_kepegawaian_id']) : null);
                // Baris ganti jabatan tidak menyimpan golongan; untuk Realisasi Mutasi pakai golongan saat ini.
                $golonganBaruId = $p->golongan_baru_id ?? ($p->jenis_perubahan === 'ganti_jabatan' ? ($sekarang['golongan_id'] ?? null) : null);

                return [
                    'pegawai_id' => $p->pegawai_id,
                    'jenis' => $p->jenis_perubahan,
                    'jenis_mutasi_id' => $p->jenis_mutasi_id,
                    'golongan_lama_id' => $p->golongan_lama_id,
                    'golongan_baru_id' => $golonganBaruId,
                    'golongan_lama_kode' => $golongan->get($p->golongan_lama_id),
                    'golongan_baru_kode' => $golongan->get($golonganBaruId),
                    'status_lama_kode' => $statusLama?->kode,
                    'status_baru_kode' => $statusBaru?->kode,
                    'lama_asn' => (bool) $statusLama?->is_asn,
                    'baru_asn' => (bool) $statusBaru?->is_asn,
                ];
            })
            ->values();
    }

    private function simpanRealisasi(RekapMekanisme $rekap, Collection $perubahan): void
    {
        $perubahan
            ->filter(fn (array $p) => $p['jenis_mutasi_id'] && ($p['jenis'] === 'keluar' ? $p['lama_asn'] : $p['baru_asn']))
            ->groupBy(fn (array $p) => $p['jenis_mutasi_id'].'|'.($p['jenis'] === 'keluar' ? $p['golongan_lama_id'] : $p['golongan_baru_id']))
            ->each(function (Collection $kelompok, string $kunci) use ($rekap) {
                [$jenisMutasiId, $golonganId] = explode('|', $kunci);

                $rekap->realisasiMutasi()->create([
                    'jenis_mutasi_id' => (int) $jenisMutasiId,
                    'golongan_id' => $golonganId === '' ? null : (int) $golonganId,
                    'jumlah' => $kelompok->count(),
                ]);
            });
    }

    private function simpanAsn(RekapMekanisme $rekap, Collection $akhir): void
    {
        $akhir
            ->groupBy(fn (array $e) => implode('|', [$e['jabatan_id'], $e['golongan_id'], $e['status_kepegawaian_id'], $e['tingkat_pendidikan'], $e['l_p']]))
            ->each(fn (Collection $kelompok) => $rekap->asn()->create([
                'jabatan_id' => $kelompok[0]['jabatan_id'],
                'golongan_id' => $kelompok[0]['golongan_id'],
                'status_kepegawaian_id' => $kelompok[0]['status_kepegawaian_id'],
                'tingkat_pendidikan' => $kelompok[0]['tingkat_pendidikan'],
                'l_p' => $kelompok[0]['l_p'],
                'jumlah' => $kelompok->count(),
            ]));
    }

    /**
     * @return bool true bila jumlah awal diambil dari ASN akhir periode sebelumnya
     */
    private function simpanPerkembangan(RekapMekanisme $rekap, Collection $perubahan, Collection $akhir, Periode $periode): bool
    {
        $baris = [];
        $catat = function (string $jenis, ?string $alasan, string $kolom, int $jumlah) use (&$baris) {
            $kunci = "{$jenis}|{$alasan}|{$kolom}";
            $baris[$kunci] = ($baris[$kunci] ?? 0) + $jumlah;
        };

        foreach ($perubahan as $p) {
            $kolomLama = KolomMekanisme::untuk($p['status_lama_kode'], $p['golongan_lama_kode']);
            $kolomBaru = KolomMekanisme::untuk($p['status_baru_kode'], $p['golongan_baru_kode']);

            match (true) {
                $p['jenis'] === 'masuk' && $p['baru_asn'] => $catat('penambahan', $this->alasanMasuk($p), $kolomBaru, 1),
                $p['jenis'] === 'keluar' && $p['lama_asn'] => $catat('pengurangan', $this->alasanKeluar($p), $kolomLama, 1),
                $p['jenis'] === 'ganti_status' && ! $p['lama_asn'] && $p['baru_asn'] => $catat('penambahan', $p['status_baru_kode'] === 'pns' ? 'pengangkatan_pns' : 'pppk', $kolomBaru, 1),
                $p['jenis'] === 'ganti_status' && $p['lama_asn'] && ! $p['baru_asn'] => $catat('pengurangan', 'lain_lain', $kolomLama, 1),
                in_array($p['jenis'], ['ganti_status', 'naik_pangkat'], true) && $p['lama_asn'] && $kolomLama !== $kolomBaru => [
                    $catat('pergeseran', null, $kolomLama, -1),
                    $catat('pergeseran', null, $kolomBaru, 1),
                ],
                default => null,
            };
        }

        $periodeLalu = $periode->periodeSebelumnya();
        $awal = $periodeLalu
            ? $this->asn->perKolom($this->asn->daftar($periodeLalu))
            : $this->awalDihitungMundur($this->asn->perKolom($akhir), $baris);

        foreach ($awal as $kolom => $jumlah) {
            $catat('awal', null, $kolom, $jumlah);
        }

        foreach ($baris as $kunci => $jumlah) {
            [$jenis, $alasan, $kolom] = explode('|', $kunci);

            if ($jumlah !== 0) {
                $rekap->perkembangan()->create(['jenis' => $jenis, 'alasan' => $alasan ?: null, 'kolom' => $kolom, 'jumlah' => $jumlah]);
            }
        }

        return $periodeLalu !== null;
    }

    private function alasanMasuk(array $p): string
    {
        return match ($p['jenis_mutasi_id']) {
            RefJenisMutasi::cari(RefJenisMutasi::PENGANGKATAN_CPNS) => 'pengangkatan_pns',
            RefJenisMutasi::cari(RefJenisMutasi::PENGANGKATAN_PPPK) => 'pppk',
            default => 'pemindahan_masuk',
        };
    }

    private function alasanKeluar(array $p): string
    {
        return match ($p['jenis_mutasi_id']) {
            RefJenisMutasi::cari(RefJenisMutasi::PENSIUN) => 'pensiun',
            RefJenisMutasi::cari(RefJenisMutasi::MENINGGAL_DUNIA) => 'meninggal',
            RefJenisMutasi::cari(RefJenisMutasi::PEMBERHENTIAN_ASN) => 'berhenti',
            RefJenisMutasi::cari(RefJenisMutasi::PERPINDAHAN_ANTAR_INSTANSI) => 'pindah_keluar',
            default => 'lain_lain',
        };
    }

    /**
     * Tanpa periode sebelumnya: awal = akhir − penambahan + pengurangan − pergeseran.
     */
    private function awalDihitungMundur(array $akhirPerKolom, array $baris): array
    {
        $awal = $akhirPerKolom;

        foreach ($baris as $kunci => $jumlah) {
            [$jenis, , $kolom] = explode('|', $kunci);
            $awal[$kolom] = ($awal[$kolom] ?? 0) + match ($jenis) {
                'penambahan', 'pergeseran' => -$jumlah,
                'pengurangan' => $jumlah,
            };
        }

        return array_filter($awal);
    }

    /**
     * Per kolom golongan: harapan (A + B − C + pergeseran) vs keadaan akhir (Rekap ASN).
     *
     * @return array<int, array{kolom:string, label:string, harapan:int, akhir:int, selisih:int}>
     */
    public function cekKeseimbangan(RekapMekanisme $rekap): array
    {
        $harapan = [];

        foreach ($rekap->perkembangan as $baris) {
            $harapan[$baris->kolom] = ($harapan[$baris->kolom] ?? 0)
                + ($baris->jenis === 'pengurangan' ? -$baris->jumlah : $baris->jumlah);
        }

        $akhir = $this->akhirPerKolom($rekap);
        $hasil = [];

        foreach (array_unique(array_merge(array_keys($harapan), array_keys($akhir))) as $kolom) {
            $selisih = ($akhir[$kolom] ?? 0) - ($harapan[$kolom] ?? 0);

            if ($selisih !== 0) {
                $hasil[] = [
                    'kolom' => $kolom,
                    'label' => KolomMekanisme::label($kolom),
                    'harapan' => $harapan[$kolom] ?? 0,
                    'akhir' => $akhir[$kolom] ?? 0,
                    'selisih' => $selisih,
                ];
            }
        }

        return $hasil;
    }

    /**
     * @return array<string, int>
     */
    public function akhirPerKolom(RekapMekanisme $rekap): array
    {
        $status = RefStatusKepegawaian::pluck('kode', 'id');
        $golongan = RefGolongan::pluck('kode', 'id');
        $hasil = [];

        foreach ($rekap->asn as $baris) {
            $kolom = KolomMekanisme::untuk($status->get($baris->status_kepegawaian_id), $golongan->get($baris->golongan_id));
            $hasil[$kolom] = ($hasil[$kolom] ?? 0) + $baris->jumlah;
        }

        return $hasil;
    }

    /**
     * Data yang di ekspor digabung ke kolom/baris lain karena format asli tidak menyediakannya.
     *
     * @return array<int, string>
     */
    public function peringatanPenggabungan(RekapMekanisme $rekap): array
    {
        $golongan = RefGolongan::pluck('kode', 'id');
        $jabatan = RefJabatan::all()->keyBy('id');
        $peringatan = [];

        $realisasi = $rekap->realisasiMutasi->map(fn ($r) => ['golongan_id' => $r->golongan_id, 'jumlah' => $r->jumlah])
            ->concat(RealisasiMutasiManual::where('periode_id', $rekap->periode_id)->get()
                ->map(fn ($r) => ['golongan_id' => $r->golongan_id, 'jumlah' => $r->jumlah]));

        foreach (config('mekanisme.realisasi_mutasi.gabung_golongan') as $dari => $ke) {
            $jumlah = $realisasi->filter(fn ($r) => $golongan->get($r['golongan_id']) === $dari)->sum('jumlah');
            if ($jumlah > 0) {
                $peringatan[] = "Realisasi Mutasi: {$jumlah} SK PPPK golongan {$dari} digabung ke kolom {$ke}.";
            }
        }

        $tanpaGolongan = $realisasi->whereNull('golongan_id')->sum('jumlah');
        if ($tanpaGolongan > 0) {
            $peringatan[] = "Realisasi Mutasi: {$tanpaGolongan} SK tanpa golongan hanya terhitung di kolom Jumlah.";
        }

        foreach (config('mekanisme.rekap_asn.gabung_pendidikan') as $dari => $ke) {
            $jumlah = $rekap->asn->where('tingkat_pendidikan', $dari)->sum('jumlah');
            if ($jumlah > 0) {
                $peringatan[] = "Rekap ASN: {$jumlah} ASN berpendidikan {$dari} digabung ke kolom {$ke}.";
            }
        }

        $tanpaPendidikan = $rekap->asn->whereNull('tingkat_pendidikan')->sum('jumlah');
        if ($tanpaPendidikan > 0) {
            $peringatan[] = "Rekap ASN: {$tanpaPendidikan} ASN belum punya data tingkat pendidikan sehingga tidak masuk kolom pendidikan.";
        }

        $kodeTerpetakan = collect(config('mekanisme.rekap_asn.kelompok'))->pluck('baris')->flatten()->all();

        foreach ($rekap->asn->groupBy('jabatan_id') as $jabatanId => $baris) {
            $kode = $jabatan->get($jabatanId)?->kode;
            $nama = $jabatan->get($jabatanId)?->nama;
            $jumlah = $baris->sum('jumlah');

            if ($ke = config('mekanisme.rekap_asn.gabung_jabatan')[$kode] ?? null) {
                $peringatan[] = "Rekap ASN: {$jumlah} ASN {$nama} dihitung di baris {$ke}.";
            } elseif (! in_array($kode, $kodeTerpetakan, true)) {
                $peringatan[] = "Rekap ASN: {$jumlah} ASN berjabatan {$nama} tidak punya baris di format Rekap ASN, sehingga tidak ikut terhitung di ekspor.";
            }
        }

        return $peringatan;
    }
}
