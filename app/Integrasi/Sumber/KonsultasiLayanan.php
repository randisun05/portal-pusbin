<?php

namespace App\Integrasi\Sumber;

use App\Models\Konsultasi;
use App\Services\Pusbin\HasilSumber;
use App\Services\Pusbin\SumberDataset;

/**
 * Dataset `konsultasi` (A6.1) dari tiket konsultasi. TANPA email, nama, deskripsi/isi pertanyaan, jawaban, link, keterangan (A8).
 */
class KonsultasiLayanan implements SumberDataset
{
    use KursorWaktu;

    public function kode(): string
    {
        return 'konsultasi';
    }

    public function ambilPerubahan(?string $kursor, int $batas): HasilSumber
    {
        $baris = $this->setelahKursor(Konsultasi::query()->with(['kode_konsultasi:id,jenis,topik_item_id', 'kode_konsultasi.topikItem:id,kode', 'instansiItem:id,kode']), $kursor, 'konsultasis')
            ->limit($batas)->get();

        $items = $baris->map(fn (Konsultasi $k) => array_filter([
            'konsultasi_ref' => "POR-KON-{$k->id}",
            'nip' => preg_match('/^\d{18}$/', (string) $k->nip) ? (string) $k->nip : null,
            'instansi_siasn_id' => $k->instansiItem?->kode,
            'instansi_teks' => $k->instansi !== null ? mb_substr($k->instansi, 0, 255) : null,
            'topik_konsultasi_kode' => $k->kode_konsultasi?->topikItem?->kode,
            'topik_konsultasi_teks' => $k->kode_konsultasi && ! $k->kode_konsultasi->topikItem ? mb_substr((string) $k->kode_konsultasi->jenis, 0, 150) : null,
            'diajukan_pada' => $k->created_at?->toIso8601String(),
            'dijadwalkan_pada' => $k->jadwalfix ? \Illuminate\Support\Carbon::parse($k->jadwalfix)->toIso8601String() : null,
            'status' => self::status($k),
            'versi' => self::versi($k->updated_at),
        ], fn ($v) => $v !== null))->values()->all();

        return new HasilSumber($items, $this->kursorDari($baris->last(), $kursor));
    }

    /** dijawab (admin sudah menjawab) > dijadwalkan (jadwal pasti ditetapkan) > diajukan. */
    public static function status(Konsultasi $k): string
    {
        return match (true) {
            (bool) $k->jawab => 'dijawab',
            $k->jadwalfix !== null => 'dijadwalkan',
            default => 'diajukan',
        };
    }
}
