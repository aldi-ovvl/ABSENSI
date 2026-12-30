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
use App\Models\SesiPerpanjanganLog;
use App\Models\SesiPresensi;
use App\Models\User;
use App\Services\SesiPresensiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use LogicException;
use Tests\TestCase;

class Stage3SesiAndPresensiTest extends TestCase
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
        $admin = $this->makeUser('adm_s3', User::ROLE_ADMIN);
        $dosenUserA = $this->makeUser('dsn_a_s3', User::ROLE_DOSEN);
        $dosenUserB = $this->makeUser('dsn_b_s3', User::ROLE_DOSEN);
        $mhsUser1 = $this->makeUser('mhs_1_s3', User::ROLE_MAHASISWA);
        $mhsUser2 = $this->makeUser('mhs_2_s3', User::ROLE_MAHASISWA);
        $mhsUserOutsider = $this->makeUser('mhs_out_s3', User::ROLE_MAHASISWA);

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
            'user_id' => $dosenUserA->id,
            'program_studi_id' => $prodi->id,
            'nidn' => '0801018501',
            'nama_lengkap' => 'Dosen Alpha',
            'status' => 'aktif',
        ]);

        $dosenB = Dosen::query()->create([
            'user_id' => $dosenUserB->id,
            'program_studi_id' => $prodi->id,
            'nidn' => '0802028602',
            'nama_lengkap' => 'Dosen Beta',
            'status' => 'aktif',
        ]);

        $mhs1 = Mahasiswa::query()->create([
            'user_id' => $mhsUser1->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelasA->id,
            'nim' => '24TI001',
            'nama_lengkap' => 'Mahasiswa Satu',
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mhs2 = Mahasiswa::query()->create([
            'user_id' => $mhsUser2->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelasA->id,
            'nim' => '24TI002',
            'nama_lengkap' => 'Mahasiswa Dua',
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mhsOutsider = Mahasiswa::query()->create([
            'user_id' => $mhsUserOutsider->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelasB->id,
            'nim' => '24TI999',
            'nama_lengkap' => 'Mahasiswa Luar Kelas',
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mk1 = MataKuliah::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'S3MK1',
            'nama' => 'Pemrograman Web',
            'sks' => 3,
            'semester_rekomendasi' => 5,
            'is_active' => true,
        ]);

        $mk2 = MataKuliah::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'S3MK2',
            'nama' => 'Basis Data',
            'sks' => 3,
            'semester_rekomendasi' => 5,
            'is_active' => true,
        ]);

        $kmkA1 = KelasMataKuliah::query()->create([
            'kelas_id' => $kelasA->id,
            'mata_kuliah_id' => $mk1->id,
            'dosen_id' => $dosenA->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $kmkA2 = KelasMataKuliah::query()->create([
            'kelas_id' => $kelasA->id,
            'mata_kuliah_id' => $mk2->id,
            'dosen_id' => $dosenB->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $kmkB1 = KelasMataKuliah::query()->create([
            'kelas_id' => $kelasB->id,
            'mata_kuliah_id' => $mk1->id,
            'dosen_id' => $dosenB->id,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $jadwalA1 = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmkA1->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.201',
            'is_active' => true,
        ]);

        $jadwalA2 = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmkA2->id,
            'hari' => 'Selasa',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.202',
            'is_active' => true,
        ]);

        $jadwalB1 = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmkB1->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab R.203',
            'is_active' => true,
        ]);

        // Daftarkan mhs1 & mhs2 sebelum sesi dimulai
        $enrolledAt = now()->subDays(5);
        foreach ([$mhs1, $mhs2] as $m) {
            PesertaKelas::query()->create([
                'kelas_mata_kuliah_id' => $kmkA1->id,
                'mahasiswa_id' => $m->id,
                'status' => 'aktif',
                'tanggal_daftar' => $enrolledAt->toDateString(),
                'waktu_daftar' => $enrolledAt,
            ]);
        }

        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $kmkB1->id,
            'mahasiswa_id' => $mhsOutsider->id,
            'status' => 'aktif',
            'tanggal_daftar' => $enrolledAt->toDateString(),
            'waktu_daftar' => $enrolledAt,
        ]);

        return compact(
            'admin',
            'dosenUserA',
            'dosenUserB',
            'mhsUser1',
            'mhsUser2',
            'mhsUserOutsider',
            'kelasA',
            'kelasB',
            'dosenA',
            'dosenB',
            'mhs1',
            'mhs2',
            'mhsOutsider',
            'mk1',
            'mk2',
            'kmkA1',
            'kmkA2',
            'kmkB1',
            'jadwalA1',
            'jadwalA2',
            'jadwalB1'
        );
    }

    public function test_dosen_can_open_session_for_owned_class_and_code_is_random_and_protected(): void
    {
        $fx = $this->makeFixture();

        $this->actingAs($fx['dosenUserA'])
            ->post(route('dosen.sesi.store'), [
                'jadwal_perkuliahan_id' => $fx['jadwalA1']->id,
                'durasi_menit' => 30,
                'materi' => 'Pengenalan Laravel',
            ])
            ->assertRedirect();

        $sesi = SesiPresensi::query()->firstOrFail();
        $code1 = $sesi->activeDisplayCode();

        $this->assertSame('dibuka', $sesi->status);
        $this->assertSame($fx['kelasA']->id, $sesi->kelas_id);
        $this->assertSame($fx['dosenA']->id, $sesi->dosen_id);
        $this->assertNull($sesi->kode_sesi);
        $this->assertNotNull($sesi->kode_sesi_hash);
        $this->assertNotNull($sesi->kode_sesi_encrypted);
        $this->assertNotNull($code1);
        $this->assertSame(8, strlen($code1));
        $this->assertArrayNotHasKey('kode_sesi_hash', $sesi->toArray());
        $this->assertArrayNotHasKey('kode_sesi_encrypted', $sesi->toArray());

        // Tutup sesi & pastikan kode baru berbeda (acak)
        $service = app(SesiPresensiService::class);
        $service->closeSession($sesi, $fx['dosenUserA'], false);
        $opened2 = $service->openSession($fx['dosenA'], $fx['jadwalA1'], 30);

        $this->assertNotSame($code1, $opened2['kode']);
        $this->assertNull($sesi->fresh()->kode_sesi_encrypted);
    }

    public function test_dosen_cannot_open_session_for_unowned_class(): void
    {
        $fx = $this->makeFixture();

        $this->actingAs($fx['dosenUserA'])
            ->post(route('dosen.sesi.store'), [
                'jadwal_perkuliahan_id' => $fx['jadwalB1']->id,
                'durasi_menit' => 30,
            ])
            ->assertForbidden();

        $this->assertSame(0, SesiPresensi::query()->count());
    }

    public function test_admin_and_mahasiswa_cannot_manage_dosen_sessions(): void
    {
        $fx = $this->makeFixture();

        $this->actingAs($fx['admin'])
            ->post(route('dosen.sesi.store'), [
                'jadwal_perkuliahan_id' => $fx['jadwalA1']->id,
                'durasi_menit' => 30,
            ])
            ->assertForbidden();

        $this->actingAs($fx['mhsUser1'])
            ->get(route('dosen.sesi.index'))
            ->assertForbidden();
    }

    public function test_dosen_can_extend_active_session_and_cannot_extend_closed_or_other_dosen_session(): void
    {
        $fx = $this->makeFixture();
        $service = app(SesiPresensiService::class);
        $opened = $service->openSession($fx['dosenA'], $fx['jadwalA1'], 20);
        $sesi = $opened['sesi'];
        $originalStart = $sesi->waktu_buka->copy();
        $originalEnd = $sesi->waktu_tutup->copy();

        // Dosen lain tidak dapat memperpanjang
        $this->actingAs($fx['dosenUserB'])
            ->patch(route('dosen.sesi.extend', $sesi), ['tambah_menit' => 15])
            ->assertForbidden();

        // Dosen pemilik dapat memperpanjang
        $this->actingAs($fx['dosenUserA'])
            ->patch(route('dosen.sesi.extend', $sesi), [
                'tambah_menit' => 15,
                'catatan' => 'Diskusi tambahan',
            ])
            ->assertRedirect(route('dosen.sesi.show', $sesi))
            ->assertSessionHas('status');

        $sesi->refresh();
        $this->assertTrue($sesi->waktu_buka->equalTo($originalStart));
        $this->assertTrue($sesi->waktu_tutup->equalTo($originalEnd->copy()->addMinutes(15)));

        $log = SesiPerpanjanganLog::query()->where('sesi_presensi_id', $sesi->id)->firstOrFail();
        $this->assertTrue($log->waktu_tutup_sebelum->equalTo($originalEnd));
        $this->assertSame(15, $log->tambah_menit);
        $this->assertSame($fx['dosenUserA']->id, $log->diperpanjang_oleh);

        // Setelah ditutup, tidak dapat diperpanjang lagi
        $service->closeSession($sesi, $fx['dosenUserA'], false);

        $this->actingAs($fx['dosenUserA'])
            ->patch(route('dosen.sesi.extend', $sesi), ['tambah_menit' => 10])
            ->assertSessionHas('warning');

        $this->assertSame(1, SesiPerpanjanganLog::query()->count());
    }

    public function test_dosen_can_close_own_session_creating_alfa_and_cannot_close_other_dosen_session(): void
    {
        $fx = $this->makeFixture();
        $service = app(SesiPresensiService::class);
        $opened = $service->openSession($fx['dosenA'], $fx['jadwalA1'], 30);
        $sesi = $opened['sesi'];

        // mhs1 sudah hadir
        $service->submitCode($fx['mhs1'], $opened['kode']);

        // Dosen lain ditolak
        $this->actingAs($fx['dosenUserB'])
            ->patch(route('dosen.sesi.close', $sesi))
            ->assertForbidden();

        // Dosen pemilik menutup sesi -> mhs2 otomatis Alfa, mhs1 tetap Hadir
        $this->actingAs($fx['dosenUserA'])
            ->patch(route('dosen.sesi.close', $sesi))
            ->assertRedirect(route('dosen.sesi.show', $sesi))
            ->assertSessionHas('status');

        $sesi->refresh();
        $this->assertSame('ditutup', $sesi->status);
        $this->assertNotNull($sesi->waktu_ditutup_aktual);
        $this->assertNull($sesi->kode_sesi_encrypted);
        $this->assertSame($fx['dosenUserA']->id, $sesi->ditutup_oleh);

        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $sesi->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'H',
        ]);
        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $sesi->id,
            'mahasiswa_id' => $fx['mhs2']->id,
            'status' => 'A',
        ]);
    }

    public function test_dosen_can_correct_status_with_full_immutable_audit_trail_and_unchanged_session_times(): void
    {
        $fx = $this->makeFixture();
        $service = app(SesiPresensiService::class);
        $opened = $service->openSession($fx['dosenA'], $fx['jadwalA1'], 30);
        $sesi = $opened['sesi'];
        $service->closeSession($sesi, $fx['dosenUserA'], false);

        $sesi->refresh();
        $origDate = $sesi->tanggal->toDateString();
        $origOpen = $sesi->waktu_buka->toDateTimeString();
        $origClose = $sesi->waktu_tutup->toDateTimeString();

        // Dosen lain tidak dapat mengoreksi
        $this->actingAs($fx['dosenUserB'])
            ->post(route('dosen.sesi.koreksi', $sesi), [
                'mahasiswa_id' => $fx['mhs2']->id,
                'status' => 'I',
                'alasan' => 'Coba ubah sesi dosen lain',
            ])
            ->assertForbidden();

        // Mahasiswa bukan peserta kelas ditolak
        $this->actingAs($fx['dosenUserA'])
            ->post(route('dosen.sesi.koreksi', $sesi), [
                'mahasiswa_id' => $fx['mhsOutsider']->id,
                'status' => 'H',
                'alasan' => 'Salah pilih mahasiswa',
            ])
            ->assertSessionHas('warning');

        // Koreksi 1: A -> I
        $this->actingAs($fx['dosenUserA'])
            ->post(route('dosen.sesi.koreksi', $sesi), [
                'mahasiswa_id' => $fx['mhs2']->id,
                'status' => 'I',
                'alasan' => 'Menunjukkan surat izin resmi',
            ])
            ->assertSessionHas('status');

        // Koreksi 2: I -> S (jejak koreksi sebelumnya TIDAK hilang)
        $this->actingAs($fx['dosenUserA'])
            ->post(route('dosen.sesi.koreksi', $sesi), [
                'mahasiswa_id' => $fx['mhs2']->id,
                'status' => 'S',
                'alasan' => 'Revisi surat keterangan sakit',
            ])
            ->assertSessionHas('status');

        $logs = PresensiKoreksiLog::query()
            ->where('sesi_presensi_id', $sesi->id)
            ->where('mahasiswa_id', $fx['mhs2']->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $logs);
        $this->assertSame('A', $logs[0]->status_sebelum);
        $this->assertSame('I', $logs[0]->status_sesudah);
        $this->assertSame($fx['dosenUserA']->id, $logs[0]->dikoreksi_oleh);
        $this->assertNotNull($logs[0]->dikoreksi_pada);

        $this->assertSame('I', $logs[1]->status_sebelum);
        $this->assertSame('S', $logs[1]->status_sesudah);
        $this->assertSame($fx['dosenUserA']->id, $logs[1]->dikoreksi_oleh);

        // Waktu asli sesi tidak berubah
        $sesi->refresh();
        $this->assertSame($origDate, $sesi->tanggal->toDateString());
        $this->assertSame($origOpen, $sesi->waktu_buka->toDateTimeString());
        $this->assertSame($origClose, $sesi->waktu_tutup->toDateTimeString());

        // Audit log bersifat permanen (immutable)
        $this->expectException(LogicException::class);
        $logs[0]->delete();
    }

    public function test_single_class_cannot_have_two_active_sessions_but_different_classes_can(): void
    {
        $fx = $this->makeFixture();
        $service = app(SesiPresensiService::class);

        $service->openSession($fx['dosenA'], $fx['jadwalA1'], 30);

        // Kelas yang sama (kelasA) dengan jadwal/dosen berbeda tetap ditolak
        $this->actingAs($fx['dosenUserB'])
            ->post(route('dosen.sesi.store'), [
                'jadwal_perkuliahan_id' => $fx['jadwalA2']->id,
                'durasi_menit' => 30,
            ])
            ->assertSessionHas('warning');

        $this->assertSame(1, SesiPresensi::query()->where('status', 'dibuka')->count());

        // Kelas berbeda (kelasB) tetap bisa membuka sesi bersamaan
        $this->actingAs($fx['dosenUserB'])
            ->post(route('dosen.sesi.store'), [
                'jadwal_perkuliahan_id' => $fx['jadwalB1']->id,
                'durasi_menit' => 30,
            ])
            ->assertRedirect();

        $this->assertSame(2, SesiPresensi::query()->where('status', 'dibuka')->count());
    }

    public function test_code_validation_accepts_valid_and_rejects_wrong_expired_and_closed_codes(): void
    {
        $fx = $this->makeFixture();
        $service = app(SesiPresensiService::class);
        $opened = $service->openSession($fx['dosenA'], $fx['jadwalA1'], 30);
        $sesi = $opened['sesi'];
        $validCode = $opened['kode'];

        // Kode salah ditolak dengan pesan aman
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => 'SALAH999'])
            ->assertSessionHasErrors('kode_sesi');

        // Kode benar dan masih berlaku diterima (case-insensitive normalization)
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => strtolower($validCode)])
            ->assertRedirect(route('mahasiswa.riwayat.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $sesi->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'H',
            'metode' => 'kode',
        ]);

        // Presensi ganda pada sesi sama ditolak
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => $validCode])
            ->assertSessionHasErrors('kode_sesi');

        // Sesi ditutup -> kode ditolak untuk mhs2
        $service->closeSession($sesi, $fx['dosenUserA'], false);
        $this->actingAs($fx['mhsUser2'])
            ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => $validCode])
            ->assertSessionHasErrors('kode_sesi');

        // Sesi kedaluwarsa -> kode ditolak dan otomatis berubah menjadi ditutup
        $opened2 = $service->openSession($fx['dosenA'], $fx['jadwalA1'], 30);
        $sesi2 = $opened2['sesi'];
        $sesi2->update([
            'waktu_buka' => now()->subHours(2),
            'waktu_tutup' => now()->subMinute(),
        ]);

        $this->actingAs($fx['mhsUser2'])
            ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => $opened2['kode']])
            ->assertSessionHasErrors('kode_sesi');

        $this->assertSame('ditutup', $sesi2->fresh()->status);
        $this->assertTrue($sesi2->fresh()->ditutup_otomatis);
    }

    public function test_wrong_code_attempts_are_rate_limited(): void
    {
        $fx = $this->makeFixture();
        RateLimiter::clear('presensi-kode:user:'.$fx['mhsUser1']->id);

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($fx['mhsUser1'])
                ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => 'WRONG00'.$i])
                ->assertSessionHasErrors('kode_sesi');
        }

        // Percobaan ke-6 langsung diblokir oleh rate limiter
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => 'ANYVALID'])
            ->assertSessionHasErrors('kode_sesi');

        $error = session('errors')->first('kode_sesi');
        $this->assertStringContainsString('Terlalu banyak percobaan', $error);
    }

    public function test_command_auto_closes_expired_sessions_idempotently_without_duplicate_alfa(): void
    {
        $fx = $this->makeFixture();
        $service = app(SesiPresensiService::class);
        $opened = $service->openSession($fx['dosenA'], $fx['jadwalA1'], 30);
        $sesi = $opened['sesi'];

        // mhs1 hadir, mhs2 belum presensi
        $service->submitCode($fx['mhs1'], $opened['kode']);

        // Simulasikan sesi melewati waktu berakhir
        $sesi->update([
            'waktu_buka' => now()->subHours(2),
            'waktu_tutup' => now()->subMinutes(5),
        ]);

        // Jalankan command dua kali berturut-turut
        $this->artisan('sesi:tutup-kedaluwarsa')->assertSuccessful();
        $this->artisan('sesi:tutup-kedaluwarsa')->assertSuccessful();

        $sesi->refresh();
        $this->assertSame('ditutup', $sesi->status);
        $this->assertTrue($sesi->ditutup_otomatis);

        $this->assertSame(1, Presensi::query()->where('sesi_presensi_id', $sesi->id)->where('mahasiswa_id', $fx['mhs1']->id)->where('status', 'H')->count());
        $this->assertSame(1, Presensi::query()->where('sesi_presensi_id', $sesi->id)->where('mahasiswa_id', $fx['mhs2']->id)->where('status', 'A')->count());
        $this->assertSame(2, Presensi::query()->where('sesi_presensi_id', $sesi->id)->count());
    }

    public function test_student_non_participant_rejected_forged_fields_ignored_and_history_isolated(): void
    {
        $fx = $this->makeFixture();
        $service = app(SesiPresensiService::class);
        $opened = $service->openSession($fx['dosenA'], $fx['jadwalA1'], 30);
        $sesi = $opened['sesi'];

        // Bukan peserta kelas ditolak
        $this->actingAs($fx['mhsUserOutsider'])
            ->post(route('mahasiswa.presensi.store'), ['kode_sesi' => $opened['kode']])
            ->assertSessionHasErrors('kode_sesi');

        // Percobaan pemalsuan NIM, mahasiswa_id, dan status tetap dicatat atas akun login dengan status H
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.presensi.store'), [
                'kode_sesi' => $opened['kode'],
                'mahasiswa_id' => $fx['mhs2']->id,
                'nim' => $fx['mhs2']->nim,
                'status' => 'I',
            ])
            ->assertRedirect(route('mahasiswa.riwayat.index'));

        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $sesi->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'H',
        ]);
        $this->assertDatabaseMissing('presensi', [
            'sesi_presensi_id' => $sesi->id,
            'mahasiswa_id' => $fx['mhs2']->id,
        ]);

        // Tutup sesi supaya mhs2 mendapat Alfa
        $service->closeSession($sesi, $fx['dosenUserA'], false);

        // Mahasiswa hanya melihat riwayat miliknya sendiri
        $this->actingAs($fx['mhsUser1'])
            ->get(route('mahasiswa.riwayat.index'))
            ->assertOk()
            ->assertSee('Pemrograman Web')
            ->assertSee('Hadir')
            ->assertDontSee('Alfa otomatis');

        // Mahasiswa tidak dapat mengubah/menghapus catatan presensi sendiri
        $this->actingAs($fx['mhsUser1'])
            ->put('/mahasiswa/presensi', ['status' => 'H'])
            ->assertStatus(405);

        $this->actingAs($fx['mhsUser1'])
            ->put('/mahasiswa/presensi/'.$sesi->id, ['status' => 'H'])
            ->assertNotFound();
    }
}
