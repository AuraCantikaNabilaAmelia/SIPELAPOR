<?php

namespace App\Http\Requests;

use App\Models\LaporanAgamaSiswa;
use App\Models\LaporanSiswa;
use App\Support\Romawi;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLaporanAgamaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'agama' => ['required', 'array'],
            'agama.*.jumlah_l' => ['required', 'integer', 'min:0'],
            'agama.*.jumlah_p' => ['required', 'integer', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $laporan = $this->route('laporan');

            $baris = LaporanAgamaSiswa::where('laporan_bulanan_id', $laporan->id)->get()->keyBy('id');
            $totalPerKelas = [];

            foreach ($this->input('agama', []) as $id => $data) {
                $row = $baris->get((int) $id);

                if (! $row) {
                    continue;
                }

                $totalPerKelas[$row->kelas] = ($totalPerKelas[$row->kelas] ?? 0)
                    + (int) ($data['jumlah_l'] ?? 0) + (int) ($data['jumlah_p'] ?? 0);
            }

            $siswaPerKelas = LaporanSiswa::where('laporan_bulanan_id', $laporan->id)->get()->keyBy('kelas');

            foreach ($totalPerKelas as $kelas => $total) {
                $totalSiswa = $siswaPerKelas->has($kelas)
                    ? $siswaPerKelas[$kelas]->akhir_ini_l + $siswaPerKelas[$kelas]->akhir_ini_p
                    : 0;

                if ($total !== $totalSiswa) {
                    $validator->errors()->add(
                        "agama.kelas_{$kelas}",
                        'Total siswa agama kelas '.Romawi::kelas($kelas)." ({$total}) harus sama dengan total siswa kelas tersebut ({$totalSiswa})."
                    );
                }
            }
        });
    }
}
