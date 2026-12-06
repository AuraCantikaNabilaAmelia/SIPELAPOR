<x-app-layout :title="$judul">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <x-input name="cari" placeholder="Cari nama atau NIP..." :value="$cari" />

            @unless ($hanyaKorwil)
                <x-select name="sekolah_id" :options="$sekolah->pluck('nama', 'id')" placeholder="Semua sekolah" :value="$sekolahId" />
                <x-select name="unit" :options="['sekolah' => 'Unit Sekolah', 'korwil' => 'Unit Korwil']" placeholder="Semua unit" :value="$unit" />
            @endunless

            <x-button variant="secondary" type="submit">Cari</x-button>
        </form>

        <x-button href="{{ route('admin.pegawai.create') }}">Tambah Pegawai</x-button>
    </div>

    <x-table :headings="['Nama', 'NIP', 'Penempatan Aktif', 'Status Kepegawaian', '']">
        @forelse ($pegawai as $p)
            @php($semuaPenempatan = $p->riwayatJabatanAktif)
            @php($penempatan = $semuaPenempatan->first())
            <tr class="hover:bg-paper-100">
                <td class="px-4 py-3">
                    <a href="{{ route('admin.pegawai.show', $p->id) }}" class="font-medium text-primary-700 hover:underline">{{ $p->nama }}</a>
                </td>
                <td class="px-4 py-3 text-ink-700">{{ $p->nip ?: '—' }}</td>
                <td class="px-4 py-3 text-ink-700">
                    @if ($penempatan)
                        {{ $penempatan->jabatan->nama }} — {{ $penempatan->sekolah->nama ?? 'Kantor Korwil' }}
                        @if ($semuaPenempatan->count() > 1)
                            +{{ $semuaPenempatan->count() - 1 }} sekolah
                        @endif
                        @if ($penempatan->is_plt) <x-badge status="diajukan_ke_ks">Plt</x-badge> @endif
                    @else
                        —
                    @endif
                </td>
                <td class="px-4 py-3 text-ink-700">{{ $p->statusKepegawaian->nama }}</td>
                <td class="px-4 py-3 text-right">
                    <a href="{{ route('admin.pegawai.edit', $p->id) }}" class="text-sm text-primary-700 hover:underline">Ubah</a>
                </td>
            </tr>
        @empty
            <tr><td class="px-4 py-6 text-center text-ink-500" colspan="5">Tidak ada pegawai yang cocok.</td></tr>
        @endforelse
    </x-table>

    <div class="mt-4">
        {{ $pegawai->links() }}
    </div>
</x-app-layout>
