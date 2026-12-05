<?php

namespace App\Console\Commands;

use App\Services\Pusbin\SinkronJadwalUkom;
use Illuminate\Console\Command;

/** Salin jadwal uji kompetensi dari DSB (G6). Dijadwalkan per jam. */
class IntegrasiSinkronJadwalUkom extends Command
{
    protected $signature = 'integrasi:sinkron-jadwal-ukom {--penuh : abaikan updated_since}';

    protected $description = 'Salin jadwal uji kompetensi dari DSB (PUSBIN)';

    public function handle(SinkronJadwalUkom $sinkron): int
    {
        try {
            $this->info($sinkron->jalankan((bool) $this->option('penuh')).' jadwal diterima dari Dashboard.');
        } catch (\Throwable $e) {
            $this->warn('Sinkron jadwal ukom gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
