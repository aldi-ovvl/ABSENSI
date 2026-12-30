<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PesertaKelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tanggal_daftar' => $this->tanggal_daftar ?: null,
        ]);
    }

    public function rules(): array
    {
        $peserta = $this->route('pesertaKelas') ?? $this->route('peserta_kela');
        $pesertaId = $peserta?->id;

        return [
            'kelas_mata_kuliah_id' => [
                'required',
                'integer',
                Rule::exists('kelas_mata_kuliah', 'id')->whereNull('deleted_at'),
            ],
            'mahasiswa_id' => [
                'required',
                'integer',
                Rule::exists('mahasiswa', 'id')->whereNull('deleted_at'),
                Rule::unique('peserta_kelas', 'mahasiswa_id')
                    ->ignore($pesertaId)
                    ->where(fn ($q) => $q->where('kelas_mata_kuliah_id', $this->input('kelas_mata_kuliah_id'))),
            ],
            'status' => ['required', Rule::in(['aktif', 'mengulang', 'keluar'])],
            'tanggal_daftar' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'kelas_mata_kuliah_id.required' => 'Penugasan kelas dan mata kuliah wajib dipilih.',
            'kelas_mata_kuliah_id.exists' => 'Penugasan kelas dan mata kuliah tidak valid.',
            'mahasiswa_id.required' => 'Mahasiswa wajib dipilih.',
            'mahasiswa_id.exists' => 'Mahasiswa tidak valid.',
            'mahasiswa_id.unique' => 'Mahasiswa tersebut sudah terdaftar pada kelas mata kuliah ini. Gunakan fitur ubah status jika ingin mengaktifkan kembali.',
            'status.required' => 'Status kepesertaan wajib dipilih.',
            'status.in' => 'Status kepesertaan harus aktif, mengulang, atau keluar.',
            'tanggal_daftar.date' => 'Format tanggal daftar tidak valid.',
        ];
    }
}
