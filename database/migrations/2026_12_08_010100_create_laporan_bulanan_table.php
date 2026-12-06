<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_bulanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->foreignId('periode_id')->constrained('periode');
            $table->enum('status', ['draft', 'diajukan_ke_ks', 'dikirim', 'dikembalikan', 'divalidasi'])->default('draft');
            $table->unsignedTinyInteger('hari_sekolah_efektif')->nullable();
            $table->text('catatan_pengembalian')->nullable();
            $table->timestamp('diajukan_pada')->nullable();
            $table->timestamp('dikirim_pada')->nullable();
            $table->timestamp('divalidasi_pada')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['sekolah_id', 'periode_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_bulanan');
    }
};
