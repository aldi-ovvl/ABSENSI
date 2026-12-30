<?php

namespace App\Http\Requests\Dosen;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KoreksiPresensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isDosen() && $this->user()?->dosen !== null;
    }

    public function rules(): array
    {
        return [
            'mahasiswa_id' => [
                'required',
                'integer',
                Rule::exists('mahasiswa', 'id')->whereNull('deleted_at'),
            ],
            'status' => ['required', Rule::in(['H', 'I', 'S', 'A'])],
            'alasan' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'mahasiswa_id.required' => 'Mahasiswa wajib dipilih.',
            'mahasiswa_id.exists' => 'Data mahasiswa tidak ditemukan.',
            'status.required' => 'Status presensi baru wajib dipilih.',
            'status.in' => 'Status presensi harus salah satu dari H, I, S, atau A.',
            'alasan.required' => 'Alasan koreksi wajib diisi untuk audit trail.',
            'alasan.min' => 'Alasan koreksi minimal 3 karakter.',
        ];
    }
}
