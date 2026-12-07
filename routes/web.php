<?php

use App\Http\Controllers\ApelKorwilController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImporPegawaiController;
use App\Http\Controllers\LaporanBulananController;
use App\Http\Controllers\LaporanMasukController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PeriodeController;
use App\Http\Controllers\PersetujuanLaporanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReferensiController;
use App\Http\Controllers\RekapMekanismeController;
use App\Http\Controllers\RiwayatJabatanController;
use App\Http\Controllers\SekolahAktifController;
use App\Http\Controllers\SekolahController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PerubahanPegawaiController;
use App\Http\Controllers\ValidasiLaporanController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::put('/sekolah-aktif', [SekolahAktifController::class, 'update'])->name('sekolah-aktif.update');

    Route::get('/notifikasi/{id}', [NotifikasiController::class, 'buka'])->name('notifikasi.buka');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');

    // Detail & alur persetujuan laporan dipakai bersama operator, KS, dan Korwil;
    // hak akses dicek lewat LaporanBulananPolicy.
    Route::get('/laporan/{laporan}', [LaporanBulananController::class, 'show'])->name('laporan.show');
    Route::post('/laporan/{laporan}/ajukan', [PersetujuanLaporanController::class, 'ajukan'])->name('laporan.ajukan');
    Route::post('/laporan/{laporan}/setujui', [PersetujuanLaporanController::class, 'setujui'])->name('laporan.setujui');
    Route::post('/laporan/{laporan}/validasi', [PersetujuanLaporanController::class, 'validasi'])->name('laporan.validasi');
    Route::post('/laporan/{laporan}/kembalikan', [PersetujuanLaporanController::class, 'kembalikan'])->name('laporan.kembalikan');

    // Data sekolah: daftar & lihat untuk lingkup Korwil, kelola penuh khusus admin.
    Route::middleware('role:admin|operator_korwil|korwilcam')->group(function () {
        Route::get('/sekolah', [SekolahController::class, 'index'])->name('sekolah.index');
    });
    Route::middleware('role:admin')->group(function () {
        Route::get('/sekolah/baru', [SekolahController::class, 'create'])->name('sekolah.create');
        Route::post('/sekolah', [SekolahController::class, 'store'])->name('sekolah.store');
        Route::get('/sekolah/{sekolah}/ubah', [SekolahController::class, 'edit'])->name('sekolah.edit');
        Route::put('/sekolah/{sekolah}', [SekolahController::class, 'update'])->name('sekolah.update');
        Route::delete('/sekolah/{sekolah}', [SekolahController::class, 'destroy'])->name('sekolah.destroy');
    });
    Route::get('/sekolah/{sekolah}', [SekolahController::class, 'show'])->name('sekolah.show');

    // Pegawai & riwayat jabatan: admin kelola semua unit, operator_korwil hanya unit korwil.
    Route::middleware('role:admin|operator_korwil')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('pegawai', PegawaiController::class);
        Route::resource('pegawai.riwayat-jabatan', RiwayatJabatanController::class)
            ->except(['index', 'show']);
    });

    // Halaman admin (sebagian masih placeholder, lihat docs/rencana.md).
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/referensi', fn () => redirect()->route('admin.referensi.index', 'golongan'))
            ->name('referensi');
        Route::get('/referensi/{jenis}', [ReferensiController::class, 'index'])
            ->where('jenis', 'golongan|jabatan|mapel|status-kepegawaian|jenis-mutasi|item-inventaris')
            ->name('referensi.index');
        Route::post('/referensi/{jenis}', [ReferensiController::class, 'store'])
            ->where('jenis', 'golongan|jabatan|mapel|status-kepegawaian|jenis-mutasi|item-inventaris')
            ->name('referensi.store');
        Route::put('/referensi/{jenis}/{item}', [ReferensiController::class, 'update'])
            ->where('jenis', 'golongan|jabatan|mapel|status-kepegawaian|jenis-mutasi|item-inventaris')
            ->name('referensi.update');
        Route::delete('/referensi/{jenis}/{item}', [ReferensiController::class, 'destroy'])
            ->where('jenis', 'golongan|jabatan|mapel|status-kepegawaian|jenis-mutasi|item-inventaris')
            ->name('referensi.destroy');

        Route::get('/impor', [ImporPegawaiController::class, 'create'])->name('impor.index');
        Route::get('/impor/template', [ImporPegawaiController::class, 'template'])->name('impor.template');
        Route::post('/impor/preview', [ImporPegawaiController::class, 'preview'])->name('impor.preview');
        Route::post('/impor/simpan', [ImporPegawaiController::class, 'store'])->name('impor.store');

        Route::resource('pengguna', PenggunaController::class)->except('show')->parameters(['pengguna' => 'pengguna']);
        Route::patch('/pengguna/{pengguna}/status', [PenggunaController::class, 'ubahStatus'])->name('pengguna.status');
    });

    Route::get('/rekap-mekanisme/{rekap}/ekspor', [RekapMekanismeController::class, 'ekspor'])
        ->middleware('role:operator_korwil|korwilcam')
        ->name('rekap-mekanisme.ekspor');

    // Halaman operator Korwil.
    Route::middleware('role:operator_korwil')->prefix('korwil')->name('korwil.')->group(function () {
        Route::get('/periode', [PeriodeController::class, 'index'])->name('periode');
        Route::post('/periode', [PeriodeController::class, 'store'])->name('periode.store');
        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring');
        Route::get('/validasi', [ValidasiLaporanController::class, 'index'])->name('validasi');
        Route::get('/perubahan-pegawai', [PerubahanPegawaiController::class, 'index'])->name('perubahan-pegawai');
        Route::get('/apel', [ApelKorwilController::class, 'index'])->name('apel');
        Route::put('/apel', [ApelKorwilController::class, 'update'])->name('apel.update');

        Route::get('/rekap-mekanisme', [RekapMekanismeController::class, 'index'])->name('rekap-mekanisme');
        Route::post('/rekap-mekanisme/periode/{periode}/generate', [RekapMekanismeController::class, 'generate'])->name('rekap-mekanisme.generate');
        Route::post('/rekap-mekanisme/periode/{periode}/manual', [RekapMekanismeController::class, 'simpanManual'])->name('rekap-mekanisme.manual');
        Route::delete('/rekap-mekanisme/manual/{manual}', [RekapMekanismeController::class, 'hapusManual'])->name('rekap-mekanisme.manual.hapus');
        Route::post('/rekap-mekanisme/{rekap}/konfirmasi-keseimbangan', [RekapMekanismeController::class, 'konfirmasiKeseimbangan'])->name('rekap-mekanisme.konfirmasi');
        Route::post('/rekap-mekanisme/{rekap}/ajukan', [RekapMekanismeController::class, 'ajukan'])->name('rekap-mekanisme.ajukan');
    });

    // Halaman korwilcam.
    Route::middleware('role:korwilcam')->prefix('korwilcam')->name('korwilcam.')->group(function () {
        Route::get('/rekap-mekanisme', [RekapMekanismeController::class, 'index'])->name('rekap-mekanisme');
        Route::post('/rekap-mekanisme/{rekap}/setujui', [RekapMekanismeController::class, 'setujui'])->name('rekap-mekanisme.setujui');
        Route::post('/rekap-mekanisme/{rekap}/kembalikan', [RekapMekanismeController::class, 'kembalikan'])->name('rekap-mekanisme.kembalikan');
        Route::get('/laporan', [MonitoringController::class, 'index'])->name('laporan');
    });

    // Halaman operator sekolah.
    Route::middleware('role:operator_sekolah')->prefix('sekolah-saya')->name('sekolah-saya.')->group(function () {
        Route::get('/laporan', [LaporanBulananController::class, 'index'])->name('laporan');
        Route::put('/laporan/{laporan}/siswa', [LaporanBulananController::class, 'updateSiswa'])->name('laporan.siswa');
        Route::put('/laporan/{laporan}/agama', [LaporanBulananController::class, 'updateAgama'])->name('laporan.agama');
        Route::put('/laporan/{laporan}/pegawai', [LaporanBulananController::class, 'updatePegawai'])->name('laporan.pegawai');
        Route::post('/laporan/{laporan}/pegawai', [LaporanBulananController::class, 'storePegawaiBaru'])->name('laporan.pegawai.store');
        Route::delete('/laporan/{laporan}/pegawai/{baris}', [LaporanBulananController::class, 'destroyPegawaiBaru'])->name('laporan.pegawai.destroy');
        Route::put('/laporan/{laporan}/inventaris', [LaporanBulananController::class, 'updateInventaris'])->name('laporan.inventaris');

        Route::get('/riwayat', [LaporanBulananController::class, 'riwayat'])->name('riwayat');
    });

    // Halaman kepala sekolah.
    Route::middleware('role:kepala_sekolah')->prefix('sekolah-saya')->name('sekolah-saya.')->group(function () {
        Route::get('/laporan-masuk', [LaporanMasukController::class, 'index'])->name('laporan-masuk');
        Route::get('/riwayat-persetujuan', [LaporanMasukController::class, 'riwayat'])->name('riwayat-persetujuan');
    });
});

require __DIR__.'/auth.php';
