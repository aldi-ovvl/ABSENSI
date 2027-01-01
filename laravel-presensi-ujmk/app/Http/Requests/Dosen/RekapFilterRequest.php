<?php

namespace App\Http\Requests\Dosen;

use Illuminate\Foundation\Http\FormRequest;

class RekapFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isDosen() && $this->user()?->dosen !== null;
    }

    public function rules(): array
    {
        return [
            'kelas_id' => ['nullable', 'integer', 'min:1'],
            'mata_kuliah_id' => ['nullable', 'integer', 'min:1'],
            'dari_tanggal' => ['nullable', 'date_format:Y-m-d'],
            'sampai_tanggal' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari_tanggal'],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'kelas_id.integer' => 'Filter kelas tidak valid.',
            'mata_kuliah_id.integer' => 'Filter mata kuliah tidak valid.',
            'dari_tanggal.date_format' => 'Format tanggal awal harus YYYY-MM-DD.',
            'sampai_tanggal.date_format' => 'Format tanggal akhir harus YYYY-MM-DD.',
            'sampai_tanggal.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ];
    }
}
