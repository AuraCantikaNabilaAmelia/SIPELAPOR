@props(['ringkasan', 'opsiPeriode', 'periodeId'])

@php
    $jumlahSekolah = $ringkasan['baris']->count();
    $dasarAngka = "Dari {$ringkasan['jumlahDivalidasi']} laporan yang sudah divalidasi.";
@endphp

<div {{ $attributes->merge(['class' => 'space-y-6']) }}>
    <form method="GET" class="flex flex-wrap items-end gap-4">
        <div class="w-48">
            <x-select name="periode_id" label="Periode" :options="$opsiPeriode" :value="$periodeId" onchange="this.form.submit()" />
        </div>
        <p class="pb-2 text-sm text-ink-500">Tenggat setor {{ $ringkasan['periode']->tenggat_setor->format('d-m-Y') }}</p>
    </form>

    <div class="flex flex-wrap gap-2">
        @foreach (\App\Models\LaporanBulanan::STATUS_MONITORING as $status => $label)
            <x-badge :status="$status">{{ $label }}: {{ $ringkasan['jumlahPerStatus'][$status] }}</x-badge>
        @endforeach
        <span class="text-xs text-ink-500 self-center">dari {{ $jumlahSekolah }} SD</span>
    </div>

    <div class="grid gap-4 md:grid-cols-3">
        <x-stat-card label="Perubahan pegawai" :value="array_sum($ringkasan['perubahanPerJenis'])" :hint="$dasarAngka">
            <div class="flex flex-wrap gap-1.5">
                @foreach ($ringkasan['perubahanPerJenis'] as $jenis => $jumlah)
                    <x-badge :status="$jenis">{{ \App\Models\PerubahanPegawai::JENIS[$jenis] }}: {{ $jumlah }}</x-badge>
                @endforeach
            </div>
        </x-stat-card>

        <x-stat-card label="Total siswa" :value="number_format($ringkasan['siswa']['total'], 0, ',', '.')" :hint="$dasarAngka">
            <p class="text-sm text-ink-700">L {{ $ringkasan['siswa']['l'] }} · P {{ $ringkasan['siswa']['p'] }}</p>
        </x-stat-card>

        <x-stat-card label="Total ASN" :value="$ringkasan['asn']['total']" :hint="$dasarAngka">
            <p class="text-sm text-ink-700">
                @forelse ($ringkasan['asn']['perStatus'] as $status => $jumlah)
                    {{ $status }} {{ $jumlah }}@unless ($loop->last) · @endunless
                @empty
                    —
                @endforelse
            </p>
        </x-stat-card>
    </div>

    <x-table :headings="['Sekolah', 'Status', 'Diajukan ke KS', 'Dikirim ke Korwil', 'Divalidasi', 'Catatan pengembalian', '']">
        @foreach ($ringkasan['baris'] as $baris)
            @php($laporan = $baris['laporan'])
            <tr class="align-top hover:bg-paper-100">
                <td class="px-4 py-3 font-medium text-ink-900">{{ $baris['sekolah']->nama }}</td>
                <td class="px-4 py-3">
                    <x-badge :status="$baris['status']">{{ \App\Models\LaporanBulanan::STATUS_MONITORING[$baris['status']] }}</x-badge>
                </td>
                <td class="whitespace-nowrap px-4 py-3 text-ink-700">{{ $laporan?->diajukan_pada?->format('d-m-Y') ?? '—' }}</td>
                <td class="whitespace-nowrap px-4 py-3 text-ink-700">{{ $laporan?->dikirim_pada?->format('d-m-Y') ?? '—' }}</td>
                <td class="whitespace-nowrap px-4 py-3 text-ink-700">{{ $laporan?->divalidasi_pada?->format('d-m-Y') ?? '—' }}</td>
                <td class="px-4 py-3 text-ink-500">{{ $baris['status'] === 'dikembalikan' ? $laporan->catatan_pengembalian : '—' }}</td>
                <td class="px-4 py-3 text-right">
                    @if ($laporan)
                        <a href="{{ route('laporan.show', $laporan->id) }}" class="text-sm text-primary-700 hover:underline">Lihat</a>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-table>
</div>
