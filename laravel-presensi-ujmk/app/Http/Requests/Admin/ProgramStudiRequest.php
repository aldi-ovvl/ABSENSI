<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgramStudiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode' => is_string($this->kode) ? strtoupper(trim($this->kode)) : $this->kode,
            'nama' => is_string($this->nama) ? trim($this->nama) : $this->nama,
            'fakultas' => is_string($this->fakultas) ? (trim($this->fakultas) ?: null) : $this->fakultas,
            'ketua_prodi' => is_string($this->ketua_prodi) ? (trim($this->ketua_prodi) ?: null) : $this->ketua_prodi,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $prodiId = $this->route('programStudi')?->id ?? $this->route('program_studi')?->id;

        return [
            'kode' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('program_studi', 'kode')->ignore($prodiId),
            ],
            'nama' => ['required', 'string', 'max:120'],
            'jenjang' => ['required', Rule::in(['D3', 'D4', 'S1', 'S2', 'S3'])],
            'fakultas' => ['nullable', 'string', 'max:120'],
            'ketua_prodi' => ['nullable', 'string', 'max:120'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.required' => 'Kode program studi wajib diisi.',
            'kode.unique' => 'Kode program studi sudah digunakan.',
            'kode.regex' => 'Kode program studi hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'nama.required' => 'Nama program studi wajib diisi.',
            'jenjang.required' => 'Jenjang program studi wajib dipilih.',
            'jenjang.in' => 'Jenjang program studi tidak valid.',
        ];
    }
}
