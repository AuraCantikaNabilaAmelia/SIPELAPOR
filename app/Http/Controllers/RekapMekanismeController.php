<?php

namespace App\Http\Controllers;

use App\Exports\RekapMekanismeExport;
use App\Models\Periode;
use App\Models\RealisasiMutasiManual;
use App\Models\RefGolongan;
use App\Models\RefJenisMutasi;
use App\Models\RekapMekanisme;
use App\Services\Mekanisme\AlurRekapService;
use App\Services\Mekanisme\GenerateRekapService;
use App\Services\Mekanisme\PenyajiMekanisme;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Halaman Rekap Mekanisme untuk operator_korwil (generate, ajukan) dan
 * korwilcam (setujui, kembalikan). Ekspor terbuka untuk keduanya setelah disetujui.
 */
class RekapMekanismeController extends Controller
{
    public function __construct(private AlurRekapService $alur) {}

    public function index(Request $request, GenerateRekapService $generate, PenyajiMekanisme $penyaji): View
    {
        $daftarPeriode = Periode::terbaruDulu()->get();
        $periode = $daftarPeriode->firstWhere('id', (int) $request->input('periode_id')) ?? $daftarPeriode->first();
        $rekap = $periode?->rekapMekanisme()->with(['realisasiMutasi', 'asn', 'perkembangan', 'penyetuju'])->first();
        $terisi = $rekap?->digenerate_pada !== null;

        return view('mekanisme.index', [
            'periode' => $periode,
            'opsiPeriode' => $daftarPeriode->mapWithKeys(fn (Periode $p) => [$p->id => $p->label()]),
            'rekap' => $rekap,
            'hambatanGenerate' => $periode ? $generate->hambatan($periode) : null,
            'hambatanAjukan' => $rekap ? $this->alur->hambatanAjukan($rekap) : null,
            'keseimbangan' => $terisi ? $generate->cekKeseimbangan($rekap) : [],
            'peringatan' => $terisi ? $generate->peringatanPenggabungan($rekap) : [],
            'realisasi' => $terisi ? $penyaji->realisasiMutasi($rekap, false) : null,
            'asn' => $terisi ? $penyaji->rekapAsn($rekap, false) : null,
            'perkembangan' => $terisi ? $penyaji->perkembangan($rekap) : null,
            'apel' => $periode ? $penyaji->apel($periode) : [],
            'manual' => $periode ? RealisasiMutasiManual::where('periode_id', $periode->id)->with(['jenisMutasi', 'golongan'])->get() : collect(),
            'bisaUbahManual' => $periode && (! $rekap || $rekap->isDraft()),
            'opsiJenisMutasi' => RefJenisMutasi::orderBy('nomor_urut')->get()->mapWithKeys(fn ($j) => [$j->id => "{$j->nomor_urut}. {$j->nama}"]),
            'opsiGolongan' => RefGolongan::orderBy('jenis')->orderBy('urutan')->pluck('kode', 'id'),
        ]);
    }

    public function generate(Request $request, Periode $periode): RedirectResponse
    {
        return $this->jalankan($periode->id, fn () => $this->alur->generate($periode, $request->user()), 'Rekap Mekanisme berhasil digenerate.');
    }

    public function konfirmasiKeseimbangan(Request $request, RekapMekanisme $rekap): RedirectResponse
    {
        return $this->jalankan($rekap->periode_id, fn () => $this->alur->konfirmasiKetidakseimbangan($rekap, $request->user()), 'Ketidakseimbangan sudah dikonfirmasi.');
    }

    public function ajukan(Request $request, RekapMekanisme $rekap): RedirectResponse
    {
        return $this->jalankan($rekap->periode_id, fn () => $this->alur->ajukan($rekap, $request->user()), 'Rekap diajukan ke Korwilcam.');
    }

    public function setujui(Request $request, RekapMekanisme $rekap): RedirectResponse
    {
        return $this->jalankan($rekap->periode_id, fn () => $this->alur->setujui($rekap, $request->user()), 'Rekap disetujui dan siap diekspor.', 'korwilcam');
    }

    public function kembalikan(Request $request, RekapMekanisme $rekap): RedirectResponse
    {
        $catatan = trim((string) $request->input('catatan')) ?: null;

        return $this->jalankan($rekap->periode_id, fn () => $this->alur->kembalikan($rekap, $request->user(), $catatan), 'Rekap dikembalikan ke operator Korwil.', 'korwilcam');
    }

    public function simpanManual(Request $request, Periode $periode): RedirectResponse
    {
        $data = $request->validate([
            'jenis_mutasi_id' => ['required', 'exists:ref_jenis_mutasi,id'],
            'golongan_id' => ['nullable', 'exists:ref_golongan,id'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:999'],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ]);

        return $this->jalankan($periode->id, function () use ($periode, $data, $request) {
            $this->pastikanManualBisaDiubah($periode->id);

            RealisasiMutasiManual::updateOrCreate(
                ['periode_id' => $periode->id, 'jenis_mutasi_id' => $data['jenis_mutasi_id'], 'golongan_id' => $data['golongan_id'] ?? null],
                ['jumlah' => $data['jumlah'], 'keterangan' => $data['keterangan'] ?? null, 'dicatat_oleh' => $request->user()->id]
            );
        }, 'Input manual Realisasi Mutasi tersimpan.', 'operator_korwil', 'realisasi');
    }

    public function hapusManual(RealisasiMutasiManual $manual): RedirectResponse
    {
        return $this->jalankan($manual->periode_id, function () use ($manual) {
            $this->pastikanManualBisaDiubah($manual->periode_id);
            $manual->delete();
        }, 'Input manual dihapus.', 'operator_korwil', 'realisasi');
    }

    public function ekspor(RekapMekanisme $rekap): BinaryFileResponse|RedirectResponse
    {
        if (! $rekap->isDisetujui()) {
            return back()->withErrors(['status' => 'Rekap hanya bisa diekspor setelah disetujui Korwilcam.']);
        }

        $periode = $rekap->periode;
        $nama = 'MEKANISME_'.Str::upper($periode->namaBulan()).'_'.$periode->tahun.'_'.Str::upper(config('mekanisme.instansi.kecamatan')).'.xlsx';

        return Excel::download(new RekapMekanismeExport($rekap), $nama);
    }

    private function pastikanManualBisaDiubah(int $periodeId): void
    {
        $rekap = RekapMekanisme::where('periode_id', $periodeId)->first();

        if ($rekap) {
            $this->alur->harusDraft($rekap);
        }
    }

    private function jalankan(int $periodeId, callable $aksi, string $pesan, string $peran = 'operator_korwil', ?string $tab = null): RedirectResponse
    {
        $tujuan = redirect()->route($peran === 'korwilcam' ? 'korwilcam.rekap-mekanisme' : 'korwil.rekap-mekanisme', array_filter(['periode_id' => $periodeId, 'tab' => $tab]));

        try {
            $aksi();
        } catch (DomainException $e) {
            return $tujuan->withErrors(['status' => $e->getMessage()]);
        }

        return $tujuan->with('status', $pesan);
    }
}
