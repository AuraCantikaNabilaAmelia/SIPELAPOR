<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekap_mekanisme', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->unique()->constrained('periode');
            $table->enum('status', ['draft', 'menunggu_persetujuan', 'disetujui'])->default('draft');
            $table->text('catatan')->nullable();
            // false = periode sebelumnya tidak ada, jumlah awal Perkembangan dihitung mundur dari keadaan akhir.
            $table->boolean('awal_dari_periode_lalu')->default(true);
            $table->timestamp('digenerate_pada')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ketidakseimbangan_dikonfirmasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ketidakseimbangan_dikonfirmasi_pada')->nullable();
            $table->timestamp('diajukan_pada')->nullable();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('rekap_realisasi_mutasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekap_mekanisme_id')->constrained('rekap_mekanisme')->cascadeOnDelete();
            $table->foreignId('jenis_mutasi_id')->constrained('ref_jenis_mutasi');
            $table->foreignId('golongan_id')->nullable()->constrained('ref_golongan');
            $table->unsignedSmallInteger('jumlah')->default(0);

            $table->unique(['rekap_mekanisme_id', 'jenis_mutasi_id', 'golongan_id'], 'rekap_realisasi_unik');
        });

        Schema::create('rekap_asn', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekap_mekanisme_id')->constrained('rekap_mekanisme')->cascadeOnDelete();
            $table->foreignId('jabatan_id')->constrained('ref_jabatan');
            $table->foreignId('golongan_id')->nullable()->constrained('ref_golongan');
            $table->foreignId('status_kepegawaian_id')->constrained('ref_status_kepegawaian');
            $table->string('tingkat_pendidikan', 10)->nullable();
            $table->enum('l_p', ['L', 'P']);
            $table->unsignedSmallInteger('jumlah')->default(0);
        });

        Schema::create('rekap_perkembangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekap_mekanisme_id')->constrained('rekap_mekanisme')->cascadeOnDelete();
            // pergeseran = pindah kolom golongan antar ASN (naik pangkat dll.), dipakai untuk cek keseimbangan.
            $table->enum('jenis', ['awal', 'penambahan', 'pengurangan', 'pergeseran']);
            $table->string('alasan', 30)->nullable();
            // Kunci kolom laporan: kode golongan PNS/PPPK atau 'paruh_waktu'.
            $table->string('kolom', 20);
            $table->smallInteger('jumlah')->default(0);
        });

        Schema::create('realisasi_mutasi_manual', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode');
            $table->foreignId('jenis_mutasi_id')->constrained('ref_jenis_mutasi');
            $table->foreignId('golongan_id')->nullable()->constrained('ref_golongan');
            $table->unsignedSmallInteger('jumlah');
            $table->string('keterangan', 150)->nullable();
            $table->foreignId('dicatat_oleh')->constrained('users');
            $table->timestamps();

            $table->unique(['periode_id', 'jenis_mutasi_id', 'golongan_id'], 'realisasi_manual_unik');
        });

        Schema::create('apel_korwil', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periode');
            $table->foreignId('pegawai_id')->constrained('pegawai');
            $table->string('kolom', 20);
            $table->unsignedSmallInteger('jumlah')->default(0);
            $table->foreignId('dicatat_oleh')->constrained('users');
            $table->timestamps();

            $table->unique(['periode_id', 'pegawai_id', 'kolom']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apel_korwil');
        Schema::dropIfExists('realisasi_mutasi_manual');
        Schema::dropIfExists('rekap_perkembangan');
        Schema::dropIfExists('rekap_asn');
        Schema::dropIfExists('rekap_realisasi_mutasi');
        Schema::dropIfExists('rekap_mekanisme');
    }
};
