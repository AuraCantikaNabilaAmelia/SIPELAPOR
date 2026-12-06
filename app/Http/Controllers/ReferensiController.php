<?php

namespace App\Http\Controllers;

use App\Models\RefGolongan;
use App\Models\RefItemInventaris;
use App\Models\RefJabatan;
use App\Models\RefJenisMutasi;
use App\Models\RefMapel;
use App\Models\RefStatusKepegawaian;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReferensiController extends Controller
{
    private const KONFIG = [
        'golongan' => [
            'model' => RefGolongan::class,
            'label' => 'Golongan',
            'urut' => 'urutan',
        ],
        'jabatan' => [
            'model' => RefJabatan::class,
            'label' => 'Jabatan',
            'urut' => 'nama',
        ],
        'mapel' => [
            'model' => RefMapel::class,
            'label' => 'Mata Pelajaran',
            'urut' => 'nama',
        ],
        'status-kepegawaian' => [
            'model' => RefStatusKepegawaian::class,
            'label' => 'Status Kepegawaian',
            'urut' => 'nama',
        ],
        'jenis-mutasi' => [
            'model' => RefJenisMutasi::class,
            'label' => 'Jenis Mutasi',
            'urut' => 'nomor_urut',
        ],
        'item-inventaris' => [
            'model' => RefItemInventaris::class,
            'label' => 'Item Inventaris',
            'urut' => 'urutan',
        ],
    ];

    public function index(string $jenis): View
    {
        $konfig = $this->konfig($jenis);
        $item = $konfig['model']::orderBy($konfig['urut'])->get();

        return view('admin.referensi.index', [
            'jenis' => $jenis,
            'label' => $konfig['label'],
            'daftarJenis' => self::KONFIG,
            'item' => $item,
        ]);
    }

    public function store(Request $request, string $jenis): RedirectResponse
    {
        $konfig = $this->konfig($jenis);
        $data = $request->validate($this->rules($jenis));

        $konfig['model']::create($data);

        return redirect()->route('admin.referensi.index', $jenis)
            ->with('status', $konfig['label'].' baru berhasil ditambahkan.');
    }

    public function update(Request $request, string $jenis, int $item): RedirectResponse
    {
        $konfig = $this->konfig($jenis);
        $baris = $konfig['model']::findOrFail($item);
        $data = $request->validate($this->rules($jenis, $baris->id));

        $baris->update($data);

        return redirect()->route('admin.referensi.index', $jenis)
            ->with('status', $konfig['label'].' berhasil diperbarui.');
    }

    public function destroy(string $jenis, int $item): RedirectResponse
    {
        $konfig = $this->konfig($jenis);
        $konfig['model']::findOrFail($item)->delete();

        return redirect()->route('admin.referensi.index', $jenis)
            ->with('status', $konfig['label'].' berhasil dihapus.');
    }

    private function konfig(string $jenis): array
    {
        abort_unless(array_key_exists($jenis, self::KONFIG), 404);

        return self::KONFIG[$jenis];
    }

    private function rules(string $jenis, ?int $kecualiId = null): array
    {
        return match ($jenis) {
            'golongan' => [
                'kode' => ['required', 'string', 'max:10', Rule::unique('ref_golongan', 'kode')->ignore($kecualiId)],
                'jenis' => ['required', 'in:pns,pppk'],
                'urutan' => ['required', 'integer', 'min:1'],
            ],
            'jabatan' => [
                'kode' => ['required', 'string', 'max:20', Rule::unique('ref_jabatan', 'kode')->ignore($kecualiId)],
                'nama' => ['required', 'string', 'max:100'],
                'kategori' => ['required', 'in:sekolah,korwil'],
            ],
            'mapel' => [
                'nama' => ['required', 'string', 'max:100', Rule::unique('ref_mapel', 'nama')->ignore($kecualiId)],
            ],
            'status-kepegawaian' => [
                'kode' => ['required', 'string', 'max:20', Rule::unique('ref_status_kepegawaian', 'kode')->ignore($kecualiId)],
                'nama' => ['required', 'string', 'max:50'],
                'is_asn' => ['sometimes', 'boolean'],
            ],
            'jenis-mutasi' => [
                'nomor_urut' => ['required', 'integer', 'min:1', 'max:99', Rule::unique('ref_jenis_mutasi', 'nomor_urut')->ignore($kecualiId)],
                'nama' => ['required', 'string', 'max:150'],
            ],
            'item-inventaris' => [
                'nama' => ['required', 'string', 'max:100', Rule::unique('ref_item_inventaris', 'nama')->ignore($kecualiId)],
                'satuan' => ['nullable', 'string', 'max:20'],
                'urutan' => ['required', 'integer', 'min:0'],
                'aktif' => ['sometimes', 'boolean'],
            ],
            default => abort(404),
        };
    }
}
