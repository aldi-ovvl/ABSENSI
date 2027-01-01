# PRESENSI UJMK — Sistem Informasi Presensi Mahasiswa

Aplikasi web **PRESENSI UJMK** untuk pengelolaan jadwal perkuliahan, sesi presensi, pengajuan izin/sakit, rekapitulasi kehadiran, validasi lokasi GPS opsional, profil pengguna, dan peringatan dini kehadiran mahasiswa (**Early Warning System / EWS**).

## Teknologi

- **Framework:** Laravel 13 (`^13.0`)
- **Bahasa / Runtime:** PHP 8.3+ (`^8.3`)
- **Database:** MySQL (Eloquent ORM, 20 migrasi, 15 model)
- **Antarmuka:** Bootstrap 5, Laravel Blade, responsif untuk desktop, tablet, dan smartphone
- **Arsitektur:** MVC dengan pemisahan Form Request, Policy/Gate, dan Service layer

---

## Fitur yang Tersedia (Tahap 1 s.d. Tahap 4C)

### Tahap 1 — Fondasi, Autentikasi & Otorisasi
- Login/logout berbasis session dengan 3 peran pengguna: **Admin**, **Dosen**, dan **Mahasiswa**.
- Middleware `auth`, `active`, `role`, dan `password.changed` (wajib ganti kata sandi pada login pertama untuk akun baru/hasil reset).
- Dashboard khusus untuk Admin, Dosen, dan Mahasiswa dengan navigasi responsif (sidebar desktop dan navigasi bawah + menu **Lainnya** pada HP).
- Halaman error khusus berbahasa Indonesia: **403** (Akses Ditolak), **404** (Halaman Tidak Ditemukan), **419** (Sesi Telah Berakhir), dan **500** (Terjadi Kesalahan Server) tanpa menampilkan detail kesalahan internal.
- Seeder aman yang membaca kata sandi awal dari variabel `.env` (`SEED_DEFAULT_PASSWORD`).

### Tahap 2 — Data Master Admin (CRUD)
Sembilan modul CRUD tervalidasi sisi server di area `/admin/*`:
1. **Program Studi** (`/admin/program-studi`)
2. **Kelas** (`/admin/kelas`)
3. **Mahasiswa** (`/admin/mahasiswa`)
4. **Dosen** (`/admin/dosen`)
5. **Mata Kuliah** (`/admin/mata-kuliah`)
6. **Penugasan Dosen ke Kelas** (`/admin/penugasan`) — pemeriksaan bentrok jadwal aktif saat aktivasi kembali
7. **Peserta Kelas** (`/admin/peserta-kelas`) — tanpa hapus permanen untuk menjaga riwayat
8. **Jadwal Perkuliahan** (`/admin/jadwal`) — validasi bentrok dosen, kelas, dan ruangan (`JadwalConflictService`)
9. **Akun Pengguna** (`/admin/akun`) — aktivasi/nonaktivasi, role, reset kata sandi ter-hash, dan kewajiban ganti sandi

### Tahap 3 — Sesi Presensi Dosen, Presensi Mahasiswa & Riwayat
- **Dosen** (`/dosen/sesi`): membuka sesi perkuliahan dengan kode presensi unik (disimpan sebagai hash dan terenkripsi hanya untuk ditampilkan kembali selama sesi aktif), memperpanjang waktu sesi dengan log audit, menutup sesi manual/otomatis ketika kedaluwarsa, serta koreksi status presensi dengan log audit (`PresensiKoreksiLog`). Tanpa QR Code.
- **Mahasiswa** (`/mahasiswa/presensi`): presensi menggunakan kode sesi aktif dengan **rate limit** berbasis akun (`5` percobaan salah per `10` menit per akun) dan perlindungan IP longgar (`120` percobaan per `10` menit per IP) agar tidak saling memblokir pada Wi-Fi kampus.
- **Riwayat Mahasiswa** (`/mahasiswa/riwayat`): riwayat presensi dan persentase kehadiran per mata kuliah.

### Tahap 4A — Pengajuan Izin / Sakit & Persetujuan Dosen
- **Mahasiswa** (`/mahasiswa/izin`): mengajukan **Izin** atau **Sakit** untuk sesi yang diikuti beserta alasan dan bukti pendukung (`JPG`, `JPEG`, `PNG`, atau `PDF`, maksimal `2 MB`). Berkas disimpan di storage privat (`/storage/app/private/`) dan diakses melalui endpoint berotorisasi.
- **Dosen** (`/dosen/izin`): meninjau daftar pengajuan pada kelas ampuannya, melihat bukti pendukung secara aman, menyetujui (status presensi menjadi `I` atau `S`, tidak menimpa status `H`), atau menolak dengan catatan wajib.

