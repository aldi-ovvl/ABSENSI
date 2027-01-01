<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;

class SubmitKodePresensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isMahasiswa() && $this->user()?->mahasiswa !== null;
    }

    protected function prepareForValidation(): void
    {
        $raw = $this->input('kode_sesi');
        if (is_string($raw)) {
            $this->merge([
                'kode_sesi' => strtoupper(trim($raw)),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'kode_sesi' => ['required', 'string', 'alpha_num', 'min:4', 'max:12'],
            'latitude' => ['nullable'],
            'longitude' => ['nullable'],
            'akurasi_meter' => ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_sesi.required' => 'Kode presensi wajib diisi.',
            'kode_sesi.alpha_num' => 'Kode presensi hanya boleh berisi huruf dan angka.',
            'kode_sesi.min' => 'Format kode presensi tidak valid.',
            'kode_sesi.max' => 'Format kode presensi tidak valid.',
        ];
    }
}
