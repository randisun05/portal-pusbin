<?php

namespace App\Integrasi\Sumber;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kursor "updated_at|id" (pola README paket v2): baris yang berubah sesudah kursor, urut updated_at lalu id.
 * Kursor null = dari awal (backfill).
 */
trait KursorWaktu
{
    protected function setelahKursor(Builder $q, ?string $kursor, string $tabel): Builder
    {
        [$waktu, $id] = $kursor ? explode('|', $kursor, 2) + [1 => 0] : ['1970-01-01 00:00:00', 0];

        return $q->where(fn ($w) => $w->where("{$tabel}.updated_at", '>', $waktu)
            ->orWhere(fn ($x) => $x->where("{$tabel}.updated_at", $waktu)->where("{$tabel}.id", '>', (int) $id)))
            ->orderBy("{$tabel}.updated_at")->orderBy("{$tabel}.id");
    }

    protected function kursorDari($baris, ?string $kursorLama): ?string
    {
        return $baris ? $baris->updated_at->format('Y-m-d H:i:s').'|'.$baris->id : $kursorLama;
    }

    /** `versi` = cap waktu Unix perubahan terakhir (INTEGRASI.md B, POR-04). */
    protected static function versi(?CarbonInterface ...$waktu): int
    {
        return max(array_map(fn ($w) => $w?->getTimestamp() ?? 0, $waktu ?: [null]));
    }
}
