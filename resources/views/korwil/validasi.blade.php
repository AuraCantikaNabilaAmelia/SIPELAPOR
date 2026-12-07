<x-app-layout title="Validasi Laporan">
    <form method="GET" class="mb-4 flex flex-wrap items-end gap-4">
        <div class="w-48">
            <x-select name="periode_id" label="Periode" :options="$opsiPeriode" :value="$periodeId" onchange="this.form.submit()" />
        </div>
        <div class="w-56">
            <x-select name="status" label="Status" :options="$opsiStatus" :value="$status" onchange="this.form.submit()" />
        </div>
    </form>

    <x-table :headings="['Sekolah', 'Status', 'Dikirim ke Korwil', 'Divalidasi', '']">
        @forelse ($laporan as $satuLaporan)
            <tr class="hover:bg-paper-100">
                <td class="px-4 py-3 font-medium text-ink-900">{{ $satuLaporan->sekolah->nama }}</td>
                <td class="px-4 py-3"><x-badge :status="$satuLaporan->status" /></td>
                <td class="px-4 py-3 text-ink-700">{{ $satuLaporan->dikirim_pada?->format('d-m-Y H:i') ?? '—' }}</td>
                <td class="px-4 py-3 text-ink-700">{{ $satuLaporan->divalidasi_pada?->format('d-m-Y H:i') ?? '—' }}</td>
                <td class="px-4 py-3 text-right">
                    <a href="{{ route('laporan.show', $satuLaporan->id) }}" class="text-sm text-primary-700 hover:underline">
                        {{ $satuLaporan->status === 'dikirim' ? 'Periksa' : 'Lihat' }}
                    </a>
                </td>
            </tr>
        @empty
            <tr>
                <td class="px-4 py-6 text-center text-ink-500" colspan="5">Tidak ada laporan dengan status ini pada periode yang dipilih.</td>
            </tr>
        @endforelse
    </x-table>
</x-app-layout>
