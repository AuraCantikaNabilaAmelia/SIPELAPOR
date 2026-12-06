<?php

namespace App\Exports\Sheets;

use App\Models\RefGolongan;
use App\Models\RefJabatan;
use App\Models\RefStatusKepegawaian;
use App\Models\Sekolah;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Sheet utama tempat admin mengisi data pegawai. Baris contoh memakai NPSN,
 * jabatan, golongan, dan status kepegawaian yang benar-benar ada di database
 * supaya langsung lolos pratinjau kalau diunggah apa adanya.
 */
class DataPegawaiSheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    public function title(): string
    {
        return 'Data Pegawai';
    }

    public function array(): array
    {
        $sekolah = Sekolah::orderBy('id')->take(2)->get();
        $npsnSatu = $sekolah->get(0)?->npsn ?? '20331712';
        $npsnDua = $sekolah->get(1)?->npsn ?? $npsnSatu;

        $jabatanGuru = RefJabatan::where('kategori', 'sekolah')->where('kode', 'GK')->value('nama') ?? 'Guru Kelas';
        $jabatanPenjaga = RefJabatan::where('kategori', 'sekolah')->where('kode', 'PNJ')->value('nama') ?? 'Penjaga Sekolah';
        $statusPns = RefStatusKepegawaian::where('kode', 'pns')->value('nama') ?? 'PNS';
        $statusNonAsn = RefStatusKepegawaian::where('kode', 'non_asn')->value('nama') ?? 'Non-ASN';
        $golongan = RefGolongan::where('kode', 'III/b')->value('kode') ?? 'III/b';

        return [
            [
                'NPSN Sekolah', 'NIP', 'NUPTK', 'Nama', 'L/P', 'Agama', 'Tempat Lahir',
                'Tanggal Lahir', 'Tingkat Pendidikan', 'Jurusan/Gelar', 'Tahun Ijazah',
                'Status Kepegawaian', 'Jabatan', 'Golongan', 'TMT Golongan',
                'Nomor SK', 'Tanggal SK', 'Mulai Bekerja Pertama',
            ],
            [
                $npsnSatu, '199001012020011001', '1234567890123456', 'Contoh Nama, S.Pd.', 'P',
                'Islam', 'Pati', '1985-01-01', 'S1', 'PGSD', '2008',
                $statusPns, $jabatanGuru, $golongan, '2022-04-01', '800/123/2022', '2022-04-01', '2010-01-01',
            ],
            [
                $npsnDua, '', '', 'Contoh Non-ASN', 'L',
                'Islam', 'Pati', '1990-05-10', 'SMA', '', '',
                $statusNonAsn, $jabatanPenjaga, '', '', '', '', '2020-01-01',
            ],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
