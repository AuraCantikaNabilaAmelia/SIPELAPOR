<x-app-layout title="Ubah Sekolah">
    <x-card class="max-w-xl" title="Ubah Sekolah">
        <form method="POST" action="{{ route('sekolah.update', $sekolah->id) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <x-input name="nama" label="Nama Sekolah" :value="old('nama', $sekolah->nama)" required autofocus />
            <x-input name="npsn" label="NPSN" :value="old('npsn', $sekolah->npsn)" required />
            <x-input name="nss" label="NSS" :value="old('nss', $sekolah->nss)" />
            <x-input name="dabin" label="Dabin" :value="old('dabin', $sekolah->dabin)" />
            <x-input name="alamat" label="Alamat" :value="old('alamat', $sekolah->alamat)" />

            <div class="flex items-center gap-3">
                <x-button>Simpan</x-button>
                <x-button variant="secondary" href="{{ route('sekolah.show', $sekolah->id) }}">Batal</x-button>
            </div>
        </form>
    </x-card>

    <x-card class="mt-6 max-w-xl" title="Hapus Sekolah">
        <p class="text-sm text-ink-500">Sekolah yang dihapus tidak bisa dikembalikan.</p>
        <x-button
            variant="danger"
            type="button"
            class="mt-3"
            x-data=""
            x-on:click.prevent="$dispatch('open-modal', 'hapus-sekolah')"
        >Hapus Sekolah</x-button>

        <x-modal-confirm name="hapus-sekolah" title="Hapus sekolah ini?">
            <x-slot:description>Tindakan ini tidak bisa dibatalkan.</x-slot:description>
            <form method="POST" action="{{ route('sekolah.destroy', $sekolah->id) }}" id="form-hapus-sekolah">
                @csrf
                @method('DELETE')
            </form>
            <x-slot:footer>
                <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
                <x-button variant="danger" type="submit" form="form-hapus-sekolah">Hapus</x-button>
            </x-slot:footer>
        </x-modal-confirm>
    </x-card>
</x-app-layout>
