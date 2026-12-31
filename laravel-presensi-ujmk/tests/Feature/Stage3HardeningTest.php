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
use App\Models\ProgramStudi;
use App\Models\SesiPresensi;
use App\Models\User;
use App\Services\AttendanceCalculationService;
use App\Services\SesiPresensiService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class Stage3HardeningTest extends TestCase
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
     * @return array<string, mixed>
     */
    private function makeFixture(string $suffix = 'h1'): array
    {
        $admin = $this->makeUser("adm_{$suffix}", User::ROLE_ADMIN);
        $dosenUser = $this->makeUser("dsn_{$suffix}", User::ROLE_DOSEN);
        $mhsUser1 = $this->makeUser("mhs1_{$suffix}", User::ROLE_MAHASISWA);
        $mhsUser2 = $this->makeUser("mhs2_{$suffix}", User::ROLE_MAHASISWA);

        $prodi = ProgramStudi::query()->create([
            'kode' => strtoupper(substr($suffix, 0, 6)),
            'nama' => 'Teknik Informatika '.$suffix,
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        $kelasA = Kelas::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => "TI-{$suffix}-A",
            'nama' => "TI {$suffix} A",
            'angkatan' => 2024,
            'semester_aktif' => 5,
            'tahun_ajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $kelasB = Kelas::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => "TI-{$suffix}-B",
            'nama' => "TI {$suffix} B",
            'angkatan' => 2024,
            'semester_aktif' => 5,
            'tahun_ajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $dosen = Dosen::query()->create([
            'user_id' => $dosenUser->id,
            'program_studi_id' => $prodi->id,
            'nidn' => '08'.str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT),
            'nama_lengkap' => 'Dosen Hardening '.$suffix,
            'status' => 'aktif',
        ]);

        $mhs1 = Mahasiswa::query()->create([
            'user_id' => $mhsUser1->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelasA->id,
            'nim' => '24'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT),
            'nama_lengkap' => 'Mahasiswa Satu '.$suffix,
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mhs2 = Mahasiswa::query()->create([
            'user_id' => $mhsUser2->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelasA->id,
            'nim' => '24'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT),
            'nama_lengkap' => 'Mahasiswa Dua '.$suffix,
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mkA = MataKuliah::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'MKA'.strtoupper(substr($suffix, 0, 5)),
            'nama' => 'Rekayasa Perangkat Lunak '.$suffix,
            'sks' => 3,
            'semester_rekomendasi' => 5,
            'is_active' => true,
        ]);

        $mkB = MataKuliah::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'MKB'.strtoupper(substr($suffix, 0, 5)),
            'nama' => 'Keamanan Jaringan '.$suffix,
            'sks' => 3,
            'semester_rekomendasi' => 5,
            'is_active' => true,
        ]);

        $kmkA = KelasMataKuliah::query()->create([
            'kelas_id' => $kelasA->id,
            'mata_kuliah_id' => $mkA->id,
            'dosen_id' => $dosen->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $kmkB = KelasMataKuliah::query()->create([
            'kelas_id' => $kelasB->id,
            'mata_kuliah_id' => $mkB->id,
            'dosen_id' => $dosen->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $jadwalA = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmkA->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab A1',
            'is_active' => true,
        ]);

        $jadwalB = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmkB->id,
            'hari' => 'Selasa',
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'ruangan' => 'Lab B1',
            'is_active' => true,
        ]);

        $enrolledAt = now()->subDays(30)->setTime(9, 0, 0);

        $peserta1 = PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $kmkA->id,
            'mahasiswa_id' => $mhs1->id,
            'status' => 'aktif',
            'tanggal_daftar' => $enrolledAt->toDateString(),
            'waktu_daftar' => $enrolledAt,
        ]);

        $peserta2 = PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $kmkA->id,
            'mahasiswa_id' => $mhs2->id,
            'status' => 'aktif',
            'tanggal_daftar' => $enrolledAt->toDateString(),
            'waktu_daftar' => $enrolledAt,
        ]);

        return compact(
            'admin',
            'dosenUser',
            'mhsUser1',
            'mhsUser2',
            'prodi',
            'kelasA',
            'kelasB',
            'dosen',
            'mhs1',
            'mhs2',
            'mkA',
            'mkB',
            'kmkA',
            'kmkB',
            'jadwalA',
            'jadwalB',
            'peserta1',
            'peserta2'
        );
    }

    private function addStudentToClass(array $fx, string $username, string $nim, ?Carbon $enrolledAt = null): array
    {
        $user = $this->makeUser($username, User::ROLE_MAHASISWA);
        $mhs = Mahasiswa::query()->create([
            'user_id' => $user->id,
            'program_studi_id' => $fx['prodi']->id,
            'kelas_id' => $fx['kelasA']->id,
            'nim' => $nim,
            'nama_lengkap' => 'Mahasiswa '.$username,
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $waktu = $enrolledAt ?? now()->subDays(30)->setTime(9, 0, 0);
        $peserta = PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $fx['kmkA']->id,
            'mahasiswa_id' => $mhs->id,
            'status' => 'aktif',
            'tanggal_daftar' => $waktu->toDateString(),
            'waktu_daftar' => $waktu,
        ]);

        return compact('user', 'mhs', 'peserta');
    }

    public function test_rate_limit_locks_account_after_five_wrong_attempts_and_blocks_even_valid_code(): void
    {
        RateLimiter::clear('presensi-kode:user:1');
        $fx = $this->makeFixture('rl1');
        $service = app(SesiPresensiService::class);
        $opened = $service->openSession($fx['dosen'], $fx['jadwalA'], 30);
        $validCode = $opened['kode'];

        for ($i = 1; $i <= 5; $i++) {
            $resp = $this->actingAs($fx['mhsUser1'])
                ->withServerVariables(['REMOTE_ADDR' => '10.20.30.1'])
                ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => "SALAH00{$i}"]);

            $resp->assertSessionHasErrors('kode_sesi');
            $errorMsg = session('errors')->first('kode_sesi');
            $this->assertStringNotContainsString($validCode, $errorMsg);
            $this->assertStringNotContainsString((string) $opened['sesi']->kode_sesi_hash, $errorMsg);
        }

        // Percobaan ke-6 dengan kode BENAR tetap harus ditolak selama masa pembatasan 10 menit
        $lockedResp = $this->actingAs($fx['mhsUser1'])
            ->withServerVariables(['REMOTE_ADDR' => '10.20.30.1'])
            ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => $validCode]);

        $lockedResp->assertSessionHasErrors('kode_sesi');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan kode yang salah',
            session('errors')->first('kode_sesi')
        );
        $this->assertStringNotContainsString($validCode, session('errors')->first('kode_sesi'));

        $this->assertDatabaseMissing('presensi', [
            'sesi_presensi_id' => $opened['sesi']->id,
            'mahasiswa_id' => $fx['mhs1']->id,
        ]);
    }

    public function test_rate_limit_is_per_account_and_many_accounts_on_same_campus_ip_do_not_block_each_other(): void
    {
        $fx = $this->makeFixture('rl2');
        $service = app(SesiPresensiService::class);
        $opened = $service->openSession($fx['dosen'], $fx['jadwalA'], 30);
        $validCode = $opened['kode'];
        $sharedCampusIp = '172.16.100.25';

        // 5 akun berbeda di IP Wi-Fi kampus yang sama masing-masing menghabiskan 5 percobaan salah (total 25 gagal)
        for ($acct = 1; $acct <= 5; $acct++) {
            $student = $this->addStudentToClass($fx, "wifi_mhs_{$acct}", '24WF000'.$acct);

            for ($attempt = 1; $attempt <= 5; $attempt++) {
                $this->actingAs($student['user'])
                    ->withServerVariables(['REMOTE_ADDR' => $sharedCampusIp])
                    ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => "BAD{$acct}000{$attempt}"])
                    ->assertSessionHasErrors('kode_sesi');
            }
        }

        // Akun ke-6 di IP Wi-Fi kampus yang SAMA tetap memiliki jatah penuh 5 percobaan sendiri
        $freshStudent = $this->addStudentToClass($fx, 'wifi_mhs_6', '24WF0006');
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->actingAs($freshStudent['user'])
                ->withServerVariables(['REMOTE_ADDR' => $sharedCampusIp])
                ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => "NOPE000{$attempt}"])
                ->assertSessionHasErrors('kode_sesi');
        }

        $successResp = $this->actingAs($freshStudent['user'])
            ->withServerVariables(['REMOTE_ADDR' => $sharedCampusIp])
            ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => $validCode]);

        $successResp->assertRedirect(route('mahasiswa.riwayat.index'));
        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $opened['sesi']->id,
            'mahasiswa_id' => $freshStudent['mhs']->id,
            'status' => 'H',
        ]);
    }

    public function test_valid_code_succeeds_before_limit_and_error_messages_do_not_leak_sensitive_data(): void
    {
        $fx = $this->makeFixture('rl3');
        $service = app(SesiPresensiService::class);
        $opened = $service->openSession($fx['dosen'], $fx['jadwalA'], 30);
        $validCode = $opened['kode'];

        for ($i = 1; $i <= 3; $i++) {
            $resp = $this->actingAs($fx['mhsUser2'])
                ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => "WRNG000{$i}"]);
            $resp->assertSessionHasErrors('kode_sesi');
            $msg = session('errors')->first('kode_sesi');
            $this->assertStringNotContainsString($validCode, $msg);
        }

        $this->actingAs($fx['mhsUser2'])
            ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => $validCode])
            ->assertRedirect(route('mahasiswa.riwayat.index'));

        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $opened['sesi']->id,
            'mahasiswa_id' => $fx['mhs2']->id,
            'status' => 'H',
        ]);
    }

    public function test_admin_dashboard_and_mahasiswa_detail_match_attendance_calculation_service(): void
    {
        $fx = $this->makeFixture('calc');
        $calc = app(AttendanceCalculationService::class);

        // Hapus mhs2 dari kelasA agar perhitungan kelasA fokus pada mhs1
        $fx['peserta2']->delete();

        $s1 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $fx['jadwalA']->id,
            'kelas_id' => $fx['kelasA']->id,
            'dosen_id' => $fx['dosen']->id,
            'pertemuan_ke' => 1,
            'tanggal' => now()->subDays(12)->toDateString(),
            'kode_sesi' => 'ADMC1001',
            'waktu_buka' => now()->subDays(12)->setTime(8, 0),
            'waktu_tutup' => now()->subDays(12)->setTime(9, 0),
            'waktu_ditutup_aktual' => now()->subDays(12)->setTime(9, 0),
            'status' => 'ditutup',
        ]);
        $s2 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $fx['jadwalA']->id,
            'kelas_id' => $fx['kelasA']->id,
            'dosen_id' => $fx['dosen']->id,
            'pertemuan_ke' => 2,
            'tanggal' => now()->subDays(10)->toDateString(),
            'kode_sesi' => 'ADMC1002',
            'waktu_buka' => now()->subDays(10)->setTime(8, 0),
            'waktu_tutup' => now()->subDays(10)->setTime(9, 0),
            'waktu_ditutup_aktual' => now()->subDays(10)->setTime(9, 0),
            'status' => 'ditutup',
        ]);
        $s3 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $fx['jadwalA']->id,
            'kelas_id' => $fx['kelasA']->id,
            'dosen_id' => $fx['dosen']->id,
            'pertemuan_ke' => 3,
            'tanggal' => now()->subDays(8)->toDateString(),
            'kode_sesi' => 'ADMC1003',
            'waktu_buka' => now()->subDays(8)->setTime(8, 0),
            'waktu_tutup' => now()->subDays(8)->setTime(9, 0),
            'waktu_ditutup_aktual' => now()->subDays(8)->setTime(9, 0),
            'status' => 'ditutup',
        ]);

        // Sesi sebelum pendaftaran dan sesi non-ditutup tidak boleh masuk penyebut
        SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $fx['jadwalA']->id,
            'kelas_id' => $fx['kelasA']->id,
            'dosen_id' => $fx['dosen']->id,
            'pertemuan_ke' => 4,
            'tanggal' => now()->subDays(60)->toDateString(),
            'kode_sesi' => 'ADMC1004',
            'waktu_buka' => now()->subDays(60)->setTime(8, 0),
            'waktu_tutup' => now()->subDays(60)->setTime(9, 0),
            'waktu_ditutup_aktual' => now()->subDays(60)->setTime(9, 0),
            'status' => 'ditutup',
        ]);
        SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $fx['jadwalA']->id,
            'kelas_id' => $fx['kelasA']->id,
            'dosen_id' => $fx['dosen']->id,
            'pertemuan_ke' => 5,
            'tanggal' => now()->addDay()->toDateString(),
            'kode_sesi' => 'ADMC1005',
            'waktu_buka' => now()->addDay()->setTime(8, 0),
            'waktu_tutup' => now()->addDay()->setTime(9, 0),
            'status' => 'terjadwal',
        ]);
        SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $fx['jadwalA']->id,
            'kelas_id' => $fx['kelasA']->id,
            'dosen_id' => $fx['dosen']->id,
            'pertemuan_ke' => 6,
            'tanggal' => now()->toDateString(),
            'kode_sesi' => 'ADMC1006',
            'waktu_buka' => now()->subMinutes(5),
            'waktu_tutup' => now()->addMinutes(25),
            'status' => 'dibuka',
        ]);
        SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $fx['jadwalA']->id,
            'kelas_id' => $fx['kelasA']->id,
            'dosen_id' => $fx['dosen']->id,
            'pertemuan_ke' => 7,
            'tanggal' => now()->subDays(5)->toDateString(),
            'kode_sesi' => 'ADMC1007',
            'waktu_buka' => now()->subDays(5)->setTime(8, 0),
            'waktu_tutup' => now()->subDays(5)->setTime(9, 0),
            'status' => 'dibatalkan',
        ]);

        // 1 H, 1 I, 1 S -> 1/3 = 33.33% (I & S masuk penyebut, bukan pembilang)
        Presensi::query()->create(['sesi_presensi_id' => $s1->id, 'mahasiswa_id' => $fx['mhs1']->id, 'status' => 'H', 'metode' => 'kode']);
        Presensi::query()->create(['sesi_presensi_id' => $s2->id, 'mahasiswa_id' => $fx['mhs1']->id, 'status' => 'I', 'metode' => 'manual']);
        Presensi::query()->create(['sesi_presensi_id' => $s3->id, 'mahasiswa_id' => $fx['mhs1']->id, 'status' => 'S', 'metode' => 'manual']);

        $expectedMhs = $calc->calculateForMahasiswa($fx['mhs1']);
        $expectedClassA = $calc->calculateForClass($fx['kmkA']);
        $expectedOverall = $calc->calculateOverall([$fx['kmkA'], $fx['kmkB']]);

        $this->assertSame('33.33%', $expectedMhs['persentase_formatted']);
        $this->assertSame('33.33%', $expectedClassA['persentase_formatted']);
        $this->assertSame('33.33%', $expectedOverall['persentase_formatted']);

        $this->actingAs($fx['admin'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('33.33%')
            ->assertSee('Di bawah ambang batas 75%')
            ->assertSee($fx['mkB']->nama);

        $this->actingAs($fx['admin'])
            ->get(route('admin.mahasiswa.show', $fx['mhs1']))
            ->assertOk()
            ->assertSee('1/3 hadir (33.33%)')
            ->assertSee('Di bawah 75%');
    }

    public function test_expired_sessions_close_automatically_before_calculation_on_all_required_pages(): void
    {
        $pages = [
            'dosen.dashboard',
            'mahasiswa.dashboard',
            'admin.dashboard',
            'admin.mahasiswa.show',
            'mahasiswa.riwayat.index',
        ];

        foreach ($pages as $index => $routeName) {
            $fx = $this->makeFixture("exp{$index}");

            $expired = SesiPresensi::query()->create([
                'jadwal_perkuliahan_id' => $fx['jadwalA']->id,
                'kelas_id' => $fx['kelasA']->id,
                'dosen_id' => $fx['dosen']->id,
                'pertemuan_ke' => 1,
                'tanggal' => now()->subDay()->toDateString(),
                'kode_sesi' => "EXP000{$index}",
                'waktu_buka' => now()->subHours(3),
                'waktu_tutup' => now()->subMinutes(10),
                'status' => 'dibuka',
            ]);

            $actor = match ($routeName) {
                'dosen.dashboard' => $fx['dosenUser'],
                'mahasiswa.dashboard', 'mahasiswa.riwayat.index' => $fx['mhsUser1'],
                default => $fx['admin'],
            };

            $url = $routeName === 'admin.mahasiswa.show'
                ? route($routeName, $fx['mhs1'])
                : route($routeName);

            $this->actingAs($actor)->get($url)->assertOk()->assertSee('0.00%');

            $expired->refresh();
            $this->assertSame('ditutup', $expired->status, "Sesi harus tertutup otomatis saat mengakses {$routeName}");
            $this->assertTrue((bool) $expired->ditutup_otomatis);
            $this->assertNotNull($expired->waktu_ditutup_aktual);

            $this->assertDatabaseHas('presensi', [
                'sesi_presensi_id' => $expired->id,
                'mahasiswa_id' => $fx['mhs1']->id,
                'status' => 'A',
            ]);

            // Kunjungan ulang harus idempotent (tidak membuat duplikat Alfa)
            $this->actingAs($actor)->get($url)->assertOk();
            $this->assertSame(
                1,
                Presensi::query()
                    ->where('sesi_presensi_id', $expired->id)
                    ->where('mahasiswa_id', $fx['mhs1']->id)
                    ->count()
            );
        }
    }

    public function test_admin_updating_tanggal_daftar_syncs_waktu_daftar_only_when_changed_and_keeps_presensi(): void
    {
        $fx = $this->makeFixture('tgl');

        $originalWaktu = Carbon::create(2026, 9, 1, 10, 15, 30);
        $fx['peserta1']->update([
            'tanggal_daftar' => '2026-09-01',
            'waktu_daftar' => $originalWaktu,
        ]);

        // Sesi 5 Sep 2026 (Hadir)
        $sesi = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $fx['jadwalA']->id,
            'kelas_id' => $fx['kelasA']->id,
            'dosen_id' => $fx['dosen']->id,
            'pertemuan_ke' => 1,
            'tanggal' => '2026-09-05',
            'kode_sesi' => 'TGL00001',
            'waktu_buka' => Carbon::create(2026, 9, 5, 8, 0, 0),
            'waktu_tutup' => Carbon::create(2026, 9, 5, 9, 0, 0),
            'waktu_ditutup_aktual' => Carbon::create(2026, 9, 5, 9, 0, 0),
            'status' => 'ditutup',
        ]);

        Presensi::query()->create([
            'sesi_presensi_id' => $sesi->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => Carbon::create(2026, 9, 5, 8, 5, 0),
        ]);

        // 1. Update dengan tanggal_daftar TIDAK berubah -> waktu_daftar harus tetap 2026-09-01 10:15:30
        $this->actingAs($fx['admin'])
            ->put(route('admin.peserta-kelas.update', $fx['peserta1']), [
                'kelas_mata_kuliah_id' => $fx['kmkA']->id,
                'mahasiswa_id' => $fx['mhs1']->id,
                'status' => 'aktif',
                'tanggal_daftar' => '2026-09-01',
            ])
            ->assertRedirect(route('admin.peserta-kelas.index', ['kelas_mata_kuliah_id' => $fx['kmkA']->id]));

        $fx['peserta1']->refresh();
        $this->assertSame('2026-09-01', $fx['peserta1']->tanggal_daftar->format('Y-m-d'));
        $this->assertSame('2026-09-01 10:15:30', $fx['peserta1']->waktu_daftar->format('Y-m-d H:i:s'));

        // 2. Update dengan tanggal_daftar BERUBAH menjadi 2026-09-10 -> waktu_daftar ikut berubah ke 2026-09-10 00:00:00
        $this->actingAs($fx['admin'])
            ->put(route('admin.peserta-kelas.update', $fx['peserta1']), [
                'kelas_mata_kuliah_id' => $fx['kmkA']->id,
                'mahasiswa_id' => $fx['mhs1']->id,
                'status' => 'aktif',
                'tanggal_daftar' => '2026-09-10',
            ])
            ->assertRedirect(route('admin.peserta-kelas.index', ['kelas_mata_kuliah_id' => $fx['kmkA']->id]));

        $fx['peserta1']->refresh();
        $this->assertSame('2026-09-10', $fx['peserta1']->tanggal_daftar->format('Y-m-d'));
        $this->assertSame('2026-09-10 00:00:00', $fx['peserta1']->waktu_daftar->format('Y-m-d H:i:s'));

        // Riwayat presensi lama tidak boleh terhapus atau berubah
        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $sesi->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'H',
        ]);

        // Perhitungan kehadiran langsung mencerminkan tanggal pendaftaran baru (0 sesi wajib setelah 10 Sep -> '-')
        $stat = app(AttendanceCalculationService::class)->calculateForMahasiswa($fx['mhs1'], $fx['kmkA']->id);
        $this->assertSame(0, $stat['total_sesi_ditutup']);
        $this->assertSame('-', $stat['persentase_formatted']);
    }

    public function test_student_enrolled_after_session_start_is_rejected_with_exact_message(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 12, 8, 0, 0));
        $fx = $this->makeFixture('late');
        $service = app(SesiPresensiService::class);
        $opened = $service->openSession($fx['dosen'], $fx['jadwalA'], 60);
        $validCode = $opened['kode'];

        // Daftarkan mahasiswa baru 5 menit SETELAH sesi dimulai
        $lateStudent = $this->addStudentToClass(
            $fx,
            'late_mhs',
            '24LT0001',
            Carbon::create(2026, 10, 12, 8, 5, 0)
        );

        Carbon::setTestNow(Carbon::create(2026, 10, 12, 8, 10, 0));

        // Halaman input menampilkan penanda terdaftar setelah sesi dimulai
        $this->actingAs($lateStudent['user'])
            ->get(route('mahasiswa.presensi.create'))
            ->assertOk()
            ->assertSee('Terdaftar setelah sesi dimulai');

        // Pengiriman langsung kode valid (termasuk percobaan memalsukan tanggal_daftar) wajib ditolak
        $lateResp = $this->actingAs($lateStudent['user'])
            ->post(route('mahasiswa.presensi.store'), [
                'kode_sesi' => $validCode,
                'tanggal_daftar' => '2026-09-01',
                'waktu_daftar' => '2026-09-01 00:00:00',
            ]);

        $lateResp->assertSessionHasErrors('kode_sesi');
        $this->assertSame(
            'Anda terdaftar di kelas setelah sesi presensi dimulai. Anda tidak dapat melakukan presensi pada sesi ini.',
            session('errors')->first('kode_sesi')
        );
        $this->assertDatabaseMissing('presensi', [
            'sesi_presensi_id' => $opened['sesi']->id,
            'mahasiswa_id' => $lateStudent['mhs']->id,
        ]);

        // Penolakan karena terdaftar setelah sesi dimulai tidak mengurangi jatah 5 percobaan kode salah
        $this->assertSame(
            5,
            RateLimiter::remaining("presensi-kode:user:{$lateStudent['user']->id}", 5)
        );

        // Mahasiswa lama yang terdaftar sebelum sesi dibuka tetap berhasil melakukan presensi
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => $validCode])
            ->assertRedirect(route('mahasiswa.riwayat.index'));

        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $opened['sesi']->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'H',
        ]);
    }

    public function test_dosen_can_still_open_makeup_lecture_session_outside_regular_schedule_day(): void
    {
        $fx = $this->makeFixture('mup');
        // Jadwal reguler ada di hari Senin; buka sesi kuliah pengganti pada hari Sabtu
        Carbon::setTestNow(Carbon::create(2026, 10, 17, 13, 0, 0));

        $resp = $this->actingAs($fx['dosenUser'])
            ->post(route('dosen.sesi.store'), [
                'jadwal_perkuliahan_id' => $fx['jadwalA']->id,
                'durasi_menit' => 45,
                'materi' => 'Kuliah Pengganti Pertemuan 1',
                'catatan' => 'Pengganti libur nasional',
            ]);

        $sesi = SesiPresensi::query()->where('jadwal_perkuliahan_id', $fx['jadwalA']->id)->first();
        $this->assertNotNull($sesi);
        $this->assertSame('dibuka', $sesi->status);
        $this->assertSame('Kuliah Pengganti Pertemuan 1', $sesi->materi);
        $resp->assertRedirect(route('dosen.sesi.show', $sesi));
    }
}
