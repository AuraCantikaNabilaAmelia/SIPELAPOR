<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLaporanInventarisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'hari_sekolah_efektif' => ['nullable', 'integer', 'min:0', 'max:31'],
            'inventaris' => ['required', 'array'],
            'inventaris.*.jumlah' => ['required', 'numeric', 'min:0'],
            'pramuka' => ['required', 'array'],
            'pramuka.*.jumlah_l' => ['required', 'integer', 'min:0'],
            'pramuka.*.jumlah_p' => ['required', 'integer', 'min:0'],
        ];
    }
}
