{{-- Input manual Realisasi Mutasi: SK yang tidak terdeteksi otomatis & perubahan pegawai kantor Korwil. --}}
<x-card title="Input manual Realisasi Mutasi">
    <p class="mb-3 text-sm text-ink-500">
        Untuk SK yang tidak terdeteksi otomatis (mis. Kenaikan Gaji Berkala) dan perubahan pegawai kantor Korwil.
        Tidak terhapus saat generate ulang; terkunci setelah rekap diajukan.
    </p>

    @if ($manual->isNotEmpty())
        <x-table :headings="['Jenis mutasi', 'Golongan', 'Jumlah', 'Keterangan', '']" class="mb-4">
            @foreach ($manual as $baris)
                <tr>
                    <td class="px-4 py-2 text-ink-900">{{ $baris->jenisMutasi->nomor_urut }}. {{ $baris->jenisMutasi->nama }}</td>
                    <td class="px-4 py-2 text-ink-700">{{ $baris->golongan?->kode ?? 'Tanpa golongan' }}</td>
                    <td class="px-4 py-2 text-ink-700">{{ $baris->jumlah }}</td>
                    <td class="px-4 py-2 text-ink-500">{{ $baris->keterangan ?? '—' }}</td>
                    <td class="px-4 py-2 text-right">
                        @if ($korwil && $bisaUbahManual)
                            <form method="POST" action="{{ route('korwil.rekap-mekanisme.manual.hapus', $baris->id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm text-status-dikembalikan hover:underline">Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    @else
        <p class="mb-4 text-sm text-ink-500">Belum ada input manual.</p>
    @endif

    @if ($korwil && $bisaUbahManual)
        <form method="POST" action="{{ route('korwil.rekap-mekanisme.manual', $periode->id) }}" class="grid gap-4 md:grid-cols-4">
            @csrf
            <div class="md:col-span-2">
                <x-select name="jenis_mutasi_id" label="Jenis mutasi" :options="$opsiJenisMutasi" placeholder="Pilih jenis SK" required />
            </div>
            <x-select name="golongan_id" label="Golongan" :options="$opsiGolongan" placeholder="Tanpa golongan" />
            <x-input name="jumlah" label="Jumlah" type="number" min="1" required />
            <div class="md:col-span-3">
                <x-input name="keterangan" label="Keterangan (opsional)" />
            </div>
            <div class="flex items-end">
                <x-button>Simpan</x-button>
            </div>
        </form>
    @endif
</x-card>
