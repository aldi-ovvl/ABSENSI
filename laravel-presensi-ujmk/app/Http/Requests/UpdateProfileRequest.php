<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:150',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'foto' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png',
                'mimetypes:image/jpeg,image/png',
                'max:2048',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 150 karakter.',
            'email.unique' => 'Alamat email tersebut sudah digunakan oleh akun lain.',
            'foto.file' => 'Berkas foto profil tidak valid.',
            'foto.image' => 'Foto profil harus berupa file gambar yang valid.',
            'foto.mimes' => 'Foto profil hanya mendukung format JPG dan PNG.',
            'foto.mimetypes' => 'Foto profil hanya mendukung format JPG dan PNG.',
            'foto.max' => 'Ukuran foto profil maksimal 2 MB.',
        ];
    }
}
