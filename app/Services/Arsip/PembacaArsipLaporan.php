<?php

namespace App\Services\Arsip;

use App\Services\ImporPegawai\Normalisasi;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

/**
 * Membaca arsip laporan bulanan sekolah (satu file berisi banyak bulan) dan
 * mengambil daftar pegawai per bulan dari sheet "Adanya Guru dan Tendik".
 *
 * Bulan ditentukan dari tanggal tanda tangan di sheet guru, karena nama sheet
 * dan judul "LAPORAN BULAN" di sheet siswa sering salah salin.
 * File hanya dibaca; pesan error tidak memuat nama/NIP.
 */
class PembacaArsipLaporan
{
    private const BULAN = [
        'JANUARI' => 1, 'JAN' => 1,
        'FEBRUARI' => 2, 'PEBRUARI' => 2, 'FEB' => 2, 'PEB' => 2,
        'MARET' => 3, 'MART' => 3, 'MAR' => 3,
        'APRIL' => 4, 'APR' => 4,
        'MEI' => 5,
        'JUNI' => 6, 'JUN' => 6,
        'JULI' => 7, 'JUL' => 7,
        'AGUSTUS' => 8, 'AGUST' => 8, 'AGUS' => 8, 'AGT' => 8, 'AGU' => 8,
        'SEPTEMBER' => 9, 'SEPT' => 9, 'SEP' => 9,
        'OKTOBER' => 10, 'OKT' => 10,
        'NOVEMBER' => 11, 'NOPEMBER' => 11, 'NOV' => 11, 'NOP' => 11,
        'DESEMBER' => 12, 'DES' => 12,
    ];

    public const NAMA_BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /**
     * @return array{periode: array<int, array>, diabaikan: array<int, string>}
     */
    public function baca(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("File arsip tidak ditemukan: {$path}");
        }

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $buku = $reader->load($path);

        $sheet = [];
        foreach ($buku->getAllSheets() as $ws) {
            $sheet[] = $this->kenali($ws->getTitle(), $ws->toArray(null, true, false, true));
        }

        $periode = [];
        $diabaikan = [];
        foreach ($sheet as $i => $s) {
            if ($s['jenis'] !== 'guru') {
                if (! $s['judul']) {
                    $diabaikan[] = $s['nama'];
                }

                continue;
            }

            $hasil = $this->periodeSheetGuru($s, array_filter([$sheet[$i - 1] ?? null, $sheet[$i + 1] ?? null]));
            $kunci = sprintf('%04d-%02d', $hasil['tahun'], $hasil['bulan']);
            if (isset($periode[$kunci])) {
                throw new RuntimeException("Periode {$this->label($hasil)} ganda: sheet '{$periode[$kunci]['sheet']}' dan '{$s['nama']}'.");
            }
            $periode[$kunci] = $hasil;
        }

        ksort($periode);

