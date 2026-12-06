<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ref_golongan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->enum('jenis', ['pns', 'pppk']);
            $table->smallInteger('urutan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ref_golongan');
    }
};
