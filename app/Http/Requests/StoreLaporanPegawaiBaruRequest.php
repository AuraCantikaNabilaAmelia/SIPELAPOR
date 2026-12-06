<?php

namespace App\Http\Requests;

use App\Models\LaporanPegawai;
use App\Models\Pegawai;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLaporanPegawaiBaruRequest extends FormRequest
{
    /**
     * Pindahan memakai data pegawai yang sudah ada (dicocokkan lewat NIP);
     * selain itu biodata baru wajib diisi.
     */
    public function pegawaiTerdaftar(): ?Pegawai
    {
        return filled($this->input('nip')) ? Pegawai::where('nip', $this->input('nip'))->first() : null;
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nip' => ['nullable', 'digits:18'],
            'nuptk' => ['nullable', 'digits:16'],
            'nama' => ['nullable', 'string', 'max:150'],
            'l_p' => ['nullable', 'in:L,P'],
            'agama' => ['nullable', 'string', 'max:20'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'tingkat_pendidikan' => ['nullable', 'in:SD,SMP,SMA,D1,D2,D3,S1,S2,S3'],
            'jabatan_id' => ['required', Rule::exists('ref_jabatan', 'id')->where('kategori', 'sekolah')],
            'golongan_id' => ['nullable', 'exists:ref_golongan,id'],
            'status_kepegawaian_id' => ['required', 'exists:ref_status_kepegawaian,id'],
            'is_plt' => ['sometimes', 'boolean'],
            'alasan' => ['required', Rule::in(array_keys(LaporanPegawai::ALASAN_MASUK))],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'nip.digits' => 'NIP harus 18 digit angka.',
            'nuptk.digits' => 'NUPTK harus 16 digit angka.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $laporan = $this->route('laporan');
            $pegawai = $this->pegawaiTerdaftar();

            if (! $pegawai) {
                if (blank($this->input('nama')) || blank($this->input('l_p'))) {
                    $validator->errors()->add('nama', 'Nama dan jenis kelamin wajib diisi untuk pegawai yang belum terdaftar.');
                }

                return;
            }

            if ($laporan->pegawai()->where('pegawai_id', $pegawai->id)->exists()) {
                $validator->errors()->add('nip', "{$pegawai->nama} sudah ada di daftar pegawai laporan ini.");

                return;
            }

            $boleh = LaporanPegawai::bolehDitambahkanDiPeriode(
                $pegawai->id, $laporan->periode_id, $laporan->sekolah_id,
                (int) $this->input('jabatan_id'), $this->boolean('is_plt'),
            );

            if (! $boleh) {
                $validator->errors()->add('nip', "NIP ini masih tercatat aktif di sekolah lain pada periode ini ({$pegawai->nama}). Minta sekolah asal mengonfirmasi mutasi keluar dulu, atau cek data.");
            }
        });
    }
}
