<?php

namespace App\Services\Mekanisme;

/**
 * Kunci kolom golongan yang dipakai Perkembangan & cek keseimbangan:
 * kode golongan PNS (III/a) / PPPK (IX), atau 'paruh_waktu' untuk PPPK paruh waktu.
 */
class KolomMekanisme
{
    public const PARUH_WAKTU = 'paruh_waktu';

    public const TANPA_GOLONGAN = 'tanpa_golongan';

    public static function untuk(?string $kodeStatus, ?string $kodeGolongan): string
    {
        if ($kodeStatus === 'pppk_paruh_waktu') {
            return self::PARUH_WAKTU;
        }

        return $kodeGolongan ?? self::TANPA_GOLONGAN;
    }

    /**
     * @return array<int, string>
     */
    public static function golonganPns(): array
    {
        return array_merge(...array_values(config('mekanisme.golongan_pns')));
    }

    /**
     * @return array<int, string>
     */
    public static function perkembangan(): array
    {
        return array_merge(self::golonganPns(), config('mekanisme.perkembangan.kolom_pppk'));
    }

    public static function label(string $kolom): string
    {
        return match ($kolom) {
            self::PARUH_WAKTU => 'PPPK Paruh Waktu',
            self::TANPA_GOLONGAN => 'Tanpa golongan',
            default => in_array($kolom, self::golonganPns(), true) ? $kolom : "PPPK {$kolom}",
        };
    }
}
