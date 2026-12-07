@props(['status'])

@php
    $labelBawaan = [
        'belum_mulai' => 'Belum Mulai',
        'draft' => 'Draft',
        'diajukan_ke_ks' => 'Diajukan ke KS',
        'dikirim' => 'Dikirim',
        'dikembalikan' => 'Dikembalikan',
        'divalidasi' => 'Divalidasi',
        ...\App\Models\PerubahanPegawai::JENIS,
    ][$status] ?? $status;
@endphp

<span {{ $attributes->merge(['class' => 'badge badge-'.$status]) }}>
    {{ $slot->isEmpty() ? $labelBawaan : $slot }}
</span>
