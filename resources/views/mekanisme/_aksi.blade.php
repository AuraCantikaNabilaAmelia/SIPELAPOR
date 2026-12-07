{{-- Tombol per peran untuk rekap periode terpilih. --}}
<div class="flex flex-wrap justify-end gap-2">
    @if ($korwil && (! $rekap || $rekap->isDraft()))
        <form method="POST" action="{{ route('korwil.rekap-mekanisme.generate', $periode->id) }}">
            @csrf
            <x-button :variant="$terisi ? 'secondary' : 'primary'" :disabled="(bool) $hambatanGenerate">{{ $terisi ? 'Generate Ulang' : 'Generate Rekap' }}</x-button>
        </form>

        @if ($terisi)
            <x-button type="button" :disabled="(bool) $hambatanAjukan" x-data="" x-on:click="$dispatch('open-modal', 'ajukan-rekap')">Ajukan ke Korwilcam</x-button>
        @endif
    @endif

    @if ($korwilcam && $rekap?->status === 'menunggu_persetujuan')
        <x-button type="button" variant="secondary" x-data="" x-on:click="$dispatch('open-modal', 'kembalikan-rekap')">Kembalikan</x-button>
        <x-button type="button" x-data="" x-on:click="$dispatch('open-modal', 'setujui-rekap')">Setujui</x-button>
    @endif

    @if ($rekap?->isDisetujui())
        <x-button href="{{ route('rekap-mekanisme.ekspor', $rekap->id) }}">Unduh Excel</x-button>
    @endif
</div>

@php($hambatan = $korwil && $rekap?->isDraft() ? ($terisi ? $hambatanAjukan : $hambatanGenerate) : null)
@if ($hambatan && $terisi)
    <p class="max-w-md text-right text-xs text-ink-500">{{ $hambatan }}</p>
@endif

@if ($korwil && $terisi && $rekap->isDraft())
    <x-modal-confirm name="ajukan-rekap" title="Ajukan Rekap Mekanisme ke Korwilcam?">
        <x-slot:description>Setelah diajukan, rekap, lampiran Apel, dan input manual tidak bisa diubah kecuali dikembalikan Korwilcam.</x-slot:description>
        <form method="POST" action="{{ route('korwil.rekap-mekanisme.ajukan', $rekap->id) }}" id="form-ajukan-rekap">@csrf</form>
        <x-slot:footer>
            <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
            <x-button type="submit" form="form-ajukan-rekap">Ajukan</x-button>
        </x-slot:footer>
    </x-modal-confirm>
@endif

@if ($korwilcam && $rekap?->status === 'menunggu_persetujuan')
    <x-modal-confirm name="setujui-rekap" title="Setujui Rekap Mekanisme?">
        <x-slot:description>Rekap akan terkunci dan bisa diekspor ke Excel.</x-slot:description>
        <form method="POST" action="{{ route('korwilcam.rekap-mekanisme.setujui', $rekap->id) }}" id="form-setujui-rekap">@csrf</form>
        <x-slot:footer>
            <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
            <x-button type="submit" form="form-setujui-rekap">Setujui</x-button>
        </x-slot:footer>
    </x-modal-confirm>

    <x-modal-confirm name="kembalikan-rekap" title="Kembalikan rekap ke operator Korwil?">
        <form method="POST" action="{{ route('korwilcam.rekap-mekanisme.kembalikan', $rekap->id) }}" id="form-kembalikan-rekap">
            @csrf
            <x-textarea name="catatan" label="Catatan pengembalian" rows="4" required />
        </form>
        <x-slot:footer>
            <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
            <x-button variant="danger" type="submit" form="form-kembalikan-rekap">Kembalikan</x-button>
        </x-slot:footer>
    </x-modal-confirm>
@endif
