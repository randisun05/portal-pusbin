<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * POR-05: sertifikat yang berstatus `gagal_kirim` HANYA karena endpoint Manajemen JF kosong dikembalikan ke `diterbitkan`
 * (jalur itu sudah dihapus; nomor sertifikat kini terkirim lewat dataset peserta-pembinaan). Kegagalan MyASN tidak disentuh.
 */
return new class extends Migration
{
    public function up()
    {
        DB::table('sertifikats')
            ->where('status', 'gagal_kirim')
            ->where('sent_response', 'like', 'Endpoint Manajemen JF belum dikonfigurasi%')
            ->update(['status' => 'diterbitkan', 'sent_response' => null]);
    }

    public function down()
    {
        // Tidak dipulihkan: pesan lama hanya berisi payload yang sudah tidak dipakai.
    }
};
