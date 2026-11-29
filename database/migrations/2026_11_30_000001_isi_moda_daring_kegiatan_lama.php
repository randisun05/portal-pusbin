<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * POR-03, keputusan pengguna 2026-11-30: kegiatan lama yang `moda`-nya kosong dan bertautan Zoom diisi `daring`.
 * Kegiatan tanpa tautan Zoom tidak disentuh (diisi admin lewat formulir).
 */
return new class extends Migration
{
    public function up()
    {
        DB::table('kegiatans')
            ->whereNull('moda')
            ->where('link', 'like', '%zoom%')
            ->update(['moda' => 'daring']);
    }

    public function down()
    {
        // Tidak dipulihkan otomatis: nilai sebelumnya kosong; cadangan lokal di storage/app/cadangan/kegiatans-moda-20261130.json.
    }
};
