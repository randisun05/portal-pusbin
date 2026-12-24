<?php

namespace App\Console\Commands;

use App\Models\IntegrasiDataset;
use App\Models\Pengaturan;
use App\Services\Pusbin\Paket;
use App\Services\Pusbin\Rekonsiliasi;
use Illuminate\Console\Command;

/**
 * POR-04: rekonsiliasi harian. Membandingkan jumlah item yang DSB catat diterima dari POR (GET /ingest/{dataset}/status)
 * dengan jumlah item diterima menurut outbox POR. Hasil tersimpan di pengaturan `integrasi.rekonsiliasi` (tampil di konsol).
 * Hanya 30 hari terakhir dan hanya "DSB lebih sedikit" yang dianggap selisih (aturan di App\Services\Pusbin\Rekonsiliasi).
 */
class IntegrasiRekonsiliasi extends Command
{
    protected $signature = 'integrasi:rekonsiliasi {dataset? : kode dataset; tanpa ini = semua dataset aktif}';

    protected $description = 'Cocokkan jumlah item diterima DSB dengan outbox POR';

    public function handle(Rekonsiliasi $rekonsiliasi): int
    {
        $kode = $this->argument('dataset');
        $hasil = [];
        foreach (IntegrasiDataset::when($kode, fn ($q) => $q->where('kode', $kode), fn ($q) => $q->where('aktif', true))->orderBy('kode')->get() as $ds) {
            try {
                $r = $rekonsiliasi->periksa($ds->kode);
            } catch (\Throwable $e) {
                $hasil[$ds->kode] = ['cocok' => false, 'pesan' => mb_substr($e->getMessage(), 0, 200)];
                $this->warn("{$ds->kode}: {$e->getMessage()}");

                continue;
            }
            $hasil[$ds->kode] = [
                'cocok' => $r['cocok'], 'pesan' => implode('; ', $r['catatan']) ?: null,
                'dsb_diterima' => $r['dsb'], 'por_diterima' => $r['aplikasi'],
                'dsb_ditolak' => $r['ditolak_dsb'], 'hari' => $r['hari'],
                'terakhir' => $r['terakhir'],
            ];
            $this->line("{$ds->kode}: DSB {$r['dsb']}, outbox POR {$r['aplikasi']} ({$r['hari']} hari terakhir)".($r['cocok'] ? ' (cocok)' : ' (SELISIH: '.implode('; ', $r['catatan']).')'));
        }
        Pengaturan::simpan('integrasi.rekonsiliasi', ['waktu' => now()->toIso8601String(), 'dataset' => $hasil], 'json');

        $cocok = collect($hasil)->every(fn ($h) => $h['cocok']);
        // Catatan untuk integrasi:cek (paket 2.1.0): ringkasan tanpa data pribadi.
        Paket::catatRekonsiliasi($cocok, collect($hasil)->map(fn ($h, $k) => $k.' '.(isset($h['dsb_diterima']) ? 'DSB '.$h['dsb_diterima'].', POR '.$h['por_diterima'] : 'gagal diambil'))->implode(', ') ?: 'tidak ada dataset aktif');

        return $cocok ? self::SUCCESS : self::FAILURE;
    }
}
