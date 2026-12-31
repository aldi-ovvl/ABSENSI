<?php

namespace App\Http\Controllers;

use App\Models\PengajuanIzin;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengajuanIzinBuktiController extends Controller
{
    private const ALLOWED_DISKS = ['private', 'local'];

    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'application/pdf',
    ];

    public function show(PengajuanIzin $pengajuanIzin): StreamedResponse
    {
        $pengajuanIzin->loadMissing(['kelasMataKuliah', 'sesi.jadwal.kelasMataKuliah']);

        Gate::authorize('viewEvidence', $pengajuanIzin);

        $disk = in_array($pengajuanIzin->bukti_disk, self::ALLOWED_DISKS, true)
            ? $pengajuanIzin->bukti_disk
            : 'private';

        $path = (string) $pengajuanIzin->bukti_path;
        if (
            $path === ''
            || str_contains($path, '..')
            || str_contains($path, '\\')
            || str_starts_with($path, '/')
        ) {
            abort(404, 'File bukti pendukung tidak ditemukan.');
        }

        $storage = Storage::disk($disk);
        if (! $storage->exists($path)) {
            abort(404, 'File bukti pendukung tidak tersedia.');
        }

        $mime = strtolower((string) $pengajuanIzin->bukti_mime);
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            $mime = 'application/octet-stream';
        }

        $safeName = basename((string) ($pengajuanIzin->bukti_nama_asli ?: 'bukti-pengajuan'));
        $safeName = preg_replace('/[^\w.\- ()]/u', '_', $safeName) ?: 'bukti-pengajuan';

        return $storage->response(
            $path,
            $safeName,
            [
                'Content-Type' => $mime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]
        );
    }
}
