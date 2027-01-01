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
use App\Services\AttendanceReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AttendanceAlfaCalculationTest extends TestCase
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
    private function makeFixture(string $suffix = 'alfa'): array
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 2, 8, 30, 0));

        $admin = $this->makeUser("adm_{$suffix}", User::ROLE_ADMIN);
        $dosenUser = $this->makeUser("dsn_{$suffix}", User::ROLE_DOSEN);
        $mhsUser1 = $this->makeUser("mhs1_{$suffix}", User::ROLE_MAHASISWA);
        $mhsUser2 = $this->makeUser("mhs2_{$suffix}", User::ROLE_MAHASISWA);
        $mhsUserBackdated = $this->makeUser("mhsb_{$suffix}", User::ROLE_MAHASISWA);
        $mhsUserLate = $this->makeUser("mhsl_{$suffix}", User::ROLE_MAHASISWA);

        $prodi = ProgramStudi::query()->create([
            'kode' => 'AF'.strtoupper(substr($suffix, 0, 4)),
            'nama' => 'Teknik Informatika '.$suffix,
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        $kelas = Kelas::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => "KAF-{$suffix}",
            'nama' => "TI-5A-{$suffix}",
            'angkatan' => 2024,
            'semester_aktif' => 5,
            'tahun_ajaran' => '2026/2027',
            'is_active' => true,
        ]);

        $dosen = Dosen::query()->create([
            'user_id' => $dosenUser->id,
            'program_studi_id' => $prodi->id,
            'nidn' => '0955'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT),
            'nama_lengkap' => 'Dosen Uji '.$suffix,
            'status' => 'aktif',
        ]);

        $mk = MataKuliah::query()->create([
            'program_studi_id' => $prodi->id,
            'kode' => 'MAF'.strtoupper(substr($suffix, 0, 3)),
            'nama' => 'Struktur Data '.$suffix,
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
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'R.301',
            'is_active' => true,
        ]);

        $mhs1 = Mahasiswa::query()->create([
            'user_id' => $mhsUser1->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelas->id,
            'nim' => '24801'.substr($suffix, 0, 2),
            'nama_lengkap' => 'Peserta Lengkap '.$suffix,
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mhs2 = Mahasiswa::query()->create([
            'user_id' => $mhsUser2->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelas->id,
            'nim' => '24802'.substr($suffix, 0, 2),
            'nama_lengkap' => 'Peserta Tanpa Catatan '.$suffix,
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mhsBackdated = Mahasiswa::query()->create([
            'user_id' => $mhsUserBackdated->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelas->id,
            'nim' => '24803'.substr($suffix, 0, 2),
            'nama_lengkap' => 'Peserta Mundur '.$suffix,
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        $mhsLate = Mahasiswa::query()->create([
            'user_id' => $mhsUserLate->id,
            'program_studi_id' => $prodi->id,
            'kelas_id' => $kelas->id,
            'nim' => '24804'.substr($suffix, 0, 2),
            'nama_lengkap' => 'Peserta Susulan '.$suffix,
            'angkatan' => 2024,
            'semester' => 5,
            'status' => 'aktif',
        ]);

        // mhs1 & mhs2 terdaftar sejak awal semester
        foreach ([$mhs1, $mhs2] as $m) {
            PesertaKelas::query()->create([
                'kelas_mata_kuliah_id' => $kmk->id,
                'mahasiswa_id' => $m->id,
                'status' => 'aktif',
                'tanggal_daftar' => '2026-09-01',
                'waktu_daftar' => '2026-09-01 08:00:00',
            ]);
        }

        // mhsBackdated didaftarkan mundur ke 2026-10-12 (setelah sesi 1, mulai wajib sesi 2..4)
        $pesertaBackdated = PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $kmk->id,
            'mahasiswa_id' => $mhsBackdated->id,
            'status' => 'aktif',
            'tanggal_daftar' => '2026-10-12',
            'waktu_daftar' => null,
        ]);

        // mhsLate baru terdaftar setelah seluruh sesi tertutup (2026-10-26 08:15:00)
        PesertaKelas::query()->create([
            'kelas_mata_kuliah_id' => $kmk->id,
            'mahasiswa_id' => $mhsLate->id,
            'status' => 'aktif',
            'tanggal_daftar' => '2026-10-26',
            'waktu_daftar' => '2026-10-26 08:15:00',
        ]);

        $sesi1 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'dosen_id' => $dosen->id,
            'pertemuan_ke' => 1,
            'tanggal' => '2026-10-05',
            'kode_sesi' => 'AF1'.strtoupper(substr($suffix, 0, 5)),
            'waktu_buka' => '2026-10-05 08:00:00',
            'waktu_tutup' => '2026-10-05 09:00:00',
            'waktu_ditutup_aktual' => '2026-10-05 09:00:00',
            'status' => 'ditutup',
        ]);

        $sesi2 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'dosen_id' => $dosen->id,
            'pertemuan_ke' => 2,
            'tanggal' => '2026-10-12',
            'kode_sesi' => 'AF2'.strtoupper(substr($suffix, 0, 5)),
            'waktu_buka' => '2026-10-12 08:00:00',
            'waktu_tutup' => '2026-10-12 09:00:00',
            'waktu_ditutup_aktual' => '2026-10-12 09:00:00',
            'status' => 'ditutup',
        ]);

        $sesi3 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'dosen_id' => $dosen->id,
            'pertemuan_ke' => 3,
            'tanggal' => '2026-10-19',
            'kode_sesi' => 'AF3'.strtoupper(substr($suffix, 0, 5)),
            'waktu_buka' => '2026-10-19 08:00:00',
            'waktu_tutup' => '2026-10-19 09:00:00',
            'waktu_ditutup_aktual' => '2026-10-19 09:00:00',
            'status' => 'ditutup',
        ]);

        $sesi4 = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'dosen_id' => $dosen->id,
            'pertemuan_ke' => 4,
            'tanggal' => '2026-10-26',
            'kode_sesi' => 'AF4'.strtoupper(substr($suffix, 0, 5)),
            'waktu_buka' => '2026-10-26 08:00:00',
            'waktu_tutup' => '2026-10-26 09:00:00',
            'waktu_ditutup_aktual' => '2026-10-26 09:00:00',
            'status' => 'ditutup',
        ]);

        // Sesi non-ditutup: belum dibuka (terjadwal), sedang berlangsung (dibuka), dan dibatalkan
        $sesiTerjadwal = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'dosen_id' => $dosen->id,
            'pertemuan_ke' => 5,
            'tanggal' => '2026-11-09',
            'kode_sesi' => 'AFT'.strtoupper(substr($suffix, 0, 5)),
            'waktu_buka' => '2026-11-09 08:00:00',
            'waktu_tutup' => '2026-11-09 09:00:00',
            'status' => 'terjadwal',
        ]);

        $sesiBerlangsung = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'dosen_id' => $dosen->id,
            'pertemuan_ke' => 6,
            'tanggal' => '2026-11-02',
            'kode_sesi' => 'AFB'.strtoupper(substr($suffix, 0, 5)),
            'waktu_buka' => '2026-11-02 08:00:00',
            'waktu_tutup' => '2026-11-02 09:30:00',
            'status' => 'dibuka',
        ]);

        $sesiDibatalkan = SesiPresensi::query()->create([
            'jadwal_perkuliahan_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'dosen_id' => $dosen->id,
            'pertemuan_ke' => 7,
            'tanggal' => '2026-10-29',
            'kode_sesi' => 'AFD'.strtoupper(substr($suffix, 0, 5)),
            'waktu_buka' => '2026-10-29 08:00:00',
            'waktu_tutup' => '2026-10-29 09:00:00',
            'status' => 'dibatalkan',
        ]);

        // mhs1 memiliki keempat status H, I, S, A secara eksplisit pada sesi 1..4
        Presensi::query()->create([
            'sesi_presensi_id' => $sesi1->id,
            'mahasiswa_id' => $mhs1->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => '2026-10-05 08:05:00',
        ]);
        Presensi::query()->create([
            'sesi_presensi_id' => $sesi2->id,
            'mahasiswa_id' => $mhs1->id,
            'status' => 'I',
            'metode' => 'izin',
            'waktu_presensi' => '2026-10-12 08:05:00',
        ]);
        Presensi::query()->create([
            'sesi_presensi_id' => $sesi3->id,
            'mahasiswa_id' => $mhs1->id,
            'status' => 'S',
            'metode' => 'izin',
            'waktu_presensi' => '2026-10-19 08:05:00',
        ]);
        Presensi::query()->create([
            'sesi_presensi_id' => $sesi4->id,
            'mahasiswa_id' => $mhs1->id,
            'status' => 'A',
            'metode' => 'manual',
        ]);

        // mhs2 hanya punya H di sesi 1; sesi 2, 3, 4 TIDAK memiliki catatan presensi -> harus dihitung 3 Alfa
        Presensi::query()->create([
            'sesi_presensi_id' => $sesi1->id,
            'mahasiswa_id' => $mhs2->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => '2026-10-05 08:07:00',
        ]);

        // mhsBackdated punya H di sesi 2; tidak punya catatan pada sesi 3 & 4 -> 2 Alfa; sesi 1 bukan kewajibannya
        Presensi::query()->create([
            'sesi_presensi_id' => $sesi2->id,
            'mahasiswa_id' => $mhsBackdated->id,
            'status' => 'H',
            'metode' => 'kode',
            'waktu_presensi' => '2026-10-12 08:10:00',
        ]);

        return compact(
            'admin',
            'dosenUser',
            'mhsUser1',
            'mhsUser2',
            'mhsUserBackdated',
            'mhsUserLate',
            'prodi',
            'kelas',
            'dosen',
            'mk',
            'kmk',
            'jadwal',
            'mhs1',
            'mhs2',
            'mhsBackdated',
            'mhsLate',
            'pesertaBackdated',
            'sesi1',
            'sesi2',
            'sesi3',
            'sesi4',
            'sesiTerjadwal',
            'sesiBerlangsung',
            'sesiDibatalkan'
        );
    }

    public function test_missing_presensi_on_closed_sessions_counts_as_alfa_across_all_service_methods(): void
    {
        $fx = $this->makeFixture('t1');
        $calc = app(AttendanceCalculationService::class);
        $report = app(AttendanceReportService::class);

        $statMhs2 = $calc->calculateForMahasiswa($fx['mhs2'], $fx['kmk']->id);
        $this->assertSame(1, $statMhs2['H']);
        $this->assertSame(0, $statMhs2['I']);
        $this->assertSame(0, $statMhs2['S']);
        $this->assertSame(3, $statMhs2['A']);
        $this->assertSame(4, $statMhs2['total_sesi_ditutup']);
        $this->assertSame(25.0, $statMhs2['persentase']);
        $this->assertSame('25.00%', $statMhs2['persentase_formatted']);
        $this->assertSame(
            $statMhs2['total_sesi_ditutup'],
            $statMhs2['H'] + $statMhs2['I'] + $statMhs2['S'] + $statMhs2['A']
        );

        // Bandingkan konsistensi dengan calculateForClass & calculateOverall
        // mhs1: 1H 1I 1S 1A (4), mhs2: 1H 0I 0S 3A (4), mhsBackdated: 1H 0I 0S 2A (3), mhsLate: 0/0 (0)
        // Total kelas: H=3, I=1, S=1, A=6, total=11 -> round(3/11*100, 2) = 27.27%
        $classStat = $calc->calculateForClass($fx['kmk']);
        $overallStat = $calc->calculateOverall([$fx['kmk']]);
        $recap = $report->buildRecap(['kelas_id' => $fx['kelas']->id], $fx['dosen']);

        foreach ([$classStat, $overallStat, $recap['summary']] as $summary) {
            $this->assertSame(3, $summary['H']);
            $this->assertSame(1, $summary['I']);
            $this->assertSame(1, $summary['S']);
            $this->assertSame(6, $summary['A']);
            $this->assertSame(11, $summary['total_sesi_ditutup']);
            $this->assertSame(27.27, $summary['persentase']);
            $this->assertSame('27.27%', $summary['persentase_formatted']);
            $this->assertSame(
                $summary['total_sesi_ditutup'],
                $summary['H'] + $summary['I'] + $summary['S'] + $summary['A']
            );
        }

        // Daftar kehadiran Dosen menampilkan mhs2 sebagai Alfa pada sesi 3 yang tidak memiliki catatan
        $this->actingAs($fx['dosenUser'])
            ->get(route('dosen.sesi.kehadiran', ['sesi' => $fx['sesi3']->id, 'status' => 'A']))
            ->assertOk()
            ->assertSee($fx['mhs2']->nama_lengkap)
            ->assertSee($fx['mhsBackdated']->nama_lengkap)
            ->assertDontSee($fx['mhs1']->nama_lengkap)
            ->assertDontSee($fx['mhsLate']->nama_lengkap);
    }

    public function test_backdated_enrollment_is_calculated_from_effective_obligation_date(): void
    {
        $fx = $this->makeFixture('t2');
        $calc = app(AttendanceCalculationService::class);

        // mhsBackdated terdaftar mundur 2026-10-12 (waktu_daftar null -> startOfDay 2026-10-12 00:00:00)
        // Wajib: sesi 2 (H), sesi 3 (tanpa catatan -> A), sesi 4 (tanpa catatan -> A). Tidak wajib: sesi 1 (2026-10-05)
        $stat = $calc->calculateForMahasiswa($fx['mhsBackdated'], $fx['kmk']->id);
        $this->assertSame(3, $stat['total_sesi_ditutup']);
        $this->assertSame(1, $stat['H']);
        $this->assertSame(0, $stat['I']);
        $this->assertSame(0, $stat['S']);
        $this->assertSame(2, $stat['A']);
        $this->assertSame(33.33, $stat['persentase']);
        $this->assertSame('33.33%', $stat['persentase_formatted']);
        $this->assertSame(3, $stat['H'] + $stat['I'] + $stat['S'] + $stat['A']);
    }

    public function test_student_enrolled_after_session_start_is_not_obliged_or_counted_alfa(): void
    {
        $fx = $this->makeFixture('t3');
        $calc = app(AttendanceCalculationService::class);

        // mhsLate terdaftar 2026-10-26 08:15:00 (setelah sesi 4 mulai 08:00:00)
        $stat = $calc->calculateForMahasiswa($fx['mhsLate'], $fx['kmk']->id);
        $this->assertSame(0, $stat['total_sesi_ditutup']);
        $this->assertSame(0, $stat['H']);
        $this->assertSame(0, $stat['I']);
        $this->assertSame(0, $stat['S']);
        $this->assertSame(0, $stat['A']);
        $this->assertNull($stat['persentase']);
        $this->assertSame('-', $stat['persentase_formatted']);
    }

    public function test_upcoming_ongoing_and_cancelled_sessions_are_never_counted_as_alfa(): void
    {
        $fx = $this->makeFixture('t4');
        $calc = app(AttendanceCalculationService::class);

        // Bahkan jika sesi terjadwal, dibuka, dan dibatalkan diteruskan langsung ke calculateFromLoadedData()
        $mixedSessions = collect([
            $fx['sesiTerjadwal'],
            $fx['sesiBerlangsung'],
            $fx['sesiDibatalkan'],
        ]);

        $peserta2 = PesertaKelas::query()
            ->where('kelas_mata_kuliah_id', $fx['kmk']->id)
            ->where('mahasiswa_id', $fx['mhs2']->id)
            ->firstOrFail();

        $statLoaded = $calc->calculateFromLoadedData($peserta2, $mixedSessions, collect());
        $this->assertSame(0, $statLoaded['total_sesi_ditutup']);
        $this->assertSame(0, $statLoaded['A']);
        $this->assertNull($statLoaded['persentase']);
        $this->assertSame('-', $statLoaded['persentase_formatted']);

        // Pada perhitungan penuh, total sesi wajib mhs2 tetap hanya 4 (sesi 1..4), bukan 7
        $statFull = $calc->calculateForMahasiswa($fx['mhs2'], $fx['kmk']->id);
        $this->assertSame(4, $statFull['total_sesi_ditutup']);
        $this->assertSame(3, $statFull['A']);
    }

    public function test_existing_h_i_s_a_records_are_never_altered(): void
    {
        $fx = $this->makeFixture('t5');
        $calc = app(AttendanceCalculationService::class);

        $stat = $calc->calculateForMahasiswa($fx['mhs1'], $fx['kmk']->id);
        $this->assertSame(4, $stat['total_sesi_ditutup']);
        $this->assertSame(1, $stat['H']);
        $this->assertSame(1, $stat['I']);
        $this->assertSame(1, $stat['S']);
        $this->assertSame(1, $stat['A']);
        $this->assertSame(25.0, $stat['persentase']); // hanya H yang dihitung sebagai kehadiran

        $this->assertDatabaseHas('presensi', ['sesi_presensi_id' => $fx['sesi1']->id, 'mahasiswa_id' => $fx['mhs1']->id, 'status' => 'H', 'metode' => 'kode']);
        $this->assertDatabaseHas('presensi', ['sesi_presensi_id' => $fx['sesi2']->id, 'mahasiswa_id' => $fx['mhs1']->id, 'status' => 'I', 'metode' => 'izin']);
        $this->assertDatabaseHas('presensi', ['sesi_presensi_id' => $fx['sesi3']->id, 'mahasiswa_id' => $fx['mhs1']->id, 'status' => 'S', 'metode' => 'izin']);
        $this->assertDatabaseHas('presensi', ['sesi_presensi_id' => $fx['sesi4']->id, 'mahasiswa_id' => $fx['mhs1']->id, 'status' => 'A', 'metode' => 'manual']);
    }

    public function test_opening_reports_dashboards_recap_csv_and_print_does_not_create_presensi_records(): void
    {
        $fx = $this->makeFixture('t6');
        $initialCount = Presensi::query()->count();

        // Hitung melalui service
        $calc = app(AttendanceCalculationService::class);
        $calc->calculateForMahasiswa($fx['mhs2'], $fx['kmk']->id);
        $calc->calculateForClass($fx['kmk']);
        $calc->calculateOverall([$fx['kmk']]);

        // Buka seluruh halaman dashboard, daftar kehadiran, rekap, laporan, CSV, dan cetak
        $this->actingAs($fx['admin'])->get(route('admin.dashboard'))->assertOk()->assertSee('27.27%');
        $this->actingAs($fx['admin'])->get(route('admin.laporan.index'))->assertOk()->assertSee('27.27%');
        $this->actingAs($fx['admin'])->get(route('admin.laporan.print'))->assertOk()->assertSee('27.27%');
        $this->actingAs($fx['admin'])->get(route('admin.laporan.csv'))->assertOk()->streamedContent();
        $this->actingAs($fx['admin'])->get(route('admin.mahasiswa.show', $fx['mhs2']))->assertOk()->assertSee('1/4 hadir (25.00%)');

        $this->actingAs($fx['dosenUser'])->get(route('dosen.dashboard'))->assertOk()->assertSee('27.27%');
        $this->actingAs($fx['dosenUser'])->get(route('dosen.kehadiran.index'))->assertOk();
        $this->actingAs($fx['dosenUser'])->get(route('dosen.sesi.kehadiran', $fx['sesi3']))->assertOk();
        $this->actingAs($fx['dosenUser'])->get(route('dosen.rekap.index'))->assertOk()->assertSee('27.27%');
        $this->actingAs($fx['dosenUser'])->get(route('dosen.rekap.print'))->assertOk()->assertSee('27.27%');
        $this->actingAs($fx['dosenUser'])->get(route('dosen.rekap.csv'))->assertOk()->streamedContent();

        $this->actingAs($fx['mhsUser2'])->get(route('mahasiswa.dashboard'))->assertOk()->assertSee('25.00%');
        $this->actingAs($fx['mhsUser2'])->get(route('mahasiswa.riwayat.index'))->assertOk()->assertSee('25.00%');

        $this->assertSame($initialCount, Presensi::query()->count());
        $this->assertDatabaseMissing('presensi', [
            'sesi_presensi_id' => $fx['sesi3']->id,
            'mahasiswa_id' => $fx['mhs2']->id,
        ]);
    }

    public function test_h_plus_i_plus_s_plus_a_always_equals_total_obliged_closed_sessions(): void
    {
        $fx = $this->makeFixture('t7');
        $calc = app(AttendanceCalculationService::class);
        $recap = app(AttendanceReportService::class)->buildRecap([], null);

        foreach ([$fx['mhs1'], $fx['mhs2'], $fx['mhsBackdated'], $fx['mhsLate']] as $mhs) {
            $stat = $calc->calculateForMahasiswa($mhs, $fx['kmk']->id);
            $this->assertSame(
                $stat['total_sesi_ditutup'],
                $stat['H'] + $stat['I'] + $stat['S'] + $stat['A']
            );
        }

        foreach ($recap['rows'] as $row) {
            $this->assertSame(
                $row['total_sesi_ditutup'],
                $row['H'] + $row['I'] + $row['S'] + $row['A']
            );
        }

        $this->assertSame(
            $recap['summary']['total_sesi_ditutup'],
            $recap['summary']['H'] + $recap['summary']['I'] + $recap['summary']['S'] + $recap['summary']['A']
        );
    }
}
