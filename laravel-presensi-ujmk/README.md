# PRESENSI UJMK — Tahap 1 (Fondasi Sistem Laravel)

Fondasi aplikasi **PRESENSI UJMK (Sistem Informasi Presensi Mahasiswa)** berbasis **Laravel 11**, **PHP 8.2+**, **MySQL**, **Bootstrap 5**, dan **Blade Template**.

## Catatan Lingkungan Eksekusi
Kontainer preview AI Studio hanya menjalankan **Node.js 22** (tidak memiliki `php`, `composer`, maupun server `mysql`). Oleh karena itu:
- Seluruh file sumber Laravel 11 telah diperbaiki dan lengkap di folder `laravel-presensi-ujmk/`.
- File `composer.lock` **sengaja tidak dibuat secara manual**. Jalankan `composer install` / `composer update` di mesin lokal Anda untuk menghasilkan `composer.lock` yang valid.
- Perintah `composer install`, `php artisan migrate`, `php artisan db:seed`, dan `php artisan test` **belum dijalankan** di kontainer ini.

## Panduan Instalasi & Menjalankan di XAMPP (Lokal)

1. **Siapkan Folder Proyek**
   - Salin folder `laravel-presensi-ujmk` ke `C:\xampp\htdocs\presensi-ujmk`.
   - Pastikan modul **Apache** dan **MySQL** di XAMPP Control Panel berstatus **Running**.

2. **Buat Database MySQL**
   - Buka `http://localhost/phpmyadmin`.
   - Buat database baru bernama `presensi_ujmk` dengan collation `utf8mb4_unicode_ci`.

3. **Install Dependensi (membuat `composer.lock` asli)**
   ```bash
   composer install
   ```

4. **Konfigurasi `.env`**
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```
   *(Di Linux/macOS gunakan `cp .env.example .env`)*

   Isi koneksi MySQL **dan** password awal seeder (wajib diisi, minimal 8 karakter kombinasi huruf & angka):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=presensi_ujmk
   DB_USERNAME=root
   DB_PASSWORD=

   SEED_DEFAULT_PASSWORD=IsiPasswordAwalKuat2026
   ```

5. **Jalankan Migration & Seeder**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
   - `UserAndProfileSeeder` memakai `firstOrCreate()` sehingga menjalankan ulang seeder **tidak menimpa** password pengguna yang sudah diubah.
   - Seluruh akun hasil seed ditandai `must_change_password = true`, sehingga pada login pertama pengguna **wajib mengganti kata sandi** sebelum dapat mengakses dashboard.

6. **Jalankan Pengujian Otomatis & Server Lokal**
   ```bash
   php artisan test
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser.

## Daftar Akun Seed Development
Password awal diambil dari variabel `SEED_DEFAULT_PASSWORD` di `.env` (disimpan ter-hash bcrypt, **tidak ditulis di kode sumber**).

| Role | Username / Identitas | Status | Dashboard |
|---|---|---|---|
| Admin | `admin` | Aktif | `/admin/dashboard` |
| Dosen | `0801018501` | Aktif | `/dosen/dashboard` |
| Dosen | `0802028602` | Aktif | `/dosen/dashboard` |
| Dosen | `0803038703` | Aktif | `/dosen/dashboard` |
| Mahasiswa | `24TI087` | Aktif | `/mahasiswa/dashboard` |
| Mahasiswa | `24TI088` | Aktif | `/mahasiswa/dashboard` |
| Mahasiswa | `24TI090` | Aktif | `/mahasiswa/dashboard` |
| Mahasiswa | `24TI091` | Aktif | `/mahasiswa/dashboard` |
| Mahasiswa | `nonaktif01` | **Nonaktif** | Ditolak saat login |
