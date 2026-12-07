# SIPELAPOR

Sistem Pelaporan Bulanan Sekolah & Rekap Mekanisme — Korwilcam Bidang Pendidikan Kecamatan Gunungwungkal, Kabupaten Pati.

## Deskripsi

Setiap bulan 20 SD di Kecamatan Gunungwungkal mengirim laporan bulanan (data siswa, pegawai, dan inventaris) ke Korwilcam. Selama ini laporan dikirim dalam bentuk cetak atau Excel dengan format berbeda-beda, perubahan pegawai dicek manual, dan laporan **Mekanisme** kepegawaian ke Dinas Pendidikan dan Kebudayaan Kabupaten Pati dihitung manual.

SIPELAPOR menyeragamkan laporan bulanan, mendeteksi perubahan pegawai secara otomatis dengan membandingkan laporan bulan ini dengan bulan lalu, dan menyusun 4 lampiran Mekanisme yang bisa diekspor ke Excel.

## Fitur per peran

| Peran | Fitur |
|---|---|
| **Operator Sekolah** | Mengisi laporan bulanan: siswa per kelas (akhir bulan dihitung otomatis), siswa per agama, pramuka, inventaris, dan data pegawai. Setiap pegawai wajib dikonfirmasi (tetap, naik pangkat, mutasi, pensiun, dll.) sebelum laporan bisa diajukan, sehingga laporan tidak lagi disalin dari bulan lalu. Laporan lalu diajukan ke kepala sekolah. |
| **Kepala Sekolah** | Memeriksa laporan sekolahnya, lalu menyetujui (dikirim ke Korwil) atau mengembalikan dengan catatan. Kepala sekolah berstatus Plt di dua sekolah bisa berpindah sekolah aktif. |
| **Operator Korwil** | Membuka periode laporan, memantau status setor 20 SD, memvalidasi atau mengembalikan laporan, dan melihat ringkasan perubahan pegawai. Juga mengisi lampiran Apel, membuat Rekap Mekanisme (dengan cek keseimbangan dan input manual Realisasi Mutasi), lalu mengajukannya ke Korwilcam. |
| **Korwilcam** | Melihat dasbor dan status laporan sekolah, menyetujui atau mengembalikan Rekap Mekanisme, dan mengunduh file Excel Mekanisme. |
| **Admin** | Mengelola master sekolah, pegawai & riwayat jabatan, dan data referensi (golongan, jabatan, mapel, status kepegawaian, jenis mutasi, item inventaris). Juga mengimpor data pegawai dari Excel serta mengelola pengguna & peran (akun berriwayat hanya bisa dinonaktifkan). |

Fitur inti:

- **Deteksi perubahan pegawai.** Laporan dibandingkan per pegawai dengan periode sebelumnya. Hasilnya: pegawai masuk, keluar, mutasi antar sekolah, naik pangkat, ganti jabatan, atau ganti status (mis. non-ASN → PPPK). Setiap perubahan dipetakan ke 39 jenis SK, dan perubahan diterapkan ke data induk saat laporan divalidasi.
- **Rekap Mekanisme.** Dibuat dari laporan yang sudah divalidasi, terdiri dari:
  1. Apel;
  2. Realisasi Mutasi (jenis SK × golongan);
  3. Rekap ASN (jabatan × golongan, PPPK, pendidikan, L/P);
  4. Perkembangan (penambahan & pengurangan ASN).

  Diekspor ke satu file Excel 4 sheet mengikuti format Disdikbud.
- **Notifikasi dan riwayat status** di setiap tahap persetujuan.

## Teknologi

- Laravel 13 (PHP 8.3), MySQL
- Laravel Breeze (Blade + Tailwind CSS, Alpine.js)
- spatie/laravel-permission (peran)
- maatwebsite/excel (impor dan ekspor Excel)

## Persyaratan

- PHP 8.3 atau lebih baru, dengan ekstensi `pdo_mysql`, `pdo_sqlite` (untuk test), `zip`, `gd`, dan `fileinfo`
- Composer 2
- Node.js 20 atau lebih baru beserta npm
- MySQL 8 (atau MariaDB 10.6+)

## Instalasi

1. Clone repository lalu masuk ke foldernya:
   ```bash
   git clone https://github.com/AuraCantikaNabilaAmelia/SIPELAPOR.git
   cd SIPELAPOR
   ```
2. Install dependency:
   ```bash
   composer install
   npm install
   ```
3. Salin `.env.example` menjadi `.env`, lalu atur koneksi database (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`):
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Buat database kosong bernama `sipelapor` di MySQL, lalu jalankan migrasi beserta data contoh:
   ```bash
   php artisan migrate --seed
   ```
5. Build asset dan jalankan server:
   ```bash
   npm run build
   php artisan serve
   ```
6. Buka `http://127.0.0.1:8000`.

Untuk mengembalikan data contoh ke kondisi awal kapan saja: `php artisan migrate:fresh --seed`.

## Akun demo

Semua akun memakai kata sandi **`password`**.

| Peran | Email | Keterangan |
|---|---|---|
| Admin | `admin@sipelapor.test` | |
| Operator Korwil | `operator.korwil@sipelapor.test` | |
| Korwilcam | `korwilcam@sipelapor.test` | |
| Kepala Sekolah | `kepsek@sipelapor.test` | Plt di dua SD pertama (SD Negeri Bancak 01 & SD Negeri Gadu 01) |
| Operator Sekolah | `operator.sekolah@sipelapor.test` | SD Negeri Bancak 01 |

## Alur singkat

1. **Operator Korwil** membuka periode (mis. Juli 2026). Draft laporan ke-20 SD terisi otomatis dari laporan bulan sebelumnya.
2. **Operator Sekolah** memperbarui data, mengonfirmasi status setiap pegawai, lalu mengajukan laporan ke kepala sekolah.
3. **Kepala Sekolah** menyetujui laporan, sehingga laporan terkirim ke Korwil.
4. **Operator Korwil** memvalidasi laporan. Perubahan pegawai tercatat dan diterapkan ke data induk.
5. Setelah ke-20 laporan divalidasi, **Operator Korwil** membuat Rekap Mekanisme dan mengajukannya.
6. **Korwilcam** menyetujui rekap, lalu file Excel Mekanisme bisa diunduh.

## Perintah tambahan

```bash
# Menjalankan seluruh test (memakai SQLite in-memory, tidak menyentuh database MySQL)
php artisan test

# Uji deteksi perubahan dengan arsip laporan bulanan asli satu sekolah.
# Data dimuat ke database sementara di memori lalu dibuang; nama di output disamarkan.
php artisan arsip:uji-deteksi path/ke/arsip.xlsx --rinci

# Memastikan tidak ada NIP/NUPTK atau nama dari arsip asli yang terbawa ke kode
# (hanya menampilkan lokasi temuan, tanpa nilainya)
php artisan data:cek-kebocoran --sumber=folder/arsip
```

## Catatan data

Seluruh data contoh (sekolah, pegawai, NIP, akun) adalah data dummy. Arsip laporan asli dari sekolah hanya dipakai secara lokal untuk pengujian dan **tidak disertakan** di repository ini.
