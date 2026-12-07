@php
    $korwil = auth()->user()->hasRole('operator_korwil');
    $korwilcam = auth()->user()->hasRole('korwilcam');
    $terisi = $rekap?->digenerate_pada !== null;
@endphp

<x-app-layout title="Rekap Mekanisme">
    @if (! $periode)
        <x-alert variant="info">Belum ada periode yang dibuka.</x-alert>
    @else
        <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
            <form method="GET" class="w-48">
                <x-select name="periode_id" label="Periode" :options="$opsiPeriode" :value="$periode->id" onchange="this.form.submit()" />
            </form>

            <div class="flex flex-col items-end gap-2">
                <x-badge :status="match ($rekap?->status) { 'disetujui' => 'divalidasi', 'menunggu_persetujuan' => 'diajukan_ke_ks', default => 'draft' }">
                    {{ $terisi ? \App\Models\RekapMekanisme::STATUS[$rekap->status] : 'Belum digenerate' }}
                </x-badge>
                @include('mekanisme._aksi')
            </div>
        </div>

        @if ($errors->any())
            <x-alert variant="danger" class="mb-4">{{ $errors->first() }}</x-alert>
        @endif

        @if ($rekap?->isDraft() && $rekap->catatan)
            <x-alert variant="warning" class="mb-4">
                <p class="font-medium">Dikembalikan Korwilcam</p>
                <p class="mt-1">{{ $rekap->catatan }}</p>
            </x-alert>
        @endif

        @if ($terisi)
            <p class="mb-4 text-xs text-ink-500">
                Digenerate {{ $rekap->digenerate_pada->format('d-m-Y H:i') }}
                @if ($rekap->disetujui_pada)
                    · disetujui {{ $rekap->penyetuju?->name }} {{ $rekap->disetujui_pada->format('d-m-Y H:i') }}
                @endif
            </p>

            @include('mekanisme._peringatan')

            <x-tabs :active="request('tab', 'realisasi')" :tabs="[
                'apel' => '1. Apel',
                'realisasi' => '2. Realisasi Mutasi',
                'asn' => '3. Rekap ASN',
                'perkembangan' => '4. Perkembangan',
            ]">
                <div x-show="tabAktif === 'apel'">@include('mekanisme._apel')</div>
                <div x-show="tabAktif === 'realisasi'">@include('mekanisme._realisasi')</div>
                <div x-show="tabAktif === 'asn'">@include('mekanisme._asn')</div>
                <div x-show="tabAktif === 'perkembangan'">@include('mekanisme._perkembangan')</div>
            </x-tabs>
        @else
            <x-card>
                <p class="text-sm text-ink-700">Rekap {{ $periode->label() }} belum digenerate.</p>
                @if ($hambatanGenerate)
                    <p class="mt-2 text-sm text-ink-500">{{ $hambatanGenerate }}</p>
                @endif
                @if ($korwil)
                    <p class="mt-2 text-sm text-ink-500">Lampiran Apel dan input manual Realisasi Mutasi sudah bisa diisi sebelum generate.</p>
                    <div class="mt-4">@include('mekanisme._manual')</div>
                @endif
            </x-card>
        @endif
    @endif
</x-app-layout>
