<x-app-layout title="Riwayat Persetujuan">
    @if (! $sekolah)
        <x-alert variant="danger">Akun Anda belum terhubung ke sekolah manapun. Hubungi admin.</x-alert>
    @else
        <p class="mb-4 text-sm text-ink-500">Riwayat status laporan {{ $sekolah->nama }}.</p>

        <x-table :headings="['Waktu', 'Periode', 'Aksi', 'Oleh', 'Catatan', '']">
            @forelse ($log as $entri)
                <tr class="align-top hover:bg-paper-100">
                    <td class="px-4 py-3 text-ink-700">{{ $entri->created_at->format('d-m-Y H:i') }}</td>
                    <td class="px-4 py-3 font-medium text-ink-900">{{ $entri->laporanBulanan->periode->label() }}</td>
                    <td class="px-4 py-3">
                        <x-badge :status="$entri->isPengembalian() ? 'dikembalikan' : $entri->status_ke">{{ $entri->labelAksi() }}</x-badge>
                    </td>
                    <td class="px-4 py-3 text-ink-700">{{ $entri->pengguna->name }}</td>
                    <td class="px-4 py-3 text-ink-500">{{ $entri->catatan ?? '—' }}</td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('laporan.show', $entri->laporan_bulanan_id) }}" class="text-sm text-primary-700 hover:underline">Lihat</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td class="px-4 py-6 text-center text-ink-500" colspan="6">Belum ada riwayat.</td>
                </tr>
            @endforelse
        </x-table>
    @endif
</x-app-layout>
