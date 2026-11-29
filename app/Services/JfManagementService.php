<?php

namespace App\Services;

use App\Models\Sertifikat;

/**
 * Pengiriman sertifikat kegiatan ke luar POR.
 *
 * POR-05 (INTEGRASI.md): jalur lama ke "Manajemen JF" (JF_MANAGEMENT_API_URL/KEY, endpoint tidak pernah tersedia) dihapus.
 * - Ke ekosistem Dit. JF MASN: nomor sertifikat ikut terkirim otomatis lewat dataset `peserta-pembinaan` (Integrasi PUSBIN).
 * - Ke MyASN (BKN): tetap lewat MyAsnPublisher bila dikonfigurasi.
 * Bila MyASN belum dikonfigurasi, status sertifikat TIDAK diubah (tidak lagi menjadi `gagal_kirim` karena endpoint kosong).
 */
class JfManagementService
{
    public function tersedia(): bool
    {
        return app(MyAsnPublisher::class)->available();
    }

    public function send(Sertifikat $sertifikat): Sertifikat
    {
        if ($this->tersedia()) {
            return app(MyAsnPublisher::class)->publish($sertifikat);
        }

        return $sertifikat;
    }
}
