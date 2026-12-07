@props(['laporan', 'hambatanAjukan' => null, 'hambatanValidasi' => null])

@php
    $bolehAjukan = $laporan->isDraft() && auth()->user()->can('ajukan', $laporan);
    $bolehTinjauKs = $laporan->status === 'diajukan_ke_ks' && auth()->user()->can('tinjauKepalaSekolah', $laporan);
    $bolehTinjauKorwil = $laporan->status === 'dikirim' && auth()->user()->can('tinjauKorwil', $laporan);
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col items-end gap-2']) }}>
    <x-badge :status="$laporan->status" />

    @if ($bolehAjukan)
        <x-button type="button" :disabled="(bool) $hambatanAjukan" x-data="" x-on:click="$dispatch('open-modal', 'ajukan-laporan')">
            Ajukan ke Kepala Sekolah
        </x-button>
    @elseif ($bolehTinjauKs)
        <div class="flex gap-2">
            <x-button type="button" variant="secondary" x-data="" x-on:click="$dispatch('open-modal', 'kembalikan-laporan')">Kembalikan</x-button>
            <x-button type="button" x-data="" x-on:click="$dispatch('open-modal', 'setujui-laporan')">Setujui &amp; Kirim ke Korwil</x-button>
        </div>
    @elseif ($bolehTinjauKorwil)
        <div class="flex gap-2">
            <x-button type="button" variant="secondary" x-data="" x-on:click="$dispatch('open-modal', 'kembalikan-laporan')">Kembalikan</x-button>
            <x-button type="button" :disabled="(bool) $hambatanValidasi" x-data="" x-on:click="$dispatch('open-modal', 'validasi-laporan')">Validasi</x-button>
        </div>
    @endif

    @php($hambatan = $bolehAjukan ? $hambatanAjukan : ($bolehTinjauKorwil ? $hambatanValidasi : null))
    @if ($hambatan)
        <p class="max-w-xs text-right text-xs text-ink-500">{{ $hambatan }}</p>
    @endif
</div>

@if ($bolehAjukan)
    <x-modal-confirm name="ajukan-laporan" title="Ajukan laporan ke Kepala Sekolah?">
        <x-slot:description>Setelah diajukan, laporan tidak bisa diubah lagi kecuali dikembalikan. Perubahan pegawai periode ini akan dicatat resmi.</x-slot:description>
        <form method="POST" action="{{ route('laporan.ajukan', $laporan->id) }}" id="form-ajukan-laporan">@csrf</form>
        <x-slot:footer>
            <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
            <x-button type="submit" form="form-ajukan-laporan">Ajukan</x-button>
        </x-slot:footer>
    </x-modal-confirm>
@endif

@if ($bolehTinjauKs)
    <x-modal-confirm name="setujui-laporan" title="Setujui laporan ini?">
        <x-slot:description>Laporan akan dikirim ke Korwil untuk divalidasi.</x-slot:description>
        <form method="POST" action="{{ route('laporan.setujui', $laporan->id) }}" id="form-setujui-laporan">@csrf</form>
        <x-slot:footer>
            <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
            <x-button type="submit" form="form-setujui-laporan">Setujui &amp; Kirim</x-button>
        </x-slot:footer>
    </x-modal-confirm>
@endif

@if ($bolehTinjauKorwil)
    <x-modal-confirm name="validasi-laporan" title="Validasi laporan ini?">
        <x-slot:description>Perubahan pegawai akan dicatat resmi dan diterapkan ke data induk pegawai. Tindakan ini tidak bisa dibatalkan.</x-slot:description>
        <form method="POST" action="{{ route('laporan.validasi', $laporan->id) }}" id="form-validasi-laporan">@csrf</form>
        <x-slot:footer>
            <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
            <x-button type="submit" form="form-validasi-laporan">Validasi</x-button>
        </x-slot:footer>
    </x-modal-confirm>
@endif

@if ($bolehTinjauKs || $bolehTinjauKorwil)
    <x-modal-confirm name="kembalikan-laporan" title="Kembalikan laporan ke operator sekolah?">
        <x-slot:description>Laporan kembali menjadi draft dan bisa diperbaiki operator. Tuliskan apa yang perlu diperbaiki.</x-slot:description>
        <form method="POST" action="{{ route('laporan.kembalikan', $laporan->id) }}" id="form-kembalikan-laporan">
            @csrf
            <x-textarea name="catatan" label="Catatan pengembalian" rows="4" required />
        </form>
        <x-slot:footer>
            <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
            <x-button variant="danger" type="submit" form="form-kembalikan-laporan">Kembalikan</x-button>
        </x-slot:footer>
    </x-modal-confirm>
@endif
