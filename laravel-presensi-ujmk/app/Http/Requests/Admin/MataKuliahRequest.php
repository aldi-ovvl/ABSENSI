<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MataKuliahRequest extends FormRequest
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
            'deskripsi' => is_string($this->deskripsi) ? (trim($this->deskripsi) ?: null) : $this->deskripsi,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $mkId = $this->route('mataKuliah')?->id ?? $this->route('mata_kuliah')?->id;

        return [
            'program_studi_id' => ['required', 'integer', Rule::exists('program_studi', 'id')->whereNull('deleted_at')],
            'kode' => [
                'required',
                'string',
                'max:25',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('mata_kuliah', 'kode')->ignore($mkId),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'sks' => ['required', 'integer', 'min:1', 'max:12'],
            'semester_rekomendasi' => ['required', 'integer', 'min:1', 'max:14'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'program_studi_id.required' => 'Program studi wajib dipilih.',
            'program_studi_id.exists' => 'Program studi yang dipilih tidak valid.',
            'kode.required' => 'Kode mata kuliah wajib diisi.',
            'kode.unique' => 'Kode mata kuliah sudah digunakan.',
            'kode.regex' => 'Kode mata kuliah hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'nama.required' => 'Nama mata kuliah wajib diisi.',
            'sks.required' => 'Jumlah SKS wajib diisi.',
            'sks.integer' => 'Jumlah SKS harus berupa angka bulat.',
            'sks.min' => 'Jumlah SKS minimal 1.',
            'sks.max' => 'Jumlah SKS maksimal 12.',
            'semester_rekomendasi.required' => 'Semester rekomendasi wajib diisi.',
            'semester_rekomendasi.integer' => 'Semester rekomendasi harus berupa angka.',
        ];
    }
}
