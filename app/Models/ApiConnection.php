<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Koneksi API keluar (INTEGRASI.md A4/A7). Token terenkripsi dengan APP_KEY dan tidak pernah ditampilkan ulang.
 * Kunci yang dipakai paket: `pusbin` (Dashboard PUSBIN).
 */
class ApiConnection extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['token'];

    protected $casts = [
        'token' => 'encrypted',
        'is_active' => 'boolean',
        'last_called_at' => 'datetime',
    ];

    public static function kunci(string $key): ?self
    {
        return static::where('key', $key)->first();
    }

    public function logs()
    {
        return $this->hasMany(ApiRequestLog::class);
    }
}
