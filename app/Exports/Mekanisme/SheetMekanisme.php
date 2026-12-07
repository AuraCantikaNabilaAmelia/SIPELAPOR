<?php

namespace App\Exports\Mekanisme;

use App\Models\RekapMekanisme;
use App\Services\Mekanisme\PenyajiMekanisme;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Dasar sheet lampiran Mekanisme: tiap sheet menyusun baris lewat tambah()
 * dan mencatat sel gabung, rentang tabel, dan lebar kolom.
 */
abstract class SheetMekanisme implements FromArray, WithEvents, WithTitle
{
    protected array $baris = [];

    protected array $gabung = [];

    protected array $lebar = [];

    protected int $barisJudul = 4;

    protected ?string $rentangTabel = null;

    protected ?string $rentangKepala = null;

    protected int $jumlahKolom;

    public function __construct(
        protected RekapMekanisme $rekap,
        protected PenyajiMekanisme $penyaji,
    ) {}

    abstract protected function susun(): void;

    public function array(): array
    {
        if (! $this->baris) {
            $this->susun();
        }

        return $this->baris;
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => fn (AfterSheet $event) => $this->rapikan($event->sheet->getDelegate())];
    }

    protected function tambah(array $isi = []): int
    {
        // Baris kosong [] dibuang Laravel Excel (dianggap "nol baris"), jadi diisi satu sel kosong.
        $this->baris[] = $isi === [] ? [''] : $isi;

        return count($this->baris);
    }

    protected function gabungkan(string $rentang): void
    {
        $this->gabung[] = $rentang;
    }

    protected function kolom(int $indeks): string
    {
        return Coordinate::stringFromColumnIndex($indeks);
    }

    /**
     * Angka di sel golongan ditulis "-" bila nol, seperti format asli.
     */
    protected function strip(int $nilai): int|string
    {
        return $nilai === 0 ? '-' : $nilai;
    }

    protected function bulanTahun(): string
    {
        return Str::upper($this->rekap->periode->namaBulan()).' '.$this->rekap->periode->tahun;
    }

    protected function tandaTangan(string $kolom, string $jabatan1, string $jabatan2): void
    {
        $ttd = $this->penyaji->penandaTangan();
        $indeks = Coordinate::columnIndexFromString($kolom) - 1;
        $baris = fn (string $teks) => array_pad([], $indeks, '') + [$indeks => $teks];

        $this->tambah();
        $this->tambah();
        $this->tambah($baris($jabatan1));
        $this->tambah($baris($jabatan2));
        $this->tambah();
        $this->tambah();
        $this->tambah();
        $this->tambah($baris($ttd['nama']));
        $this->tambah($baris($ttd['pangkat']));
        $this->tambah($baris('NIP. '.($ttd['nip'] ?? '')));
    }

    private function rapikan(Worksheet $sheet): void
    {
        foreach ($this->gabung as $rentang) {
            $sheet->mergeCells($rentang);
        }

        foreach ($this->lebar as $kolom => $lebar) {
            $sheet->getColumnDimension($kolom)->setWidth($lebar);
        }

        $sheet->getStyle('A1:A'.$this->barisJudul)->getFont()->setBold(true);
        $sheet->getStyle('A1:'.$this->kolom($this->jumlahKolom).$this->barisJudul)
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        if ($this->rentangTabel) {
            $gaya = $sheet->getStyle($this->rentangTabel);
            $gaya->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $gaya->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        }

        if ($this->rentangKepala) {
            $sheet->getStyle($this->rentangKepala)->getFont()->setBold(true);
            $sheet->getStyle($this->rentangKepala)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->getStyle('A1:'.$this->kolom($this->jumlahKolom).count($this->baris))->getFont()->setName('Arial')->setSize(9);
    }
}
