<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateLaporanAgamaRequest;
use App\Http\Requests\UpdateLaporanInventarisRequest;
use App\Http\Requests\UpdateLaporanPegawaiRequest;
use App\Http\Requests\UpdateLaporanSiswaRequest;
use App\Models\LaporanAgamaSiswa;
use App\Models\LaporanBulanan;
use App\Models\LaporanInventaris;
use App\Models\LaporanPegawai;
use App\Models\LaporanPramuka;
use App\Models\LaporanSiswa;
use App\Models\RefMapel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanBulananController extends Controller
{
    public function index(Request $request): View
    {
        $sekolah = $request->user()->sekolahAktif();

        $laporan = $sekolah
            ? LaporanBulanan::where('sekolah_id', $sekolah->id)
                ->with('periode')
                ->get()
                ->sortByDesc(fn (LaporanBulanan $l) => $l->periode->tahun * 100 + $l->periode->bulan)
            : collect();

        return view('sekolah-saya.laporan.index', compact('laporan', 'sekolah'));
    }

    public function show(LaporanBulanan $laporan): View
    {
        $this->authorize('view', $laporan);

        $laporan->load([
            'sekolah',
            'periode',
            'siswa' => fn ($q) => $q->orderBy('kelas'),
            'agamaSiswa' => fn ($q) => $q->orderBy('kelas'),
            'pramuka',
            'inventaris.item',
            'pegawai.pegawai',
            'pegawai.mapel',
        ]);

        $mapel = RefMapel::orderBy('nama')->get();

        return view('sekolah-saya.laporan.show', compact('laporan', 'mapel'));
    }

    public function updateSiswa(UpdateLaporanSiswaRequest $request, LaporanBulanan $laporan): RedirectResponse
    {
        $this->authorize('update', $laporan);

        $rows = LaporanSiswa::where('laporan_bulanan_id', $laporan->id)->get()->keyBy('id');

        foreach ($request->validated('siswa') as $id => $data) {
            $row = $rows->get((int) $id);

            if (! $row) {
                continue;
            }

            $akhirLaluL = $row->akhir_lalu_terkunci ? $row->akhir_lalu_l : ($data['akhir_lalu_l'] ?? $row->akhir_lalu_l);
            $akhirLaluP = $row->akhir_lalu_terkunci ? $row->akhir_lalu_p : ($data['akhir_lalu_p'] ?? $row->akhir_lalu_p);

            $row->update([
                'akhir_lalu_l' => $akhirLaluL,
                'akhir_lalu_p' => $akhirLaluP,
                'masuk_l' => $data['masuk_l'],
                'masuk_p' => $data['masuk_p'],
                'keluar_l' => $data['keluar_l'],
                'keluar_p' => $data['keluar_p'],
                'absen_s' => $data['absen_s'],
                'absen_i' => $data['absen_i'],
                'absen_a' => $data['absen_a'],
                'akhir_ini_l' => $akhirLaluL + $data['masuk_l'] - $data['keluar_l'],
                'akhir_ini_p' => $akhirLaluP + $data['masuk_p'] - $data['keluar_p'],
            ]);
        }

        return $this->kembaliKeTab($laporan, 'siswa', 'Data siswa berhasil disimpan.');
    }

    public function updateAgama(UpdateLaporanAgamaRequest $request, LaporanBulanan $laporan): RedirectResponse
    {
        $this->authorize('update', $laporan);

        $rows = LaporanAgamaSiswa::where('laporan_bulanan_id', $laporan->id)->get()->keyBy('id');

        foreach ($request->validated('agama') as $id => $data) {
            $rows->get((int) $id)?->update([
                'jumlah_l' => $data['jumlah_l'],
                'jumlah_p' => $data['jumlah_p'],
            ]);
        }

        return $this->kembaliKeTab($laporan, 'agama', 'Data agama siswa berhasil disimpan.');
    }

    public function updatePegawai(UpdateLaporanPegawaiRequest $request, LaporanBulanan $laporan): RedirectResponse
    {
        $this->authorize('update', $laporan);

        $rows = LaporanPegawai::where('laporan_bulanan_id', $laporan->id)->get()->keyBy('id');

        foreach ($request->validated('pegawai') as $id => $data) {
            $rows->get((int) $id)?->update([
                'kelas_diajar' => $data['kelas_diajar'] ?? null,
                'mapel_id' => $data['mapel_id'] ?? null,
                'jam_mengajar' => $data['jam_mengajar'] ?? null,
                'absen_s' => $data['absen_s'],
                'absen_i' => $data['absen_i'],
                'absen_a' => $data['absen_a'],
            ]);
        }

        return $this->kembaliKeTab($laporan, 'pegawai', 'Data pegawai berhasil disimpan.');
    }

    public function updateInventaris(UpdateLaporanInventarisRequest $request, LaporanBulanan $laporan): RedirectResponse
    {
        $this->authorize('update', $laporan);

        $laporan->update(['hari_sekolah_efektif' => $request->validated('hari_sekolah_efektif')]);

        $itemRows = LaporanInventaris::where('laporan_bulanan_id', $laporan->id)->get()->keyBy('id');

        foreach ($request->validated('inventaris') as $id => $data) {
            $itemRows->get((int) $id)?->update(['jumlah' => $data['jumlah']]);
        }

        $pramukaRows = LaporanPramuka::where('laporan_bulanan_id', $laporan->id)->get()->keyBy('id');

        foreach ($request->validated('pramuka') as $id => $data) {
            $pramukaRows->get((int) $id)?->update([
                'jumlah_l' => $data['jumlah_l'],
                'jumlah_p' => $data['jumlah_p'],
            ]);
        }

        return $this->kembaliKeTab($laporan, 'inventaris', 'Data inventaris & lain-lain berhasil disimpan.');
    }

    private function kembaliKeTab(LaporanBulanan $laporan, string $tab, string $pesan): RedirectResponse
    {
        return redirect()->route('sekolah-saya.laporan.show', ['laporan' => $laporan->id, 'tab' => $tab])
            ->with('status', $pesan);
    }
}
