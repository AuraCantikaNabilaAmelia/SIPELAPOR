<x-app-layout title="Kelola Periode">
    @if ($errors->any())
        <x-alert variant="danger" class="mb-4">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <div class="mb-4 flex justify-end">
        <x-button type="button" x-data="" x-on:click="$dispatch('open-modal', 'buka-periode')">
            Buka Periode Baru
        </x-button>
    </div>

    <x-table :headings="['Periode', 'Tenggat Setor', 'Status', 'Jumlah Laporan', '']">
        @forelse ($periode as $satuPeriode)
            <tr class="hover:bg-paper-100">
                <td class="px-4 py-3 font-medium text-ink-900">{{ $satuPeriode->label() }}</td>
                <td class="px-4 py-3 text-ink-700">{{ $satuPeriode->tenggat_setor->format('d-m-Y') }}</td>
                <td class="px-4 py-3">
                    <x-badge :status="$satuPeriode->status === 'dibuka' ? 'draft' : 'divalidasi'">
                        {{ ucfirst($satuPeriode->status) }}
                    </x-badge>
                </td>
                <td class="px-4 py-3 text-ink-700">{{ $satuPeriode->laporan_bulanan_count }} sekolah</td>
                <td class="px-4 py-3"></td>
            </tr>
        @empty
            <tr>
                <td class="px-4 py-6 text-center text-ink-500" colspan="5">Belum ada periode yang dibuka.</td>
            </tr>
        @endforelse
    </x-table>

    <x-modal-confirm name="buka-periode" title="Buka Periode Baru">
        <x-slot:description>Draft laporan untuk 20 sekolah akan dibuat otomatis, terisi dari periode sebelumnya.</x-slot:description>
        <form method="POST" action="{{ route('korwil.periode.store') }}" id="form-buka-periode" class="space-y-4">
            @csrf
            <x-select
                name="bulan"
                label="Bulan"
                placeholder="Pilih bulan"
                :options="[
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                ]"
                required
            />
            <x-input name="tahun" label="Tahun" type="number" value="{{ now()->year }}" required />
            <x-input name="tenggat_setor" label="Tenggat Setor" type="date" required />
        </form>
        <x-slot:footer>
            <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
            <x-button type="submit" form="form-buka-periode">Buka Periode</x-button>
        </x-slot:footer>
    </x-modal-confirm>
</x-app-layout>
