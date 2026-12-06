<?php

namespace Database\Seeders;

use App\Models\RefJenisMutasi;
use Illuminate\Database\Seeder;

/**
 * 39 jenis SK sesuai sheet "2. REALISASI MUTASI" di laporan Mekanisme.
 */
class RefJenisMutasiSeeder extends Seeder
{
    private const JENIS = [
        'Surat Keputusan Pengangkatan Pegawai Baru (Calon Pegawai Negeri Sipil)',
        'Surat Keputusan Pengangkatan Calon Pegawai Negeri Sipil menjadi Pegawai Negeri Sipil',
        'Surat Keputusan Pengangkatan PPPK',
        'Surat Keputusan Kenaikan Pangkat',
        'Surat Keputusan Penurunan Pangkat',
        'Surat Keputusan Pengangkatan dalam atau Pemberhentian dari Jabatan',
        'Surat Keputusan Pemindahan Wilayah Kerja',
        'Surat Keputusan Perpindahan antar Instansi',
        'Surat Keputusan Peninjauan Masa Kerja',
        'Surat Keputusan Cuti di Luar Tanggungan Negara',
        'Surat Keputusan Hukuman Jabatan / Hukuman Disiplin ASN',
        'Surat Keputusan Pemberian Tanda Jasa',
        'Surat Keputusan Perbantuan kepada Daerah Otonom / Instansi Lain',
        'Surat Keputusan Penarikan Kembali dari Perbantuan',
        'Surat Keputusan Pemberian Uang Tunggu sebagai ASN',
        'Surat Keputusan Pemberhentian sebagai ASN',
        'Surat Keputusan Pemberhentian Sementara',
        'Surat Keputusan Pengangkatan / Pemberhentian sebagai Pejabat Negara',
        'Surat Keputusan Pembebasan dari Jabatan Organik karena Diangkat menjadi Pejabat Negara',
        'Surat Keputusan Bebas Tugas Menjelang Pensiun',
        'Surat Keputusan Kembalinya Pegawai Negeri Sipil yang Dinyatakan Hilang',
        'Surat Keputusan Penggantian Nama',
        'Surat Keputusan Pensiun',
        'Berita Acara Pengambilan Sumpah / Janji ASN',
        'Surat Izin Menjadi Anggota Partai Politik atau Golongan Karya',
        'Surat Penolakan Permintaan Izin untuk Menjadi Anggota Partai Politik atau Golongan Karya',
        'Surat Pencabutan Izin Menjadi Anggota Partai Politik atau Golongan Karya',
        'Surat Keterangan Meninggal Dunia / Hilang',
        'Surat Keterangan Mutasi Keluarga',
        'Surat Keterangan Peningkatan Pendidikan',
        'Surat Keputusan Kenaikan Gaji Berkala',
        'KARPEG',
        'KARIS / KARSU',
        'TASPEN',
        'STTPL',
        'Ralat Surat Keputusan Kenaikan Pangkat',
        'Lain-lain Kenaikan Jabatan Fungsional Pustakawan',
        'Kenaikan Pangkat Anumerta',
        'Surat Tanda Lulus Ujian Dinas',
    ];

    public function run(): void
    {
        foreach (self::JENIS as $i => $nama) {
            RefJenisMutasi::firstOrCreate(
                ['nomor_urut' => $i + 1],
                ['nama' => $nama]
            );
        }
    }
}
