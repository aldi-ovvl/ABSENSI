<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KelasRequest extends FormRequest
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
            'tahun_ajaran' => is_string($this->tahun_ajaran) ? trim($this->tahun_ajaran) : $this->tahun_ajaran,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $kelasId = $this->route('kelas')?->id;

        return [
            'program_studi_id' => ['required', 'integer', Rule::exists('program_studi', 'id')->whereNull('deleted_at')],
            'kode' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('kelas', 'kode')->ignore($kelasId),
            ],
            'nama' => ['required', 'string', 'max:80'],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:2100'],
            'semester_aktif' => ['required', 'integer', 'min:1', 'max:14'],
            'tahun_ajaran' => ['required', 'string', 'max:20', 'regex:/^\d{4}\/\d{4}$/'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'program_studi_id.required' => 'Program studi wajib dipilih.',
            'program_studi_id.exists' => 'Program studi yang dipilih tidak valid.',
            'kode.required' => 'Kode kelas wajib diisi.',
            'kode.unique' => 'Kode kelas sudah digunakan.',
            'kode.regex' => 'Kode kelas hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'nama.required' => 'Nama kelas wajib diisi.',
            'angkatan.required' => 'Angkatan wajib diisi.',
            'angkatan.integer' => 'Angkatan harus berupa angka tahun.',
            'semester_aktif.required' => 'Semester aktif wajib diisi.',
            'semester_aktif.min' => 'Semester aktif minimal 1.',
            'semester_aktif.max' => 'Semester aktif maksimal 14.',
            'tahun_ajaran.required' => 'Tahun ajaran wajib diisi.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ];
    }
}
