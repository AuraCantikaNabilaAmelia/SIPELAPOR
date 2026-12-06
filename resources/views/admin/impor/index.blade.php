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
            @if ($errors->any())
                <x-alert variant="danger" class="mb-4">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $pesan)
                            <li>{{ $pesan }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            <form method="POST" action="{{ route('admin.impor.preview') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <x-input-label for="berkas" value="Berkas Excel (.xlsx)" />
                    <input id="berkas" name="berkas" type="file" accept=".xlsx,.xls" required class="form-control mt-1 block w-full">
                </div>
                <x-button>Pratinjau Data</x-button>
            </form>
        </x-card>
    </div>
</x-app-layout>
