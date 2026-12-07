<x-app-layout title="Laporan Masuk">
    @if (! $sekolah)
        <x-alert variant="danger">Akun Anda belum terhubung ke sekolah manapun. Hubungi admin.</x-alert>
    @else
        <p class="mb-4 text-sm text-ink-500">Laporan {{ $sekolah->nama }} yang menunggu persetujuan Anda.</p>

        <x-table :headings="['Periode', 'Status', 'Diajukan', '']">
            @forelse ($laporan as $satuLaporan)
                <tr class="hover:bg-paper-100">
                    <td class="px-4 py-3 font-medium text-ink-900">{{ $satuLaporan->periode->label() }}</td>
                    <td class="px-4 py-3"><x-badge :status="$satuLaporan->status" /></td>
                    <td class="px-4 py-3 text-ink-700">{{ $satuLaporan->diajukan_pada?->format('d-m-Y H:i') }}</td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('laporan.show', $satuLaporan->id) }}" class="text-sm text-primary-700 hover:underline">Periksa</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td class="px-4 py-6 text-center text-ink-500" colspan="4">Tidak ada laporan yang menunggu persetujuan.</td>
                </tr>
            @endforelse
        </x-table>
    @endif
</x-app-layout>
