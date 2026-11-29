<?php

namespace App\Jobs;

use App\Models\IntegrasiOutbox;
use App\Services\Pusbin\Outbox;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Mengirim SATU baris outbox ke DSB (paket v2). Jadwal ulang dicatat di baris outbox itu (jadwal_berikut) dan dijalankan oleh
 * `integrasi:kirim` (terjadwal tiap menit), jadi job tidak perlu diulang oleh antrean.
 * POR (Laravel 9): trait antrean klasik menggantikan Illuminate\Foundation\Queue\Queueable milik Laravel 11.
 *
 *   KirimKePusbin::dispatch($baris->id)->afterCommit();
 */
class KirimKePusbin implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public function __construct(public int $outboxId)
    {
    }

    public function handle(Outbox $outbox): void
    {
        $baris = IntegrasiOutbox::find($this->outboxId);
        if ($baris && in_array($baris->status, IntegrasiOutbox::STATUS_TERBUKA, true)) {
            $outbox->kirim($baris);
        }
    }
}
