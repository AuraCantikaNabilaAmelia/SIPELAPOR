@php
    $v = fn (string $nama, $default = null) => old($nama, $baris->{$nama} ?? $default);
@endphp

@switch($jenis)
    @case('golongan')
        <x-input name="kode" label="Kode" :value="$v('kode')" placeholder="III/a" required />
        <x-select name="jenis" label="Jenis" :options="['pns' => 'PNS', 'pppk' => 'PPPK']" :value="$v('jenis', 'pns')" required />
        <x-input name="urutan" label="Urutan" type="number" :value="$v('urutan')" required />
        @break

    @case('jabatan')
        <x-input name="kode" label="Kode" :value="$v('kode')" placeholder="KS" required />
        <x-input name="nama" label="Nama Jabatan" :value="$v('nama')" required />
        <x-select name="kategori" label="Kategori" :options="['sekolah' => 'Sekolah', 'korwil' => 'Kantor Korwil']" :value="$v('kategori', 'sekolah')" required />
        @break

    @case('mapel')
        <x-input name="nama" label="Nama Mata Pelajaran" :value="$v('nama')" required />
        @break

    @case('status-kepegawaian')
        <x-input name="kode" label="Kode" :value="$v('kode')" placeholder="pns" required />
        <x-input name="nama" label="Nama" :value="$v('nama')" required />
        <label class="mt-1 inline-flex items-center gap-2 text-sm text-ink-700">
            <input type="checkbox" name="is_asn" value="1" class="rounded border-border text-primary-500" @checked($v('is_asn', false))>
            Dihitung sebagai ASN
        </label>
        @break

    @case('jenis-mutasi')
        <x-input name="nomor_urut" label="Nomor Urut" type="number" :value="$v('nomor_urut')" required />
        <x-input name="nama" label="Nama Jenis SK" :value="$v('nama')" required />
        @break

    @case('item-inventaris')
        <x-input name="nama" label="Nama Item" :value="$v('nama')" required />
        <x-input name="satuan" label="Satuan" :value="$v('satuan')" placeholder="buah / m2 / ruang" />
        <x-input name="urutan" label="Urutan" type="number" :value="$v('urutan', 0)" required />
        <label class="mt-1 inline-flex items-center gap-2 text-sm text-ink-700">
            <input type="checkbox" name="aktif" value="1" class="rounded border-border text-primary-500" @checked($v('aktif', true))>
            Aktif
        </label>
        @break
@endswitch
