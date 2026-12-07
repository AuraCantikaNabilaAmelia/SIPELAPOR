@props(['kecuali' => []])

{{-- Semua pesan validasi/proses dalam satu kotak merah. Field di $kecuali tidak
     ikut karena sudah tampil di bawah input-nya. Tidak tampil bila tidak ada error. --}}
@php($pesan = collect($errors->getMessages())->except($kecuali)->flatten())

@if ($pesan->isNotEmpty())
    <x-alert variant="danger" {{ $attributes->merge(['class' => 'mb-4']) }}>
        @if ($pesan->count() === 1)
            {{ $pesan->first() }}
        @else
            <ul class="list-inside list-disc">
                @foreach ($pesan as $satu)
                    <li>{{ $satu }}</li>
                @endforeach
            </ul>
        @endif
    </x-alert>
@endif
