# PRESENSI UJMK — Tahap 1 (Fondasi Sistem Laravel)

Fondasi aplikasi **PRESENSI UJMK (Sistem Informasi Presensi Mahasiswa)** berbasis **Laravel 11**, **PHP 8.2+**, **MySQL**, **Bootstrap 5**, dan **Blade Template**.

## Catatan Lingkungan Eksekusi
Kontainer preview AI Studio hanya menjalankan **Node.js 22** (tidak memiliki `php`, `composer`, maupun server `mysql`). Oleh karena itu:
- Seluruh file sumber Laravel 11 telah dibuat lengkap di folder `laravel-presensi-ujmk/`.
- Perintah `composer install`, `php artisan migrate --seed`, dan `php artisan test` **belum dijalankan** di kontainer ini dan perlu dijalankan di lingkungan lokal **XAMPP + PHP 8.2+ + MySQL**.

## Panduan Instalasi & Menjalankan di XAMPP (Lokal)

1. **Siapkan Folder Proyek**
   - Salin folder `laravel-presensi-ujmk` ke `C:\xampp\htdocs\presensi-ujmk` (atau lokasi proyek Anda).
   - Pastikan modul **Apache** dan **MySQL** di XAMPP Control Panel dalam status **Running**.

2. **Buat Database MySQL**
   - Buka `http://localhost/phpmyadmin`.
   - Buat database baru bernama `presensi_ujmk` dengan collation `utf8mb4_unicode_ci`.

3. **Install Dependensi & Konfigurasi `.env`**
   ```bash
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
   *(Di Linux/macOS gunakan `cp .env.example .env`)*

4. **Konfigurasi Koneksi MySQL di `.env`**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=presensi_ujmk
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Jalankan Migration & Seeder**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
   *(Untuk reset penuh selama development: `php artisan migrate:fresh --seed`)*

6. **Jalankan Aplikasi**
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser.

7. **Jalankan Pengujian Otomatis**
   ```bash
   php artisan test
   ```

## Akun Pengujian Development
Password default seluruh akun seed development diatur dari `SEED_DEFAULT_PASSWORD` di `.env` (fallback development: `Ujmk@2026!`, disimpan dalam bentuk hash bcrypt di database). **Wajib diubah sebelum digunakan di luar komputer lokal.**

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
