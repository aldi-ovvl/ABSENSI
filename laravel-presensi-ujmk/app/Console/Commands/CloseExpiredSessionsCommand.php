<?php

namespace App\Console\Commands;

use App\Services\SesiPresensiService;
use Illuminate\Console\Command;

class CloseExpiredSessionsCommand extends Command
{
    protected $signature = 'sesi:tutup-kedaluwarsa';

    protected $description = 'Menutup otomatis sesi presensi yang melewati waktu berakhir dan mencatat Alfa bagi peserta wajib yang belum presensi.';

    public function handle(SesiPresensiService $service): int
    {
        $result = $service->closeExpiredSessions();

        $this->info(sprintf(
            'Selesai: %d sesi ditutup otomatis, %d catatan Alfa baru dibuat.',
            $result['closed_sessions'],
            $result['created_alfa']
        ));

        return self::SUCCESS;
    }
}
