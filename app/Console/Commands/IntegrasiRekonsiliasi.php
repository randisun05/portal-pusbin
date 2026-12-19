<?php

namespace App\Console\Commands;

use App\Models\IntegrasiDataset;
use App\Models\IntegrasiOutbox;
use App\Models\Pengaturan;
use App\Services\Pusbin\Paket;
use App\Services\Pusbin\PusbinClient;
use Illuminate\Console\Command;

/**
 * POR-04: rekonsiliasi harian. Membandingkan jumlah item yang DSB catat diterima dari POR (GET /ingest/{dataset}/status)
 * dengan jumlah item diterima menurut outbox POR. Hasil tersimpan di pengaturan `integrasi.rekonsiliasi` (tampil di konsol).
 * Catatan: outbox terkirim yang sudah dipangkas retensi membuat angka POR lebih kecil; selisih positif di DSB karena itu wajar.
 */
class IntegrasiRekonsiliasi extends Command
{
    protected $signature = 'integrasi:rekonsiliasi {dataset? : kode dataset; tanpa ini = semua dataset aktif}';

    protected $description = 'Cocokkan jumlah item diterima DSB dengan outbox POR';

    public function handle(PusbinClient $client): int
    {
        $kode = $this->argument('dataset');
        $hasil = [];
        foreach (IntegrasiDataset::when($kode, fn ($q) => $q->where('kode', $kode), fn ($q) => $q->where('aktif', true))->orderBy('kode')->get() as $ds) {
            $por = (int) IntegrasiOutbox::where('dataset', $ds->kode)->whereIn('status', ['terkirim', 'sebagian'])->sum('diterima');
            try {
                $dsb = $client->ambil("/api/v1/ingest/{$ds->kode}/status");
            } catch (\Throwable $e) {
                $hasil[$ds->kode] = ['cocok' => false, 'pesan' => mb_substr($e->getMessage(), 0, 200)];
                $this->warn("{$ds->kode}: {$e->getMessage()}");

                continue;
            }
            $diterima = (int) ($dsb['item_diterima_total'] ?? 0);
            $hasil[$ds->kode] = [
                'cocok' => $diterima === $por,
                'dsb_diterima' => $diterima, 'por_diterima' => $por,
                'dsb_ditolak' => (int) ($dsb['item_ditolak_total'] ?? 0),
                'terakhir' => $dsb['terakhir']['waktu'] ?? null,
            ];
            $this->line("{$ds->kode}: DSB {$diterima}, outbox POR {$por}".($diterima === $por ? ' (cocok)' : ' (SELISIH)'));
        }
        Pengaturan::simpan('integrasi.rekonsiliasi', ['waktu' => now()->toIso8601String(), 'dataset' => $hasil], 'json');

        $cocok = collect($hasil)->every(fn ($h) => $h['cocok']);
        // Catatan untuk integrasi:cek (paket 2.1.0): ringkasan tanpa data pribadi.
        Paket::catatRekonsiliasi($cocok, collect($hasil)->map(fn ($h, $k) => $k.' '.(isset($h['dsb_diterima']) ? $h['dsb_diterima'].' = '.$h['por_diterima'] : 'gagal diambil'))->implode(', ') ?: 'tidak ada dataset aktif');

        return $cocok ? self::SUCCESS : self::FAILURE;
    }
}
