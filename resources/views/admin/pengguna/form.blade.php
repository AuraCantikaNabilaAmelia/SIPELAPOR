@php($baru = ! $pengguna->exists)

<x-app-layout :title="$baru ? 'Tambah Pengguna' : 'Ubah Pengguna'">
    <x-card class="max-w-2xl" :title="$baru ? 'Tambah Pengguna' : 'Ubah Pengguna: '.$pengguna->name">
        <form method="POST" action="{{ $baru ? route('admin.pengguna.store') : route('admin.pengguna.update', $pengguna) }}"
            class="space-y-4" x-data="{ peran: @js(old('peran', $peran)) }">
            @csrf
            @unless ($baru) @method('PUT') @endunless

            <x-input name="name" label="Nama" :value="old('name', $pengguna->name)" required autofocus />
            <x-input name="email" type="email" label="Email" :value="old('email', $pengguna->email)" required />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="password" type="password" label="Kata sandi" autocomplete="new-password"
                    :hint="$baru ? 'Minimal 8 karakter.' : 'Kosongkan bila tidak diganti.'" />
                <x-input name="password_confirmation" type="password" label="Ulangi kata sandi" autocomplete="new-password" />
            </div>

            <x-select name="peran" label="Peran" :options="$opsiPeran" :value="old('peran', $peran)" placeholder="Pilih peran" x-model="peran" required />

            <div x-show="peran === 'operator_sekolah' || peran === 'kepala_sekolah'" x-cloak class="space-y-4">
                <x-select name="sekolah_id" label="Sekolah" :options="$opsiSekolah" :value="old('sekolah_id', $pengguna->sekolah_id)" placeholder="Pilih sekolah" />

                <div x-show="peran === 'kepala_sekolah'" class="space-y-3">
                    <x-checkbox name="plt_utama" label="Berstatus Plt di sekolah di atas" :checked="old('plt_utama', $pltUtama)" />

                    <div>
                        <x-input-label value="Juga Plt kepala sekolah di (opsional)" />
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            @foreach ($opsiSekolah as $id => $nama)
                                <x-checkbox name="sekolah_plt[]" :value="$id" :label="$nama" :checked="in_array($id, old('sekolah_plt', $sekolahPlt))" />
                            @endforeach
                        </div>
                        <x-input-error :messages="collect($errors->get('sekolah_plt.*'))->flatten()->all()" class="mt-2" />
                    </div>
                </div>
            </div>

            <p class="text-xs text-ink-500">Saat peran diganti, sekolah yang tidak relevan dengan peran baru otomatis dilepas.</p>

            <div class="flex items-center gap-3">
                <x-button>Simpan</x-button>
                <x-button variant="secondary" href="{{ route('admin.pengguna.index') }}">Batal</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
