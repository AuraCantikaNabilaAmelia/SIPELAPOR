<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perubahan_pegawai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawai');
            $table->foreignId('periode_id')->constrained('periode');
            $table->enum('jenis_perubahan', [
                'masuk', 'keluar', 'mutasi_antar_sekolah', 'naik_pangkat', 'ganti_jabatan', 'ganti_status', 'tetap',
            ]);
            $table->foreignId('sekolah_asal_id')->nullable()->constrained('sekolah');
            $table->foreignId('sekolah_tujuan_id')->nullable()->constrained('sekolah');
            $table->foreignId('golongan_lama_id')->nullable()->constrained('ref_golongan');
            $table->foreignId('golongan_baru_id')->nullable()->constrained('ref_golongan');
            $table->foreignId('jabatan_lama_id')->nullable()->constrained('ref_jabatan');
            $table->foreignId('jabatan_baru_id')->nullable()->constrained('ref_jabatan');
            $table->foreignId('status_kepegawaian_lama_id')->nullable()->constrained('ref_status_kepegawaian');
            $table->foreignId('status_kepegawaian_baru_id')->nullable()->constrained('ref_status_kepegawaian');
            $table->foreignId('jenis_mutasi_id')->nullable()->constrained('ref_jenis_mutasi');
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->text('alasan')->nullable();
            $table->timestamps();

            $table->index(['pegawai_id', 'periode_id']);
            $table->index(['periode_id', 'jenis_perubahan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perubahan_pegawai');
    }
};
