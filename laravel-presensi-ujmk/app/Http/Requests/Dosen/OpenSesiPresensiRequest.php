<?php

namespace App\Http\Requests\Dosen;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OpenSesiPresensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isDosen() && $this->user()?->dosen !== null;
    }

    public function rules(): array
    {
        return [
            'jadwal_perkuliahan_id' => [
                'required',
                'integer',
                Rule::exists('jadwal_perkuliahan', 'id')->whereNull('deleted_at'),
            ],
            'durasi_menit' => ['required', 'integer', 'min:5', 'max:240'],
            'pertemuan_ke' => ['nullable', 'integer', 'min:1', 'max:100'],
            'materi' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'jadwal_perkuliahan_id.required' => 'Jadwal perkuliahan wajib dipilih.',
            'jadwal_perkuliahan_id.exists' => 'Jadwal perkuliahan tidak ditemukan.',
            'durasi_menit.required' => 'Durasi sesi presensi wajib diisi.',
            'durasi_menit.integer' => 'Durasi sesi harus berupa angka menit.',
            'durasi_menit.min' => 'Durasi sesi minimal 5 menit.',
            'durasi_menit.max' => 'Durasi sesi maksimal 240 menit.',
            'pertemuan_ke.integer' => 'Pertemuan ke harus berupa angka.',
            'pertemuan_ke.min' => 'Pertemuan ke minimal 1.',
        ];
    }
}
