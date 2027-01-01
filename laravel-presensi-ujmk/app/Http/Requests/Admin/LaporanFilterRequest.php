<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class LaporanFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'program_studi_id' => ['nullable', 'integer', 'min:1'],
            'kelas_id' => ['nullable', 'integer', 'min:1'],
            'mata_kuliah_id' => ['nullable', 'integer', 'min:1'],
            'dosen_id' => ['nullable', 'integer', 'min:1'],
            'dari_tanggal' => ['nullable', 'date_format:Y-m-d'],
            'sampai_tanggal' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari_tanggal'],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'program_studi_id.integer' => 'Filter program studi tidak valid.',
            'kelas_id.integer' => 'Filter kelas tidak valid.',
            'mata_kuliah_id.integer' => 'Filter mata kuliah tidak valid.',
            'dosen_id.integer' => 'Filter dosen tidak valid.',
            'dari_tanggal.date_format' => 'Format tanggal awal harus YYYY-MM-DD.',
            'sampai_tanggal.date_format' => 'Format tanggal akhir harus YYYY-MM-DD.',
            'sampai_tanggal.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ];
    }
}
