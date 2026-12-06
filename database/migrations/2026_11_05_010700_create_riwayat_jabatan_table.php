<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_jabatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->enum('unit', ['sekolah', 'korwil']);
            $table->foreignId('sekolah_id')->nullable()->constrained('sekolah')->nullOnDelete();
            $table->foreignId('jabatan_id')->constrained('ref_jabatan');
            $table->foreignId('golongan_id')->nullable()->constrained('ref_golongan');
            $table->date('tmt_golongan')->nullable();
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->boolean('is_plt')->default(false);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();

            $table->index(['pegawai_id', 'is_aktif']);
            $table->index(['sekolah_id', 'is_aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_jabatan');
    }
};
