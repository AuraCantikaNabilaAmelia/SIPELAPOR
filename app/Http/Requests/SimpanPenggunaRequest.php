<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tambah/ubah pengguna. Kata sandi wajib saat menambah, opsional saat mengubah.
 */
class SimpanPenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin');
    }

    public function rules(): array
    {
        $pengguna = $this->route('pengguna');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($pengguna?->id)],
            'password' => [$pengguna ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'peran' => ['required', Rule::in(array_keys(User::PERAN))],
            'sekolah_id' => ['nullable', 'required_if:peran,operator_sekolah,kepala_sekolah', 'exists:sekolah,id'],
            'sekolah_plt' => ['nullable', 'array'],
            'sekolah_plt.*' => ['integer', 'exists:sekolah,id'],
            'plt_utama' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai pengguna lain.',
            'password.required' => 'Kata sandi wajib diisi untuk pengguna baru.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'peran.required' => 'Peran wajib dipilih.',
            'peran.in' => 'Peran tidak dikenal.',
            'sekolah_id.required_if' => 'Sekolah wajib dipilih untuk operator sekolah dan kepala sekolah.',
            'sekolah_id.exists' => 'Sekolah tidak ditemukan.',
            'sekolah_plt.*.exists' => 'Sekolah Plt tidak ditemukan.',
        ];
    }
}
