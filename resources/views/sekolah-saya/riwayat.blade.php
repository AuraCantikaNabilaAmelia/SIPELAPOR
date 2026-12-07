<x-app-layout title="Riwayat & Status Pengiriman">
    @if (! $sekolah)
        <x-alert variant="danger">Akun Anda belum terhubung ke sekolah manapun. Hubungi admin.</x-alert>
    @else
        <x-table :headings="['Periode', 'Status', 'Diajukan', 'Dikirim ke Korwil', 'Divalidasi', 'Catatan pengembalian terakhir', '']">
            @forelse ($laporan as $satuLaporan)
                @php($pengembalianTerakhir = $satuLaporan->statusLog->filter->isPengembalian()->last())
                <tr class="align-top hover:bg-paper-100">
                    <td class="px-4 py-3 font-medium text-ink-900">{{ $satuLaporan->periode->label() }}</td>
                    <td class="px-4 py-3"><x-badge :status="$satuLaporan->status" /></td>
                    <td class="px-4 py-3 text-ink-700">{{ $satuLaporan->diajukan_pada?->format('d-m-Y H:i') ?? '—' }}</td>
                    <td class="px-4 py-3 text-ink-700">{{ $satuLaporan->dikirim_pada?->format('d-m-Y H:i') ?? '—' }}</td>
                    <td class="px-4 py-3 text-ink-700">{{ $satuLaporan->divalidasi_pada?->format('d-m-Y H:i') ?? '—' }}</td>
                    <td class="px-4 py-3 text-ink-500">
                        @if ($pengembalianTerakhir)
                            {{ $pengembalianTerakhir->catatan }}
                            <span class="block text-xs text-ink-400">{{ $pengembalianTerakhir->labelAksi() }}, {{ $pengembalianTerakhir->created_at->format('d-m-Y') }}</span>
                        @else
                            —
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('laporan.show', $satuLaporan->id) }}" class="text-sm text-primary-700 hover:underline">Lihat</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td class="px-4 py-6 text-center text-ink-500" colspan="7">Belum ada laporan.</td>
                </tr>
            @endforelse
        </x-table>
    @endif
</x-app-layout>
