@props(['perubahan', 'kosong' => 'Belum ada perubahan pegawai yang terdeteksi.'])

@php
    $jumlahPerJenis = $perubahan->countBy('jenis_perubahan');
    $selainTetap = $perubahan->where('jenis_perubahan', '!=', 'tetap');
    $panah = fn ($lama, $baru) => ($lama ?? '—').' → '.($baru ?? '—');
@endphp

<div {{ $attributes }}>
    @if ($perubahan->isEmpty())
        <p class="text-sm text-ink-500">{{ $kosong }}</p>
    @else
        <div class="mb-3 flex flex-wrap gap-2">
            @foreach (\App\Models\PerubahanPegawai::JENIS as $jenis => $label)
                @if ($jumlahPerJenis->has($jenis))
                    <x-badge :status="$jenis">{{ $label }}: {{ $jumlahPerJenis[$jenis] }}</x-badge>
                @endif
            @endforeach
        </div>

        @if ($selainTetap->isNotEmpty())
            <ul class="divide-y divide-border text-sm">
                @foreach ($selainTetap as $baris)
                    <li class="flex flex-wrap items-baseline gap-x-3 gap-y-1 py-2">
                        <x-badge :status="$baris->jenis_perubahan" />
                        <span class="font-medium text-ink-900">{{ $baris->pegawai->nama }}</span>
                        <span class="text-ink-500">
                            @switch($baris->jenis_perubahan)
                                @case('masuk')
                                    Masuk ke {{ $baris->sekolahTujuan?->nama }}
                                    @break
                                @case('keluar')
                                    Keluar dari {{ $baris->sekolahAsal?->nama }}
                                    @break
                                @case('mutasi_antar_sekolah')
                                    {{ $panah($baris->sekolahAsal?->nama, $baris->sekolahTujuan?->nama) }}
                                    @break
                                @case('naik_pangkat')
                                    Golongan {{ $panah($baris->golonganLama?->kode, $baris->golonganBaru?->kode) }}
                                    @break
                                @case('ganti_jabatan')
                                    {{ $panah($baris->jabatanLama?->nama, $baris->jabatanBaru?->nama) }}
                                    @break
                                @case('ganti_status')
                                    {{ $panah($baris->statusKepegawaianLama?->nama, $baris->statusKepegawaianBaru?->nama) }}
                                    @if ($baris->golongan_lama_id != $baris->golongan_baru_id)
                                        · golongan {{ $panah($baris->golonganLama?->kode, $baris->golonganBaru?->kode) }}
                                    @endif
                                    @break
                            @endswitch
                            @if ($baris->alasan) · {{ $baris->alasan }} @endif
                            @if ($baris->nomor_sk) · SK {{ $baris->nomor_sk }}{{ $baris->tanggal_sk ? ' ('.$baris->tanggal_sk->format('d-m-Y').')' : '' }} @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</div>
