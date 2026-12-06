<x-app-layout title="Ubah Penempatan">
    <x-card class="max-w-xl" :title="'Ubah Penempatan — '.$pegawai->nama">
        <form method="POST" action="{{ route('admin.pegawai.riwayat-jabatan.update', [$pegawai->id, $riwayatJabatan->id]) }}" class="space-y-6">
            @csrf
            @method('PUT')
            @include('admin.pegawai._form-penempatan', ['baris' => $riwayatJabatan])

            <label class="inline-flex items-center gap-2 text-sm text-ink-700">
                <input type="checkbox" name="is_aktif" value="1" class="rounded border-border text-primary-500" @checked(old('is_aktif', $riwayatJabatan->is_aktif))>
                Masih aktif
            </label>

            <div class="flex items-center gap-3">
                <x-button>Simpan</x-button>
                <x-button variant="secondary" href="{{ route('admin.pegawai.show', $pegawai->id) }}">Batal</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
