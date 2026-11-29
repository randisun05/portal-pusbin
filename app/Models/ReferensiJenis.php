<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Salinan jenis referensi baku dari PUSBIN (A5). Tidak diubah lokal selain lewat sinkron. */
class ReferensiJenis extends Model
{
    protected $table = 'referensi_jenis';

    protected $guarded = ['id'];

    protected $casts = ['disinkron_pada' => 'datetime', 'versi_data' => 'integer'];

    public static function kode(string $kode): ?self
    {
        return static::where('kode', $kode)->first();
    }

    public function items()
    {
        return $this->hasMany(ReferensiItem::class, 'jenis_id');
    }

    public function alias()
    {
        return $this->hasMany(ReferensiAlias::class, 'jenis_id');
    }

    public function petaLokal()
    {
        return $this->hasMany(ReferensiPetaLokal::class, 'jenis_id');
    }
}
