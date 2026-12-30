<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\SubmitKodePresensiRequest;
use App\Models\Presensi;
use App\Models\SesiPresensi;
use App\Services\SesiPresensiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class PresensiController extends Controller
{
    private const MAX_ATTEMPTS_PER_USER = 5;

    private const MAX_ATTEMPTS_PER_IP = 15;

    private const DECAY_SECONDS = 600;

    public function create(Request $request, SesiPresensiService $service): View
    {
        $service->closeExpiredSessions();

        $user = $request->user();
        $mahasiswa = $user->mahasiswa;
        abort_unless($mahasiswa !== null, 403, 'Profil mahasiswa belum terhubung.');

        $kelasMkIds = $mahasiswa->kelasMataKuliah()
            ->where('kelas_mata_kuliah.is_active', true)
            ->pluck('kelas_mata_kuliah.id');

        $sesiAktifList = collect();
        $sudahPresensiIds = [];

        if ($kelasMkIds->isNotEmpty()) {
            $sesiAktifList = SesiPresensi::query()
                ->with(['jadwal.kelasMataKuliah.mataKuliah', 'jadwal.kelasMataKuliah.dosen', 'jadwal.kelasMataKuliah.kelas'])
                ->open()
                ->whereHas('jadwal', fn ($q) => $q->whereIn('kelas_mata_kuliah_id', $kelasMkIds))
                ->orderBy('waktu_tutup')
                ->get();

            if ($sesiAktifList->isNotEmpty()) {
                $sudahPresensiIds = Presensi::query()
                    ->where('mahasiswa_id', $mahasiswa->id)
                    ->whereIn('sesi_presensi_id', $sesiAktifList->pluck('id')->all())
                    ->pluck('sesi_presensi_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }
        }

        $userKey = $this->userLimiterKey($user->id);
        $sisaPercobaan = RateLimiter::remaining($userKey, self::MAX_ATTEMPTS_PER_USER);
        $terkunciDetik = RateLimiter::tooManyAttempts($userKey, self::MAX_ATTEMPTS_PER_USER)
            ? RateLimiter::availableIn($userKey)
            : 0;

        return view('mahasiswa.presensi.create', compact(
            'mahasiswa',
            'sesiAktifList',
            'sudahPresensiIds',
            'sisaPercobaan',
            'terkunciDetik'
        ));
    }

    public function store(SubmitKodePresensiRequest $request, SesiPresensiService $service): RedirectResponse
    {
        $user = $request->user();
        $mahasiswa = $user->mahasiswa;
        abort_unless($mahasiswa !== null, 403, 'Profil mahasiswa belum terhubung.');

        $userKey = $this->userLimiterKey($user->id);
        $ipKey = $this->ipLimiterKey((string) $request->ip());

        if (
            RateLimiter::tooManyAttempts($userKey, self::MAX_ATTEMPTS_PER_USER)
            || RateLimiter::tooManyAttempts($ipKey, self::MAX_ATTEMPTS_PER_IP)
        ) {
            $seconds = max(
                RateLimiter::availableIn($userKey),
                RateLimiter::availableIn($ipKey)
            );
            $menit = max(1, (int) ceil($seconds / 60));

            return back()
                ->withInput($request->only([]))
                ->withErrors([
                    'kode_sesi' => "Terlalu banyak percobaan kode yang salah. Silakan coba kembali dalam sekitar {$menit} menit.",
                ]);
        }

        $result = $service->submitCode(
            $mahasiswa,
            (string) $request->validated('kode_sesi'),
            $request->ip(),
            $request->userAgent()
        );

        if (! $result['ok']) {
            if (in_array($result['reason'] ?? '', ['invalid_code', 'expired', 'closed', 'not_participant'], true)) {
                RateLimiter::hit($userKey, self::DECAY_SECONDS);
                RateLimiter::hit($ipKey, self::DECAY_SECONDS);
            }

            return back()
                ->withErrors(['kode_sesi' => $result['message']]);
        }

        RateLimiter::clear($userKey);

        $mkNama = $result['sesi']?->jadwal?->kelasMataKuliah?->mataKuliah?->nama ?? 'Perkuliahan';

        return redirect()
            ->route('mahasiswa.riwayat.index')
            ->with('status', "Presensi {$mkNama} berhasil dicatat dengan status Hadir.");
    }

    private function userLimiterKey(int $userId): string
    {
        return "presensi-kode:user:{$userId}";
    }

    private function ipLimiterKey(string $ip): string
    {
        return 'presensi-kode:ip:'.hash('sha256', $ip);
    }
}
