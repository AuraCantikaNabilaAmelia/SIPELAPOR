@php
    $bisaDiubah = $laporan->isDraft();
    $tabAktif = request('tab', 'siswa');
    $belumDikonfirmasi = $laporan->pegawai->where('is_dikonfirmasi', false)->count();
@endphp

<x-app-layout :title="'Laporan '.$laporan->periode->label()">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-lg font-semibold text-ink-900">{{ $laporan->sekolah->nama }}</h1>
            <p class="text-sm text-ink-500">Periode {{ $laporan->periode->label() }}</p>
        </div>
        <div class="flex flex-col items-end gap-2">
            <x-badge :status="$laporan->status" />
            @if ($bisaDiubah)
                <x-button type="button" :disabled="$belumDikonfirmasi > 0 || $pesanLaporanLaluDraft" x-data="" x-on:click="$dispatch('open-modal', 'ajukan-laporan')">
                    Ajukan ke Kepala Sekolah
                </x-button>
                @if ($pesanLaporanLaluDraft)
                    <p class="max-w-xs text-right text-xs text-ink-500">{{ $pesanLaporanLaluDraft }}</p>
                @elseif ($belumDikonfirmasi > 0)
                    <p class="text-xs text-ink-500">{{ $belumDikonfirmasi }} pegawai belum dikonfirmasi di tab Pegawai.</p>
                @endif
            @endif
        </div>
    </div>

    @if ($bisaDiubah)
        <x-modal-confirm name="ajukan-laporan" title="Ajukan laporan ke Kepala Sekolah?">
            <x-slot:description>Setelah diajukan, laporan tidak bisa diubah lagi kecuali dikembalikan. Perubahan pegawai periode ini akan dicatat resmi.</x-slot:description>
            <form method="POST" action="{{ route('sekolah-saya.laporan.ajukan', $laporan->id) }}" id="form-ajukan-laporan">
                @csrf
            </form>
            <x-slot:footer>
                <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
                <x-button type="submit" form="form-ajukan-laporan">Ajukan</x-button>
            </x-slot:footer>
        </x-modal-confirm>
    @endif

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
            <x-card title="Ringkasan Perubahan Pegawai" class="mb-6">
                <x-ringkasan-perubahan
                    :perubahan="$perubahan"
                    :kosong="$periodePertama
                        ? 'Ini laporan pertama sekolah Anda: daftar pegawai menjadi data dasar, belum ada perubahan yang dibandingkan.'
                        : 'Belum ada perubahan terdeteksi. Konfirmasi status pegawai lalu simpan untuk melihat pratinjau.'"
                />
                @if ($bisaDiubah && ! $periodePertama)
                    <p class="mt-3 text-xs text-ink-500">Pratinjau dari data yang sudah disimpan. Dicatat resmi saat laporan diajukan.</p>
                @endif
            </x-card>

            @if ($bisaDiubah)
                <div class="mb-4 flex justify-end">
                    <x-button type="button" variant="secondary" x-data="" x-on:click="$dispatch('open-modal', 'tambah-pegawai')">
                        + Tambah Pegawai Baru
                    </x-button>
                </div>
            @endif

            <form method="POST" action="{{ route('sekolah-saya.laporan.pegawai', $laporan->id) }}">
                @csrf
                @method('PUT')

                <x-table :headings="['Pegawai', 'Konfirmasi Status', 'Golongan / Jabatan', 'Status Kepegawaian', 'SK', 'Mengajar', 'Absen S / I / A']">
                    @forelse ($laporan->pegawai as $baris)
                        @php
                            $kunci = "pegawai.{$baris->id}";
                            $nama = "pegawai[{$baris->id}]";
                            $riwayat = $baris->riwayatJabatan;
                            $isBaru = $baris->status_konfirmasi === 'baru';
                        @endphp
                        <tr class="align-top hover:bg-paper-100" x-data="{
                            status: @js((string) old("$kunci.status_konfirmasi", $baris->status_konfirmasi)),
                            golongan: @js((string) old("$kunci.golongan_baru_id", $baris->golongan_baru_id)),
                            jabatan: @js((string) old("$kunci.jabatan_baru_id", $baris->jabatan_baru_id)),
                        }">
                            <td class="px-4 py-3">
                                <p class="font-medium text-ink-900">{{ $baris->pegawai->nama }}</p>
                                <p class="text-xs text-ink-500">{{ $baris->pegawai->nip ?? 'Tanpa NIP' }}</p>
                                @if (! $baris->is_dikonfirmasi)
                                    <x-badge status="diajukan_ke_ks" class="mt-1">Belum dikonfirmasi</x-badge>
                                @endif
                            </td>
                            <td class="px-2 py-3">
                                @if ($isBaru)
                                    <input type="hidden" name="{{ $nama }}[status_konfirmasi]" value="baru">
                                    <x-badge status="masuk">Baru</x-badge>
                                    <p class="mt-1 text-xs text-ink-500">{{ \App\Models\LaporanPegawai::ALASAN_MASUK[$baris->alasan] ?? $baris->alasan }}</p>
                                    @if ($bisaDiubah && ! $riwayat)
                                        <button type="submit" form="hapus-pegawai-{{ $baris->id }}" class="mt-1 text-xs text-status-dikembalikan hover:underline">Hapus dari laporan</button>
                                    @endif
                                @else
                                    <select name="{{ $nama }}[status_konfirmasi]" x-model="status" class="form-control w-40" @disabled(! $bisaDiubah)>
                                        <option value="">Pilih status…</option>
                                        <option value="tetap">Tetap</option>
                                        @foreach (\App\Models\LaporanPegawai::KONFIRMASI_KELUAR as $nilai => $label)
                                            <option value="{{ $nilai }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <textarea name="{{ $nama }}[alasan]" rows="2" placeholder="Alasan keluar…" class="form-control mt-2 w-40"
                                        x-show="status && status !== 'tetap'" @disabled(! $bisaDiubah)>{{ old("$kunci.alasan", $baris->isKeluar() ? $baris->alasan : '') }}</textarea>
                                @endif
                            </td>
                            <td class="px-2 py-3">
                                @if ($riwayat)
                                    <p class="mb-1 text-xs text-ink-500">Saat ini: {{ $riwayat->golongan?->kode ?? '—' }} · {{ $riwayat->jabatan?->nama }}</p>
                                @endif
                                <div class="space-y-2" x-show="! ['mutasi_keluar', 'pensiun', 'meninggal', 'berhenti'].includes(status)">
                                    <select name="{{ $nama }}[golongan_baru_id]" x-model="golongan" class="form-control w-44" @disabled(! $bisaDiubah)>
                                        <option value="">{{ $riwayat ? 'Golongan tidak berubah' : 'Tanpa golongan' }}</option>
                                        @foreach ($golongan as $satuGolongan)
                                            @continue($riwayat && $satuGolongan->id === $riwayat->golongan_id)
                                            <option value="{{ $satuGolongan->id }}" @selected((string) old("$kunci.golongan_baru_id", $baris->golongan_baru_id) === (string) $satuGolongan->id)>{{ $satuGolongan->kode }}</option>
                                        @endforeach
                                    </select>
                                    <select name="{{ $nama }}[jabatan_baru_id]" x-model="jabatan" class="form-control w-44" @disabled(! $bisaDiubah)>
                                        @if ($riwayat)
                                            <option value="">Jabatan tidak berubah</option>
                                        @endif
                                        @foreach ($jabatan as $satuJabatan)
                                            @continue($riwayat && $satuJabatan->id === $riwayat->jabatan_id)
                                            <option value="{{ $satuJabatan->id }}" @selected((string) old("$kunci.jabatan_baru_id", $baris->jabatan_baru_id) === (string) $satuJabatan->id)>{{ $satuJabatan->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </td>
                            <td class="px-2 py-3">
                                <select name="{{ $nama }}[status_kepegawaian_id]" class="form-control w-36" @disabled(! $bisaDiubah)>
                                    @foreach ($statusKepegawaian as $satuStatus)
                                        <option value="{{ $satuStatus->id }}" @selected((string) old("$kunci.status_kepegawaian_id", $baris->status_kepegawaian_id) === (string) $satuStatus->id)>{{ $satuStatus->nama }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-2 py-3">
                                <div class="space-y-2" x-show="(status && status !== 'tetap') || golongan || jabatan">
                                    <input type="text" name="{{ $nama }}[nomor_sk]" placeholder="Nomor SK" value="{{ old("$kunci.nomor_sk", $baris->nomor_sk) }}" class="form-control w-40" @disabled(! $bisaDiubah)>
                                    <input type="date" name="{{ $nama }}[tanggal_sk]" value="{{ old("$kunci.tanggal_sk", $baris->tanggal_sk?->format('Y-m-d')) }}" class="form-control w-40" @disabled(! $bisaDiubah)>
                                </div>
                            </td>
                            <td class="px-2 py-3">
                                <div class="space-y-2">
                                    <input type="text" name="{{ $nama }}[kelas_diajar]" placeholder="Kelas" value="{{ old("$kunci.kelas_diajar", $baris->kelas_diajar) }}" class="form-control w-28" @disabled(! $bisaDiubah)>
                                    <select name="{{ $nama }}[mapel_id]" class="form-control w-36" @disabled(! $bisaDiubah)>
                                        <option value="">Mapel —</option>
                                        @foreach ($mapel as $satuMapel)
                                            <option value="{{ $satuMapel->id }}" @selected((int) old("$kunci.mapel_id", $baris->mapel_id) === $satuMapel->id)>{{ $satuMapel->nama }}</option>
                                        @endforeach
                                    </select>
                                    <input type="number" min="0" name="{{ $nama }}[jam_mengajar]" placeholder="Jam" value="{{ old("$kunci.jam_mengajar", $baris->jam_mengajar) }}" class="form-control w-20" @disabled(! $bisaDiubah)>
                                </div>
                            </td>
                            <td class="px-2 py-3">
                                <div class="flex gap-1">
                                    <input type="number" min="0" name="{{ $nama }}[absen_s]" value="{{ old("$kunci.absen_s", $baris->absen_s) }}" class="form-control w-14" @disabled(! $bisaDiubah)>
                                    <input type="number" min="0" name="{{ $nama }}[absen_i]" value="{{ old("$kunci.absen_i", $baris->absen_i) }}" class="form-control w-14" @disabled(! $bisaDiubah)>
                                    <input type="number" min="0" name="{{ $nama }}[absen_a]" value="{{ old("$kunci.absen_a", $baris->absen_a) }}" class="form-control w-14" @disabled(! $bisaDiubah)>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-6 text-center text-ink-500" colspan="7">Belum ada data pegawai untuk sekolah ini.</td>
                        </tr>
                    @endforelse
                </x-table>

                <p class="mt-2 text-xs text-ink-500">Setiap pegawai wajib dikonfirmasi. Perubahan golongan/jabatan wajib disertai nomor dan tanggal SK; data induk pegawai baru diperbarui setelah laporan divalidasi Korwil.</p>

                @if ($bisaDiubah)
                    <div class="mt-4">
                        <x-button>Simpan Data Pegawai</x-button>
                    </div>
                @endif
            </form>

            @if ($bisaDiubah)
                @foreach ($laporan->pegawai->where('status_konfirmasi', 'baru')->whereNull('riwayat_jabatan_id') as $baris)
                    <form method="POST" action="{{ route('sekolah-saya.laporan.pegawai.destroy', [$laporan->id, $baris->id]) }}" id="hapus-pegawai-{{ $baris->id }}">
                        @csrf
                        @method('DELETE')
                    </form>
                @endforeach

                <x-modal-confirm name="tambah-pegawai" title="Tambah Pegawai Baru" max-width="2xl" :show="$errors->hasAny(['nip', 'nama', 'jabatan_id', 'status_kepegawaian_id', 'alasan'])">
                    <x-slot:description>Untuk pegawai pindahan yang sudah terdaftar, cukup isi NIP-nya; biodata akan diambil dari data yang ada.</x-slot:description>
                    <form method="POST" action="{{ route('sekolah-saya.laporan.pegawai.store', $laporan->id) }}" id="form-tambah-pegawai" class="grid gap-4 sm:grid-cols-2">
                        @csrf
                        <x-select name="alasan" label="Alasan masuk" :options="\App\Models\LaporanPegawai::ALASAN_MASUK" placeholder="Pilih alasan" required />
                        <x-input name="nip" label="NIP" hint="18 digit, kosongkan kalau tidak punya NIP" />
                        <x-input name="nama" label="Nama (jika belum terdaftar)" />
                        <x-select name="l_p" label="Jenis kelamin" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" placeholder="Pilih" />
                        <x-input name="nuptk" label="NUPTK" />
                        <x-select name="tingkat_pendidikan" label="Tingkat pendidikan" :options="['SD' => 'SD', 'SMP' => 'SMP', 'SMA' => 'SMA', 'D1' => 'D1', 'D2' => 'D2', 'D3' => 'D3', 'S1' => 'S1', 'S2' => 'S2', 'S3' => 'S3']" placeholder="Pilih" />
                        <x-input name="tempat_lahir" label="Tempat lahir" />
                        <x-input name="tanggal_lahir" label="Tanggal lahir" type="date" />
                        <x-select name="jabatan_id" label="Jabatan" :options="$jabatan->pluck('nama', 'id')" placeholder="Pilih jabatan" required />
                        <x-select name="golongan_id" label="Golongan" :options="$golongan->pluck('kode', 'id')" placeholder="Tanpa golongan" />
                        <x-select name="status_kepegawaian_id" label="Status kepegawaian" :options="$statusKepegawaian->pluck('nama', 'id')" placeholder="Pilih status" required />
                        <label class="flex items-center gap-2 self-end text-sm text-ink-700">
                            <input type="checkbox" name="is_plt" value="1" class="rounded border-border text-primary-500" @checked(old('is_plt'))>
                            Plt Kepala Sekolah
                        </label>
                        <x-input name="nomor_sk" label="Nomor SK" />
                        <x-input name="tanggal_sk" label="Tanggal SK" type="date" />
                    </form>
                    <x-slot:footer>
                        <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">Batal</x-button>
                        <x-button type="submit" form="form-tambah-pegawai">Tambahkan</x-button>
                    </x-slot:footer>
                </x-modal-confirm>
            @endif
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
