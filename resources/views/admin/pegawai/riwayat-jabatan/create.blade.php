<x-app-layout title="Tambah Penempatan">
    <x-card class="max-w-xl" :title="'Tambah Penempatan — '.$pegawai->nama">
        <form method="POST" action="{{ route('admin.pegawai.riwayat-jabatan.store', $pegawai->id) }}" class="space-y-6">
            @csrf
            @include('admin.pegawai._form-penempatan', ['baris' => null])

            <div class="flex items-center gap-3">
                <x-button>Simpan</x-button>
                <x-button variant="secondary" href="{{ route('admin.pegawai.show', $pegawai->id) }}">Batal</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
