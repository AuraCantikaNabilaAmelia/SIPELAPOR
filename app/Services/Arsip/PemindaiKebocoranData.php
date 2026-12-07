<?php

namespace App\Services\Arsip;

use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

/**
 * Mencari NIP/NUPTK dan nama dari arsip asli (docs/data) yang terbawa ke kode.
 * Pembanding hanya disimpan di memori; hasil hanya berisi lokasi, tidak pernah
 * nilainya, supaya laporan pemindaian aman ditampilkan.
 */
class PemindaiKebocoranData
{
    /** Folder & file yang ikut Git dan dipindai. */
    public const LOKASI = ['app', 'tests', 'database', 'config', 'resources', 'routes', 'lang', 'README.md', '.env.example'];

    private const EKSTENSI = ['php', 'md', 'js', 'json', 'css', 'txt', 'csv', 'yml', 'yaml', 'example'];

    /** Gelar/sebutan di depan nama yang dibuang sebelum dibandingkan. */
    private const AWALAN = ['DRS', 'DRA', 'DR', 'IR', 'HJ', 'H', 'KH', 'BPK', 'IBU', 'SDR', 'SDRI'];

    /**
     * Kata label/jabatan yang ikut tertulis di kolom "Nama" atau di atas "NIP"
     * (mis. "Kepala Sekolah", "Guru Kelas"); calon yang memuatnya bukan nama orang.
     */
    private const KATA_LABEL = [
        'KEPALA', 'SEKOLAH', 'GURU', 'KELAS', 'PENJAGA', 'PANGKAT', 'GOL', 'GOLONGAN', 'JABATAN', 'NIP', 'NUPTK',
        'PENGAWAS', 'PENILIK', 'KOORDINATOR', 'KORWIL', 'KORWILCAM', 'BIDANG', 'PENDIDIKAN', 'KECAMATAN', 'KABUPATEN',
        'DINAS', 'UNIT', 'SATUAN', 'TENAGA', 'KEPENDIDIKAN', 'TENDIK', 'OPERATOR', 'STAF', 'NEGERI', 'SD', 'TK',
        'MENGETAHUI', 'JUMLAH', 'NAMA', 'NO', 'KETERANGAN', 'PLT', 'PNS', 'PPPK', 'ASN', 'HONORER', 'AGAMA', 'PJOK', 'MULOK',
    ];

    /**
     * @return array{sumber: array{file: int, nomor: int, nama: int}, temuan: list<array{path: string, baris: int, jenis: string}>}
     */
    public function pindai(string $folderSumber, string $akar, array $lokasi = self::LOKASI): array
    {
        $pembanding = $this->pembanding($folderSumber);
        $temuan = [];

        foreach ($this->fileKode($akar, $lokasi) as $file) {
            foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $i => $baris) {
                foreach ($this->cocok($baris, $pembanding) as $jenis) {
                    $temuan[] = ['path' => str_replace('\\', '/', substr($file, strlen(rtrim($akar, '\\/')) + 1)), 'baris' => $i + 1, 'jenis' => $jenis];
                }
            }
        }

