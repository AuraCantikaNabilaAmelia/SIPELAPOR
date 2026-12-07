<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_bulanan', function (Blueprint $table) {
            // Draft dibuat otomatis saat periode dibuka; kolom ini membedakan "belum mulai" dari "draft".
            $table->timestamp('mulai_diisi_pada')->nullable()->after('hari_sekolah_efektif');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_bulanan', function (Blueprint $table) {
            $table->dropColumn('mulai_diisi_pada');
        });
    }
};
