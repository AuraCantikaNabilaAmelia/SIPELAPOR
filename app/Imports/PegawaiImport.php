<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Baca berkas Excel apa adanya (array per baris, per kolom) tanpa transformasi
 * heading, supaya urutan kolom template tetap bisa diandalkan oleh
 * ImporPegawaiService. Baris 1 (header) dilewati.
 *
 * Template punya sheet bantuan (Daftar Sekolah, Jabatan, Golongan, Status
 * Kepegawaian) selain sheet data utama "Data Pegawai" — hanya sheet pertama
 * (yang di template resmi bernama "Data Pegawai") yang dibaca sebagai data.
 */
class PegawaiImport implements ToCollection, WithMultipleSheets
{
    use Importable;

    public array $baris = [];

    public function sheets(): array
    {
        return [0 => $this];
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows->skip(1) as $row) {
            if ($row->filter(fn ($v) => trim((string) $v) !== '')->isEmpty()) {
                continue;
            }

            $this->baris[] = $row->map(function ($v) {
                if ($v instanceof \DateTimeInterface) {
                    return $v->format('Y-m-d');
                }

                return $v === null ? null : (string) $v;
            })->all();
        }
    }
}
