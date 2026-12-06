<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePegawaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $pegawai = $this->route('pegawai');

        return [
            'nip' => ['nullable', 'digits:18', Rule::unique('pegawai', 'nip')->ignore($pegawai->id)],
            'nuptk' => ['nullable', 'digits:16'],
            'nama' => ['required', 'string', 'max:150'],
            'l_p' => ['required', 'in:L,P'],
            'agama' => ['nullable', 'string', 'max:20'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'tingkat_pendidikan' => ['nullable', 'in:SD,SMP,SMA,D1,D2,D3,S1,S2,S3'],
            'jurusan_gelar' => ['nullable', 'string', 'max:100'],
            'tahun_ijazah' => ['nullable', 'integer', 'min:1950', 'max:'.date('Y')],
            'status_kepegawaian_id' => ['required', 'exists:ref_status_kepegawaian,id'],
            'mulai_bekerja_pertama' => ['nullable', 'date'],
            'is_aktif' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nip.digits' => 'NIP harus 18 digit angka.',
            'nip.unique' => 'NIP sudah terdaftar untuk pegawai lain.',
            'nuptk.digits' => 'NUPTK harus 16 digit angka.',
        ];
    }
}
