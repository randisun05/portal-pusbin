<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Auditable;

class Survei extends Model
{
    use HasFactory;
    use Auditable;
    protected $guarded = ['id'];
    protected $casts = [
        'type' => 'integer',
    ];

    /**
     * Tipe survei berskala kepuasan => pilihan 1..N (emoji, label, warna). Dipakai formulir publik, validasi jawaban,
     * dasbor Survei Kepuasan, dan dataset survei-kepuasan ke DSB. Tipe lain: 1 = Teks, 2 = Ya/Tidak.
     */
    public const SKALA = [
        3 => [
            1 => ['emoji' => '😞', 'label' => 'Tidak Memuaskan', 'color' => '#ff3e1d'],
            2 => ['emoji' => '😐', 'label' => 'Cukup Memuaskan', 'color' => '#ffab00'],
            3 => ['emoji' => '😄', 'label' => 'Sangat Memuaskan', 'color' => '#71dd37'],
        ],
        4 => [
            1 => ['emoji' => '😠', 'label' => 'Tidak Memuaskan', 'color' => '#ff3e1d'],
            2 => ['emoji' => '😕', 'label' => 'Kurang Memuaskan', 'color' => '#ffab00'],
            3 => ['emoji' => '🙂', 'label' => 'Memuaskan', 'color' => '#03c3ec'],
            4 => ['emoji' => '😄', 'label' => 'Sangat Memuaskan', 'color' => '#71dd37'],
        ],
        5 => [
            1 => ['emoji' => '😠', 'label' => 'Sangat Tidak Memuaskan', 'color' => '#ff3e1d'],
            2 => ['emoji' => '😕', 'label' => 'Tidak Memuaskan', 'color' => '#ff8a1d'],
            3 => ['emoji' => '😐', 'label' => 'Cukup Memuaskan', 'color' => '#ffab00'],
            4 => ['emoji' => '🙂', 'label' => 'Memuaskan', 'color' => '#03c3ec'],
            5 => ['emoji' => '😄', 'label' => 'Sangat Memuaskan', 'color' => '#71dd37'],
        ],
    ];

    /** Pilihan skala survei ini, atau null bila bukan survei berskala. */
    public function skala(): ?array
    {
        return self::SKALA[$this->type] ?? null;
    }

    public function indikators() {
        return $this->hasMany(SurveiGroup::class);
    }
}
