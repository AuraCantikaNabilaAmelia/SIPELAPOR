@if ($keseimbangan)
    <x-alert variant="danger" class="mb-4">
        <p class="font-medium">Perkembangan tidak seimbang dengan Rekap ASN</p>
        <p class="mt-1">
            Untuk kolom berikut, jumlah awal + penambahan − pengurangan (termasuk pergeseran golongan karena kenaikan pangkat)
            tidak sama dengan keadaan akhir di Rekap ASN. Periksa data perubahan pegawai atau input manual sebelum diajukan.
        </p>
        <x-table :headings="['Kolom', 'Harapan (A+B−C)', 'Keadaan akhir', 'Selisih']" class="mt-3 bg-white">
            @foreach ($keseimbangan as $item)
                <tr>
                    <td class="px-4 py-2 text-ink-900">{{ $item['label'] }}</td>
                    <td class="px-4 py-2 text-ink-700">{{ $item['harapan'] }}</td>
                    <td class="px-4 py-2 text-ink-700">{{ $item['akhir'] }}</td>
                    <td class="px-4 py-2 font-medium text-ink-900">{{ $item['selisih'] > 0 ? '+'.$item['selisih'] : $item['selisih'] }}</td>
                </tr>
            @endforeach
        </x-table>

        @if ($rekap->ketidakseimbangan_dikonfirmasi_pada)
            <p class="mt-3">Sudah dikonfirmasi {{ $rekap->ketidakseimbangan_dikonfirmasi_pada->format('d-m-Y H:i') }}.</p>
        @elseif ($korwil && $rekap->isDraft())
            <form method="POST" action="{{ route('korwil.rekap-mekanisme.konfirmasi', $rekap->id) }}" class="mt-3">
                @csrf
                <x-button variant="secondary">Saya sudah memeriksa ketidakseimbangan ini</x-button>
            </form>
        @endif
    </x-alert>
@endif

@unless ($rekap->awal_dari_periode_lalu)
    <x-alert variant="info" class="mb-4">Belum ada periode sebelumnya, jadi jumlah awal di Perkembangan dihitung mundur dari keadaan akhir dan cek keseimbangan tidak bermakna.</x-alert>
@endunless

@if ($peringatan)
    <x-alert variant="warning" class="mb-4">
        <p class="font-medium">Penyesuaian ke format Mekanisme saat ekspor</p>
        <p class="mt-1">Halaman ini menampilkan rincian lengkap. Karena format resmi tidak punya kolom/baris untuk data berikut, di file Excel datanya digabung:</p>
        <ul class="mt-2 list-inside list-disc">
            @foreach ($peringatan as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
    </x-alert>
@endif
