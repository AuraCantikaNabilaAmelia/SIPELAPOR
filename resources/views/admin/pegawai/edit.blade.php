<x-app-layout title="Ubah Pegawai">
    <x-card class="max-w-2xl" title="Ubah Data Pegawai">
        <form method="POST" action="{{ route('admin.pegawai.update', $pegawai->id) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="nama" label="Nama Lengkap" :value="old('nama', $pegawai->nama)" required autofocus />
                <x-select name="l_p" label="Jenis Kelamin" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" :value="old('l_p', $pegawai->l_p)" required />
                <x-input name="nip" label="NIP" :value="old('nip', $pegawai->nip)" hint="18 digit angka, kosongkan jika non-ASN" />
                <x-input name="nuptk" label="NUPTK" :value="old('nuptk', $pegawai->nuptk)" hint="16 digit angka, opsional" />
                <x-input name="agama" label="Agama" :value="old('agama', $pegawai->agama)" />
                <x-input name="tempat_lahir" label="Tempat Lahir" :value="old('tempat_lahir', $pegawai->tempat_lahir)" />
                <x-input name="tanggal_lahir" label="Tanggal Lahir" type="date" :value="old('tanggal_lahir', optional($pegawai->tanggal_lahir)->format('Y-m-d'))" />
                <x-select name="tingkat_pendidikan" label="Tingkat Pendidikan" :options="array_combine(['SD','SMP','SMA','D1','D2','D3','S1','S2','S3'], ['SD','SMP','SMA','D1','D2','D3','S1','S2','S3'])" placeholder="Pilih" :value="old('tingkat_pendidikan', $pegawai->tingkat_pendidikan)" />
                <x-input name="jurusan_gelar" label="Jurusan / Gelar" :value="old('jurusan_gelar', $pegawai->jurusan_gelar)" />
                <x-input name="tahun_ijazah" label="Tahun Ijazah" type="number" :value="old('tahun_ijazah', $pegawai->tahun_ijazah)" />
                <x-select name="status_kepegawaian_id" label="Status Kepegawaian" :options="$statusKepegawaian->pluck('nama', 'id')" placeholder="Pilih" :value="old('status_kepegawaian_id', $pegawai->status_kepegawaian_id)" required />
                <x-input name="mulai_bekerja_pertama" label="Mulai Bekerja Pertama" type="date" :value="old('mulai_bekerja_pertama', optional($pegawai->mulai_bekerja_pertama)->format('Y-m-d'))" />
            </div>

            <div class="flex items-center gap-3">
                <x-button>Simpan</x-button>
                <x-button variant="secondary" href="{{ route('admin.pegawai.show', $pegawai->id) }}">Batal</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
