<x-app-layout title="Pratinjau Impor Pegawai">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-3 text-sm">
            <span class="text-ink-700">Total baris: {{ count($hasil) }}</span>
            <span class="text-status-divalidasi">Siap disimpan: {{ $jumlahOk }}</span>
            <span class="text-status-dikembalikan">Error: {{ $jumlahError }}</span>
        </div>
        <x-button variant="secondary" href="{{ route('admin.impor.index') }}">Unggah Ulang</x-button>
    </div>

    <x-table :headings="['Baris', 'Nama', 'NIP', 'NPSN', 'Jabatan', 'Golongan', 'Status', 'Catatan']">
        @foreach ($hasil as $baris)
            @php
                $badgeStatus = match ($baris['status']) {
                    'ok' => 'divalidasi',
                    'peringatan' => 'diajukan_ke_ks',
                    default => 'dikembalikan',
                };
            @endphp
            <tr class="hover:bg-paper-100">
                <td class="px-4 py-3 text-ink-500">{{ $baris['baris'] }}</td>
                <td class="px-4 py-3 font-medium text-ink-900">{{ $baris['nama'] ?: '—' }}</td>
                <td class="px-4 py-3 text-ink-700">{{ $baris['nip'] ?: '—' }}</td>
                <td class="px-4 py-3 text-ink-700">{{ $baris['npsn'] ?: '—' }}</td>
                <td class="px-4 py-3 text-ink-700">{{ $baris['nama_jabatan'] ?: '—' }}</td>
                <td class="px-4 py-3 text-ink-700">{{ $baris['kode_golongan'] ?: '—' }}</td>
                <td class="px-4 py-3">
                    <x-badge :status="$badgeStatus">{{ ucfirst($baris['status']) }}</x-badge>
                </td>
                <td class="px-4 py-3 text-xs text-ink-500">
                    @foreach ($baris['catatan'] as $catatan)
                        <div>{{ $catatan }}</div>
                    @endforeach
                </td>
            </tr>
        @endforeach
    </x-table>

    <form method="POST" action="{{ route('admin.impor.store') }}" class="mt-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-button :disabled="$jumlahOk === 0">
            Simpan {{ $jumlahOk }} Pegawai
        </x-button>
        @if ($jumlahOk === 0)
            <p class="mt-2 text-sm text-status-dikembalikan">
                Tidak ada baris yang siap disimpan — semua baris berstatus error. Perbaiki berkas lalu unggah ulang.
            </p>
        @endif
    </form>
</x-app-layout>
