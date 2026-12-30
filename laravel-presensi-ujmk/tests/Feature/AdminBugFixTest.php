<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JadwalPerkuliahan;
use App\Models\Kelas;
use App\Models\KelasMataKuliah;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Presensi;
use App\Models\ProgramStudi;
use App\Models\SesiPresensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminBugFixTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $username, string $role = User::ROLE_ADMIN, bool $active = true): User
    {
        return User::query()->create([
            'username' => $username,
            'name' => ucfirst($role).' '.$username,
            'email' => $username.'@ujmk.ac.id',
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'is_active' => $active,
            'must_change_password' => false,
        ]);
    }

    private function makeFixture(): array
    {
        $admin = $this->makeUser('adm_fix', User::ROLE_ADMIN);
        $dosenUser = $this->makeUser('dsn_fix', User::ROLE_DOSEN);
        $mhsUser = $this->makeUser('mhs_fix', User::ROLE_MAHASISWA);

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
            'nidn' => '0801018501',
            'nama_lengkap' => 'Dosen Alpha',
            'email' => 'alpha@ujmk.ac.id',
            'status' => 'aktif',
        ]);

        $dosenB = Dosen::query()->create([
            'program_studi_id' => $prodi->id,
            'nidn' => '0802028602',
            'nama_lengkap' => 'Dosen Beta',
            'email' => 'beta@ujmk.ac.id',
            'status' => 'aktif',
        ]);

        $mhs = Mahasiswa::query()->create([
            'user_id' => $mhsUser->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelasA->id,
            'nim' => '24TI101',
            'nama_lengkap' => 'Mahasiswa Alpha',
            'email' => '24ti101@mhs.ujmk.ac.id',
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mhsTanpaPresensi = Mahasiswa::query()->create([
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelasA->id,
            'nim' => '24TI102',
            'nama_lengkap' => 'Mahasiswa Kosong',
            'email' => '24ti102@mhs.ujmk.ac.id',
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mk1 = MataKuliah::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'MPPL',
            'nama' => 'Manajemen Proyek PL',
            'sks' => 3,
            'semester_rekomendasi' => 5,
            'is_active' => true,
        ]);

        $mk2 = MataKuliah::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'BD',
            'nama' => 'Basis Data',
            'sks' => 3,
            'semester_rekomendasi' => 5,
            'is_active' => true,
        ]);

        $mk3 = MataKuliah::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'PW',
            'nama' => 'Pemrograman Web',
            'sks' => 3,
            'semester_rekomendasi' => 5,
            'is_active' => true,
        ]);

        $kmkWithSession = KelasMataKuliah::query()->create([
            'kelas_id' => $kelasA->id,
            'mata_kuliah_id' => $mk1->id,
            'dosen_id' => $dosenA->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $kmkNoSession = KelasMataKuliah::query()->create([
            'kelas_id' => $kelasB->id,
            'mata_kuliah_id' => $mk2->id,
            'dosen_id' => $dosenB->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $jadwal1 = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmkWithSession->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        $sesi1 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwal1->id,
            'dosen_id' => $dosenA->id,
            'pertemuan_ke' => 3,
            'tanggal' => now()->toDateString(),
            'kode_sesi' => 'FIX003',
            'waktu_buka' => now()->subHour(),
            'waktu_tutup' => now()->addHour(),
            'status' => 'dibuka',
        ]);

        $presensi1 = Presensi::query()->create([
            'sesi_presensi_id' => $sesi1->id,
            'mahasiswa_id' => $mhs->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => now()->subMinutes(30),
        ]);

        return compact(
            'admin',
            'dosenUser',
            'mhsUser',
            'prodi',
            'kelasA',
            'kelasB',
            'dosenA',
            'dosenB',
            'mhs',
            'mhsTanpaPresensi',
            'mk1',
            'mk2',
            'mk3',
            'kmkWithSession',
            'kmkNoSession',
            'jadwal1',
            'sesi1',
            'presensi1'
        );
    }

    public function test_student_detail_page_renders_with_and_without_attendance_and_blocks_non_admin(): void
    {
        $fx = $this->makeFixture();

        // Admin dapat membuka detail mahasiswa tanpa presensi
        $this->actingAs($fx['admin'])
            ->get(route('admin.mahasiswa.show', $fx['mhsTanpaPresensi']))
            ->assertOk()
            ->assertSee('Mahasiswa Kosong')
            ->assertSee('Belum ada riwayat presensi.');

        // Admin dapat membuka detail mahasiswa yang memiliki riwayat presensi tanpa error relasi
        $this->actingAs($fx['admin'])
            ->get(route('admin.mahasiswa.show', $fx['mhs']))
            ->assertOk()
            ->assertSee('Mahasiswa Alpha')
            ->assertSee('Manajemen Proyek PL')
            ->assertSee('Ke-3')
            ->assertSee($fx['sesi1']->tanggal->format('d/m/Y'));

        // Role selain Admin ditolak 403
        $this->actingAs($fx['dosenUser'])
            ->get(route('admin.mahasiswa.show', $fx['mhs']))
            ->assertForbidden();

        $this->actingAs($fx['mhsUser'])
            ->get(route('admin.mahasiswa.show', $fx['mhs']))
            ->assertForbidden();
    }

    public function test_toggle_status_syncs_mahasiswa_and_dosen_accounts_without_changing_password_or_role(): void
    {
        $fx = $this->makeFixture();

        $mhsPasswordHash = $fx['mhsUser']->password;
        $mhsRole = $fx['mhsUser']->role;
        $dosenPasswordHash = $fx['dosenUser']->password;
        $dosenRole = $fx['dosenUser']->role;

        // Nonaktifkan mahasiswa -> akun ikut nonaktif
        $this->actingAs($fx['admin'])
            ->patch(route('admin.mahasiswa.toggle-status', $fx['mhs']))
            ->assertSessionHas('status');

        $this->assertSame('nonaktif', $fx['mhs']->fresh()->status);
        $this->assertFalse($fx['mhsUser']->fresh()->is_active);

        // Aktifkan kembali mahasiswa -> akun ikut aktif, password & role tidak berubah
        $this->actingAs($fx['admin'])
            ->patch(route('admin.mahasiswa.toggle-status', $fx['mhs']))
            ->assertSessionHas('status');

        $reloadedMhsUser = $fx['mhsUser']->fresh();
        $this->assertSame('aktif', $fx['mhs']->fresh()->status);
        $this->assertTrue($reloadedMhsUser->is_active);
        $this->assertSame($mhsPasswordHash, $reloadedMhsUser->password);
        $this->assertSame($mhsRole, $reloadedMhsUser->role);

        // Nonaktifkan dosen -> akun ikut nonaktif
        $this->actingAs($fx['admin'])
            ->patch(route('admin.dosen.toggle-status', $fx['dosenA']))
            ->assertSessionHas('status');

        $this->assertSame('nonaktif', $fx['dosenA']->fresh()->status);
        $this->assertFalse($fx['dosenUser']->fresh()->is_active);

        // Aktifkan kembali dosen -> akun ikut aktif, password & role tidak berubah
        $this->actingAs($fx['admin'])
            ->patch(route('admin.dosen.toggle-status', $fx['dosenA']))
            ->assertSessionHas('status');

        $reloadedDosenUser = $fx['dosenUser']->fresh();
        $this->assertSame('aktif', $fx['dosenA']->fresh()->status);
        $this->assertTrue($reloadedDosenUser->is_active);
        $this->assertSame($dosenPasswordHash, $reloadedDosenUser->password);
        $this->assertSame($dosenRole, $reloadedDosenUser->role);

        // Profil tanpa akun tertaut tetap aman di-toggle
        $this->actingAs($fx['admin'])
            ->patch(route('admin.mahasiswa.toggle-status', $fx['mhsTanpaPresensi']))
            ->assertSessionHas('status');
        $this->assertSame('nonaktif', $fx['mhsTanpaPresensi']->fresh()->status);

        $this->actingAs($fx['admin'])
            ->patch(route('admin.dosen.toggle-status', $fx['dosenB']))
            ->assertSessionHas('status');
        $this->assertSame('nonaktif', $fx['dosenB']->fresh()->status);
    }

    public function test_toggle_status_rolls_back_atomically_if_user_update_fails(): void
    {
        $fx = $this->makeFixture();
        $shouldFail = true;

        User::updating(function () use (&$shouldFail) {
            if ($shouldFail) {
                throw new RuntimeException('Simulasi gagal transaksi user.');
            }
        });

        try {
            $this->withoutExceptionHandling()
                ->actingAs($fx['admin'])
                ->patch(route('admin.mahasiswa.toggle-status', $fx['mhs']));
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulasi gagal transaksi user.', $e->getMessage());
        } finally {
            $shouldFail = false;
        }

        // Status mahasiswa dan akun tetap aktif (rollback konsisten)
        $this->assertSame('aktif', $fx['mhs']->fresh()->status);
        $this->assertTrue($fx['mhsUser']->fresh()->is_active);

        $shouldFail = true;
        try {
            $this->withoutExceptionHandling()
                ->actingAs($fx['admin'])
                ->patch(route('admin.dosen.toggle-status', $fx['dosenA']));
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulasi gagal transaksi user.', $e->getMessage());
        } finally {
            $shouldFail = false;
        }

        $this->assertSame('aktif', $fx['dosenA']->fresh()->status);
        $this->assertTrue($fx['dosenUser']->fresh()->is_active);
    }

    public function test_assignment_without_sessions_can_be_edited_but_assignment_with_sessions_is_locked(): void
    {
        $fx = $this->makeFixture();

        // Penugasan tanpa sesi presensi dapat diedit
        $this->actingAs($fx['admin'])
            ->put(route('admin.penugasan.update', $fx['kmkNoSession']), [
                'kelas_id' => $fx['kelasA']->id,
                'mata_kuliah_id' => $fx['mk3']->id,
                'dosen_id' => $fx['dosenA']->id,
                'tahun_ajaran' => '2026/2027',
                'semester' => 'ganjil',
                'is_active' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.penugasan.show', $fx['kmkNoSession']));

        $this->assertDatabaseHas('kelas_mata_kuliah', [
            'id' => $fx['kmkNoSession']->id,
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk3']->id,
            'dosen_id' => $fx['dosenA']->id,
        ]);

        // Penugasan dengan sesi presensi tetap dapat dilihat
        $this->actingAs($fx['admin'])
            ->get(route('admin.penugasan.show', $fx['kmkWithSession']))
            ->assertOk()
            ->assertSee('Manajemen Proyek PL')
            ->assertSee('dikunci');

        // Percobaan ganti dosen ditolak di server
        $this->actingAs($fx['admin'])
            ->put(route('admin.penugasan.update', $fx['kmkWithSession']), [
                'kelas_id' => $fx['kelasA']->id,
                'mata_kuliah_id' => $fx['mk1']->id,
                'dosen_id' => $fx['dosenB']->id,
                'tahun_ajaran' => '2026/2027',
                'semester' => 'ganjil',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('dosen_id');

        // Percobaan ganti kelas ditolak di server
        $this->actingAs($fx['admin'])
            ->put(route('admin.penugasan.update', $fx['kmkWithSession']), [
                'kelas_id' => $fx['kelasB']->id,
                'mata_kuliah_id' => $fx['mk1']->id,
                'dosen_id' => $fx['dosenA']->id,
                'tahun_ajaran' => '2026/2027',
                'semester' => 'ganjil',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('kelas_id');

        // Percobaan ganti mata kuliah ditolak di server
        $this->actingAs($fx['admin'])
            ->put(route('admin.penugasan.update', $fx['kmkWithSession']), [
                'kelas_id' => $fx['kelasA']->id,
                'mata_kuliah_id' => $fx['mk2']->id,
                'dosen_id' => $fx['dosenA']->id,
                'tahun_ajaran' => '2026/2027',
                'semester' => 'ganjil',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('mata_kuliah_id');

        // Data penugasan, sesi, dan presensi lama tidak berubah
        $this->assertDatabaseHas('kelas_mata_kuliah', [
            'id' => $fx['kmkWithSession']->id,
            'kelas_id' => $fx['kelasA']->id,
            'mata_kuliah_id' => $fx['mk1']->id,
            'dosen_id' => $fx['dosenA']->id,
        ]);
        $this->assertDatabaseHas('sesi_presensi', [
            'id' => $fx['sesi1']->id,
            'dosen_id' => $fx['dosenA']->id,
            'kode_sesi' => 'FIX003',
        ]);
        $this->assertDatabaseHas('presensi', [
            'id' => $fx['presensi1']->id,
            'mahasiswa_id' => $fx['mhs']->id,
            'status' => 'H',
        ]);
    }

    public function test_inactive_assignment_schedules_do_not_trigger_conflict_while_active_assignments_do(): void
    {
        $fx = $this->makeFixture();

        // Penugasan aktif yang bentrok tetap ditolak
        $this->actingAs($fx['admin'])
            ->post(route('admin.jadwal.store'), [
                'kelas_mata_kuliah_id' => $fx['kmkNoSession']->id,
                'hari' => 'Senin',
                'jam_mulai' => '08:30',
                'jam_selesai' => '10:30',
                'ruangan' => 'Lab R.201',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('ruangan');

        // Nonaktifkan penugasan kmkWithSession (jadwalnya masih is_active = true di DB)
        $fx['kmkWithSession']->update(['is_active' => false]);

        // Sekarang jadwal baru dengan dosen/kelas/ruangan sama pada slot tersebut TIDAK ditolak
        $this->actingAs($fx['admin'])
            ->post(route('admin.jadwal.store'), [
                'kelas_mata_kuliah_id' => $fx['kmkNoSession']->id,
                'hari' => 'Senin',
                'jam_mulai' => '08:00',
                'jam_selesai' => '10:00',
                'ruangan' => 'Lab R.201',
                'is_active' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $createdJadwal = JadwalPerkuliahan::query()
            ->where('kelas_mata_kuliah_id', $fx['kmkNoSession']->id)
            ->firstOrFail();

        // Jadwal berurutan (10:00–12:00) tetap dapat disimpan
        $this->actingAs($fx['admin'])
            ->post(route('admin.jadwal.store'), [
                'kelas_mata_kuliah_id' => $fx['kmkNoSession']->id,
                'hari' => 'Senin',
                'jam_mulai' => '10:00',
                'jam_selesai' => '12:00',
                'ruangan' => 'Lab R.201',
                'is_active' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        // Mengedit jadwal sendiri tidak dianggap bentrok dengan dirinya sendiri
        $this->actingAs($fx['admin'])
            ->put(route('admin.jadwal.update', $createdJadwal), [
                'kelas_mata_kuliah_id' => $fx['kmkNoSession']->id,
                'hari' => 'Senin',
                'jam_mulai' => '08:00',
                'jam_selesai' => '10:00',
                'ruangan' => 'Lab R.201',
                'gedung' => 'Gedung Utama',
                'is_active' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.jadwal.show', $createdJadwal));

        $this->assertDatabaseHas('jadwal_perkuliahan', [
            'id' => $createdJadwal->id,
            'gedung' => 'Gedung Utama',
        ]);
    }
}
