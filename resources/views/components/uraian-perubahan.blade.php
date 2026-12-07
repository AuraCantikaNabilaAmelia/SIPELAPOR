@props(['baris', 'denganSk' => true])

{{-- Uraian satu baris perubahan_pegawai: apa berubah dari apa ke apa, plus alasan & SK. --}}
@php($panah = fn ($lama, $baru) => ($lama ?? '—').' → '.($baru ?? '—'))

<span {{ $attributes }}>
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
    @if ($denganSk && $baris->nomor_sk) · SK {{ $baris->nomor_sk }}{{ $baris->tanggal_sk ? ' ('.$baris->tanggal_sk->format('d-m-Y').')' : '' }} @endif
</span>
