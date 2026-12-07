<x-app-layout :title="$judul">
    @if ($ringkasan)
        <x-monitoring-periode :ringkasan="$ringkasan" :opsi-periode="$opsiPeriode" :periode-id="$periodeId" />
    @else
        <x-alert variant="info">Belum ada periode yang dibuka.</x-alert>
    @endif
</x-app-layout>
