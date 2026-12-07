<?php

namespace App\Http\Controllers;

use App\Models\LaporanBulanan;
use App\Services\Laporan\AlurLaporanService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PersetujuanLaporanController extends Controller
{
    public function __construct(private AlurLaporanService $alur) {}

    public function ajukan(Request $request, LaporanBulanan $laporan): RedirectResponse
    {
        $this->authorize('ajukan', $laporan);

        return $this->jalankan($laporan, fn () => $this->alur->ajukan($laporan, $request->user()),
            'Laporan berhasil diajukan ke Kepala Sekolah.');
    }

    public function setujui(Request $request, LaporanBulanan $laporan): RedirectResponse
    {
        $this->authorize('tinjauKepalaSekolah', $laporan);

        return $this->jalankan($laporan, fn () => $this->alur->setujui($laporan, $request->user()),
            'Laporan disetujui dan dikirim ke Korwil.');
    }

    public function validasi(Request $request, LaporanBulanan $laporan): RedirectResponse
    {
        $this->authorize('tinjauKorwil', $laporan);

        return $this->jalankan($laporan, fn () => $this->alur->validasi($laporan, $request->user()),
            'Laporan divalidasi dan perubahan pegawai diterapkan ke data induk.');
    }

    public function kembalikan(Request $request, LaporanBulanan $laporan): RedirectResponse
    {
        $catatan = trim((string) $request->input('catatan')) ?: null;
        $user = $request->user();

        if ($user->hasRole('kepala_sekolah')) {
            $this->authorize('tinjauKepalaSekolah', $laporan);
            $aksi = fn () => $this->alur->kembalikanOlehKepalaSekolah($laporan, $user, $catatan);
        } else {
            $this->authorize('tinjauKorwil', $laporan);
            $aksi = fn () => $this->alur->kembalikanOlehKorwil($laporan, $user, $catatan);
        }

        return $this->jalankan($laporan, $aksi, 'Laporan dikembalikan ke operator sekolah.');
    }

    private function jalankan(LaporanBulanan $laporan, callable $aksi, string $pesanBerhasil): RedirectResponse
    {
        try {
            $aksi();
        } catch (DomainException $e) {
            return redirect()->route('laporan.show', $laporan->id)->withErrors(['status' => $e->getMessage()]);
        }

        return redirect()->route('laporan.show', $laporan->id)->with('status', $pesanBerhasil);
    }
}
