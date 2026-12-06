<?php

namespace App\Http\Requests;

use App\Models\LaporanSiswa;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLaporanSiswaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'siswa' => ['required', 'array'],
            'siswa.*.akhir_lalu_l' => ['nullable', 'integer', 'min:0'],
            'siswa.*.akhir_lalu_p' => ['nullable', 'integer', 'min:0'],
            'siswa.*.masuk_l' => ['required', 'integer', 'min:0'],
            'siswa.*.masuk_p' => ['required', 'integer', 'min:0'],
            'siswa.*.keluar_l' => ['required', 'integer', 'min:0'],
            'siswa.*.keluar_p' => ['required', 'integer', 'min:0'],
            'siswa.*.absen_s' => ['required', 'integer', 'min:0'],
            'siswa.*.absen_i' => ['required', 'integer', 'min:0'],
            'siswa.*.absen_a' => ['required', 'integer', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $laporan = $this->route('laporan');
            $rows = LaporanSiswa::where('laporan_bulanan_id', $laporan->id)->get()->keyBy('id');

            foreach ($this->input('siswa', []) as $id => $data) {
                $row = $rows->get((int) $id);

                if (! $row) {
                    continue;
                }

                $akhirLaluL = $row->akhir_lalu_terkunci ? $row->akhir_lalu_l : ($data['akhir_lalu_l'] ?? $row->akhir_lalu_l);
                $akhirLaluP = $row->akhir_lalu_terkunci ? $row->akhir_lalu_p : ($data['akhir_lalu_p'] ?? $row->akhir_lalu_p);

                if (($data['keluar_l'] ?? 0) > $akhirLaluL + ($data['masuk_l'] ?? 0)) {
                    $validator->errors()->add("siswa.{$id}.keluar_l", 'Siswa laki-laki keluar tidak boleh melebihi jumlah siswa yang ada.');
                }

                if (($data['keluar_p'] ?? 0) > $akhirLaluP + ($data['masuk_p'] ?? 0)) {
                    $validator->errors()->add("siswa.{$id}.keluar_p", 'Siswa perempuan keluar tidak boleh melebihi jumlah siswa yang ada.');
                }
            }
        });
    }
}
