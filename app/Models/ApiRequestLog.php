<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Jejak panggilan API (tanpa token dan tanpa isi body). POR hanya mencatat panggilan keluar (`direction` = out). */
class ApiRequestLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['created_at' => 'datetime'];

    public function connection()
    {
        return $this->belongsTo(ApiConnection::class, 'api_connection_id');
    }
}
