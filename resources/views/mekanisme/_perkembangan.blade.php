@php
    $periodeLalu = $periode->periodeSebelumnya();
    $baris = array_merge(
        [['uraian' => 'A. Jumlah ASN menurut keadaan akhir '.($periodeLalu?->label() ?? 'bulan lalu').' (Korwil dan SD)', 'data' => $perkembangan['awal'], 'tebal' => true]],
        [['uraian' => 'B. Jumlah penambahan ASN bulan '.$periode->label().' dikarenakan:', 'data' => ['jml' => $perkembangan['jumlahPenambahan'], 'sel' => []], 'tebal' => true]],
        array_map(fn ($b) => ['uraian' => $b['uraian'], 'data' => $b, 'tebal' => false], array_values($perkembangan['penambahan'])),
        [['uraian' => 'C. Jumlah pengurangan ASN bulan '.$periode->label().' dikarenakan:', 'data' => ['jml' => $perkembangan['jumlahPengurangan'], 'sel' => []], 'tebal' => true]],
        array_map(fn ($b) => ['uraian' => $b['uraian'], 'data' => $b, 'tebal' => false], array_values($perkembangan['pengurangan'])),
        [['uraian' => 'Jumlah kekuatan (A + B) − C', 'data' => $perkembangan['hitungan'], 'tebal' => true]],
        [['uraian' => 'ASN keadaan akhir '.$periode->label().' (Rekap ASN)', 'data' => $perkembangan['akhir'], 'tebal' => true]],
    );
    $kolomPns = \App\Services\Mekanisme\KolomMekanisme::golonganPns();
@endphp

<p class="mb-3 text-sm text-ink-500">
    Bagian II (ASN). Bagian I (CPNS) di file Excel selalu bernilai 0 karena CPNS dicatat sebagai PNS. Mutasi antar SD di kecamatan tidak dihitung;
    selisih baris (A + B) − C dengan keadaan akhir per golongan berasal dari kenaikan pangkat.
</p>

<x-table>
    <x-slot:kepala>
        <tr>
            <x-th rowspan="2" class="text-left">Uraian</x-th>
            <x-th rowspan="2">Jml seluruh</x-th>
            <x-th :colspan="count($kolomPns)">PNS golongan ruang</x-th>
            <x-th :colspan="count($perkembangan['kolom']) - count($kolomPns)">PPPK</x-th>
        </tr>
        <tr>
            @foreach ($perkembangan['kolom'] as $kolom)
                <x-th>{{ $kolom === 'paruh_waktu' ? 'Paruh waktu' : $kolom }}</x-th>
            @endforeach
        </tr>
    </x-slot:kepala>

    @foreach ($baris as $b)
        <tr class="{{ $b['tebal'] ? 'bg-paper-100' : 'hover:bg-paper-100' }}">
            <td class="min-w-72 px-2 py-2 {{ $b['tebal'] ? 'font-medium text-ink-900' : 'pl-6 text-ink-700' }}">{{ $b['uraian'] }}</td>
            <x-angka :nilai="$b['data']['jml']" tebal />
            @foreach ($perkembangan['kolom'] as $kolom)
                <x-angka :nilai="$b['data']['sel'][$kolom] ?? 0" :tebal="$b['tebal']" />
            @endforeach
        </tr>
    @endforeach
</x-table>
