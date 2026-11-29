<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pengaturan sistem kunci-nilai yang diatur dari konsol (tabel `pengaturan`, draf paket v2). */
class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $guarded = ['id'];

    public static function nilai(string $kunci, mixed $bawaan = null): mixed
    {
        $p = static::firstWhere('kunci', $kunci);
        if (! $p || $p->nilai === null) {
            return $bawaan;
        }

        return match ($p->tipe) {
            'angka' => is_numeric($p->nilai) ? $p->nilai + 0 : $bawaan,
            'boolean' => filter_var($p->nilai, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($p->nilai, true),
            default => $p->nilai,
        };
    }

    public static function simpan(string $kunci, mixed $nilai, string $tipe = 'teks', ?int $oleh = null): void
    {
        static::updateOrCreate(['kunci' => $kunci], [
            'nilai' => $tipe === 'json' ? json_encode($nilai) : (is_bool($nilai) ? ($nilai ? '1' : '0') : (string) $nilai),
            'tipe' => $tipe,
            'diubah_oleh' => $oleh,
        ]);
    }
}
