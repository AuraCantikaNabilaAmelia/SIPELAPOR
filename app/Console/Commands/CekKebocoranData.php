<?php

namespace App\Console\Commands;

use App\Services\Arsip\PemindaiKebocoranData;
use Illuminate\Console\Command;

class CekKebocoranData extends Command
{
    protected $signature = 'data:cek-kebocoran {--sumber=docs/data : Folder arsip asli pembanding}';

    protected $description = 'Cek apakah NIP/NUPTK atau nama dari arsip asli terbawa ke kode (hanya menampilkan lokasi, tanpa nilai)';

    public function handle(PemindaiKebocoranData $pemindai): int
    {
        $sumber = base_path($this->option('sumber'));
        if (! is_dir($sumber)) {
            $this->warn("Folder pembanding {$this->option('sumber')} tidak ada; pengecekan dilewati.");

            return self::SUCCESS;
        }

        $hasil = $pemindai->pindai($sumber, base_path());
        ['file' => $file, 'nomor' => $nomor, 'nama' => $nama] = $hasil['sumber'];
        $this->line("Pembanding dari {$file} file arsip: {$nomor} nomor NIP/NUPTK dan {$nama} nama.");
        $this->line('Dipindai: '.implode(', ', PemindaiKebocoranData::LOKASI).'.');

        if (! $hasil['temuan']) {
            $this->info('Tidak ada data asli yang terbawa ke kode.');

            return self::SUCCESS;
        }

        $this->error(count($hasil['temuan']).' kecocokan dengan data asli ditemukan. Ganti dengan data dummy:');
        $this->table(['File', 'Baris', 'Jenis'], array_map(fn ($t) => [$t['path'], $t['baris'], $t['jenis']], $hasil['temuan']));

        return self::FAILURE;
    }
}
