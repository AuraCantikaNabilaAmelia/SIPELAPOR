<?php

namespace App\Http\Controllers;

use App\Exports\TemplatePegawaiExport;
use App\Imports\PegawaiImport;
use App\Services\ImporPegawai\ImporPegawaiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class ImporPegawaiController extends Controller
{
    private const DISK = 'local';

    private const FOLDER = 'impor-pegawai';

    public function create(): View
    {
        return view('admin.impor.index');
    }

    public function template(): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        return Excel::download(new TemplatePegawaiExport, 'template-impor-pegawai.xlsx');
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $request->validate([
            'berkas' => ['required', 'file', 'mimes:xlsx,xls'],
        ], [
            'berkas.required' => 'Pilih berkas Excel terlebih dahulu.',
            'berkas.mimes' => 'Berkas harus berformat .xlsx atau .xls.',
        ]);

        $this->bersihkanBerkasLama();

        $path = $request->file('berkas')->storeAs(self::FOLDER, uniqid('impor_', true).'.xlsx', self::DISK);

        $hasil = $this->prosesBerkas($path);

        if ($hasil === null) {
            Storage::disk(self::DISK)->delete($path);

            return redirect()->route('admin.impor.index')
                ->withErrors(['berkas' => 'Berkas kosong atau tidak sesuai format template.']);
        }

        return view('admin.impor.preview', [
            'hasil' => $hasil,
            'token' => basename($path),
            'jumlahOk' => collect($hasil)->where('status', '!=', 'error')->count(),
            'jumlahError' => collect($hasil)->where('status', 'error')->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['token' => ['required', 'string']]);

        $path = self::FOLDER.'/'.basename($request->string('token'));

        if (! Storage::disk(self::DISK)->exists($path)) {
            return redirect()->route('admin.impor.index')
                ->withErrors(['token' => 'Berkas impor sudah tidak tersedia, silakan unggah ulang.']);
        }

        $hasil = $this->prosesBerkas($path);
        Storage::disk(self::DISK)->delete($path);

        if ($hasil === null) {
            return redirect()->route('admin.impor.index')
                ->withErrors(['token' => 'Berkas tidak bisa diproses, silakan unggah ulang.']);
        }

        $ringkasan = (new ImporPegawaiService)->simpan($hasil);

        return redirect()->route('admin.pegawai.index')
            ->with('status', "Impor selesai: {$ringkasan['disimpan']} pegawai disimpan, {$ringkasan['dilewati']} baris dilewati karena error.");
    }

    /**
     * @return array<int, array>|null
     */
    private function prosesBerkas(string $path): ?array
    {
        $import = new PegawaiImport;
        $import->import($path, self::DISK);

        if (empty($import->baris)) {
            return null;
        }

        return (new ImporPegawaiService)->pratinjau($import->baris);
    }

    /**
     * Hapus berkas pratinjau yang ditinggalkan (preview tidak jadi dikonfirmasi).
     */
    private function bersihkanBerkasLama(): void
    {
        $disk = Storage::disk(self::DISK);
        $batasWaktu = now()->subHour();

        foreach ($disk->files(self::FOLDER) as $berkas) {
            if ($disk->lastModified($berkas) < $batasWaktu->timestamp) {
                $disk->delete($berkas);
            }
        }
    }
}
