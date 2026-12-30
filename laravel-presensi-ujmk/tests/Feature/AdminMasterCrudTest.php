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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminMasterCrudTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $username, string $role = User::ROLE_ADMIN, bool $active = true, bool $mustChange = false): User
    {
        return User::query()->create([
            'username' => $username,
            'name' => ucfirst($role).' '.$username,
            'email' => $username.'@ujmk.ac.id',
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'is_active' => $active,
            'must_change_password' => $mustChange,
        ]);
    }

    private function makeFixture(): array
    {
        $admin = $this->makeUser('adm_master', User::ROLE_ADMIN);
        $dosenUser = $this->makeUser('dsn_master', User::ROLE_DOSEN);
        $mhsUser = $this->makeUser('mhs_master', User::ROLE_MAHASISWA);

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
            'nama_lengkap' => 'Dosen Satu',
            'email' => 'dosen1@ujmk.ac.id',
            'status' => 'aktif',
        ]);

        $dosenB = Dosen::query()->create([
            'program_studi_id' => $prodi->id,
            'nidn' => '0802028602',
            'nama_lengkap' => 'Dosen Dua',
            'email' => 'dosen2@ujmk.ac.id',
            'status' => 'aktif',
        ]);

        $mhs = Mahasiswa::query()->create([
            'user_id' => $mhsUser->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelasA->id,
            'nim' => '24TI001',
            'nama_lengkap' => 'Mahasiswa Satu',
            'email' => '24ti001@mhs.ujmk.ac.id',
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

        $kmk1 = KelasMataKuliah::query()->create([
            'kelas_id' => $kelasA->id,
            'mata_kuliah_id' => $mk1->id,
            'dosen_id' => $dosenA->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $kmk2 = KelasMataKuliah::query()->create([
            'kelas_id' => $kelasB->id,
            'mata_kuliah_id' => $mk2->id,
            'dosen_id' => $dosenA->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $kmk3 = KelasMataKuliah::query()->create([
            'kelas_id' => $kelasA->id,
            'mata_kuliah_id' => $mk3->id,
            'dosen_id' => $dosenB->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $jadwal1 = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmk1->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        $peserta1 = PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $kmk1->id,
            'mahasiswa_id' => $mhs->id,
            'status' => 'aktif',
            'tanggal_daftar' => '2026-09-01',
        ]);

        $sesi1 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwal1->id,
            'dosen_id' => $dosenA->id,
            'pertemuan_ke' => 1,
            'tanggal' => now()->subDay()->toDateString(),
            'kode_sesi' => 'HIST01',
            'waktu_buka' => now()->subDay()->setTime(8, 0),
            'waktu_tutup' => now()->subDay()->setTime(9, 30),
            'status' => 'ditutup',
        ]);

        $presensi1 = Presensi::query()->create([
            'sesi_presensi_id' => $sesi1->id,
            'mahasiswa_id' => $mhs->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => now()->subDay()->setTime(8, 10),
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
            'mk1',
            'mk2',
            'mk3',
            'kmk1',
            'kmk2',
            'kmk3',
            'jadwal1',
            'peserta1',
            'sesi1',
            'presensi1'
        );
    }

    public function test_admin_can_access_all_nine_master_crud_modules(): void
    {
        $admin = $this->makeUser('adm_all');

        $routes = [
            route('admin.program-studi.index'),
            route('admin.kelas.index'),
            route('admin.mahasiswa.index'),
            route('admin.dosen.index'),
            route('admin.mata-kuliah.index'),
            route('admin.penugasan.index'),
            route('admin.peserta-kelas.index'),
            route('admin.jadwal.index'),
            route('admin.akun.index'),
        ];

        foreach ($routes as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_dosen_and_mahasiswa_receive_403_on_all_admin_crud_modules(): void
    {
        $dosen = $this->makeUser('dsn_block', User::ROLE_DOSEN);
        $mhs = $this->makeUser('mhs_block', User::ROLE_MAHASISWA);

        $urls = [
            route('admin.program-studi.index'),
            route('admin.kelas.index'),
            route('admin.mahasiswa.index'),
            route('admin.dosen.index'),
            route('admin.mata-kuliah.index'),
            route('admin.penugasan.index'),
            route('admin.peserta-kelas.index'),
            route('admin.jadwal.index'),
            route('admin.akun.index'),
        ];

        foreach ($urls as $url) {
            $this->actingAs($dosen)->get($url)->assertForbidden();
            $this->actingAs($mhs)->get($url)->assertForbidden();
        }
    }

    public function test_duplicate_username_nim_and_nidn_are_rejected(): void
    {
        $fx = $this->makeFixture();

        $this->actingAs($fx['admin'])
            ->post(route('admin.akun.store'), [
                'username' => 'adm_master',
                'name' => 'Duplikat Admin',
                'role' => 'admin',
                'password' => 'Password123',
                'password_confirmation' => 'Password123',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('username');

        $this->actingAs($fx['admin'])
            ->post(route('admin.mahasiswa.store'), [
                'nim' => '24TI001',
                'nama_lengkap' => 'Mahasiswa Duplikat',
                'program_studi_id' => $fx['prodi']->id,
                'kelas_id' => $fx['kelasA']->id,
                'angkatan' => 2024,
                'semester' => 5,
                'status' => 'aktif',
            ])
            ->assertSessionHasErrors('nim');

        $this->actingAs($fx['admin'])
            ->post(route('admin.dosen.store'), [
                'nidn' => '0801018501',
                'nama_lengkap' => 'Dosen Duplikat',
                'program_studi_id' => $fx['prodi']->id,
                'status' => 'aktif',
            ])
            ->assertSessionHasErrors('nidn');
    }

    public function test_records_with_attendance_history_cannot_be_deleted_and_can_be_deactivated(): void
    {
        $fx = $this->makeFixture();

        $this->actingAs($fx['admin'])->delete(route('admin.program-studi.destroy', $fx['prodi']))
            ->assertSessionHas('warning');
        $this->assertDatabaseHas('program_studi', ['id' => $fx['prodi']->id, 'deleted_at' => null]);

        $this->actingAs($fx['admin'])->delete(route('admin.kelas.destroy', $fx['kelasA']))
            ->assertSessionHas('warning');
        $this->assertDatabaseHas('kelas', ['id' => $fx['kelasA']->id, 'deleted_at' => null]);

        $this->actingAs($fx['admin'])->delete(route('admin.mahasiswa.destroy', $fx['mhs']))
            ->assertSessionHas('warning');
        $this->assertDatabaseHas('mahasiswa', ['id' => $fx['mhs']->id, 'deleted_at' => null]);

        $this->actingAs($fx['admin'])->delete(route('admin.dosen.destroy', $fx['dosenA']))
            ->assertSessionHas('warning');
        $this->assertDatabaseHas('dosen', ['id' => $fx['dosenA']->id, 'deleted_at' => null]);

        $this->actingAs($fx['admin'])->delete(route('admin.mata-kuliah.destroy', $fx['mk1']))
            ->assertSessionHas('warning');
        $this->assertDatabaseHas('mata_kuliah', ['id' => $fx['mk1']->id, 'deleted_at' => null]);

        $this->actingAs($fx['admin'])->delete(route('admin.penugasan.destroy', $fx['kmk1']))
            ->assertSessionHas('warning');
        $this->assertDatabaseHas('kelas_mata_kuliah', ['id' => $fx['kmk1']->id, 'deleted_at' => null]);

        $this->actingAs($fx['admin'])->delete(route('admin.jadwal.destroy', $fx['jadwal1']))
            ->assertSessionHas('warning');
        $this->assertDatabaseHas('jadwal_perkuliahan', ['id' => $fx['jadwal1']->id, 'deleted_at' => null]);

        $this->actingAs($fx['admin'])->delete(route('admin.akun.destroy', $fx['mhsUser']))
            ->assertSessionHas('warning');
        $this->assertDatabaseHas('users', ['id' => $fx['mhsUser']->id, 'deleted_at' => null]);

        // Nonaktifkan data master lalu pastikan riwayat presensi tetap dapat dibaca
        $this->actingAs($fx['admin'])->patch(route('admin.program-studi.toggle-status', $fx['prodi']));
        $this->actingAs($fx['admin'])->patch(route('admin.kelas.toggle-status', $fx['kelasA']));
        $this->actingAs($fx['admin'])->patch(route('admin.mata-kuliah.toggle-status', $fx['mk1']));
        $this->actingAs($fx['admin'])->patch(route('admin.mahasiswa.toggle-status', $fx['mhs']));
        $this->actingAs($fx['admin'])->patch(route('admin.dosen.toggle-status', $fx['dosenA']));
        $this->actingAs($fx['admin'])->patch(route('admin.penugasan.toggle-status', $fx['kmk1']));
        $this->actingAs($fx['admin'])->patch(route('admin.jadwal.toggle-status', $fx['jadwal1']));

        $this->assertFalse($fx['prodi']->fresh()->is_active);
        $this->assertFalse($fx['kelasA']->fresh()->is_active);
        $this->assertFalse($fx['mk1']->fresh()->is_active);
        $this->assertSame('nonaktif', $fx['mhs']->fresh()->status);
        $this->assertSame('nonaktif', $fx['dosenA']->fresh()->status);
        $this->assertFalse($fx['kmk1']->fresh()->is_active);
        $this->assertFalse($fx['jadwal1']->fresh()->is_active);

        $presensi = Presensi::query()->with([
            'mahasiswa.programStudi',
            'sesiPresensi.jadwalPerkuliahan.kelasMataKuliah.mataKuliah',
        ])->findOrFail($fx['presensi1']->id);

        $this->assertSame('H', $presensi->status);
        $this->assertSame('24TI001', $presensi->mahasiswa->nim);
        $this->assertSame('MPPL', $presensi->sesiPresensi->jadwalPerkuliahan->kelasMataKuliah->mataKuliah->kode);
    }

    public function test_admin_created_account_hashes_password_hides_plaintext_and_forces_first_login_change(): void
    {
        $admin = $this->makeUser('adm_akun');
        $rawPassword = 'SandiSementara2026';

        $response = $this->actingAs($admin)->post(route('admin.akun.store'), [
            'username' => 'mhs_baru01',
            'name' => 'Mahasiswa Baru',
            'email' => 'mhs_baru01@ujmk.ac.id',
            'role' => User::ROLE_MAHASISWA,
            'password' => $rawPassword,
            'password_confirmation' => $rawPassword,
            'is_active' => 1,
        ]);

        $created = User::query()->where('username', 'mhs_baru01')->firstOrFail();
        $response->assertRedirect(route('admin.akun.show', $created));
        $response->assertSessionMissing('password');

        $this->assertNotSame($rawPassword, $created->password);
        $this->assertTrue(Hash::check($rawPassword, $created->password));
        $this->assertTrue($created->must_change_password);

        $detail = $this->actingAs($admin)->get(route('admin.akun.show', $created));
        $detail->assertOk()->assertDontSee($rawPassword);

        // Login pertama wajib diarahkan ke halaman ganti password
        $this->post('/logout');
        $this->post('/login', ['username' => 'mhs_baru01', 'password' => $rawPassword])
            ->assertRedirect('/password');
    }

    public function test_duplicate_assignment_and_duplicate_participant_are_rejected_and_keluarkan_preserves_history(): void
    {
        $fx = $this->makeFixture();

        $this->actingAs($fx['admin'])
            ->post(route('admin.penugasan.store'), [
                'kelas_id' => $fx['kelasA']->id,
                'mata_kuliah_id' => $fx['mk1']->id,
                'dosen_id' => $fx['dosenB']->id,
                'tahun_ajaran' => '2026/2027',
                'semester' => 'ganjil',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('kelas_id');

        $this->actingAs($fx['admin'])
            ->post(route('admin.peserta-kelas.store'), [
                'kelas_mata_kuliah_id' => $fx['kmk1']->id,
                'mahasiswa_id' => $fx['mhs']->id,
                'status' => 'aktif',
            ])
            ->assertSessionHasErrors('mahasiswa_id');

        $this->actingAs($fx['admin'])
            ->patch(route('admin.peserta-kelas.keluarkan', $fx['peserta1']))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('peserta_kelas', [
            'id' => $fx['peserta1']->id,
            'status' => 'keluar',
        ]);
        $this->assertSame(0, $fx['kmk1']->mahasiswa()->count());
        $this->assertSame(1, $fx['kmk1']->semuaMahasiswa()->count());
        $this->assertDatabaseHas('presensi', ['id' => $fx['presensi1']->id, 'status' => 'H']);
    }

    public function test_schedule_conflict_validation_for_dosen_kelas_ruangan_back_to_back_and_self_edit(): void
    {
        $fx = $this->makeFixture();

        // 1. Bentrok dosen (kmk2 punya dosenA yang sudah mengajar kmk1 Senin 08:00-10:00)
        $this->actingAs($fx['admin'])
            ->post(route('admin.jadwal.store'), [
                'kelas_mata_kuliah_id' => $fx['kmk2']->id,
                'hari' => 'Senin',
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'ruangan' => 'Lab R.303',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('jam_mulai');

        // 2. Bentrok kelas (kmk3 punya kelasA yang sudah kuliah kmk1 Senin 08:00-10:00)
        $this->actingAs($fx['admin'])
            ->post(route('admin.jadwal.store'), [
                'kelas_mata_kuliah_id' => $fx['kmk3']->id,
                'hari' => 'Senin',
                'jam_mulai' => '08:30',
                'jam_selesai' => '10:30',
                'ruangan' => 'Lab R.305',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('jam_mulai');

        // 3. Bentrok ruangan (dosenB dan kelasB berbeda, namun ruangan Lab R.201 sama)
        $mk4 = MataKuliah::query()->create([
            'program_studi_id' => $fx['prodi']->id,
            'kode' => 'JARKOM',
            'nama' => 'Jaringan Komputer',
            'sks' => 3,
            'semester_rekomendasi' => 5,
            'is_active' => true,
        ]);
        $kmk4 = KelasMataKuliah::query()->create([
            'kelas_id' => $fx['kelasB']->id,
            'mata_kuliah_id' => $mk4->id,
            'dosen_id' => $fx['dosenB']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $this->actingAs($fx['admin'])
            ->post(route('admin.jadwal.store'), [
                'kelas_mata_kuliah_id' => $kmk4->id,
                'hari' => 'Senin',
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'ruangan' => 'lab r.201',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('ruangan');

        // 4. Jadwal berurutan tepat (10:00-12:00 setelah 08:00-10:00) TIDAK bentrok
        $this->actingAs($fx['admin'])
            ->post(route('admin.jadwal.store'), [
                'kelas_mata_kuliah_id' => $fx['kmk2']->id,
                'hari' => 'Senin',
                'jam_mulai' => '10:00',
                'jam_selesai' => '12:00',
                'ruangan' => 'Lab R.201',
                'is_active' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        // 5. Edit jadwal sendiri tidak bentrok dengan dirinya sendiri
        $this->actingAs($fx['admin'])
            ->put(route('admin.jadwal.update', $fx['jadwal1']), [
                'kelas_mata_kuliah_id' => $fx['kmk1']->id,
                'hari' => 'Senin',
                'jam_mulai' => '08:00',
                'jam_selesai' => '10:00',
                'ruangan' => 'Lab R.201',
                'gedung' => 'Gedung Teknik',
                'is_active' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.jadwal.show', $fx['jadwal1']));

        $this->assertDatabaseHas('jadwal_perkuliahan', [
            'id' => $fx['jadwal1']->id,
            'gedung' => 'Gedung Teknik',
        ]);
    }
}
