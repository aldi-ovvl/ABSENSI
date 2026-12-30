<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class DosenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nidn' => is_string($this->nidn) ? (trim($this->nidn) ?: null) : $this->nidn,
            'nip' => is_string($this->nip) ? (trim($this->nip) ?: null) : $this->nip,
            'nama_lengkap' => is_string($this->nama_lengkap) ? trim($this->nama_lengkap) : $this->nama_lengkap,
            'gelar_depan' => is_string($this->gelar_depan) ? (trim($this->gelar_depan) ?: null) : $this->gelar_depan,
            'gelar_belakang' => is_string($this->gelar_belakang) ? (trim($this->gelar_belakang) ?: null) : $this->gelar_belakang,
            'email' => is_string($this->email) ? (strtolower(trim($this->email)) ?: null) : $this->email,
            'no_hp' => is_string($this->no_hp) ? (trim($this->no_hp) ?: null) : $this->no_hp,
            'program_studi_id' => $this->program_studi_id ?: null,
            'user_id' => $this->user_id ?: null,
            'username' => is_string($this->username) ? (trim($this->username) ?: null) : $this->username,
            'buat_akun' => $this->boolean('buat_akun'),
        ]);
    }

    public function rules(): array
    {
        $dosen = $this->route('dosen');
        $dosenId = $dosen?->id;
        $linkedUserId = $dosen?->user_id;
        $isCreate = $dosen === null;

        $rules = [
            'nidn' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('dosen', 'nidn')->ignore($dosenId),
            ],
            'nip' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('dosen', 'nip')->ignore($dosenId),
            ],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'gelar_depan' => ['nullable', 'string', 'max:30'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('dosen', 'email')->ignore($dosenId),
                Rule::unique('users', 'email')->ignore($this->user_id ?: $linkedUserId),
            ],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'program_studi_id' => ['nullable', 'integer', Rule::exists('program_studi', 'id')->whereNull('deleted_at')],
            'status' => ['required', Rule::in(['aktif', 'cuti', 'nonaktif'])],
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', User::ROLE_DOSEN)->whereNull('deleted_at')),
                Rule::unique('dosen', 'user_id')->ignore($dosenId),
            ],
        ];

        if ($isCreate && $this->boolean('buat_akun')) {
            $rules['username'] = [
                'required_without:nidn',
                'nullable',
                'string',
                'max:60',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username'),
            ];
            $rules['password'] = ['required', 'confirmed', Password::min(8)->letters()->numbers()];
        }

        return $rules;
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->route('dosen') === null && $this->boolean('buat_akun')) {
                    if ($this->input('user_id')) {
                        $validator->errors()->add('user_id', 'Pilih salah satu: tautkan akun yang ada atau buat akun baru.');
                    }
                    $effectiveUsername = $this->input('username') ?: $this->input('nidn');
                    if ($effectiveUsername && User::query()->where('username', $effectiveUsername)->exists()) {
                        $validator->errors()->add('username', 'Username akun sudah digunakan. Silakan tentukan username berbeda.');
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'nidn.unique' => 'NIDN tersebut sudah terdaftar.',
            'nip.unique' => 'NIP tersebut sudah terdaftar.',
            'nama_lengkap.required' => 'Nama lengkap dosen wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah digunakan oleh data atau akun lain.',
            'program_studi_id.exists' => 'Program studi tidak valid.',
            'status.required' => 'Status dosen wajib dipilih.',
            'status.in' => 'Status dosen tidak valid.',
            'user_id.exists' => 'Akun pengguna harus ber-role dosen yang aktif.',
            'user_id.unique' => 'Akun pengguna tersebut sudah terhubung ke dosen lain.',
            'username.required_without' => 'Username wajib diisi jika NIDN dikosongkan saat membuat akun baru.',
            'username.unique' => 'Username akun sudah digunakan.',
            'password.required' => 'Kata sandi awal wajib diisi saat membuat akun baru.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
