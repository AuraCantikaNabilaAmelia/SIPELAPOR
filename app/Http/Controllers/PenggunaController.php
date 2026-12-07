<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanPenggunaRequest;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Kelola akun & peran (khusus admin; dibatasi middleware role:admin di route).
 */
class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $cari = $request->string('cari')->trim()->toString();
        $peran = $request->string('peran')->toString();

        $pengguna = User::with(['roles', 'sekolah', 'sekolahTerkait'])
            ->when($cari, fn ($q) => $q->where(fn ($qq) => $qq->where('name', 'like', "%{$cari}%")->orWhere('email', 'like', "%{$cari}%")))
            ->when(isset(User::PERAN[$peran]), fn ($q) => $q->role($peran))
            ->orderByDesc('is_aktif')
            ->orderBy('name')
            ->get();

        return view('admin.pengguna.index', [
            'pengguna' => $pengguna,
            'cari' => $cari,
            'peran' => $peran,
            'opsiPeran' => User::PERAN,
            'riwayat' => $pengguna->mapWithKeys(fn (User $u) => [$u->id => $u->punyaRiwayat()]),
        ]);
    }

    public function create(): View
    {
        return $this->form(new User(['is_aktif' => true]));
    }

    public function store(SimpanPenggunaRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_aktif' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([$data['peran']]);
            $user->aturSekolah($data['peran'], $data['sekolah_id'] ?? null, $data['sekolah_plt'] ?? [], (bool) ($data['plt_utama'] ?? false));
        });

        return redirect()->route('admin.pengguna.index')->with('status', "Pengguna {$data['name']} berhasil ditambahkan.");
    }

    public function edit(User $pengguna): View
    {
        return $this->form($pengguna);
    }

    public function update(SimpanPenggunaRequest $request, User $pengguna): RedirectResponse
    {
        $data = $request->validated();
        $peranLama = $pengguna->getRoleNames()->first();

        if ($peranLama === 'admin' && $data['peran'] !== 'admin') {
            if ($pengguna->is($request->user())) {
                return back()->withInput()->withErrors(['peran' => 'Anda tidak bisa menurunkan peran akun Anda sendiri.']);
            }
            if ($this->adminAktifSelain($pengguna) === 0) {
                return back()->withInput()->withErrors(['peran' => 'Ini satu-satunya admin aktif; tambahkan admin lain dulu sebelum mengganti perannya.']);
            }
        }

        DB::transaction(function () use ($data, $pengguna) {
            $pengguna->fill(['name' => $data['name'], 'email' => $data['email']]);
            if (! empty($data['password'])) {
                $pengguna->password = $data['password'];
            }
            $pengguna->save();
            $pengguna->syncRoles([$data['peran']]);
            $pengguna->aturSekolah($data['peran'], $data['sekolah_id'] ?? null, $data['sekolah_plt'] ?? [], (bool) ($data['plt_utama'] ?? false));
        });

        return redirect()->route('admin.pengguna.index')->with('status', "Data pengguna {$pengguna->name} berhasil diperbarui.");
    }

    /**
     * Aktifkan / nonaktifkan. Akun nonaktif tidak bisa login dan sesinya diputus.
     */
    public function ubahStatus(Request $request, User $pengguna): RedirectResponse
    {
        $aktif = $request->boolean('is_aktif');

        if (! $aktif && ($hambatan = $this->hambatanMenghilangkanAdmin($request, $pengguna, 'menonaktifkan'))) {
            return back()->withErrors(['status' => $hambatan]);
        }

        $pengguna->update(['is_aktif' => $aktif]);

        return back()->with('status', $aktif
            ? "Akun {$pengguna->name} diaktifkan kembali."
            : "Akun {$pengguna->name} dinonaktifkan dan tidak bisa login lagi.");
    }

    public function destroy(Request $request, User $pengguna): RedirectResponse
    {
        if ($hambatan = $this->hambatanMenghilangkanAdmin($request, $pengguna, 'menghapus')) {
            return back()->withErrors(['status' => $hambatan]);
        }

        if ($pengguna->punyaRiwayat()) {
            return back()->withErrors(['status' => "Akun {$pengguna->name} tidak bisa dihapus karena sudah punya riwayat (membuat, mengajukan, atau memvalidasi laporan/rekap). Nonaktifkan saja supaya tidak bisa login, riwayatnya tetap tersimpan."]);
        }

        DB::transaction(function () use ($pengguna) {
            $pengguna->notifications()->delete();
            $pengguna->sekolahTerkait()->detach();
            $pengguna->syncRoles([]);
            $pengguna->delete();
        });

        return redirect()->route('admin.pengguna.index')->with('status', "Akun {$pengguna->name} berhasil dihapus.");
    }

    private function form(User $pengguna): View
    {
        return view('admin.pengguna.form', [
            'pengguna' => $pengguna,
            'peran' => $pengguna->getRoleNames()->first(),
            'opsiPeran' => User::PERAN,
            'opsiSekolah' => Sekolah::orderBy('nama')->pluck('nama', 'id')->all(),
            'sekolahPlt' => $pengguna->sekolahTerkait->where('id', '!=', $pengguna->sekolah_id)->pluck('id')->all(),
            'pltUtama' => (bool) $pengguna->sekolahTerkait->firstWhere('id', $pengguna->sekolah_id)?->pivot->is_plt,
        ]);
    }

    private function hambatanMenghilangkanAdmin(Request $request, User $pengguna, string $aksi): ?string
    {
        if ($pengguna->is($request->user())) {
            return "Anda tidak bisa {$aksi} akun Anda sendiri.";
        }
        if ($pengguna->hasRole('admin') && $pengguna->is_aktif && $this->adminAktifSelain($pengguna) === 0) {
            return "Tidak bisa {$aksi} satu-satunya admin aktif.";
        }

        return null;
    }

    private function adminAktifSelain(User $pengguna): int
    {
        return User::role('admin')->where('is_aktif', true)->whereKeyNot($pengguna->id)->count();
    }
}