### Tahap 4B — Daftar Kehadiran, Rekap, Laporan, CSV & Cetak
- **Daftar Kehadiran Dosen** (`/dosen/kehadiran` dan `/dosen/sesi/{sesi}/kehadiran`): daftar peserta wajib per sesi; pada sesi yang masih dibuka, peserta tanpa catatan ditampilkan sebagai **Belum presensi**.
- **Rekap Presensi Dosen** (`/dosen/rekap`) & **Laporan Presensi Admin** (`/admin/laporan`): filter lintas program studi, kelas, mata kuliah, dosen, tanggal, dan pencarian mahasiswa.
- **Ekspor CSV & Cetak A4:** memuat seluruh baris hasil filter (tidak terpotong pagination), memakai UTF-8 dengan BOM, pemisah `;`, perlindungan *CSV formula injection*, serta sel kosong untuk persentase yang belum memiliki sesi ditutup.
- **Perhitungan Kehadiran Resmi (`AttendanceCalculationService`):**
  - Rumus: `Jumlah Hadir (H) / Total Sesi Wajib Tertutup × 100%`.
  - Peserta wajib tanpa catatan presensi pada sesi tertutup dihitung sebagai **Alfa (A)** tanpa menulis baris baru saat laporan/dashboard dibuka (`H + I + S + A = Total Sesi Wajib Tertutup`).
  - Status **Izin (I)** dan **Sakit (S)** tidak dihitung sebagai **Hadir (H)**.
  - Peserta dengan tanggal daftar mundur atau baru terdaftar setelah sesi berlangsung dihitung sesuai masa kewajibannya.
  - Sesi belum dibuka, masih berlangsung, atau dibatalkan tidak dihitung sebagai Alfa.
  - Peserta berstatus keluar dan penugasan nonaktif yang memiliki riwayat tetap ditampilkan dengan label jelas.

### Tahap 4C — Profil Pengguna, GPS Opsional & Early Warning System (EWS)
- **Profil Semua Pengguna** (`/profil`, `/profil/foto`): Admin, Dosen, dan Mahasiswa dapat melihat profil sendiri, mengubah email (unik dan valid), mengganti foto profil (`JPG`/`PNG` asli maksimal `2 MB`, diverifikasi ulang dengan `getimagesize()`, foto lama dihapus aman setelah tersimpan), dan membuka tautan ubah kata sandi. Field `username`, `name`, `role`, `nim`, dan `nidn` terkunci; pengguna hanya dapat mengakses profil dan foto miliknya sendiri.
- **Pengaturan GPS Admin** (`/admin/pengaturan/gps`): khusus Admin, default nonaktif, radius default `100` meter. Validasi batas latitude (`-90..90`), longitude (`-180..180`), radius bulat positif (`1..50000` m), serta tidak dapat diaktifkan sebelum koordinat kampus diisi.
- **Validasi GPS Saat Presensi Mahasiswa:** bila GPS aktif, browser meminta lokasi satu kali saat pengiriman form (tanpa pelacakan berkelanjutan). Server menghitung jarak dengan rumus **Haversine** (`GpsAttendanceService`), mengabaikan jarak kiriman browser, memvalidasi akurasi maksimal `100` meter dan radius kampus, lalu menyimpan `metode = 'gps'` beserta koordinat, akurasi, dan jarak. Bila GPS nonaktif, alur lama hanya kode (`metode = 'kode'`) tetap berjalan. Koreksi manual dosen dan persetujuan Izin/Sakit tidak memerlukan GPS.
- **Early Warning System (EWS) Admin** (`/admin/ews`, `/admin/ews/export-csv`, dan ringkasan di Dashboard Admin): menampilkan mahasiswa per mata kuliah dengan kehadiran `< 75%` pada sesi wajib tertutup (tidak menampilkan `>= 75%` maupun `0` sesi wajib tertutup), mendukung filter `program_studi_id` dan `kelas_id`, serta ekspor CSV UTF-8 BOM berpemisah `;` yang tidak terpotong pagination dan aman dari *formula injection*. Khusus Admin (Dosen dan Mahasiswa menerima `403`).

---

## Struktur Data Ringkas

- **Migrasi:** 20 file di `database/migrations/` (termasuk tabel `users`, `program_studi`, `dosen`, `kelas`, `mahasiswa`, `mata_kuliah`, `kelas_mata_kuliah`, `peserta_kelas`, `jadwal_perkuliahan`, `sesi_presensi`, `presensi`, `presensi_koreksi_logs`, `sesi_perpanjangan_logs`, `pengajuan_izin`, `pengaturan_sistem`, dan `cache`).
- **Model Eloquent:** 15 model di `app/Models/`.
- **Seeder:** `DatabaseSeeder`, `ProgramStudiSeeder`, `UserAndProfileSeeder`, `AcademicSeeder`.

