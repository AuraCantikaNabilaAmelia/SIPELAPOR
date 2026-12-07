<?php

/*
 * Susunan laporan Mekanisme ke Disdikbud Kab. Pati (mengikuti file
 * MEKANISME_JUNI_2026_GUNUNGWUNGKAL.xls). Kalau Disdikbud mengganti format,
 * cukup ubah di sini: daftar kolom, aturan penggabungan, dan pemetaan baris.
 */

return [

    'instansi' => [
        'kabupaten' => 'PEMERINTAH KABUPATEN PATI',
        'dinas' => 'DINAS PENDIDIKAN DAN KEBUDAYAAN KABUPATEN PATI',
        'korwil' => 'KORWILCAM BIDANG PENDIDIKAN KEC. GUNUNGWUNGKAL',
        'unit_kerja' => 'KORWILCAM GUNUNGWUNGKAL',
        'kecamatan' => 'Gunungwungkal',
        'penanda_tangan_jabatan' => 'KORWILCAM',
    ],

    'pangkat' => [
        'I/a' => 'Juru Muda', 'I/b' => 'Juru Muda Tingkat I', 'I/c' => 'Juru', 'I/d' => 'Juru Tingkat I',
        'II/a' => 'Pengatur Muda', 'II/b' => 'Pengatur Muda Tingkat I', 'II/c' => 'Pengatur', 'II/d' => 'Pengatur Tingkat I',
        'III/a' => 'Penata Muda', 'III/b' => 'Penata Muda Tingkat I', 'III/c' => 'Penata', 'III/d' => 'Penata Tingkat I',
        'IV/a' => 'Pembina', 'IV/b' => 'Pembina Tingkat I', 'IV/c' => 'Pembina Utama Muda', 'IV/d' => 'Pembina Utama Madya',
        'IV/e' => 'Pembina Utama',
    ],

    // Kolom golongan PNS yang dipakai di semua lampiran.
    'golongan_pns' => [
        'I' => ['I/a', 'I/b', 'I/c', 'I/d'],
        'II' => ['II/a', 'II/b', 'II/c', 'II/d'],
        'III' => ['III/a', 'III/b', 'III/c', 'III/d'],
        'IV' => ['IV/a', 'IV/b', 'IV/c', 'IV/d', 'IV/e'],
    ],

    // Lampiran 1. Kunci = nilai kolom `apel_korwil.kolom`.
    'apel' => [
        'tidak_apel' => ['apel_pagi' => 'PAGI', 'apel_siang' => 'SIANG'],
        'keterangan_apel' => [
            'apel_I' => 'I', 'apel_S' => 'S', 'apel_CT' => 'CT', 'apel_CS' => 'CS', 'apel_CK' => 'CK', 'apel_DK' => 'DK',
            'apel_TL' => 'TL', 'apel_PSW' => 'PSW', 'apel_TPC' => 'TPC', 'apel_TK' => 'TK', 'apel_DL' => 'DL',
        ],
        'tidak_masuk_kerja' => ['kerja_jumlah' => 'MASUK'],
        'keterangan_kerja' => [
            'kerja_I' => 'I', 'kerja_S' => 'S', 'kerja_CT' => 'CT', 'kerja_CS' => 'CS', 'kerja_CK' => 'CK', 'kerja_DK' => 'DK',
            'kerja_TB' => 'TB', 'kerja_PC' => 'PC', 'kerja_TPC' => 'TPC', 'kerja_TK' => 'TK', 'kerja_DL' => 'DL',
        ],
    ],

    // Lampiran 2. Format asli hanya punya satu kolom PPPK berlabel IX.
    'realisasi_mutasi' => [
        'kolom_pppk' => ['IX'],
        'gabung_golongan' => ['I' => 'IX', 'V' => 'IX'],
    ],

    // Lampiran 3. Tiap baris berisi kode jabatan yang dijumlahkan ke baris itu.
    'rekap_asn' => [
        'kelompok' => [
            [
                'nomor' => '1',
                'judul' => 'Kantor',
                'baris' => [
                    'Korwilcam' => ['KORWILCAM'],
                    'Kasubag' => ['KASUBAG'],
                    'Pengawas TK' => ['PENGTK'],
                    'Penilik' => ['PENGSD'],
                    'Staf' => ['STAF'],
                ],
                'jumlah' => true,
            ],
            [
                'nomor' => '2',
                'judul' => null,
                'baris' => [
                    'Ka. SD Negeri' => ['KS'],
                    'Ka. SD Swasta' => [],
                    'DPK' => [],
                    'Guru Kelas' => ['GK', 'MULOK'],
                    'Guru OR' => ['PJOK'],
                    'Guru PAI' => ['GPAI'],
                    'Guru A. Kristen' => ['GPAK'],
                    'Guru A.Katolik' => ['GPAKAT'],
                    'Guru A. Hindu' => ['GPAH'],
                    'Guru A. Budha' => ['GPAB'],
                    'Teknis SD' => ['TDK'],
                    // Koreksi rencana.md: Penjaga SD masuk kelompok SD, bukan TK.
                    'Penjaga SD' => ['PNJ'],
                ],
                'jumlah' => false,
            ],
            [
                'nomor' => '3',
                'judul' => null,
                'baris' => ['Ka. TK' => [], 'Guru TK' => [], 'Kades' => []],
                'jumlah' => false,
            ],
        ],
        // Baris JUMLAH paling bawah menjumlah kelompok berikut (seperti format asli).
        'jumlah_bawah' => ['2', '3'],
        // Jabatan yang tidak punya baris sendiri di format asli; di halaman sistem tetap ditampilkan terpisah.
        'gabung_jabatan' => ['MULOK' => 'Guru Kelas'],
        'pendidikan' => ['SD', 'SMP', 'SMA', 'D1', 'D2', 'D3', 'S1', 'S2'],
        'gabung_pendidikan' => ['S3' => 'S2'],
    ],

    // Lampiran 4.
    'perkembangan' => [
        'kolom_pppk' => ['IX', 'V', 'I', 'paruh_waktu'],
        'cpns' => [
            'penambahan' => [
                '1. Pengangkatan Calon PNS baru',
                '2. Pemindahan CPNS baru dari Daerah/instansi lain.',
                '3. PPPK',
            ],
            'pengurangan' => [
                '1. Meninggal Dunia',
                '2. Dipindahkan/pindah ke Daerah/Instansi lain',
                '3. Berhenti atas permintaan sendiri',
                '4. Diberhentikan',
                '5. Diangkat menjadi PNS',
                '6. Lain - lain/ PPPK',
            ],
        ],
        'penambahan' => [
            'pengangkatan_pns' => '1. Pengangkatan PNS baru (dari CPNS)',
            'pemindahan_masuk' => '2. Pemindahan PNS baru dari daerah/instansi lain',
            'pppk' => '3. PPPK',
        ],
        'pengurangan' => [
            'meninggal' => '1. Meninggal Dunia',
            'pindah_keluar' => '2. Dipindahkan/pindah ke Daerah/instansi lain',
            'berhenti' => '3. Berhenti atas permintaan sendiri',
            'diberhentikan' => '4. Diberhentikan (tidak karena Pensiun)',
            'pensiun' => '5. Pensiun',
            'lain_lain' => '6. Lain - lain (PPPK)',
        ],
    ],
];
