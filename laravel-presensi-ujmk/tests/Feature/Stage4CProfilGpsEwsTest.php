<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JadwalPerkuliahan;
use App\Models\Kelas;
use App\Models\KelasMataKuliah;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\PengajuanIzin;
use App\Models\PengaturanSistem;
use App\Models\PesertaKelas;
use App\Models\Presensi;
use App\Models\ProgramStudi;
use App\Models\SesiPresensi;
use App\Models\User;
use App\Services\GpsAttendanceService;
use App\Services\SesiPresensiService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Stage4CProfilGpsEwsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeUser(string $username, string $role, ?string $email = null): User
    {
        return User::query()->create([
            'username' => $username,
            'name' => ucfirst($role).' '.$username,
            'email' => $email ?? "{$username}@ujmk.ac.id",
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
    private function makeAcademicFixture(string $suffix = '4c'): array
    {
        $admin = $this->makeUser("adm_{$suffix}", User::ROLE_ADMIN);
        $dosenUser = $this->makeUser("dsn_{$suffix}", User::ROLE_DOSEN);
        $mhsUser1 = $this->makeUser("mhs1_{$suffix}", User::ROLE_MAHASISWA);
        $mhsUser2 = $this->makeUser("mhs2_{$suffix}", User::ROLE_MAHASISWA);

        $prodiA = ProgramStudi::query()->create([
            'kode' => 'P1'.strtoupper(substr($suffix, 0, 4)),
            'nama' => 'Teknik Informatika '.$suffix,
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        $prodiB = ProgramStudi::query()->create([
            'kode' => 'P2'.strtoupper(substr($suffix, 0, 4)),
            'nama' => 'Sistem Informasi '.$suffix,
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        $kelasA = Kelas::query()->create([
            'program_studi_id' => $prodiA->id,
            'kode' => "KLA-{$suffix}",
            'nama' => "TI-4A-{$suffix}",
            'angkatan' => 2024,
            'semester_aktif' => 4,
            'tahun_ajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $kelasB = Kelas::query()->create([
            'program_studi_id' => $prodiB->id,
            'kode' => "KLB-{$suffix}",
            'nama' => "SI-4B-{$suffix}",
            'angkatan' => 2024,
            'semester_aktif' => 4,
            'tahun_ajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $dosen = Dosen::query()->create([
            'user_id' => $dosenUser->id,
            'program_studi_id' => $prodiA->id,
            'nidn' => '0944000001',
            'nama_lengkap' => 'Dosen Uji '.$suffix,
            'status' => 'aktif',
        ]);

        $mkA = MataKuliah::query()->create([
            'program_studi_id' => $prodiA->id,
            'kode' => 'MKA'.strtoupper(substr($suffix, 0, 3)),
            'nama' => 'Pemrograman Web '.$suffix,
            'sks' => 3,
            'semester_rekomendasi' => 4,
            'is_active' => true,
        ]);

        $mkB = MataKuliah::query()->create([
            'program_studi_id' => $prodiB->id,
            'kode' => 'MKB'.strtoupper(substr($suffix, 0, 3)),
            'nama' => 'Jaringan Komputer '.$suffix,
            'sks' => 3,
            'semester_rekomendasi' => 4,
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
            'ruangan' => 'R.301',
            'is_active' => true,
        ]);

        $jadwalB = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmkB->id,
            'hari' => 'Selasa',
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'ruangan' => 'R.302',
            'is_active' => true,
        ]);

        $mhs1 = Mahasiswa::query()->create([
            'user_id' => $mhsUser1->id,
            'program_studi_id' => $prodiA->id,
            'kelas_id' => $kelasA->id,
            'nim' => '241000101',
            'nama_lengkap' => 'Mahasiswa Satu '.$suffix,
            'angkatan' => 2024,
            'status' => 'aktif',
        ]);

        $mhs2 = Mahasiswa::query()->create([
            'user_id' => $mhsUser2->id,
            'program_studi_id' => $prodiB->id,
            'kelas_id' => $kelasB->id,
            'nim' => '241000102',
            'nama_lengkap' => 'Mahasiswa Dua '.$suffix,
            'angkatan' => 2024,
            'status' => 'aktif',
        ]);

        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $kmkA->id,
            'mahasiswa_id' => $mhs1->id,
            'tanggal_daftar' => '2026-08-01',
            'status' => 'aktif',
        ]);

        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $kmkB->id,
            'mahasiswa_id' => $mhs2->id,
            'tanggal_daftar' => '2026-08-01',
            'status' => 'aktif',
        ]);

        return compact(
            'admin',
            'dosenUser',
            'dosen',
            'mhsUser1',
            'mhs1',
            'mhsUser2',
            'mhs2',
            'prodiA',
            'prodiB',
            'kelasA',
            'kelasB',
            'mkA',
            'mkB',
            'kmkA',
            'kmkB',
            'jadwalA',
            'jadwalB'
        );
    }

    private function makeClosedSession(
        JadwalPerkuliahan $jadwal,
        Kelas $kelas,
        Dosen $dosen,
        int $pertemuan,
        string $tanggal,
        string $status = 'ditutup'
    ): SesiPresensi {
        $start = Carbon::parse("{$tanggal} 08:00:00");

        return SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'dosen_id' => $dosen->id,
            'pertemuan_ke' => $pertemuan,
            'tanggal' => $tanggal,
            'kode_sesi' => null,
            'kode_sesi_hash' => Hash::make("SESI{$pertemuan}"),
            'waktu_buka' => $start,
            'waktu_tutup' => $start->copy()->addMinutes(30),
            'waktu_ditutup_aktual' => $status === 'ditutup' ? $start->copy()->addMinutes(30) : null,
            'status' => $status,
        ]);
    }

    private function enableCampusGps(User $admin, float $lat = -6.2000000, float $lon = 106.8166667, int $radius = 100): void
    {
        app(GpsAttendanceService::class)->updateSettings([
            'fitur_gps_aktif' => true,
            'gps_campus_latitude' => $lat,
            'gps_campus_longitude' => $lon,
            'radius_gps_default_meter' => $radius,
        ], $admin);
    }

    // =========================================================================
    // 1. PROFIL PENGGUNA (ADMIN, DOSEN, MAHASISWA)
    // =========================================================================

    public function test_all_roles_can_view_own_profile_and_old_placeholders_return_404(): void
    {
        $fx = $this->makeAcademicFixture('pf1');

        foreach ([$fx['admin'], $fx['dosenUser'], $fx['mhsUser1']] as $user) {
            $response = $this->actingAs($user)->get(route('profile.show'));
            $response->assertOk();
            $response->assertSee($user->username);
            $response->assertSee($user->email);
            $response->assertSee(route('password.edit'));
        }

        $this->actingAs($fx['dosenUser'])->get('/dosen/modul/profil')->assertNotFound();
        $this->actingAs($fx['mhsUser1'])->get('/mahasiswa/modul/profil')->assertNotFound();
        $this->actingAs($fx['admin'])->get('/admin/modul/ews')->assertNotFound();
    }

    public function test_user_can_update_email_and_duplicate_email_is_rejected(): void
    {
        $fx = $this->makeAcademicFixture('pf2');

        $this->actingAs($fx['mhsUser1'])
            ->put(route('profile.update'), ['email' => 'baru.mhs1@ujmk.ac.id'])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status');

        $this->assertSame('baru.mhs1@ujmk.ac.id', $fx['mhsUser1']->fresh()->email);

        $this->actingAs($fx['mhsUser1'])
            ->put(route('profile.update'), ['email' => $fx['dosenUser']->email])
            ->assertSessionHasErrors('email');

        $this->assertSame('baru.mhs1@ujmk.ac.id', $fx['mhsUser1']->fresh()->email);
    }

    public function test_user_can_upload_jpg_and_png_avatars_and_old_file_is_deleted(): void
    {
        Storage::fake('public');
        $fx = $this->makeAcademicFixture('pf3');

        $jpg = UploadedFile::fake()->image('profil.jpg', 300, 300);
        $this->actingAs($fx['dosenUser'])
            ->put(route('profile.update'), [
                'email' => $fx['dosenUser']->email,
                'foto' => $jpg,
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status');

        $firstPath = $fx['dosenUser']->fresh()->avatar_path;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $avatarResp = $this->actingAs($fx['dosenUser'])->get(route('profile.avatar'));
        $avatarResp->assertOk();
        $avatarResp->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('private', (string) $avatarResp->headers->get('Cache-Control'));

        // Ganti dengan PNG — file JPG lama wajib dihapus
        $png = UploadedFile::fake()->image('profil-baru.png', 300, 300);
        $this->actingAs($fx['dosenUser'])
            ->put(route('profile.update'), [
                'email' => $fx['dosenUser']->email,
                'foto' => $png,
            ])
            ->assertRedirect(route('profile.show'));

        $secondPath = $fx['dosenUser']->fresh()->avatar_path;
        $this->assertNotNull($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);
    }

    public function test_avatar_rejects_oversized_and_invalid_file_types(): void
    {
        Storage::fake('public');
        $fx = $this->makeAcademicFixture('pf4');

        $tooBig = UploadedFile::fake()->create('terlalu-besar.png', 2049, 'image/png');
        $this->actingAs($fx['admin'])
            ->put(route('profile.update'), [
                'email' => $fx['admin']->email,
                'foto' => $tooBig,
            ])
            ->assertSessionHasErrors('foto');

        $phpFile = UploadedFile::fake()->create('shell.php', 10, 'application/x-httpd-php');
        $this->actingAs($fx['admin'])
            ->put(route('profile.update'), [
                'email' => $fx['admin']->email,
                'foto' => $phpFile,
            ])
            ->assertSessionHasErrors('foto');

        $txtFile = UploadedFile::fake()->create('catatan.txt', 10, 'text/plain');
        $this->actingAs($fx['admin'])
            ->put(route('profile.update'), [
                'email' => $fx['admin']->email,
                'foto' => $txtFile,
            ])
            ->assertSessionHasErrors('foto');

        $gifFile = UploadedFile::fake()->image('anim.gif', 100, 100);
        $this->actingAs($fx['admin'])
            ->put(route('profile.update'), [
                'email' => $fx['admin']->email,
                'foto' => $gifFile,
            ])
            ->assertSessionHasErrors('foto');

        $this->assertNull($fx['admin']->fresh()->avatar_path);
    }

    public function test_locked_identity_fields_and_other_users_cannot_be_modified(): void
    {
        $fx = $this->makeAcademicFixture('pf5');

        $originalUsername = $fx['mhsUser1']->username;
        $originalName = $fx['mhsUser1']->name;
        $originalRole = $fx['mhsUser1']->role;
        $originalNim = $fx['mhs1']->nim;
        $otherEmail = $fx['mhsUser2']->email;

        $this->actingAs($fx['mhsUser1'])
            ->put(route('profile.update'), [
                'user_id' => $fx['mhsUser2']->id,
                'email' => 'diperbarui@ujmk.ac.id',
                'username' => 'hacker_admin',
                'name' => 'Nama Palsu',
                'role' => User::ROLE_ADMIN,
                'nim' => '999999999',
                'nidn' => '8888888888',
            ])
            ->assertRedirect(route('profile.show'));

        $freshUser1 = $fx['mhsUser1']->fresh();
        $this->assertSame('diperbarui@ujmk.ac.id', $freshUser1->email);
        $this->assertSame($originalUsername, $freshUser1->username);
        $this->assertSame($originalName, $freshUser1->name);
        $this->assertSame($originalRole, $freshUser1->role);
        $this->assertSame($originalNim, $fx['mhs1']->fresh()->nim);
        $this->assertSame($otherEmail, $fx['mhsUser2']->fresh()->email);

        // Mahasiswa tanpa foto sendiri tidak bisa mengintip foto pengguna lain
        $this->actingAs($fx['mhsUser2'])
            ->get(route('profile.avatar', ['user_id' => $fx['mhsUser1']->id]))
            ->assertNotFound();
    }

    // =========================================================================
    // 2. PENGATURAN GPS ADMIN & VALIDASI GPS PRESENSI MAHASISWA
    // =========================================================================

    public function test_gps_defaults_disabled_and_admin_cannot_enable_without_coordinates(): void
    {
        $fx = $this->makeAcademicFixture('gp1');

        $defaults = app(GpsAttendanceService::class)->getSettings();
        $this->assertFalse($defaults['enabled']);
        $this->assertSame(100, $defaults['radius_meter']);

        $this->actingAs($fx['admin'])
            ->put(route('admin.pengaturan.gps.update'), [
                'fitur_gps_aktif' => '1',
                'gps_campus_latitude' => '',
                'gps_campus_longitude' => '',
                'radius_gps_default_meter' => '100',
            ])
            ->assertSessionHasErrors('fitur_gps_aktif');

        $this->assertFalse(app(GpsAttendanceService::class)->getSettings()['enabled']);
    }

    public function test_admin_gps_settings_validation_and_role_authorization(): void
    {
        $fx = $this->makeAcademicFixture('gp2');

        // Dosen dan Mahasiswa dilarang mengakses pengaturan GPS
        $this->actingAs($fx['dosenUser'])->get(route('admin.pengaturan.gps.edit'))->assertForbidden();
        $this->actingAs($fx['dosenUser'])->put(route('admin.pengaturan.gps.update'), [])->assertForbidden();
        $this->actingAs($fx['mhsUser1'])->get(route('admin.pengaturan.gps.edit'))->assertForbidden();
        $this->actingAs($fx['mhsUser1'])->put(route('admin.pengaturan.gps.update'), [])->assertForbidden();

        // Nilai di luar batas ditolak
        $this->actingAs($fx['admin'])
            ->put(route('admin.pengaturan.gps.update'), [
                'fitur_gps_aktif' => '1',
                'gps_campus_latitude' => '91',
                'gps_campus_longitude' => '-181',
                'radius_gps_default_meter' => '0',
            ])
            ->assertSessionHasErrors([
                'gps_campus_latitude',
                'gps_campus_longitude',
                'radius_gps_default_meter',
            ]);

        $this->actingAs($fx['admin'])
            ->put(route('admin.pengaturan.gps.update'), [
                'fitur_gps_aktif' => '1',
                'gps_campus_latitude' => '-6.2000000',
                'gps_campus_longitude' => '106.8166667',
                'radius_gps_default_meter' => '150',
            ])
            ->assertRedirect(route('admin.pengaturan.gps.edit'))
            ->assertSessionHas('status');

        $saved = app(GpsAttendanceService::class)->getSettings();
        $this->assertTrue($saved['enabled']);
        $this->assertSame(-6.2, $saved['latitude']);
        $this->assertSame(106.8166667, $saved['longitude']);
        $this->assertSame(150, $saved['radius_meter']);
    }

    public function test_student_gps_validation_accepts_inside_radius_and_stores_coordinates(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-05 08:10:00'));
        $fx = $this->makeAcademicFixture('gp3');
        $this->enableCampusGps($fx['admin'], -6.2000000, 106.8166667, 100);

        $opened = app(SesiPresensiService::class)->openSession(
            $fx['dosen'],
            $fx['jadwalA'],
            30,
            'Kuliah GPS',
            null,
            1
        );

        // ~22 meter dari titik kampus
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.presensi.store'), [
                'kode_sesi' => $opened['kode'],
                'latitude' => -6.2002000,
                'longitude' => 106.8166667,
                'akurasi_meter' => 15.5,
            ])
            ->assertRedirect(route('mahasiswa.riwayat.index'))
            ->assertSessionHas('status');

        $record = Presensi::query()
            ->where('sesi_presensi_id', $opened['sesi']->id)
            ->where('mahasiswa_id', $fx['mhs1']->id)
            ->firstOrFail();

        $this->assertSame('H', $record->status);
        $this->assertSame('gps', $record->metode);
        $this->assertEqualsWithDelta(-6.2002, (float) $record->latitude, 0.0001);
        $this->assertEqualsWithDelta(106.8166667, (float) $record->longitude, 0.0001);
        $this->assertEqualsWithDelta(15.5, (float) $record->akurasi_meter, 0.01);
        $this->assertGreaterThan(15.0, (float) $record->jarak_meter);
        $this->assertLessThanOrEqual(100.0, (float) $record->jarak_meter);
    }

    public function test_student_gps_validation_rejects_missing_invalid_inaccurate_outside_and_forged_distance(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-05 08:10:00'));
        $fx = $this->makeAcademicFixture('gp4');
        $this->enableCampusGps($fx['admin'], -6.2000000, 106.8166667, 100);

        $opened = app(SesiPresensiService::class)->openSession(
            $fx['dosen'],
            $fx['jadwalA'],
            30,
            'Validasi GPS Ketat',
            null,
            1
        );

        // 1. Lokasi hilang
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.presensi.store'), [
                'kode_sesi' => $opened['kode'],
            ])
            ->assertSessionHasErrors('lokasi');

        // 2. Koordinat tidak valid
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.presensi.store'), [
                'kode_sesi' => $opened['kode'],
                'latitude' => 999,
                'longitude' => 'abc',
                'akurasi_meter' => 10,
            ])
            ->assertSessionHasErrors('lokasi');

        // 3. Akurasi GPS buruk (> 100 m) dan <= 0
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.presensi.store'), [
                'kode_sesi' => $opened['kode'],
                'latitude' => -6.2000000,
                'longitude' => 106.8166667,
                'akurasi_meter' => 150,
            ])
            ->assertSessionHasErrors('lokasi');

        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.presensi.store'), [
                'kode_sesi' => $opened['kode'],
                'latitude' => -6.2000000,
                'longitude' => 106.8166667,
                'akurasi_meter' => 0,
            ])
            ->assertSessionHasErrors('lokasi');

        // 4. Di luar radius + memalsukan jarak_meter = 0 dari browser (harus tetap ditolak server)
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.presensi.store'), [
                'kode_sesi' => $opened['kode'],
                'latitude' => -6.2050000,
                'longitude' => 106.8166667,
                'akurasi_meter' => 10,
                'jarak_meter' => 0,
            ])
            ->assertSessionHasErrors('lokasi');

        $this->assertSame(0, Presensi::query()->where('sesi_presensi_id', $opened['sesi']->id)->count());
    }

    public function test_disabled_gps_preserves_code_only_flow_and_manual_correction_or_izin_never_require_gps(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-05 08:10:00'));
        $fx = $this->makeAcademicFixture('gp5');

        // Pastikan GPS nonaktif (default)
        PengaturanSistem::query()->updateOrCreate(
            ['kunci' => GpsAttendanceService::KEY_ENABLED],
            ['nilai' => 'false', 'tipe' => 'boolean', 'grup' => 'presensi']
        );

        $opened = app(SesiPresensiService::class)->openSession(
            $fx['dosen'],
            $fx['jadwalA'],
            30,
            'Sesi Tanpa GPS',
            null,
            1
        );

        // Mahasiswa presensi hanya dengan kode
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => $opened['kode']])
            ->assertRedirect(route('mahasiswa.riwayat.index'))
            ->assertSessionHas('status');

        $rec = Presensi::query()->where('sesi_presensi_id', $opened['sesi']->id)->firstOrFail();
        $this->assertSame('kode', $rec->metode);
        $this->assertNull($rec->latitude);
        $this->assertNull($rec->jarak_meter);

        // Aktifkan GPS — koreksi manual dosen & persetujuan Izin/Sakit TIDAK memerlukan GPS
        $this->enableCampusGps($fx['admin'], -6.2000000, 106.8166667, 50);

        $this->actingAs($fx['dosenUser'])
            ->post(route('dosen.sesi.koreksi', $opened['sesi']), [
                'mahasiswa_id' => $fx['mhs1']->id,
                'status' => 'S',
                'alasan' => 'Surat keterangan dokter',
            ])
            ->assertRedirect(route('dosen.sesi.show', $opened['sesi']))
            ->assertSessionHas('status');

        $this->assertSame('S', $rec->fresh()->status);

        // Pengajuan Izin & Sakit pada sesi lain tanpa payload GPS
        $sesiIzin = $this->makeClosedSession($fx['jadwalA'], $fx['kelasA'], $fx['dosen'], 2, '2026-10-12', 'dibuka');
        $izin = PengajuanIzin::query()->create([
            'mahasiswa_id' => $fx['mhs1']->id,
            'sesi_presensi_id' => $sesiIzin->id,
            'kelas_mata_kuliah_id' => $fx['kmkA']->id,
            'jenis' => PengajuanIzin::JENIS_IZIN,
            'tanggal_mulai' => '2026-10-12',
            'tanggal_selesai' => '2026-10-12',
            'alasan' => 'Keperluan keluarga mendesak',
            'status' => PengajuanIzin::STATUS_MENUNGGU,
            'active_lock_key' => PengajuanIzin::buildActiveLockKey($sesiIzin->id, $fx['mhs1']->id),
        ]);

        $this->actingAs($fx['dosenUser'])
            ->patch(route('dosen.izin.approve', $izin), ['catatan_peninjau' => 'Disetujui'])
            ->assertSessionHasNoErrors();

        $this->assertSame(PengajuanIzin::STATUS_DISETUJUI, $izin->fresh()->status);
        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $sesiIzin->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'I',
            'metode' => 'izin',
        ]);

        $sesiSakit = $this->makeClosedSession($fx['jadwalA'], $fx['kelasA'], $fx['dosen'], 3, '2026-10-19', 'dibuka');
        $sakit = PengajuanIzin::query()->create([
            'mahasiswa_id' => $fx['mhs1']->id,
            'sesi_presensi_id' => $sesiSakit->id,
            'kelas_mata_kuliah_id' => $fx['kmkA']->id,
            'jenis' => PengajuanIzin::JENIS_SAKIT,
            'tanggal_mulai' => '2026-10-19',
            'tanggal_selesai' => '2026-10-19',
            'alasan' => 'Istirahat rawat jalan sesuai surat dokter',
            'status' => PengajuanIzin::STATUS_MENUNGGU,
            'active_lock_key' => PengajuanIzin::buildActiveLockKey($sesiSakit->id, $fx['mhs1']->id),
        ]);

        $this->actingAs($fx['dosenUser'])
            ->patch(route('dosen.izin.approve', $sakit), ['catatan_peninjau' => 'Disetujui sakit'])
            ->assertSessionHasNoErrors();

        $this->assertSame(PengajuanIzin::STATUS_DISETUJUI, $sakit->fresh()->status);
        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $sesiSakit->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'S',
            'metode' => 'izin',
        ]);
    }

    // =========================================================================
    // 3. EARLY WARNING SYSTEM (EWS) ADMIN
    // =========================================================================

    public function test_ews_threshold_boundary_alfa_counting_and_zero_db_writes(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-05 08:10:00'));
        $fx = $this->makeAcademicFixture('ew1');

        // Tambah 3 mahasiswa lagi di kelas A agar dapat menguji <75%, =75%, >75%, dan 0 sesi
        $mhs75User = $this->makeUser('mhs75_ew1', User::ROLE_MAHASISWA);
        $mhs100User = $this->makeUser('mhs100_ew1', User::ROLE_MAHASISWA);
        $mhs0User = $this->makeUser('mhs0_ew1', User::ROLE_MAHASISWA);

        $mhs75 = Mahasiswa::query()->create([
            'user_id' => $mhs75User->id,
            'program_studi_id' => $fx['prodiA']->id,
            'kelas_id' => $fx['kelasA']->id,
            'nim' => '241000201',
            'nama_lengkap' => 'Batas Pas 75',
            'angkatan' => 2024,
            'status' => 'aktif',
        ]);

        $mhs100 = Mahasiswa::query()->create([
            'user_id' => $mhs100User->id,
            'program_studi_id' => $fx['prodiA']->id,
            'kelas_id' => $fx['kelasA']->id,
            'nim' => '241000202',
            'nama_lengkap' => 'Kehadiran Sempurna',
            'angkatan' => 2024,
            'status' => 'aktif',
        ]);

        $mhs0 = Mahasiswa::query()->create([
            'user_id' => $mhs0User->id,
            'program_studi_id' => $fx['prodiA']->id,
            'kelas_id' => $fx['kelasA']->id,
            'nim' => '241000203',
            'nama_lengkap' => 'Belum Wajib',
            'angkatan' => 2024,
            'status' => 'aktif',
        ]);

        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $fx['kmkA']->id,
            'mahasiswa_id' => $mhs75->id,
            'tanggal_daftar' => '2026-08-01',
            'status' => 'aktif',
        ]);
        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $fx['kmkA']->id,
            'mahasiswa_id' => $mhs100->id,
            'tanggal_daftar' => '2026-08-01',
            'status' => 'aktif',
        ]);
        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $fx['kmkA']->id,
            'mahasiswa_id' => $mhs0->id,
            'tanggal_daftar' => '2026-12-30', // terdaftar setelah semua sesi
            'status' => 'aktif',
        ]);

        // 4 sesi wajib tertutup + 1 sesi dijadwalkan/dibuka/dibatalkan (tidak boleh dihitung)
        $s1 = $this->makeClosedSession($fx['jadwalA'], $fx['kelasA'], $fx['dosen'], 1, '2026-09-07');
        $s2 = $this->makeClosedSession($fx['jadwalA'], $fx['kelasA'], $fx['dosen'], 2, '2026-09-14');
        $s3 = $this->makeClosedSession($fx['jadwalA'], $fx['kelasA'], $fx['dosen'], 3, '2026-09-21');
        $s4 = $this->makeClosedSession($fx['jadwalA'], $fx['kelasA'], $fx['dosen'], 4, '2026-09-28');
        $this->makeClosedSession($fx['jadwalA'], $fx['kelasA'], $fx['dosen'], 5, '2026-10-05', 'dibuka');
        $this->makeClosedSession($fx['jadwalA'], $fx['kelasA'], $fx['dosen'], 6, '2026-10-12', 'dibatalkan');
        $this->makeClosedSession($fx['jadwalA'], $fx['kelasA'], $fx['dosen'], 7, '2026-10-19', 'dijadwalkan');

        // mhs1: 1 H, 1 I, 1 S, 1 tanpa catatan (= A) => 25.00% (MASUK EWS; I/S tidak dihitung H)
        Presensi::query()->create(['sesi_presensi_id' => $s1->id, 'mahasiswa_id' => $fx['mhs1']->id, 'status' => 'H', 'metode' => 'kode']);
        Presensi::query()->create(['sesi_presensi_id' => $s2->id, 'mahasiswa_id' => $fx['mhs1']->id, 'status' => 'I', 'metode' => 'izin']);
        Presensi::query()->create(['sesi_presensi_id' => $s3->id, 'mahasiswa_id' => $fx['mhs1']->id, 'status' => 'S', 'metode' => 'manual']);
        // s4 sengaja tanpa catatan presensi -> harus dihitung sebagai A=1 tanpa menulis ke DB

        // mhs75: 3 H, 1 tanpa catatan (= A) => 75.00% (TIDAK masuk EWS)
        foreach ([$s1, $s2, $s3] as $s) {
            Presensi::query()->create(['sesi_presensi_id' => $s->id, 'mahasiswa_id' => $mhs75->id, 'status' => 'H', 'metode' => 'kode']);
        }

        // mhs100: 4 H => 100.00% (TIDAK masuk EWS)
        foreach ([$s1, $s2, $s3, $s4] as $s) {
            Presensi::query()->create(['sesi_presensi_id' => $s->id, 'mahasiswa_id' => $mhs100->id, 'status' => 'H', 'metode' => 'kode']);
        }

        $countBefore = Presensi::query()->count();

        // Dashboard Admin menampilkan ringkasan EWS dan tidak menulis baris presensi
        $dash = $this->actingAs($fx['admin'])->get(route('admin.dashboard'));
        $dash->assertOk();
        $dash->assertSee('Early Warning System');
        $dash->assertSee($fx['mhs1']->nim);
        $dash->assertDontSee($mhs75->nim);

        // Halaman EWS hanya memuat mhs1 dengan 25.00% dan H=1, I=1, S=1, A=1, Total=4
        $ews = $this->actingAs($fx['admin'])->get(route('admin.ews.index'));
        $ews->assertOk();
        $ews->assertSee($fx['mhs1']->nim);
        $ews->assertSee('25.00%');
        $ews->assertDontSee($mhs75->nim);
        $ews->assertDontSee($mhs100->nim);
        $ews->assertDontSee($mhs0->nim);

        $this->assertSame($countBefore, Presensi::query()->count());
    }

    public function test_ews_filters_csv_bom_formula_protection_and_unpaginated_export(): void
    {
        $fx = $this->makeAcademicFixture('ew2');

        // Kelas A: 2 sesi ditutup, mhs1 tanpa catatan => 0.00% (nama berbahaya untuk uji formula CSV)
        $fx['mhs1']->update(['nama_lengkap' => '=CMD|\' /C calc\'!A0']);
        $this->makeClosedSession($fx['jadwalA'], $fx['kelasA'], $fx['dosen'], 1, '2026-09-07');
        $this->makeClosedSession($fx['jadwalA'], $fx['kelasA'], $fx['dosen'], 2, '2026-09-14');

        // Kelas B: tambah 22 mahasiswa agar total melebihi 20 baris per halaman pagination
        $sB = $this->makeClosedSession($fx['jadwalB'], $fx['kelasB'], $fx['dosen'], 1, '2026-09-08');
        for ($idx = 1; $idx <= 21; $idx++) {
            $u = $this->makeUser("bulk_{$idx}_ew2", User::ROLE_MAHASISWA);
            $m = Mahasiswa::query()->create([
                'user_id' => $u->id,
                'program_studi_id' => $fx['prodiB']->id,
                'kelas_id' => $fx['kelasB']->id,
                'nim' => '242000'.str_pad((string) $idx, 3, '0', STR_PAD_LEFT),
                'nama_lengkap' => "Bulk Mhs {$idx}",
                'angkatan' => 2024,
                'status' => 'aktif',
            ]);
            PesertaKelas::query()->create([
                'kelas_mata_kuliah_id' => $fx['kmkB']->id,
                'mahasiswa_id' => $m->id,
                'tanggal_daftar' => '2026-08-01',
                'status' => 'aktif',
            ]);
        }
        $this->assertNotNull($sB->id);

        // Filter program studi A hanya menampilkan mhs1
        $filterProdiA = $this->actingAs($fx['admin'])
            ->get(route('admin.ews.index', ['program_studi_id' => $fx['prodiA']->id]));
        $filterProdiA->assertOk();
        $filterProdiA->assertSee($fx['mhs1']->nim);
        $filterProdiA->assertDontSee($fx['mhs2']->nim);

        // Filter kelas B menampilkan mhs2, bukan mhs1
        $filterKelasB = $this->actingAs($fx['admin'])
            ->get(route('admin.ews.index', ['kelas_id' => $fx['kelasB']->id]));
        $filterKelasB->assertOk();
        $filterKelasB->assertSee($fx['mhs2']->nim);
        $filterKelasB->assertDontSee($fx['mhs1']->nim);

        // Ekspor CSV tanpa filter harus memuat seluruh 23 kasus (1 kelas A + 22 kelas B), tidak terpotong 20
        $csvResp = $this->actingAs($fx['admin'])->get(route('admin.ews.csv'));
        $csvResp->assertOk();
        $rawCsv = $csvResp->streamedContent();
        $this->assertTrue(str_starts_with($rawCsv, "\xEF\xBB\xBF"));

        $rows = $this->parseCsv($rawCsv);
        $this->assertSame([
            'NIM',
            'Nama Mahasiswa',
            'Program Studi',
            'Kelas',
            'Mata Kuliah',
            'Dosen Pengampu',
            'Total Sesi Wajib Tertutup',
            'Hadir',
            'Izin',
            'Sakit',
            'Alfa',
            'Persentase Kehadiran (%)',
        ], $rows[0]);
        $this->assertCount(24, $rows); // 1 header + 23 data

        // Formula injection pada nama mahasiswa harus diawali apostrof
        $mhs1Row = collect(array_slice($rows, 1))->first(fn (array $r) => ($r[0] ?? '') === $fx['mhs1']->nim);
        $this->assertNotNull($mhs1Row);
        $this->assertSame("'=CMD|' /C calc'!A0", $mhs1Row[1]);
        $this->assertSame('0.00', $mhs1Row[11]);

        // Ekspor CSV terfilter hanya memuat baris prodi A
        $csvProdiA = $this->actingAs($fx['admin'])
            ->get(route('admin.ews.csv', ['program_studi_id' => $fx['prodiA']->id]))
            ->streamedContent();
        $rowsProdiA = $this->parseCsv($csvProdiA);
        $this->assertCount(2, $rowsProdiA);
    }

    public function test_dosen_and_mahasiswa_are_forbidden_from_ews_routes(): void
    {
        $fx = $this->makeAcademicFixture('ew3');

        $this->actingAs($fx['dosenUser'])->get(route('admin.ews.index'))->assertForbidden();
        $this->actingAs($fx['dosenUser'])->get(route('admin.ews.csv'))->assertForbidden();
        $this->actingAs($fx['mhsUser1'])->get(route('admin.ews.index'))->assertForbidden();
        $this->actingAs($fx['mhsUser1'])->get(route('admin.ews.csv'))->assertForbidden();
    }
}
