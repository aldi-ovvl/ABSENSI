<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JadwalPerkuliahan;
use App\Models\Kelas;
use App\Models\KelasMataKuliah;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\PesertaKelas;
use App\Models\Presensi;
use App\Models\PresensiKoreksiLog;
use App\Models\ProgramStudi;
use App\Models\SesiPresensi;
use App\Models\User;
use App\Services\AttendanceCalculationService;
use App\Services\AttendanceReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Stage4BLaporanAndRekapTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeUser(string $username, string $role): User
    {
        return User::query()->create([
            'username' => $username,
            'name' => ucfirst($role).' '.$username,
            'email' => $username.'@ujmk.ac.id',
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    /**
     * @return array<int, array<int, string|null>>
     */
    private function parseCsv(string $rawCsv): array
    {
        $content = str_starts_with($rawCsv, "\xEF\xBB\xBF")
            ? substr($rawCsv, 3)
            : $rawCsv;

        $stream = fopen('php://temp', 'r+');
        $this->assertNotFalse($stream);
        fwrite($stream, $content);
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream, 0, ';', '"', '\\')) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function makeMultiProdiFixture(string $suffix = '4b'): array
    {
        $admin = $this->makeUser("adm_{$suffix}", User::ROLE_ADMIN);
        $dosenUserA = $this->makeUser("dsna_{$suffix}", User::ROLE_DOSEN);
        $dosenUserB = $this->makeUser("dsnb_{$suffix}", User::ROLE_DOSEN);
        $mhsUser1 = $this->makeUser("mhs1_{$suffix}", User::ROLE_MAHASISWA);
        $mhsUser2 = $this->makeUser("mhs2_{$suffix}", User::ROLE_MAHASISWA);
        $mhsUser3 = $this->makeUser("mhs3_{$suffix}", User::ROLE_MAHASISWA);
        $mhsUser4 = $this->makeUser("mhs4_{$suffix}", User::ROLE_MAHASISWA);

        $prodiA = ProgramStudi::query()->create([
            'kode' => 'PA'.strtoupper(substr($suffix, 0, 4)),
            'nama' => 'Teknik Informatika '.$suffix,
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        $prodiB = ProgramStudi::query()->create([
            'kode' => 'PB'.strtoupper(substr($suffix, 0, 4)),
            'nama' => 'Sistem Informasi '.$suffix,
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        $kelasA = Kelas::query()->create([
            'program_studi_id' => $prodiA->id,
            'kode' => "KLA-{$suffix}",
            'nama' => "TI-5A-{$suffix}",
            'angkatan' => 2024,
            'semester_aktif' => 5,
            'tahun_ajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $kelasB = Kelas::query()->create([
            'program_studi_id' => $prodiB->id,
            'kode' => "KLB-{$suffix}",
            'nama' => "SI-5B-{$suffix}",
            'angkatan' => 2024,
            'semester_aktif' => 5,
            'tahun_ajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $dosenA = Dosen::query()->create([
            'user_id' => $dosenUserA->id,
            'program_studi_id' => $prodiA->id,
            'nidn' => '0911'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT),
            'nama_lengkap' => 'Dosen Alpha '.$suffix,
            'status' => 'aktif',
        ]);

        $dosenB = Dosen::query()->create([
            'user_id' => $dosenUserB->id,
            'program_studi_id' => $prodiB->id,
            'nidn' => '0922'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT),
            'nama_lengkap' => 'Dosen Beta '.$suffix,
            'status' => 'aktif',
        ]);

        $mkA = MataKuliah::query()->create([
            'program_studi_id' => $prodiA->id,
            'kode' => 'MKA'.strtoupper(substr($suffix, 0, 3)),
            'nama' => 'Algoritma Lanjut '.$suffix,
            'sks' => 3,
            'semester_rekomendasi' => 5,
            'is_active' => true,
        ]);

        $mkB = MataKuliah::query()->create([
            'program_studi_id' => $prodiB->id,
            'kode' => 'MKB'.strtoupper(substr($suffix, 0, 3)),
            'nama' => 'Basis Data Lanjut '.$suffix,
            'sks' => 3,
            'semester_rekomendasi' => 5,
            'is_active' => true,
        ]);

        $kmkA = KelasMataKuliah::query()->create([
            'kelas_id' => $kelasA->id,
            'mata_kuliah_id' => $mkA->id,
            'dosen_id' => $dosenA->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $kmkB = KelasMataKuliah::query()->create([
            'kelas_id' => $kelasB->id,
            'mata_kuliah_id' => $mkB->id,
            'dosen_id' => $dosenB->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $jadwalA = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmkA->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'R.201',
            'is_active' => true,
        ]);

        $jadwalB = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmkB->id,
            'hari' => 'Selasa',
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'ruangan' => 'R.202',
            'is_active' => true,
        ]);

        $mhs1 = Mahasiswa::query()->create([
            'user_id' => $mhsUser1->id,
            'program_studi_id' => $prodiA->id,
            'kelas_id' => $kelasA->id,
            'nim' => '2401001'.substr($suffix, 0, 2),
            'nama_lengkap' => 'Budi Santoso '.$suffix,
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mhs2 = Mahasiswa::query()->create([
            'user_id' => $mhsUser2->id,
            'program_studi_id' => $prodiA->id,
            'kelas_id' => $kelasA->id,
            'nim' => '2401002'.substr($suffix, 0, 2),
            'nama_lengkap' => 'Citra Lestari '.$suffix,
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mhsLate = Mahasiswa::query()->create([
            'user_id' => $mhsUser3->id,
            'program_studi_id' => $prodiA->id,
            'kelas_id' => $kelasA->id,
            'nim' => '2401003'.substr($suffix, 0, 2),
            'nama_lengkap' => 'Dina Pindahan '.$suffix,
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mhsB = Mahasiswa::query()->create([
            'user_id' => $mhsUser4->id,
            'program_studi_id' => $prodiB->id,
            'kelas_id' => $kelasB->id,
            'nim' => '2402001'.substr($suffix, 0, 2),
            'nama_lengkap' => 'Eko Pratama '.$suffix,
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $enrolledEarly = Carbon::create(2026, 9, 1, 8, 0, 0);
        $enrolledLate = Carbon::create(2026, 10, 15, 8, 0, 0);

        foreach ([$mhs1, $mhs2] as $m) {
            PesertaKelas::query()->create([
                'kelas_mata_kuliah_id' => $kmkA->id,
                'mahasiswa_id' => $m->id,
                'status' => 'aktif',
                'tanggal_daftar' => $enrolledEarly->toDateString(),
                'waktu_daftar' => $enrolledEarly,
            ]);
        }

        // Terdaftar belakangan: tidak wajib untuk sesi sebelum 15 Okt 2026
        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $kmkA->id,
            'mahasiswa_id' => $mhsLate->id,
            'status' => 'aktif',
            'tanggal_daftar' => $enrolledLate->toDateString(),
            'waktu_daftar' => $enrolledLate,
        ]);

        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $kmkB->id,
            'mahasiswa_id' => $mhsB->id,
            'status' => 'aktif',
            'tanggal_daftar' => $enrolledEarly->toDateString(),
            'waktu_daftar' => $enrolledEarly,
        ]);

        // Sesi 1 (A, ditutup, 2026-10-05)
        $sesiA1 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwalA->id,
            'kelas_id' => $kelasA->id,
            'dosen_id' => $dosenA->id,
            'pertemuan_ke' => 1,
            'tanggal' => '2026-10-05',
            'kode_sesi' => 'R4BA1'.strtoupper(substr($suffix, 0, 3)),
            'waktu_buka' => '2026-10-05 08:00:00',
            'waktu_tutup' => '2026-10-05 09:00:00',
            'waktu_ditutup_aktual' => '2026-10-05 09:00:00',
            'status' => 'ditutup',
        ]);

        // Sesi 2 (A, ditutup, 2026-10-12)
        $sesiA2 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwalA->id,
            'kelas_id' => $kelasA->id,
            'dosen_id' => $dosenA->id,
            'pertemuan_ke' => 2,
            'tanggal' => '2026-10-12',
            'kode_sesi' => 'R4BA2'.strtoupper(substr($suffix, 0, 3)),
            'waktu_buka' => '2026-10-12 08:00:00',
            'waktu_tutup' => '2026-10-12 09:00:00',
            'waktu_ditutup_aktual' => '2026-10-12 09:00:00',
            'status' => 'ditutup',
        ]);

        // Sesi 3 (A, ditutup, 2026-10-19) — mhsLate sudah terdaftar
        $sesiA3 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwalA->id,
            'kelas_id' => $kelasA->id,
            'dosen_id' => $dosenA->id,
            'pertemuan_ke' => 3,
            'tanggal' => '2026-10-19',
            'kode_sesi' => 'R4BA3'.strtoupper(substr($suffix, 0, 3)),
            'waktu_buka' => '2026-10-19 08:00:00',
            'waktu_tutup' => '2026-10-19 09:00:00',
            'waktu_ditutup_aktual' => '2026-10-19 09:00:00',
            'status' => 'ditutup',
        ]);

        // Sesi 4 (A, ditutup, 2026-10-26)
        $sesiA4 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwalA->id,
            'kelas_id' => $kelasA->id,
            'dosen_id' => $dosenA->id,
            'pertemuan_ke' => 4,
            'tanggal' => '2026-10-26',
            'kode_sesi' => 'R4BA4'.strtoupper(substr($suffix, 0, 3)),
            'waktu_buka' => '2026-10-26 08:00:00',
            'waktu_tutup' => '2026-10-26 09:00:00',
            'waktu_ditutup_aktual' => '2026-10-26 09:00:00',
            'status' => 'ditutup',
        ]);

        // Sesi non-ditutup (harus dikecualikan dari rekap & persentase)
        Carbon::setTestNow(Carbon::create(2026, 11, 2, 8, 30, 0));

        $sesiAOpen = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwalA->id,
            'kelas_id' => $kelasA->id,
            'dosen_id' => $dosenA->id,
            'pertemuan_ke' => 5,
            'tanggal' => '2026-11-02',
            'kode_sesi' => 'R4BAO'.strtoupper(substr($suffix, 0, 3)),
            'waktu_buka' => '2026-11-02 08:00:00',
            'waktu_tutup' => '2026-11-02 10:00:00',
            'status' => 'dibuka',
        ]);

        $sesiAScheduled = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwalA->id,
            'kelas_id' => $kelasA->id,
            'dosen_id' => $dosenA->id,
            'pertemuan_ke' => 6,
            'tanggal' => '2026-11-09',
            'kode_sesi' => 'R4BAS'.strtoupper(substr($suffix, 0, 3)),
            'waktu_buka' => '2026-11-09 08:00:00',
            'waktu_tutup' => '2026-11-09 10:00:00',
            'status' => 'terjadwal',
        ]);

        $sesiACancelled = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwalA->id,
            'kelas_id' => $kelasA->id,
            'dosen_id' => $dosenA->id,
            'pertemuan_ke' => 7,
            'tanggal' => '2026-11-16',
            'kode_sesi' => 'R4BAC'.strtoupper(substr($suffix, 0, 3)),
            'waktu_buka' => '2026-11-16 08:00:00',
            'waktu_tutup' => '2026-11-16 10:00:00',
            'status' => 'dibatalkan',
        ]);

        // Sesi B (ditutup, 2026-10-13)
        $sesiB1 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwalB->id,
            'kelas_id' => $kelasB->id,
            'dosen_id' => $dosenB->id,
            'pertemuan_ke' => 1,
            'tanggal' => '2026-10-13',
            'kode_sesi' => 'R4BB1'.strtoupper(substr($suffix, 0, 3)),
            'waktu_buka' => '2026-10-13 10:00:00',
            'waktu_tutup' => '2026-10-13 11:00:00',
            'waktu_ditutup_aktual' => '2026-10-13 11:00:00',
            'status' => 'ditutup',
        ]);

        // Sesi B2 (ditutup, 2026-10-20)
        $sesiB2 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwalB->id,
            'kelas_id' => $kelasB->id,
            'dosen_id' => $dosenB->id,
            'pertemuan_ke' => 2,
            'tanggal' => '2026-10-20',
            'kode_sesi' => 'R4BB2'.strtoupper(substr($suffix, 0, 3)),
            'waktu_buka' => '2026-10-20 10:00:00',
            'waktu_tutup' => '2026-10-20 11:00:00',
            'waktu_ditutup_aktual' => '2026-10-20 11:00:00',
            'status' => 'ditutup',
        ]);

        // Data presensi Kelas A:
        // mhs1: A1=H, A2=H, A3=I, A4=S  -> 2H, 1I, 1S, 0A / 4 = 50.00%
        Presensi::query()->create([
            'sesi_presensi_id' => $sesiA1->id,
            'mahasiswa_id' => $mhs1->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => '2026-10-05 08:10:00',
        ]);
        Presensi::query()->create([
            'sesi_presensi_id' => $sesiA2->id,
            'mahasiswa_id' => $mhs1->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => '2026-10-12 08:12:00',
        ]);
        $presensiIzinMhs1 = Presensi::query()->create([
            'sesi_presensi_id' => $sesiA3->id,
            'mahasiswa_id' => $mhs1->id,
            'status' => 'I',
            'metode' => 'izin',
            'waktu_presensi' => '2026-10-19 08:05:00',
            'catatan' => 'Surat izin lomba nasional',
            'dikoreksi_oleh' => $dosenUserA->id,
            'dikoreksi_pada' => '2026-10-19 10:00:00',
        ]);
        PresensiKoreksiLog::query()->create([
            'presensi_id' => $presensiIzinMhs1->id,
            'sesi_presensi_id' => $sesiA3->id,
            'mahasiswa_id' => $mhs1->id,
            'status_sebelum' => 'A',
            'status_sesudah' => 'I',
            'metode_sebelum' => 'manual',
            'metode_sesudah' => 'izin',
            'alasan' => 'Disetujui surat lomba',
            'dikoreksi_oleh' => $dosenUserA->id,
            'dikoreksi_pada' => '2026-10-19 10:00:00',
        ]);
        Presensi::query()->create([
            'sesi_presensi_id' => $sesiA4->id,
            'mahasiswa_id' => $mhs1->id,
            'status' => 'S',
            'metode' => 'izin',
            'waktu_presensi' => '2026-10-26 08:05:00',
        ]);

        // mhs2: A1=H, A2=H, A3=H, A4=(tidak ada record -> tampil Alfa otomatis) -> 3H, 0I, 0S, 1A / 4 = 75.00%
        Presensi::query()->create([
            'sesi_presensi_id' => $sesiA1->id,
            'mahasiswa_id' => $mhs2->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => '2026-10-05 08:11:00',
        ]);
        Presensi::query()->create([
            'sesi_presensi_id' => $sesiA2->id,
            'mahasiswa_id' => $mhs2->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => '2026-10-12 08:14:00',
        ]);
        Presensi::query()->create([
            'sesi_presensi_id' => $sesiA3->id,
            'mahasiswa_id' => $mhs2->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => '2026-10-19 08:15:00',
        ]);
        Presensi::query()->create([
            'sesi_presensi_id' => $sesiA4->id,
            'mahasiswa_id' => $mhs2->id,
            'status' => 'A',
            'metode' => 'manual',
        ]);

        // mhsLate: hanya wajib A3 & A4 (daftar 15 Okt). A3=H, A4=A -> 1H, 0I, 0S, 1A / 2 = 50.00%
        Presensi::query()->create([
            'sesi_presensi_id' => $sesiA3->id,
            'mahasiswa_id' => $mhsLate->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => '2026-10-19 08:20:00',
        ]);
        // Tidak ada record presensi pada A4 untuk menguji tampilan Alfa otomatis setelah sesi ditutup.

        // Sesi masih dibuka: mhs1 Hadir tidak boleh mempengaruhi rekap/persentase
        Presensi::query()->create([
            'sesi_presensi_id' => $sesiAOpen->id,
            'mahasiswa_id' => $mhs1->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => '2026-11-02 08:05:00',
        ]);

        // Data presensi Kelas B:
        // mhsB: B1=H, B2=I -> 1H, 1I, 0S, 0A / 2 = 50.00%
        Presensi::query()->create([
            'sesi_presensi_id' => $sesiB1->id,
            'mahasiswa_id' => $mhsB->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => '2026-10-13 10:05:00',
        ]);
        Presensi::query()->create([
            'sesi_presensi_id' => $sesiB2->id,
            'mahasiswa_id' => $mhsB->id,
            'status' => 'I',
            'metode' => 'izin',
            'waktu_presensi' => '2026-10-20 10:05:00',
        ]);

        return compact(
            'admin',
            'dosenUserA',
            'dosenUserB',
            'mhsUser1',
            'mhsUser2',
            'mhsUser3',
            'mhsUser4',
            'prodiA',
            'prodiB',
            'kelasA',
            'kelasB',
            'dosenA',
            'dosenB',
            'mkA',
            'mkB',
            'kmkA',
            'kmkB',
            'jadwalA',
            'jadwalB',
            'mhs1',
            'mhs2',
            'mhsLate',
            'mhsB',
            'sesiA1',
            'sesiA2',
            'sesiA3',
            'sesiA4',
            'sesiAOpen',
            'sesiAScheduled',
            'sesiACancelled',
            'sesiB1',
            'sesiB2'
        );
    }

    // --- A. Daftar Kehadiran Dosen (Tests 1-8) ---

    public function test_dosen_can_view_owned_session_attendance_and_cannot_access_other_dosen_session(): void
    {
        $fx = $this->makeMultiProdiFixture('a1');

        // Dosen A dapat membuka daftar sesi & detail kehadiran sesi miliknya
        $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.kehadiran.index'))
            ->assertOk()
            ->assertSee($fx['mkA']->nama)
            ->assertDontSee($fx['mkB']->nama);

        $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.sesi.kehadiran', $fx['sesiA3']))
            ->assertOk()
            ->assertSee($fx['mhs1']->nim)
            ->assertSee($fx['mhs1']->nama_lengkap)
            ->assertSee($fx['mkA']->nama)
            ->assertSee($fx['kelasA']->nama)
            ->assertSee('Disetujui surat lomba');

        // Dosen B ditolak 403 saat membuka sesi milik Dosen A
        $this->actingAs($fx['dosenUserB'])
            ->get(route('dosen.sesi.kehadiran', $fx['sesiA3']))
            ->assertForbidden();

        // Dosen B ditolak 403 saat memfilter kelas/mata kuliah milik Dosen A
        $this->actingAs($fx['dosenUserB'])
            ->get(route('dosen.kehadiran.index', ['kelas_id' => $fx['kelasA']->id]))
            ->assertForbidden();

        $this->actingAs($fx['dosenUserB'])
            ->get(route('dosen.kehadiran.index', ['mata_kuliah_id' => $fx['mkA']->id]))
            ->assertForbidden();

        // Mahasiswa ditolak 403 pada seluruh rute laporan Admin & Dosen
        $this->actingAs($fx['mhsUser1'])
            ->get(route('dosen.kehadiran.index'))
            ->assertForbidden();
        $this->actingAs($fx['mhsUser1'])
            ->get(route('dosen.sesi.kehadiran', $fx['sesiA3']))
            ->assertForbidden();
    }

    public function test_session_attendance_excludes_non_obliged_students_and_marks_absent_as_alfa_after_closed(): void
    {
        $fx = $this->makeMultiProdiFixture('a2');

        // Sesi A1 (5 Okt) sebelum mhsLate terdaftar (15 Okt) & sebelum mhsB (kelas lain)
        $respA1 = $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.sesi.kehadiran', $fx['sesiA1']))
            ->assertOk();
        $respA1->assertSee($fx['mhs1']->nama_lengkap);
        $respA1->assertSee($fx['mhs2']->nama_lengkap);
        $respA1->assertDontSee($fx['mhsLate']->nama_lengkap);
        $respA1->assertDontSee($fx['mhsB']->nama_lengkap);

        // Sesi A4 (26 Okt, ditutup): mhsLate tidak punya record presensi -> otomatis tampil Alfa
        $respA4 = $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.sesi.kehadiran', ['sesi' => $fx['sesiA4']->id, 'status' => 'A']))
            ->assertOk();
        $respA4->assertSee($fx['mhsLate']->nama_lengkap);
        $respA4->assertSee($fx['mhs2']->nama_lengkap);
        $respA4->assertSee('Alfa');
        $respA4->assertDontSee($fx['mhs1']->nama_lengkap); // mhs1 berstatus Sakit pada A4
    }

    public function test_session_attendance_search_by_nim_name_and_filter_by_status(): void
    {
        $fx = $this->makeMultiProdiFixture('a3');

        // Cari berdasarkan NIM
        $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.sesi.kehadiran', ['sesi' => $fx['sesiA3']->id, 'q' => $fx['mhs1']->nim]))
            ->assertOk()
            ->assertSee($fx['mhs1']->nama_lengkap)
            ->assertDontSee($fx['mhs2']->nama_lengkap)
            ->assertDontSee($fx['mhsLate']->nama_lengkap);

        // Cari berdasarkan nama
        $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.sesi.kehadiran', ['sesi' => $fx['sesiA3']->id, 'q' => 'Citra Lestari']))
            ->assertOk()
            ->assertSee($fx['mhs2']->nama_lengkap)
            ->assertDontSee($fx['mhs1']->nama_lengkap);

        // Filter status H, I, S, A
        $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.sesi.kehadiran', ['sesi' => $fx['sesiA3']->id, 'status' => 'H']))
            ->assertOk()
            ->assertSee($fx['mhs2']->nama_lengkap)
            ->assertSee($fx['mhsLate']->nama_lengkap)
            ->assertDontSee($fx['mhs1']->nama_lengkap);

        $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.sesi.kehadiran', ['sesi' => $fx['sesiA3']->id, 'status' => 'I']))
            ->assertOk()
            ->assertSee($fx['mhs1']->nama_lengkap)
            ->assertDontSee($fx['mhs2']->nama_lengkap);

        $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.sesi.kehadiran', ['sesi' => $fx['sesiA4']->id, 'status' => 'S']))
            ->assertOk()
            ->assertSee($fx['mhs1']->nama_lengkap)
            ->assertDontSee($fx['mhs2']->nama_lengkap);

        $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.sesi.kehadiran', ['sesi' => $fx['sesiA4']->id, 'status' => 'A']))
            ->assertOk()
            ->assertSee($fx['mhs2']->nama_lengkap)
            ->assertSee($fx['mhsLate']->nama_lengkap)
            ->assertDontSee($fx['mhs1']->nama_lengkap);
    }

    public function test_session_attendance_pagination_splits_more_than_15_students(): void
    {
        $fx = $this->makeMultiProdiFixture('a4');

        // Tambah 15 mahasiswa lagi sehingga total peserta wajib sesi A4 = 18 orang
        for ($i = 10; $i <= 24; $i++) {
            $u = $this->makeUser("pg_{$i}_a4", User::ROLE_MAHASISWA);
            $m = Mahasiswa::query()->create([
                'user_id' => $u->id,
                'program_studi_id' => $fx['prodiA']->id,
                'kelas_id' => $fx['kelasA']->id,
                'nim' => '24099'.$i,
                'nama_lengkap' => 'Peserta Pagi '.$i,
                'angkatan' => 2024,
                'semester' => 5,
                'status' => 'aktif',
            ]);
            PesertaKelas::query()->create([
                'kelas_mata_kuliah_id' => $fx['kmkA']->id,
                'mahasiswa_id' => $m->id,
                'status' => 'aktif',
                'tanggal_daftar' => '2026-09-01',
                'waktu_daftar' => '2026-09-01 08:00:00',
            ]);
        }

        $page1 = $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.sesi.kehadiran', $fx['sesiA4']))
            ->assertOk();
        $rows1 = $page1->viewData('rows');
        $this->assertSame(18, $rows1->total());
        $this->assertSame(15, $rows1->count());

        $page2 = $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.sesi.kehadiran', ['sesi' => $fx['sesiA4']->id, 'page' => 2]))
            ->assertOk();
        $rows2 = $page2->viewData('rows');
        $this->assertSame(18, $rows2->total());
        $this->assertSame(3, $rows2->count());
    }

    // --- B. Rekap Presensi Dosen (Tests 9-15) ---

    public function test_dosen_recap_enforces_ownership_and_matches_calculation_service(): void
    {
        $fx = $this->makeMultiProdiFixture('b1');
        $calc = app(AttendanceCalculationService::class);

        $resp = $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.rekap.index'))
            ->assertOk()
            ->assertSee($fx['mhs1']->nama_lengkap)
            ->assertSee($fx['mhs2']->nama_lengkap)
            ->assertSee($fx['mhsLate']->nama_lengkap)
            ->assertDontSee($fx['mhsB']->nama_lengkap);

        $rows = collect($resp->viewData('rows')->items())->keyBy('mahasiswa_id');

        // Bandingkan tiap mahasiswa dengan AttendanceCalculationService (sesi dibuka/terjadwal/dibatalkan & pra-daftar dikecualikan)
        foreach ([$fx['mhs1'], $fx['mhs2'], $fx['mhsLate']] as $mhs) {
            $expected = $calc->calculateForMahasiswa($mhs, $fx['kmkA']->id);
            $actual = $rows->get($mhs->id);

            $this->assertNotNull($actual);
            $this->assertSame($expected['H'], $actual['H']);
            $this->assertSame($expected['I'], $actual['I']);
            $this->assertSame($expected['S'], $actual['S']);
            $this->assertSame($expected['A'], $actual['A']);
            $this->assertSame($expected['total_sesi_ditutup'], $actual['total_sesi_ditutup']);
            $this->assertSame($expected['persentase'], $actual['persentase']);
        }

        // Verifikasi angka eksplisit: mhs1=2H/1I/1S/0A/4 (50%), mhs2=3H/0I/0S/1A/4 (75%), mhsLate (Dina Pindahan)=1H/0I/0S/1A/2 (sesi A4 tanpa record dihitung Alfa)
        $this->assertSame(4, $rows[$fx['mhs1']->id]['total_sesi_ditutup']);
        $this->assertSame(50.0, $rows[$fx['mhs1']->id]['persentase']);
        $this->assertSame(4, $rows[$fx['mhs2']->id]['total_sesi_ditutup']);
        $this->assertSame(75.0, $rows[$fx['mhs2']->id]['persentase']);
        // Sesi sebelum 15 Okt tidak masuk kewajiban mhsLate; sesi A4 tanpa catatan dihitung sebagai 1 Alfa
        $this->assertSame(2, $rows[$fx['mhsLate']->id]['total_sesi_ditutup']);
        $this->assertSame(1, $rows[$fx['mhsLate']->id]['H']);
        $this->assertSame(0, $rows[$fx['mhsLate']->id]['I']);
        $this->assertSame(0, $rows[$fx['mhsLate']->id]['S']);
        $this->assertSame(1, $rows[$fx['mhsLate']->id]['A']);
        $this->assertSame(
            $rows[$fx['mhsLate']->id]['total_sesi_ditutup'],
            $rows[$fx['mhsLate']->id]['H'] + $rows[$fx['mhsLate']->id]['I'] + $rows[$fx['mhsLate']->id]['S'] + $rows[$fx['mhsLate']->id]['A']
        );
        $this->assertSame(50.0, $rows[$fx['mhsLate']->id]['persentase']);

        // Dosen A tidak boleh mengakses kelas_id atau mata_kuliah_id milik Dosen B
        $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.rekap.index', ['kelas_id' => $fx['kelasB']->id]))
            ->assertForbidden();

        $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.rekap.index', ['mata_kuliah_id' => $fx['mkB']->id]))
            ->assertForbidden();

        // Mahasiswa tidak boleh mengakses rekap dosen
        $this->actingAs($fx['mhsUser1'])
            ->get(route('dosen.rekap.index'))
            ->assertForbidden();
    }

    public function test_dosen_recap_respects_date_range_and_excludes_non_closed_sessions(): void
    {
        $fx = $this->makeMultiProdiFixture('b2');
        $calc = app(AttendanceCalculationService::class);

        $resp = $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.rekap.index', [
                'kelas_id' => $fx['kelasA']->id,
                'mata_kuliah_id' => $fx['mkA']->id,
                'dari_tanggal' => '2026-10-01',
                'sampai_tanggal' => '2026-10-15',
            ]))
            ->assertOk();

        $rows = collect($resp->viewData('rows')->items())->keyBy('mahasiswa_id');

        // Hanya sesi A1 (5 Okt) dan A2 (12 Okt) yang masuk rentang tanggal
        $expectedMhs1 = $calc->calculateForMahasiswa($fx['mhs1'], $fx['kmkA']->id, '2026-10-01', '2026-10-15');
        $this->assertSame(2, $expectedMhs1['total_sesi_ditutup']);
        $this->assertSame(100.0, $expectedMhs1['persentase']);
        $this->assertSame($expectedMhs1['total_sesi_ditutup'], $rows[$fx['mhs1']->id]['total_sesi_ditutup']);
        $this->assertSame($expectedMhs1['persentase'], $rows[$fx['mhs1']->id]['persentase']);

        // mhsLate belum terdaftar pada 5 & 12 Okt -> total sesi wajib = 0
        $this->assertSame(0, $rows[$fx['mhsLate']->id]['total_sesi_ditutup']);
        $this->assertNull($rows[$fx['mhsLate']->id]['persentase']);
    }

    // --- C. Laporan Presensi Admin (Tests 16-23) ---

    public function test_admin_report_displays_cross_prodi_and_supports_all_filters_consistently(): void
    {
        $fx = $this->makeMultiProdiFixture('c1');
        $calc = app(AttendanceCalculationService::class);

        // 1. Admin melihat seluruh prodi dan kelas
        $allResp = $this->actingAs($fx['admin'])
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSee($fx['prodiA']->nama)
            ->assertSee($fx['prodiB']->nama)
            ->assertSee($fx['mhs1']->nama_lengkap)
            ->assertSee($fx['mhsB']->nama_lengkap);

        $allRows = collect($allResp->viewData('rows')->items())->keyBy('mahasiswa_id');
        $this->assertSame(4, $allRows->count());

        // Persentase sama dengan AttendanceCalculationService
        $expB = $calc->calculateForMahasiswa($fx['mhsB'], $fx['kmkB']->id);
        $this->assertSame($expB['persentase'], $allRows[$fx['mhsB']->id]['persentase']);
        $this->assertSame(50.0, $allRows[$fx['mhsB']->id]['persentase']);

        // 2. Filter program studi
        $this->actingAs($fx['admin'])
            ->get(route('admin.laporan.index', ['program_studi_id' => $fx['prodiB']->id]))
            ->assertOk()
            ->assertSee($fx['mhsB']->nama_lengkap)
            ->assertDontSee($fx['mhs1']->nama_lengkap);

        // 3. Filter kelas
        $this->actingAs($fx['admin'])
            ->get(route('admin.laporan.index', ['kelas_id' => $fx['kelasA']->id]))
            ->assertOk()
            ->assertSee($fx['mhs1']->nama_lengkap)
            ->assertDontSee($fx['mhsB']->nama_lengkap);

        // 4. Filter mata kuliah
        $this->actingAs($fx['admin'])
            ->get(route('admin.laporan.index', ['mata_kuliah_id' => $fx['mkB']->id]))
            ->assertOk()
            ->assertSee($fx['mhsB']->nama_lengkap)
            ->assertDontSee($fx['mhs2']->nama_lengkap);

        // 5. Filter dosen
        $this->actingAs($fx['admin'])
            ->get(route('admin.laporan.index', ['dosen_id' => $fx['dosenA']->id]))
            ->assertOk()
            ->assertSee($fx['mhs1']->nama_lengkap)
            ->assertDontSee($fx['mhsB']->nama_lengkap);

        // 6. Filter rentang tanggal
        $dateResp = $this->actingAs($fx['admin'])
            ->get(route('admin.laporan.index', [
                'dari_tanggal' => '2026-10-13',
                'sampai_tanggal' => '2026-10-20',
            ]))
            ->assertOk();
        $dateRows = collect($dateResp->viewData('rows')->items())->keyBy('mahasiswa_id');
        // Pada rentang 13-20 Okt: A hanya sesi A3 (19 Okt), B sesi B1 (13 Okt) & B2 (20 Okt)
        $this->assertSame(1, $dateRows[$fx['mhs1']->id]['total_sesi_ditutup']);
        $this->assertSame(2, $dateRows[$fx['mhsB']->id]['total_sesi_ditutup']);

        // 7. Filter gabungan
        $comboResp = $this->actingAs($fx['admin'])
            ->get(route('admin.laporan.index', [
                'program_studi_id' => $fx['prodiA']->id,
                'kelas_id' => $fx['kelasA']->id,
                'mata_kuliah_id' => $fx['mkA']->id,
                'dosen_id' => $fx['dosenA']->id,
                'dari_tanggal' => '2026-10-01',
                'sampai_tanggal' => '2026-10-15',
            ]))
            ->assertOk()
            ->assertSee($fx['mhs1']->nama_lengkap)
            ->assertDontSee($fx['mhsB']->nama_lengkap);
        $comboRows = collect($comboResp->viewData('rows')->items())->keyBy('mahasiswa_id');
        $this->assertSame(2, $comboRows[$fx['mhs1']->id]['total_sesi_ditutup']);
        $this->assertSame(100.0, $comboRows[$fx['mhs1']->id]['persentase']);

        // Mahasiswa & Dosen ditolak 403 pada laporan Admin
        $this->actingAs($fx['dosenUserA'])->get(route('admin.laporan.index'))->assertForbidden();
        $this->actingAs($fx['mhsUser1'])->get(route('admin.laporan.index'))->assertForbidden();
    }

    // --- D. Ekspor CSV & Perlindungan Formula Injection (Tests 24-32) ---

    public function test_csv_export_for_admin_and_dosen_respects_scope_filters_and_bom(): void
    {
        $fx = $this->makeMultiProdiFixture('d1');
        $today = now()->format('Y-m-d');

        // Admin export CSV dengan filter program studi A
        $adminCsvResp = $this->actingAs($fx['admin'])
            ->get(route('admin.laporan.csv', ['program_studi_id' => $fx['prodiA']->id]))
            ->assertOk();

        $this->assertStringContainsString('text/csv', (string) $adminCsvResp->headers->get('Content-Type'));
        $this->assertSame('nosniff', $adminCsvResp->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString("laporan-presensi-admin-{$today}.csv", (string) $adminCsvResp->headers->get('Content-Disposition'));

        $adminRaw = $adminCsvResp->streamedContent();
        $this->assertTrue(str_starts_with($adminRaw, "\xEF\xBB\xBF"));
        $adminRows = $this->parseCsv($adminRaw);
        $this->assertSame([
            'Program Studi',
            'Kelas',
            'Mata Kuliah',
            'Dosen Pengampu',
            'NIM',
            'Nama Mahasiswa',
            'Hadir',
            'Izin',
            'Sakit',
            'Alfa',
            'Total Sesi Wajib',
            'Persentase Kehadiran (%)',
            'Keterangan',
        ], $adminRows[0]);
        $this->assertCount(4, $adminRows); // header + 3 mahasiswa di prodi A
        $this->assertStringNotContainsString($fx['mhsB']->nim, $adminRaw);

        // Dosen export CSV miliknya sendiri
        $dosenCsvResp = $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.rekap.csv', ['kelas_id' => $fx['kelasA']->id]))
            ->assertOk();

        $this->assertStringContainsString("rekap-presensi-dosen-{$today}.csv", (string) $dosenCsvResp->headers->get('Content-Disposition'));
        $dosenRaw = $dosenCsvResp->streamedContent();
        $this->assertTrue(str_starts_with($dosenRaw, "\xEF\xBB\xBF"));
        $dosenRows = $this->parseCsv($dosenRaw);
        $this->assertSame([
            'Kelas',
            'Mata Kuliah',
            'NIM',
            'Nama Mahasiswa',
            'Hadir',
            'Izin',
            'Sakit',
            'Alfa',
            'Total Sesi Wajib',
            'Persentase Kehadiran (%)',
            'Keterangan',
        ], $dosenRows[0]);
        $this->assertCount(4, $dosenRows);

        // Dosen A ditolak 403 saat mencoba export CSV kelas/MK Dosen B
        $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.rekap.csv', ['kelas_id' => $fx['kelasB']->id]))
            ->assertForbidden();
        $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.rekap.csv', ['mata_kuliah_id' => $fx['mkB']->id]))
            ->assertForbidden();

        // Mahasiswa ditolak 403 export CSV
        $this->actingAs($fx['mhsUser1'])->get(route('admin.laporan.csv'))->assertForbidden();
        $this->actingAs($fx['mhsUser1'])->get(route('dosen.rekap.csv'))->assertForbidden();
    }

    public function test_csv_export_neutralizes_formula_injection_and_keeps_normal_values_and_numbers(): void
    {
        $fx = $this->makeMultiProdiFixture('d2');

        // Suntikkan payload formula pada seluruh kolom teks laporan
        $fx['prodiA']->update(['nama' => '@evil_prodi']);
        $fx['mkA']->update(['nama' => '-1+1']);
        $fx['dosenA']->update(['nama_lengkap' => '+cmd', 'gelar_depan' => null, 'gelar_belakang' => null]);
        $fx['mhs1']->update(['nama_lengkap' => '=SUM(A1:A2)']);

        $csvResp = $this->actingAs($fx['admin'])
            ->get(route('admin.laporan.csv', ['program_studi_id' => $fx['prodiA']->id]))
            ->assertOk();

        $rows = $this->parseCsv($csvResp->streamedContent());
        $mhs1Row = collect($rows)->first(fn (array $r) => ($r[4] ?? null) === $fx['mhs1']->nim);
        $this->assertNotNull($mhs1Row);

        // Sel berbahaya diawali '=' '+' '-' '@' harus diberi awalan tanda kutip tunggal
        $this->assertSame("'@evil_prodi", $mhs1Row[0]);
        $this->assertSame($fx['kelasA']->nama, $mhs1Row[1]); // teks normal tetap utuh
        $this->assertSame("'-1+1", $mhs1Row[2]);
        $this->assertSame("'+cmd", $mhs1Row[3]);
        $this->assertSame("'=SUM(A1:A2)", $mhs1Row[5]);

        // Kolom numerik tetap berupa angka murni tanpa awalan tanda kutip
        $this->assertSame('2', $mhs1Row[6]);  // H
        $this->assertSame('1', $mhs1Row[7]);  // I
        $this->assertSame('1', $mhs1Row[8]);  // S
        $this->assertSame('0', $mhs1Row[9]);  // A
        $this->assertSame('4', $mhs1Row[10]); // total_sesi_ditutup
        $this->assertSame('50.00', $mhs1Row[11]);

        // Uji langsung helper sanitizeCsvCell untuk karakter spasi/kontrol sebelum operator formula
        $service = app(AttendanceReportService::class);
        $this->assertSame("' =HYPERLINK(\"http://x\")", $service->sanitizeCsvCell(' =HYPERLINK("http://x")'));
        $this->assertSame("'\t@SUM(1,2)", $service->sanitizeCsvCell("\t@SUM(1,2)"));
        $this->assertSame(12, $service->sanitizeCsvCell(12));
        $this->assertSame(75.5, $service->sanitizeCsvCell(75.5));
        $this->assertSame('Teks Biasa', $service->sanitizeCsvCell('Teks Biasa'));
    }

    // --- E. Halaman Siap Cetak Browser (Tests 33-36) ---

    public function test_print_views_for_admin_and_dosen_match_filters_and_authorization(): void
    {
        $fx = $this->makeMultiProdiFixture('e1');

        // Admin cetak laporan dengan filter rentang tanggal & program studi
        $adminPrint = $this->actingAs($fx['admin'])
            ->get(route('admin.laporan.print', [
                'program_studi_id' => $fx['prodiA']->id,
                'dari_tanggal' => '2026-10-01',
                'sampai_tanggal' => '2026-10-15',
            ]))
            ->assertOk()
            ->assertSee('ujmk-print-sheet')
            ->assertSee('ujmk-no-print')
            ->assertSee('window.print()')
            ->assertSee($fx['mhs1']->nama_lengkap)
            ->assertSee('100.00%')
            ->assertDontSee($fx['mhsB']->nama_lengkap);

        $this->assertSame(100.0, $adminPrint->viewData('summary')['persentase']);

        // Dosen A cetak rekap miliknya sendiri
        $dosenPrint = $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.rekap.print', [
                'kelas_id' => $fx['kelasA']->id,
                'mata_kuliah_id' => $fx['mkA']->id,
            ]))
            ->assertOk()
            ->assertSee('ujmk-print-sheet')
            ->assertSee('window.print()')
            ->assertSee($fx['mhs1']->nama_lengkap)
            ->assertSee('50.00%')
            ->assertSee('75.00%')
            ->assertDontSee($fx['mhsB']->nama_lengkap);

        $dosenScreen = $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.rekap.index', [
                'kelas_id' => $fx['kelasA']->id,
                'mata_kuliah_id' => $fx['mkA']->id,
            ]))
            ->assertOk();

        $this->assertSame(
            $dosenScreen->viewData('summary')['persentase'],
            $dosenPrint->viewData('summary')['persentase']
        );

        // Dosen A ditolak 403 mencetak rekap kelas milik Dosen B
        $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.rekap.print', ['kelas_id' => $fx['kelasB']->id]))
            ->assertForbidden();

        // Mahasiswa ditolak 403 membuka halaman cetak Admin/Dosen
        $this->actingAs($fx['mhsUser1'])->get(route('admin.laporan.print'))->assertForbidden();
        $this->actingAs($fx['mhsUser1'])->get(route('dosen.rekap.print'))->assertForbidden();
    }

    // --- F. Tambahan Ketentuan Tahap 4B (Rules 1-6) ---

    public function test_csv_and_print_include_all_filtered_rows_not_just_current_page(): void
    {
        $fx = $this->makeMultiProdiFixture('f1');

        // Tambah 19 mahasiswa lagi di kelas A -> total kelas A = 22 mahasiswa, total semua = 23 mahasiswa
        for ($i = 10; $i <= 28; $i++) {
            $u = $this->makeUser("all_{$i}_f1", User::ROLE_MAHASISWA);
            $m = Mahasiswa::query()->create([
                'user_id' => $u->id,
                'program_studi_id' => $fx['prodiA']->id,
                'kelas_id' => $fx['kelasA']->id,
                'nim' => '24150'.$i,
                'nama_lengkap' => 'Peserta Penuh '.$i,
                'angkatan' => 2024,
                'semester' => 5,
                'status' => 'aktif',
            ]);
            PesertaKelas::query()->create([
                'kelas_mata_kuliah_id' => $fx['kmkA']->id,
                'mahasiswa_id' => $m->id,
                'status' => 'aktif',
                'tanggal_daftar' => '2026-09-01',
                'waktu_daftar' => '2026-09-01 08:00:00',
            ]);
        }

        // Layar Admin ter-paginate 20 baris per halaman
        $adminScreen1 = $this->actingAs($fx['admin'])->get(route('admin.laporan.index'))->assertOk();
        $this->assertSame(23, $adminScreen1->viewData('rows')->total());
        $this->assertSame(20, $adminScreen1->viewData('rows')->count());

        // Ekspor CSV & Cetak Admin meski diberi ?page=2 tetap memuat SELURUH 23 baris
        $adminCsv = $this->actingAs($fx['admin'])
            ->get(route('admin.laporan.csv', ['page' => 2]))
            ->assertOk();
        $adminCsvRows = $this->parseCsv($adminCsv->streamedContent());
        $this->assertCount(24, $adminCsvRows); // 1 header + 23 baris

        $adminPrint = $this->actingAs($fx['admin'])
            ->get(route('admin.laporan.print', ['page' => 2]))
            ->assertOk();
        $this->assertCount(23, $adminPrint->viewData('rows'));

        // Layar Dosen ter-paginate 15 baris per halaman
        $dosenScreen1 = $this->actingAs($fx['dosenUserA'])->get(route('dosen.rekap.index'))->assertOk();
        $this->assertSame(22, $dosenScreen1->viewData('rows')->total());
        $this->assertSame(15, $dosenScreen1->viewData('rows')->count());

        // Ekspor CSV & Cetak Dosen meski diberi ?page=2 tetap memuat SELURUH 22 baris
        $dosenCsv = $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.rekap.csv', ['page' => 2]))
            ->assertOk();
        $dosenCsvRows = $this->parseCsv($dosenCsv->streamedContent());
        $this->assertCount(23, $dosenCsvRows); // 1 header + 22 baris

        $dosenPrint = $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.rekap.print', ['page' => 2]))
            ->assertOk();
        $this->assertCount(22, $dosenPrint->viewData('rows'));
    }

    public function test_open_session_shows_belum_presensi_instead_of_alfa(): void
    {
        $fx = $this->makeMultiProdiFixture('f2');

        // sesiAOpen masih dibuka: mhs1 sudah Hadir, mhs2 & mhsLate belum presensi
        $resp = $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.sesi.kehadiran', ['sesi' => $fx['sesiAOpen']->id, 'status' => 'belum']))
            ->assertOk()
            ->assertSee($fx['mhs2']->nama_lengkap)
            ->assertSee($fx['mhsLate']->nama_lengkap)
            ->assertSee('Belum presensi')
            ->assertDontSee($fx['mhs1']->nama_lengkap);

        $rows = collect($resp->viewData('rows')->items());
        $this->assertCount(2, $rows);
        foreach ($rows as $row) {
            $this->assertNull($row['status']);
            $this->assertSame('Belum presensi', $row['status_label']);
        }

        $ringkasan = $resp->viewData('ringkasan');
        $this->assertSame(1, $ringkasan['H']);
        $this->assertSame(0, $ringkasan['A']);
        $this->assertSame(2, $ringkasan['belum']);
    }

    public function test_keluar_participants_and_inactive_assignments_with_history_remain_visible_with_labels(): void
    {
        $fx = $this->makeMultiProdiFixture('f3');

        // mhs1 diubah status menjadi keluar, namun sudah punya riwayat presensi H/I/S pada A1..A4
        PesertaKelas::query()
            ->where('kelas_mata_kuliah_id', $fx['kmkA']->id)
            ->where('mahasiswa_id', $fx['mhs1']->id)
            ->update(['status' => 'keluar']);

        // Penugasan B dinonaktifkan, namun sudah punya sesi ditutup B1 & B2
        $fx['kmkB']->update(['is_active' => false]);

        // Laporan Admin menampilkan keduanya beserta label jelas
        $this->actingAs($fx['admin'])
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSee($fx['mhs1']->nama_lengkap)
            ->assertSee('Peserta keluar')
            ->assertSee($fx['mkB']->nama)
            ->assertSee('Penugasan nonaktif');

        // Halaman cetak Admin juga memuat label jelas
        $this->actingAs($fx['admin'])
            ->get(route('admin.laporan.print'))
            ->assertOk()
            ->assertSee('Peserta keluar')
            ->assertSee('Penugasan nonaktif');

        // CSV Admin memuat keterangan jelas pada kolom Keterangan
        $adminCsv = $this->actingAs($fx['admin'])->get(route('admin.laporan.csv'))->assertOk();
        $adminRows = collect($this->parseCsv($adminCsv->streamedContent()));
        $mhs1Csv = $adminRows->first(fn (array $r) => ($r[4] ?? null) === $fx['mhs1']->nim);
        $mhsBCsv = $adminRows->first(fn (array $r) => ($r[4] ?? null) === $fx['mhsB']->nim);
        $this->assertSame('Peserta keluar', $mhs1Csv[12]);
        $this->assertSame('Penugasan nonaktif', $mhsBCsv[12]);

        // Rekap Dosen A menampilkan mhs1 keluar, dan Dosen B tetap menampilkan penugasan nonaktifnya yang punya riwayat
        $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.rekap.index'))
            ->assertOk()
            ->assertSee($fx['mhs1']->nama_lengkap)
            ->assertSee('Peserta keluar');

        $this->actingAs($fx['dosenUserB'])
            ->get(route('dosen.rekap.index'))
            ->assertOk()
            ->assertSee($fx['mkB']->nama)
            ->assertSee('Penugasan nonaktif');
    }

    public function test_csv_exports_empty_percentage_cell_when_no_obliged_sessions_exist(): void
    {
        $fx = $this->makeMultiProdiFixture('f4');

        // Pada rentang 1-15 Okt, mhsLate belum terdaftar -> total_sesi_ditutup = 0, persentase = null
        $adminCsv = $this->actingAs($fx['admin'])
            ->get(route('admin.laporan.csv', [
                'program_studi_id' => $fx['prodiA']->id,
                'dari_tanggal' => '2026-10-01',
                'sampai_tanggal' => '2026-10-15',
            ]))
            ->assertOk();

        $adminRows = collect($this->parseCsv($adminCsv->streamedContent()));
        $lateAdminRow = $adminRows->first(fn (array $r) => ($r[4] ?? null) === $fx['mhsLate']->nim);
        $this->assertNotNull($lateAdminRow);
        $this->assertSame('0', $lateAdminRow[10]);
        $this->assertSame('', $lateAdminRow[11]); // sel kosong, bukan "-" atau "'-"

        $dosenCsv = $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.rekap.csv', [
                'kelas_id' => $fx['kelasA']->id,
                'dari_tanggal' => '2026-10-01',
                'sampai_tanggal' => '2026-10-15',
            ]))
            ->assertOk();

        $dosenRows = collect($this->parseCsv($dosenCsv->streamedContent()));
        $lateDosenRow = $dosenRows->first(fn (array $r) => ($r[2] ?? null) === $fx['mhsLate']->nim);
        $this->assertNotNull($lateDosenRow);
        $this->assertSame('0', $lateDosenRow[8]);
        $this->assertSame('', $lateDosenRow[9]);
    }

    public function test_navigation_menus_point_directly_to_new_stage4b_routes_on_desktop_and_mobile(): void
    {
        $fx = $this->makeMultiProdiFixture('f5');

        $adminHtml = $this->actingAs($fx['admin'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString(route('admin.laporan.index'), $adminHtml);
        $this->assertStringNotContainsString('/admin/modul/laporan', $adminHtml);

        $dosenHtml = $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.dashboard'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString(route('dosen.kehadiran.index'), $dosenHtml);
        $this->assertStringContainsString(route('dosen.rekap.index'), $dosenHtml);
        $this->assertStringNotContainsString('/dosen/modul/kehadiran', $dosenHtml);
        $this->assertStringNotContainsString('/dosen/modul/rekap', $dosenHtml);
    }
}
