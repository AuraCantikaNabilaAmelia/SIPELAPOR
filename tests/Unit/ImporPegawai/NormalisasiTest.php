<?php

namespace Tests\Unit\ImporPegawai;

use App\Services\ImporPegawai\Normalisasi;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NormalisasiTest extends TestCase
{
    #[DataProvider('contohNip')]
    public function test_normalisasi_nip(?string $input, ?string $diharapkan): void
    {
        $this->assertSame($diharapkan, Normalisasi::nip($input));
    }

    public static function contohNip(): array
    {
        return [
            'dengan spasi' => ['19900101 202001 1 001', '199001012020011001'],
            'dengan titik' => ['1990.0101.202001.1.001', '199001012020011001'],
            'sudah bersih' => ['199001012020011001', '199001012020011001'],
            'kosong' => [null, null],
            'string kosong' => ['', null],
            'hanya spasi' => ['   ', null],
        ];
    }

    #[DataProvider('contohGolongan')]
    public function test_normalisasi_golongan(?string $input, ?string $diharapkan): void
    {
        $this->assertSame($diharapkan, Normalisasi::golongan($input));
    }

    public static function contohGolongan(): array
    {
        return [
            'slash dengan spasi' => ['III/ B', 'III/b'],
            'tanpa slash tanpa spasi' => ['IIIA', 'III/a'],
            'spasi pengganti slash' => ['III A', 'III/a'],
            'golongan IV' => ['IV/ E', 'IV/e'],
            'golongan IV tanpa slash' => ['IVE', 'IV/e'],
            'golongan II' => ['II B', 'II/b'],
            'golongan I' => ['I D', 'I/d'],
            'pppk IX' => ['ix', 'IX'],
            'pppk V' => [' v ', 'V'],
            'pppk I' => ['i', 'I'],
            'kosong' => [null, null],
        ];
    }

    #[DataProvider('contohJabatan')]
    public function test_normalisasi_jabatan(?string $input, ?string $diharapkan): void
    {
        $this->assertSame($diharapkan, Normalisasi::jabatan($input));
    }

    public static function contohJabatan(): array
    {
        return [
            'singkatan kapital' => ['G KLS', 'Guru Kelas'],
            'dengan titik' => ['G. Kls', 'Guru Kelas'],
            'dengan titik dan kata lengkap' => ['G. Kelas', 'Guru Kelas'],
            'sudah baku' => ['Kepala Sekolah', 'Kepala Sekolah'],
            'pjok disingkat' => ['PJOK', 'Guru PJOK'],
            'guru or' => ['Guru OR', 'Guru PJOK'],
            'gpjok' => ['GPJOK', 'Guru PJOK'],
            'agama budha' => ['GPAB', 'Guru Pendidikan Agama Budha'],
            'agama katolik' => ['G. PAKAT', 'Guru Pendidikan Agama Katolik'],
            'agama hindu' => ['GPAH', 'Guru Pendidikan Agama Hindu'],
            'tidak dikenali dikembalikan apa adanya' => ['Jabatan Aneh', 'Jabatan Aneh'],
            'kosong' => [null, null],
        ];
    }

    public function test_normalisasi_nuptk_hapus_spasi_dan_titik(): void
    {
        $this->assertSame('1234567890123456', Normalisasi::nuptk('1234.5678.9012.3456'));
        $this->assertNull(Normalisasi::nuptk(null));
    }
}
