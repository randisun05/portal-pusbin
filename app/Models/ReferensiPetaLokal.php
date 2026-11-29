<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pemetaan teks lokal POR ke butir referensi baku; yang belum terpetakan tampil di antrean konsol. */
class ReferensiPetaLokal extends Model
{
    public const TERPETAKAN = 'terpetakan';

    public const MENUNGGU = 'menunggu';

    public const DIUSULKAN = 'diusulkan';

    protected $table = 'referensi_peta_lokal';

    protected $guarded = ['id'];

    protected $casts = ['diusulkan_pada' => 'datetime'];

    public function jenis()
    {
        return $this->belongsTo(ReferensiJenis::class, 'jenis_id');
    }

    public function item()
    {
        return $this->belongsTo(ReferensiItem::class, 'referensi_item_id');
    }
}
