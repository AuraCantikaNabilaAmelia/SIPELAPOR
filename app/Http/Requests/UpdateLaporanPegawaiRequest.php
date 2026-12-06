<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLaporanPegawaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pegawai' => ['required', 'array'],
            'pegawai.*.kelas_diajar' => ['nullable', 'string', 'max:20'],
            'pegawai.*.mapel_id' => ['nullable', 'exists:ref_mapel,id'],
            'pegawai.*.jam_mengajar' => ['nullable', 'integer', 'min:0'],
            'pegawai.*.absen_s' => ['required', 'integer', 'min:0'],
            'pegawai.*.absen_i' => ['required', 'integer', 'min:0'],
            'pegawai.*.absen_a' => ['required', 'integer', 'min:0'],
        ];
    }
}
