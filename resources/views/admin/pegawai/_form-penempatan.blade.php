{{--
    Dipakai di pegawai/create, riwayat-jabatan/create, riwayat-jabatan/edit.
    Variabel yang diharapkan: $sekolah, $jabatanSekolah, $jabatanKorwil, $golongan,
    $hanyaKorwil (operator_korwil hanya boleh unit korwil), $baris (RiwayatJabatan|null).
--}}
@php
    $baris = $baris ?? null;
    $unitAwal = old('unit', $baris->unit ?? ($hanyaKorwil ? 'korwil' : 'sekolah'));
@endphp

<div x-data="{ unit: @js($unitAwal) }" class="space-y-4">
    @if ($hanyaKorwil)
        <input type="hidden" name="unit" value="korwil">
    @else
        <x-select name="unit" label="Unit" :options="['sekolah' => 'Sekolah', 'korwil' => 'Kantor Korwil']" :value="$unitAwal" x-model="unit" required />
    @endif

    <div x-show="unit === 'sekolah'" x-cloak class="space-y-4">
        <x-select
            name="sekolah_id" label="Sekolah"
            :options="$sekolah->pluck('nama', 'id')"
            placeholder="Pilih sekolah"
            :value="old('sekolah_id', $baris->sekolah_id ?? null)"
            x-bind:disabled="unit !== 'sekolah'"
        />
        <x-select
            name="jabatan_id" label="Jabatan"
            :options="$jabatanSekolah->pluck('nama', 'id')"
            placeholder="Pilih jabatan"
            :value="old('jabatan_id', $baris && $baris->unit === 'sekolah' ? $baris->jabatan_id : null)"
            x-bind:disabled="unit !== 'sekolah'"
        />
        <label class="inline-flex items-center gap-2 text-sm text-ink-700">
            <input type="checkbox" name="is_plt" value="1" class="rounded border-border text-primary-500"
                @checked(old('is_plt', $baris->is_plt ?? false)) x-bind:disabled="unit !== 'sekolah'">
            Plt Kepala Sekolah (boleh aktif di 2 sekolah sekaligus)
        </label>
    </div>

    <div x-show="unit === 'korwil'" x-cloak>
        <x-select
            name="jabatan_id" label="Jabatan (Kantor Korwil)"
            :options="$jabatanKorwil->pluck('nama', 'id')"
            placeholder="Pilih jabatan"
            :value="old('jabatan_id', $baris && $baris->unit === 'korwil' ? $baris->jabatan_id : null)"
            x-bind:disabled="unit !== 'korwil'"
        />
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <x-select name="golongan_id" label="Golongan" :options="$golongan->pluck('kode', 'id')" placeholder="Tidak ada" :value="old('golongan_id', $baris->golongan_id ?? null)" />
        <x-input name="tmt_golongan" label="TMT Golongan" type="date" :value="old('tmt_golongan', optional($baris?->tmt_golongan)->format('Y-m-d'))" />
        <x-input name="nomor_sk" label="Nomor SK" :value="old('nomor_sk', $baris->nomor_sk ?? null)" />
        <x-input name="tanggal_sk" label="Tanggal SK" type="date" :value="old('tanggal_sk', optional($baris?->tanggal_sk)->format('Y-m-d'))" />
    </div>
</div>
