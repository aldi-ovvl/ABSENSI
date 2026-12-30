<?php

namespace App\Http\Requests\Dosen;

use Illuminate\Foundation\Http\FormRequest;

class ExtendSesiPresensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isDosen() && $this->user()?->dosen !== null;
    }

    public function rules(): array
    {
        return [
            'tambah_menit' => ['required', 'integer', 'min:1', 'max:180'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'tambah_menit.required' => 'Durasi perpanjangan wajib diisi.',
            'tambah_menit.integer' => 'Durasi perpanjangan harus berupa angka menit.',
            'tambah_menit.min' => 'Perpanjangan minimal 1 menit agar waktu berakhir bertambah.',
            'tambah_menit.max' => 'Perpanjangan maksimal 180 menit per tindakan.',
        ];
    }
}
