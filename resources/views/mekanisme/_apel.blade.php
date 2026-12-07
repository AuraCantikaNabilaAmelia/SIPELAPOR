@php($kolomApel = \App\Models\ApelKorwil::kolom())

<div class="mb-3 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-ink-500">Rekap pegawai kantor Korwil yang tidak mengikuti apel / tidak masuk kerja.</p>
    @if ($korwil && $rekap->isDraft())
        <x-button href="{{ route('korwil.apel', ['periode_id' => $periode->id]) }}" variant="secondary">Ubah Lampiran Apel</x-button>
    @endif
</div>

<x-table>
    <x-slot:kepala>
        <tr>
            <x-th class="text-left">Nama / Pangkat</x-th>
            <x-th class="text-left">Jabatan</x-th>
            @foreach ($kolomApel as $kolom => $label)
                <x-th>{{ str_starts_with($kolom, 'kerja_') ? 'K-' : '' }}{{ $label }}</x-th>
            @endforeach
        </tr>
    </x-slot:kepala>

    @forelse ($apel as $pegawai)
        <tr class="hover:bg-paper-100">
            <td class="whitespace-nowrap px-2 py-2">
                <p class="text-ink-900">{{ $pegawai['nama'] }}</p>
                <p class="text-xs text-ink-500">{{ $pegawai['pangkat'] }}</p>
            </td>
            <td class="px-2 py-2 text-ink-700">{{ $pegawai['jabatan'] }}</td>
            @foreach ($kolomApel as $kolom => $label)
                <x-angka :nilai="$pegawai['nilai'][$kolom] ?? 0" />
            @endforeach
        </tr>
    @empty
        <tr>
            <td class="px-4 py-6 text-center text-ink-500" colspan="30">Belum ada pegawai kantor Korwil aktif.</td>
        </tr>
    @endforelse
</x-table>
<p class="mt-2 text-xs text-ink-500">Kolom berawalan K- adalah keterangan tidak masuk kerja; K-MASUK = jumlah hari tidak masuk kerja.</p>
