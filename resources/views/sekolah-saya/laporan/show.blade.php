@php
    $bisaDiubah = $laporan->isDraft();
    $tabAktif = request('tab', 'siswa');
@endphp

<x-app-layout :title="'Laporan '.$laporan->periode->label()">
    <div class="mb-4 flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold text-ink-900">{{ $laporan->sekolah->nama }}</h1>
            <p class="text-sm text-ink-500">Periode {{ $laporan->periode->label() }}</p>
        </div>
        <x-badge :status="$laporan->status" />
    </div>

    @if ($errors->any())
        <x-alert variant="danger" class="mb-4">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    @unless ($bisaDiubah)
        <x-alert variant="warning" class="mb-4">Laporan ini sudah tidak berstatus draft, sehingga tidak dapat diubah lagi.</x-alert>
    @endunless

    <x-tabs
        :active="$tabAktif"
        :tabs="['siswa' => 'Siswa', 'agama' => 'Agama Siswa', 'pegawai' => 'Pegawai', 'inventaris' => 'Inventaris & Lain-lain']"
    >
        {{-- Tab Siswa --}}
        <div x-show="tabAktif === 'siswa'">
            <form method="POST" action="{{ route('sekolah-saya.laporan.siswa', $laporan->id) }}">
                @csrf
                @method('PUT')

                <x-table :headings="['Kelas', 'Akhir Lalu L', 'P', 'Masuk L', 'P', 'Keluar L', 'P', 'Akhir Ini L', 'P', 'Absen S', 'I', 'A']">
                    @foreach ($laporan->siswa as $baris)
                        <tr class="hover:bg-paper-100">
                            <td class="px-4 py-2 font-medium text-ink-900">{{ \App\Support\Romawi::kelas($baris->kelas) }}</td>
                            @if ($baris->akhir_lalu_terkunci)
                                <td class="px-4 py-2 text-ink-500">{{ $baris->akhir_lalu_l }}</td>
                                <td class="px-4 py-2 text-ink-500">{{ $baris->akhir_lalu_p }}</td>
                            @else
                                <td class="px-2 py-2"><input type="number" min="0" name="siswa[{{ $baris->id }}][akhir_lalu_l]" value="{{ old("siswa.$baris->id.akhir_lalu_l", $baris->akhir_lalu_l) }}" class="form-control w-16" @disabled(! $bisaDiubah)></td>
                                <td class="px-2 py-2"><input type="number" min="0" name="siswa[{{ $baris->id }}][akhir_lalu_p]" value="{{ old("siswa.$baris->id.akhir_lalu_p", $baris->akhir_lalu_p) }}" class="form-control w-16" @disabled(! $bisaDiubah)></td>
                            @endif
                            <td class="px-2 py-2"><input type="number" min="0" name="siswa[{{ $baris->id }}][masuk_l]" value="{{ old("siswa.$baris->id.masuk_l", $baris->masuk_l) }}" class="form-control w-16" @disabled(! $bisaDiubah)></td>
                            <td class="px-2 py-2"><input type="number" min="0" name="siswa[{{ $baris->id }}][masuk_p]" value="{{ old("siswa.$baris->id.masuk_p", $baris->masuk_p) }}" class="form-control w-16" @disabled(! $bisaDiubah)></td>
                            <td class="px-2 py-2"><input type="number" min="0" name="siswa[{{ $baris->id }}][keluar_l]" value="{{ old("siswa.$baris->id.keluar_l", $baris->keluar_l) }}" class="form-control w-16" @disabled(! $bisaDiubah)></td>
                            <td class="px-2 py-2"><input type="number" min="0" name="siswa[{{ $baris->id }}][keluar_p]" value="{{ old("siswa.$baris->id.keluar_p", $baris->keluar_p) }}" class="form-control w-16" @disabled(! $bisaDiubah)></td>
                            <td class="px-4 py-2 font-medium text-ink-900">{{ $baris->akhir_ini_l }}</td>
                            <td class="px-4 py-2 font-medium text-ink-900">{{ $baris->akhir_ini_p }}</td>
                            <td class="px-2 py-2"><input type="number" min="0" name="siswa[{{ $baris->id }}][absen_s]" value="{{ old("siswa.$baris->id.absen_s", $baris->absen_s) }}" class="form-control w-14" @disabled(! $bisaDiubah)></td>
                            <td class="px-2 py-2"><input type="number" min="0" name="siswa[{{ $baris->id }}][absen_i]" value="{{ old("siswa.$baris->id.absen_i", $baris->absen_i) }}" class="form-control w-14" @disabled(! $bisaDiubah)></td>
                            <td class="px-2 py-2"><input type="number" min="0" name="siswa[{{ $baris->id }}][absen_a]" value="{{ old("siswa.$baris->id.absen_a", $baris->absen_a) }}" class="form-control w-14" @disabled(! $bisaDiubah)></td>
                        </tr>
                    @endforeach
                </x-table>

                <p class="mt-2 text-xs text-ink-500">Akhir bulan ini dihitung otomatis: akhir bulan lalu + masuk − keluar.</p>
                @if ($laporan->siswa->contains(fn ($baris) => ! $baris->akhir_lalu_terkunci))
                    <p class="mt-1 text-xs text-ink-500">Akhir bulan lalu bisa diisi manual karena ini laporan periode pertama untuk sekolah Anda.</p>
                @endif

                @if ($bisaDiubah)
                    <div class="mt-4">
                        <x-button>Simpan Data Siswa</x-button>
                    </div>
                @endif
            </form>
        </div>

        {{-- Tab Agama --}}
        <div x-show="tabAktif === 'agama'">
            <form method="POST" action="{{ route('sekolah-saya.laporan.agama', $laporan->id) }}">
                @csrf
                @method('PUT')

                @foreach ($laporan->agamaSiswa->groupBy('kelas') as $kelas => $barisAgama)
                    <h3 class="mb-2 mt-6 text-sm font-semibold text-ink-900 first:mt-0">Kelas {{ \App\Support\Romawi::kelas($kelas) }}</h3>
                    <x-table :headings="['Agama', 'L', 'P']">
                        @foreach ($barisAgama as $baris)
                            <tr class="hover:bg-paper-100">
                                <td class="px-4 py-2 text-ink-700">{{ $baris->agama }}</td>
                                <td class="px-2 py-2"><input type="number" min="0" name="agama[{{ $baris->id }}][jumlah_l]" value="{{ old("agama.$baris->id.jumlah_l", $baris->jumlah_l) }}" class="form-control w-16" @disabled(! $bisaDiubah)></td>
                                <td class="px-2 py-2"><input type="number" min="0" name="agama[{{ $baris->id }}][jumlah_p]" value="{{ old("agama.$baris->id.jumlah_p", $baris->jumlah_p) }}" class="form-control w-16" @disabled(! $bisaDiubah)></td>
                            </tr>
                        @endforeach
                    </x-table>
                @endforeach

                <p class="mt-2 text-xs text-ink-500">Total siswa per agama di tiap kelas harus sama dengan total siswa akhir bulan ini pada tab Siswa.</p>

                @if ($bisaDiubah)
                    <div class="mt-4">
                        <x-button>Simpan Data Agama</x-button>
                    </div>
                @endif
            </form>
        </div>

        {{-- Tab Pegawai --}}
        <div x-show="tabAktif === 'pegawai'">
            <form method="POST" action="{{ route('sekolah-saya.laporan.pegawai', $laporan->id) }}">
                @csrf
                @method('PUT')

                <x-table :headings="['Nama', 'NIP', 'Kelas/Mapel Diajar', 'Mapel', 'Jam Mengajar', 'Absen S', 'I', 'A']">
                    @forelse ($laporan->pegawai as $baris)
                        <tr class="hover:bg-paper-100">
                            <td class="px-4 py-2 font-medium text-ink-900">{{ $baris->pegawai->nama }}</td>
                            <td class="px-4 py-2 text-ink-500">{{ $baris->pegawai->nip ?? '—' }}</td>
                            <td class="px-2 py-2"><input type="text" name="pegawai[{{ $baris->id }}][kelas_diajar]" value="{{ old("pegawai.$baris->id.kelas_diajar", $baris->kelas_diajar) }}" class="form-control w-28" @disabled(! $bisaDiubah)></td>
                            <td class="px-2 py-2">
                                <select name="pegawai[{{ $baris->id }}][mapel_id]" class="form-control w-36" @disabled(! $bisaDiubah)>
                                    <option value="">—</option>
                                    @foreach ($mapel as $satuMapel)
                                        <option value="{{ $satuMapel->id }}" @selected((int) old("pegawai.$baris->id.mapel_id", $baris->mapel_id) === $satuMapel->id)>{{ $satuMapel->nama }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-2 py-2"><input type="number" min="0" name="pegawai[{{ $baris->id }}][jam_mengajar]" value="{{ old("pegawai.$baris->id.jam_mengajar", $baris->jam_mengajar) }}" class="form-control w-16" @disabled(! $bisaDiubah)></td>
                            <td class="px-2 py-2"><input type="number" min="0" name="pegawai[{{ $baris->id }}][absen_s]" value="{{ old("pegawai.$baris->id.absen_s", $baris->absen_s) }}" class="form-control w-14" @disabled(! $bisaDiubah)></td>
                            <td class="px-2 py-2"><input type="number" min="0" name="pegawai[{{ $baris->id }}][absen_i]" value="{{ old("pegawai.$baris->id.absen_i", $baris->absen_i) }}" class="form-control w-14" @disabled(! $bisaDiubah)></td>
                            <td class="px-2 py-2"><input type="number" min="0" name="pegawai[{{ $baris->id }}][absen_a]" value="{{ old("pegawai.$baris->id.absen_a", $baris->absen_a) }}" class="form-control w-14" @disabled(! $bisaDiubah)></td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-6 text-center text-ink-500" colspan="8">Belum ada data pegawai aktif untuk sekolah ini.</td>
                        </tr>
                    @endforelse
                </x-table>

                @if ($bisaDiubah)
                    <div class="mt-4">
                        <x-button>Simpan Data Pegawai</x-button>
                    </div>
                @endif
            </form>
        </div>

        {{-- Tab Inventaris & lain-lain --}}
        <div x-show="tabAktif === 'inventaris'">
            <form method="POST" action="{{ route('sekolah-saya.laporan.inventaris', $laporan->id) }}">
                @csrf
                @method('PUT')

                <x-card title="Hari Sekolah Efektif" class="mb-6">
                    <input type="number" min="0" max="31" name="hari_sekolah_efektif" value="{{ old('hari_sekolah_efektif', $laporan->hari_sekolah_efektif) }}" class="form-control w-24" @disabled(! $bisaDiubah)>
                </x-card>

                <h3 class="mb-2 text-sm font-semibold text-ink-900">Pramuka</h3>
                <x-table :headings="['Golongan', 'L', 'P']">
                    @foreach ($laporan->pramuka as $baris)
                        <tr class="hover:bg-paper-100">
                            <td class="px-4 py-2 text-ink-700">{{ ucfirst($baris->golongan) }}</td>
                            <td class="px-2 py-2"><input type="number" min="0" name="pramuka[{{ $baris->id }}][jumlah_l]" value="{{ old("pramuka.$baris->id.jumlah_l", $baris->jumlah_l) }}" class="form-control w-16" @disabled(! $bisaDiubah)></td>
                            <td class="px-2 py-2"><input type="number" min="0" name="pramuka[{{ $baris->id }}][jumlah_p]" value="{{ old("pramuka.$baris->id.jumlah_p", $baris->jumlah_p) }}" class="form-control w-16" @disabled(! $bisaDiubah)></td>
                        </tr>
                    @endforeach
                </x-table>

                <h3 class="mb-2 mt-6 text-sm font-semibold text-ink-900">Inventaris</h3>
                <x-table :headings="['Nama Item', 'Satuan', 'Jumlah']">
                    @foreach ($laporan->inventaris as $baris)
                        <tr class="hover:bg-paper-100">
                            <td class="px-4 py-2 text-ink-700">{{ $baris->item->nama }}</td>
                            <td class="px-4 py-2 text-ink-500">{{ $baris->item->satuan ?: '—' }}</td>
                            <td class="px-2 py-2"><input type="number" min="0" step="0.01" name="inventaris[{{ $baris->id }}][jumlah]" value="{{ old("inventaris.$baris->id.jumlah", $baris->jumlah) }}" class="form-control w-24" @disabled(! $bisaDiubah)></td>
                        </tr>
                    @endforeach
                </x-table>

                @if ($bisaDiubah)
                    <div class="mt-4">
                        <x-button>Simpan Inventaris & Lain-lain</x-button>
                    </div>
                @endif
            </form>
        </div>
    </x-tabs>
</x-app-layout>
