<?php

namespace App\Http\Requests\Dosen;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DaftarKehadiranFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isDosen() && $this->user()?->dosen !== null;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['H', 'I', 'S', 'A', 'belum'])],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Filter status presensi tidak valid.',
        ];
    }
}
