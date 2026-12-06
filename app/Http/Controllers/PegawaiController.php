<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePegawaiRequest;
use App\Http\Requests\UpdatePegawaiRequest;
use App\Models\Pegawai;
use App\Models\RefGolongan;
use App\Models\RefJabatan;
use App\Models\RefStatusKepegawaian;
use App\Models\RiwayatJabatan;
use App\Models\Sekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PegawaiController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Pegawai::class);

        $hanyaKorwil = ! $request->user()->hasRole('admin');
        $cari = $request->string('cari')->trim()->toString();
        $sekolahId = $hanyaKorwil ? null : ($request->integer('sekolah_id') ?: null);
        $unit = $request->string('unit')->trim()->toString() ?: null;

        $pegawai = Pegawai::query()
            ->with(['statusKepegawaian', 'riwayatJabatanAktif.sekolah', 'riwayatJabatanAktif.jabatan'])
            ->when($cari, fn ($q) => $q->where(fn ($qq) => $qq
                ->where('nama', 'like', "%{$cari}%")
                ->orWhere('nip', 'like', "%{$cari}%")
            ))
            ->when($hanyaKorwil, fn ($q) => $q->whereHas(
                'riwayatJabatanAktif',
                fn ($qq) => $qq->where('unit', 'korwil')
            ))
            ->when(! $hanyaKorwil && $unit, fn ($q) => $q->whereHas(
                'riwayatJabatanAktif',
                fn ($qq) => $qq->where('unit', $unit)
            ))
            ->when($sekolahId, fn ($q) => $q->whereHas(
                'riwayatJabatanAktif',
                fn ($qq) => $qq->where('sekolah_id', $sekolahId)
            ))
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString();

        $sekolah = $hanyaKorwil ? collect() : Sekolah::orderBy('nama')->get();
        $judul = $hanyaKorwil ? 'Pegawai Kantor Korwil' : 'Pegawai & Riwayat Jabatan';

        return view('admin.pegawai.index', compact('pegawai', 'sekolah', 'cari', 'sekolahId', 'unit', 'hanyaKorwil', 'judul'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Pegawai::class);

        return view('admin.pegawai.create', $this->dataReferensi($request));
    }

    public function store(StorePegawaiRequest $request): RedirectResponse
    {
        $this->authorize('create', Pegawai::class);

        $data = $request->validated();

        $pegawai = DB::transaction(function () use ($data) {
            $pegawai = Pegawai::create([
                'nip' => $data['nip'] ?? null,
                'nuptk' => $data['nuptk'] ?? null,
                'nama' => $data['nama'],
                'l_p' => $data['l_p'],
                'agama' => $data['agama'] ?? null,
                'tempat_lahir' => $data['tempat_lahir'] ?? null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                'tingkat_pendidikan' => $data['tingkat_pendidikan'] ?? null,
                'jurusan_gelar' => $data['jurusan_gelar'] ?? null,
                'tahun_ijazah' => $data['tahun_ijazah'] ?? null,
                'status_kepegawaian_id' => $data['status_kepegawaian_id'],
                'mulai_bekerja_pertama' => $data['mulai_bekerja_pertama'] ?? null,
            ]);

            RiwayatJabatan::create([
                'pegawai_id' => $pegawai->id,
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

            return $pegawai;
        });

        return redirect()->route('admin.pegawai.show', $pegawai)
            ->with('status', 'Pegawai baru berhasil ditambahkan.');
    }

    public function show(Pegawai $pegawai): View
    {
        $this->authorize('view', $pegawai);

        $pegawai->load([
            'statusKepegawaian',
            'riwayatJabatan' => fn ($q) => $q->orderByDesc('is_aktif')->orderByDesc('created_at'),
            'riwayatJabatan.sekolah',
            'riwayatJabatan.jabatan',
            'riwayatJabatan.golongan',
        ]);

        return view('admin.pegawai.show', compact('pegawai'));
    }

    public function edit(Request $request, Pegawai $pegawai): View
    {
        $this->authorize('update', $pegawai);

        return view('admin.pegawai.edit', array_merge(['pegawai' => $pegawai], $this->dataReferensi($request)));
    }

    public function update(UpdatePegawaiRequest $request, Pegawai $pegawai): RedirectResponse
    {
        $this->authorize('update', $pegawai);

        $pegawai->update($request->validated());

        return redirect()->route('admin.pegawai.show', $pegawai)
            ->with('status', 'Data pegawai berhasil diperbarui.');
    }

    public function destroy(Pegawai $pegawai): RedirectResponse
    {
        $this->authorize('delete', $pegawai);

        $pegawai->delete();

        return redirect()->route('admin.pegawai.index')
            ->with('status', 'Pegawai berhasil dihapus.');
    }

    private function dataReferensi(Request $request): array
    {
        $hanyaKorwil = ! $request->user()->hasRole('admin');

        return [
            'sekolah' => $hanyaKorwil ? collect() : Sekolah::orderBy('nama')->get(),
            'jabatanSekolah' => $hanyaKorwil ? collect() : RefJabatan::where('kategori', 'sekolah')->orderBy('nama')->get(),
            'jabatanKorwil' => RefJabatan::where('kategori', 'korwil')->orderBy('nama')->get(),
            'golongan' => RefGolongan::urut()->get(),
            'statusKepegawaian' => RefStatusKepegawaian::orderBy('nama')->get(),
            'hanyaKorwil' => $hanyaKorwil,
        ];
    }
}
