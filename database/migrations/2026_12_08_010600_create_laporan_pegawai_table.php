<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_pegawai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_bulanan_id')->constrained('laporan_bulanan')->cascadeOnDelete();
            $table->foreignId('pegawai_id')->constrained('pegawai');
            $table->foreignId('riwayat_jabatan_id')->nullable()->constrained('riwayat_jabatan')->nullOnDelete();
            $table->foreignId('status_kepegawaian_id')->nullable()->constrained('ref_status_kepegawaian');
            $table->enum('status_konfirmasi', ['tetap', 'baru', 'mutasi_keluar', 'pensiun', 'meninggal', 'berhenti'])->nullable();
            $table->text('alasan')->nullable();
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->string('kelas_diajar', 20)->nullable();
            $table->foreignId('mapel_id')->nullable()->constrained('ref_mapel');
            $table->unsignedSmallInteger('jam_mengajar')->nullable();
            $table->unsignedSmallInteger('absen_s')->default(0);
            $table->unsignedSmallInteger('absen_i')->default(0);
            $table->unsignedSmallInteger('absen_a')->default(0);
            $table->boolean('is_dikonfirmasi')->default(false);
            $table->timestamps();

            $table->unique(['laporan_bulanan_id', 'pegawai_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_pegawai');
    }
};
