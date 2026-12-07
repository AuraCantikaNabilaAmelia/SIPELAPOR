@php
    $apel = config('mekanisme.apel');
@endphp

<x-app-layout title="Apel Korwil">
    @if (! $periode)
        <x-alert variant="info">Belum ada periode yang dibuka.</x-alert>
    @else
        <form method="GET" class="mb-4 w-48">
            <x-select name="periode_id" label="Periode" :options="$opsiPeriode" :value="$periode->id" onchange="this.form.submit()" />
        </form>

        @if ($errors->any())
            <x-alert variant="danger" class="mb-4">{{ $errors->first() }}</x-alert>
        @endif

        @if ($terkunci)
            <x-alert variant="warning" class="mb-4">Rekap Mekanisme {{ $periode->label() }} sudah diajukan, lampiran Apel tidak bisa diubah lagi.</x-alert>
        @endif

        <p class="mb-3 text-sm text-ink-500">
            Lampiran 1 Mekanisme: rekap pegawai kantor Korwil yang tidak mengikuti apel atau tidak masuk kerja selama {{ $periode->label() }}. Kosongkan bila nihil.
        </p>

        <form method="POST" action="{{ route('korwil.apel.update') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="periode_id" value="{{ $periode->id }}">

            <x-table>
                <x-slot:kepala>
                    <tr>
                        <x-th rowspan="2" class="text-left">Nama / Pangkat</x-th>
                        <x-th rowspan="2">L/P</x-th>
                        <x-th rowspan="2" class="text-left">Jabatan</x-th>
                        <x-th :colspan="count($apel['tidak_apel'])">Tidak masuk apel</x-th>
                        <x-th :colspan="count($apel['keterangan_apel'])">Keterangan apel</x-th>
                        <x-th>Tidak masuk</x-th>
                        <x-th :colspan="count($apel['keterangan_kerja'])">Keterangan tidak masuk kerja</x-th>
                    </tr>
                    <tr>
                        @foreach (array_merge($apel['tidak_apel'], $apel['keterangan_apel'], ['_' => 'KERJA'], $apel['keterangan_kerja']) as $label)
                            <x-th>{{ $label }}</x-th>
                        @endforeach
                    </tr>
                </x-slot:kepala>

                @forelse ($baris as $pegawai)
                    <tr class="hover:bg-paper-100">
                        <td class="px-2 py-2">
                            <p class="font-medium text-ink-900">{{ $pegawai['nama'] }}</p>
                            <p class="text-xs text-ink-500">{{ $pegawai['pangkat'] }}</p>
                        </td>
                        <td class="px-2 py-2 text-center text-ink-700">{{ $pegawai['l_p'] }}</td>
                        <td class="px-2 py-2 text-ink-700">{{ $pegawai['jabatan'] }}</td>
                        @foreach (\App\Models\ApelKorwil::kolom() as $kolom => $label)
                            <td class="px-1 py-2">
                                <input type="number" min="0" name="nilai[{{ $pegawai['pegawai_id'] }}][{{ $kolom }}]"
                                    value="{{ old("nilai.{$pegawai['pegawai_id']}.{$kolom}", $pegawai['nilai'][$kolom] ?? null) }}"
                                    class="form-control w-14" aria-label="{{ $pegawai['nama'] }} {{ $label }}" @disabled($terkunci)>
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-6 text-center text-ink-500" colspan="28">Belum ada pegawai kantor Korwil aktif. Tambahkan lewat menu Pegawai Kantor Korwil.</td>
                    </tr>
                @endforelse
            </x-table>

            @unless ($terkunci)
                <div class="mt-4">
                    <x-button>Simpan Lampiran Apel</x-button>
                </div>
            @endunless
        </form>
    @endif
</x-app-layout>
