@props(['tabs', 'active' => null])

@php
    $aktifAwal = $active ?? array_key_first($tabs);
@endphp

<div x-data="{ tabAktif: @js($aktifAwal) }">
    <div class="mb-6 flex gap-1 overflow-x-auto border-b border-border">
        @foreach ($tabs as $kunci => $label)
            <button
                type="button"
                x-on:click="tabAktif = '{{ $kunci }}'"
                x-bind:class="tabAktif === '{{ $kunci }}' ? 'border-primary-700 text-primary-700' : 'border-transparent text-ink-500 hover:text-ink-700'"
                class="shrink-0 border-b-2 px-4 py-2 text-sm font-medium"
            >{{ $label }}</button>
        @endforeach
    </div>

    {{ $slot }}
</div>
