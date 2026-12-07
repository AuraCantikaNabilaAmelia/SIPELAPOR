@php
    $golongan = config('mekanisme.golongan_pns');
    $sel = function (array $nilai) use ($golongan, $asn) {
        $kunci = ['total'];
        foreach ($golongan as $kelompok => $daftar) {
            $kunci[] = "pns_{$kelompok}_jml";
            foreach ($daftar as $kode) {
                $kunci[] = "pns_{$kode}";
            }
        }
        array_push($kunci, 'cpns_jml', 'cpns_III/a', 'cpns_III/b', 'pppk_jml', 'pppk_I', 'pppk_V', 'pppk_IX', 'pppk_paruh_waktu');
        foreach ($asn['kolomPendidikan'] as $p) {
            $kunci[] = "pend_{$p}";
        }
        array_push($kunci, 'L', 'P');

        return array_map(fn ($k) => ['nilai' => $nilai[$k] ?? 0, 'tebal' => $k === 'total' || str_ends_with($k, '_jml')], $kunci);
    };
@endphp

<p class="mb-3 text-sm text-ink-500">ASN akhir periode dari 20 SD (laporan divalidasi) dan kantor Korwil (data induk). Plt KS dihitung sekali; non-ASN tidak dihitung. CPNS dicatat sebagai PNS.</p>

<x-table>
    <x-slot:kepala>
        <tr>
            <x-th rowspan="2">No</x-th>
            <x-th rowspan="2" class="text-left">Unit organisasi</x-th>
            <x-th rowspan="2">Jumlah</x-th>
            @foreach ($golongan as $kelompok => $daftar)
                <x-th :colspan="count($daftar) + 1">Gol. {{ $kelompok }}</x-th>
            @endforeach
            <x-th colspan="3">CPNS</x-th>
            <x-th colspan="5">PPPK</x-th>
            <x-th :colspan="count($asn['kolomPendidikan'])">Tingkat pendidikan</x-th>
            <x-th colspan="2">Jenis kelamin</x-th>
        </tr>
        <tr>
            @foreach ($golongan as $daftar)
                <x-th>Jml</x-th>
                @foreach ($daftar as $kode)
                    <x-th>{{ substr($kode, strpos($kode, '/') + 1) }}</x-th>
                @endforeach
            @endforeach
            <x-th>Jml</x-th><x-th>III/a</x-th><x-th>III/b</x-th>
            <x-th>Jml</x-th><x-th>I</x-th><x-th>V</x-th><x-th>IX</x-th><x-th>Paruh waktu</x-th>
            @foreach ($asn['kolomPendidikan'] as $p)
                <x-th>{{ $p }}</x-th>
            @endforeach
            <x-th>L</x-th><x-th>P</x-th>
        </tr>
    </x-slot:kepala>

    @foreach ($asn['kelompok'] as $kelompok)
        @if ($kelompok['judul'])
            <tr>
                <td class="px-2 py-2 text-center text-ink-500">{{ $kelompok['nomor'] }}</td>
                <td class="px-2 py-2 font-medium text-ink-900" colspan="99">{{ $kelompok['judul'] }}</td>
            </tr>
        @endif
        @foreach ($kelompok['baris'] as $i => $baris)
            <tr class="hover:bg-paper-100">
                <td class="px-2 py-2 text-center text-ink-500">{{ ! $kelompok['judul'] && $i === 0 ? $kelompok['nomor'] : '' }}</td>
                <td class="whitespace-nowrap px-2 py-2 text-ink-900">{{ $baris['label'] }}</td>
                @foreach ($sel($baris['nilai']) as $kolom)
                    <x-angka :nilai="$kolom['nilai']" :tebal="$kolom['tebal']" />
                @endforeach
            </tr>
        @endforeach
        @if ($kelompok['jumlah'])
            <tr class="bg-paper-100">
                <td></td>
                <td class="px-2 py-2 font-semibold text-ink-900">Jumlah</td>
                @foreach ($sel($kelompok['jumlah']) as $kolom)
                    <x-angka :nilai="$kolom['nilai']" tebal />
                @endforeach
            </tr>
        @endif
    @endforeach
    <tr class="bg-paper-100">
        <td></td>
        <td class="px-2 py-2 font-semibold text-ink-900">Jumlah SD</td>
        @foreach ($sel($asn['jumlahBawah']) as $kolom)
            <x-angka :nilai="$kolom['nilai']" tebal />
        @endforeach
    </tr>
</x-table>
