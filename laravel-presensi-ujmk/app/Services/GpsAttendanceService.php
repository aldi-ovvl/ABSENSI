<?php

namespace App\Services;

use App\Models\PengaturanSistem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GpsAttendanceService
{
    public const KEY_ENABLED = 'fitur_gps_aktif';

    public const KEY_LATITUDE = 'gps_campus_latitude';

    public const KEY_LONGITUDE = 'gps_campus_longitude';

    public const KEY_RADIUS = 'radius_gps_default_meter';

    public const DEFAULT_RADIUS_METER = 100;

    /**
     * Batas akurasi GPS maksimum yang diterima server (meter).
     * Nilai 100 meter cukup realistis untuk perangkat seluler di dalam ruangan kampus,
     * sambil tetap menolak perkiraan kasar berbasis menara seluler/IP.
     */
    public const MAX_ACCURACY_METER = 100.0;

    private const EARTH_RADIUS_METER = 6371000.0;

    /**
     * @return array{
     *     enabled: bool,
     *     latitude: float|null,
     *     longitude: float|null,
     *     radius_meter: int,
     *     max_accuracy_meter: float
     * }
     */
    public function getSettings(): array
    {
        $rows = PengaturanSistem::query()
            ->whereIn('kunci', [
                self::KEY_ENABLED,
                self::KEY_LATITUDE,
                self::KEY_LONGITUDE,
                self::KEY_RADIUS,
            ])
            ->pluck('nilai', 'kunci');

        $enabledRaw = $rows->get(self::KEY_ENABLED, 'false');
        $enabled = filter_var($enabledRaw, FILTER_VALIDATE_BOOLEAN);

        $latRaw = $rows->get(self::KEY_LATITUDE);
        $lonRaw = $rows->get(self::KEY_LONGITUDE);
        $radiusRaw = $rows->get(self::KEY_RADIUS);

        $latitude = ($latRaw !== null && $latRaw !== '' && is_numeric($latRaw)) ? (float) $latRaw : null;
        $longitude = ($lonRaw !== null && $lonRaw !== '' && is_numeric($lonRaw)) ? (float) $lonRaw : null;
        $radius = ($radiusRaw !== null && $radiusRaw !== '' && is_numeric($radiusRaw) && (int) $radiusRaw > 0)
            ? (int) $radiusRaw
            : self::DEFAULT_RADIUS_METER;

        return [
            'enabled' => $enabled,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'radius_meter' => $radius,
            'max_accuracy_meter' => self::MAX_ACCURACY_METER,
        ];
    }

    /**
     * @param  array{
     *     fitur_gps_aktif: bool|int|string,
     *     gps_campus_latitude: float|string|null,
     *     gps_campus_longitude: float|string|null,
     *     radius_gps_default_meter: int|string
     * }  $data
     * @return array{
     *     enabled: bool,
     *     latitude: float|null,
     *     longitude: float|null,
     *     radius_meter: int,
     *     max_accuracy_meter: float
     * }
     */
    public function updateSettings(array $data, ?User $actor = null): array
    {
        $enabled = filter_var($data['fitur_gps_aktif'], FILTER_VALIDATE_BOOLEAN);
        $latitude = isset($data['gps_campus_latitude']) && $data['gps_campus_latitude'] !== ''
            ? (string) round((float) $data['gps_campus_latitude'], 7)
            : null;
        $longitude = isset($data['gps_campus_longitude']) && $data['gps_campus_longitude'] !== ''
            ? (string) round((float) $data['gps_campus_longitude'], 7)
            : null;
        $radius = (int) $data['radius_gps_default_meter'];

        DB::transaction(function () use ($enabled, $latitude, $longitude, $radius, $actor): void {
            $entries = [
                [
                    'kunci' => self::KEY_ENABLED,
                    'nilai' => $enabled ? 'true' : 'false',
                    'tipe' => 'boolean',
                    'grup' => 'presensi',
                    'keterangan' => 'Aktifkan validasi lokasi GPS saat mahasiswa presensi dengan kode sesi',
                ],
                [
                    'kunci' => self::KEY_LATITUDE,
                    'nilai' => $latitude,
                    'tipe' => 'float',
                    'grup' => 'presensi',
                    'keterangan' => 'Latitude titik koordinat kampus (-90 sampai 90)',
                ],
                [
                    'kunci' => self::KEY_LONGITUDE,
                    'nilai' => $longitude,
                    'tipe' => 'float',
                    'grup' => 'presensi',
                    'keterangan' => 'Longitude titik koordinat kampus (-180 sampai 180)',
                ],
                [
                    'kunci' => self::KEY_RADIUS,
                    'nilai' => (string) $radius,
                    'tipe' => 'integer',
                    'grup' => 'presensi',
                    'keterangan' => 'Radius lokasi GPS kampus yang diizinkan (meter)',
                ],
            ];

            foreach ($entries as $entry) {
                PengaturanSistem::query()->updateOrCreate(
                    ['kunci' => $entry['kunci']],
                    [...$entry, 'updated_by' => $actor?->id]
                );
            }
        });

        return $this->getSettings();
    }

    /**
     * Menghitung jarak dua titik koordinat bumi menggunakan rumus Haversine (satuan meter).
     */
    public function calculateDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $deltaPhi = deg2rad($lat2 - $lat1);
        $deltaLambda = deg2rad($lon2 - $lon1);

        $a = sin($deltaPhi / 2) ** 2
            + cos($phi1) * cos($phi2) * (sin($deltaLambda / 2) ** 2);

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return round(self::EARTH_RADIUS_METER * $c, 2);
    }

    /**
     * Validasi lokasi GPS mahasiswa di server. Mengabaikan seluruh nilai jarak yang dikirim browser.
     *
     * @param  array{latitude?: mixed, longitude?: mixed, akurasi_meter?: mixed}|null  $gpsPayload
     * @return array{
     *     ok: bool,
     *     gps_required: bool,
     *     reason?: string,
     *     message?: string,
     *     data: array{latitude: float, longitude: float, akurasi_meter: float, jarak_meter: float}|null
     * }
     */
    public function validateSubmissionLocation(?array $gpsPayload): array
    {
        $settings = $this->getSettings();

        if (! $settings['enabled']) {
            return [
                'ok' => true,
                'gps_required' => false,
                'data' => null,
            ];
        }

        if ($settings['latitude'] === null || $settings['longitude'] === null) {
            return [
                'ok' => false,
                'gps_required' => true,
                'reason' => 'gps_misconfigured',
                'message' => 'Koordinat lokasi kampus belum diatur oleh Admin. Presensi GPS belum dapat digunakan.',
                'data' => null,
            ];
        }

        $latRaw = $gpsPayload['latitude'] ?? null;
        $lonRaw = $gpsPayload['longitude'] ?? null;
        $accRaw = $gpsPayload['akurasi_meter'] ?? null;

        if (
            $latRaw === null || $latRaw === ''
            || $lonRaw === null || $lonRaw === ''
            || $accRaw === null || $accRaw === ''
        ) {
            return [
                'ok' => false,
                'gps_required' => true,
                'reason' => 'gps_required',
                'message' => 'Lokasi GPS wajib tersedia untuk melakukan presensi. Izinkan akses lokasi pada browser lalu coba kembali.',
                'data' => null,
            ];
        }

        if (! is_numeric($latRaw) || ! is_numeric($lonRaw) || ! is_numeric($accRaw)) {
            return [
                'ok' => false,
                'gps_required' => true,
                'reason' => 'gps_invalid',
                'message' => 'Format koordinat atau akurasi GPS tidak valid.',
                'data' => null,
            ];
        }

        $latitude = (float) $latRaw;
        $longitude = (float) $lonRaw;
        $accuracy = (float) $accRaw;

        if (
            ! is_finite($latitude) || ! is_finite($longitude) || ! is_finite($accuracy)
            || $latitude < -90.0 || $latitude > 90.0
            || $longitude < -180.0 || $longitude > 180.0
        ) {
            return [
                'ok' => false,
                'gps_required' => true,
                'reason' => 'gps_invalid',
                'message' => 'Koordinat GPS berada di luar rentang valid (latitude -90..90, longitude -180..180).',
                'data' => null,
            ];
        }

        if ($accuracy <= 0.0 || $accuracy > $settings['max_accuracy_meter']) {
            return [
                'ok' => false,
                'gps_required' => true,
                'reason' => 'gps_accuracy',
                'message' => sprintf(
                    'Akurasi GPS (%s meter) tidak memenuhi batas maksimal %s meter. Pindah ke area sinyal lebih baik lalu coba lagi.',
                    number_format(max(0, $accuracy), 1, '.', ''),
                    number_format($settings['max_accuracy_meter'], 0, '.', '')
                ),
                'data' => null,
            ];
        }

        $distance = $this->calculateDistanceMeters(
            $latitude,
            $longitude,
            $settings['latitude'],
            $settings['longitude']
        );

        if ($distance > (float) $settings['radius_meter']) {
            return [
                'ok' => false,
                'gps_required' => true,
                'reason' => 'outside_radius',
                'message' => sprintf(
                    'Lokasi Anda berada di luar radius kampus (%s meter dari kampus, batas maksimal %d meter).',
                    number_format($distance, 2, '.', ''),
                    $settings['radius_meter']
                ),
                'data' => null,
            ];
        }

        return [
            'ok' => true,
            'gps_required' => true,
            'data' => [
                'latitude' => round($latitude, 7),
                'longitude' => round($longitude, 7),
                'akurasi_meter' => round($accuracy, 2),
                'jarak_meter' => $distance,
            ],
        ];
    }
}
