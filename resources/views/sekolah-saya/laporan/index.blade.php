<x-app-layout title="Laporan Bulanan">
    @if (! $sekolah)
        <x-alert variant="danger">Akun Anda belum terhubung ke sekolah manapun. Hubungi admin.</x-alert>
    @else
        <x-table :headings="['Periode', 'Status', 'Hari Sekolah Efektif', '']">
            @forelse ($laporan as $satuLaporan)
                <tr class="hover:bg-paper-100">
                    <td class="px-4 py-3 font-medium text-ink-900">{{ $satuLaporan->periode->label() }}</td>
                    <td class="px-4 py-3"><x-badge :status="$satuLaporan->status" /></td>
                    <td class="px-4 py-3 text-ink-700">{{ $satuLaporan->hari_sekolah_efektif ?? '—' }}</td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('sekolah-saya.laporan.show', $satuLaporan->id) }}" class="text-sm text-primary-700 hover:underline">
                            {{ $satuLaporan->isDraft() ? 'Isi Laporan' : 'Lihat' }}
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td class="px-4 py-6 text-center text-ink-500" colspan="4">Belum ada periode yang dibuka untuk sekolah Anda.</td>
                </tr>
            @endforelse
        </x-table>
    @endif
</x-app-layout>
