<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRiwayatJabatanRequest;
use App\Http\Requests\UpdateRiwayatJabatanRequest;
use App\Models\Pegawai;
use App\Models\RefGolongan;
use App\Models\RefJabatan;
use App\Models\RiwayatJabatan;
use App\Models\Sekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiwayatJabatanController extends Controller
{
    public function create(Request $request, Pegawai $pegawai): View
    {
        $this->authorize('update', $pegawai);

        return view('admin.pegawai.riwayat-jabatan.create', array_merge(
            ['pegawai' => $pegawai],
            $this->dataReferensi($request)
        ));
    }

    public function store(StoreRiwayatJabatanRequest $request, Pegawai $pegawai): RedirectResponse
    {
        $this->authorize('update', $pegawai);

        $data = $request->validated();

        $pegawai->riwayatJabatan()->create([
            'unit' => $data['unit'],
            'sekolah_id' => $data['unit'] === 'sekolah' ? $data['sekolah_id'] : null,
            'jabatan_id' => $data['jabatan_id'],
            'golongan_id' => $data['golongan_id'] ?? null,
            'tmt_golongan' => $data['tmt_golongan'] ?? null,
            'nomor_sk' => $data['nomor_sk'] ?? null,
            'tanggal_sk' => $data['tanggal_sk'] ?? null,
            'is_plt' => $data['is_plt'] ?? false,
            'is_aktif' => true,
        ]);

        return redirect()->route('admin.pegawai.show', $pegawai)
            ->with('status', 'Penempatan baru berhasil ditambahkan.');
    }

    public function edit(Request $request, Pegawai $pegawai, RiwayatJabatan $riwayat_jabatan): View
    {
        $this->authorize('update', $pegawai);
        $this->pastikanMilikPegawai($pegawai, $riwayat_jabatan);

        return view('admin.pegawai.riwayat-jabatan.edit', array_merge(
            ['pegawai' => $pegawai, 'riwayatJabatan' => $riwayat_jabatan],
            $this->dataReferensi($request)
        ));
    }

    public function update(UpdateRiwayatJabatanRequest $request, Pegawai $pegawai, RiwayatJabatan $riwayat_jabatan): RedirectResponse
    {
        $this->authorize('update', $pegawai);
        $this->pastikanMilikPegawai($pegawai, $riwayat_jabatan);

        $data = $request->validated();

        $riwayat_jabatan->update([
            'unit' => $data['unit'],
            'sekolah_id' => $data['unit'] === 'sekolah' ? $data['sekolah_id'] : null,
            'jabatan_id' => $data['jabatan_id'],
            'golongan_id' => $data['golongan_id'] ?? null,
            'tmt_golongan' => $data['tmt_golongan'] ?? null,
            'nomor_sk' => $data['nomor_sk'] ?? null,
            'tanggal_sk' => $data['tanggal_sk'] ?? null,
            'is_plt' => $data['is_plt'] ?? false,
            'is_aktif' => $data['is_aktif'] ?? true,
        ]);

        return redirect()->route('admin.pegawai.show', $pegawai)
            ->with('status', 'Penempatan berhasil diperbarui.');
    }

    public function destroy(Pegawai $pegawai, RiwayatJabatan $riwayat_jabatan): RedirectResponse
    {
        $this->authorize('update', $pegawai);
        $this->pastikanMilikPegawai($pegawai, $riwayat_jabatan);

        $riwayat_jabatan->delete();

        return redirect()->route('admin.pegawai.show', $pegawai)
            ->with('status', 'Penempatan berhasil dihapus.');
    }

    private function pastikanMilikPegawai(Pegawai $pegawai, RiwayatJabatan $riwayat_jabatan): void
    {
        abort_unless($riwayat_jabatan->pegawai_id === $pegawai->id, 404);
    }

    private function dataReferensi(Request $request): array
    {
        $hanyaKorwil = ! $request->user()->hasRole('admin');

        return [
            'sekolah' => $hanyaKorwil ? collect() : Sekolah::orderBy('nama')->get(),
            'jabatanSekolah' => $hanyaKorwil ? collect() : RefJabatan::where('kategori', 'sekolah')->orderBy('nama')->get(),
            'jabatanKorwil' => RefJabatan::where('kategori', 'korwil')->orderBy('nama')->get(),
            'golongan' => RefGolongan::urut()->get(),
            'hanyaKorwil' => $hanyaKorwil,
        ];
    }
}
