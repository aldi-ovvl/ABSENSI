<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DosenController;
use App\Http\Controllers\Admin\EwsController;
use App\Http\Controllers\Admin\JadwalPerkuliahanController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\KelasMataKuliahController;
use App\Http\Controllers\Admin\LaporanPresensiController;
use App\Http\Controllers\Admin\MahasiswaController;
use App\Http\Controllers\Admin\MataKuliahController;
use App\Http\Controllers\Admin\PengaturanGpsController;
use App\Http\Controllers\Admin\PesertaKelasController;
use App\Http\Controllers\Admin\ProgramStudiController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Dosen\DaftarKehadiranController;
use App\Http\Controllers\Dosen\DashboardController as DosenDashboardController;
use App\Http\Controllers\Dosen\PengajuanIzinController as DosenPengajuanIzinController;
use App\Http\Controllers\Dosen\RekapPresensiController;
use App\Http\Controllers\Dosen\SesiPresensiController as DosenSesiPresensiController;
use App\Http\Controllers\Mahasiswa\DashboardController as MahasiswaDashboardController;
use App\Http\Controllers\Mahasiswa\PengajuanIzinController as MahasiswaPengajuanIzinController;
use App\Http\Controllers\Mahasiswa\PresensiController as MahasiswaPresensiController;
use App\Http\Controllers\Mahasiswa\RiwayatPresensiController as MahasiswaRiwayatPresensiController;
use App\Http\Controllers\PengajuanIzinBuktiController;
use App\Http\Controllers\ProfileController;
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

    // Tahap 4C — Profil Pengguna (Admin, Dosen, Mahasiswa)
    Route::middleware('password.changed')->group(function () {
        Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/profil/foto', [ProfileController::class, 'avatar'])->name('profile.avatar');
    });

    // Area ADMIN (termasuk monitoring program studi & 9 modul CRUD data master Tahap 2)
    Route::prefix('admin')
        ->name('admin.')
        ->middleware(['role:admin', 'password.changed'])
        ->group(function () {
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

            // 1. Program Studi
            Route::resource('program-studi', ProgramStudiController::class)
                ->parameters(['program-studi' => 'programStudi']);
            Route::patch('program-studi/{programStudi}/toggle-status', [ProgramStudiController::class, 'toggleStatus'])
                ->name('program-studi.toggle-status');

            // 2. Kelas
            Route::resource('kelas', KelasController::class)
                ->parameters(['kelas' => 'kelas']);
            Route::patch('kelas/{kelas}/toggle-status', [KelasController::class, 'toggleStatus'])
                ->name('kelas.toggle-status');

            // 3. Mahasiswa
            Route::resource('mahasiswa', MahasiswaController::class)
                ->parameters(['mahasiswa' => 'mahasiswa']);
            Route::patch('mahasiswa/{mahasiswa}/toggle-status', [MahasiswaController::class, 'toggleStatus'])
                ->name('mahasiswa.toggle-status');

            // 4. Dosen
            Route::resource('dosen', DosenController::class)
                ->parameters(['dosen' => 'dosen']);
            Route::patch('dosen/{dosen}/toggle-status', [DosenController::class, 'toggleStatus'])
                ->name('dosen.toggle-status');

            // 5. Mata Kuliah
            Route::resource('mata-kuliah', MataKuliahController::class)
                ->parameters(['mata-kuliah' => 'mataKuliah']);
            Route::patch('mata-kuliah/{mataKuliah}/toggle-status', [MataKuliahController::class, 'toggleStatus'])
                ->name('mata-kuliah.toggle-status');

            // 6. Penugasan Dosen ke Kelas (kelas_mata_kuliah)
            Route::resource('penugasan', KelasMataKuliahController::class)
                ->parameters(['penugasan' => 'penugasan']);
            Route::patch('penugasan/{penugasan}/toggle-status', [KelasMataKuliahController::class, 'toggleStatus'])
                ->name('penugasan.toggle-status');

            // 7. Peserta Kelas (tanpa hard delete untuk menjaga riwayat)
            Route::resource('peserta-kelas', PesertaKelasController::class)
                ->except(['show', 'destroy'])
                ->parameters(['peserta-kelas' => 'pesertaKelas']);
            Route::patch('peserta-kelas/{pesertaKelas}/keluarkan', [PesertaKelasController::class, 'keluarkan'])
                ->name('peserta-kelas.keluarkan');
            Route::patch('peserta-kelas/{pesertaKelas}/aktifkan', [PesertaKelasController::class, 'aktifkan'])
                ->name('peserta-kelas.aktifkan');

            // 8. Jadwal Perkuliahan
            Route::resource('jadwal', JadwalPerkuliahanController::class)
                ->parameters(['jadwal' => 'jadwal']);
            Route::patch('jadwal/{jadwal}/toggle-status', [JadwalPerkuliahanController::class, 'toggleStatus'])
                ->name('jadwal.toggle-status');

            // 9. Akun Pengguna
            Route::resource('akun', UserController::class)
                ->parameters(['akun' => 'akun']);
            Route::patch('akun/{akun}/toggle-status', [UserController::class, 'toggleStatus'])
                ->name('akun.toggle-status');
            Route::patch('akun/{akun}/reset-password', [UserController::class, 'resetPassword'])
                ->name('akun.reset-password');

            // Tahap 4B — Laporan Presensi Seluruh Kelas, CSV, dan Cetak
            Route::get('/laporan', [LaporanPresensiController::class, 'index'])->name('laporan.index');
            Route::get('/laporan/export-csv', [LaporanPresensiController::class, 'exportCsv'])->name('laporan.csv');
            Route::get('/laporan/cetak', [LaporanPresensiController::class, 'print'])->name('laporan.print');

            // Tahap 4C — Pengaturan GPS & Early Warning System (EWS)
            Route::get('/pengaturan/gps', [PengaturanGpsController::class, 'edit'])->name('pengaturan.gps.edit');
            Route::put('/pengaturan/gps', [PengaturanGpsController::class, 'update'])->name('pengaturan.gps.update');
            Route::get('/ews', [EwsController::class, 'index'])->name('ews.index');
            Route::get('/ews/export-csv', [EwsController::class, 'exportCsv'])->name('ews.csv');

            // Placeholder lama tetap mengembalikan 404 agar tautan usang tidak memicu error
            Route::get('/modul/{modul}', [AdminDashboardController::class, 'modulePlaceholder'])->name('modul');
        });

    // Area DOSEN
    Route::prefix('dosen')
        ->name('dosen.')
        ->middleware(['role:dosen', 'password.changed'])
        ->group(function () {
            Route::get('/dashboard', [DosenDashboardController::class, 'index'])->name('dashboard');

            // Tahap 3 — Manajemen Sesi Presensi & Koreksi Status
            Route::get('/sesi', [DosenSesiPresensiController::class, 'index'])->name('sesi.index');
            Route::get('/sesi/buka', [DosenSesiPresensiController::class, 'create'])->name('sesi.create');
            Route::post('/sesi', [DosenSesiPresensiController::class, 'store'])->name('sesi.store');
            Route::get('/sesi/{sesi}', [DosenSesiPresensiController::class, 'show'])->name('sesi.show');
            Route::get('/sesi/{sesi}/kehadiran', [DaftarKehadiranController::class, 'show'])->name('sesi.kehadiran');
            Route::patch('/sesi/{sesi}/perpanjang', [DosenSesiPresensiController::class, 'extend'])->name('sesi.extend');
            Route::patch('/sesi/{sesi}/tutup', [DosenSesiPresensiController::class, 'close'])->name('sesi.close');
            Route::post('/sesi/{sesi}/koreksi', [DosenSesiPresensiController::class, 'koreksi'])->name('sesi.koreksi');

            // Tahap 4B — Daftar Kehadiran & Rekap Presensi Per Kelas
            Route::get('/kehadiran', [DaftarKehadiranController::class, 'index'])->name('kehadiran.index');
            Route::get('/rekap', [RekapPresensiController::class, 'index'])->name('rekap.index');
            Route::get('/rekap/export-csv', [RekapPresensiController::class, 'exportCsv'])->name('rekap.csv');
            Route::get('/rekap/cetak', [RekapPresensiController::class, 'print'])->name('rekap.print');

            // Tahap 4A — Persetujuan Pengajuan Izin/Sakit
            Route::get('/izin', [DosenPengajuanIzinController::class, 'index'])->name('izin.index');
            Route::get('/izin/{pengajuanIzin}', [DosenPengajuanIzinController::class, 'show'])->name('izin.show');
            Route::get('/izin/{pengajuanIzin}/bukti', [PengajuanIzinBuktiController::class, 'show'])->name('izin.bukti');
            Route::patch('/izin/{pengajuanIzin}/setujui', [DosenPengajuanIzinController::class, 'approve'])->name('izin.approve');
            Route::patch('/izin/{pengajuanIzin}/tolak', [DosenPengajuanIzinController::class, 'reject'])->name('izin.reject');

            // Placeholder tersisa (Tahap berikutnya: profil)
            Route::get('/modul/{modul}', [DosenDashboardController::class, 'modulePlaceholder'])->name('modul');
        });

    // Area MAHASISWA
    Route::prefix('mahasiswa')
        ->name('mahasiswa.')
        ->middleware(['role:mahasiswa', 'password.changed'])
        ->group(function () {
            Route::get('/dashboard', [MahasiswaDashboardController::class, 'index'])->name('dashboard');

            // Tahap 3 — Input Kode Presensi (tanpa aksi edit/hapus status oleh mahasiswa)
            Route::get('/presensi', [MahasiswaPresensiController::class, 'create'])->name('presensi.create');
            Route::post('/presensi', [MahasiswaPresensiController::class, 'store'])->name('presensi.store');

            // Tahap 3 — Riwayat Presensi & Persentase Kehadiran
            Route::get('/riwayat', [MahasiswaRiwayatPresensiController::class, 'index'])->name('riwayat.index');

            // Tahap 4A — Pengajuan Izin/Sakit
            Route::get('/izin', [MahasiswaPengajuanIzinController::class, 'index'])->name('izin.index');
            Route::get('/izin/ajukan', [MahasiswaPengajuanIzinController::class, 'create'])->name('izin.create');
            Route::post('/izin', [MahasiswaPengajuanIzinController::class, 'store'])->name('izin.store');
            Route::get('/izin/{pengajuanIzin}', [MahasiswaPengajuanIzinController::class, 'show'])->name('izin.show');
            Route::get('/izin/{pengajuanIzin}/bukti', [PengajuanIzinBuktiController::class, 'show'])->name('izin.bukti');

            // Placeholder tersisa (Tahap berikutnya: profil)
            Route::get('/modul/{modul}', [MahasiswaDashboardController::class, 'modulePlaceholder'])->name('modul');
        });
});
