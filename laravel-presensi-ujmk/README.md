# PRESENSI UJMK — Sistem Informasi Presensi Mahasiswa

Aplikasi **PRESENSI UJMK** berbasis **Laravel 13**, **PHP 8.3+**, **MySQL**, **Bootstrap 5**, dan **Laravel Blade** dengan arsitektur MVC.

## Status Pengembangan

- **Tahap 1 & Revisi Tahap 1 (Fondasi):** Autentikasi session, 3 role (`admin`, `dosen`, `mahasiswa`), middleware aktif/role/wajib ganti sandi awal, 15 migrasi database, 13 model Eloquent, seeder aman via `.env`, dashboard 3 role, dan perbaikan `SesiPresensi::isOpen()`, filter peserta kelas aktif/mengulang, serta navigasi mobile dengan menu **Lainnya**.
- **Tahap 2 (CRUD Data Master Admin):** Implementasi penuh 9 modul CRUD yang terhubung langsung ke MySQL:
  1. **Program Studi** (`/admin/program-studi`)
  2. **Kelas** (`/admin/kelas`)
  3. **Mahasiswa** (`/admin/mahasiswa`)
  4. **Dosen** (`/admin/dosen`)
  5. **Mata Kuliah** (`/admin/mata-kuliah`)
  6. **Penugasan Dosen ke Kelas** (`/admin/penugasan`)
  7. **Peserta Kelas** (`/admin/peserta-kelas`)
  8. **Jadwal Perkuliahan** (`/admin/jadwal`) — dilengkapi validasi bentrok dosen, kelas, dan ruangan sisi server (`JadwalConflictService`)
  9. **Akun Pengguna** (`/admin/akun`) — aktivasi/nonaktivasi, pengaturan role, tautan profil, reset sandi ter-hash, dan kewajiban ganti sandi saat login pertama

> **Catatan Lingkungan AI Studio:** Kontainer ini hanya menjalankan **Node.js 22** (tidak tersedia `php`, `composer`, `mysql`, maupun metadata `.git`). Oleh karena itu perintah `composer install`, `php artisan migrate`, `php artisan db:seed`, dan `php artisan test` harus dijalankan di lingkungan lokal Anda (**Laragon**).

---

## Panduan Instalasi & Menjalankan di Laragon (Lokal)

1. **Siapkan Aplikasi & Versi PHP**
   - Pastikan **Laragon** menggunakan **PHP 8.3+** (cek lewat terminal Laragon: `php -v`).
   - Pastikan layanan **MySQL** di Laragon berstatus aktif.
   - Letakkan folder `laravel-presensi-ujmk` di `C:\laragon\www\presensi-ujmk`.

2. **Buat Database MySQL**
   - Buka **HeidiSQL** atau **phpMyAdmin** dari Laragon.
   - Buat database baru bernama `presensi_ujmk` dengan collation `utf8mb4_unicode_ci`.

3. **Install Dependensi Composer**
   ```bash
   composer install
   ```

4. **Konfigurasi File `.env`**
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```
   *(Di Linux/macOS gunakan `cp .env.example .env`)*

   Atur koneksi MySQL dan variabel password awal seeder (wajib minimal 8 karakter, kombinasi huruf dan angka):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=presensi_ujmk
   DB_USERNAME=root
   DB_PASSWORD=

   SEED_DEFAULT_PASSWORD=IsiPasswordAwalKuat2026
   ```

5. **Jalankan Migrasi & Seeder Database**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
   - `UserAndProfileSeeder` memakai `firstOrCreate()` agar menjalankan ulang seeder tidak menimpa password pengguna yang sudah diubah.
   - Seluruh akun baru (hasil seed maupun buatan Admin) ditandai `must_change_password = true`, sehingga pengguna wajib mengganti kata sandi pada login pertama.

6. **Jalankan Pengujian Otomatis**
   ```bash
   php artisan test
   ```
   Pengujian mencakup:
   - `tests/Feature/AuthAndAccessTest.php` (11 test Tahap 1 & Revisi Tahap 1)
   - `tests/Feature/AdminMasterCrudTest.php` (7 test Tahap 2 covering 18 skenario CRUD, RBAC, duplikasi, proteksi riwayat, keamanan password, peserta kelas, dan validasi bentrok jadwal)

7. **Jalankan Aplikasi**
   - Gunakan virtual host Laragon (`http://presensi-ujmk.test` jika root diarahkan ke `public/`), **atau** jalankan server bawaan Laravel:
     ```bash
     php artisan serve
     ```
     Lalu buka `http://127.0.0.1:8000` di browser.

---

## Struktur Role & Akun Seed Development

Kata sandi awal diambil dari `SEED_DEFAULT_PASSWORD` di `.env` (disimpan sebagai hash bcrypt, **tidak ditulis di kode sumber**).

| Role | Username | Status | Akses Utama |
|---|---|---|---|
| Admin | `admin` | Aktif | `/admin/dashboard` + 9 modul CRUD data master |
| Dosen | `0801018501`, `0802028602`, `0803038703` | Aktif | `/dosen/dashboard` |
| Mahasiswa | `24TI087`, `24TI088`, `24TI090`, `24TI091` | Aktif | `/mahasiswa/dashboard` |
| Mahasiswa | `nonaktif01` | Nonaktif | Ditolak saat login |

## Ringkasan Keamanan Data Master Admin

- Seluruh route `/admin/*` dilindungi middleware server-side `['auth', 'active', 'role:admin', 'password.changed']`.
- Semua mutasi data memakai token `@csrf`, Form Request tervalidasi, mass-assignment `$fillable`, dan Eloquent ORM berparameter.
- Data yang memiliki relasi akademik atau riwayat presensi **tidak dapat dihapus permanen**; Admin disarankan menonaktifkan statusnya (`is_active = false` atau `status = 'nonaktif'/'keluar'`).
- Kata sandi akun baru atau hasil reset selalu di-hash dengan `Hash::make()`, tidak pernah ditampilkan ulang, dan memaksa ganti sandi saat login berikutnya.
