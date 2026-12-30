<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JadwalPerkuliahan;
use App\Models\Kelas;
use App\Models\KelasMataKuliah;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Models\SesiPresensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminStage22BugFixTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $username, string $role = User::ROLE_ADMIN): User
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

    private function makeBaseFixture(): array
    {
        $admin = $this->makeUser('adm_s22', User::ROLE_ADMIN);
        $dosenUser = $this->makeUser('dsn_s22', User::ROLE_DOSEN);
        $mhsUser = $this->makeUser('mhs_s22', User::ROLE_MAHASISWA);

        $prodi = ProgramStudi::query()->create([
            'kode' => 'TI',
            'nama' => 'Teknik Informatika',
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        $kelasA = Kelas::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'TI-24-A',
            'nama' => 'TI 24 A',
            'angkatan' => 2024,
            'semester_aktif' => 5,
            'tahun_ajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $kelasB = Kelas::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'TI-24-B',
            'nama' => 'TI 24 B',
            'angkatan' => 2024,
            'semester_aktif' => 5,
            'tahun_ajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $dosenA = Dosen::query()->create([
            'user_id' => $dosenUser->id,
            'program_studi_id' => $prodi->id,
            'nidn' => '0801018511',
            'nama_lengkap' => 'Dosen Satu',
            'email' => 'dosen1@ujmk.ac.id',
            'status' => 'aktif',
        ]);

        $dosenB = Dosen::query()->create([
            'program_studi_id' => $prodi->id,
            'nidn' => '0802028612',
            'nama_lengkap' => 'Dosen Dua',
            'email' => 'dosen2@ujmk.ac.id',
            'status' => 'aktif',
        ]);

        $mk1 = MataKuliah::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'MK221',
            'nama' => 'Pemrograman Web',
            'sks' => 3,
            'semester_rekomendasi' => 5,
            'is_active' => true,
        ]);

        $mk2 = MataKuliah::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'MK222',
            'nama' => 'Rekayasa Perangkat Lunak',
            'sks' => 3,
            'semester_rekomendasi' => 5,
            'is_active' => true,
        ]);

        return compact('admin', 'dosenUser', 'mhsUser', 'prodi', 'kelasA', 'kelasB', 'dosenA', 'dosenB', 'mk1', 'mk2');
    }

    public function test_reactivating_assignment_without_conflict_succeeds(): void
    {
        $fx = $this->makeBaseFixture();

        $activeKmk = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk1']->id,
            'dosen_id' => $fx['dosenA']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $activeKmk->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        $inactiveKmk = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk2']->id,
            'dosen_id' => $fx['dosenA']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => false,
        ]);

        // Slot berurutan tepat (10:00-12:00) tidak dianggap bentrok
        JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $inactiveKmk->id,
            'hari' => 'Senin',
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        $this->actingAs($fx['admin'])
            ->patch(route('admin.penugasan.toggle-status', $inactiveKmk))
            ->assertSessionHas('status', 'Penugasan berhasil diaktifkan kembali.');

        $this->assertTrue($inactiveKmk->fresh()->is_active);
    }

    public function test_reactivating_assignment_with_dosen_conflict_is_rejected(): void
    {
        $fx = $this->makeBaseFixture();

        $activeKmk = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk1']->id,
            'dosen_id' => $fx['dosenA']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $activeJadwal = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $activeKmk->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        // Kelas berbeda, ruangan berbeda, namun dosen sama dan jam tumpang tindih
        $inactiveKmk = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasB']->id,
            'mata_kuliah_id' => $fx['mk2']->id,
            'dosen_id' => $fx['dosenA']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => false,
        ]);

        $inactiveJadwal = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $inactiveKmk->id,
            'hari' => 'Senin',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'ruangan' => 'Lab R.202',
            'is_active' => true,
        ]);

        $response = $this->actingAs($fx['admin'])
            ->patch(route('admin.penugasan.toggle-status', $inactiveKmk))
            ->assertSessionHas('warning');

        $this->assertStringContainsString('dosen', strtolower((string) session('warning')));
        $this->assertFalse($inactiveKmk->fresh()->is_active);
        $this->assertTrue($activeKmk->fresh()->is_active);
        $this->assertSame('08:00:00', $activeJadwal->fresh()->jam_mulai);
        $this->assertSame('09:00:00', $inactiveJadwal->fresh()->jam_mulai);
        $response->assertRedirect();
    }

    public function test_reactivating_assignment_with_kelas_conflict_is_rejected(): void
    {
        $fx = $this->makeBaseFixture();

        $activeKmk = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk1']->id,
            'dosen_id' => $fx['dosenA']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $activeKmk->id,
            'hari' => 'Selasa',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        // Dosen berbeda, ruangan berbeda, namun kelas sama dan jam tumpang tindih
        $inactiveKmk = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk2']->id,
            'dosen_id' => $fx['dosenB']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => false,
        ]);

        JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $inactiveKmk->id,
            'hari' => 'Selasa',
            'jam_mulai' => '08:30:00',
            'jam_selesai' => '10:30:00',
            'ruangan' => 'Lab R.203',
            'is_active' => true,
        ]);

        $this->actingAs($fx['admin'])
            ->patch(route('admin.penugasan.toggle-status', $inactiveKmk))
            ->assertSessionHas('warning');

        $this->assertStringContainsString('kelas', strtolower((string) session('warning')));
        $this->assertFalse($inactiveKmk->fresh()->is_active);
    }

    public function test_reactivating_assignment_with_ruangan_conflict_is_rejected(): void
    {
        $fx = $this->makeBaseFixture();

        $activeKmk = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk1']->id,
            'dosen_id' => $fx['dosenA']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $activeKmk->id,
            'hari' => 'Rabu',
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '15:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        // Dosen berbeda, kelas berbeda, namun ruangan sama (case/spasi berbeda tetap terdeteksi)
        $inactiveKmk = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasB']->id,
            'mata_kuliah_id' => $fx['mk2']->id,
            'dosen_id' => $fx['dosenB']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => false,
        ]);

        JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $inactiveKmk->id,
            'hari' => 'Rabu',
            'jam_mulai' => '14:00:00',
            'jam_selesai' => '16:00:00',
            'ruangan' => '  lab  r.201 ',
            'is_active' => true,
        ]);

        $this->actingAs($fx['admin'])
            ->patch(route('admin.penugasan.toggle-status', $inactiveKmk))
            ->assertSessionHas('warning');

        $this->assertStringContainsString('ruangan', strtolower((string) session('warning')));
        $this->assertFalse($inactiveKmk->fresh()->is_active);
    }

    public function test_inactive_assignment_is_ignored_as_conflict_comparator_on_reactivation(): void
    {
        $fx = $this->makeBaseFixture();

        // Penugasan pembanding juga nonaktif walaupun jadwalnya masih is_active = true
        $otherInactiveKmk = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk1']->id,
            'dosen_id' => $fx['dosenA']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => false,
        ]);

        JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $otherInactiveKmk->id,
            'hari' => 'Kamis',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        $targetInactiveKmk = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk2']->id,
            'dosen_id' => $fx['dosenA']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => false,
        ]);

        JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $targetInactiveKmk->id,
            'hari' => 'Kamis',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        $this->actingAs($fx['admin'])
            ->patch(route('admin.penugasan.toggle-status', $targetInactiveKmk))
            ->assertSessionHas('status', 'Penugasan berhasil diaktifkan kembali.');

        $this->assertTrue($targetInactiveKmk->fresh()->is_active);
        $this->assertFalse($otherInactiveKmk->fresh()->is_active);
    }

    public function test_reactivation_ignores_empty_room_and_still_allows_deactivation(): void
    {
        $fx = $this->makeBaseFixture();

        $activeKmk = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk1']->id,
            'dosen_id' => $fx['dosenA']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $activeKmk->id,
            'hari' => 'Jumat',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => null,
            'is_active' => true,
        ]);

        $inactiveKmk = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasB']->id,
            'mata_kuliah_id' => $fx['mk2']->id,
            'dosen_id' => $fx['dosenB']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => false,
        ]);

        JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $inactiveKmk->id,
            'hari' => 'Jumat',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => null,
            'is_active' => true,
        ]);

        // Ruangan kosong tidak dianggap bentrok -> aktivasi berhasil
        $this->actingAs($fx['admin'])
            ->patch(route('admin.penugasan.toggle-status', $inactiveKmk))
            ->assertSessionHas('status', 'Penugasan berhasil diaktifkan kembali.');

        $this->assertTrue($inactiveKmk->fresh()->is_active);

        // Penonaktifan tetap berjalan normal
        $this->actingAs($fx['admin'])
            ->patch(route('admin.penugasan.toggle-status', $inactiveKmk))
            ->assertSessionHas('status', 'Penugasan berhasil dinonaktifkan.');

        $this->assertFalse($inactiveKmk->fresh()->is_active);
    }

    public function test_schedule_without_sessions_can_move_to_another_valid_assignment(): void
    {
        $fx = $this->makeBaseFixture();

        $kmk1 = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk1']->id,
            'dosen_id' => $fx['dosenA']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $kmk2 = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasB']->id,
            'mata_kuliah_id' => $fx['mk2']->id,
            'dosen_id' => $fx['dosenB']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $jadwal = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmk1->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        $this->actingAs($fx['admin'])
            ->put(route('admin.jadwal.update', $jadwal), [
                'kelas_mata_kuliah_id' => $kmk2->id,
                'hari' => 'Senin',
                'jam_mulai' => '08:00',
                'jam_selesai' => '10:00',
                'ruangan' => 'Lab R.201',
                'is_active' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.jadwal.show', $jadwal));

        $this->assertDatabaseHas('jadwal_perkuliahan', [
            'id' => $jadwal->id,
            'kelas_mata_kuliah_id' => $kmk2->id,
        ]);
    }

    public function test_schedule_with_sessions_cannot_change_assignment_even_when_deactivating(): void
    {
        $fx = $this->makeBaseFixture();

        $kmk1 = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk1']->id,
            'dosen_id' => $fx['dosenA']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $kmk2 = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasB']->id,
            'mata_kuliah_id' => $fx['mk2']->id,
            'dosen_id' => $fx['dosenB']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $jadwal = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmk1->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        $sesi = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwal->id,
            'dosen_id' => $fx['dosenA']->id,
            'pertemuan_ke' => 1,
            'tanggal' => now()->toDateString(),
            'kode_sesi' => 'S22001',
            'waktu_buka' => now()->subHour(),
            'waktu_tutup' => now()->addHour(),
            'status' => 'dibuka',
        ]);

        // Percobaan ubah penugasan saat aktif ditolak
        $this->actingAs($fx['admin'])
            ->put(route('admin.jadwal.update', $jadwal), [
                'kelas_mata_kuliah_id' => $kmk2->id,
                'hari' => 'Senin',
                'jam_mulai' => '08:00',
                'jam_selesai' => '10:00',
                'ruangan' => 'Lab R.201',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('kelas_mata_kuliah_id');

        // Percobaan bypass dengan mengirim is_active = 0 juga wajib ditolak
        $this->actingAs($fx['admin'])
            ->put(route('admin.jadwal.update', $jadwal), [
                'kelas_mata_kuliah_id' => $kmk2->id,
                'hari' => 'Selasa',
                'jam_mulai' => '10:00',
                'jam_selesai' => '12:00',
                'ruangan' => 'Lab R.202',
                'is_active' => 0,
            ])
            ->assertSessionHasErrors('kelas_mata_kuliah_id');

        // Data jadwal dan relasi riwayat sesi tetap utuh
        $this->assertDatabaseHas('jadwal_perkuliahan', [
            'id' => $jadwal->id,
            'kelas_mata_kuliah_id' => $kmk1->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('sesi_presensi', [
            'id' => $sesi->id,
            'jadwal_perkuliahan_id' => $jadwal->id,
            'kode_sesi' => 'S22001',
        ]);
    }

    public function test_schedule_with_soft_deleted_session_also_locks_assignment(): void
    {
        $fx = $this->makeBaseFixture();

        $kmk1 = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk1']->id,
            'dosen_id' => $fx['dosenA']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $kmk2 = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasB']->id,
            'mata_kuliah_id' => $fx['mk2']->id,
            'dosen_id' => $fx['dosenB']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $jadwal = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmk1->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        $sesi = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwal->id,
            'dosen_id' => $fx['dosenA']->id,
            'pertemuan_ke' => 1,
            'tanggal' => now()->toDateString(),
            'kode_sesi' => 'S22DEL',
            'waktu_buka' => now()->subHour(),
            'waktu_tutup' => now()->addHour(),
            'status' => 'ditutup',
        ]);
        $sesi->delete();

        $this->actingAs($fx['admin'])
            ->put(route('admin.jadwal.update', $jadwal), [
                'kelas_mata_kuliah_id' => $kmk2->id,
                'hari' => 'Senin',
                'jam_mulai' => '08:00',
                'jam_selesai' => '10:00',
                'ruangan' => 'Lab R.201',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('kelas_mata_kuliah_id');

        $this->assertDatabaseHas('jadwal_perkuliahan', [
            'id' => $jadwal->id,
            'kelas_mata_kuliah_id' => $kmk1->id,
        ]);
    }

    public function test_schedule_with_sessions_remains_viewable_and_allows_editing_non_identity_fields(): void
    {
        $fx = $this->makeBaseFixture();

        $kmk1 = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk1']->id,
            'dosen_id' => $fx['dosenA']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $jadwal = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmk1->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwal->id,
            'dosen_id' => $fx['dosenA']->id,
            'pertemuan_ke' => 1,
            'tanggal' => now()->toDateString(),
            'kode_sesi' => 'S22VIEW',
            'waktu_buka' => now()->subHour(),
            'waktu_tutup' => now()->addHour(),
            'status' => 'dibuka',
        ]);

        // Detail dan form edit tetap dapat dibuka dan menampilkan status terkunci
        $this->actingAs($fx['admin'])
            ->get(route('admin.jadwal.show', $jadwal))
            ->assertOk()
            ->assertSee('Pemrograman Web')
            ->assertSee('dikunci');

        $this->actingAs($fx['admin'])
            ->get(route('admin.jadwal.edit', $jadwal))
            ->assertOk()
            ->assertSee('dikunci');

        // Perubahan hari/jam/ruangan/gedung dengan penugasan tetap diperbolehkan
        $this->actingAs($fx['admin'])
            ->put(route('admin.jadwal.update', $jadwal), [
                'kelas_mata_kuliah_id' => $kmk1->id,
                'hari' => 'Selasa',
                'jam_mulai' => '10:00',
                'jam_selesai' => '12:00',
                'ruangan' => 'Lab R.205',
                'gedung' => 'Gedung B',
                'is_active' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.jadwal.show', $jadwal));

        $this->assertDatabaseHas('jadwal_perkuliahan', [
            'id' => $jadwal->id,
            'kelas_mata_kuliah_id' => $kmk1->id,
            'hari' => 'Selasa',
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'ruangan' => 'Lab R.205',
            'gedung' => 'Gedung B',
        ]);
    }

    public function test_non_admin_roles_cannot_toggle_assignment_or_update_schedule(): void
    {
        $fx = $this->makeBaseFixture();

        $kmk = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk1']->id,
            'dosen_id' => $fx['dosenA']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => false,
        ]);

        $jadwal = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmk->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        foreach ([$fx['dosenUser'], $fx['mhsUser']] as $nonAdmin) {
            $this->actingAs($nonAdmin)
                ->patch(route('admin.penugasan.toggle-status', $kmk))
                ->assertForbidden();

            $this->actingAs($nonAdmin)
                ->put(route('admin.jadwal.update', $jadwal), [
                    'kelas_mata_kuliah_id' => $kmk->id,
                    'hari' => 'Selasa',
                    'jam_mulai' => '10:00',
                    'jam_selesai' => '12:00',
                    'ruangan' => 'Lab R.205',
                    'is_active' => 1,
                ])
                ->assertForbidden();
        }
    }
}
