<?php

namespace App\Http\Requests\Admin;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => is_string($this->username) ? trim($this->username) : $this->username,
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
            'email' => is_string($this->email) ? (strtolower(trim($this->email)) ?: null) : $this->email,
            'dosen_id' => $this->dosen_id ?: null,
            'mahasiswa_id' => $this->mahasiswa_id ?: null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $targetUser = $this->route('akun');

        return [
            'username' => [
                'required',
                'string',
                'max:60',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($targetUser?->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($targetUser?->id)],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_DOSEN, User::ROLE_MAHASISWA])],
            'is_active' => ['boolean'],
            'dosen_id' => ['nullable', 'integer', Rule::exists('dosen', 'id')->whereNull('deleted_at')],
            'mahasiswa_id' => ['nullable', 'integer', Rule::exists('mahasiswa', 'id')->whereNull('deleted_at')],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var User|null $target */
                $target = $this->route('akun');
                $role = $this->input('role');
                $dosenId = $this->input('dosen_id');
                $mhsId = $this->input('mahasiswa_id');

                if ($target && (int) $this->user()?->id === (int) $target->id) {
                    if ($role !== User::ROLE_ADMIN) {
                        $validator->errors()->add('role', 'Anda tidak dapat menurunkan role akun Anda sendiri.');
                    }
                    if (! $this->boolean('is_active')) {
                        $validator->errors()->add('is_active', 'Anda tidak dapat menonaktifkan akun yang sedang digunakan.');
                    }
                }

                if ($role === User::ROLE_DOSEN && $mhsId) {
                    $validator->errors()->add('mahasiswa_id', 'Akun ber-role dosen tidak boleh dihubungkan ke profil mahasiswa.');
                }

                if ($role === User::ROLE_MAHASISWA && $dosenId) {
                    $validator->errors()->add('dosen_id', 'Akun ber-role mahasiswa tidak boleh dihubungkan ke profil dosen.');
                }

                if ($role === User::ROLE_ADMIN && ($dosenId || $mhsId)) {
                    $validator->errors()->add('role', 'Akun admin tidak dihubungkan ke profil dosen atau mahasiswa.');
                }

                if ($role === User::ROLE_DOSEN && $dosenId) {
                    $dosen = Dosen::query()->find($dosenId);
                    if ($dosen && $dosen->user_id !== null && (int) $dosen->user_id !== (int) $target?->id) {
                        $validator->errors()->add('dosen_id', 'Profil dosen tersebut sudah terhubung ke akun pengguna lain.');
                    }
                }

                if ($role === User::ROLE_MAHASISWA && $mhsId) {
                    $mhs = Mahasiswa::query()->find($mhsId);
                    if ($mhs && $mhs->user_id !== null && (int) $mhs->user_id !== (int) $target?->id) {
                        $validator->errors()->add('mahasiswa_id', 'Profil mahasiswa tersebut sudah terhubung ke akun pengguna lain.');
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username tersebut sudah digunakan.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'name.required' => 'Nama tampilan wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
            'role.required' => 'Role pengguna wajib dipilih.',
            'role.in' => 'Role pengguna tidak valid.',
        ];
    }
}
