<?php

namespace App\Console\Commands;

use App\Models\PerubahanPegawai;
use App\Services\Arsip\UjiDeteksiArsipService;
use Illuminate\Console\Command;
use RuntimeException;

class UjiDeteksiArsip extends Command
{
    protected $signature = 'arsip:uji-deteksi
        {path : Path file arsip laporan bulanan (xlsx/xls)}
        {--sekolah=SD Negeri Sumberejo 01 : Nama sekolah pemilik arsip}
        {--rinci : Tampilkan rincian per pegawai (nama disamarkan)}';

    protected $description = 'Uji deteksi perubahan pegawai memakai arsip laporan bulanan asli (database sementara, tidak disimpan)';

    public function handle(UjiDeteksiArsipService $uji): int
    {
        try {
            $hasil = $uji->uji($this->argument('path'), $this->option('sekolah'));
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Data dimuat ke database sementara (SQLite in-memory) dan sudah dibuang. Nama ditampilkan sebagai inisial + 4 digit akhir NIP.');

        $this->newLine();
        $this->line('<options=bold>Sheet pegawai yang terbaca</>');
        $this->table(['Sheet', 'Periode', 'Sumber bulan', 'Pegawai', 'Catatan'], array_map(fn ($s) => [
            $s['sheet'], $s['periode'], $s['sumber'], $s['jumlah'], implode('; ', $s['catatan']) ?: '-',
        ], $hasil['sheet']));
        if ($hasil['celah']) {
            $this->warn('Bulan tanpa laporan (dibandingkan dengan periode tersedia sebelumnya): '.implode(', ', $hasil['celah']));
        }
        if ($hasil['diabaikan']) {
            $this->line('Sheet kosong/lain diabaikan: '.implode(', ', $hasil['diabaikan']));
        }

        $this->newLine();
        $this->line('<options=bold>Hasil deteksi perubahan</>');
        $this->table(['Periode', 'Jenis perubahan', 'Jumlah'], array_map(fn ($r) => [
            $r['periode'], PerubahanPegawai::JENIS[$r['jenis']], $r['jumlah'],
        ], $hasil['ringkasan']));
        $this->line('Total: '.collect($hasil['total'])->map(fn ($n, $jenis) => PerubahanPegawai::JENIS[$jenis].' '.$n)->implode(', '));

        if ($this->option('rinci')) {
            $this->newLine();
            $this->line('<options=bold>Rincian</>');
            $this->table(['Periode', 'Pegawai', 'Jabatan', 'Jenis', 'Dari -> ke', 'Jenis SK / alasan'], array_map(fn ($r) => [
                $r['periode'], $r['pegawai'], $r['jabatan'] ?? '-', PerubahanPegawai::JENIS[$r['jenis']], $r['dari_ke'],
                $r['jenis_mutasi'] ?? $r['alasan'] ?? '-',
            ], $hasil['rinci']));
        }

        $this->newLine();
        $this->line('<options=bold>Pemeriksaan hasil yang diharapkan</>');
        $lulus = true;
        foreach ($hasil['pemeriksaan'] as $cek) {
            $ok = $cek['nilai'] >= $cek['min'];
            $lulus = $lulus && $ok;
            $this->line(($ok ? '<info>✓</info>' : '<error>✗</error>')." {$cek['harapan']} (terdeteksi {$cek['nilai']})");
        }

        return $lulus ? self::SUCCESS : self::FAILURE;
    }
}
