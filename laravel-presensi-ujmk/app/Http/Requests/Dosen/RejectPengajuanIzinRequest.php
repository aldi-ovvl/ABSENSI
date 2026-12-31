<?php

namespace App\Http\Requests\Dosen;

use Illuminate\Foundation\Http\FormRequest;

class RejectPengajuanIzinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isDosen() && $this->user()?->dosen !== null;
    }

    public function rules(): array
    {
        return [
            'catatan_peninjau' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan_peninjau.required' => 'Catatan penolakan wajib diisi agar mahasiswa mengetahui alasannya.',
            'catatan_peninjau.min' => 'Catatan penolakan minimal 3 karakter.',
            'catatan_peninjau.max' => 'Catatan penolakan maksimal 1000 karakter.',
        ];
    }
}
