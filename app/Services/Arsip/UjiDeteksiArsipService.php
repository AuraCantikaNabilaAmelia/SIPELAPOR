<?php

namespace App\Services\Arsip;

use App\Models\LaporanBulanan;
use App\Models\LaporanPegawai;
use App\Models\Pegawai;
use App\Models\Periode;
use App\Models\PerubahanPegawai;
use App\Models\RefGolongan;
use App\Models\RefJabatan;
use App\Models\RefJenisMutasi;
use App\Models\RefStatusKepegawaian;
use App\Models\Sekolah;
use App\Services\Pegawai\DeteksiPerubahanService;
use Database\Seeders\RefGolonganSeeder;
use Database\Seeders\RefJabatanSeeder;
use Database\Seeders\RefJenisMutasiSeeder;
use Database\Seeders\RefStatusKepegawaianSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Uji DeteksiPerubahanService memakai arsip laporan asli. Semua data dimuat ke
 * database SQLite in-memory yang dibuang setelah selesai, sehingga nama/NIP
 * asli tidak pernah tersimpan di database aplikasi. Hasil yang dikembalikan
 * hanya memuat nama samaran.
 */
class UjiDeteksiArsipService
{
    public const KONEKSI = 'uji_arsip';

    public function __construct(private PembacaArsipLaporan $pembaca) {}

    public function uji(string $path, string $namaSekolah): array
    {
        $arsip = $this->pembaca->baca($path);

        return $this->dalamDatabaseTerpisah(fn () => $this->muatDanDeteksi($arsip, $namaSekolah));
    }

