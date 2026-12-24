<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\Concerns\Auditable;

class Kegiatan extends Model
{
    use HasFactory;
    use Auditable;

    protected $guarded =['id'];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    public const STATUS_NONAKTIF = '0';

    public const STATUS_AKTIF = '1';

    public const STATUS_KUOTA_PENUH = '2';

    /** Nilai `moda` mengikuti kontrak dataset kegiatan-pembinaan (INTEGRASI.md A6.1). */
    public const MODA = ['daring' => 'Daring', 'luring' => 'Luring', 'hibrida' => 'Hibrida'];

    public function jenisItem()
    {
        return $this->belongsTo(ReferensiItem::class, 'jenis_item_id');
    }

    public function absensis()
    {
        return $this->hasMany(Absensi::class);
    }

    public function materis()
    {
        return $this->hasMany(MateriPaparan::class)->orderBy('urutan');
    }

    public function notula()
    {
        return $this->hasOne(Notula::class);
    }

    /**
     * Aturan status (keputusan pengguna 2026-12-24): Non Aktif disembunyikan dari publik serta menutup pendaftaran dan presensi;
     * Kuota Penuh tetap tampil dan bisa presensi, hanya pendaftarannya yang ditutup.
     */
    public function scopeTampilPublik($query)
    {
        return $query->where('status', '!=', self::STATUS_NONAKTIF);
    }

    public function isNonaktif(): bool
    {
        return (string) $this->status === self::STATUS_NONAKTIF;
    }

    public function isKuotaPenuh(): bool
    {
        return (string) $this->status === self::STATUS_KUOTA_PENUH;
    }

    /** Alasan pendaftaran ditutup, atau null bila masih dibuka. */
    public function alasanPendaftaranTertutup(): ?string
    {
        return match (true) {
            $this->isNonaktif() => 'Kegiatan ini sudah tidak aktif, pendaftaran ditutup.',
            $this->isKuotaPenuh() => 'Kuota kegiatan ini sudah penuh, pendaftaran ditutup.',
            default => null,
        };
    }

    /** Presensi ditutup oleh status Non Aktif atau oleh batas waktu. */
    public function isPresensiTertutup(): bool
    {
        if ($this->isNonaktif()) {
            return true;
        }

        if (! $this->batas_presensi) {
            return false;
        }

        return Carbon::parse($this->batas_presensi)->isPast();
    }

}
