<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * G6: peserta-pembinaan kini membawa `jabatan_siasn_id` dan `jenjang_kode` dan versi naik (PesertaPembinaan::VERSI_KONTRAK).
 * Kursor dikosongkan agar semua peserta lama dikirim ulang pada `integrasi:kirim` berikutnya.
 */
return new class extends Migration
{
    public function up()
    {
        DB::table('integrasi_dataset')->where('kode', 'peserta-pembinaan')->update(['kursor' => null, 'updated_at' => now()]);
    }

    public function down()
    {
        // Tidak perlu: kursor terisi lagi pada kiriman berikutnya.
    }
};
