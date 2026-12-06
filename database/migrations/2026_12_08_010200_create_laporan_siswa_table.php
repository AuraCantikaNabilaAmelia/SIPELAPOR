<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_bulanan_id')->constrained('laporan_bulanan')->cascadeOnDelete();
            $table->unsignedTinyInteger('kelas');
            $table->unsignedSmallInteger('akhir_lalu_l')->default(0);
            $table->unsignedSmallInteger('akhir_lalu_p')->default(0);
            $table->boolean('akhir_lalu_terkunci')->default(true);
            $table->unsignedSmallInteger('masuk_l')->default(0);
            $table->unsignedSmallInteger('masuk_p')->default(0);
            $table->unsignedSmallInteger('keluar_l')->default(0);
            $table->unsignedSmallInteger('keluar_p')->default(0);
            $table->unsignedSmallInteger('akhir_ini_l')->default(0);
            $table->unsignedSmallInteger('akhir_ini_p')->default(0);
            $table->unsignedSmallInteger('absen_s')->default(0);
            $table->unsignedSmallInteger('absen_i')->default(0);
            $table->unsignedSmallInteger('absen_a')->default(0);
            $table->timestamps();

            $table->unique(['laporan_bulanan_id', 'kelas']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_siswa');
    }
};
