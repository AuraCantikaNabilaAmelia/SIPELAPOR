<?php

namespace App\Services\ImporPegawai;

/**
 * Normalisasi penulisan NIP, golongan, dan jabatan yang tidak seragam
 * di data asli sekolah (lihat docs/konteks-wawancara.md).
 */
class Normalisasi
{
    /** @var array<string, string> alias (sudah dirapikan) => nama baku ref_jabatan */
    private const ALIAS_JABATAN = [
        'KS' => 'Kepala Sekolah',
        'KEPALA SEKOLAH' => 'Kepala Sekolah',

        'GK' => 'Guru Kelas',
        'G KLS' => 'Guru Kelas',
        'G KELAS' => 'Guru Kelas',
        'GURU KLS' => 'Guru Kelas',
        'GURU KELAS' => 'Guru Kelas',

        'GPAI' => 'Guru Pendidikan Agama Islam',
        'G PAI' => 'Guru Pendidikan Agama Islam',
        'GURU PAI' => 'Guru Pendidikan Agama Islam',
        'GURU PENDIDIKAN AGAMA ISLAM' => 'Guru Pendidikan Agama Islam',

        'GPAK' => 'Guru Pendidikan Agama Kristen',
        'G PAK' => 'Guru Pendidikan Agama Kristen',
        'GURU PAK' => 'Guru Pendidikan Agama Kristen',
        'GURU PENDIDIKAN AGAMA KRISTEN' => 'Guru Pendidikan Agama Kristen',

        'GPAKAT' => 'Guru Pendidikan Agama Katolik',
        'GPAKT' => 'Guru Pendidikan Agama Katolik',
        'G PAKAT' => 'Guru Pendidikan Agama Katolik',
        'GURU PAKAT' => 'Guru Pendidikan Agama Katolik',
        'GURU PENDIDIKAN AGAMA KATOLIK' => 'Guru Pendidikan Agama Katolik',

        'GPAH' => 'Guru Pendidikan Agama Hindu',
        'G PAH' => 'Guru Pendidikan Agama Hindu',
        'GURU PAH' => 'Guru Pendidikan Agama Hindu',
        'GURU PENDIDIKAN AGAMA HINDU' => 'Guru Pendidikan Agama Hindu',

        'GPAB' => 'Guru Pendidikan Agama Budha',
        'GAB' => 'Guru Pendidikan Agama Budha',
        'G PAB' => 'Guru Pendidikan Agama Budha',
        'GURU PAB' => 'Guru Pendidikan Agama Budha',
        'GURU PENDIDIKAN AGAMA BUDHA' => 'Guru Pendidikan Agama Budha',
        'GURU PENDIDIKAN AGAMA BUDDHA' => 'Guru Pendidikan Agama Budha',

        'PJOK' => 'Guru PJOK',
        'GPJOK' => 'Guru PJOK',
        'G PJOK' => 'Guru PJOK',
        'GURU PJOK' => 'Guru PJOK',
        'GURU OR' => 'Guru PJOK',
        'GURU OLAHRAGA' => 'Guru PJOK',
        'G OR' => 'Guru PJOK',

        'MULOK' => 'Guru Muatan Lokal',
        'G MULOK' => 'Guru Muatan Lokal',
        'GURU MULOK' => 'Guru Muatan Lokal',
        'GURU MUATAN LOKAL' => 'Guru Muatan Lokal',

        'PENJAGA' => 'Penjaga Sekolah',
        'PENJAGA SEKOLAH' => 'Penjaga Sekolah',

        'TENDIK' => 'Tenaga Kependidikan (Tendik)',
        'TENAGA KEPENDIDIKAN' => 'Tenaga Kependidikan (Tendik)',
    ];

    /**
     * Hapus semua karakter selain angka (termasuk spasi dan titik).
     */
    public static function nip(?string $nip): ?string
    {
        if ($nip === null || trim($nip) === '') {
            return null;
        }

        $bersih = preg_replace('/\D/', '', $nip);

        return $bersih === '' ? null : $bersih;
    }

    /**
     * NUPTK hanya dirapikan (hapus spasi/titik), tidak diubah strukturnya.
     */
    public static function nuptk(?string $nuptk): ?string
    {
        if ($nuptk === null || trim($nuptk) === '') {
            return null;
        }

        $bersih = preg_replace('/\D/', '', $nuptk);

        return $bersih === '' ? null : $bersih;
    }

    /**
     * Rapikan penulisan golongan: "III/ B", "IIIA", "III A" -> "III/b".
     * Golongan PPPK tanpa huruf (I, V, IX) dikembalikan apa adanya (huruf besar).
     */
    public static function golongan(?string $golongan): ?string
    {
        if ($golongan === null || trim($golongan) === '') {
            return null;
        }

        $bersih = strtoupper(trim($golongan));
        $bersih = preg_replace('/\s+/', ' ', $bersih);

        if (preg_match('/^(IV|III|II|I)\s*\/?\s*([A-E])$/', $bersih, $cocok)) {
            return $cocok[1].'/'.strtolower($cocok[2]);
        }

        if (preg_match('/^(IX|V|I)$/', $bersih)) {
            return $bersih;
        }

        return $bersih;
    }

    /**
     * Petakan variasi penulisan jabatan ke nama baku ref_jabatan.
     * Kalau tidak dikenali, kembalikan versi rapi apa adanya (akan gagal
     * dicocokkan ke referensi dan ditandai error saat validasi baris).
     */
    public static function jabatan(?string $jabatan): ?string
    {
        if ($jabatan === null || trim($jabatan) === '') {
            return null;
        }

        $bersih = str_replace('.', '', $jabatan);
        $bersih = strtoupper(trim($bersih));
        $bersih = preg_replace('/\s+/', ' ', $bersih);

        return self::ALIAS_JABATAN[$bersih] ?? trim($jabatan);
    }
}
