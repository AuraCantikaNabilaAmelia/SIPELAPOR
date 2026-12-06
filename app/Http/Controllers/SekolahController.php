<?php

namespace App\Http\Controllers;

use App\Models\Sekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SekolahController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Sekolah::class);

        $cari = $request->string('cari')->trim()->toString();

        $sekolah = Sekolah::query()
            ->when($cari, fn ($q) => $q->where(fn ($qq) => $qq
                ->where('nama', 'like', "%{$cari}%")
                ->orWhere('npsn', 'like', "%{$cari}%")
            ))
            ->orderBy('nama')
            ->get();

        return view('sekolah.index', compact('sekolah', 'cari'));
    }

    public function create(): View
    {
        $this->authorize('create', Sekolah::class);

        return view('sekolah.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Sekolah::class);

        $data = $request->validate($this->rules());

        $sekolah = Sekolah::create($data);

        return redirect()->route('sekolah.show', $sekolah)
            ->with('status', 'Sekolah baru berhasil ditambahkan.');
    }

    public function show(Sekolah $sekolah): View
    {
        $this->authorize('view', $sekolah);

        return view('sekolah.show', compact('sekolah'));
    }

    public function edit(Sekolah $sekolah): View
    {
        $this->authorize('update', $sekolah);

        return view('sekolah.edit', compact('sekolah'));
    }

    public function update(Request $request, Sekolah $sekolah): RedirectResponse
    {
        $this->authorize('update', $sekolah);

        $sekolah->update($request->validate($this->rules($sekolah->id)));

        return redirect()->route('sekolah.show', $sekolah)
            ->with('status', 'Data sekolah berhasil diperbarui.');
    }

    public function destroy(Sekolah $sekolah): RedirectResponse
    {
        $this->authorize('delete', $sekolah);

        $sekolah->delete();

        return redirect()->route('sekolah.index')
            ->with('status', 'Sekolah berhasil dihapus.');
    }

    private function rules(?int $kecualiId = null): array
    {
        return [
            'npsn' => ['required', 'string', 'max:20', Rule::unique('sekolah', 'npsn')->ignore($kecualiId)],
            'nss' => ['nullable', 'string', 'max:20'],
            'nama' => ['required', 'string', 'max:150'],
            'dabin' => ['nullable', 'string', 'max:50'],
            'alamat' => ['nullable', 'string'],
        ];
    }
}
