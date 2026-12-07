<x-app-layout title="Ringkasan Perubahan Pegawai">
    @if (! $periode)
        <x-alert>Belum ada periode laporan. Buka periode dulu di menu Kelola Periode.</x-alert>
    @else
        <form method="GET" class="mb-4 flex flex-wrap items-end gap-3" x-data x-on:change="$el.submit()">
            <x-select name="periode_id" label="Periode" :options="$opsiPeriode" :value="$periode->id" />
            <x-select name="jenis" label="Jenis perubahan" :options="$opsiJenis" :value="$filter['jenis']" placeholder="Semua jenis" />
            <x-select name="sekolah_id" label="Sekolah" :options="$opsiSekolah" :value="$filter['sekolah_id']" placeholder="Semua sekolah" />
        </form>

        <p class="mb-4 text-sm text-ink-500">
            Berdasarkan {{ $laporanDivalidasi->count() }} dari {{ $jumlahSekolah }} laporan {{ $periode->label() }} yang sudah divalidasi.
            Laporan yang belum divalidasi belum dihitung, sama seperti di Rekap Mekanisme.
        </p>

        <div class="mb-6 grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($jumlahPerJenis as $kode => $jumlah)
                <x-stat-card :label="$opsiJenis[$kode]" :value="$jumlah"
                    :href="route('korwil.perubahan-pegawai', ['periode_id' => $periode->id, 'jenis' => $kode, 'sekolah_id' => $filter['sekolah_id']])" />
            @endforeach
        </div>

        <x-table :headings="['Pegawai', 'Jenis', 'Uraian', 'Jenis SK', 'Laporan']">
            @forelse ($perubahan as $baris)
                @php($sekolahLaporan = $baris->sekolah_tujuan_id && $laporanDivalidasi->has($baris->sekolah_tujuan_id) ? $baris->sekolah_tujuan_id : $baris->sekolah_asal_id)
                <tr class="hover:bg-paper-100">
                    <td class="px-4 py-3">
                        <p class="font-medium text-ink-900">{{ $baris->pegawai->nama }}</p>
                        <p class="text-xs text-ink-500">{{ $baris->pegawai->nip ? 'NIP '.$baris->pegawai->nip : 'Tanpa NIP' }}</p>
                    </td>
                    <td class="px-4 py-3"><x-badge :status="$baris->jenis_perubahan" /></td>
                    <td class="px-4 py-3 text-ink-700"><x-uraian-perubahan :baris="$baris" /></td>
                    <td class="px-4 py-3 text-ink-500">{{ $baris->jenisMutasi?->nama ?? '–' }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                        @if ($laporanDivalidasi->has($sekolahLaporan))
                            <a href="{{ route('laporan.show', $laporanDivalidasi[$sekolahLaporan]) }}" class="text-primary-700 hover:underline">Lihat laporan</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td class="px-4 py-6 text-center text-ink-500" colspan="5">
                        Tidak ada perubahan pegawai {{ $filter['jenis'] ? 'berjenis ini ' : '' }}pada laporan yang sudah divalidasi.
                    </td>
                </tr>
            @endforelse
        </x-table>
    @endif
</x-app-layout>
