<?php

namespace App\Console\Commands;

use App\Models\Kegiatan;
use App\Models\KodeKonsultasi;
use App\Services\Pusbin\Referensi;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * POR-03: backfill kegiatan dan kode konsultasi ke bentuk baku.
 * - tanggal_mulai/tanggal_selesai diurai dari teks `waktu`; yang gagal dilaporkan (dan tampil di konsol Integrasi > Referensi).
 * - teks `kegiatans.jenis` -> referensi `jenis-pembinaan`, `kode_konsultasis.jenis` -> `topik-konsultasi`
 *   lewat antrean peta lokal (jumlah kemunculan dihitung ulang, aman diulang).
 */
class IntegrasiNormalisasiKegiatan extends Command
{
    protected $signature = 'integrasi:normalisasi-kegiatan';

    protected $description = 'Isi tanggal kegiatan dari teks waktu dan petakan jenis kegiatan/topik konsultasi ke referensi baku';

    public function handle(Referensi $referensi): int
    {
        $gagal = [];
        Kegiatan::whereNull('tanggal_mulai')->each(function (Kegiatan $k) use (&$gagal) {
            $tanggal = self::uraiTanggal($k->waktu);
            if (! $tanggal) {
                $gagal[] = "#{$k->id} \"{$k->waktu}\"";

                return;
            }
            $k->tanggal_mulai = $tanggal;
            $k->tanggal_selesai ??= $tanggal;
            $k->saveQuietly();
        });
        $this->line('Tanggal kegiatan: '.(count($gagal) ? count($gagal).' gagal diurai: '.implode(', ', $gagal) : 'semua terisi.'));

        $this->petakan($referensi, 'jenis-pembinaan', Kegiatan::query(), 'jenis', 'jenis_item_id', 'Jenis kegiatan');
        $this->petakan($referensi, 'topik-konsultasi', KodeKonsultasi::query(), 'jenis', 'topik_item_id', 'Topik konsultasi');

        return self::SUCCESS;
    }

    public static function uraiTanggal(?string $teks): ?string
    {
        if (! $teks || trim($teks) === '') {
            return null;
        }
        try {
            return Carbon::parse($teks)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function petakan(Referensi $referensi, string $jenisKode, $query, string $kolomTeks, string $kolomItem, string $label): void
    {
        $hitung = (clone $query)->selectRaw("{$kolomTeks} as teks, count(*) as n")->groupBy($kolomTeks)->pluck('n', 'teks');
        $terpetakan = 0;
        foreach ($hitung as $teks => $n) {
            $item = $referensi->catat($jenisKode, $teks, (int) $n, mutlak: true);
            if ($item) {
                $terpetakan += (clone $query)->where($kolomTeks, $teks)
                    ->where(fn ($q) => $q->whereNull($kolomItem)->orWhere($kolomItem, '!=', $item->id))
                    ->update([$kolomItem => $item->id]);
            }
        }
        $belum = (clone $query)->whereNull($kolomItem)->count();
        $this->line("{$label}: {$terpetakan} baris baru terpetakan, {$belum} belum terpetakan".($hitung->isNotEmpty() && ! \App\Models\ReferensiJenis::where('kode', $jenisKode)->exists() ? " (referensi {$jenisKode} belum disinkron)." : '.'));
    }
}
