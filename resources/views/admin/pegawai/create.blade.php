<x-app-layout title="Tambah Pegawai">
    <x-card class="max-w-2xl" title="Data Pegawai">
        <form method="POST" action="{{ route('admin.pegawai.store') }}" class="space-y-6">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="nama" label="Nama Lengkap" required autofocus />
                <x-select name="l_p" label="Jenis Kelamin" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" required />
                <x-input name="nip" label="NIP" hint="18 digit angka, kosongkan jika non-ASN" />
                <x-input name="nuptk" label="NUPTK" hint="16 digit angka, opsional" />
                <x-input name="agama" label="Agama" />
                <x-input name="tempat_lahir" label="Tempat Lahir" />
                <x-input name="tanggal_lahir" label="Tanggal Lahir" type="date" />
                <x-select name="tingkat_pendidikan" label="Tingkat Pendidikan" :options="array_combine(['SD','SMP','SMA','D1','D2','D3','S1','S2','S3'], ['SD','SMP','SMA','D1','D2','D3','S1','S2','S3'])" placeholder="Pilih" />
                <x-input name="jurusan_gelar" label="Jurusan / Gelar" />
                <x-input name="tahun_ijazah" label="Tahun Ijazah" type="number" />
                <x-select name="status_kepegawaian_id" label="Status Kepegawaian" :options="$statusKepegawaian->pluck('nama', 'id')" placeholder="Pilih" required />
                <x-input name="mulai_bekerja_pertama" label="Mulai Bekerja Pertama" type="date" />
            </div>

            <div class="border-t border-border pt-6">
                <h3 class="mb-4 text-sm font-semibold text-ink-900">Penempatan Awal</h3>
                @include('admin.pegawai._form-penempatan', ['baris' => null])
            </div>

            <div class="flex items-center gap-3">
                <x-button>Simpan</x-button>
                <x-button variant="secondary" href="{{ route('admin.pegawai.index') }}">Batal</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
