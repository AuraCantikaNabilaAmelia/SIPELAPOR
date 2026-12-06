<?php

namespace App\Http\Requests;

use App\Models\LaporanPegawai;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'pegawai.*.status_konfirmasi' => ['required', Rule::in(['tetap', 'baru', ...array_keys(LaporanPegawai::KONFIRMASI_KELUAR)])],
            'pegawai.*.alasan' => ['nullable', 'string', 'max:500'],
            'pegawai.*.status_kepegawaian_id' => ['required', 'exists:ref_status_kepegawaian,id'],
            'pegawai.*.golongan_baru_id' => ['nullable', 'exists:ref_golongan,id'],
            'pegawai.*.jabatan_baru_id' => ['nullable', Rule::exists('ref_jabatan', 'id')->where('kategori', 'sekolah')],
            'pegawai.*.nomor_sk' => ['nullable', 'string', 'max:100'],
            'pegawai.*.tanggal_sk' => ['nullable', 'date'],
            'pegawai.*.kelas_diajar' => ['nullable', 'string', 'max:20'],
            'pegawai.*.mapel_id' => ['nullable', 'exists:ref_mapel,id'],
            'pegawai.*.jam_mengajar' => ['nullable', 'integer', 'min:0'],
            'pegawai.*.absen_s' => ['required', 'integer', 'min:0'],
            'pegawai.*.absen_i' => ['required', 'integer', 'min:0'],
            'pegawai.*.absen_a' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'pegawai.*.status_konfirmasi.required' => 'Status setiap pegawai wajib dikonfirmasi.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $laporan = $this->route('laporan');
            $baris = LaporanPegawai::where('laporan_bulanan_id', $laporan->id)->with(['riwayatJabatan', 'pegawai'])->get()->keyBy('id');

            foreach ($this->input('pegawai', []) as $id => $data) {
                $row = $baris->get((int) $id);
                $status = $data['status_konfirmasi'] ?? null;

                if (! $row || ! $status) {
                    continue;
                }

                $nama = $row->pegawai->nama;

                if (($status === 'baru') !== ($row->status_konfirmasi === 'baru')) {
                    $validator->errors()->add("pegawai.{$id}.status_konfirmasi", "Status 'baru' hanya untuk pegawai yang ditambahkan lewat Tambah Pegawai Baru ({$nama}).");
                }

                if (array_key_exists($status, LaporanPegawai::KONFIRMASI_KELUAR) && blank($data['alasan'] ?? null)) {
                    $validator->errors()->add("pegawai.{$id}.alasan", "Alasan keluar wajib diisi untuk {$nama}.");
                }

                if ($row->riwayatJabatan && ! array_key_exists($status, LaporanPegawai::KONFIRMASI_KELUAR)) {
                    $golonganBerubah = filled($data['golongan_baru_id'] ?? null) && $data['golongan_baru_id'] != $row->riwayatJabatan->golongan_id;
                    $jabatanBerubah = filled($data['jabatan_baru_id'] ?? null) && $data['jabatan_baru_id'] != $row->riwayatJabatan->jabatan_id;

                    if (($golonganBerubah || $jabatanBerubah) && (blank($data['nomor_sk'] ?? null) || blank($data['tanggal_sk'] ?? null))) {
                        $validator->errors()->add("pegawai.{$id}.nomor_sk", "Nomor dan tanggal SK wajib diisi karena golongan/jabatan {$nama} berubah.");
                    }
                }
            }
        });
    }
}
