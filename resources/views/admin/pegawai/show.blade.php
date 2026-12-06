<x-app-layout :title="$pegawai->nama">
    <div class="mb-4 flex items-center justify-between">
        <x-button variant="secondary" href="{{ route('admin.pegawai.edit', $pegawai->id) }}">Ubah Biodata</x-button>
        <x-button type="button" x-data="" x-on:click="$dispatch('open-modal', 'hapus-pegawai')">Hapus Pegawai</x-button>
    </div>

    <x-card class="mb-6" title="Biodata">
        <dl class="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
            <div><dt class="text-ink-500">NIP</dt><dd class="text-ink-900">{{ $pegawai->nip ?: '—' }}</dd></div>
            <div><dt class="text-ink-500">NUPTK</dt><dd class="text-ink-900">{{ $pegawai->nuptk ?: '—' }}</dd></div>
            <div><dt class="text-ink-500">L/P</dt><dd class="text-ink-900">{{ $pegawai->l_p }}</dd></div>
            <div><dt class="text-ink-500">Agama</dt><dd class="text-ink-900">{{ $pegawai->agama ?: '—' }}</dd></div>
            <div><dt class="text-ink-500">Tempat, Tgl Lahir</dt><dd class="text-ink-900">{{ $pegawai->tempat_lahir }}, {{ optional($pegawai->tanggal_lahir)->format('d-m-Y') ?: '—' }}</dd></div>
            <div><dt class="text-ink-500">Pendidikan</dt><dd class="text-ink-900">{{ $pegawai->tingkat_pendidikan ?: '—' }} {{ $pegawai->jurusan_gelar }} ({{ $pegawai->tahun_ijazah ?: '—' }})</dd></div>
            <div><dt class="text-ink-500">Status Kepegawaian</dt><dd class="text-ink-900">{{ $pegawai->statusKepegawaian->nama }}</dd></div>
            <div><dt class="text-ink-500">Mulai Bekerja Pertama</dt><dd class="text-ink-900">{{ optional($pegawai->mulai_bekerja_pertama)->format('d-m-Y') ?: '—' }}</dd></div>
        </dl>
    </x-card>

    <div class="mb-3 flex items-center justify-between">
        <h2 class="text-base font-semibold text-ink-900">Riwayat Jabatan</h2>
        <x-button href="{{ route('admin.pegawai.riwayat-jabatan.create', $pegawai->id) }}">Tambah Penempatan</x-button>
    </div>

    <x-table :headings="['Unit', 'Sekolah', 'Jabatan', 'Golongan', 'TMT/SK', 'Plt', 'Status', '']">
        @forelse ($pegawai->riwayatJabatan as $r)
            <tr class="hover:bg-paper-100">
                <td class="px-4 py-3 text-ink-700">{{ $r->unit === 'sekolah' ? 'Sekolah' : 'Kantor Korwil' }}</td>
                <td class="px-4 py-3 text-ink-700">{{ $r->sekolah->nama ?? '—' }}</td>
                <td class="px-4 py-3 text-ink-900 font-medium">{{ $r->jabatan->nama }}</td>
                <td class="px-4 py-3 text-ink-700">{{ $r->golongan->kode ?? '—' }}</td>
                <td class="px-4 py-3 text-ink-500">
                    {{ optional($r->tanggal_sk)->format('d-m-Y') ?: '—' }}
                    @if ($r->nomor_sk) <br>{{ $r->nomor_sk }} @endif
                </td>
                <td class="px-4 py-3">
                    @if ($r->is_plt) <x-badge status="diajukan_ke_ks">Plt</x-badge> @endif
                </td>
                <td class="px-4 py-3">
                    <x-badge :status="$r->is_aktif ? 'divalidasi' : 'draft'">{{ $r->is_aktif ? 'Aktif' : 'Nonaktif' }}</x-badge>
                </td>
                <td class="px-4 py-3 text-right">
                    <a href="{{ route('admin.pegawai.riwayat-jabatan.edit', [$pegawai->id, $r->id]) }}" class="text-sm text-primary-700 hover:underline">Ubah</a>
                    <button type="button" class="ml-3 text-sm text-status-dikembalikan hover:underline" x-data="" x-on:click="$dispatch('open-modal', 'hapus-riwayat-{{ $r->id }}')">Hapus</button>

                    <x-modal-confirm :name="'hapus-riwayat-'.$r->id" title="Hapus penempatan ini?">
                        <x-slot:description>Riwayat penempatan ini akan dihapus permanen.</x-slot:description>
                        <form method="POST" action="{{ route('admin.pegawai.riwayat-jabatan.destroy', [$pegawai->id, $r->id]) }}" id="form-hapus-riwayat-{{ $r->id }}">
                            @csrf
                            @method('DELETE')
                        </form>
                        <x-slot:footer>
                            <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
                            <x-button variant="danger" type="submit" form="form-hapus-riwayat-{{ $r->id }}">Hapus</x-button>
                        </x-slot:footer>
                    </x-modal-confirm>
                </td>
            </tr>
        @empty
            <tr><td class="px-4 py-6 text-center text-ink-500" colspan="8">Belum ada riwayat jabatan.</td></tr>
        @endforelse
    </x-table>

    <x-modal-confirm name="hapus-pegawai" title="Hapus pegawai ini?">
        <x-slot:description>Seluruh riwayat jabatan pegawai ini juga akan terhapus. Tindakan ini tidak bisa dibatalkan.</x-slot:description>
        <form method="POST" action="{{ route('admin.pegawai.destroy', $pegawai->id) }}" id="form-hapus-pegawai">
            @csrf
            @method('DELETE')
        </form>
        <x-slot:footer>
            <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
            <x-button variant="danger" type="submit" form="form-hapus-pegawai">Hapus</x-button>
        </x-slot:footer>
    </x-modal-confirm>
</x-app-layout>
