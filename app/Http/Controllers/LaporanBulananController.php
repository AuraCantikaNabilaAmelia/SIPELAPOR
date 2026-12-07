<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLaporanPegawaiBaruRequest;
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
use App\Models\Pegawai;
use App\Models\RefGolongan;
use App\Models\RefJabatan;
use App\Models\RefMapel;
use App\Models\RefStatusKepegawaian;
use App\Services\Laporan\AlurLaporanService;
use App\Services\Pegawai\DeteksiPerubahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function riwayat(Request $request): View
    {
        $sekolah = $request->user()->sekolahAktif();

        $laporan = $sekolah
            ? LaporanBulanan::where('sekolah_id', $sekolah->id)
                ->with(['periode', 'statusLog' => fn ($q) => $q->with('pengguna')])
                ->get()
                ->sortByDesc(fn (LaporanBulanan $l) => $l->periode->tahun * 100 + $l->periode->bulan)
            : collect();

        return view('sekolah-saya.riwayat', compact('laporan', 'sekolah'));
    }

    public function show(LaporanBulanan $laporan, DeteksiPerubahanService $deteksi, AlurLaporanService $alur): View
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
            'pegawai.riwayatJabatan.golongan',
            'pegawai.riwayatJabatan.jabatan',
        ]);

        $laporan->load(['statusLog.pengguna']);

        // Selama draft hanya pratinjau; setelah diajukan pakai hasil resmi yang tersimpan.
        $perubahan = ($laporan->isDraft() ? $deteksi->pratinjauUntukSekolah($laporan) : $deteksi->tersimpanUntukLaporan($laporan))
            ->load(['pegawai', 'sekolahAsal', 'sekolahTujuan', 'golonganLama', 'golonganBaru', 'jabatanLama', 'jabatanBaru', 'statusKepegawaianLama', 'statusKepegawaianBaru']);

        return view('laporan.show', [
            'laporan' => $laporan,
            'perubahan' => $perubahan,
            'periodePertama' => ! $laporan->adaLaporanSebelumnya(),
            'hambatanAjukan' => $laporan->isDraft() ? $alur->hambatanAjukan($laporan) : null,
            'hambatanValidasi' => $laporan->status === 'dikirim' ? $alur->hambatanValidasi($laporan) : null,
            'mapel' => RefMapel::orderBy('nama')->get(),
            'golongan' => RefGolongan::orderBy('jenis')->orderBy('urutan')->get(),
            'jabatan' => RefJabatan::where('kategori', 'sekolah')->orderBy('nama')->get(),
            'statusKepegawaian' => RefStatusKepegawaian::orderBy('id')->get(),
        ]);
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

        $laporan->tandaiMulaiDiisi();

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

        $laporan->tandaiMulaiDiisi();

        return $this->kembaliKeTab($laporan, 'agama', 'Data agama siswa berhasil disimpan.');
    }

    public function updatePegawai(UpdateLaporanPegawaiRequest $request, LaporanBulanan $laporan): RedirectResponse
    {
        $this->authorize('update', $laporan);

        $rows = LaporanPegawai::where('laporan_bulanan_id', $laporan->id)->with('riwayatJabatan')->get()->keyBy('id');

        foreach ($request->validated('pegawai') as $id => $data) {
            $row = $rows->get((int) $id);

            if (! $row) {
                continue;
            }

            $status = $data['status_konfirmasi'];
            $keluar = array_key_exists($status, LaporanPegawai::KONFIRMASI_KELUAR);
            $golonganBaru = $keluar ? null : ($data['golongan_baru_id'] ?? null);
            $jabatanBaru = $keluar ? null : ($data['jabatan_baru_id'] ?? null);

            // Pilihan yang sama dengan snapshot riwayat_jabatan berarti tidak ada perubahan.
            if ($row->riwayatJabatan) {
                $golonganBaru = $golonganBaru != $row->riwayatJabatan->golongan_id ? $golonganBaru : null;
                $jabatanBaru = $jabatanBaru != $row->riwayatJabatan->jabatan_id ? $jabatanBaru : null;
            } else {
                $jabatanBaru ??= $row->jabatan_baru_id;
            }

            $row->update([
                'status_konfirmasi' => $status,
                // Untuk pegawai baru, kolom alasan menyimpan kode alasan masuk dari form tambah.
                'alasan' => match (true) {
                    $status === 'baru' => $row->alasan,
                    $keluar => $data['alasan'],
                    default => null,
                },
                'status_kepegawaian_id' => $data['status_kepegawaian_id'],
                'golongan_baru_id' => $golonganBaru,
                'jabatan_baru_id' => $jabatanBaru,
                'nomor_sk' => $data['nomor_sk'] ?? null,
                'tanggal_sk' => $data['tanggal_sk'] ?? null,
                'kelas_diajar' => $data['kelas_diajar'] ?? null,
                'mapel_id' => $data['mapel_id'] ?? null,
                'jam_mengajar' => $data['jam_mengajar'] ?? null,
                'absen_s' => $data['absen_s'],
                'absen_i' => $data['absen_i'],
                'absen_a' => $data['absen_a'],
                'is_dikonfirmasi' => true,
            ]);
        }

        $laporan->tandaiMulaiDiisi();

        return $this->kembaliKeTab($laporan, 'pegawai', 'Data pegawai berhasil disimpan.');
    }

    public function storePegawaiBaru(StoreLaporanPegawaiBaruRequest $request, LaporanBulanan $laporan): RedirectResponse
    {
        $this->authorize('update', $laporan);

        $data = $request->validated();

        DB::transaction(function () use ($request, $laporan, $data) {
            // Pegawai yang belum terdaftar dibuat nonaktif; diaktifkan saat laporan divalidasi.
            $pegawai = $request->pegawaiTerdaftar() ?? Pegawai::create([
                'nip' => $data['nip'] ?? null,
                'nuptk' => $data['nuptk'] ?? null,
                'nama' => $data['nama'],
                'l_p' => $data['l_p'],
                'agama' => $data['agama'] ?? null,
                'tempat_lahir' => $data['tempat_lahir'] ?? null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                'tingkat_pendidikan' => $data['tingkat_pendidikan'] ?? null,
                'status_kepegawaian_id' => $data['status_kepegawaian_id'],
                'is_aktif' => false,
            ]);

            $laporan->pegawai()->create([
                'pegawai_id' => $pegawai->id,
                'status_kepegawaian_id' => $data['status_kepegawaian_id'],
                'golongan_baru_id' => $data['golongan_id'] ?? null,
                'jabatan_baru_id' => $data['jabatan_id'],
                'is_plt' => $data['is_plt'] ?? false,
                'status_konfirmasi' => 'baru',
                'alasan' => $data['alasan'],
                'nomor_sk' => $data['nomor_sk'] ?? null,
                'tanggal_sk' => $data['tanggal_sk'] ?? null,
                'is_dikonfirmasi' => true,
            ]);
        });

        $laporan->tandaiMulaiDiisi();

        return $this->kembaliKeTab($laporan, 'pegawai', 'Pegawai baru berhasil ditambahkan.');
    }

    public function destroyPegawaiBaru(LaporanBulanan $laporan, LaporanPegawai $baris): RedirectResponse
    {
        $this->authorize('update', $laporan);
        abort_unless($baris->laporan_bulanan_id === $laporan->id && $baris->status_konfirmasi === 'baru' && ! $baris->riwayat_jabatan_id, 404);

        DB::transaction(function () use ($baris) {
            $pegawai = $baris->pegawai;
            $baris->delete();

            // Hapus juga data pegawai kalau dibuat dari form ini dan belum dipakai di tempat lain.
            if (! $pegawai->is_aktif && $pegawai->riwayatJabatan()->doesntExist() && LaporanPegawai::where('pegawai_id', $pegawai->id)->doesntExist()) {
                $pegawai->delete();
            }
        });

        $laporan->tandaiMulaiDiisi();

        return $this->kembaliKeTab($laporan, 'pegawai', 'Pegawai baru dihapus dari laporan.');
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

        $laporan->tandaiMulaiDiisi();

        return $this->kembaliKeTab($laporan, 'inventaris', 'Data inventaris & lain-lain berhasil disimpan.');
    }

    private function kembaliKeTab(LaporanBulanan $laporan, string $tab, string $pesan): RedirectResponse
    {
        return redirect()->route('laporan.show', ['laporan' => $laporan->id, 'tab' => $tab])
            ->with('status', $pesan);
    }
}
