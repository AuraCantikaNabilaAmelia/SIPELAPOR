<?php

namespace App\Support;

class Romawi
{
    private const KELAS = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI'];

    /**
     * Angka kelas SD (1-6) ke angka romawi untuk tampilan.
     */
    public static function kelas(int $kelas): string
    {
        return self::KELAS[$kelas] ?? (string) $kelas;
    }
}
