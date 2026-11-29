<?php

namespace App\Integrasi\Sumber;

use App\Models\Kegiatan;
use App\Services\Pusbin\HasilSumber;
use App\Services\Pusbin\SumberDataset;

/** Dataset `kegiatan-pembinaan` (A6.1): kegiatan POR dengan tanggal, moda, dan jenis baku (POR-03). */
class KegiatanPembinaan implements SumberDataset
{
    use KursorWaktu;

    /** Nilai `kegiatans.status` POR → teks status untuk DSB (arti dari tampilan admin kegiatan). */
    public const STATUS = ['0' => 'nonaktif', '1' => 'aktif', '2' => 'kuota_penuh'];

    public function kode(): string
    {
        return 'kegiatan-pembinaan';
    }

    public function ambilPerubahan(?string $kursor, int $batas): HasilSumber
    {
        $baris = $this->setelahKursor(Kegiatan::query()->with('jenisItem:id,kode'), $kursor, 'kegiatans')->limit($batas)->get();

        $items = $baris->map(fn (Kegiatan $k) => array_filter([
            'kegiatan_ref' => self::ref($k->id),
            'nama' => mb_substr($k->nama, 0, 255),
            'jenis_pembinaan_kode' => $k->jenisItem?->kode,
            'jenis_pembinaan_teks' => $k->jenisItem ? null : mb_substr((string) $k->jenis, 0, 150),
            'tanggal_mulai' => $k->tanggal_mulai?->toDateString(),
            'tanggal_selesai' => $k->tanggal_selesai?->toDateString(),
            'moda' => $k->moda,
            'status' => self::STATUS[(string) $k->status] ?? 'nonaktif',
            'versi' => self::versi($k->updated_at),
        ], fn ($v) => $v !== null))->values()->all();

        return new HasilSumber($items, $this->kursorDari($baris->last(), $kursor));
    }

    public static function ref(int $id): string
    {
        return "POR-KEG-{$id}";
    }
}
