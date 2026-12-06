<x-app-layout title="Tambah Sekolah">
    <x-card class="max-w-xl" title="Tambah Sekolah">
        <form method="POST" action="{{ route('sekolah.store') }}" class="space-y-4">
            @csrf
            <x-input name="nama" label="Nama Sekolah" required autofocus />
            <x-input name="npsn" label="NPSN" required />
            <x-input name="nss" label="NSS" />
            <x-input name="dabin" label="Dabin" />
            <x-input name="alamat" label="Alamat" />

            <div class="flex items-center gap-3">
                <x-button>Simpan</x-button>
                <x-button variant="secondary" href="{{ route('sekolah.index') }}">Batal</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
