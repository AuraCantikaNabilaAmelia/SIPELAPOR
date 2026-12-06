<?php

namespace App\Http\Requests;

use App\Models\RefJabatan;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePegawaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $unitDiizinkan = $this->user()->hasRole('admin') ? ['sekolah', 'korwil'] : ['korwil'];

        return [
            'nip' => ['nullable', 'digits:18', 'unique:pegawai,nip'],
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

            'unit' => ['required', Rule::in($unitDiizinkan)],
            'sekolah_id' => ['required_if:unit,sekolah', 'nullable', 'exists:sekolah,id'],
            'jabatan_id' => ['required', 'exists:ref_jabatan,id'],
            'golongan_id' => ['nullable', 'exists:ref_golongan,id'],
            'tmt_golongan' => ['nullable', 'date'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'is_plt' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nip.digits' => 'NIP harus 18 digit angka.',
            'nip.unique' => 'NIP sudah terdaftar untuk pegawai lain.',
            'nuptk.digits' => 'NUPTK harus 16 digit angka.',
            'sekolah_id.required_if' => 'Sekolah wajib dipilih untuk penempatan unit sekolah.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $jabatan = RefJabatan::find($this->input('jabatan_id'));

            if ($jabatan && $jabatan->kategori !== $this->input('unit')) {
                $validator->errors()->add('jabatan_id', 'Jabatan tidak sesuai dengan unit yang dipilih.');
            }
        });
    }
}
