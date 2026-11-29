<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Salinan alias yang sudah disetujui admin PUSBIN (teks normal -> kode baku). */
class ReferensiAlias extends Model
{
    protected $table = 'referensi_alias';

    protected $guarded = ['id'];

    public function jenis()
    {
        return $this->belongsTo(ReferensiJenis::class, 'jenis_id');
    }
}
