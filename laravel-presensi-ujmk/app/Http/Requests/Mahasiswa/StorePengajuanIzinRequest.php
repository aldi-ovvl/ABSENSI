<?php

namespace App\Http\Requests\Mahasiswa;

use App\Models\PengajuanIzin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePengajuanIzinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isMahasiswa() && $this->user()?->mahasiswa !== null;
    }

    public function rules(): array
    {
        return [
            'kelas_mata_kuliah_id' => ['nullable', 'integer'],
            'sesi_presensi_id' => [
                'required',
                'integer',
                Rule::exists('sesi_presensi', 'id')->whereNull('deleted_at'),
            ],
            'jenis' => [
                'required',
                Rule::in([PengajuanIzin::JENIS_IZIN, PengajuanIzin::JENIS_SAKIT]),
            ],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
            'bukti' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'mimetypes:image/jpeg,image/png,application/pdf',
                'max:'.PengajuanIzin::MAX_BUKTI_KB,
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'sesi_presensi_id.required' => 'Sesi perkuliahan wajib dipilih.',
            'sesi_presensi_id.exists' => 'Sesi perkuliahan tidak ditemukan.',
            'jenis.required' => 'Jenis pengajuan (Izin atau Sakit) wajib dipilih.',
            'jenis.in' => 'Jenis pengajuan harus Izin atau Sakit.',
            'alasan.required' => 'Alasan pengajuan wajib diisi.',
            'alasan.min' => 'Alasan pengajuan minimal 5 karakter.',
            'alasan.max' => 'Alasan pengajuan maksimal 1000 karakter.',
            'bukti.required' => 'Bukti pendukung wajib diunggah.',
            'bukti.file' => 'Bukti pendukung harus berupa file yang valid.',
            'bukti.mimes' => 'Format file bukti pendukung harus JPG, JPEG, PNG, atau PDF.',
            'bukti.mimetypes' => 'Jenis file bukti pendukung harus JPG, JPEG, PNG, atau PDF.',
            'bukti.max' => 'Ukuran file bukti pendukung maksimal 2 MB.',
        ];
    }
}
