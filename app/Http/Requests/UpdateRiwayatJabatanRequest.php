<?php

namespace App\Http\Requests;

use App\Models\RefJabatan;
use App\Models\RiwayatJabatan;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRiwayatJabatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $unitDiizinkan = $this->user()->hasRole('admin') ? ['sekolah', 'korwil'] : ['korwil'];

        return [
            'unit' => ['required', Rule::in($unitDiizinkan)],
            'sekolah_id' => ['required_if:unit,sekolah', 'nullable', 'exists:sekolah,id'],
            'jabatan_id' => ['required', 'exists:ref_jabatan,id'],
            'golongan_id' => ['nullable', 'exists:ref_golongan,id'],
            'tmt_golongan' => ['nullable', 'date'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'is_plt' => ['sometimes', 'boolean'],
            'is_aktif' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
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

            if ($this->input('unit') !== 'sekolah' || ! $this->input('sekolah_id') || ! $this->input('jabatan_id')) {
                return;
            }

            if (! $this->boolean('is_aktif', true)) {
                return;
            }

            $riwayatJabatan = $this->route('riwayat_jabatan');

            $boleh = RiwayatJabatan::bolehDitambahkan(
                pegawaiId: (int) $this->route('pegawai')->id,
                unit: $this->input('unit'),
                sekolahId: (int) $this->input('sekolah_id'),
                jabatanId: (int) $this->input('jabatan_id'),
                isPlt: $this->boolean('is_plt'),
                kecualiId: $riwayatJabatan->id,
            );

            if (! $boleh) {
                $validator->errors()->add(
                    'sekolah_id',
                    'Pegawai ini sudah aktif di sekolah lain. Hanya boleh aktif di 2 sekolah sekaligus jika berstatus Plt Kepala Sekolah.'
                );
            }
        });
    }
}
