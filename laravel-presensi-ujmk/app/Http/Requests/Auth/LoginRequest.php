<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'Username / NIM / NIDN wajib diisi.',
            'username.max' => 'Username maksimal 60 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
        ];
    }

    public function authenticate(): User
    {
        $this->ensureIsNotRateLimited();

        $username = trim((string) $this->input('username'));
        $password = (string) $this->input('password');
        $remember = $this->boolean('remember');

        /** @var User|null $user */
        $user = User::query()
            ->where('username', $username)
            ->first();

        if (! $user || ! Auth::validate(['username' => $username, 'password' => $password])) {
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages([
                'username' => 'Username atau kata sandi salah. Periksa kembali.',
            ]);
        }

        if (! $user->is_active) {
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages([
                'username' => 'Akun Anda sedang dinonaktifkan. Hubungi admin program studi.',
            ]);
        }

        Auth::login($user, $remember);
        $user->forceFill(['last_login_at' => now()])->save();

        RateLimiter::clear($this->throttleKey());

        return $user;
    }

    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'username' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower(trim((string) $this->input('username'))).'|'.$this->ip());
    }
}
