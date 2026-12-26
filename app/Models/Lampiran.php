<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Lampiran extends Model
{
    /** Disk privat: berkas tidak punya alamat publik. */
    public const DISK = 'privat';

    /** Izin admin yang boleh membuka lampiran, menurut pemiliknya. Pemilik lain ditolak. */
    public const IZIN = [
        Absensi::class => 'manage-absensi',
        PesanKontak::class => 'manage-pesankontak',
        FormulirSubmission::class => 'manage-formulir',
    ];

    protected $guarded = ['id'];

    public function url(): string
    {
        return url('/admin/lampiran/' . $this->id);
    }

    public function lampirable(): MorphTo
    {
        return $this->morphTo();
    }

    public function ukuranFormatted(): string
    {
        $bytes = (int) $this->ukuran;

        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }
}
