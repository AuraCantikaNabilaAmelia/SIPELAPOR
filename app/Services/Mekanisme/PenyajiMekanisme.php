<?php

namespace App\Services\Mekanisme;

use App\Models\ApelKorwil;
use App\Models\Periode;
use App\Models\RealisasiMutasiManual;
use App\Models\RefGolongan;
use App\Models\RefJabatan;
use App\Models\RefJenisMutasi;
use App\Models\RefStatusKepegawaian;
use App\Models\RekapAsn;
use App\Models\RekapMekanisme;
use App\Models\RiwayatJabatan;

/**
 * Menyusun isi 4 lampiran untuk halaman sistem ($ekspor = false, rincian
 * lengkap) dan untuk file Excel ($ekspor = true, digabung sesuai config).
 */
class PenyajiMekanisme
{
    public function __construct(private GenerateRekapService $generate) {}

    public function apel(Periode $periode): array
    {
        $nilai = ApelKorwil::where('periode_id', $periode->id)->get()
            ->groupBy('pegawai_id')
            ->map(fn ($baris) => $baris->pluck('jumlah', 'kolom')->all());

        return $this->pegawaiKantor()->map(fn (RiwayatJabatan $riwayat) => [
            'pegawai_id' => $riwayat->pegawai_id,
            'nama' => $riwayat->pegawai->nama,
            'pangkat' => $this->pangkat($riwayat->golongan?->kode),
            'l_p' => $riwayat->pegawai->l_p,
            'jabatan' => $riwayat->jabatan->nama,
            'nilai' => $nilai->get($riwayat->pegawai_id, []),
        ])->all();
    }

    public function pegawaiKantor()
    {
        return RiwayatJabatan::where('unit', 'korwil')
            ->where('is_aktif', true)
            ->whereHas('pegawai', fn ($q) => $q->where('is_aktif', true))
            ->with(['pegawai', 'jabatan', 'golongan'])
            ->orderBy('jabatan_id')
            ->get()
            ->unique('pegawai_id')
            ->sortBy(fn (RiwayatJabatan $r) => sprintf('%05d %s', $r->jabatan_id, $r->pegawai->nama))
            ->values();
    }

    public function realisasiMutasi(RekapMekanisme $rekap, bool $ekspor): array
    {
        $golongan = RefGolongan::pluck('kode', 'id');
        $kolom = array_merge(KolomMekanisme::golonganPns(), $ekspor ? config('mekanisme.realisasi_mutasi.kolom_pppk') : ['I', 'V', 'IX']);
        $gabung = $ekspor ? config('mekanisme.realisasi_mutasi.gabung_golongan') : [];

        $sumber = [
            'otomatis' => $rekap->realisasiMutasi->groupBy('jenis_mutasi_id'),
            'manual' => RealisasiMutasiManual::where('periode_id', $rekap->periode_id)->get()->groupBy('jenis_mutasi_id'),
        ];

        $baris = RefJenisMutasi::orderBy('nomor_urut')->get()->map(function (RefJenisMutasi $jenis) use ($sumber, $kolom, $golongan, $gabung) {
            $sel = array_fill_keys($kolom, 0);
            $manual = array_fill_keys($kolom, 0);
            $jumlah = 0;
            $jumlahManual = 0;

            foreach ($sumber as $asal => $kelompok) {
                foreach ($kelompok->get($jenis->id, collect()) as $r) {
                    $jumlah += $r->jumlah;
                    $jumlahManual += $asal === 'manual' ? $r->jumlah : 0;
                    $kode = $golongan->get($r->golongan_id);
                    $kode = $gabung[$kode] ?? $kode;

                    if ($kode !== null && array_key_exists($kode, $sel)) {
                        $sel[$kode] += $r->jumlah;
                        $manual[$kode] += $asal === 'manual' ? $r->jumlah : 0;
                    }
                }
            }

            return ['nomor' => $jenis->nomor_urut, 'nama' => $jenis->nama, 'jumlah' => $jumlah, 'jumlah_manual' => $jumlahManual, 'sel' => $sel, 'manual' => $manual];
        });

        return [
            'kolom' => $kolom,
            'baris' => $baris->all(),
            'total' => [
                'jumlah' => $baris->sum('jumlah'),
                'sel' => collect($kolom)->mapWithKeys(fn ($k) => [$k => $baris->sum(fn ($b) => $b['sel'][$k])])->all(),
            ],
        ];
    }

