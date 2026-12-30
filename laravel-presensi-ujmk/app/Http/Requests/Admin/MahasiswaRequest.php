<?php

namespace App\Http\Requests\Admin;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class MahasiswaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nim' => is_string($this->nim) ? strtoupper(trim($this->nim)) : $this->nim,
            'nama_lengkap' => is_string($this->nama_lengkap) ? trim($this->nama_lengkap) : $this->nama_lengkap,
            'email' => is_string($this->email) ? (strtolower(trim($this->email)) ?: null) : $this->email,
            'no_hp' => is_string($this->no_hp) ? (trim($this->no_hp) ?: null) : $this->no_hp,
            'kelas_id' => $this->kelas_id ?: null,
            'user_id' => $this->user_id ?: null,
            'username' => is_string($this->username) ? (trim($this->username) ?: null) : $this->username,
            'buat_akun' => $this->boolean('buat_akun'),
        ]);
    }

    public function rules(): array
    {
        $mahasiswa = $this->route('mahasiswa');
        $mahasiswaId = $mahasiswa?->id;
        $linkedUserId = $mahasiswa?->user_id;
        $isCreate = $mahasiswa === null;

        $rules = [
            'nim' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('mahasiswa', 'nim')->ignore($mahasiswaId),
            ],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('mahasiswa', 'email')->ignore($mahasiswaId),
                Rule::unique('users', 'email')->ignore($this->user_id ?: $linkedUserId),
            ],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'program_studi_id' => ['required', 'integer', Rule::exists('program_studi', 'id')->whereNull('deleted_at')],
            'kelas_id' => ['nullable', 'integer', Rule::exists('kelas', 'id')->whereNull('deleted_at')],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:2100'],
            'semester' => ['required', 'integer', 'min:1', 'max:14'],
            'status' => ['required', Rule::in(['aktif', 'cuti', 'lulus', 'nonaktif'])],
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', User::ROLE_MAHASISWA)->whereNull('deleted_at')),
                Rule::unique('mahasiswa', 'user_id')->ignore($mahasiswaId),
            ],
        ];

        if ($isCreate && $this->boolean('buat_akun')) {
            $rules['username'] = [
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
                if ($validator->errors()->hasAny(['program_studi_id', 'kelas_id'])) {
                    return;
                }

                $kelasId = $this->input('kelas_id');
                $prodiId = $this->input('program_studi_id');

                if ($kelasId && $prodiId) {
                    $kelas = Kelas::query()->find($kelasId);
                    if ($kelas && (int) $kelas->program_studi_id !== (int) $prodiId) {
                        $validator->errors()->add('kelas_id', 'Kelas yang dipilih tidak berada pada program studi tersebut.');
                    }
                }

                if ($this->route('mahasiswa') === null && $this->boolean('buat_akun')) {
                    if ($this->input('user_id')) {
                        $validator->errors()->add('user_id', 'Pilih salah satu: tautkan akun yang ada atau buat akun baru.');
                    }
                    $effectiveUsername = $this->input('username') ?: $this->input('nim');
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
            'nim.required' => 'NIM mahasiswa wajib diisi.',
            'nim.unique' => 'NIM tersebut sudah terdaftar.',
            'nim.regex' => 'NIM hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'nama_lengkap.required' => 'Nama lengkap mahasiswa wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah digunakan oleh data atau akun lain.',
            'program_studi_id.required' => 'Program studi wajib dipilih.',
            'program_studi_id.exists' => 'Program studi tidak valid.',
            'kelas_id.exists' => 'Kelas yang dipilih tidak valid.',
            'angkatan.required' => 'Angkatan wajib diisi.',
            'semester.required' => 'Semester wajib diisi.',
            'status.required' => 'Status mahasiswa wajib dipilih.',
            'status.in' => 'Status mahasiswa tidak valid.',
            'user_id.exists' => 'Akun pengguna harus ber-role mahasiswa yang aktif.',
            'user_id.unique' => 'Akun pengguna tersebut sudah terhubung ke mahasiswa lain.',
            'username.unique' => 'Username akun sudah digunakan.',
            'password.required' => 'Kata sandi awal wajib diisi saat membuat akun baru.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
