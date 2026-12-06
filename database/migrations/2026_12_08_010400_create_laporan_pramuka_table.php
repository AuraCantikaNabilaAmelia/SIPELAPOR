<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_pramuka', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_bulanan_id')->constrained('laporan_bulanan')->cascadeOnDelete();
            $table->enum('golongan', ['pembina', 'penggalang', 'siaga']);
            $table->unsignedSmallInteger('jumlah_l')->default(0);
            $table->unsignedSmallInteger('jumlah_p')->default(0);
            $table->timestamps();

            $table->unique(['laporan_bulanan_id', 'golongan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_pramuka');
    }
};
