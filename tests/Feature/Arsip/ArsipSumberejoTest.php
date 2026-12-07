<?php

namespace Tests\Feature\Arsip;

use App\Models\Pegawai;
use App\Services\Arsip\UjiDeteksiArsipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Akurasi deteksi terhadap arsip asli SDN Sumberejo 01. File dibaca langsung
 * dari docs/data (tidak disalin, tidak ikut Git); test dilewati bila tidak ada.
 * Hanya jumlah per jenis yang dicek, tanpa nama/NIP.
 */
class ArsipSumberejoTest extends TestCase
{
    use RefreshDatabase;

    public function test_hasil_deteksi_arsip_sumberejo_sesuai_harapan_prompt_11(): void
    {
        $path = base_path('docs/data/LAP_BULAN_2024-2026_SDN_SUMBEREJO_01.xlsx');
        if (! is_file($path)) {
            $this->markTestSkipped('Arsip asli tidak tersedia (docs/data tidak ikut Git).');
        }

        ini_set('memory_limit', '1G');
        $hasil = app(UjiDeteksiArsipService::class)->uji($path, 'SD Negeri Sumberejo 01');
        $rinci = collect($hasil['rinci']);

        $this->assertCount(24, $hasil['sheet']);
        $this->assertSame('November 2025', collect($hasil['sheet'])->firstWhere('sheet', 'Sept')['periode'], 'Bulan dari tanda tangan, bukan nama sheet.');

        $this->assertSame(2, $rinci->where('jenis', 'masuk')->count());
        $this->assertSame(3, $rinci->where('jenis', 'keluar')->count());
        $naik = $rinci->where('jenis', 'naik_pangkat')->map(fn ($r) => $r['golongan_lama'].'>'.$r['golongan_baru'])->values()->all();
        $this->assertSame(['III/a>III/b', 'III/d>IV/a'], $naik);
        $this->assertSame(5, $rinci->where('jenis_mutasi', 'Surat Keputusan Pengangkatan PPPK')->count());
        $this->assertTrue(collect($hasil['pemeriksaan'])->every(fn ($c) => $c['nilai'] >= $c['min']));

        $this->assertSame(0, Pegawai::count(), 'Data asli tidak masuk ke database aplikasi.');
    }
}
