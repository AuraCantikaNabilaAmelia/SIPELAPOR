<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RefJenisMutasi extends Model
{
    protected $table = 'ref_jenis_mutasi';

    protected $fillable = ['nomor_urut', 'nama'];

    // Nama persis seperti di RefJenisMutasiSeeder (sheet Realisasi Mutasi).
    public const PENGANGKATAN_CPNS = 'Surat Keputusan Pengangkatan Pegawai Baru (Calon Pegawai Negeri Sipil)';
    public const CPNS_MENJADI_PNS = 'Surat Keputusan Pengangkatan Calon Pegawai Negeri Sipil menjadi Pegawai Negeri Sipil';
    public const PENGANGKATAN_PPPK = 'Surat Keputusan Pengangkatan PPPK';
    public const KENAIKAN_PANGKAT = 'Surat Keputusan Kenaikan Pangkat';
    public const PENGANGKATAN_PEMBERHENTIAN_JABATAN = 'Surat Keputusan Pengangkatan dalam atau Pemberhentian dari Jabatan';
    public const PEMINDAHAN_WILAYAH_KERJA = 'Surat Keputusan Pemindahan Wilayah Kerja';
    public const PERPINDAHAN_ANTAR_INSTANSI = 'Surat Keputusan Perpindahan antar Instansi';
    public const PEMBERHENTIAN_ASN = 'Surat Keputusan Pemberhentian sebagai ASN';
    public const PENSIUN = 'Surat Keputusan Pensiun';
    public const MENINGGAL_DUNIA = 'Surat Keterangan Meninggal Dunia / Hilang';

    public static function cari(?string $nama): ?int
    {
        return $nama ? self::where('nama', $nama)->value('id') : null;
    }
}