---

## Instalasi, Konfigurasi & Menjalankan (Laragon / Lokal)

1. **Prasyarat**
   - PHP **8.3+** dan Composer.
   - MySQL aktif (contoh: Laragon).
   - Letakkan folder `laravel-presensi-ujmk` di `C:\laragon\www\presensi-ujmk` (atau direktori proyek lokal Anda).

2. **Buat Database MySQL**
   - Buat database `presensi_ujmk` dengan collation `utf8mb4_unicode_ci`.

3. **Pasang Dependensi**
   ```bash
   composer install
   ```

4. **Konfigurasi Environment**
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```
   *(Di Linux/macOS gunakan `cp .env.example .env`.)*

   Sesuaikan koneksi database dan kata sandi awal seeder (minimal 8 karakter, kombinasi huruf dan angka):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=presensi_ujmk
   DB_USERNAME=root
   DB_PASSWORD=

   SEED_DEFAULT_PASSWORD=IsiPasswordAwalKuat2026
   ```

5. **Jalankan Migrasi & Seeder**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
   - `UserAndProfileSeeder` menggunakan `firstOrCreate()` agar tidak menimpa kata sandi pengguna yang sudah diubah.
   - Seluruh akun baru hasil seeder maupun buatan Admin wajib mengganti kata sandi pada login pertama (`must_change_password = true`).
   - Bukti pengajuan izin disimpan di disk privat (`storage/app/private/`) dan foto profil dikirim melalui route privat `/profil/foto` sehingga tetap berfungsi tanpa `php artisan storage:link`.

6. **Menjalankan Aplikasi**
   - Melalui virtual host Laragon (`http://presensi-ujmk.test` dengan document root mengarah ke `public/`), **atau**:
     ```bash
     php artisan serve
     ```
     lalu buka `http://127.0.0.1:8000`.

7. **Menjalankan Pengujian Otomatis**
   ```bash
   php artisan test
   ```
   Terdapat **102 Feature test** pada 11 file di `tests/Feature/`:
   - `AuthAndAccessTest.php` (11 test)
   - `AdminMasterCrudTest.php` (7 test)
   - `AdminBugFixTest.php` (5 test)
   - `AdminStage22BugFixTest.php` (11 test)
   - `Stage3SesiAndPresensiTest.php` (11 test)
   - `Stage3HardeningTest.php` (8 test)
   - `Stage3AttendanceCalculationTest.php` (3 test)
   - `Stage4APengajuanIzinTest.php` (11 test)
   - `Stage4BLaporanAndRekapTest.php` (15 test)
   - `AttendanceAlfaCalculationTest.php` (7 test)
   - `Stage4CProfilGpsEwsTest.php` (13 test)

---

## Akun Seed Development

Kata sandi awal dibaca dari `SEED_DEFAULT_PASSWORD` di `.env` (disimpan sebagai hash bcrypt, tidak ditulis dalam kode sumber).

| Role | Username | Status | Akses Utama |
|---|---|---|---|
| Admin | `admin` | Aktif | Dashboard, Data Master, Laporan, EWS, Pengaturan GPS, Profil |
| Dosen | `0801018501`, `0802028602`, `0803038703` | Aktif | Dashboard, Sesi Presensi, Daftar Kehadiran, Rekap, Persetujuan Izin, Profil |
| Mahasiswa | `24TI087`, `24TI088`, `24TI090`, `24TI091` | Aktif | Dashboard, Input Kode Presensi, Riwayat, Pengajuan Izin/Sakit, Profil |
| Mahasiswa | `nonaktif01` | Nonaktif | Ditolak saat login |

## Ringkasan Keamanan

- Proteksi route berbasis middleware server-side (`auth`, `active`, `role`, `password.changed`), Policy/Gate kepemilikan data, serta token `@csrf` pada seluruh form mutasi.
- Validasi sisi server melalui Form Request, *mass-assignment* `$fillable`, dan query Eloquent berparameter.
- Data berelasi akademik atau riwayat presensi dilindungi dari penghapusan permanen.
- Rate limit kode presensi berbasis akun dan IP terpisah; validasi GPS dihitung sepenuhnya di server.
- Ekspor CSV dilindungi dari *CSV formula injection* dan file bukti izin/foto profil dilayani melalui endpoint privat berotorisasi dengan header keamanan (`X-Content-Type-Options: nosniff`).