    /**
     * Inisial nama (tanpa gelar) + 4 digit akhir NIP, mis. "SA-2009".
     */
    public static function samaran(string $nama, ?string $nip): string
    {
        $kata = preg_split("/[\s.']+/u", preg_replace('/,.*$/u', '', $nama), -1, PREG_SPLIT_NO_EMPTY);
        $inisial = implode('', array_map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)), $kata));

        return $nip ? $inisial.'-'.substr($nip, -4) : $inisial.' (tanpa NIP)';
    }

    private function dalamDatabaseTerpisah(callable $kerja): array
    {
        $koneksiLama = DB::getDefaultConnection();
        config(['database.connections.'.self::KONEKSI => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::purge(self::KONEKSI);
        DB::setDefaultConnection(self::KONEKSI);

        try {
            Artisan::call('migrate', ['--database' => self::KONEKSI, '--force' => true]);
            foreach ([RefGolonganSeeder::class, RefJabatanSeeder::class, RefStatusKepegawaianSeeder::class, RefJenisMutasiSeeder::class] as $seeder) {
                app($seeder)->run();
            }

            return $kerja();
        } finally {
            DB::setDefaultConnection($koneksiLama);
            DB::purge(self::KONEKSI);
        }
    }

    private function muatDanDeteksi(array $arsip, string $namaSekolah): array
    {
        $sekolah = Sekolah::create(['npsn' => 'UJI-ARSIP', 'nama' => $namaSekolah]);
        $statusId = RefStatusKepegawaian::pluck('id', 'kode');
        $golonganId = RefGolongan::pluck('id', 'kode');
        $jabatanId = RefJabatan::pluck('id', 'nama');
        $deteksi = new DeteksiPerubahanService;

        $kunci = [];
        $sebelumnya = null;
        $sheet = [];

        foreach ($arsip['periode'] as $p) {
            $periode = Periode::create([
                'bulan' => $p['bulan'], 'tahun' => $p['tahun'], 'status' => 'ditutup',
                'tenggat_setor' => sprintf('%04d-%02d-28', $p['tahun'], $p['bulan']),
            ]);
            $laporan = LaporanBulanan::create(['sekolah_id' => $sekolah->id, 'periode_id' => $periode->id, 'status' => 'divalidasi']);
            $catatan = $p['catatan'];
            $ini = [];

            foreach ($p['pegawai'] as $baris) {
                $pegawai = $this->cariAtauBuatPegawai($baris, $kunci, $statusId);
                if (isset($ini[$pegawai->id])) {
                    $catatan[] = "baris {$baris['baris']}: pegawai tercatat dua kali, baris kedua dilewati";

                    continue;
                }
                if ($baris['jabatan'] && ! isset($jabatanId[$baris['jabatan']])) {
                    $catatan[] = "baris {$baris['baris']}: jabatan '{$baris['jabatan']}' tidak dikenali";
                }
                if ($baris['golongan'] && ! isset($golonganId[$baris['golongan']])) {
                    $catatan[] = "baris {$baris['baris']}: golongan '{$baris['golongan']}' tidak dikenali";
                }

                LaporanPegawai::create([
                    'laporan_bulanan_id' => $laporan->id,
                    'pegawai_id' => $pegawai->id,
                    'status_kepegawaian_id' => $statusId[$baris['status']],
                    'golongan_baru_id' => $golonganId[$baris['golongan']] ?? null,
                    'jabatan_baru_id' => $jabatanId[$baris['jabatan']] ?? null,
                    // Periode pertama = data dasar. Pegawai yang hilang sengaja tidak dibuatkan
                    // baris sehingga terdeteksi "keluar tidak dikonfirmasi" (arsip tanpa alasan).
                    'status_konfirmasi' => $sebelumnya === null || isset($sebelumnya[$pegawai->id]) ? 'tetap' : 'baru',
                    'is_dikonfirmasi' => true,
                ]);
                $ini[$pegawai->id] = true;
            }

            $deteksi->simpanUntukLaporan($laporan);
            $sebelumnya = $ini;
            $sheet[] = [
                'sheet' => $p['sheet'], 'periode' => $periode->label(), 'sumber' => $p['sumber'],
                'jumlah' => count($ini), 'catatan' => $catatan,
            ];
        }

        $perubahan = $this->perubahan();

        return [
            'sheet' => $sheet,
            'diabaikan' => $arsip['diabaikan'],
            'celah' => $this->celah($arsip['periode']),
            'ringkasan' => $this->ringkasan($perubahan),
            'total' => collect($perubahan)->countBy('jenis')->all(),
            'rinci' => $perubahan,
            'pemeriksaan' => $this->pemeriksaan($perubahan),
        ];
    }

    /**
     * Cocokkan NIP → NUPTK → nama (tanpa gelar). Non-ASN belum punya NIP, jadi
     * saat diangkat PPPK ia dikenali lewat nama lalu NIP-nya dilengkapi.
     */
    private function cariAtauBuatPegawai(array $baris, array &$kunci, $statusId): Pegawai
    {
        $nama = 'nama:'.preg_replace('/[^A-Z]/', '', mb_strtoupper(preg_replace('/,.*$/u', '', $baris['nama'])));
        $id = ($baris['nip'] ? $kunci['nip:'.$baris['nip']] ?? null : null)
            ?? ($baris['nuptk'] ? $kunci['nuptk:'.$baris['nuptk']] ?? null : null)
            ?? $kunci[$nama] ?? null;

        $pegawai = $id ? Pegawai::find($id) : null;

        // Nama sama tetapi NIP berbeda → orang lain.
        if ($pegawai && $baris['nip'] && $pegawai->nip && $pegawai->nip !== $baris['nip']) {
            $pegawai = null;
        }

        if (! $pegawai) {
            $pegawai = Pegawai::create([
                'nip' => $baris['nip'], 'nuptk' => $baris['nuptk'], 'nama' => $baris['nama'], 'l_p' => $baris['l_p'] ?? 'L',
                'status_kepegawaian_id' => $statusId[$baris['status']], 'is_aktif' => true,
            ]);
        } elseif ($baris['nip'] && ! $pegawai->nip) {
            $pegawai->update(['nip' => $baris['nip']]);
        }

        foreach (array_filter(['nip:'.$baris['nip'] => $baris['nip'], 'nuptk:'.$baris['nuptk'] => $baris['nuptk'], $nama => true]) as $k => $_) {
            $kunci[$k] = $pegawai->id;
        }

        return $pegawai;
    }

    private function perubahan(): array
    {
        // Jabatan pegawai di laporan periode itu, untuk membedakan samaran yang kebetulan sama.
        $jabatan = LaporanPegawai::join('laporan_bulanan', 'laporan_bulanan.id', '=', 'laporan_pegawai.laporan_bulanan_id')
            ->join('ref_jabatan', 'ref_jabatan.id', '=', 'laporan_pegawai.jabatan_baru_id')
            ->get(['laporan_bulanan.periode_id', 'laporan_pegawai.pegawai_id', 'ref_jabatan.kode'])
            ->mapWithKeys(fn ($r) => ["{$r->periode_id}|{$r->pegawai_id}" => $r->kode]);

        return PerubahanPegawai::where('jenis_perubahan', '!=', 'tetap')
            ->with(['periode', 'pegawai', 'golonganLama', 'golonganBaru', 'jabatanLama', 'jabatanBaru', 'statusKepegawaianLama', 'statusKepegawaianBaru', 'jenisMutasi'])
            ->get()
            ->sortBy(fn ($p) => sprintf('%04d%02d%06d', $p->periode->tahun, $p->periode->bulan, $p->id))
            ->map(fn (PerubahanPegawai $p) => [
                'urut' => sprintf('%04d-%02d', $p->periode->tahun, $p->periode->bulan),
                'periode' => $p->periode->label(),
                'pegawai' => self::samaran($p->pegawai->nama, $p->pegawai->nip),
                'jabatan' => $p->jabatanBaru?->kode ?? $p->jabatanLama?->kode ?? $jabatan["{$p->periode_id}|{$p->pegawai_id}"] ?? null,
                'jenis' => $p->jenis_perubahan,
                'golongan_lama' => $p->golonganLama?->kode,
                'golongan_baru' => $p->golonganBaru?->kode,
                'status_lama' => $p->statusKepegawaianLama?->kode,
                'status_baru' => $p->statusKepegawaianBaru?->kode,
                'dari_ke' => $this->dariKe($p),
                'jenis_mutasi' => $p->jenisMutasi?->nama,
                'alasan' => $p->alasan,
            ])
            ->values()
            ->all();
    }

    private function dariKe(PerubahanPegawai $p): string
    {
        $posisi = fn ($status, $gol, $jabatan) => trim(implode(' ', array_filter([$status?->nama, $gol?->kode, $jabatan?->kode])));

        return match ($p->jenis_perubahan) {
            'naik_pangkat' => "{$p->golonganLama?->kode} -> {$p->golonganBaru?->kode}",
            'ganti_status' => $posisi($p->statusKepegawaianLama, $p->golonganLama, null).' -> '.$posisi($p->statusKepegawaianBaru, $p->golonganBaru, null),
            'ganti_jabatan' => "{$p->jabatanLama?->kode} -> {$p->jabatanBaru?->kode}",
            'masuk' => '-> '.$posisi($p->statusKepegawaianBaru, $p->golonganBaru, $p->jabatanBaru),
            default => $posisi($p->statusKepegawaianLama, $p->golonganLama, $p->jabatanLama).' ->',
        };
    }

    private function ringkasan(array $perubahan): array
    {
        return collect($perubahan)
            ->groupBy(fn ($p) => $p['urut'].'|'.$p['jenis'])
            ->map(fn ($grup) => ['periode' => $grup[0]['periode'], 'jenis' => $grup[0]['jenis'], 'jumlah' => $grup->count()])
            ->values()
            ->all();
    }

    private function celah(array $periode): array
    {
        if (! $periode) {
            return [];
        }

        $ada = collect($periode)->map(fn ($p) => $p['tahun'] * 12 + $p['bulan'] - 1)->all();
        $celah = [];
        for ($i = min($ada); $i <= max($ada); $i++) {
            if (! in_array($i, $ada, true)) {
                $celah[] = PembacaArsipLaporan::NAMA_BULAN[$i % 12 + 1].' '.intdiv($i, 12);
            }
        }

        return $celah;
    }

    /**
     * Harapan minimal Prompt 11 untuk arsip SDN Sumberejo 01.
     */
    private function pemeriksaan(array $perubahan): array
    {
        $data = collect($perubahan);
        $naik = fn ($lama, $baru) => $data->where('jenis', 'naik_pangkat')->where('golongan_lama', $lama)->where('golongan_baru', $baru)->count();
        $pppk = $data->where('jenis_mutasi', RefJenisMutasi::PENGANGKATAN_PPPK)->count();

        return [
            ['harapan' => 'Pegawai masuk ≥ 2', 'nilai' => $data->where('jenis', 'masuk')->count(), 'min' => 2],
            ['harapan' => 'Pegawai keluar ≥ 3', 'nilai' => $data->where('jenis', 'keluar')->count(), 'min' => 3],
            ['harapan' => 'Naik pangkat III/a -> III/b', 'nilai' => $naik('III/a', 'III/b'), 'min' => 1],
            ['harapan' => 'Naik pangkat III/d -> IV/a', 'nilai' => $naik('III/d', 'IV/a'), 'min' => 1],
            ['harapan' => 'Pengangkatan PPPK ≥ 1', 'nilai' => $pppk, 'min' => 1],
        ];
    }
}
