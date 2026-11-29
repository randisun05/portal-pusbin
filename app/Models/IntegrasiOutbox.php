<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Antrean kiriman keluar ke PUSBIN. Satu baris = satu batch (maks 500 item) dengan Idempotency-Key tetap. */
class IntegrasiOutbox extends Model
{
    public const MENUNGGU = 'menunggu';

    public const TERKIRIM = 'terkirim';

    public const SEBAGIAN = 'sebagian';

    public const GAGAL = 'gagal';       // sementara, dijadwal ulang

    public const DITOLAK = 'ditolak';   // permanen (401/403/404/422)

    /** Status yang masih akan dikirim (paket v2). */
    public const STATUS_TERBUKA = ['menunggu', 'gagal'];

    protected $table = 'integrasi_outbox';

    protected $guarded = ['id'];

    protected $casts = [
        'payload' => 'array',
        'jadwal_berikut' => 'datetime',
        'terkirim_pada' => 'datetime',
    ];

    public function bolehDikirimUlang(): bool
    {
        return in_array($this->status, [self::GAGAL, self::DITOLAK, self::SEBAGIAN], true);
    }
}
