<x-app-layout title="Kelola Pengguna & Peran">
    <x-daftar-error />

    <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" class="flex flex-wrap items-end gap-3" x-data x-on:change="$el.submit()">
            <x-input name="cari" label="Cari" placeholder="Nama atau email..." :value="$cari" />
            <x-select name="peran" label="Peran" :options="$opsiPeran" :value="$peran" placeholder="Semua peran" />
        </form>

        <x-button href="{{ route('admin.pengguna.create') }}">Tambah Pengguna</x-button>
    </div>

    <x-table :headings="['Nama', 'Peran', 'Sekolah', 'Status', '']">
        @forelse ($pengguna as $user)
            @php($sekolah = $user->sekolahList())
            <tr class="hover:bg-paper-100">
                <td class="px-4 py-3">
                    <p class="font-medium text-ink-900">{{ $user->name }}</p>
                    <p class="text-xs text-ink-500">{{ $user->email }}</p>
                </td>
                <td class="px-4 py-3">
                    <x-badge status="draft">{{ $opsiPeran[$user->getRoleNames()->first()] ?? 'Tanpa peran' }}</x-badge>
                </td>
                <td class="px-4 py-3 text-ink-700">
                    @forelse ($sekolah as $s)
                        <p class="whitespace-nowrap">
                            {{ $s->nama }}
                            @if ($s->pivot?->is_plt) <x-badge status="diajukan_ke_ks">Plt</x-badge> @endif
                        </p>
                    @empty
                        <span class="text-ink-400">–</span>
                    @endforelse
                </td>
                <td class="px-4 py-3">
                    @if ($user->is_aktif)
                        <x-badge status="divalidasi">Aktif</x-badge>
                    @else
                        <x-badge status="dikembalikan">Nonaktif</x-badge>
                    @endif
                </td>
                <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                    <a href="{{ route('admin.pengguna.edit', $user) }}" class="text-primary-700 hover:underline">Ubah</a>

                    @unless ($user->is(auth()->user()))
                        <form method="POST" action="{{ route('admin.pengguna.status', $user) }}" class="ml-3 inline">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_aktif" value="{{ $user->is_aktif ? 0 : 1 }}">
                            <button type="submit" class="text-primary-700 hover:underline">{{ $user->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </form>

                        @if ($riwayat[$user->id])
                            <span class="ml-3 text-ink-400" title="Sudah punya riwayat laporan/rekap; cukup dinonaktifkan.">Hapus</span>
                        @else
                            <button type="button" class="ml-3 text-status-dikembalikan hover:underline" x-data x-on:click="$dispatch('open-modal', 'hapus-pengguna-{{ $user->id }}')">Hapus</button>
                            <x-modal-confirm :name="'hapus-pengguna-'.$user->id" title="Hapus akun ini?">
                                <x-slot:description>Akun {{ $user->name }} belum punya riwayat dan akan dihapus permanen.</x-slot:description>
                                <form method="POST" action="{{ route('admin.pengguna.destroy', $user) }}" id="form-hapus-pengguna-{{ $user->id }}">
                                    @csrf
                                    @method('DELETE')
                                </form>
                                <x-slot:footer>
                                    <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
                                    <x-button variant="danger" type="submit" form="form-hapus-pengguna-{{ $user->id }}">Hapus</x-button>
                                </x-slot:footer>
                            </x-modal-confirm>
                        @endif
                    @endunless
                </td>
            </tr>
        @empty
            <tr><td class="px-4 py-6 text-center text-ink-500" colspan="5">Tidak ada pengguna yang cocok.</td></tr>
        @endforelse
    </x-table>

    <p class="mt-3 text-xs text-ink-500">
        Akun yang sudah punya riwayat (membuat, mengajukan, atau memvalidasi laporan/rekap) tidak bisa dihapus; nonaktifkan supaya tidak bisa login.
    </p>
</x-app-layout>
