<?php

namespace App\Models;

use App\Services\HtmlSanitizer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Notula satu kegiatan, atau notula rapat internal bila kegiatan_id kosong.
 * Alurnya: draf, lalu disahkan (terkunci). Hanya notula kegiatan yang boleh ditampilkan ke publik;
 * rapat internal tidak pernah (keputusan pengguna 2026-12-24).
 * Sengaja tidak memakai trait Auditable: trait itu menyalin isi perubahan ke jejak audit, padahal
 * isi notula bisa internal. Jejaknya dicatat tanpa isi di AdminNotulaController.
 */
class Notula extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'tindak_lanjut' => 'array',
        'tampil_publik' => 'boolean',
        'waktu' => 'datetime',
        'disahkan_pada' => 'datetime',
    ];

    public function kegiatan()
    {
        return $this->belongsTo(Kegiatan::class);
    }

    public function pengesah()
    {
        return $this->belongsTo(User::class, 'disahkan_oleh');
    }

    public function setIsiAttribute($value)
    {
        $this->attributes['isi'] = HtmlSanitizer::clean($value);
    }

    public function isDisahkan(): bool
    {
        return $this->disahkan_pada !== null;
    }

    public function isRapatInternal(): bool
    {
        return $this->kegiatan_id === null;
    }

    public function namaAcara(): string
    {
        return (string) ($this->isRapatInternal() ? $this->judul : $this->kegiatan?->nama);
    }

    /** Waktu acara dalam bahasa Indonesia; teks waktu kegiatan lama yang tidak terbaca ditampilkan apa adanya. */
    public function waktuAcara(string $format = 'D MMMM YYYY, HH.mm'): string
    {
        $waktu = (string) ($this->isRapatInternal() ? $this->waktu : $this->kegiatan?->waktu);

        return strtotime($waktu) ? Carbon::parse($waktu)->locale('id')->isoFormat($format) : ($waktu ?: '-');
    }

    /** Draf dan rapat internal tidak pernah tampil ke publik, apa pun nilai tampil_publik. */
    public function isTampilPublik(): bool
    {
        return ! $this->isRapatInternal() && $this->isDisahkan() && $this->tampil_publik;
    }

    /** True bila HTML dari editor tidak memuat teks sama sekali. */
    public static function isiKosong(?string $html): bool
    {
        return trim(html_entity_decode(strip_tags((string) $html)), " \t\n\r\0\x0B\u{A0}") === '';
    }
}
