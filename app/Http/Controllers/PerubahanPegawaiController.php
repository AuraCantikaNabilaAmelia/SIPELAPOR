<?php

namespace App\Http\Controllers;

use App\Models\LaporanBulanan;
use App\Models\Periode;
use App\Models\PerubahanPegawai;
use App\Models\Sekolah;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Ringkasan perubahan pegawai satu periode untuk operator Korwil. Sumbernya
 * sama dengan Rekap Mekanisme: hanya laporan yang sudah divalidasi.
 */
class PerubahanPegawaiController extends Controller
{
    public function index(Request $request): View
    {
        $daftarPeriode = Periode::terbaruDulu()->get();
        $periode = $daftarPeriode->firstWhere('id', $request->integer('periode_id')) ?? $daftarPeriode->first();
        $jenis = array_key_exists($request->string('jenis')->toString(), PerubahanPegawai::JENIS) ? $request->string('jenis')->toString() : null;
        $sekolahId = $request->integer('sekolah_id') ?: null;

        // sekolah_id => id laporan divalidasi, untuk filter dan tautan ke laporannya.
        $laporanDivalidasi = $periode
            ? LaporanBulanan::where('periode_id', $periode->id)->where('status', 'divalidasi')->pluck('id', 'sekolah_id')
            : collect();
        $sekolahDivalidasi = $laporanDivalidasi->keys()->all();

        $dasar = PerubahanPegawai::where('periode_id', $periode?->id)
            ->where('jenis_perubahan', '!=', 'tetap')
            ->where(fn ($q) => $q->whereIn('sekolah_asal_id', $sekolahDivalidasi)->orWhereIn('sekolah_tujuan_id', $sekolahDivalidasi))
            ->when($sekolahId, fn ($q) => $q->where(fn ($qq) => $qq->where('sekolah_asal_id', $sekolahId)->orWhere('sekolah_tujuan_id', $sekolahId)));

        $jumlahPerJenis = (clone $dasar)->selectRaw('jenis_perubahan, count(*) as jumlah')->groupBy('jenis_perubahan')->pluck('jumlah', 'jenis_perubahan');

        $perubahan = (clone $dasar)
            ->when($jenis, fn ($q) => $q->where('jenis_perubahan', $jenis))
            ->with(['pegawai', 'sekolahAsal', 'sekolahTujuan', 'golonganLama', 'golonganBaru', 'jabatanLama', 'jabatanBaru', 'statusKepegawaianLama', 'statusKepegawaianBaru', 'jenisMutasi'])
            ->orderBy('jenis_perubahan')
            ->orderBy('id')
            ->get();

        return view('korwil.perubahan-pegawai.index', [
            'periode' => $periode,
            'perubahan' => $perubahan,
            'jumlahPerJenis' => collect(PerubahanPegawai::JENIS)->except('tetap')->map(fn ($label, $k) => (int) $jumlahPerJenis->get($k, 0)),
            'laporanDivalidasi' => $laporanDivalidasi,
            'jumlahSekolah' => Sekolah::count(),
            'opsiPeriode' => $daftarPeriode->mapWithKeys(fn (Periode $p) => [$p->id => $p->label()]),
            'opsiJenis' => collect(PerubahanPegawai::JENIS)->except('tetap')->all(),
            'opsiSekolah' => Sekolah::orderBy('nama')->pluck('nama', 'id')->all(),
            'filter' => ['jenis' => $jenis, 'sekolah_id' => $sekolahId],
        ]);
    }
}
