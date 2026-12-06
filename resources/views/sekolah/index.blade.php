<x-app-layout title="Data Sekolah">
    <div class="mb-4 flex items-center justify-between gap-4">
        <form method="GET" class="flex-1 max-w-sm">
            <x-input name="cari" placeholder="Cari nama atau NPSN..." :value="$cari" />
        </form>

        @role('admin')
            <x-button href="{{ route('sekolah.create') }}">Tambah Sekolah</x-button>
        @endrole
    </div>

    <x-table :headings="['Nama Sekolah', 'NPSN', 'Dabin', 'Alamat', '']">
        @forelse ($sekolah as $satuSekolah)
            <tr class="hover:bg-paper-100">
                <td class="px-4 py-3">
                    <a href="{{ route('sekolah.show', $satuSekolah->id) }}" class="font-medium text-primary-700 hover:underline">
                        {{ $satuSekolah->nama }}
                    </a>
                </td>
                <td class="px-4 py-3 text-ink-700">{{ $satuSekolah->npsn }}</td>
                <td class="px-4 py-3 text-ink-700">{{ $satuSekolah->dabin }}</td>
                <td class="px-4 py-3 text-ink-500">{{ $satuSekolah->alamat }}</td>
                <td class="px-4 py-3 text-right">
                    @role('admin')
                        <a href="{{ route('sekolah.edit', $satuSekolah->id) }}" class="text-sm text-primary-700 hover:underline">Ubah</a>
                    @endrole
                </td>
            </tr>
        @empty
            <tr>
                <td class="px-4 py-6 text-center text-ink-500" colspan="5">Tidak ada sekolah yang cocok.</td>
            </tr>
        @endforelse
    </x-table>
</x-app-layout>
