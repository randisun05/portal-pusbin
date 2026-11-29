<?php

namespace App\Console\Commands;

use App\Services\Pusbin\PusbinKonfigurasiException;
use App\Services\Pusbin\PusbinTidakTersedia;
use App\Services\Pusbin\Referensi;
use App\Services\Pusbin\SinkronReferensi;
use Illuminate\Console\Command;

/**
 * Salin referensi baku dari DSB (bertahap). Jadwalkan harian: Schedule::command('integrasi:sinkron-referensi --usulkan=KODEAPP')->dailyAt('02:00');
 */
class IntegrasiSinkronReferensi extends Command
{
    protected $signature = 'integrasi:sinkron-referensi {jenis?* : kode jenis; tanpa ini = semua} {--penuh : abaikan updated_since} {--usulkan= : kode aplikasi; kirim nilai lokal yang belum terpetakan sebagai referensi-usulan}';

    protected $description = 'Salin referensi baku dari DSB (PUSBIN)';

    public function handle(SinkronReferensi $sinkron, Referensi $referensi): int
    {
        $jenis = $this->argument('jenis') ?: null;
        try {
            $hasil = $sinkron->jalankan($jenis, (bool) $this->option('penuh'));
        } catch (PusbinKonfigurasiException|PusbinTidakTersedia $e) {   // POR: pesan singkat, bukan jejak tumpukan
            $this->error('Sinkron referensi gagal: '.$e->getMessage());

            return self::FAILURE;
        }
        foreach ($hasil as $kode => $h) {
            $this->line("{$kode}: {$h['butir']} butir, {$h['alias']} alias");
        }
        if ($app = $this->option('usulkan')) {
            $this->info('Diusulkan ke DSB: '.$referensi->usulkan($app).' nilai lokal (dikirim lewat integrasi:kirim).');
        }

        return self::SUCCESS;
    }
}
