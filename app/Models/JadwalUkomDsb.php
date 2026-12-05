<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Salinan jadwal ukom dari Dashboard (hanya dibaca; diisi admin di Dashboard). */
class JadwalUkomDsb extends Model
{
    protected $table = 'jadwal_ukom_dsb';

    protected $guarded = ['id'];

    protected $casts = [
        'batas_daftar' => 'date',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'diperbarui_pusat_pada' => 'datetime',
    ];

    public const STATUS = ['terjadwal' => 'Terjadwal', 'berlangsung' => 'Berlangsung', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan'];

    public function labelStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
