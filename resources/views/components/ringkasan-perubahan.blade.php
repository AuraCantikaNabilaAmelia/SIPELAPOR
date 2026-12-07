@props(['perubahan', 'kosong' => 'Belum ada perubahan pegawai yang terdeteksi.'])

@php
    $jumlahPerJenis = $perubahan->countBy('jenis_perubahan');
    $selainTetap = $perubahan->where('jenis_perubahan', '!=', 'tetap');
@endphp

<div {{ $attributes }}>
    @if ($perubahan->isEmpty())
        <p class="text-sm text-ink-500">{{ $kosong }}</p>
    @else
        <div class="mb-3 flex flex-wrap gap-2">
            @foreach (\App\Models\PerubahanPegawai::JENIS as $jenis => $label)
                @if ($jumlahPerJenis->has($jenis))
                    <x-badge :status="$jenis">{{ $label }}: {{ $jumlahPerJenis[$jenis] }}</x-badge>
                @endif
            @endforeach
        </div>

        @if ($selainTetap->isNotEmpty())
            <ul class="divide-y divide-border text-sm">
                @foreach ($selainTetap as $baris)
                    <li class="flex flex-wrap items-baseline gap-x-3 gap-y-1 py-2">
                        <x-badge :status="$baris->jenis_perubahan" />
                        <span class="font-medium text-ink-900">{{ $baris->pegawai->nama }}</span>
                        <x-uraian-perubahan :baris="$baris" class="text-ink-500" />
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</div>