    public function rekapAsn(RekapMekanisme $rekap, bool $ekspor): array
    {
        $jabatan = RefJabatan::all()->keyBy('id');
        $pendidikan = config('mekanisme.rekap_asn.pendidikan');
        $gabungPendidikan = $ekspor ? config('mekanisme.rekap_asn.gabung_pendidikan') : [];
        $kelompok = config('mekanisme.rekap_asn.kelompok');

        if (! $ekspor) {
            $pendidikan = array_merge($pendidikan, array_keys(config('mekanisme.rekap_asn.gabung_pendidikan')));
            $kelompok = $this->pisahkanJabatanGabungan($kelompok, $jabatan);
        }

        $isi = fn (array $kode) => $this->hitungBaris(
            $rekap->asn->filter(fn (RekapAsn $r) => in_array($jabatan->get($r->jabatan_id)?->kode, $kode, true)),
            $pendidikan,
            $gabungPendidikan
        );

        $hasil = [];
        foreach ($kelompok as $k) {
            $baris = collect($k['baris'])->map(fn ($kode, $label) => ['label' => $label, 'nilai' => $isi($kode)])->values()->all();
            $hasil[] = [
                'nomor' => $k['nomor'],
                'judul' => $k['judul'],
                'baris' => $baris,
                'jumlah' => $k['jumlah'] ? $this->jumlahkan(array_column($baris, 'nilai'), $pendidikan) : null,
            ];
        }

        $bawah = collect($hasil)->whereIn('nomor', config('mekanisme.rekap_asn.jumlah_bawah'))
            ->flatMap(fn ($k) => array_column($k['baris'], 'nilai'))->all();

        return ['kolomPendidikan' => $pendidikan, 'kelompok' => $hasil, 'jumlahBawah' => $this->jumlahkan($bawah, $pendidikan)];
    }

    public function perkembangan(RekapMekanisme $rekap): array
    {
        $kolom = KolomMekanisme::perkembangan();
        $data = $rekap->perkembangan;

        $baris = function ($cocok) use ($data, $kolom) {
            $dipilih = $data->filter($cocok);

            return [
                'jml' => $dipilih->sum('jumlah'),
                'sel' => collect($kolom)->mapWithKeys(fn ($k) => [$k => $dipilih->where('kolom', $k)->sum('jumlah')])->all(),
            ];
        };

        $awal = $baris(fn ($r) => $r->jenis === 'awal');
        $penambahan = collect(config('mekanisme.perkembangan.penambahan'))
            ->map(fn ($label, $alasan) => ['uraian' => $label] + $baris(fn ($r) => $r->jenis === 'penambahan' && $r->alasan === $alasan))->all();
        $pengurangan = collect(config('mekanisme.perkembangan.pengurangan'))
            ->map(fn ($label, $alasan) => ['uraian' => $label] + $baris(fn ($r) => $r->jenis === 'pengurangan' && $r->alasan === $alasan))->all();

        $hitungan = collect($kolom)->mapWithKeys(fn ($k) => [$k => $awal['sel'][$k]
            + collect($penambahan)->sum(fn ($b) => $b['sel'][$k])
            - collect($pengurangan)->sum(fn ($b) => $b['sel'][$k])])->all();

        $akhirSemua = $this->generate->akhirPerKolom($rekap);

        return [
            'kolom' => $kolom,
            'awal' => $awal,
            'penambahan' => $penambahan,
            'pengurangan' => $pengurangan,
            'jumlahPenambahan' => collect($penambahan)->sum('jml'),
            'jumlahPengurangan' => collect($pengurangan)->sum('jml'),
            'hitungan' => ['jml' => $awal['jml'] + collect($penambahan)->sum('jml') - collect($pengurangan)->sum('jml'), 'sel' => $hitungan],
            'akhir' => [
                'jml' => array_sum($akhirSemua),
                'sel' => collect($kolom)->mapWithKeys(fn ($k) => [$k => $akhirSemua[$k] ?? 0])->all(),
            ],
        ];
    }

