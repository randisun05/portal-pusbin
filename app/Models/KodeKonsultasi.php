<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KodeKonsultasi extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;
    protected $guarded =['id'];

    /** POR-03: topik baku (referensi topik-konsultasi). */
    public function topikItem()
    {
        return $this->belongsTo(ReferensiItem::class, 'topik_item_id');
    }



}
