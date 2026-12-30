<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.password');
    }

    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $wasForced = (bool) $user->must_change_password;

        $user->forceFill([
            'password' => Hash::make($request->validated('password')),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        $request->session()->regenerate();

        if ($wasForced) {
            return redirect()
                ->route($user->dashboardRoute())
                ->with('status', 'Kata sandi awal berhasil diperbarui. Selamat datang di PRESENSI UJMK.');
        }

        return back()->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