    /**
     * Penanda tangan: pegawai kantor berjabatan Korwilcam di data induk.
     */
    public function penandaTangan(): array
    {
        $riwayat = RiwayatJabatan::where('unit', 'korwil')
            ->where('is_aktif', true)
            ->whereHas('jabatan', fn ($q) => $q->where('kode', config('mekanisme.instansi.penanda_tangan_jabatan')))
            ->with(['pegawai', 'golongan'])
            ->first();

        return [
            'nama' => $riwayat?->pegawai->nama ?? '............................',
            'pangkat' => $riwayat ? (config('mekanisme.pangkat')[$riwayat->golongan?->kode] ?? '') : '',
            'nip' => $riwayat?->pegawai->nip,
        ];
    }

    public function pangkat(?string $kodeGolongan): string
    {
        if (! $kodeGolongan) {
            return '-';
        }

        $nama = config('mekanisme.pangkat')[$kodeGolongan] ?? null;

        return $nama ? "{$nama} / {$kodeGolongan}" : "PPPK {$kodeGolongan}";
    }

    /**
     * Di halaman sistem, jabatan yang di ekspor digabung (mis. Guru Mulok) tampil sebagai baris sendiri.
     */
    private function pisahkanJabatanGabungan(array $kelompok, $jabatan): array
    {
        $namaPerKode = $jabatan->pluck('nama', 'kode');

        foreach ($kelompok as &$k) {
            $barisBaru = [];
            foreach ($k['baris'] as $label => $kode) {
                $dipisah = array_values(array_intersect($kode, array_keys(config('mekanisme.rekap_asn.gabung_jabatan'))));
                $barisBaru[$label] = array_values(array_diff($kode, $dipisah));
                foreach ($dipisah as $kodeDipisah) {
                    $barisBaru[($namaPerKode[$kodeDipisah] ?? $kodeDipisah)." (ekspor: {$label})"] = [$kodeDipisah];
                }
            }
            $k['baris'] = $barisBaru;
        }

        return $kelompok;
    }

    private function hitungBaris($baris, array $pendidikan, array $gabungPendidikan): array
    {
        $status = RefStatusKepegawaian::pluck('kode', 'id');
        $golongan = RefGolongan::pluck('kode', 'id');
        $nilai = $this->nilaiKosong($pendidikan);

        foreach ($baris as $r) {
            $kodeGolongan = $golongan->get($r->golongan_id);
            $kodeStatus = $status->get($r->status_kepegawaian_id);
            $nilai['total'] += $r->jumlah;

            if ($kodeStatus === 'pns') {
                if ($kodeGolongan) {
                    $nilai["pns_{$kodeGolongan}"] += $r->jumlah;
                    $nilai['pns_'.explode('/', $kodeGolongan)[0].'_jml'] += $r->jumlah;
                }
            } else {
                $kunci = $kodeStatus === 'pppk_paruh_waktu' ? 'pppk_paruh_waktu' : "pppk_{$kodeGolongan}";
                $nilai['pppk_jml'] += $r->jumlah;
                if (array_key_exists($kunci, $nilai)) {
                    $nilai[$kunci] += $r->jumlah;
                }
            }

            $kodePendidikan = $gabungPendidikan[$r->tingkat_pendidikan] ?? $r->tingkat_pendidikan;
            if ($kodePendidikan && array_key_exists("pend_{$kodePendidikan}", $nilai)) {
                $nilai["pend_{$kodePendidikan}"] += $r->jumlah;
            }

            $nilai[$r->l_p] += $r->jumlah;
        }

        return $nilai;
    }

    private function nilaiKosong(array $pendidikan): array
    {
        $nilai = ['total' => 0, 'cpns_jml' => 0, 'cpns_III/a' => 0, 'cpns_III/b' => 0, 'pppk_jml' => 0,
            'pppk_I' => 0, 'pppk_V' => 0, 'pppk_IX' => 0, 'pppk_paruh_waktu' => 0, 'L' => 0, 'P' => 0];

        foreach (config('mekanisme.golongan_pns') as $kelompok => $daftar) {
            $nilai["pns_{$kelompok}_jml"] = 0;
            foreach ($daftar as $kode) {
                $nilai["pns_{$kode}"] = 0;
            }
        }

        foreach ($pendidikan as $p) {
            $nilai["pend_{$p}"] = 0;
        }

        return $nilai;
    }

    private function jumlahkan(array $daftarNilai, array $pendidikan): array
    {
        $hasil = $this->nilaiKosong($pendidikan);
        foreach ($daftarNilai as $nilai) {
            foreach ($nilai as $k => $v) {
                $hasil[$k] = ($hasil[$k] ?? 0) + $v;
            }
        }

        return $hasil;
    }
}
