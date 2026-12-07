<?php

namespace App\Http\Controllers;

use App\Models\ApelKorwil;
use App\Models\Periode;
use App\Models\RekapMekanisme;
use App\Services\Mekanisme\PenyajiMekanisme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApelKorwilController extends Controller
{
    public function index(Request $request, PenyajiMekanisme $penyaji): View
    {
        $daftarPeriode = Periode::terbaruDulu()->get();
        $periode = $daftarPeriode->firstWhere('id', (int) $request->input('periode_id')) ?? $daftarPeriode->first();

        return view('mekanisme.apel', [
            'periode' => $periode,
            'opsiPeriode' => $daftarPeriode->mapWithKeys(fn (Periode $p) => [$p->id => $p->label()]),
            'baris' => $periode ? $penyaji->apel($periode) : [],
            'terkunci' => $periode && $this->terkunci($periode),
        ]);
    }

    public function update(Request $request, PenyajiMekanisme $penyaji): RedirectResponse
    {
        $data = $request->validate([
            'periode_id' => ['required', 'exists:periode,id'],
            'nilai' => ['array'],
            'nilai.*' => ['array'],
            'nilai.*.*' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $periode = Periode::findOrFail($data['periode_id']);

        if ($this->terkunci($periode)) {
            return back()->withErrors(['nilai' => 'Rekap Mekanisme periode ini sudah diajukan, lampiran Apel tidak bisa diubah.']);
        }

        $pegawaiKantor = $penyaji->pegawaiKantor()->pluck('pegawai_id')->all();
        $kolomSah = array_keys(ApelKorwil::kolom());

        DB::transaction(function () use ($data, $periode, $pegawaiKantor, $kolomSah, $request) {
            foreach ($data['nilai'] ?? [] as $pegawaiId => $nilai) {
                if (! in_array((int) $pegawaiId, $pegawaiKantor, true)) {
                    continue;
                }

                foreach (array_intersect_key($nilai, array_flip($kolomSah)) as $kolom => $jumlah) {
                    $kunci = ['periode_id' => $periode->id, 'pegawai_id' => $pegawaiId, 'kolom' => $kolom];

                    (int) $jumlah > 0
                        ? ApelKorwil::updateOrCreate($kunci, ['jumlah' => (int) $jumlah, 'dicatat_oleh' => $request->user()->id])
                        : ApelKorwil::where($kunci)->delete();
                }
            }
        });

        return redirect()->route('korwil.apel', ['periode_id' => $periode->id])->with('status', 'Lampiran Apel berhasil disimpan.');
    }

    private function terkunci(Periode $periode): bool
    {
        return RekapMekanisme::where('periode_id', $periode->id)->where('status', '!=', 'draft')->exists();
    }
}
