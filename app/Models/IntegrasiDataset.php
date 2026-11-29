<?php

namespace App\Models;

use App\Services\Pusbin\SumberDataset;
use Cron\CronExpression;
use Illuminate\Database\Eloquent\Model;

/** Dataset yang dikirim POR ke PUSBIN: saklar, jadwal, ukuran batch, dan kursor perubahan (A4). */
class IntegrasiDataset extends Model
{
    protected $table = 'integrasi_dataset';

    protected $guarded = ['id'];

    protected $casts = [
        'aktif' => 'boolean',
        'terakhir_berhasil_pada' => 'datetime',
    ];

    public function sumber(): SumberDataset
    {
        $kelas = $this->kelas_sumber;
        if (! class_exists($kelas) || ! is_subclass_of($kelas, SumberDataset::class)) {
            throw new \RuntimeException("Kelas sumber dataset {$this->kode} tidak dikenal.");
        }

        return app($kelas);
    }

    public function jatuhTempo(?\DateTimeInterface $waktu = null): bool
    {
        if (! $this->aktif || ! $this->jadwal_cron || ! CronExpression::isValidExpression($this->jadwal_cron)) {
            return false;
        }

        return (new CronExpression($this->jadwal_cron))->isDue($waktu ?? now());
    }
}
