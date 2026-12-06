<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_pegawai', function (Blueprint $table) {
            $table->foreignId('golongan_baru_id')->nullable()->after('status_kepegawaian_id')->constrained('ref_golongan');
            $table->foreignId('jabatan_baru_id')->nullable()->after('golongan_baru_id')->constrained('ref_jabatan');
            // Hanya dipakai untuk pegawai baru (belum punya riwayat_jabatan) yang ditambahkan sebagai Plt KS.
            $table->boolean('is_plt')->default(false)->after('jabatan_baru_id');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_pegawai', function (Blueprint $table) {
            $table->dropConstrainedForeignId('golongan_baru_id');
            $table->dropConstrainedForeignId('jabatan_baru_id');
            $table->dropColumn('is_plt');
        });
    }
};
