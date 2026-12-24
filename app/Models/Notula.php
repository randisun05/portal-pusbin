<?php

namespace App\Models;

use App\Services\HtmlSanitizer;
use Illuminate\Database\Eloquent\Model;

/**
 * Notula satu kegiatan. Alurnya: draf, lalu disahkan (terkunci), lalu boleh ditampilkan ke publik.
 * Sengaja tidak memakai trait Auditable: trait itu menyalin isi perubahan ke jejak audit, padahal
 * isi notula bisa internal. Jejaknya dicatat tanpa isi di AdminNotulaController.
 */
class Notula extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'tindak_lanjut' => 'array',
        'tampil_publik' => 'boolean',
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

    /** Draf tidak pernah tampil ke publik, apa pun nilai tampil_publik. */
    public function isTampilPublik(): bool
    {
        return $this->isDisahkan() && $this->tampil_publik;
    }

    /** True bila HTML dari editor tidak memuat teks sama sekali. */
    public static function isiKosong(?string $html): bool
    {
        return trim(html_entity_decode(strip_tags((string) $html)), " \t\n\r\0\x0B\u{A0}") === '';
    }
}
