<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JadwalPerkuliahan;
use App\Models\Kelas;
use App\Models\KelasMataKuliah;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\PengajuanIzin;
use App\Models\PesertaKelas;
use App\Models\Presensi;
use App\Models\PresensiKoreksiLog;
use App\Models\ProgramStudi;
use App\Models\SesiPresensi;
use App\Models\User;
use App\Services\AttendanceCalculationService;
use App\Services\SesiPresensiService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class Stage4APengajuanIzinTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        Storage::fake('public');
    }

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

    private function fakePdf(string $name = 'surat.pdf', int $extraBytes = 0): UploadedFile
    {
        $content = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
        if ($extraBytes > 0) {
            $content .= str_repeat('0', $extraBytes);
        }

        return UploadedFile::fake()->createWithContent($name, $content);
    }

    /**
     * @return array<string, mixed>
     */
    private function makeFixture(string $suffix = '4a'): array
    {
        $admin = $this->makeUser("adm_{$suffix}", User::ROLE_ADMIN);
        $dosenUserA = $this->makeUser("dsna_{$suffix}", User::ROLE_DOSEN);
        $dosenUserB = $this->makeUser("dsnb_{$suffix}", User::ROLE_DOSEN);
        $mhsUser1 = $this->makeUser("mhs1_{$suffix}", User::ROLE_MAHASISWA);
        $mhsUser2 = $this->makeUser("mhs2_{$suffix}", User::ROLE_MAHASISWA);
        $outsiderUser = $this->makeUser("out_{$suffix}", User::ROLE_MAHASISWA);

        $prodi = ProgramStudi::query()->create([
            'kode' => strtoupper(substr($suffix, 0, 6)),
            'nama' => 'Teknik Informatika '.$suffix,
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        $kelasA = Kelas::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => "KLA-{$suffix}",
            'nama' => "Kelas A {$suffix}",
            'angkatan' => 2024,
            'semester_aktif' => 5,
            'tahun_ajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $kelasB = Kelas::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => "KLB-{$suffix}",
            'nama' => "Kelas B {$suffix}",
            'angkatan' => 2024,
            'semester_aktif' => 5,
            'tahun_ajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $dosenA = Dosen::query()->create([
            'user_id' => $dosenUserA->id,
            'program_studi_id' => $prodi->id,
            'nidn' => '0811'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT),
            'nama_lengkap' => 'Dosen Alpha '.$suffix,
            'status' => 'aktif',
        ]);

        $dosenB = Dosen::query()->create([
            'user_id' => $dosenUserB->id,
            'program_studi_id' => $prodi->id,
            'nidn' => '0822'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT),
            'nama_lengkap' => 'Dosen Beta '.$suffix,
            'status' => 'aktif',
        ]);

        $mhs1 = Mahasiswa::query()->create([
            'user_id' => $mhsUser1->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelasA->id,
            'nim' => '24A'.str_pad((string) random_int(10000, 99999), 5, '0', STR_PAD_LEFT),
            'nama_lengkap' => 'Mahasiswa Satu '.$suffix,
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mhs2 = Mahasiswa::query()->create([
            'user_id' => $mhsUser2->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelasA->id,
            'nim' => '24B'.str_pad((string) random_int(10000, 99999), 5, '0', STR_PAD_LEFT),
            'nama_lengkap' => 'Mahasiswa Dua '.$suffix,
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $outsider = Mahasiswa::query()->create([
            'user_id' => $outsiderUser->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelasB->id,
            'nim' => '24C'.str_pad((string) random_int(10000, 99999), 5, '0', STR_PAD_LEFT),
            'nama_lengkap' => 'Mahasiswa Luar '.$suffix,
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mkA = MataKuliah::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'IZNA'.strtoupper(substr($suffix, 0, 3)),
            'nama' => 'Pemrograman Lanjut '.$suffix,
            'sks' => 3,
            'semester_rekomendasi' => 5,
            'is_active' => true,
        ]);

        $mkB = MataKuliah::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'IZNB'.strtoupper(substr($suffix, 0, 3)),
            'nama' => 'Sistem Operasi '.$suffix,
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
            'ruangan' => 'R.101',
            'is_active' => true,
        ]);

        $jadwalB = JadwalPerkuliahan::query()->create([
            'kelas_mata_kuliah_id' => $kmkB->id,
            'hari' => 'Selasa',
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'ruangan' => 'R.102',
            'is_active' => true,
        ]);

        $enrolledAt = now()->subDays(30)->setTime(8, 0, 0);

        foreach ([$mhs1, $mhs2] as $m) {
            PesertaKelas::query()->create([
                'kelas_mata_kuliah_id' => $kmkA->id,
                'mahasiswa_id' => $m->id,
                'status' => 'aktif',
                'tanggal_daftar' => $enrolledAt->toDateString(),
                'waktu_daftar' => $enrolledAt,
            ]);
        }

        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $kmkB->id,
            'mahasiswa_id' => $outsider->id,
            'status' => 'aktif',
            'tanggal_daftar' => $enrolledAt->toDateString(),
            'waktu_daftar' => $enrolledAt,
        ]);

        $sesiAktifA = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwalA->id,
            'kelas_id' => $kelasA->id,
            'dosen_id' => $dosenA->id,
            'pertemuan_ke' => 1,
            'tanggal' => now()->toDateString(),
            'kode_sesi' => 'IZN1'.strtoupper(substr($suffix, 0, 4)),
            'waktu_buka' => now()->subMinutes(15),
            'waktu_tutup' => now()->addMinutes(45),
            'status' => 'dibuka',
        ]);

        $sesiDitutupA = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwalA->id,
            'kelas_id' => $kelasA->id,
            'dosen_id' => $dosenA->id,
            'pertemuan_ke' => 2,
            'tanggal' => now()->subDays(7)->toDateString(),
            'kode_sesi' => 'IZN2'.strtoupper(substr($suffix, 0, 4)),
            'waktu_buka' => now()->subDays(7)->setTime(8, 0),
            'waktu_tutup' => now()->subDays(7)->setTime(9, 0),
            'waktu_ditutup_aktual' => now()->subDays(7)->setTime(9, 0),
            'status' => 'ditutup',
        ]);

        $sesiBelumMulaiA = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwalA->id,
            'kelas_id' => $kelasA->id,
            'dosen_id' => $dosenA->id,
            'pertemuan_ke' => 3,
            'tanggal' => now()->addDays(2)->toDateString(),
            'kode_sesi' => 'IZN3'.strtoupper(substr($suffix, 0, 4)),
            'waktu_buka' => now()->addDays(2)->setTime(8, 0),
            'waktu_tutup' => now()->addDays(2)->setTime(9, 0),
            'status' => 'terjadwal',
        ]);

        $sesiB = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwalB->id,
            'kelas_id' => $kelasB->id,
            'dosen_id' => $dosenB->id,
            'pertemuan_ke' => 1,
            'tanggal' => now()->toDateString(),
            'kode_sesi' => 'IZNB'.strtoupper(substr($suffix, 0, 4)),
            'waktu_buka' => now()->subMinutes(10),
            'waktu_tutup' => now()->addMinutes(50),
            'status' => 'dibuka',
        ]);

        return compact(
            'admin',
            'dosenUserA',
            'dosenUserB',
            'mhsUser1',
            'mhsUser2',
            'outsiderUser',
            'dosenA',
            'dosenB',
            'mhs1',
            'mhs2',
            'outsider',
            'mkA',
            'mkB',
            'kmkA',
            'kmkB',
            'jadwalA',
            'jadwalB',
            'sesiAktifA',
            'sesiDitutupA',
            'sesiBelumMulaiA',
            'sesiB'
        );
    }

    // --- A. Pengajuan Mahasiswa (Tests 1-15) ---

    public function test_mahasiswa_can_submit_izin_and_sakit_and_cannot_forge_status(): void
    {
        $fx = $this->makeFixture('sub');

        $respIzin = $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'kelas_mata_kuliah_id' => $fx['kmkA']->id,
                'sesi_presensi_id' => $fx['sesiAktifA']->id,
                'jenis' => 'izin',
                'alasan' => 'Menghadiri kegiatan keluarga mendesak di luar kota.',
                'bukti' => UploadedFile::fake()->image('surat_izin.jpg', 300, 300),
                'status' => 'disetujui',
                'ditinjau_oleh' => $fx['dosenUserA']->id,
                'bukti_path' => '../../../etc/passwd',
            ]);

        $izin = PengajuanIzin::query()
            ->where('mahasiswa_id', $fx['mhs1']->id)
            ->where('sesi_presensi_id', $fx['sesiAktifA']->id)
            ->first();

        $this->assertNotNull($izin);
        $this->assertSame('izin', $izin->jenis);
        $this->assertSame('menunggu', $izin->status);
        $this->assertNull($izin->ditinjau_oleh);
        $this->assertSame('private', $izin->bukti_disk);
        $this->assertStringNotContainsString('etc/passwd', $izin->bukti_path);
        $this->assertStringNotContainsString('surat_izin.jpg', $izin->bukti_path);
        Storage::disk('private')->assertExists($izin->bukti_path);
        Storage::disk('public')->assertMissing($izin->bukti_path);
        $respIzin->assertRedirect(route('mahasiswa.izin.show', $izin));

        $respSakit = $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'kelas_mata_kuliah_id' => $fx['kmkA']->id,
                'sesi_presensi_id' => $fx['sesiDitutupA']->id,
                'jenis' => 'sakit',
                'alasan' => 'Demam tinggi dan harus istirahat berdasarkan surat dokter.',
                'bukti' => $this->fakePdf('surat_dokter.pdf'),
                'status' => 'disetujui',
            ]);

        $sakit = PengajuanIzin::query()
            ->where('mahasiswa_id', $fx['mhs1']->id)
            ->where('sesi_presensi_id', $fx['sesiDitutupA']->id)
            ->first();

        $this->assertNotNull($sakit);
        $this->assertSame('sakit', $sakit->jenis);
        $this->assertSame('menunggu', $sakit->status);
        $respSakit->assertRedirect(route('mahasiswa.izin.show', $sakit));
    }

    public function test_submission_requires_alasan_and_validates_allowed_file_types_and_size(): void
    {
        $fx = $this->makeFixture('val');

        // Alasan wajib
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiAktifA']->id,
                'jenis' => 'izin',
                'alasan' => '',
                'bukti' => UploadedFile::fake()->image('ok.jpg'),
            ])
            ->assertSessionHasErrors('alasan');

        // JPG, JPEG, PNG, PDF diterima (gunakan mahasiswa/sesi terpisah)
        $validFiles = [
            UploadedFile::fake()->image('satu.jpg'),
            UploadedFile::fake()->image('dua.jpeg'),
            UploadedFile::fake()->image('tiga.png'),
            $this->fakePdf('empat.pdf'),
        ];

        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiAktifA']->id,
                'jenis' => 'izin',
                'alasan' => 'Validasi format JPG berhasil.',
                'bukti' => $validFiles[0],
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiDitutupA']->id,
                'jenis' => 'izin',
                'alasan' => 'Validasi format JPEG berhasil.',
                'bukti' => $validFiles[1],
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($fx['mhsUser2'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiAktifA']->id,
                'jenis' => 'sakit',
                'alasan' => 'Validasi format PNG berhasil.',
                'bukti' => $validFiles[2],
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($fx['mhsUser2'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiDitutupA']->id,
                'jenis' => 'sakit',
                'alasan' => 'Validasi format PDF berhasil.',
                'bukti' => $validFiles[3],
            ])
            ->assertSessionHasNoErrors();

        // > 2 MB ditolak
        $this->actingAs($fx['outsiderUser'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiB']->id,
                'jenis' => 'sakit',
                'alasan' => 'File terlalu besar lebih dari 2 MB.',
                'bukti' => $this->fakePdf('besar.pdf', (2 * 1024 * 1024) + 10240),
            ])
            ->assertSessionHasErrors('bukti');

        // Jenis file tidak diizinkan ditolak
        $this->actingAs($fx['outsiderUser'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiB']->id,
                'jenis' => 'izin',
                'alasan' => 'File skrip tidak diizinkan.',
                'bukti' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;'),
            ])
            ->assertSessionHasErrors('bukti');

        $this->actingAs($fx['outsiderUser'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiB']->id,
                'jenis' => 'izin',
                'alasan' => 'File teks tidak diizinkan.',
                'bukti' => UploadedFile::fake()->createWithContent('note.txt', 'surat izin'),
            ])
            ->assertSessionHasErrors('bukti');
    }

    public function test_submission_rejects_non_participant_upcoming_session_and_other_class_session(): void
    {
        $fx = $this->makeFixture('elig');

        // Mahasiswa bukan peserta kelas A mencoba mengajukan ke sesi A
        $this->actingAs($fx['outsiderUser'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiAktifA']->id,
                'jenis' => 'izin',
                'alasan' => 'Mencoba mengajukan pada sesi kelas lain.',
                'bukti' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertSessionHasErrors('sesi_presensi_id');

        // Mahasiswa kelas A mencoba mengajukan ke sesi kelas B milik mahasiswa lain
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiB']->id,
                'jenis' => 'izin',
                'alasan' => 'Mencoba mengajukan pada sesi kelas mahasiswa lain.',
                'bukti' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertSessionHasErrors('sesi_presensi_id');

        // Sesi yang belum dimulai ditolak
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiBelumMulaiA']->id,
                'jenis' => 'izin',
                'alasan' => 'Sesi ini belum dimulai namun diajukan lebih awal.',
                'bukti' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertSessionHasErrors('sesi_presensi_id');

        $this->assertSame(0, PengajuanIzin::query()->count());
    }

    public function test_one_active_request_per_session_and_resubmission_allowed_after_rejection(): void
    {
        $fx = $this->makeFixture('dup');

        // Pengajuan pertama berhasil
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiAktifA']->id,
                'jenis' => 'izin',
                'alasan' => 'Pengajuan pertama menunggu keputusan dosen.',
                'bukti' => UploadedFile::fake()->image('bukti1.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $first = PengajuanIzin::query()->firstOrFail();

        // Pengajuan kedua saat status Menunggu ditolak
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiAktifA']->id,
                'jenis' => 'sakit',
                'alasan' => 'Pengajuan ganda saat masih menunggu.',
                'bukti' => UploadedFile::fake()->image('bukti2.jpg'),
            ])
            ->assertSessionHasErrors('sesi_presensi_id');

        // Dosen menolak pengajuan pertama
        $this->actingAs($fx['dosenUserA'])
            ->patch(route('dosen.izin.reject', $first), [
                'catatan_peninjau' => 'Bukti pendukung kurang jelas.',
            ])
            ->assertRedirect(route('dosen.izin.show', $first));

        // Mahasiswa boleh mengajukan ulang setelah ditolak
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiAktifA']->id,
                'jenis' => 'izin',
                'alasan' => 'Pengajuan ulang dengan bukti lebih jelas.',
                'bukti' => $this->fakePdf('bukti_jelas.pdf'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, PengajuanIzin::query()->where('mahasiswa_id', $fx['mhs1']->id)->count());
        $second = PengajuanIzin::query()->where('id', '!=', $first->id)->firstOrFail();

        // Dosen menyetujui pengajuan kedua
        $this->actingAs($fx['dosenUserA'])
            ->patch(route('dosen.izin.approve', $second), [
                'catatan_peninjau' => 'Bukti sudah sesuai.',
            ])
            ->assertRedirect(route('dosen.izin.show', $second));

        // Setelah Disetujui tidak boleh dibuat ulang
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiAktifA']->id,
                'jenis' => 'sakit',
                'alasan' => 'Mencoba membuat ulang setelah disetujui.',
                'bukti' => UploadedFile::fake()->image('bukti3.jpg'),
            ])
            ->assertSessionHasErrors('sesi_presensi_id');

        $this->assertSame(2, PengajuanIzin::query()->where('mahasiswa_id', $fx['mhs1']->id)->count());
    }

    // --- B. Persetujuan Dosen (Tests 16-24) ---

    public function test_dosen_only_sees_and_manages_owned_class_requests_and_decision_is_final(): void
    {
        $fx = $this->makeFixture('dsn');

        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiAktifA']->id,
                'jenis' => 'izin',
                'alasan' => 'Keperluan keluarga resmi.',
                'bukti' => UploadedFile::fake()->image('izin.png'),
            ]);
        $izin = PengajuanIzin::query()->firstOrFail();

        // Dosen A melihat pengajuan kelas A
        $this->actingAs($fx['dosenUserA'])
            ->get(route('dosen.izin.index'))
            ->assertOk()
            ->assertSee($fx['mhs1']->nama_lengkap);

        // Dosen B tidak melihat pengajuan kelas A dan ditolak 403 saat mengakses/menyetujui/menolak
        $this->actingAs($fx['dosenUserB'])
            ->get(route('dosen.izin.index'))
            ->assertOk()
            ->assertDontSee($fx['mhs1']->nama_lengkap);

        $this->actingAs($fx['dosenUserB'])
            ->get(route('dosen.izin.show', $izin))
            ->assertForbidden();

        $this->actingAs($fx['dosenUserB'])
            ->patch(route('dosen.izin.approve', $izin), ['catatan_peninjau' => 'Ilegal'])
            ->assertForbidden();

        $this->actingAs($fx['dosenUserB'])
            ->patch(route('dosen.izin.reject', $izin), ['catatan_peninjau' => 'Ilegal juga'])
            ->assertForbidden();

        // Dosen A menyetujui pengajuan dengan catatan
        $this->actingAs($fx['dosenUserA'])
            ->patch(route('dosen.izin.approve', $izin), ['catatan_peninjau' => 'Disetujui sesuai surat resmi.'])
            ->assertRedirect(route('dosen.izin.show', $izin));

        $izin->refresh();
        $this->assertSame('disetujui', $izin->status);
        $this->assertSame('Disetujui sesuai surat resmi.', $izin->catatan_peninjau);
        $this->assertSame($fx['dosenUserA']->id, $izin->ditinjau_oleh);
        $this->assertNotNull($izin->ditinjau_pada);

        // Pengajuan yang sudah diputuskan tidak dapat diputuskan kembali secara langsung
        $this->actingAs($fx['dosenUserA'])
            ->patch(route('dosen.izin.reject', $izin), ['catatan_peninjau' => 'Coba ubah ke tolak.'])
            ->assertSessionHas('warning');

        $izin->refresh();
        $this->assertSame('disetujui', $izin->status);
        $this->assertSame('Disetujui sesuai surat resmi.', $izin->catatan_peninjau);
    }

    // --- C. Integrasi Presensi & Audit (Tests 25-32) ---

    public function test_approval_maps_izin_and_sakit_rejection_keeps_presensi_and_auto_close_preserves_i_s(): void
    {
        $fx = $this->makeFixture('int');
        $sesiService = app(SesiPresensiService::class);

        // mhs1 mengajukan Izin saat sesi masih aktif -> disetujui -> status I & tidak tertimpa Alfa saat sesi ditutup
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiAktifA']->id,
                'jenis' => 'izin',
                'alasan' => 'Izin keperluan akademik.',
                'bukti' => UploadedFile::fake()->image('izin1.jpg'),
            ]);
        $izin1 = PengajuanIzin::query()->where('mahasiswa_id', $fx['mhs1']->id)->firstOrFail();

        $this->actingAs($fx['dosenUserA'])
            ->patch(route('dosen.izin.approve', $izin1), ['catatan_peninjau' => 'Silakan izin.'])
            ->assertRedirect(route('dosen.izin.show', $izin1));

        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $fx['sesiAktifA']->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'I',
            'metode' => 'izin',
        ]);

        // mhs2 mengajukan Sakit saat sesi masih aktif -> disetujui -> status S
        $this->actingAs($fx['mhsUser2'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiAktifA']->id,
                'jenis' => 'sakit',
                'alasan' => 'Sakit perlu istirahat.',
                'bukti' => $this->fakePdf('sakit2.pdf'),
            ]);
        $sakit2 = PengajuanIzin::query()->where('mahasiswa_id', $fx['mhs2']->id)->firstOrFail();

        $this->actingAs($fx['dosenUserA'])
            ->patch(route('dosen.izin.approve', $sakit2), ['catatan_peninjau' => 'Semoga lekas sembuh.'])
            ->assertRedirect(route('dosen.izin.show', $sakit2));

        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $fx['sesiAktifA']->id,
            'mahasiswa_id' => $fx['mhs2']->id,
            'status' => 'S',
            'metode' => 'izin',
        ]);

        // Tutup sesi aktif secara otomatis -> status I dan S TIDAK boleh berubah menjadi Alfa
        $fx['sesiAktifA']->update(['waktu_tutup' => now()->subMinutes(5)]);
        $sesiService->closeExpiredSessions();

        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $fx['sesiAktifA']->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'I',
        ]);
        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $fx['sesiAktifA']->id,
            'mahasiswa_id' => $fx['mhs2']->id,
            'status' => 'S',
        ]);

        // Penolakan tidak mengubah status presensi menjadi I/S
        $this->actingAs($fx['outsiderUser'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiB']->id,
                'jenis' => 'izin',
                'alasan' => 'Izin tanpa alasan yang jelas.',
                'bukti' => UploadedFile::fake()->image('out.jpg'),
            ]);
        $izinOut = PengajuanIzin::query()->where('mahasiswa_id', $fx['outsider']->id)->firstOrFail();

        $this->actingAs($fx['dosenUserB'])
            ->patch(route('dosen.izin.reject', $izinOut), ['catatan_peninjau' => 'Tidak memenuhi ketentuan.'])
            ->assertRedirect(route('dosen.izin.show', $izinOut));

        $this->assertDatabaseMissing('presensi', [
            'sesi_presensi_id' => $fx['sesiB']->id,
            'mahasiswa_id' => $fx['outsider']->id,
        ]);
    }

    public function test_hadir_status_is_never_overwritten_by_approval(): void
    {
        $fx = $this->makeFixture('hdr');

        Presensi::query()->create([
            'sesi_presensi_id' => $fx['sesiDitutupA']->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => $fx['sesiDitutupA']->waktu_buka->copy()->addMinutes(5),
        ]);

        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiDitutupA']->id,
                'jenis' => 'sakit',
                'alasan' => 'Mengajukan sakit padahal sudah tercatat Hadir.',
                'bukti' => UploadedFile::fake()->image('hdr.jpg'),
            ]);
        $pengajuan = PengajuanIzin::query()->firstOrFail();

        $this->actingAs($fx['dosenUserA'])
            ->patch(route('dosen.izin.approve', $pengajuan), ['catatan_peninjau' => 'Coba setujui.'])
            ->assertSessionHas('warning');

        $pengajuan->refresh();
        $this->assertSame('menunggu', $pengajuan->status);
        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $fx['sesiDitutupA']->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'H',
            'metode' => 'kode',
        ]);
        $this->assertSame(0, PresensiKoreksiLog::query()->count());
    }

    public function test_approval_after_session_closed_corrects_alfa_with_audit_and_preserves_session_times(): void
    {
        $fx = $this->makeFixture('alf');
        $originalTanggal = $fx['sesiDitutupA']->tanggal->toDateString();
        $originalBuka = $fx['sesiDitutupA']->waktu_buka->format('Y-m-d H:i:s');
        $originalTutup = $fx['sesiDitutupA']->waktu_tutup->format('Y-m-d H:i:s');

        Presensi::query()->create([
            'sesi_presensi_id' => $fx['sesiDitutupA']->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'A',
            'metode' => 'manual',
            'waktu_presensi' => null,
            'catatan' => 'Alfa otomatis.',
        ]);

        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiDitutupA']->id,
                'jenis' => 'sakit',
                'alasan' => 'Rawat inap dua hari.',
                'bukti' => $this->fakePdf('rawat_inap.pdf'),
            ]);
        $pengajuan = PengajuanIzin::query()->firstOrFail();

        $this->actingAs($fx['dosenUserA'])
            ->patch(route('dosen.izin.approve', $pengajuan), ['catatan_peninjau' => 'Surat rawat inap terverifikasi.'])
            ->assertRedirect(route('dosen.izin.show', $pengajuan));

        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $fx['sesiDitutupA']->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'S',
            'metode' => 'izin',
            'dikoreksi_oleh' => $fx['dosenUserA']->id,
        ]);

        $log = PresensiKoreksiLog::query()->where('pengajuan_izin_id', $pengajuan->id)->first();
        $this->assertNotNull($log);
        $this->assertSame('A', $log->status_sebelum);
        $this->assertSame('S', $log->status_sesudah);
        $this->assertSame('izin', $log->metode_sesudah);
        $this->assertSame($fx['dosenUserA']->id, $log->dikoreksi_oleh);
        $this->assertNotNull($log->dikoreksi_pada);

        $fx['sesiDitutupA']->refresh();
        $this->assertSame($originalTanggal, $fx['sesiDitutupA']->tanggal->toDateString());
        $this->assertSame($originalBuka, $fx['sesiDitutupA']->waktu_buka->format('Y-m-d H:i:s'));
        $this->assertSame($originalTutup, $fx['sesiDitutupA']->waktu_tutup->format('Y-m-d H:i:s'));
    }

    public function test_approval_rolls_back_atomically_when_audit_log_fails(): void
    {
        $fx = $this->makeFixture('tx');

        Presensi::query()->create([
            'sesi_presensi_id' => $fx['sesiDitutupA']->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'A',
            'metode' => 'manual',
        ]);

        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiDitutupA']->id,
                'jenis' => 'izin',
                'alasan' => 'Pengujian konsistensi transaksi database.',
                'bukti' => UploadedFile::fake()->image('tx.jpg'),
            ]);
        $pengajuan = PengajuanIzin::query()->firstOrFail();

        PresensiKoreksiLog::creating(function () {
            throw new RuntimeException('Simulasi kegagalan tulis audit log.');
        });

        try {
            $this->withoutExceptionHandling()
                ->actingAs($fx['dosenUserA'])
                ->patch(route('dosen.izin.approve', $pengajuan), ['catatan_peninjau' => 'Tes rollback.']);
            $this->fail('Seharusnya melempar RuntimeException simulasi kegagalan.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulasi kegagalan tulis audit log.', $e->getMessage());
        } finally {
            PresensiKoreksiLog::getEventDispatcher()?->forget('eloquent.creating: '.PresensiKoreksiLog::class);
        }

        $pengajuan->refresh();
        $this->assertSame('menunggu', $pengajuan->status);
        $this->assertDatabaseHas('presensi', [
            'sesi_presensi_id' => $fx['sesiDitutupA']->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'A',
            'metode' => 'manual',
        ]);
    }

    // --- D. Keamanan Bukti Privat (Tests 33-38) ---

    public function test_private_evidence_is_strictly_authorized_and_not_publicly_accessible(): void
    {
        $fx = $this->makeFixture('sec');

        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiAktifA']->id,
                'jenis' => 'sakit',
                'alasan' => 'Dokumen medis rahasia.',
                'bukti' => $this->fakePdf('rahasia.pdf'),
            ]);
        $pengajuan = PengajuanIzin::query()->firstOrFail();

        // Tidak tersimpan di disk public dan tidak bisa diakses via /storage/...
        Storage::disk('public')->assertMissing($pengajuan->bukti_path);
        Storage::disk('private')->assertExists($pengajuan->bukti_path);
        $this->get('/storage/'.$pengajuan->bukti_path)->assertNotFound();

        // Mahasiswa pemilik dapat membuka bukti
        $mhsResp = $this->actingAs($fx['mhsUser1'])->get(route('mahasiswa.izin.bukti', $pengajuan));
        $mhsResp->assertOk();
        $this->assertSame('nosniff', $mhsResp->headers->get('X-Content-Type-Options'));

        // Mahasiswa lain ditolak 403
        $this->actingAs($fx['mhsUser2'])->get(route('mahasiswa.izin.bukti', $pengajuan))->assertForbidden();
        $this->actingAs($fx['outsiderUser'])->get(route('mahasiswa.izin.bukti', $pengajuan))->assertForbidden();

        // Dosen pengampu dapat membuka bukti
        $dosenResp = $this->actingAs($fx['dosenUserA'])->get(route('dosen.izin.bukti', $pengajuan));
        $dosenResp->assertOk();
        $this->assertSame('nosniff', $dosenResp->headers->get('X-Content-Type-Options'));

        // Dosen bukan pengampu ditolak 403
        $this->actingAs($fx['dosenUserB'])->get(route('dosen.izin.bukti', $pengajuan))->assertForbidden();

        // Pengguna peran lain tidak berwenang ditolak 403
        $this->actingAs($fx['admin'])->get(route('dosen.izin.bukti', $pengajuan))->assertForbidden();
        $this->actingAs($fx['admin'])->get(route('mahasiswa.izin.bukti', $pengajuan))->assertForbidden();

        // Halaman detail & JSON tidak membocorkan path fisik penyimpanan
        $detailHtml = $this->actingAs($fx['mhsUser1'])->get(route('mahasiswa.izin.show', $pengajuan))->getContent();
        $this->assertStringNotContainsString($pengajuan->bukti_path, $detailHtml);
        $this->assertArrayNotHasKey('bukti_path', $pengajuan->toArray());
        $this->assertArrayNotHasKey('bukti_disk', $pengajuan->toArray());
    }

    // --- E. Konsistensi Persentase Kehadiran (Tests 39-41) ---

    public function test_approved_izin_and_sakit_do_not_count_as_hadir_in_attendance_percentage(): void
    {
        $fx = $this->makeFixture('pct');
        $calc = app(AttendanceCalculationService::class);

        $sesi3 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $fx['jadwalA']->id,
            'kelas_id' => $fx['kmkA']->kelas_id,
            'dosen_id' => $fx['dosenA']->id,
            'pertemuan_ke' => 4,
            'tanggal' => now()->subDays(14)->toDateString(),
            'kode_sesi' => 'PCT00004',
            'waktu_buka' => now()->subDays(14)->setTime(8, 0),
            'waktu_tutup' => now()->subDays(14)->setTime(9, 0),
            'waktu_ditutup_aktual' => now()->subDays(14)->setTime(9, 0),
            'status' => 'ditutup',
        ]);

        // Sesi ditutup 1 (sesiDitutupA): disetujui Izin -> I
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $fx['sesiDitutupA']->id,
                'jenis' => 'izin',
                'alasan' => 'Izin satu kali.',
                'bukti' => UploadedFile::fake()->image('p1.jpg'),
            ]);
        $izin = PengajuanIzin::query()->where('sesi_presensi_id', $fx['sesiDitutupA']->id)->firstOrFail();
        $this->actingAs($fx['dosenUserA'])->patch(route('dosen.izin.approve', $izin));

        // Sesi ditutup 2 (sesi3): disetujui Sakit -> S
        $this->actingAs($fx['mhsUser1'])
            ->post(route('mahasiswa.izin.store'), [
                'sesi_presensi_id' => $sesi3->id,
                'jenis' => 'sakit',
                'alasan' => 'Sakit satu kali.',
                'bukti' => $this->fakePdf('p2.pdf'),
            ]);
        $sakit = PengajuanIzin::query()->where('sesi_presensi_id', $sesi3->id)->firstOrFail();
        $this->actingAs($fx['dosenUserA'])->patch(route('dosen.izin.approve', $sakit));

        // Sesi ditutup 3 (tutup sesiAktifA) dengan mhs1 Hadir -> H
        Presensi::query()->create([
            'sesi_presensi_id' => $fx['sesiAktifA']->id,
            'mahasiswa_id' => $fx['mhs1']->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => now(),
        ]);
        app(SesiPresensiService::class)->closeSession($fx['sesiAktifA'], $fx['dosenUserA'], false);

        // 1 H, 1 I, 1 S dari 3 sesi ditutup -> 33.33% (I dan S tidak dihitung sebagai Hadir)
        $stat = $calc->calculateForMahasiswa($fx['mhs1'], $fx['kmkA']->id);
        $this->assertSame(3, $stat['total_sesi_ditutup']);
        $this->assertSame(1, $stat['H']);
        $this->assertSame(1, $stat['I']);
        $this->assertSame(1, $stat['S']);
        $this->assertSame(0, $stat['A']);
        $this->assertSame(33.33, $stat['persentase']);
        $this->assertSame('33.33%', $stat['persentase_formatted']);
        $this->assertFalse($stat['memenuhi_batas']);

        $this->actingAs($fx['mhsUser1'])
            ->get(route('mahasiswa.riwayat.index'))
            ->assertOk()
            ->assertSee('33.33%');
    }
}
