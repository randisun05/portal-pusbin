<?php

namespace App\Console\Commands;

use App\Models\Absensi;
use App\Models\Konsultasi;
use App\Models\ReferensiJenis;
use App\Services\Pusbin\Referensi;
use Illuminate\Console\Command;

/**
 * POR-02: backfill instansi/jabatan peserta (absensis) dan konsultasi ke referensi baku.
 * Teks dinormalkan -> dicocokkan (peta lokal, alias PUSBIN, nama baku) -> sisanya masuk antrean konsol (jumlah dihitung ulang, aman diulang).
 * Usulan alias ke PUSBIN dikirim admin dari konsol Integrasi > Referensi.
 */
class IntegrasiNormalisasiPeserta extends Command
{
    protected $signature = 'integrasi:normalisasi-peserta';

    protected $description = 'Petakan teks instansi/jabatan peserta dan konsultasi ke referensi baku, laporkan persentase terpetakan';

    public function handle(Referensi $referensi): int
    {
        $this->petakan($referensi, 'instansi', 'Instansi', [
            [Absensi::class, 'instansi', 'instansi_item_id'],
            [Konsultasi::class, 'instansi', 'instansi_item_id'],
        ]);
        // T-16: jabatan yang dinyatakan peserta "bukan jabatan fungsional" di luar referensi JF -> tidak dipetakan/diusulkan.
        $this->petakan($referensi, 'jabatan-fungsional', 'Jabatan', [
            [Absensi::class, 'jabatan', 'jabatan_item_id', 'jabatan_bukan_jf'],
        ]);

        return self::SUCCESS;
    }

    /** @param  array<int, array{0: class-string, 1: string, 2: string, 3?: string}>  $sumber  [model, kolom teks, kolom item, kolom pengecualian] */
    private function petakan(Referensi $referensi, string $jenisKode, string $label, array $sumber): void
    {
        if (! ReferensiJenis::where('kode', $jenisKode)->exists()) {
            $this->warn("{$label}: referensi {$jenisKode} belum disinkron, dilewati.");

            return;
        }

        // Jumlah kemunculan per teks normal, digabung dari semua tabel sumber.
        $jumlah = [];
        $contoh = [];
        $q = fn (array $src) => $src[0]::query()->whereNotNull($src[1])->when($src[3] ?? null, fn ($w, $kecuali) => $w->where($kecuali, false));
        foreach ($sumber as $src) {
            [, $kolom] = $src;
            $q($src)->selectRaw("{$kolom} as teks, count(*) as n")->groupBy($kolom)
                ->get()->each(function ($b) use (&$jumlah, &$contoh) {
                    $normal = Referensi::normal($b->teks);
                    if ($normal === '') {
                        return;
                    }
                    $jumlah[$normal] = ($jumlah[$normal] ?? 0) + (int) $b->n;
                    $contoh[$normal] ??= $b->teks;
                });
        }

        $petaItem = [];
        foreach ($jumlah as $normal => $n) {
            if ($item = $referensi->catat($jenisKode, $contoh[$normal], $n, mutlak: true)) {
                $petaItem[$normal] = $item->id;
            }
        }

        $total = 0;
        $terpetakan = 0;
        $bukanJf = 0;
        foreach ($sumber as $src) {
            [$model, $kolom, $kolomItem] = $src;
            $q($src)->select(['id', $kolom, $kolomItem])->chunkById(500, function ($baris) use ($kolom, $kolomItem, $petaItem, $model) {
                foreach ($baris as $b) {
                    $id = $petaItem[Referensi::normal($b->{$kolom})] ?? null;
                    if ($id && (int) $b->{$kolomItem} !== $id) {
                        $model::whereKey($b->id)->update([$kolomItem => $id]);   // tanpa event: backfill sistem, teks asli tidak diubah
                    }
                }
            });
            $total += $model::query()->count();
            $terpetakan += $model::query()->whereNotNull($kolomItem)->count();
            if ($kecuali = $src[3] ?? null) {
                $bukanJf += $model::query()->where($kecuali, true)->count();
            }
        }

        // Antrean dihitung ulang: teks "menunggu" yang tidak lagi muncul di sumber (mis. kini dinyatakan bukan JF) dibuang
        // agar tidak diusulkan ke DSB. Status lain (diusulkan/terpetakan/ditolak) tidak disentuh.
        $jenisId = \App\Models\ReferensiJenis::kode($jenisKode)?->id;
        $dibuang = \App\Models\ReferensiPetaLokal::where('jenis_id', $jenisId)->where('status', 'menunggu')
            ->whereNotIn('nilai_normal', array_keys($jumlah) ?: [''])->delete();

        // Teks yang ditolak admin DSB (status `ditolak`, mis. jabatan pelaksana yang bukan JF) tidak dihitung sebagai antrean.
        $ditolak = \App\Models\ReferensiPetaLokal::where('jenis_id', \App\Models\ReferensiJenis::kode($jenisKode)?->id)
            ->where('status', 'ditolak')->pluck('nilai_normal')->intersect(array_keys($jumlah))->count();
        $persen = $total ? round($terpetakan / $total * 100, 1) : 100;
        $this->line("{$label}: {$terpetakan}/{$total} baris terpetakan ({$persen}%), ".count($jumlah).' teks unik, '
            .(count($jumlah) - count($petaItem) - $ditolak).' teks di antrean, '.$ditolak.' ditolak DSB (dibiarkan tanpa kode)'
            .($bukanJf ? ", {$bukanJf} baris bukan JF (tidak dipetakan)" : '').($dibuang ? ", {$dibuang} teks lama dibuang dari antrean" : '').'.');
    }
}
