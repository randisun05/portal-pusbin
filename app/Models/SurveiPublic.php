<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurveiPublic extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function survei()
    {
        return $this->belongsTo(Survei::class);
    }

    public function indikator() {
        return $this->belongsTo(SurveiIndikator::class);
    }
}
