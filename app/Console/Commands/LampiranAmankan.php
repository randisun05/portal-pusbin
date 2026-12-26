<?php

namespace App\Console\Commands;

use App\Models\Lampiran;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Pindahkan lampiran lama dari folder publik ke folder privat. Aman diulang: berkas publik baru dihapus
 * setelah salinan privatnya terbukti sama. Dipanggil otomatis oleh migrasi 2026_12_26_000001.
 */
class LampiranAmankan extends Command
{
    protected $signature = 'lampiran:amankan {--periksa : Hanya hitung, tanpa memindahkan}';

    protected $description = 'Pindahkan lampiran kiriman pengguna dari folder publik ke folder privat';

    public function handle(): int
    {
        $publik = Storage::disk('public');
        $privat = Storage::disk(Lampiran::DISK);
        $n = ['pindah' => 0, 'sudah' => 0, 'hilang' => 0, 'gagal' => 0];

        foreach (Lampiran::query()->select('id', 'path')->lazyById() as $l) {
            if (! $publik->exists($l->path)) {
                $n[$privat->exists($l->path) ? 'sudah' : 'hilang']++;

                continue;
            }
            if ($this->option('periksa')) {
                $n['pindah']++;

                continue;
            }
            $sidik = hash_file('sha256', $publik->path($l->path));
            $aliran = $publik->readStream($l->path);
            $ok = is_resource($aliran) && $privat->writeStream($l->path, $aliran);
            if (is_resource($aliran)) {
                fclose($aliran);
            }
            if ($ok && $sidik && hash_file('sha256', $privat->path($l->path)) === $sidik && $publik->delete($l->path)) {
                $n['pindah']++;
            } else {
                $n['gagal']++;
                $this->warn("Lampiran #{$l->id} gagal dipindahkan.");
            }
        }

        $this->info(($this->option('periksa') ? 'Perlu dipindahkan' : 'Dipindahkan') . ": {$n['pindah']}, sudah privat: {$n['sudah']}, berkas tidak ada: {$n['hilang']}, gagal: {$n['gagal']}.");

        return $n['gagal'] ? self::FAILURE : self::SUCCESS;
    }
}
