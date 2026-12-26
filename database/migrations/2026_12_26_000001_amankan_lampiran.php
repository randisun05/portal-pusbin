<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/** Lampiran lama dipindahkan ke folder privat saat pemasangan. Kegagalan berkas tidak menggagalkan migrasi; ulangi dengan `php artisan lampiran:amankan`. */
return new class extends Migration
{
    public function up(): void
    {
        if (Artisan::call('lampiran:amankan') !== 0) {
            Log::error('lampiran:amankan belum tuntas saat migrasi; jalankan ulang perintahnya. ' . trim(Artisan::output()));
        }
    }

    public function down(): void
    {
        // Sengaja tidak mengembalikan berkas ke folder publik.
    }
};