        return ['periode' => array_values($periode), 'diabaikan' => $diabaikan];
    }

    public function label(array $periode): string
    {
        return self::NAMA_BULAN[$periode['bulan']].' '.$periode['tahun'];
    }

    private function kenali(string $nama, array $data): array
    {
        $hasil = ['nama' => $nama, 'jenis' => 'lain', 'judul' => null, 'ttd' => null, 'data' => $data, 'header' => null];

        foreach ($data as $r => $baris) {
            foreach ($baris as $kolom => $nilai) {
                $teks = trim(preg_replace('/\s+/', ' ', (string) $nilai));
                if ($teks === '') {
                    continue;
                }
                if ($r <= 10 && preg_match('/GURU DAN TENDIK/i', $teks)) {
                    $hasil['jenis'] = 'guru';
                }
                if ($r <= 10 && $hasil['header'] === null && preg_match('/^Nama\b/i', $teks)) {
                    $hasil['header'] = $r;
                }
                // "LAPORAN BULAN" juga ditulis "LAOPRAN BULAN" di beberapa sheet.
                if ($r <= 10 && preg_match('/^LA\w*N BULAN\s*:?\s*(\w+)\s+(\d{4})/i', $teks, $m)) {
                    $hasil['judul'] = $this->bulanTahun($m[1], $m[2]);
                }
                // Tanda tangan "<tempat>, <tgl> <bulan> <tahun>"; yang paling bawah menang
                // supaya tempat/tanggal lahir yang ditulis serupa tidak terbaca.
                if (preg_match('/^[A-Za-z .]+,\s*\d{1,2}\s+([A-Za-z]+)\s+(\d{4})$/', $teks, $m) && $this->bulanTahun($m[1], $m[2])) {
                    $hasil['ttd'] = $this->bulanTahun($m[1], $m[2]);
                }
            }
        }

        if ($hasil['header'] !== null && $hasil['jenis'] === 'lain' && preg_match('/Nama\s*\/\s*NIP/i', implode(' ', array_map('strval', $data[$hasil['header']])))) {
            $hasil['jenis'] = 'guru';
        }

        return $hasil;
    }

    private function periodeSheetGuru(array $s, array $tetangga): array
    {
        $catatan = [];
        $dariNama = $this->bulanDariNamaSheet($s['nama']);
        $judulTetangga = array_values(array_filter(array_map(fn ($t) => $t['judul'], $tetangga)));

        if ($s['ttd']) {
            [$bulan, $tahun, $sumber] = [...$s['ttd'], 'tanda tangan'];
        } elseif ($dariNama && ($dariNama[1] ?? $judulTetangga[0][1] ?? null)) {
            [$bulan, $tahun, $sumber] = [$dariNama[0], $dariNama[1] ?? $judulTetangga[0][1], 'nama sheet'];
        } elseif ($judulTetangga) {
            [$bulan, $tahun, $sumber] = [...$judulTetangga[0], 'judul sheet siswa'];
        } else {
            throw new RuntimeException("Bulan sheet '{$s['nama']}' tidak bisa ditentukan (tidak ada tanda tangan, nama sheet, atau judul sheet siswa).");
        }

        if ($dariNama && $dariNama[0] !== $bulan) {
            $catatan[] = "nama sheet menyebut ".self::NAMA_BULAN[$dariNama[0]];
        }
        if ($judulTetangga && ! in_array([$bulan, $tahun], $judulTetangga, true)) {
            $catatan[] = 'judul sheet siswa di sebelahnya: '.implode(', ', array_map(fn ($j) => self::NAMA_BULAN[$j[0]].' '.$j[1], $judulTetangga));
        }

        [$pegawai, $catatanBaris] = $this->pegawai($s);

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'sheet' => $s['nama'],
            'sumber' => $sumber,
            'catatan' => array_merge($catatan, $catatanBaris),
            'pegawai' => $pegawai,
        ];
    }

    /**
     * Satu pegawai = 2 baris: baris pertama berisi nomor, nama, dan data
     * jabatan; NIP ada di baris berikutnya pada kolom nama.
     */
    private function pegawai(array $s): array
    {
        if ($s['header'] === null) {
            throw new RuntimeException("Header tabel pegawai di sheet '{$s['nama']}' tidak ditemukan.");
        }

        $kolom = $this->kolomHeader($s['data'], $s['header']);
        foreach (['no', 'nama', 'jabatan', 'golongan', 'status'] as $wajib) {
            if (! isset($kolom[$wajib])) {
                throw new RuntimeException("Kolom '{$wajib}' tidak ditemukan di sheet '{$s['nama']}'.");
            }
        }

        $ambil = fn (int $r, string $k) => isset($kolom[$k]) ? trim((string) ($s['data'][$r][$kolom[$k]] ?? '')) : '';
        $pegawai = [];
        $catatan = [];

        foreach ($s['data'] as $r => $baris) {
            if ($r <= $s['header'] || ! is_numeric($ambil($r, 'no')) || ! preg_match('/\pL/u', $ambil($r, 'nama'))) {
                continue;
            }

            $nip = Normalisasi::nip($ambil($r + 1, 'nama'));
            $nuptk = Normalisasi::nuptk($ambil($r, 'nuptk'));
            $lp = strtoupper(substr($ambil($r, 'lp'), 0, 1));
            $jabatanMentah = trim(preg_split('/[&\/]/', $ambil($r, 'jabatan'))[0]);
            $golongan = Normalisasi::golongan(trim($ambil($r, 'golongan'), " -"));
            $status = $this->status($ambil($r, 'status'), $golongan);

            if (! in_array($lp, ['L', 'P'], true)) {
                $catatan[] = "baris {$r}: jenis kelamin tidak terbaca";
                $lp = null;
            }
            if ($status === null) {
                $catatan[] = "baris {$r}: status '{$ambil($r, 'status')}' tidak dikenali, dianggap Non-ASN";
                $status = 'non_asn';
            }

            $pegawai[] = [
                'baris' => $r,
                'nama' => $ambil($r, 'nama'),
                'nip' => strlen((string) $nip) === 18 ? $nip : null,
                'nuptk' => strlen((string) $nuptk) === 16 ? $nuptk : null,
                'l_p' => $lp,
                'jabatan' => Normalisasi::jabatan($jabatanMentah),
                'golongan' => $golongan ?: null,
                'status' => $status,
            ];
        }

        return [$pegawai, $catatan];
    }

    private function kolomHeader(array $data, int $header): array
    {
        $pola = [
            'no' => '/^No\.?$/i', 'nama' => '/^Nama/i', 'lp' => '/^L\s*\/\s*P$/i', 'nuptk' => '/NUPTK/i',
            'jabatan' => '/^Jabatan/i', 'golongan' => '/^Gol/i', 'status' => '/^Ket/i',
        ];
        $kolom = [];
        foreach ($data[$header] as $huruf => $nilai) {
            foreach ($pola as $kunci => $regex) {
                if (! isset($kolom[$kunci]) && preg_match($regex, trim((string) $nilai))) {
                    $kolom[$kunci] = $huruf;
                }
            }
        }

        return $kolom;
    }

    /**
     * Tulisan status di arsip: PNS, ASN (= PPPK), ASN PW (= PPPK paruh waktu),
     * GWB/PWB/GTT/PTT/honorer (= non-ASN).
     */
    private function status(string $teks, ?string $golongan): ?string
    {
        $teks = strtoupper($teks);

        // Non-ASN dicek dulu: "PWB" (penjaga wiyata bakti) jangan terbaca "PW".
        return match (true) {
            $teks === '' || $teks === '-' || (bool) preg_match('/\b(GWB|PWB|GTT|PTT|WB|NON|HONOR\w*)\b/', $teks) => 'non_asn',
            str_contains($teks, 'PW') || str_contains($teks, 'PARUH') => 'pppk_paruh_waktu',
            str_contains($teks, 'PNS') => 'pns',
            str_contains($teks, 'PPPK') || str_contains($teks, 'P3K') => 'pppk',
            // "ASN" dengan golongan PNS (mis. III/a) berarti PNS; selain itu PPPK.
            str_contains($teks, 'ASN') => str_contains((string) $golongan, '/') ? 'pns' : 'pppk',
            default => null,
        };
    }

    private function bulanTahun(string $bulan, string $tahun): ?array
    {
        $nomor = self::BULAN[strtoupper($bulan)] ?? null;

        return $nomor ? [$nomor, (int) $tahun] : null;
    }

    /**
     * "Sept 25.1" → [9, 2025]; "Mart 1" → [3, null]; "Sheet1" → null.
     */
    private function bulanDariNamaSheet(string $nama): ?array
    {
        if (! preg_match('/^\s*([A-Za-z]+)/', $nama, $m) || ! isset(self::BULAN[strtoupper($m[1])])) {
            return null;
        }
        $tahun = preg_match('/\b(20\d{2}|2\d)\b/', str_replace('.', ' ', $nama), $t)
            ? (strlen($t[1]) === 2 ? 2000 + (int) $t[1] : (int) $t[1])
            : null;

        return [self::BULAN[strtoupper($m[1])], $tahun];
    }
}
