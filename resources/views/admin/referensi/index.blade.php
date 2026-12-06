<x-app-layout title="Data Referensi">
    @if ($errors->any())
        <x-alert variant="danger" class="mb-4">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($daftarJenis as $kunci => $info)
            <x-button
                variant="{{ $kunci === $jenis ? 'primary' : 'secondary' }}"
                href="{{ route('admin.referensi.index', $kunci) }}"
            >{{ $info['label'] }}</x-button>
        @endforeach
    </div>

    <div class="mb-4 flex justify-end">
        <x-button type="button" x-data="" x-on:click="$dispatch('open-modal', 'tambah-referensi')">
            Tambah {{ $label }}
        </x-button>
    </div>

    <x-table :headings="match($jenis) {
        'golongan' => ['Kode', 'Jenis', 'Urutan', ''],
        'jabatan' => ['Kode', 'Nama', 'Kategori', ''],
        'mapel' => ['Nama', ''],
        'status-kepegawaian' => ['Kode', 'Nama', 'ASN?', ''],
        'jenis-mutasi' => ['No.', 'Nama', ''],
        'item-inventaris' => ['Nama', 'Satuan', 'Urutan', 'Aktif', ''],
    }">
        @forelse ($item as $baris)
            <tr class="hover:bg-paper-100">
                @switch($jenis)
                    @case('golongan')
                        <td class="px-4 py-3 font-medium text-ink-900">{{ $baris->kode }}</td>
                        <td class="px-4 py-3 text-ink-700">{{ strtoupper($baris->jenis) }}</td>
                        <td class="px-4 py-3 text-ink-700">{{ $baris->urutan }}</td>
                        @break
                    @case('jabatan')
                        <td class="px-4 py-3 font-medium text-ink-900">{{ $baris->kode }}</td>
                        <td class="px-4 py-3 text-ink-700">{{ $baris->nama }}</td>
                        <td class="px-4 py-3 text-ink-700">{{ $baris->kategori === 'sekolah' ? 'Sekolah' : 'Kantor Korwil' }}</td>
                        @break
                    @case('mapel')
                        <td class="px-4 py-3 font-medium text-ink-900">{{ $baris->nama }}</td>
                        @break
                    @case('status-kepegawaian')
                        <td class="px-4 py-3 font-medium text-ink-900">{{ $baris->kode }}</td>
                        <td class="px-4 py-3 text-ink-700">{{ $baris->nama }}</td>
                        <td class="px-4 py-3 text-ink-700">{{ $baris->is_asn ? 'Ya' : 'Tidak' }}</td>
                        @break
                    @case('jenis-mutasi')
                        <td class="px-4 py-3 text-ink-700">{{ $baris->nomor_urut }}</td>
                        <td class="px-4 py-3 font-medium text-ink-900">{{ $baris->nama }}</td>
                        @break
                    @case('item-inventaris')
                        <td class="px-4 py-3 font-medium text-ink-900">{{ $baris->nama }}</td>
                        <td class="px-4 py-3 text-ink-700">{{ $baris->satuan ?: '—' }}</td>
                        <td class="px-4 py-3 text-ink-700">{{ $baris->urutan }}</td>
                        <td class="px-4 py-3 text-ink-700">{{ $baris->aktif ? 'Ya' : 'Tidak' }}</td>
                        @break
                @endswitch
                <td class="px-4 py-3 text-right">
                    <button type="button" class="text-sm text-primary-700 hover:underline" x-data="" x-on:click="$dispatch('open-modal', 'ubah-referensi-{{ $baris->id }}')">Ubah</button>
                    <button type="button" class="ml-3 text-sm text-status-dikembalikan hover:underline" x-data="" x-on:click="$dispatch('open-modal', 'hapus-referensi-{{ $baris->id }}')">Hapus</button>
                </td>
            </tr>
        @empty
            <tr>
                <td class="px-4 py-6 text-center text-ink-500" colspan="6">Belum ada data {{ strtolower($label) }}.</td>
            </tr>
        @endforelse
    </x-table>

    {{-- Modal tambah --}}
    <x-modal-confirm name="tambah-referensi" :title="'Tambah '.$label">
        <form method="POST" action="{{ route('admin.referensi.store', $jenis) }}" id="form-tambah-referensi" class="space-y-4">
            @csrf
            @include('admin.referensi._form', ['baris' => null])
        </form>
        <x-slot:footer>
            <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
            <x-button type="submit" form="form-tambah-referensi">Simpan</x-button>
        </x-slot:footer>
    </x-modal-confirm>

    {{-- Modal ubah & hapus per baris --}}
    @foreach ($item as $baris)
        <x-modal-confirm :name="'ubah-referensi-'.$baris->id" :title="'Ubah '.$label">
            <form method="POST" action="{{ route('admin.referensi.update', [$jenis, $baris->id]) }}" id="form-ubah-referensi-{{ $baris->id }}" class="space-y-4">
                @csrf
                @method('PUT')
                @include('admin.referensi._form')
            </form>
            <x-slot:footer>
                <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
                <x-button type="submit" form="form-ubah-referensi-{{ $baris->id }}">Simpan</x-button>
            </x-slot:footer>
        </x-modal-confirm>

        <x-modal-confirm :name="'hapus-referensi-'.$baris->id" :title="'Hapus '.$label.'?'">
            <x-slot:description>Data ini akan dihapus permanen.</x-slot:description>
            <form method="POST" action="{{ route('admin.referensi.destroy', [$jenis, $baris->id]) }}" id="form-hapus-referensi-{{ $baris->id }}">
                @csrf
                @method('DELETE')
            </form>
            <x-slot:footer>
                <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
                <x-button variant="danger" type="submit" form="form-hapus-referensi-{{ $baris->id }}">Hapus</x-button>
            </x-slot:footer>
        </x-modal-confirm>
    @endforeach
</x-app-layout>
