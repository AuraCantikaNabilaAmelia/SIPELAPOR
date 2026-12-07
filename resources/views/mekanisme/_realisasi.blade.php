@php($kolomPns = \App\Services\Mekanisme\KolomMekanisme::golonganPns())

<p class="mb-3 text-sm text-ink-500">
    Jumlah SK per jenis mutasi × golongan dari perubahan pegawai laporan yang divalidasi, ditambah input manual.
    Angka bertanda <x-badge status="ganti_status">M</x-badge> berisi input manual.
</p>

<x-table>
    <x-slot:kepala>
        <tr>
            <x-th rowspan="2">No</x-th>
            <x-th rowspan="2" class="text-left">Uraian unsur mutasi</x-th>
            <x-th rowspan="2">Jumlah</x-th>
            <x-th :colspan="count($kolomPns)">Golongan / ruang PNS</x-th>
            <x-th :colspan="count($realisasi['kolom']) - count($kolomPns)">PPPK</x-th>
        </tr>
        <tr>
            @foreach ($realisasi['kolom'] as $kolom)
                <x-th>{{ $kolom }}</x-th>
            @endforeach
        </tr>
    </x-slot:kepala>

    @foreach ($realisasi['baris'] as $baris)
        <tr class="hover:bg-paper-100">
            <td class="px-2 py-2 text-center text-ink-500">{{ $baris['nomor'] }}</td>
            <td class="min-w-64 px-2 py-2 text-ink-900">
                {{ $baris['nama'] }}
                @if ($baris['jumlah_manual'])
                    <x-badge status="ganti_status">input manual: {{ $baris['jumlah_manual'] }}</x-badge>
                @endif
            </td>
            <x-angka :nilai="$baris['jumlah']" tebal />
            @foreach ($realisasi['kolom'] as $kolom)
                <x-angka :nilai="$baris['sel'][$kolom]">
                    @if ($baris['manual'][$kolom])
                        <x-badge status="ganti_status">M</x-badge>
                    @endif
                </x-angka>
            @endforeach
        </tr>
    @endforeach
    <tr class="bg-paper-100">
        <td></td>
        <td class="px-2 py-2 font-semibold text-ink-900">Jumlah</td>
        <x-angka :nilai="$realisasi['total']['jumlah']" tebal />
        @foreach ($realisasi['kolom'] as $kolom)
            <x-angka :nilai="$realisasi['total']['sel'][$kolom]" tebal />
        @endforeach
    </tr>
</x-table>

<div class="mt-6">@include('mekanisme._manual')</div>