        return [
            'sumber' => ['file' => $pembanding['file'], 'nomor' => count($pembanding['nomor']), 'nama' => count($pembanding['nama'])],
            'temuan' => $temuan,
        ];
    }

    /**
     * Nomor 16–18 digit dari semua sel, dan nama dari kolom "Nama" tabel
     * pegawai serta nama di atas baris "NIP" pada blok tanda tangan.
     *
     * @return array{file: int, nomor: array<string, true>, nama: array<string, true>}
     */
    public function pembanding(string $folderSumber): array
    {
        if (! is_dir($folderSumber)) {
            throw new RuntimeException("Folder sumber tidak ditemukan: {$folderSumber}");
        }

        $hasil = ['file' => 0, 'nomor' => [], 'nama' => []];
        $pangkat = array_map('strtoupper', array_values(config('mekanisme.pangkat', [])));

        foreach (glob(rtrim($folderSumber, '\\/').'/*.{xls,xlsx}', GLOB_BRACE) as $file) {
            $reader = IOFactory::createReaderForFile($file);
            $reader->setReadDataOnly(true);
            $hasil['file']++;

            foreach ($reader->load($file)->getAllSheets() as $sheet) {
                $data = $sheet->toArray(null, false, false, true);
                $kolomNama = [];

                foreach ($data as $r => $baris) {
                    foreach ($baris as $kolom => $nilai) {
                        $teks = $this->teksSel($nilai);
                        foreach ($this->nomorDalam($teks) as $nomor) {
                            $hasil['nomor'][$nomor] = true;
                        }

                        if (preg_match('/^nama(\s*(\/|dan)\s*nip|\s+lengkap|\s+pegawai)?$/i', $teks)) {
                            $kolomNama[$kolom] = $r;
                        } elseif (isset($kolomNama[$kolom]) && $r > $kolomNama[$kolom]) {
                            $this->tambahNama($hasil['nama'], $teks);
                        }

                        // Blok tanda tangan: nama 1–2 baris di atas "NIP." (baris tengah biasanya pangkat).
                        if (preg_match('/^NIP\b/i', $teks)) {
                            foreach ([$r - 1, $r - 2] as $atas) {
                                $calon = $this->teksSel($data[$atas][$kolom] ?? null);
                                if ($calon !== '' && ! in_array(strtoupper($calon), $pangkat, true)) {
                                    $this->tambahNama($hasil['nama'], $calon);
                                    break;
                                }
                            }
                        }
                    }
                }
            }
        }

        return $hasil;
    }

    /**
     * Huruf besar, gelar setelah koma & awalan gelar dibuang, selain huruf jadi spasi.
     */
    public static function normalkanNama(string $nama): string
    {
        $nama = preg_replace('/,.*$/s', '', $nama);
        $kata = preg_split('/[^A-Z]+/', strtoupper($nama), -1, PREG_SPLIT_NO_EMPTY);
        while ($kata && in_array($kata[0], self::AWALAN, true)) {
            array_shift($kata);
        }

        return implode(' ', $kata);
    }

    /**
     * @return list<string> jenis temuan pada satu baris kode
     */
    private function cocok(string $baris, array $pembanding): array
    {
        $jenis = [];
        foreach ($this->nomorDalam($baris) as $nomor) {
            if (isset($pembanding['nomor'][$nomor])) {
                $jenis[] = strlen($nomor) === 18 ? 'NIP 18 digit' : (strlen($nomor) === 16 ? 'NUPTK 16 digit' : 'nomor '.strlen($nomor).' digit');
            }
        }

        $teks = ' '.implode(' ', preg_split('/[^A-Z]+/', strtoupper($baris), -1, PREG_SPLIT_NO_EMPTY)).' ';
        if (trim($teks) !== '') {
            foreach ($pembanding['nama'] as $nama => $_) {
                if (str_contains($teks, " {$nama} ")) {
                    $jenis[] = 'nama';
                }
            }
        }

        return $jenis;
    }

    /**
     * Deret angka (boleh dipisah spasi/titik) yang panjangnya 16–18 digit.
     *
     * @return list<string>
     */
    private function nomorDalam(string $teks): array
    {
        preg_match_all('/\d[\d .]{14,26}\d/', $teks, $m);

        return array_values(array_filter(
            array_map(fn ($s) => preg_replace('/\D/', '', $s), $m[0]),
            fn ($d) => strlen($d) >= 16 && strlen($d) <= 18,
        ));
    }

    private function tambahNama(array &$nama, string $teks): void
    {
        $normal = self::normalkanNama($teks);
        $kata = $normal === '' ? [] : explode(' ', $normal);

        // Satu kata minimal 5 huruf, supaya singkatan/kode jabatan tidak ikut.
        if ($kata && (count($kata) >= 2 || strlen($normal) >= 5) && ! array_intersect($kata, self::KATA_LABEL)) {
            $nama[$normal] = true;
        }
    }

    private function teksSel(mixed $nilai): string
    {
        // NIP yang tersimpan sebagai angka di Excel.
        if (is_float($nilai) && $nilai >= 1e15) {
            return sprintf('%.0f', $nilai);
        }

        return trim(preg_replace('/\s+/', ' ', (string) $nilai));
    }

    /**
     * @return list<string>
     */
    private function fileKode(string $akar, array $lokasi): array
    {
        $file = [];
        foreach ($lokasi as $l) {
            $path = rtrim($akar, '\\/').'/'.$l;
            if (is_file($path)) {
                $file[] = $path;
            } elseif (is_dir($path)) {
                foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS)) as $f) {
                    if (in_array(strtolower($f->getExtension()), self::EKSTENSI, true)) {
                        $file[] = $f->getPathname();
                    }
                }
            }
        }
        sort($file);

        return $file;
    }
}
