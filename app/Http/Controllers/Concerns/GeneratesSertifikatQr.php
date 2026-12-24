<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Sertifikat;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

trait GeneratesSertifikatQr
{
    /**
     * Buat data URI kode QR yang mengarah ke halaman verifikasi sertifikat.
     *
     * @param  \App\Models\Sertifikat  $sertifikat
     * @return string
     */
    protected function qrCodeDataUri(Sertifikat $sertifikat): string
    {
        $url = url('/verifikasi-sertifikat') . '?nomor=' . urlencode($sertifikat->nomor_sertifikat);

        return (new PngWriter())->write(new QrCode(data: $url, size: 180, margin: 6))->getDataUri();
    }
}
