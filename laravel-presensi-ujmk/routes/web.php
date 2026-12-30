<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Dosen\DashboardController as DosenDashboardController;
use App\Http\Controllers\Mahasiswa\DashboardController as MahasiswaDashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route(Auth::user()->dashboardRoute());
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    // Area ADMIN (termasuk monitoring program studi & EWS)
    Route::prefix('admin')
        ->name('admin.')
        ->middleware(['role:admin', 'password.changed'])
        ->group(function () {
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
            Route::get('/modul/{modul}', [AdminDashboardController::class, 'modulePlaceholder'])->name('modul');
        });

    // Area DOSEN
    Route::prefix('dosen')
        ->name('dosen.')
        ->middleware(['role:dosen', 'password.changed'])
        ->group(function () {
            Route::get('/dashboard', [DosenDashboardController::class, 'index'])->name('dashboard');
            Route::get('/modul/{modul}', [DosenDashboardController::class, 'modulePlaceholder'])->name('modul');
        });

    // Area MAHASISWA
    Route::prefix('mahasiswa')
        ->name('mahasiswa.')
        ->middleware(['role:mahasiswa', 'password.changed'])
        ->group(function () {
            Route::get('/dashboard', [MahasiswaDashboardController::class, 'index'])->name('dashboard');
            Route::get('/modul/{modul}', [MahasiswaDashboardController::class, 'modulePlaceholder'])->name('modul');
        });
});
