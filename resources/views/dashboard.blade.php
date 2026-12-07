<x-app-layout title="Dasbor">
    <div class="space-y-6">
        <x-card>
            <p class="text-sm text-ink-500">Selamat datang,</p>
            <h2 class="mt-1 text-xl font-semibold text-ink-900">{{ auth()->user()->name }}</h2>
            <p class="mt-1 text-sm text-ink-500">
                Peran: {{ \Illuminate\Support\Str::headline($peran ?? '-') }}
            </p>
        </x-card>

        @role('admin')
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-stat-card label="Sekolah terdaftar" :value="$jumlahSekolah.' SD'" :href="route('sekolah.index')" tautan="Master Sekolah" />

                <x-stat-card label="Pegawai aktif" :value="$jumlahPegawaiAktif.' orang'" :href="route('admin.pegawai.index')" tautan="Master Pegawai">
                    <ul class="space-y-0.5 text-sm text-ink-500">
                        @foreach ($jumlahPegawaiPerStatus as $status)
                            <li>{{ $status->nama }}: {{ $status->pegawai_count }}</li>
                        @endforeach
                    </ul>
                </x-stat-card>

                <x-stat-card label="Pengguna" :value="$jumlahPenggunaPerPeran->sum('users_count').' akun'">
                    <ul class="space-y-0.5 text-sm text-ink-500">
                        @foreach ($jumlahPenggunaPerPeran as $peranPengguna)
                            <li>{{ \Illuminate\Support\Str::headline($peranPengguna->name) }}: {{ $peranPengguna->users_count }}</li>
                        @endforeach
                    </ul>
                </x-stat-card>

                <x-stat-card label="Data referensi" :value="array_sum($jumlahReferensi).' entri'" :href="route('admin.referensi.index', 'golongan')" tautan="Data Referensi">
                    <ul class="space-y-0.5 text-sm text-ink-500">
                        @foreach ($jumlahReferensi as $jenis => $jumlah)
                            <li>{{ $jenis }}: {{ $jumlah }}</li>
                        @endforeach
                    </ul>
                </x-stat-card>
            </div>

            <x-card>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-ink-700">
                        Periode terbaru:
                        <span class="font-medium">{{ $periodeTerbaru?->label() ?? 'belum ada periode yang dibuka' }}</span>
                    </p>
                    <x-button href="{{ route('admin.impor.index') }}" variant="secondary">Impor Pegawai dari Excel</x-button>
                </div>
            </x-card>
        @endrole

        @hasanyrole('operator_korwil|korwilcam')
            @role('operator_korwil')
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-stat-card label="Laporan menunggu validasi" :value="$jumlahMenungguValidasi.' laporan'" :href="route('korwil.validasi')" tautan="Validasi Laporan" />
                    <x-stat-card label="Periode" :value="$opsiPeriode->count().' periode'" :href="route('korwil.periode')" tautan="Kelola Periode" />
                </div>
            @endrole

            <x-card title="Status Setor Laporan">
                @if ($ringkasan)
                    <x-monitoring-periode :ringkasan="$ringkasan" :opsi-periode="$opsiPeriode" :periode-id="$periodeId" />
                @else
                    <p class="text-sm text-ink-500">Belum ada periode yang dibuka.</p>
                @endif
            </x-card>

            @role('korwilcam')
                <x-alert variant="info">Rekap Mekanisme untuk ditinjau dan disetujui akan tersedia setelah fitur rekap dibuat.</x-alert>
            @endrole
        @endhasanyrole

        @role('operator_sekolah')
            <x-card>
                <p class="text-sm text-ink-500">Sekolah Anda</p>
                @if ($sekolahOperator)
                    <p class="mt-1 text-lg font-semibold text-ink-900">{{ $sekolahOperator->nama }}</p>
                    <p class="text-sm text-ink-500">NPSN {{ $sekolahOperator->npsn }} &middot; {{ $sekolahOperator->dabin }}</p>
                @else
                    <p class="mt-1 text-sm text-ink-500">Akun ini belum dihubungkan ke sekolah manapun. Hubungi admin.</p>
                @endif
            </x-card>

            @if ($laporanAktif)
                <div class="grid gap-4 md:grid-cols-3">
                    <x-stat-card label="Status laporan" :value="\App\Models\LaporanBulanan::STATUS_MONITORING[$laporanAktif->statusMonitoring()]"
                        :hint="'Periode '.$laporanAktif->periode->label()"
                        :href="route('laporan.show', $laporanAktif->id)" :tautan="$laporanAktif->isDraft() ? 'Isi Laporan' : 'Lihat Laporan'" />

                    <x-stat-card label="Tenggat setor" :value="$laporanAktif->periode->tenggat_setor->format('d-m-Y')" :hint="$laporanAktif->isDraft() ? $laporanAktif->periode->keteranganTenggat() : 'Sudah diajukan'" />

                    <x-stat-card label="Catatan pengembalian terakhir" :value="$pengembalianTerakhir ? $pengembalianTerakhir->created_at->format('d-m-Y') : '—'"
                        :hint="$pengembalianTerakhir ? $pengembalianTerakhir->labelAksi().' ('.$pengembalianTerakhir->pengguna->name.')' : 'Laporan ini belum pernah dikembalikan.'">
                        @if ($pengembalianTerakhir)
                            <p class="text-sm text-ink-700">“{{ $pengembalianTerakhir->catatan }}”</p>
                        @endif
                    </x-stat-card>
                </div>

                @if ($laporanAktif->diKembalikan())
                    <x-alert variant="warning">Laporan dikembalikan dan perlu diperbaiki sebelum diajukan lagi.</x-alert>
                @endif
            @elseif ($sekolahOperator)
                <x-alert variant="info">Belum ada periode yang dibuka oleh Korwil saat ini.</x-alert>
            @endif
        @endrole

        @role('kepala_sekolah')
            @if ($sekolahKepala->isEmpty())
                <x-alert variant="danger">Akun ini belum dihubungkan ke sekolah manapun. Hubungi admin.</x-alert>
            @endif

            @if ($sekolahKepala->count() > 1)
                <p class="text-sm text-ink-500">Anda Plt Kepala Sekolah di {{ $sekolahKepala->count() }} sekolah. Laporan dari kedua sekolah bisa diperiksa langsung dari sini.</p>
            @endif

            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($sekolahKepala as $data)
                    <x-card :title="$data['sekolah']->nama">
                        @if ($data['laporanAktif'])
                            <div class="flex flex-wrap items-center gap-2 text-sm text-ink-700">
                                <span>Periode {{ $data['laporanAktif']->periode->label() }}:</span>
                                <x-badge :status="$data['laporanAktif']->statusMonitoring()">{{ \App\Models\LaporanBulanan::STATUS_MONITORING[$data['laporanAktif']->statusMonitoring()] }}</x-badge>
                                <span class="text-ink-500">· tenggat {{ $data['laporanAktif']->periode->tenggat_setor->format('d-m-Y') }}</span>
                            </div>
                        @else
                            <p class="text-sm text-ink-500">Belum ada periode yang dibuka.</p>
                        @endif

                        <p class="mt-4 text-sm font-medium text-ink-900">{{ $data['menunggu']->count() }} laporan menunggu persetujuan</p>
                        @if ($data['menunggu']->isNotEmpty())
                            <ul class="mt-2 divide-y divide-border">
                                @foreach ($data['menunggu'] as $laporan)
                                    <li class="flex items-center justify-between py-2 text-sm">
                                        <span>{{ $laporan->periode->label() }} <span class="text-ink-500">· diajukan {{ $laporan->diajukan_pada?->format('d-m-Y') }}</span></span>
                                        <x-button href="{{ route('laporan.show', $laporan->id) }}" variant="secondary">Periksa</x-button>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </x-card>
                @endforeach
            </div>
        @endrole
    </div>
</x-app-layout>
