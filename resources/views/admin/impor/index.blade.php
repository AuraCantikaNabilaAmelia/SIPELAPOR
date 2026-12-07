<x-app-layout title="Impor Data Pegawai">
    <div class="mx-auto max-w-xl space-y-6">
        <x-card title="1. Unduh Template">
            <p class="text-sm text-ink-500">
                Unduh template Excel, isi sesuai kolom yang tersedia, lalu unggah kembali di bawah ini.
                Kolom Sekolah memakai NPSN, Jabatan &amp; Status Kepegawaian harus sesuai nama di Data Referensi.
            </p>
            <x-button href="{{ route('admin.impor.template') }}" variant="secondary" class="mt-3">
                Unduh Template Excel
            </x-button>
        </x-card>

        <x-card title="2. Unggah Berkas">
            <x-daftar-error :kecuali="['berkas']" />

            <form method="POST" action="{{ route('admin.impor.preview') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <x-input name="berkas" type="file" label="Berkas Excel (.xlsx)" accept=".xlsx,.xls" required />
                <x-button>Pratinjau Data</x-button>
            </form>
        </x-card>
    </div>
</x-app-layout>
