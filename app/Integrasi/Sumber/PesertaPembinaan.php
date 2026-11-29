<?php

namespace App\Integrasi\Sumber;

use App\Models\Absensi;
use App\Services\Pusbin\HasilSumber;
use App\Services\Pusbin\SumberDataset;

/**
 * Dataset `peserta-pembinaan` (A6.1) dari `absensis`. Tanpa nama, email, jabatan teks, saran (A8).
 * Perubahan sertifikat ikut terbawa karena Sertifikat menyentuh (touches) absensinya.
 */
class PesertaPembinaan implements SumberDataset
{
    use KursorWaktu;

    public function kode(): string
    {
        return 'peserta-pembinaan';
    }

    public function ambilPerubahan(?string $kursor, int $batas): HasilSumber
    {
        $baris = $this->setelahKursor(Absensi::query()->with(['sertifikat:id,absensi_id,nomor_sertifikat,updated_at', 'instansiItem:id,kode']), $kursor, 'absensis')
            ->limit($batas)->get();

        $items = $baris->map(fn (Absensi $a) => array_filter([
            'kegiatan_ref' => KegiatanPembinaan::ref((int) $a->kegiatan_id),
            'nip' => (string) $a->nip,
            'instansi_siasn_id' => $a->instansiItem?->kode,
            'instansi_teks' => $a->instansi !== null ? mb_substr($a->instansi, 0, 255) : null,
            'hadir' => self::hadir($a),
            'sertifikat_nomor' => $a->sertifikat?->nomor_sertifikat,
            'rating' => $a->rating !== null ? (int) $a->rating : null,
            'versi' => self::versi($a->updated_at, $a->sertifikat?->updated_at),
        ], fn ($v) => $v !== null))->values()->all();

        return new HasilSumber($items, $this->kursorDari($baris->last(), $kursor));
    }

    /**
     * Hadir = presensi tercatat: status absensi "1", atau rating terisi (rating hanya diisi formulir presensi; pendaftaran kegiatan/konsultasi
     * tidak mengisinya). Tafsiran ini menunggu konfirmasi pengguna (INTEGRASI.md C3).
     */
    public static function hadir(Absensi $a): bool
    {
        return (string) $a->status === '1' || $a->rating !== null;
    }
}
