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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Stage3AttendanceCalculationTest extends TestCase
{
    use RefreshDatabase;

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

    private function makeFixture(): array
    {
        $dosenUser = $this->makeUser('dsn_calc', User::ROLE_DOSEN);
        $oldMhsUser = $this->makeUser('mhs_old', User::ROLE_MAHASISWA);
        $newMhsUser = $this->makeUser('mhs_new', User::ROLE_MAHASISWA);

        $prodi = ProgramStudi::query()->create([
            'kode' => 'TI',
            'nama' => 'Teknik Informatika',
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        $kelas = Kelas::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'TI-24-A',
            'nama' => 'TI 24 A',
            'angkatan' => 2024,
            'semester_aktif' => 5,
            'tahun_ajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $dosen = Dosen::query()->create([
            'user_id' => $dosenUser->id,
            'program_studi_id' => $prodi->id,
            'nidn' => '0801018501',
            'nama_lengkap' => 'Dosen Calc',
            'status' => 'aktif',
        ]);

        $oldMhs = Mahasiswa::query()->create([
            'user_id' => $oldMhsUser->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelas->id,
            'nim' => '24TI101',
            'nama_lengkap' => 'Peserta Lama',
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $newMhs = Mahasiswa::query()->create([
            'user_id' => $newMhsUser->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelas->id,
            'nim' => '24TI102',
            'nama_lengkap' => 'Peserta Baru',
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mk = MataKuliah::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'CALC01',
            'nama' => 'Algoritma Lanjut',
            'sks' => 3,
            'semester_rekomendasi' => 5,
            'is_active' => true,
        ]);

        $kmk = KelasMataKuliah::query()->create([
            'kelas_id' => $kelas->id,
            'mata_kuliah_id' => $mk->id,
            'dosen_id' => $dosen->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $jadwal = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmk->id,
            'hari' => 'Rabu',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.101',
            'is_active' => true,
        ]);

        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $kmk->id,
            'mahasiswa_id' => $oldMhs->id,
            'status' => 'aktif',
            'tanggal_daftar' => now()->subDays(30)->toDateString(),
            'waktu_daftar' => now()->subDays(30),
        ]);

        return compact('dosenUser', 'oldMhsUser', 'newMhsUser', 'dosen', 'oldMhs', 'newMhs', 'mk', 'kmk', 'jadwal');
    }

    private function createClosedSession(array $fx, int $pertemuan, int $daysAgo, string $status = 'ditutup'): SesiPresensi
    {
        $buka = now()->subDays($daysAgo)->setTime(8, 0);

        return SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $fx['jadwal']->id,
            'kelas_id' => $fx['kmk']->kelas_id,
            'dosen_id' => $fx['dosen']->id,
            'pertemuan_ke' => $pertemuan,
            'tanggal' => $buka->toDateString(),
            'kode_sesi' => 'CL'.$pertemuan.'S'.substr((string) $daysAgo, 0, 2),
            'waktu_buka' => $buka,
            'waktu_tutup' => $buka->copy()->addMinutes(60),
            'waktu_ditutup_aktual' => $status === 'ditutup' ? $buka->copy()->addMinutes(60) : null,
            'status' => $status,
        ]);
    }

    public function test_new_participant_is_not_marked_alfa_before_enrollment_and_old_participant_keeps_history(): void
    {
        $fx = $this->makeFixture();
        $sesiService = app(SesiPresensiService::class);
        $calc = app(AttendanceCalculationService::class);

        // Sesi 1 berlangsung 10 hari lalu (sudah ditutup)
        $sesi1 = $this->createClosedSession($fx, 1, 10);
        Presensi::query()->create([
            'sesi_presensi_id' => $sesi1->id,
            'mahasiswa_id' => $fx['oldMhs']->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => $sesi1->waktu_buka->copy()->addMinutes(5),
        ]);

        // Daftarkan peserta baru 3 hari lalu (SETELAH sesi 1)
        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $fx['kmk']->id,
            'mahasiswa_id' => $fx['newMhs']->id,
            'status' => 'aktif',
            'tanggal_daftar' => now()->subDays(3)->toDateString(),
            'waktu_daftar' => now()->subDays(3),
        ]);

        // Sesi 2 berlangsung 2 hari lalu (setelah peserta baru terdaftar) — sedang dibuka lalu ditutup otomatis
        $sesi2 = $this->createClosedSession($fx, 2, 2, 'dibuka');
        $sesiService->closeSession($sesi2, $fx['dosenUser'], false);

        // Peserta baru TIDAK punya catatan Alfa di sesi 1, tetapi DAPAT Alfa di sesi 2
        $this->assertDatabaseMissing('presensi', [
            'sesi_presensi_id' => $sesi1->id,
            'mahasiswa_id' => $fx['newMhs']->id,
        ]);
        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $sesi2->id,
            'mahasiswa_id' => $fx['newMhs']->id,
            'status' => 'A',
        ]);

        // Peserta lama tetap memiliki riwayat sesi 1 (H) dan sesi 2 (A) -> 1/2 = 50.00%
        $statOld = $calc->calculateForMahasiswa($fx['oldMhs'], $fx['kmk']->id);
        $this->assertSame(2, $statOld['total_sesi_ditutup']);
        $this->assertSame(1, $statOld['H']);
        $this->assertSame(1, $statOld['A']);
        $this->assertSame('50.00%', $statOld['persentase_formatted']);

        // Peserta baru hanya punya kewajiban 1 sesi (sesi 2) -> 0/1 = 0.00%
        $statNew = $calc->calculateForMahasiswa($fx['newMhs'], $fx['kmk']->id);
        $this->assertSame(1, $statNew['total_sesi_ditutup']);
        $this->assertSame(0, $statNew['H']);
        $this->assertSame(1, $statNew['A']);
        $this->assertSame('0.00%', $statNew['persentase_formatted']);
    }

    public function test_only_hadir_counts_as_attendance_and_only_closed_sessions_enter_denominator(): void
    {
        $fx = $this->makeFixture();
        $calc = app(AttendanceCalculationService::class);

        $s1 = $this->createClosedSession($fx, 1, 20, 'ditutup');
        $s2 = $this->createClosedSession($fx, 2, 18, 'ditutup');
        $s3 = $this->createClosedSession($fx, 3, 16, 'ditutup');
        $s4 = $this->createClosedSession($fx, 4, 14, 'ditutup');

        // Sesi non-ditutup tidak boleh masuk penyebut
        $this->createClosedSession($fx, 5, 12, 'terjadwal');
        $this->createClosedSession($fx, 6, 10, 'dibuka');
        $this->createClosedSession($fx, 7, 8, 'dibatalkan');

        Presensi::query()->create(['sesi_presensi_id' => $s1->id, 'mahasiswa_id' => $fx['oldMhs']->id, 'status' => 'H', 'metode' => 'kode']);
        Presensi::query()->create(['sesi_presensi_id' => $s2->id, 'mahasiswa_id' => $fx['oldMhs']->id, 'status' => 'I', 'metode' => 'manual']);
        Presensi::query()->create(['sesi_presensi_id' => $s3->id, 'mahasiswa_id' => $fx['oldMhs']->id, 'status' => 'S', 'metode' => 'manual']);
        Presensi::query()->create(['sesi_presensi_id' => $s4->id, 'mahasiswa_id' => $fx['oldMhs']->id, 'status' => 'A', 'metode' => 'manual']);

        $stat = $calc->calculateForMahasiswa($fx['oldMhs'], $fx['kmk']->id);

        $this->assertSame(4, $stat['total_sesi_ditutup']);
        $this->assertSame(1, $stat['H']);
        $this->assertSame(1, $stat['I']);
        $this->assertSame(1, $stat['S']);
        $this->assertSame(1, $stat['A']);
        $this->assertSame(25.0, $stat['persentase']);
        $this->assertSame('25.00%', $stat['persentase_formatted']);
        $this->assertFalse($stat['memenuhi_batas']);
    }

    public function test_zero_eligible_closed_sessions_returns_dash_and_75_threshold_is_consistent(): void
    {
        $fx = $this->makeFixture();
        $calc = app(AttendanceCalculationService::class);

        // Belum ada sesi ditutup -> "-"
        $empty = $calc->calculateForMahasiswa($fx['oldMhs'], $fx['kmk']->id);
        $this->assertNull($empty['persentase']);
        $this->assertSame('-', $empty['persentase_formatted']);
        $this->assertNull($empty['memenuhi_batas']);

        // Dashboard dan riwayat juga menampilkan "-"
        $this->actingAs($fx['oldMhsUser'])
            ->get(route('mahasiswa.riwayat.index'))
            ->assertOk()
            ->assertSee('-');

        // 3 dari 4 Hadir = 75.00% -> memenuhi ambang batas 75%
        $sessions = [
            $this->createClosedSession($fx, 1, 10, 'ditutup'),
            $this->createClosedSession($fx, 2, 8, 'ditutup'),
            $this->createClosedSession($fx, 3, 6, 'ditutup'),
            $this->createClosedSession($fx, 4, 4, 'ditutup'),
        ];

        Presensi::query()->create(['sesi_presensi_id' => $sessions[0]->id, 'mahasiswa_id' => $fx['oldMhs']->id, 'status' => 'H', 'metode' => 'kode']);
        Presensi::query()->create(['sesi_presensi_id' => $sessions[1]->id, 'mahasiswa_id' => $fx['oldMhs']->id, 'status' => 'H', 'metode' => 'kode']);
        Presensi::query()->create(['sesi_presensi_id' => $sessions[2]->id, 'mahasiswa_id' => $fx['oldMhs']->id, 'status' => 'H', 'metode' => 'kode']);
        Presensi::query()->create(['sesi_presensi_id' => $sessions[3]->id, 'mahasiswa_id' => $fx['oldMhs']->id, 'status' => 'I', 'metode' => 'manual']);

        $atThreshold = $calc->calculateForMahasiswa($fx['oldMhs'], $fx['kmk']->id);
        $this->assertSame(75.0, $atThreshold['persentase']);
        $this->assertSame('75.00%', $atThreshold['persentase_formatted']);
        $this->assertTrue($atThreshold['memenuhi_batas']);

        // Dashboard dan Riwayat konsisten menampilkan 75.00%
        $this->actingAs($fx['oldMhsUser'])
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('75.00%');

        $this->actingAs($fx['oldMhsUser'])
            ->get(route('mahasiswa.riwayat.index'))
            ->assertOk()
            ->assertSee('75.00%')
            ->assertSee('memenuhi ambang batas minimal 75%');

        // Tambah 1 Alfa (3/5 = 60.00%) -> di bawah ambang batas 75%
        $session5 = $this->createClosedSession($fx, 5, 2, 'ditutup');
        Presensi::query()->create(['sesi_presensi_id' => $session5->id, 'mahasiswa_id' => $fx['oldMhs']->id, 'status' => 'A', 'metode' => 'manual']);

        $belowThreshold = $calc->calculateForMahasiswa($fx['oldMhs'], $fx['kmk']->id);
        $this->assertSame(60.0, $belowThreshold['persentase']);
        $this->assertSame('60.00%', $belowThreshold['persentase_formatted']);
        $this->assertFalse($belowThreshold['memenuhi_batas']);

        $this->actingAs($fx['oldMhsUser'])
            ->get(route('mahasiswa.riwayat.index'))
            ->assertOk()
            ->assertSee('60.00%')
            ->assertSee('di bawah ambang batas 75%');
    }
}
