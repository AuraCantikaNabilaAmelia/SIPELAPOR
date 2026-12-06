<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai', function (Blueprint $table) {
            $table->id();
            $table->string('nip', 18)->nullable()->unique();
            $table->string('nuptk', 16)->nullable();
            $table->string('nama', 150);
            $table->enum('l_p', ['L', 'P']);
            $table->string('agama', 20)->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->enum('tingkat_pendidikan', ['SD', 'SMP', 'SMA', 'D1', 'D2', 'D3', 'S1', 'S2', 'S3'])->nullable();
            $table->string('jurusan_gelar', 100)->nullable();
            $table->smallInteger('tahun_ijazah')->nullable();
            $table->foreignId('status_kepegawaian_id')->constrained('ref_status_kepegawaian');
            $table->date('mulai_bekerja_pertama')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai');
    }
};
