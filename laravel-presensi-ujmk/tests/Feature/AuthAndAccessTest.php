<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JadwalPerkuliahan;
use App\Models\Kelas;
use App\Models\KelasMataKuliah;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\PesertaKelas;
use App\Models\ProgramStudi;
use App\Models\SesiPresensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(
        string $username,
        string $role,
        bool $active = true,
        bool $mustChangePassword = false
    ): User {
        return User::query()->create([
            'username' => $username,
            'name' => ucfirst($role).' Uji',
            'email' => $username.'@ujmk.ac.id',
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'is_active' => $active,
            'must_change_password' => $mustChangePassword,
        ]);
    }

    private function seedAcademicFixture(User $dosenUser, User $mahasiswaUser): array
    {
        $prodi = ProgramStudi::query()->create([
            'kode' => 'TI',
            'nama' => 'Teknik Informatika',
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        $kelas = Kelas::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'TI-24-A',
            'nama' => 'TI 24',
            'angkatan' => 2024,
            'semester_aktif' => 5,
            'tahun_ajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $dosen = Dosen::query()->create([
            'user_id' => $dosenUser->id,
            'program_studi_id' => $prodi->id,
            'nidn' => '0801018501',
            'nama_lengkap' => 'Dosen Uji',
            'status' => 'aktif',
        ]);

        $mahasiswa = Mahasiswa::query()->create([
            'user_id' => $mahasiswaUser->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelas->id,
            'nim' => '24TI087',
            'nama_lengkap' => 'Mahasiswa Uji',
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mk = MataKuliah::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'MPPL',
            'nama' => 'Manajemen Proyek PL',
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
            'hari' => 'Sabtu',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:30:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        return compact('prodi', 'kelas', 'dosen', 'mahasiswa', 'mk', 'kmk', 'jadwal');
    }

    public function test_guest_is_redirected_from_dashboards_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/dosen/dashboard')->assertRedirect('/login');
        $this->get('/mahasiswa/dashboard')->assertRedirect('/login');
    }

    public function test_password_is_stored_as_hash_not_plaintext(): void
    {
        $user = $this->makeUser('admin_test', User::ROLE_ADMIN);

        $this->assertNotSame('Password123!', $user->password);
        $this->assertTrue(Hash::check('Password123!', $user->password));
    }

    public function test_each_role_redirects_to_own_dashboard_after_login(): void
    {
        $this->makeUser('adm01', User::ROLE_ADMIN);
        $this->post('/login', ['username' => 'adm01', 'password' => 'Password123!'])
            ->assertRedirect('/admin/dashboard');
        $this->post('/logout');

        $this->makeUser('dsn01', User::ROLE_DOSEN);
        $this->post('/login', ['username' => 'dsn01', 'password' => 'Password123!'])
            ->assertRedirect('/dosen/dashboard');
        $this->post('/logout');

        $this->makeUser('mhs01', User::ROLE_MAHASISWA);
        $this->post('/login', ['username' => 'mhs01', 'password' => 'Password123!'])
            ->assertRedirect('/mahasiswa/dashboard');
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->makeUser('adm02', User::ROLE_ADMIN);

        $this->from('/login')
            ->post('/login', ['username' => 'adm02', 'password' => 'SalahTotal'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_inactive_account_cannot_login_and_mid_session_deactivation_is_blocked(): void
    {
        $this->makeUser('nonaktif_uji', User::ROLE_MAHASISWA, false);

        $this->from('/login')
            ->post('/login', ['username' => 'nonaktif_uji', 'password' => 'Password123!'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();

        $activeUser = $this->makeUser('mhs_deact', User::ROLE_MAHASISWA, true);
        $activeUser->forceFill(['is_active' => false])->save();

        $this->actingAs($activeUser)
            ->get('/mahasiswa/dashboard')
            ->assertRedirect('/login');
    }

    public function test_role_access_is_enforced_server_side(): void
    {
        $mahasiswa = $this->makeUser('mhs_rbac', User::ROLE_MAHASISWA);
        $this->actingAs($mahasiswa)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/dosen/dashboard')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/mahasiswa/dashboard')->assertOk();

        $dosen = $this->makeUser('dsn_rbac', User::ROLE_DOSEN);
        $this->actingAs($dosen)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($dosen)->get('/mahasiswa/dashboard')->assertForbidden();
        $this->actingAs($dosen)->get('/dosen/dashboard')->assertOk();

        $admin = $this->makeUser('adm_rbac', User::ROLE_ADMIN);
        $this->actingAs($admin)->get('/dosen/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/mahasiswa/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
    }

    public function test_logout_invalidates_session(): void
    {
        $user = $this->makeUser('mhs_out', User::ROLE_MAHASISWA);

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->get('/mahasiswa/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_change_password_and_clears_first_login_flag(): void
    {
        $user = $this->makeUser('mhs_pw', User::ROLE_MAHASISWA, true, true);

        // Sebelum mengganti password awal, akses dashboard dialihkan ke /password
        $this->actingAs($user)
            ->get('/mahasiswa/dashboard')
            ->assertRedirect('/password');

        $this->actingAs($user)
            ->put('/password', [
                'current_password' => 'Password123!',
                'password' => 'BaruAman2026',
                'password_confirmation' => 'BaruAman2026',
            ])
            ->assertRedirect('/mahasiswa/dashboard')
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('BaruAman2026', $user->password));
        $this->assertFalse($user->must_change_password);
        $this->assertNotNull($user->password_changed_at);

        // Setelah diganti, dashboard bisa diakses normal
        $this->actingAs($user)
            ->get('/mahasiswa/dashboard')
            ->assertOk();
    }

    public function test_expired_session_is_not_treated_as_active_across_dashboards(): void
    {
        $admin = $this->makeUser('adm_ses', User::ROLE_ADMIN);
        $dosenUser = $this->makeUser('dsn_ses', User::ROLE_DOSEN);
        $mhsUser = $this->makeUser('mhs_ses', User::ROLE_MAHASISWA);
        $data = $this->seedAcademicFixture($dosenUser, $mhsUser);

        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $data['kmk']->id,
            'mahasiswa_id' => $data['mahasiswa']->id,
            'status' => 'aktif',
        ]);

        // Status masih 'dibuka' tetapi waktu_tutup sudah lewat
        $expired = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $data['jadwal']->id,
            'dosen_id' => $data['dosen']->id,
            'pertemuan_ke' => 1,
            'tanggal' => now()->toDateString(),
            'kode_sesi' => 'EXPD01',
            'waktu_buka' => now()->subHours(2),
            'waktu_tutup' => now()->subMinutes(10),
            'status' => 'dibuka',
        ]);

        // Belum dimulai
        $upcoming = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $data['jadwal']->id,
            'dosen_id' => $data['dosen']->id,
            'pertemuan_ke' => 2,
            'tanggal' => now()->toDateString(),
            'kode_sesi' => 'UPCM02',
            'waktu_buka' => now()->addMinutes(30),
            'waktu_tutup' => now()->addHours(2),
            'status' => 'dibuka',
        ]);

        $this->assertFalse($expired->isOpen());
        $this->assertFalse($upcoming->isOpen());
        $this->assertSame(0, SesiPresensi::query()->open()->count());

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertDontSee('Sesi presensi aktif')
            ->assertSee('Sesi tidak aktif');

        $this->actingAs($dosenUser)
            ->get('/dosen/dashboard')
            ->assertOk()
            ->assertDontSee('EXPD01')
            ->assertSee('Belum ada sesi presensi aktif');

        $this->actingAs($mhsUser)
            ->get('/mahasiswa/dashboard')
            ->assertOk()
            ->assertSee('Tidak ada sesi presensi aktif');

        // Pastikan sesi yang valid benar-benar terdeteksi aktif
        $active = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $data['jadwal']->id,
            'dosen_id' => $data['dosen']->id,
            'pertemuan_ke' => 3,
            'tanggal' => now()->toDateString(),
            'kode_sesi' => 'LIVE03',
            'waktu_buka' => now()->subMinutes(5),
            'waktu_tutup' => now()->addMinutes(30),
            'status' => 'dibuka',
        ]);

        $this->assertTrue($active->isOpen());
        $this->assertSame(1, SesiPresensi::query()->open()->count());

        $this->actingAs($dosenUser)
            ->get('/dosen/dashboard')
            ->assertOk()
            ->assertSee('LIVE03');
    }

    public function test_class_participant_relation_excludes_keluar_and_preserves_history(): void
    {
        $dosenUser = $this->makeUser('dsn_pk', User::ROLE_DOSEN);
        $mhsUser = $this->makeUser('mhs_pk', User::ROLE_MAHASISWA);
        $data = $this->seedAcademicFixture($dosenUser, $mhsUser);

        $mkMengulang = MataKuliah::query()->create([
            'program_studi_id' => $data['prodi']->id,
            'kode' => 'BD',
            'nama' => 'Basis Data',
            'sks' => 3,
            'semester_rekomendasi' => 3,
            'is_active' => true,
        ]);
        $kmkMengulang = KelasMataKuliah::query()->create([
            'kelas_id' => $data['kelas']->id,
            'mata_kuliah_id' => $mkMengulang->id,
            'dosen_id' => $data['dosen']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $mkKeluar = MataKuliah::query()->create([
            'program_studi_id' => $data['prodi']->id,
            'kode' => 'PW',
            'nama' => 'Pemrograman Web',
            'sks' => 3,
            'semester_rekomendasi' => 5,
            'is_active' => true,
        ]);
        $kmkKeluar = KelasMataKuliah::query()->create([
            'kelas_id' => $data['kelas']->id,
            'mata_kuliah_id' => $mkKeluar->id,
            'dosen_id' => $data['dosen']->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $data['kmk']->id,
            'mahasiswa_id' => $data['mahasiswa']->id,
            'status' => 'aktif',
        ]);
        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $kmkMengulang->id,
            'mahasiswa_id' => $data['mahasiswa']->id,
            'status' => 'mengulang',
        ]);
        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $kmkKeluar->id,
            'mahasiswa_id' => $data['mahasiswa']->id,
            'status' => 'keluar',
        ]);

        $activeIds = $data['mahasiswa']->kelasMataKuliah()->pluck('kelas_mata_kuliah.id')->all();
        $this->assertContains($data['kmk']->id, $activeIds);
        $this->assertContains($kmkMengulang->id, $activeIds);
        $this->assertNotContains($kmkKeluar->id, $activeIds);

        // Relasi kebalikan (KelasMataKuliah -> mahasiswa) juga menyaring status 'keluar'
        $this->assertSame(1, $data['kmk']->mahasiswa()->count());
        $this->assertSame(1, $kmkMengulang->mahasiswa()->count());
        $this->assertSame(0, $kmkKeluar->mahasiswa()->count());

        // Riwayat lama tetap utuh di pesertaKelas() dan semuaKelasMataKuliah()
        $this->assertSame(3, $data['mahasiswa']->pesertaKelas()->count());
        $this->assertSame(3, $data['mahasiswa']->semuaKelasMataKuliah()->count());
        $this->assertSame(1, $kmkKeluar->semuaMahasiswa()->count());
    }

    public function test_mobile_navigation_exposes_all_important_menus_per_role(): void
    {
        $admin = $this->makeUser('adm_nav', User::ROLE_ADMIN);
        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Lainnya')
            ->assertSee('Mata Kuliah')
            ->assertSee('Kelas')
            ->assertSee('Akun Pengguna');

        $dosen = $this->makeUser('dsn_nav', User::ROLE_DOSEN);
        $this->actingAs($dosen)
            ->get('/dosen/dashboard')
            ->assertOk()
            ->assertSee('Lainnya')
            ->assertSee('Izin')
            ->assertSee('Rekap Presensi');
    }
}
